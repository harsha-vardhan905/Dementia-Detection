<?php
/**
 * Get Session Details with All Results API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../services/MemoryService.php';
require_once __DIR__ . '/../../services/CognitiveService.php';
require_once __DIR__ . '/../../services/SpeechService.php';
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
$sessionId = isset($_GET['session_id']) ? $_GET['session_id'] : null;

if (!$sessionId) {
    Response::error('Missing required parameter: session_id');
}

$db = new Database();
$conn = $db->getConnection();

// Get session info
$stmt = $conn->prepare("SELECT * FROM test_sessions WHERE session_id = ? AND user_id = ?");
$stmt->execute([$sessionId, $userId]);
$session = $stmt->fetch();

if (!$session) {
    Response::notFound('Session not found');
}

// Get all results
$memoryService = new MemoryService();
$memoryResults = $memoryService->getResults($sessionId, $userId);

$cognitiveService = new CognitiveService();
$cognitiveResults = $cognitiveService->getResults($sessionId, $userId);

// Get speech results
$speechStmt = $conn->prepare("SELECT * FROM speech_tests WHERE session_id = ?");
$speechStmt->execute([$sessionId]);
$speechResults = $speechStmt->fetchAll();

// Get risk assessment
$riskStmt = $conn->prepare("SELECT * FROM risk_assessments WHERE session_id = ? ORDER BY created_at DESC LIMIT 1");
$riskStmt->execute([$sessionId]);
$riskAssessment = $riskStmt->fetch();

Response::success([
    'session' => $session,
    'memory' => $memoryResults['success'] ? $memoryResults['data'] : null,
    'cognitive' => $cognitiveResults['success'] ? $cognitiveResults['data'] : null,
    'speech' => $speechResults,
    'risk_assessment' => $riskAssessment
], 'Session details retrieved successfully');

