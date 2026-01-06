# Complete OTP Backend Files for Android Studio Integration

## File Structure:
```
api/auth/
  - send_otp.php
  - verify_otp.php
  - verify_signup_otp.php
  - signup.php

config/
  - config.php
  - db.php
  - mail.php

services/
  - OTPService.php
  - AuthService.php

utils/
  - EmailSender.php
  - Response.php
  - TokenManager.php
  - PasswordHasher.php
```

---

## 1. api/auth/send_otp.php
```php
<?php
header("Content-Type: application/json");

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../utils/EmailSender.php';

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only POST method allowed"
    ]);
    exit;
}

// Read JSON input
$rawInput = file_get_contents("php://input");
$data = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid JSON format"
    ]);
    exit;
}

$email = trim($data['email'] ?? '');
$purpose = isset($data['purpose']) ? $data['purpose'] : 'email_verification';

// --------------------
// Validation
// --------------------
if ($email === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Email is required"
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode([
        "success" => false,
        "message" => "Invalid email format"
    ]);
    exit;
}

// --------------------
// Check user exists (for password reset)
// --------------------
if ($purpose === 'password_reset') {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if (!$conn) {
            throw new Exception("Database connection failed");
        }
        
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            http_response_code(404);
            echo json_encode([
                "success" => false,
                "message" => "Email not registered"
            ]);
            exit;
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Database error occurred"
        ]);
        exit;
    }
}

// --------------------
// Generate and Send OTP
// --------------------
try {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Generate OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = time() + 600; // 10 minutes from now

    // Store OTP in session
    $sessionKey = 'otp_' . md5($email . '_' . $purpose);
    $_SESSION[$sessionKey] = [
        'otp' => $otp,
        'email' => $email,
        'purpose' => $purpose,
        'expires_at' => $expiresAt
    ];

    // Send OTP via email
    $emailSent = EmailSender::sendOTP($email, $otp);
    
    // --------------------
    // SUCCESS
    // --------------------
    http_response_code(200);
    
    // If email failed (development mode), return OTP in response for testing
    if (!$emailSent) {
        echo json_encode([
            "success" => true,
            "message" => "OTP generated: " . $otp . " (Dev mode - email not sent)",
            "otp" => $otp, // Include OTP in response for development
            "email_sent" => false,
            "dev_mode" => true
        ]);
    } else {
        echo json_encode([
            "success" => true,
            "message" => "OTP sent successfully to your email",
            "email_sent" => true
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to send OTP. Please try again."
    ]);
    exit;
}
```

---

## 2. api/auth/verify_otp.php
```php
<?php
header("Content-Type: application/json");

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../utils/EmailSender.php';

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Only POST method allowed"]);
    exit;
}

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data['email'] ?? '');
$otp   = trim($data['otp'] ?? '');
$purpose = isset($data['purpose']) ? $data['purpose'] : 'email_verification';

// --------------------
// Validation
// --------------------
if ($email === '' || $otp === '') {
    http_response_code(400);
    echo json_encode(["message" => "Email and OTP are required"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(["message" => "Invalid email format"]);
    exit;
}

if (!preg_match('/^[0-9]{6}$/', $otp)) {
    http_response_code(422);
    echo json_encode(["message" => "OTP must be 6 digits"]);
    exit;
}

// --------------------
// Start session and fetch OTP
// --------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionKey = 'otp_' . md5($email . '_' . $purpose);

if (!isset($_SESSION[$sessionKey])) {
    http_response_code(401);
    echo json_encode(["message" => "OTP not requested"]);
    exit;
}

$otpData = $_SESSION[$sessionKey];

// --------------------
// OTP Validation
// --------------------
if ($otpData['otp'] !== $otp) {
    http_response_code(401);
    echo json_encode(["message" => "Invalid OTP"]);
    exit;
}

if (time() > $otpData['expires_at']) {
    unset($_SESSION[$sessionKey]);
    http_response_code(401);
    echo json_encode(["message" => "OTP expired"]);
    exit;
}

if ($otpData['email'] !== $email || $otpData['purpose'] !== $purpose) {
    http_response_code(401);
    echo json_encode(["message" => "Invalid OTP"]);
    exit;
}

// --------------------
// OTP VERIFIED
// --------------------
// Remove OTP from session after successful verification
unset($_SESSION[$sessionKey]);

http_response_code(200);
echo json_encode(["message" => "OTP verified successfully"]);
```

---

