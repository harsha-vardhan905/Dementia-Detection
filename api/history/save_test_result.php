<?php
/**
 * API Endpoint: Save Test Result (Memory, Attention, Speech)
 * 
 * File location: dementia_early_check/dementia_early_check/api/history/save_test_result.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$host = 'localhost';
$dbname = 'dementia';
$username = 'root';
$password = '';

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if ($input === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = $_POST;
}

if (!isset($input['session_id']) || empty($input['session_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Session ID is required'
    ]);
    $conn->close();
    exit;
}

$sessionId = intval($input['session_id']);
$testType = strtolower($input['test_type'] ?? '');

if ($sessionId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid session ID'
    ]);
    $conn->close();
    exit;
}

try {
    if ($testType === 'memory') {
        $targetSequence = json_encode($input['target_sequence'] ?? '');
        $userSequence = json_encode($input['user_sequence'] ?? '');
        $accuracyScore = floatval($input['score'] ?? 0);
        
        $query = "INSERT INTO number_recall_tests 
                  (session_id, target_sequence, user_sequence, accuracy_score)
                  VALUES (?, ?, ?, ?)";
        
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("issd", $sessionId, $targetSequence, $userSequence, $accuracyScore);
        
    } elseif ($testType === 'cognitive') {
        $accuracyScore = floatval($input['accuracy'] ?? 0);
        $avgResponseTime = floatval($input['avg_response_time'] ?? 0);
        $nValue = intval($input['n_value'] ?? 1);
        $stimuliSequence = json_encode($input['stimuli_sequence'] ?? []);
        $userResponses = json_encode($input['user_responses'] ?? []);
        
        $query = "INSERT INTO nback_tasks 
                  (session_id, n_value, stimuli_sequence, user_responses, accuracy_score, average_response_time)
                  VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("isssdd", $sessionId, $nValue, $stimuliSequence, $userResponses, $accuracyScore, $avgResponseTime);
        
    } elseif ($testType === 'speech') {
        $fluencyScore = floatval($input['fluency_score'] ?? 0);
        $lexicalScore = floatval($input['lexical_score'] ?? 0);
        $pronunciationScore = floatval($input['pronunciation_score'] ?? 0);
        
        if ($fluencyScore == 0 && $lexicalScore == 0 && $pronunciationScore == 0) {
            $avgScore = floatval($input['score'] ?? 0);
            $fluencyScore = $avgScore;
            $lexicalScore = $avgScore;
            $pronunciationScore = $avgScore;
        }
        
        $taskType = $input['task_type'] ?? 'picture_description';
        $audioFileUrl = $input['audio_file_url'] ?? null;
        $transcript = $input['transcript'] ?? null;
        $aiObservations = $input['ai_observations'] ?? null;
        
        $query = "INSERT INTO speech_tests 
                  (session_id, task_type, audio_file_url, transcript, fluency_score, lexical_score, pronunciation_score, ai_observations)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("isssddds", $sessionId, $taskType, $audioFileUrl, $transcript, $fluencyScore, $lexicalScore, $pronunciationScore, $aiObservations);
        
    } else {
        throw new Exception("Invalid test type: $testType");
    }
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $resultId = $conn->insert_id;
    $stmt->close();
    
    // Calculate and save risk assessment
    calculateAndSaveRiskScore($conn, $sessionId, $testType, $input);
    
    echo json_encode([
        'success' => true,
        'message' => 'Test result saved successfully',
        'data' => [
            'result_id' => $resultId
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save test result: ' . $e->getMessage()
    ]);
}

$conn->close();

function calculateAndSaveRiskScore($conn, $sessionId, $testType, $input) {
    try {
        // Get user_id from session
        $query = "SELECT user_id FROM test_sessions WHERE session_id = ?";
        $stmt = $conn->prepare($query);
        $userId = null;
        if ($stmt) {
            $stmt->bind_param("i", $sessionId);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $userId = intval($row['user_id']);
            }
            $stmt->close();
        }
        
        if ($userId === null) {
            return; // Cannot calculate without user_id
        }
        
        // Get ALL test results for this USER (not just this session) to calculate overall risk
        $scores = [];
        
        // Get latest memory score for this user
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
            if ($row = $result->fetch_assoc() && $row['accuracy_score'] !== null) {
                $scores['memory'] = floatval($row['accuracy_score']);
            }
            $stmt->close();
        }
        
        // Get latest attention/cognitive score for this user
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
            if ($row = $result->fetch_assoc() && $row['accuracy_score'] !== null) {
                $scores['attention'] = floatval($row['accuracy_score']);
            }
            $stmt->close();
        }
        
        // Get latest speech score for this user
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
                }
            }
            $stmt->close();
        }
        
        // Calculate risk score ONLY if all three tests are completed
        $riskScore = null;
        $riskLevel = 'Low';
        $explanation = '';
        
        $hasMemory = isset($scores['memory']);
        $hasAttention = isset($scores['attention']);
        $hasSpeech = isset($scores['speech']);
        
        if ($hasMemory && $hasAttention && $hasSpeech) {
            // All three tests completed - calculate overall risk score
            $avgScore = array_sum($scores) / count($scores);
            $riskScore = round(100 - $avgScore);
            
            if ($riskScore >= 50) {
                $riskLevel = 'High';
                $explanation = 'Based on all three test results, there are elevated risk indicators. Please consult with a healthcare professional.';
            } elseif ($riskScore >= 25) {
                $riskLevel = 'Medium';
                $explanation = 'Based on all three test results, some scores are below average. Monitor your cognitive health regularly.';
            } else {
                $riskLevel = 'Low';
                $explanation = 'Based on all three test results, your cognitive functions are within normal range. Continue regular monitoring.';
            }
        } else {
            // Not all tests completed - don't calculate risk score yet
            $explanation = 'Complete all three tests (Memory, Speech, Attention) to get your overall risk assessment.';
        }
        
        // Save or update risk assessment for the user (not just this session)
        if ($riskScore !== null) {
            // First, try to find the most recent session that has all three test types
            $latestSessionQuery = "SELECT ts.session_id 
                                   FROM test_sessions ts
                                   WHERE ts.user_id = ?
                                   AND EXISTS (SELECT 1 FROM number_recall_tests nrt WHERE nrt.session_id = ts.session_id)
                                   AND EXISTS (SELECT 1 FROM nback_tasks nbt WHERE nbt.session_id = ts.session_id)
                                   AND EXISTS (SELECT 1 FROM speech_tests st WHERE st.session_id = ts.session_id)
                                   ORDER BY ts.created_at DESC
                                   LIMIT 1";
            $latestStmt = $conn->prepare($latestSessionQuery);
            $targetSessionId = $sessionId; // Default to current session
            
            if ($latestStmt) {
                $latestStmt->bind_param("i", $userId);
                $latestStmt->execute();
                $latestResult = $latestStmt->get_result();
                if ($row = $latestResult->fetch_assoc()) {
                    $targetSessionId = intval($row['session_id']);
                }
                $latestStmt->close();
            }
            
            // Check if risk assessment already exists for this user
            $checkQuery = "SELECT ra.risk_id 
                          FROM risk_assessments ra
                          INNER JOIN test_sessions ts ON ra.session_id = ts.session_id
                          WHERE ts.user_id = ?
                          ORDER BY ra.created_at DESC
                          LIMIT 1";
            $checkStmt = $conn->prepare($checkQuery);
            if ($checkStmt) {
                $checkStmt->bind_param("i", $userId);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                
                if ($checkResult->num_rows > 0) {
                    // Update existing risk assessment for this user
                    $row = $checkResult->fetch_assoc();
                    $riskId = intval($row['risk_id']);
                    
                    $updateQuery = "UPDATE risk_assessments 
                                   SET session_id = ?, risk_score = ?, risk_level = ?, explanation = ?
                                   WHERE risk_id = ?";
                    $updateStmt = $conn->prepare($updateQuery);
                    if ($updateStmt) {
                        $updateStmt->bind_param("iissi", $targetSessionId, $riskScore, $riskLevel, $explanation, $riskId);
                        $updateStmt->execute();
                        $updateStmt->close();
                    }
                } else {
                    // Insert new risk assessment
                    $insertQuery = "INSERT INTO risk_assessments 
                                   (session_id, risk_score, risk_level, explanation)
                                   VALUES (?, ?, ?, ?)";
                    $insertStmt = $conn->prepare($insertQuery);
                    if ($insertStmt) {
                        $insertStmt->bind_param("iiss", $targetSessionId, $riskScore, $riskLevel, $explanation);
                        $insertStmt->execute();
                        $insertStmt->close();
                    }
                }
                $checkStmt->close();
            }
            
            // Also save to current session for reference
            $currentSessionQuery = "SELECT risk_id FROM risk_assessments WHERE session_id = ?";
            $currentStmt = $conn->prepare($currentSessionQuery);
            if ($currentStmt) {
                $currentStmt->bind_param("i", $sessionId);
                $currentStmt->execute();
                $currentResult = $currentStmt->get_result();
                
                if ($currentResult->num_rows == 0) {
                    // Insert for current session too
                    $insertCurrentQuery = "INSERT INTO risk_assessments 
                                          (session_id, risk_score, risk_level, explanation)
                                          VALUES (?, ?, ?, ?)";
                    $insertCurrentStmt = $conn->prepare($insertCurrentQuery);
                    if ($insertCurrentStmt) {
                        $insertCurrentStmt->bind_param("iiss", $sessionId, $riskScore, $riskLevel, $explanation);
                        $insertCurrentStmt->execute();
                        $insertCurrentStmt->close();
                    }
                }
                $currentStmt->close();
            }
        }
        
    } catch (Exception $e) {
        error_log("Error calculating risk score: " . $e->getMessage());
    }
}
?>

