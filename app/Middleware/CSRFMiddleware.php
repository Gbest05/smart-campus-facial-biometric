<?php
namespace App\Middleware;

use App\Helpers\CSRF;
use App\Helpers\Logger;
use App\Core\Router;

class CSRFMiddleware {
    // Intercepts request to verify CSRF token on modifying actions
    public static function handle() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            
            // Check standard CGI/Apache header first (works across Apache, Nginx, and PHP built-in server)
            if (empty($token) && !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
            }

            // Fallback to apache_request_headers or JSON body
            if (empty($token)) {
                if (function_exists('apache_request_headers')) {
                    $headers = array_change_key_case(apache_request_headers(), CASE_LOWER);
                    $token = $headers['x-csrf-token'] ?? '';
                }
                
                if (empty($token)) {
                    $rawInput = file_get_contents('php://input');
                    $jsonData = json_decode($rawInput, true);
                    $token = $jsonData['csrf_token'] ?? '';
                }
            }

            if (!CSRF::verify($token)) {
                Logger::warning("CSRF validation failed for request: " . ($_SERVER['REQUEST_URI'] ?? ''));
                
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    http_response_code(403);
                    echo json_encode(['error' => 'Invalid CSRF token. Please refresh the page and try again.']);
                    exit;
                }

                Router::errorResponse(403, "Invalid CSRF Token. Action blocked for security.");
                return false;
            }
        }
        return true;
    }
}
