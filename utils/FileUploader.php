<?php
/**
 * File Upload Utility
 */

require_once __DIR__ . '/../config/config.php';

class FileUploader {
    /**
     * Upload audio file
     */
    public static function uploadAudio($file, $userId) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'message' => 'No file uploaded'];
        }

        // Check file size
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return ['success' => false, 'message' => 'File size exceeds maximum allowed size'];
        }

        // Check file type
        $allowedTypes = ['audio/mpeg', 'audio/wav', 'audio/mp3', 'audio/webm'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            return ['success' => false, 'message' => 'Invalid file type'];
        }

        // Create upload directory if it doesn't exist
        $uploadDir = UPLOAD_DIR . 'speech_audio/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $userId . '_' . time() . '_' . uniqid() . '.' . $extension;
        $filepath = $uploadDir . $filename;

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return [
                'success' => true,
                'filename' => $filename,
                'filepath' => $filepath,
                'size' => $file['size']
            ];
        }

        return ['success' => false, 'message' => 'Failed to upload file'];
    }

    /**
     * Delete file
     */
    public static function deleteFile($filepath) {
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        return false;
    }
}

