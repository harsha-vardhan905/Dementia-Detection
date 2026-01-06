<?php
session_start();
header("Content-Type: application/json");

require_once __DIR__ . '/../../config/db.php';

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
$otp = trim($data['otp'] ?? ''); // Optional if OTP was already verified
$new_password = trim($data['new_password'] ?? '');

// --------------------
// Validation
// --------------------
if ($email === '' || $new_password === '') {
    http_response_code(400);
    echo json_encode(["message" => "Email and new password are required"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(["message" => "Invalid email format"]);
    exit;
}

if (strlen($new_password) < 8) {
    http_response_code(400);
    echo json_encode(["message" => "Password must be at least 8 characters long"]);
    exit;
}

// --------------------
// Verify OTP from DATABASE (not session - Android doesn't maintain PHP sessions)
// --------------------
if (empty($otp)) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "OTP is required"
    ]);
    exit;
}

// Get user_id from email first
$db = new Database();
$conn = $db->getConnection();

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
        "message" => "User not found"
    ]);
    exit;
}

$userId = $user[$userIdColumn];

// Verify OTP from database
$otpStmt = $conn->prepare("
    SELECT otp_code, expires_at, is_used 
    FROM otp_codes 
    WHERE user_id = ? AND purpose = 'password_reset' AND is_used = 0
    ORDER BY created_at DESC 
    LIMIT 1
");
$otpStmt->execute([$userId]);
$otpRecord = $otpStmt->fetch(PDO::FETCH_ASSOC);

if (!$otpRecord) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "No valid OTP found. Please request a new OTP."
    ]);
    exit;
}

// Check if OTP matches
if ($otpRecord['otp_code'] != $otp) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid OTP. Please check the code and try again."
    ]);
    exit;
}

// Check if OTP is expired
$expiresAt = strtotime($otpRecord['expires_at']);
if (time() > $expiresAt) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "OTP expired. Please request a new OTP."
    ]);
    exit;
}

// Mark OTP as used
$markUsedStmt = $conn->prepare("
    UPDATE otp_codes 
    SET is_used = 1 
    WHERE user_id = ? AND otp_code = ? AND purpose = 'password_reset'
");
$markUsedStmt->execute([$userId, $otp]);

// --------------------
// OTP VERIFIED → Update Password
// --------------------
// $db and $conn are already initialized above

// Determine which table to use
$tableName = 'users';
$emailColumn = 'email';
$passwordColumn = 'password_hash';

$checkTable = $conn->query("SHOW TABLES LIKE 'registration'");
if ($checkTable && $checkTable->rowCount() > 0) {
    $tableName = 'registration';
    $emailColumn = 'Email';
    $passwordColumn = 'Password';
}

// Check if user exists
$checkStmt = $conn->prepare("SELECT 1 FROM $tableName WHERE $emailColumn = ?");
$checkStmt->execute([$email]);
if (!$checkStmt->fetch()) {
    http_response_code(404);
    echo json_encode(["message" => "User not found"]);
    exit;
}

// Hash the new password
$hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);

// Update password
if ($tableName === 'registration') {
    $stmt = $conn->prepare("UPDATE registration SET $passwordColumn = ? WHERE $emailColumn = ?");
    $stmt->execute([$hashedPassword, $email]);
} else {
    // For users table, also update salt
    $salt = bin2hex(random_bytes(16));
    $stmt = $conn->prepare("UPDATE users SET password_hash = ?, salt = ? WHERE email = ?");
    $stmt->execute([$hashedPassword, $salt, $email]);
}

// Check if update was successful
if ($stmt->rowCount() > 0) {
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "message" => "Password reset successfully"
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to reset password. Please try again."
    ]);
}
