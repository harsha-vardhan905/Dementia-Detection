-- ===============================
-- DATABASE
-- ===============================


-- ===============================
-- LANGUAGES
-- ===============================
CREATE TABLE IF NOT EXISTS languages (
    language_code VARCHAR(5) PRIMARY KEY,
    language_name VARCHAR(50)
);

INSERT INTO languages VALUES
('en','English'),
('hi','Hindi'),
('te','Telugu'),
('ta','Tamil'),
('ml','Malayalam'),
('kn','Kannada')
ON DUPLICATE KEY UPDATE language_name = VALUES(language_name);

-- ===============================
-- USERS
-- ===============================
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    salt VARCHAR(100) NOT NULL,
    name VARCHAR(100) NOT NULL,
    age INT,
    gender ENUM('Male','Female','Other'),
    preferred_language VARCHAR(5) DEFAULT 'en',
    profile_picture_url VARCHAR(255),
    is_email_verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (preferred_language) REFERENCES languages(language_code),
    KEY idx_email (email),
    KEY idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- OTP MANAGEMENT
-- ===============================
CREATE TABLE IF NOT EXISTS otp_codes (
    otp_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    otp_code VARCHAR(6),
    purpose ENUM('password_reset','email_verification'),
    expires_at DATETIME,
    is_used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    KEY idx_user_id (user_id),
    KEY idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- TEST SESSIONS
-- ===============================
CREATE TABLE IF NOT EXISTS test_sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    test_type ENUM('speech','memory','cognitive'),
    start_time DATETIME,
    end_time DATETIME,
    overall_status ENUM('in_progress','completed','cancelled'),
    summary_observations TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    KEY idx_user_id (user_id),
    KEY idx_status (overall_status),
    KEY idx_start_time (start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- SPEECH TESTS
-- ===============================
CREATE TABLE IF NOT EXISTS speech_tests (
    speech_test_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT,
    task_type ENUM('picture_description','reading_passage'),
    audio_file_url VARCHAR(255),
    transcript TEXT,
    fluency_score FLOAT,
    lexical_score FLOAT,
    pronunciation_score FLOAT,
    ai_observations TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES test_sessions(session_id) ON DELETE CASCADE,
    KEY idx_session_id (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- MEMORY TESTS
-- ===============================
CREATE TABLE IF NOT EXISTS number_recall_tests (
    recall_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT,
    target_sequence JSON,
    user_sequence JSON,
    accuracy_score FLOAT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES test_sessions(session_id) ON DELETE CASCADE,
    KEY idx_session_id (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pattern_match_tests (
    pattern_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT,
    target_pattern TEXT,
    user_pattern TEXT,
    accuracy_score FLOAT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES test_sessions(session_id) ON DELETE CASCADE,
    KEY idx_session_id (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- COGNITIVE TEST (N-BACK)
-- ===============================
CREATE TABLE IF NOT EXISTS nback_tasks (
    nback_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT,
    n_value INT,
    stimuli_sequence JSON,
    user_responses JSON,
    accuracy_score FLOAT,
    average_response_time FLOAT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES test_sessions(session_id) ON DELETE CASCADE,
    KEY idx_session_id (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- AI RISK ASSESSMENT
-- ===============================
CREATE TABLE IF NOT EXISTS risk_assessments (
    risk_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT,
    risk_score INT,
    risk_level ENUM('Low','Medium','High'),
    explanation TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES test_sessions(session_id) ON DELETE CASCADE,
    KEY idx_session_id (session_id),
    KEY idx_risk_level (risk_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- SESSION HISTORY
-- ===============================
CREATE TABLE IF NOT EXISTS session_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    session_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES test_sessions(session_id) ON DELETE CASCADE,
    KEY idx_user_id (user_id),
    KEY idx_session_id (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- TRANSLATIONS (UI TEXT)
-- ===============================
CREATE TABLE IF NOT EXISTS translations (
    translation_id INT AUTO_INCREMENT PRIMARY KEY,
    translation_key VARCHAR(100),
    language_code VARCHAR(5),
    translated_text TEXT,
    FOREIGN KEY (language_code) REFERENCES languages(language_code) ON DELETE CASCADE,
    KEY idx_language_code (language_code),
    KEY idx_translation_key (translation_key),
    UNIQUE KEY unique_translation (translation_key, language_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- STATIC CONTENT (ABOUT, PRIVACY, ETC.)
-- ===============================
CREATE TABLE IF NOT EXISTS static_content (
    content_id INT AUTO_INCREMENT PRIMARY KEY,
    content_key ENUM('about','privacy','terms','help'),
    language_code VARCHAR(5),
    content TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (language_code) REFERENCES languages(language_code) ON DELETE CASCADE,
    KEY idx_content_key (content_key),
    KEY idx_language_code (language_code),
    UNIQUE KEY unique_content (content_key, language_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===============================
-- APP VERSION
-- ===============================
CREATE TABLE IF NOT EXISTS app_version (
    version_id INT AUTO_INCREMENT PRIMARY KEY,
    version_name VARCHAR(20),
    release_date DATE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
