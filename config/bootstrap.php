<?php
/**
 * Bootstrap file for initialization, session handling, and autoloader setup
 */

// Load configuration
require_once __DIR__ . '/config.php';

// Ensure required directories exist
$directories = [LOG_PATH, dirname(DATABASE_PATH), UPLOAD_PATH, FACE_IMAGE_PATH];
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Register PSR-4 Autoloader
spl_autoload_register(function ($class) {
    // Prefix for our namespace
    $prefix = 'App\\';
    $base_dir = ROOT_PATH . '/app/';

    // Does the class use the namespace prefix?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        // Not in our namespace, move to next registered autoloader
        return;
    }

    // Get the relative class name
    $relative_class = substr($class, $len);

    // Replace the namespace prefix with the base directory, replace namespace
    // separators with directory separators in the relative class name, append
    // with .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    // If the file exists, require it
    if (file_exists($file)) {
        require_once $file;
    }
});

// Configure session options for security
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    
    // Cookie secure flag can only be used on HTTPS
    $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    ini_set('session.cookie_secure', $isSecure ? 1 : 0);
    
    // SameSite cookie policy
    if (PHP_VERSION_ID >= 70300) {
        session_start([
            'cookie_lifetime' => SESSION_LIFETIME,
            'cookie_path' => '/',
            'cookie_samesite' => 'Lax',
            'use_strict_mode' => 1
        ]);
    } else {
        session_start();
    }
}

// Implement basic rate limiting session-based fallback
if (!isset($_SESSION['request_count'])) {
    $_SESSION['request_count'] = 0;
    $_SESSION['last_request_time'] = time();
} else {
    $time_elapsed = time() - $_SESSION['last_request_time'];
    $_SESSION['last_request_time'] = time();
    
    if ($time_elapsed < 1) {
        $_SESSION['request_count']++;
    } else {
        $_SESSION['request_count'] = max(0, $_SESSION['request_count'] - $time_elapsed);
    }

    if ($_SESSION['request_count'] > 45) { // Threshold for rate limiting
        header('HTTP/1.1 429 Too Many Requests');
        echo json_encode(['error' => 'Too many requests. Please slow down.']);
        exit;
    }
}

// Clickjacking protection and XSS headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: no-referrer-when-downgrade');
