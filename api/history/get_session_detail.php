<?php
/**
 * API Endpoint: Get Test Session Detail
 * 
 * File location: dementia_early_check/dementia_early_check/api/history/get_session_detail.php
 * 
 * Expected Request:
 * POST with JSON body: {"session_id": "123"}
 */

header('Content-Type: application/json; charset=utf-8');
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

// Read session_id from multiple sources (JSON, POST, GET) for flexibility
$sessionId = null;

// Try JSON input first
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

if (isset($input) && is_array($input) && isset($input['session_id'])) {
    $sessionId = intval($input['session_id']);
    error_log("get_session_detail.php - Got session_id from JSON: $sessionId");
} elseif (isset($_POST['session_id'])) {
    $sessionId = intval($_POST['session_id']);
    error_log("get_session_detail.php - Got session_id from POST: $sessionId");
} elseif (isset($_GET['session_id'])) {
    $sessionId = intval($_GET['session_id']);
    error_log("get_session_detail.php - Got session_id from GET: $sessionId");
}

// Validate session_id
if ($sessionId === null || $sessionId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Session ID is required and must be a positive number'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $conn->close();
    exit;
}

try {
    // Get session details
    $query = "SELECT 
                session_id,
                user_id,
                test_type,
                start_time,
                end_time,
                overall_status,
                summary_observations,
                created_at
              FROM test_sessions
              WHERE session_id = ?";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $sessionId);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Session not found'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $stmt->close();
        $conn->close();
        exit;
    }
    
    $session = $result->fetch_assoc();
    $stmt->close();
    
    // Get test-specific details based on test_type - REAL-TIME DATA from database
    $testDetails = null;
    $testType = strtolower(trim($session['test_type']));
    
    // Log for debugging
    error_log("get_session_detail.php - Processing test type: '$testType' for session_id: $sessionId");
    
    if ($testType === 'memory') {
        // Get memory test details - REAL-TIME from database
        $query = "SELECT 
                    accuracy_score,
                    target_sequence,
                    user_sequence,
                    created_at
                  FROM number_recall_tests
                  WHERE session_id = ?
                  ORDER BY created_at DESC
                  LIMIT 1";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $sessionId);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $accuracyScore = $row['accuracy_score'] !== null ? floatval($row['accuracy_score']) : null;
                $testDetails = [
                    'score' => $accuracyScore,
                    'accuracy' => $accuracyScore
                ];
                error_log("get_session_detail.php - Memory test - Score: $accuracyScore");
            } else {
                error_log("get_session_detail.php - Memory test - No results found for session_id: $sessionId");
            }
            $stmt->close();
        }
    } elseif ($testType === 'cognitive' || $testType === 'attention') {
        // Get attention/nback test details - REAL-TIME from database
        $query = "SELECT 
                    accuracy_score,
                    average_response_time,
                    created_at
                  FROM nback_tasks
                  WHERE session_id = ?
                  ORDER BY created_at DESC
                  LIMIT 1";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $sessionId);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $testDetails = [
                    'accuracy' => $row['accuracy_score'] !== null ? floatval($row['accuracy_score']) : null,
                    'avg_response_time' => $row['average_response_time'] !== null ? floatval($row['average_response_time']) : null
                ];
                error_log("get_session_detail.php - Attention test - Accuracy: {$testDetails['accuracy']}, Avg Time: {$testDetails['avg_response_time']}");
            } else {
                error_log("get_session_detail.php - Attention test - No results found for session_id: $sessionId");
            }
            $stmt->close();
        }
    } elseif ($testType === 'speech') {
        // Get speech test details with individual scores - REAL-TIME from database
        $query = "SELECT 
                    fluency_score,
                    lexical_score,
                    pronunciation_score,
                    created_at
                  FROM speech_tests
                  WHERE session_id = ?
                  ORDER BY created_at DESC
                  LIMIT 1";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $sessionId);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $avgScore = null;
                $scores = [];
                if ($row['fluency_score'] !== null) $scores[] = floatval($row['fluency_score']);
                if ($row['lexical_score'] !== null) $scores[] = floatval($row['lexical_score']);
                if ($row['pronunciation_score'] !== null) $scores[] = floatval($row['pronunciation_score']);
                if (!empty($scores)) {
                    $avgScore = array_sum($scores) / count($scores);
                }
                $testDetails = [
                    'score' => $avgScore,
                    'fluency_score' => $row['fluency_score'] !== null ? floatval($row['fluency_score']) : null,
                    'lexical_score' => $row['lexical_score'] !== null ? floatval($row['lexical_score']) : null,
                    'pronunciation_score' => $row['pronunciation_score'] !== null ? floatval($row['pronunciation_score']) : null
                ];
                error_log("get_session_detail.php - Speech test - Overall: $avgScore, Fluency: {$testDetails['fluency_score']}, Lexical: {$testDetails['lexical_score']}, Pronunciation: {$testDetails['pronunciation_score']}");
            } else {
                error_log("get_session_detail.php - Speech test - No results found for session_id: $sessionId");
            }
            $stmt->close();
        }
    } else {
        error_log("get_session_detail.php - Unknown test type: '$testType'");
    }
    
    // Get risk assessment - calculate in REAL-TIME based on user's LATEST test results
    // This ensures the risk score reflects the user's current cognitive state
    $riskAssessment = null;
    
    // First, get user_id from session
    $userId = intval($session['user_id']);
    
    if ($userId > 0) {
        // Calculate risk score in REAL-TIME from user's LATEST test results (most recent attempt of each test)
        $scores = [];
        
        // Get LATEST memory score (most recent attempt) - REAL-TIME from database
        $query = "SELECT nrt.accuracy_score 
                  FROM number_recall_tests nrt
                  INNER JOIN test_sessions ts ON nrt.session_id = ts.session_id
                  WHERE ts.user_id = ? AND nrt.accuracy_score IS NOT NULL
                  ORDER BY nrt.created_at DESC
                  LIMIT 1";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            if (($row = $result->fetch_assoc()) && $row['accuracy_score'] !== null) {
                $scores['memory'] = floatval($row['accuracy_score']);
                error_log("get_session_detail.php - Latest Memory Score: {$scores['memory']}");
            }
            $stmt->close();
        }
        
        // Get LATEST attention score (most recent attempt) - REAL-TIME from database
        $query = "SELECT nbt.accuracy_score 
                  FROM nback_tasks nbt
                  INNER JOIN test_sessions ts ON nbt.session_id = ts.session_id
                  WHERE ts.user_id = ? AND nbt.accuracy_score IS NOT NULL
                  ORDER BY nbt.created_at DESC
                  LIMIT 1";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            if (($row = $result->fetch_assoc()) && $row['accuracy_score'] !== null) {
                $scores['attention'] = floatval($row['accuracy_score']);
                error_log("get_session_detail.php - Latest Attention Score: {$scores['attention']}");
            }
            $stmt->close();
        }
        
        // Get LATEST speech score (most recent attempt) - REAL-TIME from database
        $query = "SELECT st.fluency_score, st.lexical_score, st.pronunciation_score 
                  FROM speech_tests st
                  INNER JOIN test_sessions ts ON st.session_id = ts.session_id
                  WHERE ts.user_id = ? 
                    AND (st.fluency_score IS NOT NULL OR st.lexical_score IS NOT NULL OR st.pronunciation_score IS NOT NULL)
                  ORDER BY st.created_at DESC
                  LIMIT 1";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $speechScores = [];
                if ($row['fluency_score'] !== null) $speechScores[] = floatval($row['fluency_score']);
                if ($row['lexical_score'] !== null) $speechScores[] = floatval($row['lexical_score']);
                if ($row['pronunciation_score'] !== null) $speechScores[] = floatval($row['pronunciation_score']);
                if (!empty($speechScores)) {
                    $scores['speech'] = array_sum($speechScores) / count($speechScores);
                    error_log("get_session_detail.php - Latest Speech Score: {$scores['speech']}");
                }
            }
            $stmt->close();
        }
        
        // Calculate risk score if all three tests are completed (using LATEST attempts)
        $hasMemory = isset($scores['memory']);
        $hasAttention = isset($scores['attention']);
        $hasSpeech = isset($scores['speech']);
        
        if ($hasMemory && $hasAttention && $hasSpeech) {
            // All three tests completed - calculate risk score in REAL-TIME from latest results
            $avgScore = array_sum($scores) / count($scores);
            $riskScore = round(100 - $avgScore);
            $riskScore = max(0, min(100, $riskScore)); // Clamp between 0-100
            
            // Determine risk level based on score
            if ($riskScore >= 60) {
                $riskLevel = 'High';
                $explanation = 'Based on your most recent test attempts, there are significant risk indicators. Consider consulting a healthcare professional.';
            } elseif ($riskScore >= 40) {
                $riskLevel = 'High';
                $explanation = 'Based on your most recent test attempts, there are elevated risk indicators. Monitor your cognitive health regularly.';
            } elseif ($riskScore >= 25) {
                $riskLevel = 'Medium';
                $explanation = 'Based on your most recent test attempts, some scores are below average. Continue monitoring your cognitive health.';
            } else {
                $riskLevel = 'Low';
                $explanation = 'Based on your most recent test attempts, your cognitive functions are within normal range. Keep up the good work!';
            }
            
            $riskAssessment = [
                'risk_score' => $riskScore,
                'risk_level' => $riskLevel,
                'explanation' => $explanation
            ];
            
            error_log("get_session_detail.php - Risk Score Calculated: $riskScore, Level: $riskLevel (based on latest test attempts)");
        } else {
            error_log("get_session_detail.php - Cannot calculate risk score - Missing tests. Memory: " . ($hasMemory ? 'Yes' : 'No') . ", Attention: " . ($hasAttention ? 'Yes' : 'No') . ", Speech: " . ($hasSpeech ? 'Yes' : 'No'));
        }
    }
    
    // Return success response
    $responseData = [
        'success' => true,
        'message' => 'Session details retrieved successfully',
        'data' => [
            'session' => [
                'session_id' => intval($session['session_id']),
                'test_type' => $session['test_type'],
                'start_time' => $session['start_time'],
                'end_time' => $session['end_time'],
                'overall_status' => $session['overall_status'],
                'summary_observations' => $session['summary_observations'],
                'created_at' => $session['created_at']
            ],
            'test_details' => $testDetails,
            'risk_assessment' => $riskAssessment
        ]
    ];
    
    // Ensure clean JSON output
    echo json_encode($responseData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve session details: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

$conn->close();
?>
