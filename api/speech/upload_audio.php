<?php
/**
 * Upload Speech Audio API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/SpeechService.php';
require_once __DIR__ . '/../../utils/TokenManager.php';
require_once __DIR__ . '/../../utils/Response.php';
require_once __DIR__ . '/../../utils/FileUploader.php';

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

if (!isset($_POST['session_id'])) {
    Response::error('Missing required field: session_id');
}

$sessionId = $_POST['session_id'];
$taskType = isset($_POST['task_type']) ? $_POST['task_type'] : 'picture_description';
$transcript = isset($_POST['transcript']) ? $_POST['transcript'] : null;

if (!isset($_FILES['audio'])) {
    Response::error('No audio file uploaded');
}

$speechService = new SpeechService();
$uploadResult = FileUploader::uploadAudio($_FILES['audio'], $userId);

if (!$uploadResult['success']) {
    Response::error($uploadResult['message'], 400);
}

// Store relative URL path instead of full filepath
$audioUrl = 'uploads/speech_audio/' . basename($uploadResult['filepath']);
$processResult = $speechService->processAudio($userId, $audioUrl, $sessionId, $taskType, $transcript);

if ($processResult['success']) {
    Response::success($processResult['data'], 'Audio uploaded and processed successfully', 201);
} else {
    Response::error($processResult['message'], 500);
}

