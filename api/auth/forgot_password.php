<?php
/**
 * Forgot Password API
 * This endpoint sends an OTP to the user's email for password reset
 * 
 * Flow:
 * 1. User calls this endpoint with email
 * 2. OTP is sent to email
 * 3. User enters OTP and new password on Reset Password screen
 * 4. User calls reset_password.php with email, OTP, and new_password
 */

session_start();
header("Content-Type: application/json");

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Only POST method allowed"]);
    exit;
}

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');

// Validation
if ($email === '') {
    http_response_code(400);
    echo json_encode(["message" => "Email is required"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(["message" => "Invalid email format"]);
    exit;
}

// Check if email exists in database
require_once __DIR__ . '/../../config/db.php';
$db = new Database();
$conn = $db->getConnection();

$tableName = 'users';
$emailColumn = 'email';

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

// Send OTP for password reset
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../../PHPMailer/src/SMTP.php';
require __DIR__ . '/../../PHPMailer/src/Exception.php';

// Generate OTP
$otp = rand(100000, 999999);

// Store OTP in session
$_SESSION['otp_email'] = $email;
$_SESSION['otp_code'] = $otp;
$_SESSION['otp_expiry'] = time() + 300; // 5 minutes
$_SESSION['otp_purpose'] = 'password_reset';

// Send email
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;
    $mail->Username = "jeganlogu2005@gmail.com";
    $mail->Password = "rujkjjrfdokcjtaj";
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom("jeganlogu2005@gmail.com", "Dementia Early Check");
    $mail->addAddress($email);

    $mail->isHTML(true);
    $mail->Subject = "Password Reset OTP - Dementia Early Check";
    $mail->Body = "
        <h2>Password Reset OTP</h2>
        <h1>$otp</h1>
        <p>Use this code to reset your password</p>
        <p>Valid for 5 minutes</p>
        <p>If you didn't request this, please ignore this email.</p>
    ";

    $mail->send();
    echo json_encode([
        "message" => "OTP sent successfully to your registered email",
        "success" => true
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Failed to send OTP: " . $e->getMessage()]);
}