## 3. api/auth/verify_signup_otp.php
```php
<?php
header("Content-Type: application/json");

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../utils/TokenManager.php';

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Only POST method allowed"]);
    exit;
}

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data['email'] ?? '');
$otp   = trim($data['otp'] ?? '');

// --------------------
// Validation
// --------------------
if ($email === '' || $otp === '') {
    http_response_code(400);
    echo json_encode(["message" => "Email and OTP are required"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(["message" => "Invalid email format"]);
    exit;
}

if (!preg_match('/^[0-9]{6}$/', $otp)) {
    http_response_code(422);
    echo json_encode(["message" => "OTP must be 6 digits"]);
    exit;
}

// --------------------
// Start session and fetch OTP
// --------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionKey = 'otp_' . md5($email . '_email_verification');

if (!isset($_SESSION[$sessionKey])) {
    http_response_code(401);
    echo json_encode(["message" => "OTP not requested"]);
    exit;
}

$otpData = $_SESSION[$sessionKey];

// --------------------
// OTP Validation
// --------------------
if ($otpData['otp'] !== $otp) {
    http_response_code(401);
    echo json_encode(["message" => "Invalid OTP"]);
    exit;
}

if (time() > $otpData['expires_at']) {
    unset($_SESSION[$sessionKey]);
    http_response_code(401);
    echo json_encode(["message" => "OTP expired"]);
    exit;
}

if ($otpData['email'] !== $email || $otpData['purpose'] !== 'email_verification') {
    http_response_code(401);
    echo json_encode(["message" => "Invalid OTP"]);
    exit;
}

// --------------------
// OTP VERIFIED - Complete Registration
// --------------------
$db = new Database();
$conn = $db->getConnection();

// Check if user exists and is not verified
$stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND is_email_verified = FALSE");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(["message" => "User not found or already verified"]);
    exit;
}

// Mark email as verified
$stmt = $conn->prepare("UPDATE users SET is_email_verified = TRUE WHERE email = ?");

if (!$stmt->execute([$email])) {
    http_response_code(500);
    echo json_encode(["message" => "Email verification failed"]);
    exit;
}

// Remove OTP from session after successful verification
unset($_SESSION[$sessionKey]);

// Generate token
$userId = $user['user_id'];
$token = TokenManager::generate(['user_id' => $userId, 'email' => $email]);

// --------------------
// SUCCESS
// --------------------
http_response_code(200);
echo json_encode([
    "message" => "OTP verified successfully. Registration complete.",
    "user_id" => $userId,
    "token" => $token
]);
```

---

## 4. api/auth/signup.php
```php
<?php
/**
 * User Signup API - Creates user and sends OTP for verification
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/AuthService.php';
require_once __DIR__ . '/../../services/OTPService.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['email']) || !isset($data['password']) || !isset($data['name'])) {
    Response::error('Missing required fields: email, password, name');
}

$email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
$password = $data['password'];
$name = htmlspecialchars($data['name']);
$age = isset($data['age']) ? intval($data['age']) : null;
$gender = isset($data['gender']) ? htmlspecialchars($data['gender']) : null;
$preferred_language = isset($data['preferred_language']) ? htmlspecialchars($data['preferred_language']) : 'en';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Response::error('Invalid email format');
}

if (strlen($password) < 8) {
    Response::error('Password must be at least 8 characters long');
}

$authService = new AuthService();
$result = $authService->register($email, $password, $name, $age, $gender, $preferred_language);

if ($result['success']) {
    // Send OTP for email verification
    $otpService = new OTPService();
    $otpResult = $otpService->generateOTP($email, 'email_verification');
    
    if ($otpResult['success']) {
        $responseData = [
            'user_id' => $result['user_id'],
            'requires_verification' => true,
            'email_sent' => $otpResult['email_sent'] ?? true
        ];
        
        // Include OTP in response if email failed (development mode)
        if (isset($otpResult['otp']) && !($otpResult['email_sent'] ?? true)) {
            $responseData['otp'] = $otpResult['otp'];
            $responseData['dev_mode'] = true;
        }
        
        $message = isset($otpResult['otp']) && !($otpResult['email_sent'] ?? true) 
            ? 'Registration successful! OTP: ' . $otpResult['otp'] . ' (Dev mode - email not sent)'
            : 'User registered successfully. Please check your email for OTP verification code.';
            
        Response::success($responseData, $message, 201);
    } else {
        // User created but OTP sending failed
        Response::success([
            'user_id' => $result['user_id'],
            'requires_verification' => true,
            'otp_sent' => false
        ], 'User registered but OTP could not be sent. Please request OTP again.', 201);
    }
} else {
    Response::error($result['message'], 400);
}
```

---

## 5. config/config.php
```php
<?php
/**
 * Application Configuration
 */

// Load database configuration first
if (file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
} else {
    die(json_encode(['error' => 'Database configuration file not found']));
}

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Timezone
date_default_timezone_set('UTC');

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS

// Application Constants
define('APP_NAME', 'Dementia Early Check');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/dementia_early_check/');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_SIZE', 10485760); // 10MB in bytes
define('JWT_SECRET', 'your-secret-key-change-in-production');
define('JWT_EXPIRY', 86400); // 24 hours in seconds

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=UTF-8');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
```

---

## 6. config/db.php
```php
<?php
/**
 * Database Configuration
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'dementia';
    private $username = 'root';
    private $password = '';
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Connection Error: " . $e->getMessage());
        }

        return $this->conn;
    }
}
```

---

## 7. config/mail.php
```php
<?php
/**
 * Mail Configuration
 */

class MailConfig {
    const SMTP_HOST = 'smtp.gmail.com';
    const SMTP_PORT = 587;
    const SMTP_USERNAME = '';
    const SMTP_PASSWORD = '';
    const SMTP_FROM_EMAIL = 'noreply@dementiaearlycheck.com';
    const SMTP_FROM_NAME = 'Dementia Early Check';
    const SMTP_ENCRYPTION = 'tls';
}
```

