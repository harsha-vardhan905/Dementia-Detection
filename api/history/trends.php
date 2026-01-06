<?php
/**
 * Get User Trends API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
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
$days = isset($_GET['days']) ? intval($_GET['days']) : 30;

$db = new Database();
$conn = $db->getConnection();

$dateFrom = date('Y-m-d', strtotime("-$days days"));

// Get memory trends (number recall + pattern match)
$memoryStmt = $conn->prepare("
    SELECT DATE(created_at) as date, AVG(accuracy_score) as avg_score 
    FROM (
        SELECT created_at, accuracy_score FROM number_recall_tests nrt
        INNER JOIN test_sessions ts ON nrt.session_id = ts.session_id
        WHERE ts.user_id = ? AND nrt.created_at >= ?
        UNION ALL
        SELECT created_at, accuracy_score FROM pattern_match_tests pmt
        INNER JOIN test_sessions ts ON pmt.session_id = ts.session_id
        WHERE ts.user_id = ? AND pmt.created_at >= ?
    ) as memory_results
    GROUP BY DATE(date)
    ORDER BY date ASC
");
$memoryStmt->execute([$userId, $dateFrom, $userId, $dateFrom]);
$memoryTrends = $memoryStmt->fetchAll();

// Get cognitive trends
$cognitiveStmt = $conn->prepare("
    SELECT DATE(created_at) as date, AVG(accuracy_score) as avg_accuracy 
    FROM nback_tasks nbt
    INNER JOIN test_sessions ts ON nbt.session_id = ts.session_id
    WHERE ts.user_id = ? AND nbt.created_at >= ? 
    GROUP BY DATE(nbt.created_at)
    ORDER BY date ASC
");
$cognitiveStmt->execute([$userId, $dateFrom]);
$cognitiveTrends = $cognitiveStmt->fetchAll();

// Get speech trends
$speechStmt = $conn->prepare("
    SELECT DATE(st.created_at) as date, 
           AVG(st.fluency_score) as avg_fluency,
           AVG(st.lexical_score) as avg_lexical,
           AVG(st.pronunciation_score) as avg_pronunciation
    FROM speech_tests st
    INNER JOIN test_sessions ts ON st.session_id = ts.session_id
    WHERE ts.user_id = ? AND st.created_at >= ? 
    GROUP BY DATE(st.created_at)
    ORDER BY date ASC
");
$speechStmt->execute([$userId, $dateFrom]);
$speechTrends = $speechStmt->fetchAll();

// Get risk trends
$riskStmt = $conn->prepare("
    SELECT DATE(ra.created_at) as date, ra.risk_level, ra.risk_score
    FROM risk_assessments ra
    INNER JOIN test_sessions ts ON ra.session_id = ts.session_id
    WHERE ts.user_id = ? AND ra.created_at >= ? 
    ORDER BY date ASC
");
$riskStmt->execute([$userId, $dateFrom]);
$riskTrends = $riskStmt->fetchAll();

Response::success([
    'memory' => $memoryTrends,
    'cognitive' => $cognitiveTrends,
    'speech' => $speechTrends,
    'risk' => $riskTrends,
    'period_days' => $days
], 'Trends retrieved successfully');

