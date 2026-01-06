<?php
/**
 * User Signup API - No OTP Required
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/AuthService.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['email']) || !isset($data['password']) || !isset($data['name'])) {
    Response::error('Missing required fields: email, password, name');
}

$email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
$password = $data['password'];
$name = htmlspecialchars($data['name']);
$age = isset($data['age']) ? intval($data['age']) : null;
$gender = isset($data['gender']) ? htmlspecialchars($data['gender']) : null;
$preferred_language = isset($data['preferred_language']) ? htmlspecialchars($data['preferred_language']) : 'en';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Response::error('Invalid email format');
}

if (strlen($password) < 8) {
    Response::error('Password must be at least 8 characters long');
}

// Check if confirm_password matches (if provided)
if (isset($data['confirm_password']) && $data['password'] !== $data['confirm_password']) {
    Response::error('Passwords do not match');
}

$authService = new AuthService();
$result = $authService->register($email, $password, $name, $age, $gender, $preferred_language);

if ($result['success']) {
    // Mark email as verified immediately (no OTP required)
    require_once __DIR__ . '/../../config/db.php';
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->prepare("UPDATE users SET is_email_verified = TRUE WHERE email = ?");
    $stmt->execute([$email]);
    
    // Generate token for immediate login (TokenManager is already loaded via config.php)
    $token = TokenManager::generate(['user_id' => $result['user_id'], 'email' => $email]);
    
    // Get preferred_language from database
    $stmt = $conn->prepare("SELECT preferred_language FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $userLang = $stmt->fetch();
    $userPreferredLanguage = $userLang['preferred_language'] ?? $preferred_language;
    
    Response::success([
        'user_id' => $result['user_id'],
        'email' => $email,
        'name' => $name,
        'preferred_language' => $userPreferredLanguage,
        'token' => $token
    ], 'Signup successful', 201);
} else {
    Response::error($result['message'], 400);
}

