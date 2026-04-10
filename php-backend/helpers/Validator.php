<?php
/**
 * Input Validation Helper
 * Professional validation for all user inputs
 */

class Validator {
    /**
     * Sanitize string input
     */
    public static function sanitize($input) {
        if (!$input) return '';
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email format
     */
    public static function email($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate password strength
     */
    public static function passwordStrength($password) {
        // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
        return strlen($password) >= 8 &&
               preg_match('/[A-Z]/', $password) &&
               preg_match('/[a-z]/', $password) &&
               preg_match('/[0-9]/', $password);
    }

    /**
     * Validate phone number (E.164 format)
     */
    public static function phone($phone) {
        return preg_match('/^\+?[1-9]\d{1,14}$/', $phone);
    }

    /**
     * Validate URL
     */
    public static function url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Validate integer
     */
    public static function integer($value, $min = null, $max = null) {
        if (!is_numeric($value)) return false;
        $int = (int)$value;
        if ($min !== null && $int < $min) return false;
        if ($max !== null && $int > $max) return false;
        return true;
    }

    /**
     * Validate string length
     */
    public static function length($string, $min = null, $max = null) {
        $len = strlen($string);
        if ($min !== null && $len < $min) return false;
        if ($max !== null && $len > $max) return false;
        return true;
    }

    /**
     * Validate enum values
     */
    public static function enum($value, $allowed) {
        return in_array($value, $allowed);
    }

    /**
     * Validate date format (YYYY-MM-DD)
     */
    public static function date($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}