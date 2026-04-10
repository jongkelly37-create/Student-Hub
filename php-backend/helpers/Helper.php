<?php
/**
 * Response Handler - Standardized API Responses
 */
class Response {
    /**
     * Send success response
     */
    public static function success($data = null, $message = 'Success', $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        
        echo json_encode([
            'success' => true,
            'status' => $statusCode,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    /**
     * Send error response
     */
    public static function error($message = 'An error occurred', $statusCode = 400, $data = null) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        
        echo json_encode([
            'success' => false,
            'status' => $statusCode,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    /**
     * Send paginated response
     */
    public static function paginated($data, $total, $page, $limit, $message = 'Success') {
        $totalPages = ceil($total / $limit);
        
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        
        echo json_encode([
            'success' => true,
            'status' => 200,
            'message' => $message,
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'totalPages' => $totalPages
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
}

/**
 * JWT Token Handler - Professional JWT Implementation
 */
class JWT {
    /**
     * Generate JWT Token
     */
    public static function generate($payload, $expiresIn = null) {
        $header = [
            'typ' => 'JWT',
            'alg' => JWT_ALGORITHM
        ];
        
        $expiresIn = $expiresIn ?? JWT_EXPIRATION;
        $payload['exp'] = time() + $expiresIn;
        $payload['iat'] = time();
        
        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));
        
        $signature = self::base64UrlEncode(
            hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, JWT_SECRET, true)
        );
        
        return $headerEncoded . '.' . $payloadEncoded . '.' . $signature;
    }

    /**
     * Verify JWT Token
     */
    public static function verify($token) {
        if (!$token) {
            return false;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return false;
        }

        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;

        // Verify signature
        $expectedSignature = self::base64UrlEncode(
            hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, JWT_SECRET, true)
        );

        if ($signatureEncoded !== $expectedSignature) {
            return false;
        }

        // Decode and verify payload
        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);
        
        if (!$payload) {
            return false;
        }

        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return false;
        }

        return $payload;
    }

    /**
     * Get token from request headers
     */
    public static function getTokenFromHeader() {
        $headers = getallheaders();
        
        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
            if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                return $matches[1];
            }
        }
        
        return null;
    }

    /**
     * Base64 URL encode
     */
    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private static function base64UrlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 4 - strlen($data) % 4));
    }
}

/**
 * Password Handler - Secure password hashing with bcrypt
 */
class Password {
    private static $options = [
        'cost' => 12,
        'algorithm' => PASSWORD_BCRYPT
    ];

    /**
     * Hash password
     */
    public static function hash($password) {
        return password_hash($password, PASSWORD_BCRYPT, self::$options);
    }

    /**
     * Verify password
     */
    public static function verify($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Check if password needs rehashing
     */
    public static function needsRehash($hash) {
        return password_needs_rehashing($hash, PASSWORD_BCRYPT, self::$options);
    }

    /**
     * Generate random password
     */
    public static function generate($length = 16) {
        return bin2hex(random_bytes($length));
    }
}

/**
 * Validation Helper - Input validation
 */
class Validator {
    /**
     * Validate email
     */
    public static function email($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate URL
     */
    public static function url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Validate IP address
     */
    public static function ip($ip) {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * Validate integer
     */
    public static function integer($value) {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    /**
     * Validate float
     */
    public static function float($value) {
        return filter_var($value, FILTER_VALIDATE_FLOAT) !== false;
    }

    /**
     * Check if string is empty or null
     */
    public static function isEmpty($string) {
        return empty(trim($string));
    }

    /**
     * Validate string length
     */
    public static function length($string, $min = null, $max = null) {
        $length = strlen($string);
        
        if ($min !== null && $length < $min) {
            return false;
        }
        
        if ($max !== null && $length > $max) {
            return false;
        }
        
        return true;
    }

    /**
     * Validate password strength
     */
    public static function passwordStrength($password) {
        return strlen($password) >= 6;
    }

    /**
     * Validate enum value
     */
    public static function enum($value, array $allowedValues) {
        return in_array($value, $allowedValues);
    }

    /**
     * Sanitize string
     */
    public static function sanitize($string) {
        return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Upload Handler - Secure file uploads
 */
class FileUpload {
    /**
     * Handle image upload
     */
    public static function uploadImage($file, $destination = 'images/') {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'error' => 'Invalid file upload'];
        }

        // Validate file size
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return ['success' => false, 'error' => 'File too large'];
        }

        // Validate file type
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExt, ALLOWED_IMAGE_TYPES)) {
            return ['success' => false, 'error' => 'Invalid file type'];
        }

        // Create unique filename
        $newFilename = uniqid('img_', true) . '.' . $fileExt;
        $uploadPath = UPLOAD_PATH . $destination;

        // Create directory if not exists
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $filePath = $uploadPath . $newFilename;

        // Move file
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            return [
                'success' => true,
                'filename' => $newFilename,
                'path' => $destination . $newFilename,
                'fullPath' => $filePath
            ];
        }

        return ['success' => false, 'error' => 'Failed to upload file'];
    }

    /**
     * Handle document upload
     */
    public static function uploadDocument($file, $destination = 'documents/') {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'error' => 'Invalid file upload'];
        }

        // Validate file size
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return ['success' => false, 'error' => 'File too large'];
        }

        // Validate file type
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExt, ALLOWED_FILE_TYPES)) {
            return ['success' => false, 'error' => 'Invalid file type'];
        }

        // Create unique filename
        $newFilename = uniqid('doc_', true) . '.' . $fileExt;
        $uploadPath = UPLOAD_PATH . $destination;

        // Create directory if not exists
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $filePath = $uploadPath . $newFilename;

        // Move file
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            return [
                'success' => true,
                'filename' => $newFilename,
                'path' => $destination . $newFilename,
                'fullPath' => $filePath
            ];
        }

        return ['success' => false, 'error' => 'Failed to upload file'];
    }

    /**
     * Delete file
     */
    public static function deleteFile($filePath) {
        $fullPath = UPLOAD_PATH . $filePath;
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        return false;
    }
}

/**
 * Logger - Simple logging utility
 */
class Logger {
    private static $logPath = __DIR__ . '/../logs/';

    /**
     * Log message
     */
    public static function log($message, $type = 'info') {
        if (!is_dir(self::$logPath)) {
            mkdir(self::$logPath, 0755, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $logFile = self::$logPath . date('Y-m-d') . '.log';
        $logMessage = "[$timestamp] [$type] $message" . PHP_EOL;

        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }

    /**
     * Log error
     */
    public static function error($message) {
        self::log($message, 'ERROR');
    }

    /**
     * Log info
     */
    public static function info($message) {
        self::log($message, 'INFO');
    }

    /**
     * Log warning
     */
    public static function warning($message) {
        self::log($message, 'WARNING');
    }
}
?>
