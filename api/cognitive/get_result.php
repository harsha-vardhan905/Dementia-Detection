<?php
/**
 * Get Cognitive Test Results API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/CognitiveService.php';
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
$sessionId = isset($_GET['session_id']) ? $_GET['session_id'] : null;

if (!$sessionId) {
    Response::error('Missing required parameter: session_id');
}

$cognitiveService = new CognitiveService();
$result = $cognitiveService->getResults($sessionId, $userId);

if ($result['success']) {
    Response::success($result['data'], 'Results retrieved successfully');
} else {
    Response::error('Failed to retrieve results', 500);
}

