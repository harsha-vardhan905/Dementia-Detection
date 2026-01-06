<?php
/**
 * Authentication Service
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/PasswordHasher.php';
require_once __DIR__ . '/../utils/TokenManager.php';

class AuthService {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Register a new user (unverified - requires OTP verification)
     */
    public function register($email, $password, $name, $age = null, $gender = null, $preferred_language = 'en') {
        // Check if user already exists
        $stmt = $this->conn->prepare("SELECT user_id, is_email_verified FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $existingUser = $stmt->fetch();
        
        if ($existingUser) {
            if ($existingUser['is_email_verified']) {
                return ['success' => false, 'message' => 'User already exists'];
            } else {
                // User exists but not verified - allow resending OTP
                return [
                    'success' => true,
                    'user_id' => $existingUser['user_id'],
                    'requires_verification' => true,
                    'message' => 'User created but email not verified. OTP will be sent.'
                ];
            }
        }

        // Hash password
        $hashedPassword = PasswordHasher::hash($password);
        $salt = bin2hex(random_bytes(16)); // Generate salt

        // Insert user with is_email_verified = FALSE
        $stmt = $this->conn->prepare("
            INSERT INTO users (email, password_hash, salt, name, age, gender, preferred_language, is_email_verified) 
            VALUES (?, ?, ?, ?, ?, ?, ?, FALSE)
        ");
        
        if ($stmt->execute([$email, $hashedPassword, $salt, $name, $age, $gender, $preferred_language])) {
            $userId = $this->conn->lastInsertId();
            
            return [
                'success' => true,
                'user_id' => $userId,
                'requires_verification' => true,
                'message' => 'User created successfully. Please verify your email with OTP.'
            ];
        }

        return ['success' => false, 'message' => 'Registration failed'];
    }

    /**
     * Verify email and complete registration after OTP verification
     */
    public function verifyEmailAndCompleteRegistration($email) {
        $stmt = $this->conn->prepare("SELECT user_id FROM users WHERE email = ? AND is_email_verified = FALSE");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'User not found or already verified'];
        }

        // Mark email as verified
        $stmt = $this->conn->prepare("UPDATE users SET is_email_verified = TRUE WHERE email = ?");
        
        if ($stmt->execute([$email])) {
            $userId = $user['user_id'];
            $token = TokenManager::generate(['user_id' => $userId, 'email' => $email]);
            
            return [
                'success' => true,
                'user_id' => $userId,
                'token' => $token,
                'message' => 'Email verified successfully. Registration complete.'
            ];
        }

        return ['success' => false, 'message' => 'Email verification failed'];
    }

    /**
     * Login user
     */
    public function login($email, $password) {
        $stmt = $this->conn->prepare("SELECT user_id, email, password_hash, name, preferred_language FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !PasswordHasher::verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        $token = TokenManager::generate(['user_id' => $user['user_id'], 'email' => $user['email']]);

        return [
            'success' => true,
            'user_id' => $user['user_id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'preferred_language' => $user['preferred_language'] ?? 'en',
            'token' => $token
        ];
    }

    /**
     * Reset password
     */
    public function resetPassword($email, $newPassword) {
        $hashedPassword = PasswordHasher::hash($newPassword);
        $salt = bin2hex(random_bytes(16)); // Generate new salt
        
        $stmt = $this->conn->prepare("UPDATE users SET password_hash = ?, salt = ? WHERE email = ?");
        
        if ($stmt->execute([$hashedPassword, $salt, $email])) {
            return ['success' => true, 'message' => 'Password reset successfully'];
        }

        return ['success' => false, 'message' => 'Password reset failed'];
    }
}