---

## 8. services/OTPService.php
```php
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
```

---

## 9. services/AuthService.php
```php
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
        $stmt = $this->conn->prepare("SELECT user_id, email, password_hash, name FROM users WHERE email = ?");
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
```

---

## 10. utils/EmailSender.php
```php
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
```

---

## 11. utils/Response.php
```php
<?php
/**
 * Response Utility Class
 */

class Response {
    public static function success($data = null, $message = 'Success', $statusCode = 200) {
        http_response_code($statusCode);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public static function error($message = 'Error', $statusCode = 400, $errors = null) {
        http_response_code($statusCode);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public static function unauthorized($message = 'Unauthorized') {
        self::error($message, 401);
    }

    public static function forbidden($message = 'Forbidden') {
        self::error($message, 403);
    }

    public static function notFound($message = 'Not Found') {
        self::error($message, 404);
    }

    public static function serverError($message = 'Internal Server Error') {
        self::error($message, 500);
    }
}
```

---

## 12. utils/TokenManager.php
```php
<?php
/**
 * JWT Token Manager
 */

require_once __DIR__ . '/../config/config.php';

class TokenManager {
    /**
     * Generate JWT token
     */
    public static function generate($payload) {
        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256'
        ];

        $payload['iat'] = time();
        $payload['exp'] = time() + JWT_EXPIRY;

        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));
        
        $signature = hash_hmac('sha256', "$headerEncoded.$payloadEncoded", JWT_SECRET, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return "$headerEncoded.$payloadEncoded.$signatureEncoded";
    }

    /**
     * Verify and decode JWT token
     */
    public static function verify($token) {
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            return false;
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $signature = self::base64UrlDecode($signatureEncoded);
        $expectedSignature = hash_hmac('sha256', "$headerEncoded.$payloadEncoded", JWT_SECRET, true);

        if (!hash_equals($signature, $expectedSignature)) {
            return false;
        }

        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);

        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return false;
        }

        return $payload;
    }

    /**
     * Get token from Authorization header
     */
    public static function getTokenFromHeader() {
        $headers = getallheaders();
        
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
            if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
```

---

## 13. utils/PasswordHasher.php
```php
<?php
/**
 * Password Hashing Utility
 */

class PasswordHasher {
    /**
     * Hash a password
     */
    public static function hash($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Verify a password against a hash
     */
    public static function verify($password, $hash) {
        return password_verify($password, $hash);
    }
}
```

---

## API Endpoints Summary:

### 1. Send OTP
**Endpoint:** `POST /api/auth/send_otp.php`
**Request Body:**
```json
{
  "email": "user@example.com",
  "purpose": "email_verification" // or "password_reset"
}
```
**Response (Success):**
```json
{
  "success": true,
  "message": "OTP sent successfully to your email",
  "email_sent": true
}
```
**Response (Dev Mode - Email Failed):**
```json
{
  "success": true,
  "message": "OTP generated: 123456 (Dev mode - email not sent)",
  "otp": "123456",
  "email_sent": false,
  "dev_mode": true
}
```

### 2. Verify OTP
**Endpoint:** `POST /api/auth/verify_otp.php`
**Request Body:**
```json
{
  "email": "user@example.com",
  "otp": "123456",
  "purpose": "email_verification"
}
```
**Response:**
```json
{
  "message": "OTP verified successfully"
}
```

### 3. Signup with OTP
**Endpoint:** `POST /api/auth/signup.php`
**Request Body:**
```json
{
  "email": "user@example.com",
  "password": "password123",
  "name": "User Name",
  "age": 25,
  "gender": "Male",
  "preferred_language": "en"
}
```
**Response:**
```json
{
  "success": true,
  "message": "User registered successfully. Please check your email for OTP verification code.",
  "data": {
    "user_id": 1,
    "requires_verification": true,
    "email_sent": true
  }
}
```

### 4. Verify Signup OTP (Complete Registration)
**Endpoint:** `POST /api/auth/verify_signup_otp.php`
**Request Body:**
```json
{
  "email": "user@example.com",
  "otp": "123456"
}
```
**Response:**
```json
{
  "message": "OTP verified successfully. Registration complete.",
  "user_id": 1,
  "token": "jwt_token_here"
}
```

---

## Setup Instructions:

1. **Database Setup:** Create database `dementia` and run the SQL schema
2. **Configure Database:** Update `config/db.php` with your database credentials
3. **Configure Email:** Update `config/mail.php` with your SMTP settings (for production)
4. **Create Logs Directory:** Create `logs/` directory in project root
5. **Update BASE_URL:** Update `BASE_URL` in `config/config.php` to match your server URL

---

## Notes:

- OTPs are stored in PHP sessions (not database)
- OTP expires after 10 minutes
- In development mode (when email fails), OTP is returned in API response
- OTPs are also logged to `logs/otp_log.txt` when email fails
- All endpoints return JSON responses
- CORS headers are configured for cross-origin requests



