<?php
/**
 * App Version API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
}

Response::success([
    'version' => APP_VERSION,
    'app_name' => APP_NAME,
    'release_date' => '2024-01-01',
    'changelog' => [
        '1.0.0' => [
            'Initial release',
            'Speech analysis feature',
            'Memory tests',
            'Cognitive assessments',
            'Risk evaluation',
            'Progress tracking'
        ]
    ],
    'minimum_requirements' => [
        'php_version' => '7.4.0',
        'mysql_version' => '5.7.0'
    ]
], 'Version information retrieved successfully');

