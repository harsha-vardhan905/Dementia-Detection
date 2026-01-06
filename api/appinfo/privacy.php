<?php
/**
 * Privacy Policy API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
}

Response::success([
    'title' => 'Privacy Policy',
    'last_updated' => '2024-01-01',
    'content' => 'This privacy policy describes how Dementia Early Check collects, uses, and protects your personal information. We are committed to protecting your privacy and ensuring the security of your data.',
    'sections' => [
        [
            'title' => 'Information We Collect',
            'content' => 'We collect information you provide directly to us, including account information, test results, and audio recordings.'
        ],
        [
            'title' => 'How We Use Your Information',
            'content' => 'We use your information to provide and improve our services, analyze test results, and generate risk assessments.'
        ],
        [
            'title' => 'Data Security',
            'content' => 'We implement appropriate technical and organizational measures to protect your personal information.'
        ],
        [
            'title' => 'Your Rights',
            'content' => 'You have the right to access, update, or delete your personal information at any time.'
        ]
    ]
], 'Privacy policy retrieved successfully');

