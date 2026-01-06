<?php
header("Content-Type: application/json");

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../utils/TokenManager.php';

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Only POST method allowed"]);
    exit;
}

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data['email'] ?? '');
$otp   = trim($data['otp'] ?? '');

// --------------------
// Validation
// --------------------
if ($email === '' || $otp === '') {
    http_response_code(400);
    echo json_encode(["message" => "Email and OTP are required"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(["message" => "Invalid email format"]);
    exit;
}

if (!preg_match('/^[0-9]{6}$/', $otp)) {
    http_response_code(422);
    echo json_encode(["message" => "OTP must be 6 digits"]);
    exit;
}

// --------------------
// Start session and fetch OTP from session
// --------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionKey = 'otp_' . md5($email . '_email_verification');

if (!isset($_SESSION[$sessionKey])) {
    http_response_code(401);
    echo json_encode(["message" => "OTP not requested"]);
    exit;
}

$otpData = $_SESSION[$sessionKey];

// --------------------
// OTP Validation
// --------------------
if ($otpData['otp'] !== $otp) {
    http_response_code(401);
    echo json_encode(["message" => "Invalid OTP"]);
    exit;
}

if (time() > $otpData['expires_at']) {
    unset($_SESSION[$sessionKey]);
    http_response_code(401);
    echo json_encode(["message" => "OTP expired"]);
    exit;
}

if ($otpData['email'] !== $email || $otpData['purpose'] !== 'email_verification') {
    http_response_code(401);
    echo json_encode(["message" => "Invalid OTP"]);
    exit;
}

// --------------------
// OTP VERIFIED - Complete Registration
// --------------------
$db = new Database();
$conn = $db->getConnection();

// Check which table to use
$tableName = 'users';
$emailColumn = 'email';
$idColumn = 'user_id';

$checkTable = $conn->query("SHOW TABLES LIKE 'registration'");
if ($checkTable && $checkTable->rowCount() > 0) {
    $tableName = 'registration';
    $emailColumn = 'Email';
    $idColumn = 'Id';
}

// Check if user exists
$stmt = $conn->prepare("SELECT $idColumn as user_id FROM $tableName WHERE $emailColumn = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(["message" => "User not found"]);
    exit;
}

// Mark email as verified
if ($tableName === 'users') {
    $updateStmt = $conn->prepare("UPDATE users SET is_email_verified = TRUE WHERE email = ?");
    $updateStmt->execute([$email]);
} else {
    $updateStmt = $conn->prepare("UPDATE registration SET is_verified = TRUE WHERE Email = ?");
    $updateStmt->execute([$email]);
}

// Remove OTP from session after successful verification
unset($_SESSION[$sessionKey]);

// Generate token
$userId = $user['user_id'];
$token = TokenManager::generate(['user_id' => $userId, 'email' => $email]);

// --------------------
// SUCCESS
// --------------------
http_response_code(200);
echo json_encode([
    "message" => "OTP verified successfully. Registration complete.",
    "user_id" => $userId,
    "token" => $token
]);



