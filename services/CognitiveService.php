<?php
/**
 * Cognitive Test Service (N-Back)
 */

require_once __DIR__ . '/../config/db.php';

class CognitiveService {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Save N-Back test result
     */
    public function saveNBackResult($userId, $sessionId, $nValue, $stimuliSequence, $userResponses, $reactionTimes = []) {
        // Calculate accuracy
        $totalTrials = count($stimuliSequence);
        $correctTrials = 0;
        
        // Compare stimuli sequence with user responses (simplified - adjust based on your logic)
        if (is_array($stimuliSequence) && is_array($userResponses)) {
            // This is a simplified comparison - adjust based on your N-Back logic
            $correctTrials = count(array_intersect_assoc($stimuliSequence, $userResponses));
        }
        
        $accuracyScore = $totalTrials > 0 ? ($correctTrials / $totalTrials) * 100 : 0;
        $avgReactionTime = count($reactionTimes) > 0 ? array_sum($reactionTimes) / count($reactionTimes) : 0;

        $stimuliJson = is_array($stimuliSequence) ? json_encode($stimuliSequence) : $stimuliSequence;
        $responsesJson = is_array($userResponses) ? json_encode($userResponses) : $userResponses;

        $stmt = $this->conn->prepare("
            INSERT INTO nback_tasks (session_id, n_value, stimuli_sequence, user_responses, accuracy_score, average_response_time) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        if ($stmt->execute([
            $sessionId, 
            $nValue, 
            $stimuliJson,
            $responsesJson,
            $accuracyScore,
            $avgReactionTime
        ])) {
            return [
                'success' => true,
                'data' => [
                    'accuracy_score' => round($accuracyScore, 2),
                    'average_response_time' => round($avgReactionTime, 2)
                ]
            ];
        }

        return ['success' => false, 'message' => 'Failed to save N-Back result'];
    }

    /**
     * Get cognitive test results
     */
    public function getResults($sessionId, $userId) {
        // Verify session belongs to user
        $sessionStmt = $this->conn->prepare("SELECT session_id FROM test_sessions WHERE session_id = ? AND user_id = ?");
        $sessionStmt->execute([$sessionId, $userId]);
        if (!$sessionStmt->fetch()) {
            return ['success' => false, 'message' => 'Session not found'];
        }
        
        $stmt = $this->conn->prepare("
            SELECT * FROM nback_tasks 
            WHERE session_id = ?
            ORDER BY created_at ASC
        ");
        
        $stmt->execute([$sessionId]);
        $results = $stmt->fetchAll();

        return [
            'success' => true,
            'data' => $results
        ];
    }
}

