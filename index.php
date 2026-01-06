<?php
/**
 * Dementia Early Check - Main Entry Point
 */

require_once __DIR__ . '/config/config.php';

// Simple routing
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Remove query string
$path = parse_url($requestUri, PHP_URL_PATH);
$path = str_replace('/dementia_early_check', '', $path);
$path = trim($path, '/');

// If root path, show API info
if (empty($path) || $path === 'index.php') {
    header('Content-Type: application/json');
    echo json_encode([
        'app' => APP_NAME,
        'version' => APP_VERSION,
        'status' => 'running',
        'endpoints' => [
            'auth' => [
                'POST /api/auth/signup',
                'POST /api/auth/verify_signup_otp',
                'POST /api/auth/login',
                'POST /api/auth/send_otp',
                'POST /api/auth/verify_otp',
                'POST /api/auth/reset_password'
            ],
            'user' => [
                'GET /api/user/get_profile',
                'PUT /api/user/update_profile',
                'PUT /api/user/update_language'
            ],
            'session' => [
                'POST /api/session/start_session',
                'PUT /api/session/update_session',
                'GET /api/session/get_session'
            ],
            'speech' => [
                'POST /api/speech/upload_audio',
                'GET /api/speech/get_result'
            ],
            'memory' => [
                'POST /api/memory/number_recall',
                'POST /api/memory/pattern_match',
                'GET /api/memory/get_result'
            ],
            'cognitive' => [
                'POST /api/cognitive/nback_submit',
                'GET /api/cognitive/get_result'
            ],
            'ai' => [
                'POST /api/ai/assess_risk',
                'GET /api/ai/get_risk'
            ],
            'history' => [
                'GET /api/history/list_sessions',
                'GET /api/history/session_details',
                'GET /api/history/trends'
            ],
            'appinfo' => [
                'GET /api/appinfo/about',
                'GET /api/appinfo/privacy',
                'GET /api/appinfo/terms',
                'GET /api/appinfo/help',
                'GET /api/appinfo/version'
            ]
        ]
    ], JSON_PRETTY_PRINT);
    exit();
}

// Route to API endpoints
$apiPath = 'api/' . $path . '.php';
if (file_exists($apiPath)) {
    require_once $apiPath;
    exit();
}

// 404 Not Found
http_response_code(404);
header('Content-Type: application/json');
echo json_encode([
    'success' => false,
    'message' => 'Endpoint not found'
]);

