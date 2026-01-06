<?php
/**
 * Update User Language API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../utils/TokenManager.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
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
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['language'])) {
    Response::error('Missing required field: language');
}

$language = $data['language'];
$allowedLanguages = ['en', 'hi', 'te', 'ta', 'ml', 'kn'];

if (!in_array($language, $allowedLanguages)) {
    Response::error('Invalid language code');
}

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("UPDATE users SET preferred_language = ? WHERE user_id = ?");
if ($stmt->execute([$language, $userId])) {
    Response::success(['preferred_language' => $language], 'Language updated successfully');
} else {
    Response::error('Failed to update language', 500);
}

