<?php
/**
 * Get User Profile API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../utils/TokenManager.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
}

$token = TokenManager::getTokenFromHeader();
if (!$token) {
    Response::unauthorized('Token required');
}

$payload = TokenManager::verify($token);
if (!$payload) {
    Response::unauthorized('Invalid or expired token');
}

$userId = $payload['user_id'];

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("SELECT user_id, email, name, age, gender, preferred_language, profile_picture_url, is_email_verified, created_at FROM users WHERE user_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($user) {
    Response::success($user, 'Profile retrieved successfully');
} else {
    Response::notFound('User not found');
}

