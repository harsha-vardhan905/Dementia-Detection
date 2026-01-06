<?php
/**
 * Terms of Service API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
}

Response::success([
    'title' => 'Terms of Service',
    'last_updated' => '2024-01-01',
    'content' => 'By using Dementia Early Check, you agree to the following terms and conditions.',
    'sections' => [
        [
            'title' => 'Acceptance of Terms',
            'content' => 'By accessing and using this application, you accept and agree to be bound by the terms and provision of this agreement.'
        ],
        [
            'title' => 'Use License',
            'content' => 'Permission is granted to temporarily use Dementia Early Check for personal, non-commercial purposes only.'
        ],
        [
            'title' => 'Medical Disclaimer',
            'content' => 'This application is for informational purposes only and is not intended to replace professional medical advice, diagnosis, or treatment.'
        ],
        [
            'title' => 'Limitation of Liability',
            'content' => 'Dementia Early Check shall not be liable for any indirect, incidental, special, or consequential damages.'
        ]
    ]
], 'Terms of service retrieved successfully');

