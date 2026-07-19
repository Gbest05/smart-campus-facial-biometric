<?php
/**
 * Router script for PHP built-in development server
 */

$parsedUrl = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $parsedUrl;

// If the requested resource is a physical file and exists, serve it directly
if ($parsedUrl !== '/' && file_exists($file) && !is_dir($file)) {
    return false;
}

// Redirect all virtual paths to index.php
require_once __DIR__ . '/index.php';
