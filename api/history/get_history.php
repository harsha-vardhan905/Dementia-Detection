<?php
/**
 * API Endpoint: Get User Test History
 * 
 * File location: dementia_early_check/dementia_early_check/api/history/get_history.php
 * 
 * Expected Request:
 * POST with JSON body: {"user_id": "123"}
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Database configuration - adjust these values to match your setup
$host = 'localhost';
$dbname = 'dementia';
$username = 'root';
$password = '';

// Try to connect to database
try {
    $conn = new mysqli($host, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to utf8mb4
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// If JSON decode failed, try to get from POST
if ($input === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = $_POST;
}

// Validate input
if (!isset($input['user_id']) || empty($input['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'User ID is required'
    ]);
    $conn->close();
    exit;
}

$userId = intval($input['user_id']);

if ($userId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid user ID'
    ]);
    $conn->close();
    exit;
}

try {
    // Query to get all test sessions for the user, ordered by most recent first
    $query = "SELECT 
                session_id,
                test_type,
                start_time,
                end_time,
                overall_status,
                summary_observations,
                created_at
              FROM test_sessions
              WHERE user_id = ?
              ORDER BY created_at DESC";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $userId);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    $sessions = [];
    while ($row = $result->fetch_assoc()) {
        $sessionId = intval($row['session_id']);
        $testType = strtolower(trim($row['test_type'] ?? ''));
        $score = null;
        
        // Get real-time score from database based on test type
        if ($testType === 'memory') {
            $scoreQuery = "SELECT accuracy_score FROM number_recall_tests 
                          WHERE session_id = ? ORDER BY created_at DESC LIMIT 1";
            $scoreStmt = $conn->prepare($scoreQuery);
            if ($scoreStmt) {
                $scoreStmt->bind_param("i", $sessionId);
                if ($scoreStmt->execute()) {
                    $scoreResult = $scoreStmt->get_result();
                    if ($scoreRow = $scoreResult->fetch_assoc()) {
                        if ($scoreRow['accuracy_score'] !== null) {
                            $score = floatval($scoreRow['accuracy_score']);
                        }
                    }
                }
                $scoreStmt->close();
            }
        } elseif ($testType === 'cognitive' || $testType === 'attention') {
            $scoreQuery = "SELECT accuracy_score FROM nback_tasks 
                          WHERE session_id = ? ORDER BY created_at DESC LIMIT 1";
            $scoreStmt = $conn->prepare($scoreQuery);
            if ($scoreStmt) {
                $scoreStmt->bind_param("i", $sessionId);
                if ($scoreStmt->execute()) {
                    $scoreResult = $scoreStmt->get_result();
                    if ($scoreRow = $scoreResult->fetch_assoc()) {
                        if ($scoreRow['accuracy_score'] !== null) {
                            $score = floatval($scoreRow['accuracy_score']);
                        }
                    }
                }
                $scoreStmt->close();
            }
        } elseif ($testType === 'speech') {
            $scoreQuery = "SELECT fluency_score, lexical_score, pronunciation_score 
                          FROM speech_tests 
                          WHERE session_id = ? ORDER BY created_at DESC LIMIT 1";
            $scoreStmt = $conn->prepare($scoreQuery);
            if ($scoreStmt) {
                $scoreStmt->bind_param("i", $sessionId);
                if ($scoreStmt->execute()) {
                    $scoreResult = $scoreStmt->get_result();
                    if ($scoreRow = $scoreResult->fetch_assoc()) {
                        $scores = [];
                        if ($scoreRow['fluency_score'] !== null && $scoreRow['fluency_score'] > 0) {
                            $scores[] = floatval($scoreRow['fluency_score']);
                        }
                        if ($scoreRow['lexical_score'] !== null && $scoreRow['lexical_score'] > 0) {
                            $scores[] = floatval($scoreRow['lexical_score']);
                        }
                        if ($scoreRow['pronunciation_score'] !== null && $scoreRow['pronunciation_score'] > 0) {
                            $scores[] = floatval($scoreRow['pronunciation_score']);
                        }
                        if (!empty($scores)) {
                            $score = array_sum($scores) / count($scores);
                        }
                    }
                }
                $scoreStmt->close();
            }
        }
        
        $sessions[] = [
            'session_id' => $sessionId,
            'test_type' => $row['test_type'] ?? '',
            'start_time' => $row['start_time'] ?? null,
            'end_time' => $row['end_time'] ?? null,
            'overall_status' => $row['overall_status'] ?? null,
            'summary_observations' => $row['summary_observations'] ?? null,
            'created_at' => $row['created_at'] ?? '',
            'score' => $score  // Real-time score from database
        ];
    }
    
    $stmt->close();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'History retrieved successfully',
        'data' => [
            'sessions' => $sessions
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve history: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
