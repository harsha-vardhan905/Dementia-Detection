<?php
/**
 * Get Risk Assessment API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/RiskService.php';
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
$assessmentId = isset($_GET['assessment_id']) ? $_GET['assessment_id'] : null;

if (!$assessmentId) {
    Response::error('Missing required parameter: assessment_id');
}

$riskService = new RiskService();
$result = $riskService->getRisk($assessmentId, $userId);

if ($result['success']) {
    Response::success($result['data'], 'Assessment retrieved successfully');
} else {
    Response::error($result['message'], 404);
}

