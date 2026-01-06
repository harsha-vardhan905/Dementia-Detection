<?php
/**
 * Start Test Session API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../utils/TokenManager.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
$testType = isset($data['test_type']) ? $data['test_type'] : 'speech';

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("INSERT INTO test_sessions (user_id, test_type, start_time, overall_status) VALUES (?, ?, NOW(), 'in_progress')");
if ($stmt->execute([$userId, $testType])) {
    $sessionId = $conn->lastInsertId();
    
    // Add to session history
    $historyStmt = $conn->prepare("INSERT INTO session_history (user_id, session_id) VALUES (?, ?)");
    $historyStmt->execute([$userId, $sessionId]);
    
    Response::success(['session_id' => $sessionId], 'Session started successfully', 201);
} else {
    Response::error('Failed to start session', 500);
}

