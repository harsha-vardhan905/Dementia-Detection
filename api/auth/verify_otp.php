<?php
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

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');
$otp   = trim($data['otp'] ?? '');
$purpose = isset($data['purpose']) ? trim($data['purpose']) : (isset($_SESSION['otp_purpose']) ? $_SESSION['otp_purpose'] : 'email_verification');

if ($email === '' || $otp === '') {
    http_response_code(400);
    echo json_encode(["message" => "Email and OTP required"]);
    exit;
}

/* ---------------------------
   Check OTP existence
---------------------------- */
if (
    !isset($_SESSION['otp_code']) ||
    !isset($_SESSION['otp_email']) ||
    !isset($_SESSION['otp_expiry'])
) {
    http_response_code(401);
    echo json_encode(["message" => "OTP not requested"]);
    exit;
}

/* ---------------------------
   Validate OTP
---------------------------- */
if ($_SESSION['otp_email'] !== $email) {
    http_response_code(401);
    echo json_encode(["message" => "Email mismatch"]);
    exit;
}

if ($_SESSION['otp_code'] != $otp) {
    http_response_code(401);
    echo json_encode(["message" => "Invalid OTP"]);
    exit;
}

if (time() > $_SESSION['otp_expiry']) {
    http_response_code(401);
    echo json_encode(["message" => "OTP expired"]);
    exit;
}

/* ---------------------------
   OTP VERIFIED → Destroy OTP but keep verification flag
---------------------------- */
unset($_SESSION['otp_code'], $_SESSION['otp_expiry']);
$_SESSION['otp_verified'] = true;
$_SESSION['verified_email'] = $email;
$_SESSION['otp_purpose'] = $purpose; // Store purpose for password reset verification

echo json_encode([
    "message" => "OTP verified successfully",
    "success" => true
]);

