<?php
/**
 * Configuration Settings for Smart Campus Facial Biometric Verification System
 */

// Define application paths
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('DATABASE_PATH', ROOT_PATH . '/database/smartcampus.db');
define('LOG_PATH', ROOT_PATH . '/logs');
define('UPLOAD_PATH', ROOT_PATH . '/public/uploads');
define('FACE_IMAGE_PATH', ROOT_PATH . '/public/face_images');

// App settings
define('APP_NAME', 'Smart Campus Face Bio');
$requestDir = isset($_SERVER['SCRIPT_NAME']) ? dirname($_SERVER['SCRIPT_NAME']) : '';
define('APP_URL', ($requestDir === '\\' || $requestDir === '/') ? '' : str_replace('\\', '/', $requestDir));

// Session Settings
define('SESSION_LIFETIME', 1800); // 30 minutes in seconds

// Python Face Verification API Settings (Optional secondary engine; real neural verification runs natively with SQLite embeddings)
define('PYTHON_API_URL', getenv('PYTHON_API_URL') ?: '');
define('PYTHON_API_MOCK', false);

// Biometric Similarity Threshold
define('DEFAULT_THRESHOLD', 0.60); // InsightFace cosine similarity threshold

// Email Settings (Mocked in helper)
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'noreply@smartcampus.edu');
define('SMTP_PASS', 'securepassword');

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', LOG_PATH . '/error.log');
