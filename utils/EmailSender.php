<?php
/**
 * Email Sender Utility
 */

require_once __DIR__ . '/../config/mail.php';

class EmailSender {
    /**
     * Send email using PHP mail() function
     * For production, consider using PHPMailer or similar library
     */
    public static function send($to, $subject, $message, $headers = null) {
        if ($headers === null) {
            $headers = "From: " . MailConfig::SMTP_FROM_NAME . " <" . MailConfig::SMTP_FROM_EMAIL . ">\r\n";
            $headers .= "Reply-To: " . MailConfig::SMTP_FROM_EMAIL . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        }

        // Custom error handler to suppress mail() warnings
        $originalHandler = set_error_handler(function($errno, $errstr, $errfile, $errline) use (&$originalHandler) {
            // Suppress mail() warnings only
            if ($errno === E_WARNING && 
                (strpos($errstr, 'mail()') !== false || 
                 strpos($errstr, 'mailserver') !== false ||
                 strpos($errstr, 'SMTP') !== false)) {
                return true; // Suppress this specific warning
            }
            // Call original handler for other errors
            if ($originalHandler) {
                return call_user_func($originalHandler, $errno, $errstr, $errfile, $errline);
            }
            return false;
        }, E_WARNING);

        try {
            // Attempt to send email
            $result = mail($to, $subject, $message, $headers);
        } finally {
            // Always restore original error handler
            restore_error_handler();
        }

        return $result;
    }

    /**
     * Send OTP email
     */
    public static function sendOTP($to, $otp) {
        $subject = "Your OTP Code - Dementia Early Check";
        $message = "
        <html>
        <body>
            <h2>Your OTP Code</h2>
            <p>Your OTP code is: <strong>$otp</strong></p>
            <p>This code will expire in 10 minutes.</p>
            <p>If you didn't request this code, please ignore this email.</p>
        </body>
        </html>
        ";

        $result = self::send($to, $subject, $message);
        
        // For development: Log OTP to file if email fails (useful for testing)
        if (!$result) {
            $logFile = __DIR__ . '/../logs/otp_log.txt';
            $logDir = dirname($logFile);
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $logMessage = date('Y-m-d H:i:s') . " - OTP for $to: $otp\n";
            @file_put_contents($logFile, $logMessage, FILE_APPEND);
        }

        return $result;
    }

    /**
     * Send password reset email
     */
    public static function sendPasswordReset($to, $resetToken) {
        $resetLink = BASE_URL . "reset-password?token=" . $resetToken;
        $subject = "Password Reset Request - Dementia Early Check";
        $message = "
        <html>
        <body>
            <h2>Password Reset Request</h2>
            <p>Click the link below to reset your password:</p>
            <p><a href='$resetLink'>Reset Password</a></p>
            <p>This link will expire in 1 hour.</p>
            <p>If you didn't request this, please ignore this email.</p>
        </body>
        </html>
        ";

        return self::send($to, $subject, $message);
    }
}

