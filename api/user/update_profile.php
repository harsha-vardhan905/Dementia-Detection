<?php
/**
 * Update User Profile API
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

$db = new Database();
$conn = $db->getConnection();

$updates = [];
$params = [];

if (isset($data['name'])) {
    $updates[] = "name = ?";
    $params[] = htmlspecialchars($data['name']);
}

if (isset($data['age'])) {
    $updates[] = "age = ?";
    $params[] = intval($data['age']);
}

if (isset($data['gender'])) {
    $updates[] = "gender = ?";
    $params[] = htmlspecialchars($data['gender']);
}

if (isset($data['profile_picture_url'])) {
    $updates[] = "profile_picture_url = ?";
    $params[] = htmlspecialchars($data['profile_picture_url']);
}

if (empty($updates)) {
    Response::error('No fields to update');
}

$params[] = $userId;
$sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE user_id = ?";

$stmt = $conn->prepare($sql);
if ($stmt->execute($params)) {
    Response::success(null, 'Profile updated successfully');
} else {
    Response::error('Failed to update profile', 500);
}

