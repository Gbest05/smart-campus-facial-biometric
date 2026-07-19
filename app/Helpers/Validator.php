<?php
namespace App\Helpers;

class Validator {
    // Sanitizes array or string elements for XSS prevention
    public static function sanitize($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = self::sanitize($value);
            }
            return $data;
        }
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    // Validates if field is a valid email
    public static function email($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    // Validates password strength (min 6 chars, at least one letter and one number)
    public static function password($password) {
        if (strlen($password) < 6) {
            return false;
        }
        // At least one letter and one number
        return preg_match('/[A-Za-z]/', $password) && preg_match('/[0-9]/', $password);
    }

    // Checks if all required fields are present and not empty
    public static function required($fields, $data) {
        $missing = [];
        foreach ($fields as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                $missing[] = $field;
            }
        }
        return $missing;
    }

    // Validates matric number format (alphanumeric, slash, hyphens)
    public static function matric($matric) {
        return preg_match('/^[a-zA-Z0-9\/-]+$/', $matric);
    }

    // Validates phone number
    public static function phone($phone) {
        return preg_match('/^[+]?[0-9]{10,15}$/', $phone);
    }
}
