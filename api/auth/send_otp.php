<?php
session_start();
header("Content-Type: application/json");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../../PHPMailer/src/SMTP.php';
require __DIR__ . '/../../PHPMailer/src/Exception.php';

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Only POST allowed"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');
$purpose = isset($data['purpose']) ? $data['purpose'] : 'email_verification';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(["message" => "Invalid email format"]);
    exit;
}

// --------------------
// Check email exists in database (for password reset only)
// --------------------
if ($purpose === 'password_reset') {
    require_once __DIR__ . '/../../config/db.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    $tableName = 'users'; // Default table
    $emailColumn = 'email';
    
    // Check if 'registration' table exists and use it if so
    $checkTable = $conn->query("SHOW TABLES LIKE 'registration'");
    if ($checkTable && $checkTable->rowCount() > 0) {
        $tableName = 'registration';
        $emailColumn = 'Email';
    }
    
    $stmt = $conn->prepare("SELECT 1 FROM $tableName WHERE $emailColumn = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(["message" => "Email not registered"]);
        exit;
    }
}

/* ---------------------------
   Generate OTP
---------------------------- */
$otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

/* ---------------------------
   Store OTP in DATABASE (not session - Android doesn't maintain PHP sessions)
---------------------------- */
require_once __DIR__ . '/../../config/db.php';
$db = new Database();
$conn = $db->getConnection();

// Get user_id from email
$tableName = 'users';
$emailColumn = 'email';
$userIdColumn = 'user_id';

$checkTable = $conn->query("SHOW TABLES LIKE 'registration'");
if ($checkTable && $checkTable->rowCount() > 0) {
    $tableName = 'registration';
    $emailColumn = 'Email';
    $userIdColumn = 'ID';
}

$userStmt = $conn->prepare("SELECT $userIdColumn FROM $tableName WHERE $emailColumn = ?");
$userStmt->execute([$email]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Email not found"
    ]);
    exit;
}

$userId = $user[$userIdColumn];

// Mark any existing unused OTPs for this user/purpose as used
$markUsedStmt = $conn->prepare("
    UPDATE otp_codes 
    SET is_used = 1 
    WHERE user_id = ? AND purpose = ? AND is_used = 0
");
$markUsedStmt->execute([$userId, $purpose]);

// Insert new OTP into database
$expiresAt = date('Y-m-d H:i:s', time() + 300); // 5 minutes from now
$insertStmt = $conn->prepare("
    INSERT INTO otp_codes (user_id, otp_code, purpose, expires_at, is_used)
    VALUES (?, ?, ?, ?, 0)
");
$insertStmt->execute([$userId, $otp, $purpose, $expiresAt]);

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;
    $mail->Username = "jeganlogu2005@gmail.com";
    $mail->Password = "rujkjjrfdokcjtaj";
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom("jeganlogu2005@gmail.com", "Dementia App");
    $mail->addAddress($email);

    $mail->isHTML(true);
    if ($purpose === 'password_reset') {
        $mail->Subject = "Password Reset OTP - Dementia Early Check";
        $mail->Body = "
            <h2>Password Reset OTP</h2>
            <h1>$otp</h1>
            <p>Use this code to reset your password</p>
            <p>Valid for 5 minutes</p>
            <p>If you didn't request this, please ignore this email.</p>
        ";
    } else {
        $mail->Subject = "Your OTP Verification Code";
        $mail->Body = "
            <h2>Your OTP</h2>
            <h1>$otp</h1>
            <p>Valid for 5 minutes</p>
        ";
    }

    $mail->send();
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "message" => "OTP sent successfully"
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to send OTP"
    ]);
}

