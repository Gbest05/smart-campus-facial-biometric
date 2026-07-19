<?php
namespace App\Helpers;

class Logger {
    // Writes log messages to a specific file log
    public static function log($message, $level = 'INFO', $file = 'app.log') {
        $logDir = LOG_PATH;
        if (!file_exists($logDir)) {
            mkdir($logDir, 0777, true);
        }

        $logFile = $logDir . '/' . $file;
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        
        $formattedMessage = sprintf("[%s] [%s] [%s] %s%s", $timestamp, $level, $ip, $message, PHP_EOL);
        
        file_put_contents($logFile, $formattedMessage, FILE_APPEND | LOCK_EX);
    }

    public static function info($message, $file = 'app.log') {
        self::log($message, 'INFO', $file);
    }

    public static function warning($message, $file = 'app.log') {
        self::log($message, 'WARNING', $file);
    }

    public static function error($message, $file = 'error.log') {
        self::log($message, 'ERROR', $file);
    }

    public static function auth($message) {
        self::log($message, 'AUTH', 'auth.log');
    }

    public static function api($message) {
        self::log($message, 'API', 'api.log');
    }
}
