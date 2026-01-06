<?php
/**
 * OTP Service - Uses sessions instead of database storage
 */

require_once __DIR__ . '/../utils/EmailSender.php';

class OTPService {
    /**
     * Generate and send OTP
     */
    public function generateOTP($email, $purpose = 'email_verification') {
        try {
            // Start session if not already started
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Generate OTP
            $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = time() + 600; // 10 minutes from now
            
            // Store OTP in session with email and purpose as key
            $sessionKey = 'otp_' . md5($email . '_' . $purpose);
            $_SESSION[$sessionKey] = [
                'otp' => $otp,
                'email' => $email,
                'purpose' => $purpose,
                'expires_at' => $expiresAt
            ];
            
            // Send OTP via email
            $emailSent = EmailSender::sendOTP($email, $otp);
            
            // Return success with OTP if email fails (for development/testing)
            if (!$emailSent) {
                return [
                    'success' => true, 
                    'message' => 'OTP generated successfully (Email not sent - development mode)',
                    'otp' => $otp,
                    'email_sent' => false
                ];
            }
            
            return ['success' => true, 'message' => 'OTP sent successfully', 'email_sent' => true];
            
        } catch (Exception $e) {
            error_log("OTP Generation Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to generate OTP'];
        }
    }

    /**
     * Verify OTP
     */
    public function verifyOTP($email, $otp, $purpose = 'email_verification') {
        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Get OTP from session
        $sessionKey = 'otp_' . md5($email . '_' . $purpose);
        
        if (!isset($_SESSION[$sessionKey])) {
            return ['success' => false, 'message' => 'OTP not found or expired'];
        }
        
        $otpData = $_SESSION[$sessionKey];
        
        // Check if OTP matches
        if ($otpData['otp'] !== $otp) {
            return ['success' => false, 'message' => 'Invalid OTP'];
        }
        
        // Check if OTP has expired
        if (time() > $otpData['expires_at']) {
            unset($_SESSION[$sessionKey]);
            return ['success' => false, 'message' => 'OTP has expired'];
        }
        
        // Verify email matches
        if ($otpData['email'] !== $email || $otpData['purpose'] !== $purpose) {
            return ['success' => false, 'message' => 'Invalid OTP'];
        }
        
        // OTP verified successfully - remove it from session
        unset($_SESSION[$sessionKey]);

        return ['success' => true, 'message' => 'OTP verified successfully'];
    }
}

