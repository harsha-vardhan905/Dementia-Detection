<?php
/**
 * Update Test Session API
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

if (!isset($data['session_id'])) {
    Response::error('Missing required field: session_id');
}

$sessionId = $data['session_id'];
$status = isset($data['status']) ? $data['status'] : 'completed';
$summaryObservations = isset($data['summary_observations']) ? $data['summary_observations'] : null;

$db = new Database();
$conn = $db->getConnection();

// Verify session belongs to user
$stmt = $conn->prepare("SELECT session_id FROM test_sessions WHERE session_id = ? AND user_id = ?");
$stmt->execute([$sessionId, $userId]);
if (!$stmt->fetch()) {
    Response::forbidden('Session not found or access denied');
}

// Map status to enum values
$statusEnum = ($status === 'completed') ? 'completed' : (($status === 'cancelled') ? 'cancelled' : 'in_progress');

$stmt = $conn->prepare("UPDATE test_sessions SET overall_status = ?, end_time = NOW(), summary_observations = ? WHERE session_id = ? AND user_id = ?");
if ($stmt->execute([$statusEnum, $summaryObservations, $sessionId, $userId])) {
    Response::success(null, 'Session updated successfully');
} else {
    Response::error('Failed to update session', 500);
}

