<?php
/**
 * Authentication Middleware
 * Verifies JWT tokens and protects routes
 */

require_once __DIR__ . '/../helpers/Helper.php';

/**
 * Error Handler Middleware
 */
class ErrorHandler {
    public static function handle() {
        set_error_handler(function($errno, $errstr, $errfile, $errline) {
            Logger::error("$errstr in $errfile:$errline");
            Response::error('An error occurred', 500);
        });

        set_exception_handler(function($exception) {
            Logger::error($exception->getMessage());
            Response::error($exception->getMessage(), 500);
        });
    }
}

/**
 * Security Headers Middleware
 */
class SecurityHeaders {
    public static function apply() {
        if (ENVIRONMENT === 'production') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

/**
 * CORS Middleware
 */
class CORSMiddleware {
    public static function handle() {
        global $ALLOWED_ORIGINS;

        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if (in_array($origin, $ALLOWED_ORIGINS)) {
            header("Access-Control-Allow-Origin: $origin");
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            exit(0);
        }
    }
}

/**
 * Rate Limit Middleware
 */
class RateLimitMiddleware {
    private static $requests = [];

    public static function check() {
        $ip = $_SERVER['REMOTE_ADDR'];
        $now = time();
        $window = API_RATE_LIMIT_WINDOW;

        if (!isset(self::$requests[$ip])) {
            self::$requests[$ip] = [];
        }

        // Remove old requests outside the window
        self::$requests[$ip] = array_filter(self::$requests[$ip], function($timestamp) use ($now, $window) {
            return ($now - $timestamp) < $window;
        });

        if (count(self::$requests[$ip]) >= API_RATE_LIMIT) {
            Response::error('Too many requests', 429);
        }

        self::$requests[$ip][] = $now;
    }
}

/**
 * Authentication Middleware
 */
class AuthMiddleware {

class AuthMiddleware {
    /**
     * Verify authentication token
     */
    public static function verify() {
        $token = JWT::getTokenFromHeader();

        if (!$token) {
            Response::error('No token provided', 401);
        }

        $payload = JWT::verify($token);

        if (!$payload) {
            Response::error('Invalid or expired token', 401);
        }

        return $payload;
    }

    /**
     * Get current user ID from token
     */
    public static function getUserId() {
        $payload = self::verify();
        return $payload['id'] ?? null;
    }

    /**
     * Get current user data
     */
    public static function getCurrentUser() {
        $payload = self::verify();
        $userId = $payload['id'];

        $db = Database::getInstance();
        $conn = $db->getConnection();

        $stmt = $conn->prepare('SELECT id, name, email, university, department, year_of_study, profile_picture, bio, reputation, is_verified FROM users WHERE id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return null;
        }

        $user = $result->fetch_assoc();

        // Load skills and interests
        $skillStmt = $conn->prepare('SELECT skill FROM user_skills WHERE user_id = ?');
        $skillStmt->bind_param('i', $userId);
        $skillStmt->execute();
        $skillResult = $skillStmt->get_result();
        $user['skills'] = [];
        while ($skill = $skillResult->fetch_assoc()) {
            $user['skills'][] = $skill['skill'];
        }

        $interestStmt = $conn->prepare('SELECT interest FROM user_interests WHERE user_id = ?');
        $interestStmt->bind_param('i', $userId);
        $interestStmt->execute();
        $interestResult = $interestStmt->get_result();
        $user['interests'] = [];
        while ($interest = $interestResult->fetch_assoc()) {
            $user['interests'][] = $interest['interest'];
        }

        return $user;
    }

    /**
     * Get current user data
     */
    public static function getCurrentUser() {
        $userId = self::getUserId();

        if (!$userId) {
            return null;
        }

        $db = Database::getInstance();
        $conn = $db->getConnection();

        $stmt = $conn->prepare('SELECT id, name, email, university, department, year_of_study, profile_picture, bio, reputation, is_verified, is_online FROM users WHERE id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return null;
        }

        $user = $result->fetch_assoc();
        
        // Load user skills
        $skillStmt = $conn->prepare('SELECT skill FROM user_skills WHERE user_id = ?');
        $skillStmt->bind_param('i', $userId);
        $skillStmt->execute();
        $skillResult = $skillStmt->get_result();
        
        $user['skills'] = [];
        while ($skill = $skillResult->fetch_assoc()) {
            $user['skills'][] = $skill['skill'];
        }

        // Load user interests
        $interestStmt = $conn->prepare('SELECT interest FROM user_interests WHERE user_id = ?');
        $interestStmt->bind_param('i', $userId);
        $interestStmt->execute();
        $interestResult = $interestStmt->get_result();
        
        $user['interests'] = [];
        while ($interest = $interestResult->fetch_assoc()) {
            $user['interests'][] = $interest['interest'];
        }

        return $user;
    }
}

/**
 * CORS Middleware
 * Handles Cross-Origin Resource Sharing
 */
class CORSMiddleware {
    public static function handle() {
        global $ALLOWED_ORIGINS;
        
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        
        if (in_array($origin, $ALLOWED_ORIGINS)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Credentials: true');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');

        // Handle preflight requests
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
}

/**
 * Rate Limit Middleware
 * Implements basic rate limiting
 */
class RateLimitMiddleware {
    /**
     * Check rate limit
     */
    public static function check() {
        $ip = self::getClientIP();
        $cacheKey = 'rate_limit_' . $ip;
        $requestFile = sys_get_temp_dir() . '/' . md5($cacheKey) . '.txt';

        $requests = [];
        if (file_exists($requestFile)) {
            $requests = json_decode(file_get_contents($requestFile), true);
        }

        // Clean old requests
        $now = time();
        $requests = array_filter($requests, function($timestamp) use ($now) {
            return ($now - $timestamp) < API_RATE_LIMIT_WINDOW;
        });

        if (count($requests) >= API_RATE_LIMIT) {
            Response::error('Too many requests. Please try again later.', 429);
        }

        // Add current request
        $requests[] = $now;
        file_put_contents($requestFile, json_encode($requests));

        return true;
    }

    /**
     * Get client IP address
     */
    private static function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return trim($ip);
    }
}

/**
 * Error Handler Middleware
 */
class ErrorHandler {
    /**
     * Handle fatal errors
     */
    public static function handle() {
        set_error_handler(function($errno, $errstr, $errfile, $errline) {
            Logger::error("PHP Error: $errstr in $errfile on line $errline");
            
            if (ENVIRONMENT === 'production') {
                Response::error('An internal server error occurred', 500);
            } else {
                Response::error($errstr, 500, ['file' => $errfile, 'line' => $errline]);
            }
        });

        set_exception_handler(function($exception) {
            Logger::error('Exception: ' . $exception->getMessage());
            
            if (ENVIRONMENT === 'production') {
                Response::error('An error occurred', 500);
            } else {
                Response::error($exception->getMessage(), 500);
            }
        });
    }
}

/**
 * Security Headers Middleware
 */
class SecurityHeaders {
    public static function apply() {
        foreach (SECURITY_HEADERS as $header => $value) {
            header("$header: $value");
        }
        
        // Additional security headers
        header('Content-Type: application/json; charset=utf-8');
        header('X-Powered-By: Student Hub API');
    }
}
?>
