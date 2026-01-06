<?php
/**
 * Help & Support API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
}

Response::success([
    'title' => 'Help & Support',
    'faqs' => [
        [
            'question' => 'How do I start a test session?',
            'answer' => 'Navigate to the Tests section and click on "Start New Session". Complete all the tests in order for best results.'
        ],
        [
            'question' => 'What tests are included?',
            'answer' => 'The application includes speech analysis, memory tests (number recall, pattern matching), and cognitive tests (N-Back).'
        ],
        [
            'question' => 'How accurate are the results?',
            'answer' => 'Results are based on standardized tests but should not replace professional medical evaluation. Consult a healthcare provider for diagnosis.'
        ],
        [
            'question' => 'Can I view my test history?',
            'answer' => 'Yes, you can view all your previous test sessions and track your progress over time in the History section.'
        ],
        [
            'question' => 'How do I reset my password?',
            'answer' => 'Use the "Forgot Password" feature on the login page. You will receive an OTP via email to reset your password.'
        ]
    ],
    'contact' => [
        'email' => 'support@dementiaearlycheck.com',
        'phone' => '+1-800-XXX-XXXX',
        'hours' => 'Monday - Friday, 9 AM - 5 PM EST'
    ]
], 'Help information retrieved successfully');

