<?php
/**
 * Assess Dementia Risk API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/RiskService.php';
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

if (!isset($data['session_id'])) {
    Response::error('Missing required field: session_id');
}

$sessionId = $data['session_id'];

$riskService = new RiskService();
$result = $riskService->assessRisk($userId, $sessionId);

if ($result['success']) {
    Response::success($result['data'], 'Risk assessment completed', 201);
} else {
    Response::error($result['message'], 500);
}

