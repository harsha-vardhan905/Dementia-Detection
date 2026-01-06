<?php
/**
 * Memory Test Service
 */

require_once __DIR__ . '/../config/db.php';

class MemoryService {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Save number recall test result
     */
    public function saveNumberRecall($userId, $sessionId, $targetSequence, $userSequence) {
        // Calculate accuracy score
        $isCorrect = ($targetSequence === $userSequence);
        $accuracyScore = $isCorrect ? 100.0 : 0.0;
        
        // Convert sequences to JSON
        $targetSequenceJson = is_array($targetSequence) ? json_encode($targetSequence) : $targetSequence;
        $userSequenceJson = is_array($userSequence) ? json_encode($userSequence) : $userSequence;
        
        $stmt = $this->conn->prepare("
            INSERT INTO number_recall_tests (session_id, target_sequence, user_sequence, accuracy_score) 
            VALUES (?, ?, ?, ?)
        ");

        if ($stmt->execute([$sessionId, $targetSequenceJson, $userSequenceJson, $accuracyScore])) {
            return ['success' => true, 'message' => 'Number recall result saved', 'is_correct' => $isCorrect];
        }

        return ['success' => false, 'message' => 'Failed to save result'];
    }

    /**
     * Save pattern match test result
     */
    public function savePatternMatch($userId, $sessionId, $targetPattern, $userPattern) {
        // Calculate accuracy score
        $isCorrect = ($targetPattern === $userPattern);
        $accuracyScore = $isCorrect ? 100.0 : 0.0;
        
        $stmt = $this->conn->prepare("
            INSERT INTO pattern_match_tests (session_id, target_pattern, user_pattern, accuracy_score) 
            VALUES (?, ?, ?, ?)
        ");

        if ($stmt->execute([$sessionId, $targetPattern, $userPattern, $accuracyScore])) {
            return ['success' => true, 'message' => 'Pattern match result saved', 'is_correct' => $isCorrect];
        }

        return ['success' => false, 'message' => 'Failed to save result'];
    }

    /**
     * Get memory test results
     */
    public function getResults($sessionId, $userId) {
        // Verify session belongs to user
        $sessionStmt = $this->conn->prepare("SELECT session_id FROM test_sessions WHERE session_id = ? AND user_id = ?");
        $sessionStmt->execute([$sessionId, $userId]);
        if (!$sessionStmt->fetch()) {
            return ['success' => false, 'message' => 'Session not found'];
        }
        
        // Get number recall results
        $recallStmt = $this->conn->prepare("
            SELECT * FROM number_recall_tests 
            WHERE session_id = ?
            ORDER BY created_at ASC
        ");
        $recallStmt->execute([$sessionId]);
        $recallResults = $recallStmt->fetchAll();

        // Get pattern match results
        $patternStmt = $this->conn->prepare("
            SELECT * FROM pattern_match_tests 
            WHERE session_id = ?
            ORDER BY created_at ASC
        ");
        $patternStmt->execute([$sessionId]);
        $patternResults = $patternStmt->fetchAll();

        // Calculate overall scores
        $allScores = array_merge(
            array_column($recallResults, 'accuracy_score'),
            array_column($patternResults, 'accuracy_score')
        );
        $totalTests = count($allScores);
        $avgScore = $totalTests > 0 ? array_sum($allScores) / $totalTests : 0;

        return [
            'success' => true,
            'data' => [
                'number_recall' => $recallResults,
                'pattern_match' => $patternResults,
                'total_tests' => $totalTests,
                'average_score' => round($avgScore, 2)
            ]
        ];
    }
}

