<?php
/**
 * Front Controller & Routing Gateway
 */

// Load bootstrap configuration and autoloader
require_once __DIR__ . '/config/bootstrap.php';

// Parse request URL and HTTP method
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Parse URL path, stripping query parameters
$parsedUrl = parse_url($requestUri, PHP_URL_PATH);

// Clean path base relative to our subdirectory APP_URL (e.g. '/face_bio')
// If APP_URL is defined as '/face_bio', strip it from the start of the URI
if (defined('APP_URL') && APP_URL !== '') {
    $basePath = rtrim(APP_URL, '/');
    if (strpos($parsedUrl, $basePath) === 0) {
        $parsedUrl = substr($parsedUrl, strlen($basePath));
    }
}

// Fallback to root if empty
if (empty($parsedUrl)) {
    $parsedUrl = '/';
}

// Include routes configurations
require_once __DIR__ . '/routes/web.php';

// Dispatch routing matching
App\Core\Router::dispatch($parsedUrl, $requestMethod);
