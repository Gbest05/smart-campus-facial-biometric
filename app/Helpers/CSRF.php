<?php
namespace App\Helpers;

class CSRF {
    // Generates a CSRF token and saves it in the session
    public static function generate() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['csrf_token'];
    }

    // Verifies a submitted CSRF token against the session
    public static function verify($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // Generates a hidden input field containing the CSRF token
    public static function field() {
        $token = self::generate();
        return '<input type="hidden" name="csrf_token" id="csrf_token" value="' . $token . '">';
    }
}
