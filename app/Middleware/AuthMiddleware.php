<?php
namespace App\Middleware;

use App\Core\Session;
use App\Core\Router;

class AuthMiddleware {
    // Ensures the user is logged in and still exists in the database
    public static function handleAuth() {
        if (!isset($_SESSION['user_id'])) {
            Session::setFlash('error', 'You must log in to access this page.');
            header("Location: " . APP_URL . "/login");
            return false;
        }

        // Guard against stale sessions after account deletion or DB reset
        $db = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT status FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $status = $stmt->fetchColumn();

        if ($status === false || $status !== 'active') {
            Session::destroy();
            if (isset($_COOKIE['remember_me'])) {
                setcookie('remember_me', '', time() - 3600, "/");
            }
            header("Location: " . APP_URL . "/login");
            return false;
        }

        return true;
    }

    // Ensures the user is NOT logged in
    public static function handleGuest() {
        if (isset($_SESSION['user_id'])) {
            header("Location: " . APP_URL . "/dashboard");
            return false;
        }
        return true;
    }

    // Ensures the logged in user is an Admin
    public static function handleAdmin() {
        if (!self::handleAuth()) return false;
        
        if (($_SESSION['user_role'] ?? '') !== 'admin') {
            Router::errorResponse(403, "Access Denied: Administrators only.");
            return false;
        }
        return true;
    }

    // Ensures the logged in user is a Student
    public static function handleStudent() {
        if (!self::handleAuth()) return false;
        
        if (($_SESSION['user_role'] ?? '') !== 'student') {
            Router::errorResponse(403, "Access Denied: Students only.");
            return false;
        }
        return true;
    }

    // Ensures the student has verified their face for the current session
    public static function handleFaceVerified() {
        if (!self::handleStudent()) return false;

        // If face is not enrolled yet, they must enroll
        if (isset($_SESSION['face_enrolled']) && $_SESSION['face_enrolled'] == 0) {
            // Redirect to face enrollment page
            if ($_SERVER['REQUEST_URI'] !== APP_URL . '/student/enroll') {
                header("Location: " . APP_URL . "/student/enroll");
                return false;
            }
            return true;
        }

        // If face is enrolled but not verified for this session, they must verify
        if (empty($_SESSION['face_verified'])) {
            $currentUri = $_SERVER['REQUEST_URI'] ?? '';
            // Prevent redirect loop if already on verify page
            if (strpos($currentUri, '/student/verify') === false) {
                header("Location: " . APP_URL . "/student/verify");
                return false;
            }
        }
        return true;
    }
}
