<?php
/**
 * N-Back Test Submit API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/CognitiveService.php';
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

if (!isset($data['session_id']) || !isset($data['n_value']) || !isset($data['stimuli_sequence']) || !isset($data['user_responses'])) {
    Response::error('Missing required fields: session_id, n_value, stimuli_sequence, user_responses');
}

$sessionId = $data['session_id'];
$nValue = $data['n_value'];
$stimuliSequence = $data['stimuli_sequence'];
$userResponses = $data['user_responses'];
$reactionTimes = isset($data['reaction_times']) ? $data['reaction_times'] : [];

$cognitiveService = new CognitiveService();
$result = $cognitiveService->saveNBackResult($userId, $sessionId, $nValue, $stimuliSequence, $userResponses, $reactionTimes);

if ($result['success']) {
    Response::success($result['data'], 'N-Back result saved successfully', 201);
} else {
    Response::error($result['message'], 500);
}

