<?php
/**
 * Number Recall Test API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/MemoryService.php';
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

if (!isset($data['session_id']) || !isset($data['target_sequence']) || !isset($data['user_sequence'])) {
    Response::error('Missing required fields: session_id, target_sequence, user_sequence');
}

$sessionId = $data['session_id'];
$targetSequence = $data['target_sequence'];
$userSequence = $data['user_sequence'];

$memoryService = new MemoryService();
$result = $memoryService->saveNumberRecall($userId, $sessionId, $targetSequence, $userSequence);

if ($result['success']) {
    Response::success(['is_correct' => $result['is_correct']], $result['message'], 201);
} else {
    Response::error($result['message'], 500);
}

