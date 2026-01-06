<?php
/**
 * Risk Assessment Service
 */

require_once __DIR__ . '/../config/db.php';

class RiskService {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Assess dementia risk based on test results
     */
    public function assessRisk($userId, $sessionId) {
        // Verify session belongs to user
        $sessionStmt = $this->conn->prepare("SELECT session_id FROM test_sessions WHERE session_id = ? AND user_id = ?");
        $sessionStmt->execute([$sessionId, $userId]);
        if (!$sessionStmt->fetch()) {
            return ['success' => false, 'message' => 'Session not found'];
        }
        
        // Get speech test results
        $speechStmt = $this->conn->prepare("
            SELECT AVG(fluency_score) as avg_fluency, AVG(lexical_score) as avg_lexical, AVG(pronunciation_score) as avg_pronunciation
            FROM speech_tests WHERE session_id = ?
        ");
        $speechStmt->execute([$sessionId]);
        $speechResults = $speechStmt->fetch();

        // Get memory test results (number recall + pattern match)
        $memoryStmt = $this->conn->prepare("
            SELECT AVG(accuracy_score) as avg_score FROM (
                SELECT accuracy_score FROM number_recall_tests WHERE session_id = ?
                UNION ALL
                SELECT accuracy_score FROM pattern_match_tests WHERE session_id = ?
            ) as memory_results
        ");
        $memoryStmt->execute([$sessionId, $sessionId]);
        $memoryResults = $memoryStmt->fetch();

        // Get cognitive test results
        $cognitiveStmt = $this->conn->prepare("
            SELECT AVG(accuracy_score) as avg_accuracy FROM nback_tasks 
            WHERE session_id = ?
        ");
        $cognitiveStmt->execute([$sessionId]);
        $cognitiveResults = $cognitiveStmt->fetch();

        // Calculate risk score (simplified algorithm)
        $speechScore = (($speechResults['avg_fluency'] ?? 0) + ($speechResults['avg_lexical'] ?? 0) + ($speechResults['avg_pronunciation'] ?? 0)) / 3;
        $memoryScore = $memoryResults['avg_score'] ?? 0;
        $cognitiveScore = $cognitiveResults['avg_accuracy'] ?? 0;

        $overallScore = ($speechScore + $memoryScore + $cognitiveScore) / 3;
        $riskScore = round(100 - $overallScore); // Risk score is inverse of performance
        
        // Risk levels: Low (score < 30), Medium (30-50), High (> 50)
        if ($riskScore >= 50) {
            $riskLevel = 'High';
        } elseif ($riskScore >= 30) {
            $riskLevel = 'Medium';
        } else {
            $riskLevel = 'Low';
        }

        $explanation = "Based on speech analysis (fluency, lexical, pronunciation), memory tests, and cognitive assessments.";

        // Save assessment
        $stmt = $this->conn->prepare("
            INSERT INTO risk_assessments (session_id, risk_score, risk_level, explanation) 
            VALUES (?, ?, ?, ?)
        ");

        if ($stmt->execute([$sessionId, $riskScore, $riskLevel, $explanation])) {
            $assessmentId = $this->conn->lastInsertId();
            
            return [
                'success' => true,
                'data' => [
                    'risk_id' => $assessmentId,
                    'risk_score' => $riskScore,
                    'risk_level' => $riskLevel,
                    'explanation' => $explanation,
                    'speech_score' => round($speechScore, 2),
                    'memory_score' => round($memoryScore, 2),
                    'cognitive_score' => round($cognitiveScore, 2)
                ]
            ];
        }

        return ['success' => false, 'message' => 'Failed to assess risk'];
    }

    /**
     * Get risk assessment
     */
    public function getRisk($assessmentId, $userId) {
        $stmt = $this->conn->prepare("
            SELECT ra.* FROM risk_assessments ra
            INNER JOIN test_sessions ts ON ra.session_id = ts.session_id
            WHERE ra.risk_id = ? AND ts.user_id = ?
        ");
        
        $stmt->execute([$assessmentId, $userId]);
        $assessment = $stmt->fetch();

        if ($assessment) {
            return ['success' => true, 'data' => $assessment];
        }

        return ['success' => false, 'message' => 'Assessment not found'];
    }
}

