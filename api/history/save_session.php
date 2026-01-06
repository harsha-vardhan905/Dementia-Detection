<?php
/**
 * API Endpoint: Save Test Session
 * 
 * File location: dementia_early_check/dementia_early_check/api/history/save_session.php
 * 
 * Expected Request:
 * POST with JSON body: {
 *   "user_id": "123",
 *   "test_type": "memory",  // "speech", "memory", or "cognitive"
 *   "start_time": "2024-01-15 10:30:00",
 *   "end_time": "2024-01-15 10:35:00",
 *   "overall_status": "completed",
 *   "summary_observations": "Test completed successfully"
 * }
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

// Validate required fields
if (!isset($input['user_id']) || empty($input['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'User ID is required'
    ]);
    $conn->close();
    exit;
}

if (!isset($input['test_type']) || empty($input['test_type'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Test type is required'
    ]);
    $conn->close();
    exit;
}

$userId = intval($input['user_id']);
$testType = $input['test_type'];
$startTime = isset($input['start_time']) ? $input['start_time'] : null;
$endTime = isset($input['end_time']) ? $input['end_time'] : null;
$overallStatus = isset($input['overall_status']) ? $input['overall_status'] : 'completed';
$summaryObservations = isset($input['summary_observations']) ? $input['summary_observations'] : null;

// Validate test_type
$allowedTypes = ['speech', 'memory', 'cognitive'];
if (!in_array(strtolower($testType), $allowedTypes)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid test type. Must be: speech, memory, or cognitive'
    ]);
    $conn->close();
    exit;
}

// Validate status
$allowedStatuses = ['in_progress', 'completed', 'cancelled'];
if (!in_array(strtolower($overallStatus), $allowedStatuses)) {
    $overallStatus = 'completed'; // Default to completed
}

try {
    // Insert test session
    $query = "INSERT INTO test_sessions 
              (user_id, test_type, start_time, end_time, overall_status, summary_observations)
              VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("isssss", 
        $userId, 
        $testType, 
        $startTime, 
        $endTime, 
        $overallStatus, 
        $summaryObservations
    );
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $sessionId = $conn->insert_id;
    $stmt->close();
    
    // Return success response with session_id
    echo json_encode([
        'success' => true,
        'message' => 'Test session saved successfully',
        'data' => [
            'session_id' => $sessionId
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save test session: ' . $e->getMessage()
    ]);
}

$conn->close();
?>


