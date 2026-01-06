<?php
/**
 * About App API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../utils/Response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::error('Method not allowed', 405);
}

Response::success([
    'app_name' => APP_NAME,
    'version' => APP_VERSION,
    'description' => 'Dementia Early Check is a comprehensive cognitive assessment application designed to help detect early signs of dementia through various tests including speech analysis, memory tests, and cognitive assessments.',
    'features' => [
        'Speech Analysis',
        'Memory Tests',
        'Cognitive Assessments',
        'Risk Evaluation',
        'Progress Tracking'
    ],
    'contact' => [
        'email' => 'support@dementiaearlycheck.com',
        'website' => 'https://dementiaearlycheck.com'
    ]
], 'About information retrieved successfully');

