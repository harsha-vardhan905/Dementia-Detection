<?php
/**
 * Speech Analysis Service
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/FileUploader.php';

class SpeechService {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Process speech audio
     */
    public function processAudio($userId, $filepath, $sessionId, $taskType = 'picture_description', $transcript = null) {
        // Here you would integrate with speech analysis API or ML model
        // For now, returning mock results
        
        $analysisResult = [
            'fluency_score' => rand(70, 100),
            'lexical_score' => rand(70, 100),
            'pronunciation_score' => rand(70, 100),
            'ai_observations' => 'Speech analysis completed'
        ];

        // Save result to database
        $stmt = $this->conn->prepare("
            INSERT INTO speech_tests (session_id, task_type, audio_file_url, transcript, fluency_score, lexical_score, pronunciation_score, ai_observations) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if ($stmt->execute([
            $sessionId, 
            $taskType,
            $filepath,
            $transcript,
            $analysisResult['fluency_score'],
            $analysisResult['lexical_score'],
            $analysisResult['pronunciation_score'],
            $analysisResult['ai_observations']
        ])) {
            $resultId = $this->conn->lastInsertId();
            $analysisResult['speech_test_id'] = $resultId;
            return ['success' => true, 'data' => $analysisResult];
        }

        return ['success' => false, 'message' => 'Failed to save speech analysis'];
    }

    /**
     * Get speech result
     */
    public function getResult($resultId, $userId) {
        $stmt = $this->conn->prepare("
            SELECT st.* FROM speech_tests st
            INNER JOIN test_sessions ts ON st.session_id = ts.session_id
            WHERE st.speech_test_id = ? AND ts.user_id = ?
        ");
        
        $stmt->execute([$resultId, $userId]);
        $result = $stmt->fetch();

        if ($result) {
            return ['success' => true, 'data' => $result];
        }

        return ['success' => false, 'message' => 'Result not found'];
    }
}

