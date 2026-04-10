<?php
/**
 * Logger Helper
 * Request and error logging
 */

class Logger {
    private static $logFile = __DIR__ . '/../logs/app.log';

    /**
     * Log info message
     */
    public static function info($message) {
        self::log('INFO', $message);
    }

    /**
     * Log error message
     */
    public static function error($message) {
        self::log('ERROR', $message);
    }

    /**
     * Log warning message
     */
    public static function warning($message) {
        self::log('WARNING', $message);
    }

    /**
     * Log debug message
     */
    public static function debug($message) {
        if (ENVIRONMENT === 'development') {
            self::log('DEBUG', $message);
        }
    }

    /**
     * Generic log method
     */
    private static function log($level, $message) {
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $requestUri = $_SERVER['REQUEST_URI'] ?? 'unknown';

        $logEntry = "[$timestamp] [$level] [$ip] [$requestUri] $message\n";

        // Ensure log directory exists
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents(self::$logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }

    /**
     * Log API request
     */
    public static function logRequest($method, $endpoint, $userId = null) {
        $message = "$method $endpoint";
        if ($userId) {
            $message .= " (User: $userId)";
        }
        self::info($message);
    }

    /**
     * Log authentication attempt
     */
    public static function logAuth($email, $success = true) {
        $status = $success ? 'SUCCESS' : 'FAILED';
        self::info("Authentication $status for: $email");
    }
}