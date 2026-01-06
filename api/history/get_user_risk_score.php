<?php
/**
 * API Endpoint: Get User Overall Risk Score
 * 
 * File location: dementia_early_check/dementia_early_check/api/history/get_user_risk_score.php
 * 
 * Expected Request:
 * POST with JSON body: {"user_id": "123"}
 * 
 * This endpoint:
 * 1. Gets the LATEST/MOST RECENT attempt from each test type (Memory, Attention, Speech)
 * 2. Calculates AI risk score based on these latest results
 * 3. Returns risk score only if all three tests have been attempted at least once
 * 
 * Risk Score Calculation:
 * - Uses the most recent attempt of each test type (even if done at different times)
 * - Risk Score = 100 - Average of (Memory + Attention + Speech scores)
 * - Lower performance = Higher risk score
 */

// Start output buffering to catch any accidental output
ob_start();

// Disable error display to prevent output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set headers first - MUST be before any output
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use POST.'
    ]);
    exit;
}

// Database configuration
$host = 'localhost';
$dbname = 'dementia';
$username = 'root';
$password = '';

$conn = null;

// Function to send JSON response and exit
function sendResponse($success, $message, $data = null) {
    // Clear any previous output buffer
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
    // Check for JSON encoding errors
    if ($json === false) {
        $errorResponse = [
            'success' => false,
            'message' => 'Error encoding response: ' . json_last_error_msg()
        ];
        echo json_encode($errorResponse, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        echo $json;
    }
    
    exit;
}

// Connect to database
try {
    $conn = new mysqli($host, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        sendResponse(false, 'Database connection failed: ' . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    sendResponse(false, 'Database connection failed: ' . $e->getMessage());
}

// Get JSON input
$rawInput = file_get_contents('php://input');

// Log raw input for debugging
error_log("get_user_risk_score.php - Raw input received: " . $rawInput);
error_log("get_user_risk_score.php - Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'not set'));
error_log("get_user_risk_score.php - Request method: " . $_SERVER['REQUEST_METHOD']);

$input = json_decode($rawInput, true);

// Log JSON decode result
if ($input === null) {
    error_log("get_user_risk_score.php - JSON decode failed: " . json_last_error_msg());
    error_log("get_user_risk_score.php - Raw input length: " . strlen($rawInput));
}

// If JSON decode failed, try POST data
if ($input === null) {
    if (!empty($_POST)) {
        $input = $_POST;
        error_log("get_user_risk_score.php - Using POST data instead of JSON");
    } else if (!empty($rawInput)) {
        // Try URL-encoded format
        parse_str($rawInput, $input);
        error_log("get_user_risk_score.php - Tried URL-encoded parsing");
    }
}

// Log what we got
error_log("get_user_risk_score.php - Parsed input: " . print_r($input, true));

// Validate input - try multiple possible key names
$userId = null;

if (isset($input) && is_array($input)) {
    // Try different possible key names
    if (isset($input['user_id'])) {
        $userId = $input['user_id'];
    } elseif (isset($input['userId'])) {
        $userId = $input['userId'];
    } elseif (isset($input['userid'])) {
        $userId = $input['userid'];
    } elseif (isset($input['id'])) {
        $userId = $input['id'];
    }
}

// Convert to integer
if ($userId !== null) {
    $userId = intval($userId);
}

// Validate user ID
if ($userId === null || $userId <= 0) {
    if ($conn) $conn->close();
    error_log("get_user_risk_score.php - Invalid or missing user_id. Input keys: " . (isset($input) && is_array($input) ? implode(', ', array_keys($input)) : 'not an array'));
    sendResponse(false, 'User ID is required. Please ensure you are logged in.');
}

error_log("get_user_risk_score.php - Valid user ID: $userId");

try {
    $latestScores = [];
    
    // ============================================
    // Get LATEST Memory Test Score (Most Recent Attempt)
    // ============================================
    $query = "SELECT nrt.accuracy_score, nrt.created_at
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
        if ($row = $result->fetch_assoc()) {
            $latestScores['memory'] = [
                'score' => floatval($row['accuracy_score']),
                'date' => $row['created_at']
            ];
        }
        $stmt->close();
    }
    
    // ============================================
    // Get LATEST Attention Test Score (Most Recent Attempt)
    // ============================================
    $query = "SELECT nbt.accuracy_score, nbt.created_at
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
        if ($row = $result->fetch_assoc()) {
            $latestScores['attention'] = [
                'score' => floatval($row['accuracy_score']),
                'date' => $row['created_at']
            ];
        }
        $stmt->close();
    }
    
    // ============================================
    // Get LATEST Speech Test Score (Most Recent Attempt)
    // ============================================
    $query = "SELECT st.fluency_score, st.lexical_score, st.pronunciation_score, st.created_at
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
            $testScores = [];
            if ($row['fluency_score'] !== null) $testScores[] = floatval($row['fluency_score']);
            if ($row['lexical_score'] !== null) $testScores[] = floatval($row['lexical_score']);
            if ($row['pronunciation_score'] !== null) $testScores[] = floatval($row['pronunciation_score']);
            
            if (!empty($testScores)) {
                $avgSpeechScore = array_sum($testScores) / count($testScores);
                $latestScores['speech'] = [
                    'score' => $avgSpeechScore,
                    'date' => $row['created_at']
                ];
            }
        }
        $stmt->close();
    }
    
    // ============================================
    // Check if all three tests have been attempted
    // ============================================
    $hasMemory = isset($latestScores['memory']);
    $hasAttention = isset($latestScores['attention']);
    $hasSpeech = isset($latestScores['speech']);
    
    $allTestsCompleted = $hasMemory && $hasAttention && $hasSpeech;
    
    // ============================================
    // Calculate AI Risk Score (if all tests completed)
    // ============================================
    $riskScore = null;
    $riskLevel = null;
    $explanation = '';
    
    if ($allTestsCompleted) {
        // Get the latest scores from each test type
        $memoryScore = $latestScores['memory']['score'];
        $attentionScore = $latestScores['attention']['score'];
        $speechScore = $latestScores['speech']['score'];
        
        // Calculate average performance score
        $avgScore = ($memoryScore + $attentionScore + $speechScore) / 3;
        
        // Calculate risk score: Lower performance = Higher risk
        // Risk Score = 100 - Average Performance
        $riskScore = round(100 - $avgScore);
        $riskScore = max(0, min(100, $riskScore)); // Clamp between 0-100
        
        // Determine risk level and explanation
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
        
        // Log for debugging
        error_log("User $userId - Risk Score: $riskScore, Level: $riskLevel");
        error_log("User $userId - Latest Scores - Memory: $memoryScore, Attention: $attentionScore, Speech: $speechScore");
    } else {
        // Not all tests completed
        $missingTests = [];
        if (!$hasMemory) $missingTests[] = 'Memory';
        if (!$hasAttention) $missingTests[] = 'Attention';
        if (!$hasSpeech) $missingTests[] = 'Speech';
        
        $explanation = 'Complete all three tests (' . implode(', ', $missingTests) . ' remaining) to get your overall risk assessment.';
        error_log("User $userId - Cannot calculate risk score - Missing: " . implode(', ', $missingTests));
    }
    
    // ============================================
    // Prepare Response Data
    // ============================================
    // Ensure all values are properly formatted for JSON
    $responseData = [
        'all_tests_completed' => (bool)$allTestsCompleted,
        'risk_score' => $riskScore !== null ? (int)$riskScore : null,
        'risk_level' => $riskLevel !== null ? (string)$riskLevel : null,
        'explanation' => $explanation !== null ? (string)$explanation : null,
        'test_scores' => [
            'memory' => $hasMemory ? (float)$latestScores['memory']['score'] : null,
            'attention' => $hasAttention ? (float)$latestScores['attention']['score'] : null,
            'speech' => $hasSpeech ? (float)$latestScores['speech']['score'] : null
        ]
    ];
    
    // Log the response data for debugging
    error_log("get_user_risk_score.php - Response data: " . json_encode($responseData));
    
    sendResponse(true, 'Risk score retrieved successfully', $responseData);
    
} catch (Exception $e) {
    error_log("get_user_risk_score.php - Exception: " . $e->getMessage());
    error_log("get_user_risk_score.php - Stack trace: " . $e->getTraceAsString());
    
    if ($conn) {
        $conn->close();
    }
    
    sendResponse(false, 'Failed to retrieve risk score: ' . $e->getMessage());
}

// Cleanup
if ($conn) {
    $conn->close();
}
?>
