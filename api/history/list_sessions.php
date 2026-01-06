<?php
/**
 * List User Sessions API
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
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
$offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("
    SELECT * FROM test_sessions 
    WHERE user_id = ? 
    ORDER BY start_time DESC 
    LIMIT ? OFFSET ?
");
$stmt->execute([$userId, $limit, $offset]);
$sessions = $stmt->fetchAll();

$countStmt = $conn->prepare("SELECT COUNT(*) as total FROM test_sessions WHERE user_id = ?");
$countStmt->execute([$userId]);
$total = $countStmt->fetch()['total'];

Response::success([
    'sessions' => $sessions,
    'total' => $total,
    'limit' => $limit,
    'offset' => $offset
], 'Sessions retrieved successfully');

