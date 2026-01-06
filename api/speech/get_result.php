<?php
/**
 * Get Speech Result API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/SpeechService.php';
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
$resultId = isset($_GET['result_id']) ? $_GET['result_id'] : null;

if (!$resultId) {
    Response::error('Missing required parameter: result_id');
}

$speechService = new SpeechService();
$result = $speechService->getResult($resultId, $userId);

if ($result['success']) {
    Response::success($result['data'], 'Result retrieved successfully');
} else {
    Response::error($result['message'], 404);
}

