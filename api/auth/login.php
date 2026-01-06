<?php
/**
 * User Login API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../services/AuthService.php'; //query
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
}

$data = json_decode(file_get_contents('php://input'), true); // raw data

if (!isset($data['email']) || !isset($data['password'])) {
    Response::error('Missing required fields: email, password');
}

$email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
$password = $data['password'];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Response::error('Invalid email format');
}

$authService = new AuthService(); // call object name
$result = $authService->login($email, $password);

if ($result['success']) {
    // Format response to match Android model structure
    $userData = [
        'user' => [
            'id' => $result['user_id'],
            'name' => $result['name'],
            'email' => $result['email'],
            'preferred_language' => $result['preferred_language'] ?? 'en'
        ],
        'token' => $result['token'] ?? null
    ];
    Response::success($userData, 'Login successful');
} else {
    Response::error($result['message'], 401);
}

