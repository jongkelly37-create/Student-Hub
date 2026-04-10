<?php
/**
 * Base API Class
 * All API endpoints extend this class
 */

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/Validator.php';
require_once __DIR__ . '/../../helpers/Response.php';
require_once __DIR__ . '/../../helpers/JWT.php';
require_once __DIR__ . '/../../helpers/Password.php';
require_once __DIR__ . '/../../helpers/Logger.php';
require_once __DIR__ . '/../../middleware/Middleware.php';

class BaseAPI {
    protected $db;
    protected $method;
    protected $endpoint;
    protected $data;
    protected $userId;
    protected $isAuthenticated = false;

    public function __construct() {
        // Setup error handling
        ErrorHandler::handle();

        // Setup security headers
        SecurityHeaders::apply();

        // Handle CORS
        CORSMiddleware::handle();

        // Check rate limiting
        RateLimitMiddleware::check();

        // Get database instance
        $this->db = Database::getInstance();
        
        // Parse request
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->parseURL();
        $this->getData();

        // Handle authentication for protected routes
        if ($this->isProtectedRoute()) {
            $payload = AuthMiddleware::verify();
            $this->userId = $payload['id'] ?? null;
            $this->isAuthenticated = true;
        }
    }

    /**
     * Parse URL to get endpoint and action
     */
    protected function parseURL() {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $this->endpoint = str_replace('/api/', '', $path);
    }

    /**
     * Get request data from POST/PUT/PATCH
     */
    protected function getData() {
        $input = file_get_contents('php://input');
        $this->data = json_decode($input, true) ?? $_POST ?? [];
    }

    /**
     * Check if route is protected (requires authentication)
     */
    protected function isProtectedRoute() {
        $publicEndpoints = [
            'auth/register',
            'auth/login',
            'auth/logout',
            'auth/forgot-password',
            'health'
        ];

        foreach ($publicEndpoints as $endpoint) {
            if (strpos($this->endpoint, $endpoint) === 0) {
                return false;
            }
        }

        return in_array($this->method, ['POST', 'PUT', 'DELETE', 'PATCH']);
    }

    /**
     * Get query parameter
     */
    protected function getQuery($key, $default = null) {
        return $_GET[$key] ?? $default;
    }

    /**
     * Get post/body data
     */
    protected function getData($key = null, $default = null) {
        if ($key === null) {
            return $this->data;
        }
        return $this->data[$key] ?? $default;
    }

    /**
     * Get current user ID
     */
    protected function getUserId() {
        return $this->userId;
    }

    /**
     * Check if current request is by authenticated user
     */
    protected function isAuthenticated() {
        return $this->isAuthenticated;
    }

    /**
     * Get database connection
     */
    protected function getConnection() {
        return $this->db->getConnection();
    }

    /**
     * Execute direct query
     */
    protected function query($sql) {
        return $this->db->query($sql);
    }

    /**
     * Prepare statement
     */
    protected function prepare($sql) {
        return $this->db->prepare($sql);
    }

    /**
     * Get last insert ID
     */
    protected function getLastId() {
        return $this->db->getLastInsertId();
    }

    /**
     * Get affected rows
     */
    protected function getAffectedRows() {
        return $this->db->getAffectedRows();
    }

    /**
     * Escape string
     */
    protected function escape($string) {
        return $this->db->escape($string);
    }

    /**
     * Validate request data
     */
    protected function validate($data, $rules) {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            
            foreach ($fieldRules as $rule) {
                if ($rule === 'required' && Validator::isEmpty($value ?? '')) {
                    $errors[$field][] = ucfirst($field) . ' is required';
                } elseif ($rule === 'email' && !empty($value) && !Validator::email($value)) {
                    $errors[$field][] = 'Invalid email format';
                } elseif ($rule === 'numeric' && !empty($value) && !is_numeric($value)) {
                    $errors[$field][] = ucfirst($field) . ' must be numeric';
                } elseif ($rule === 'unique' && !empty($value)) {
                    // This would need to be handled differently
                }
            }
        }

        return empty($errors) ? true : $errors;
    }

    /**
     * Route request to appropriate method
     */
    public function route() {
        $parts = explode('/', trim($this->endpoint, '/'));
        
        $action = 'index';
        if (count($parts) > 1) {
            $action = strtolower($parts[1]);
        }

        // Map HTTP method to action
        switch ($this->method) {
            case 'GET':
                if (isset($parts[2]) && is_numeric($parts[2])) {
                    $this->id = $parts[2];
                    $method = 'show';
                } else {
                    $method = 'index';
                }
                break;
            case 'POST':
                $method = 'store';
                break;
            case 'PUT':
                $this->id = $parts[2] ?? null;
                $method = 'update';
                break;
            case 'DELETE':
                $this->id = $parts[2] ?? null;
                $method = 'destroy';
                break;
            default:
                $method = 'index';
        }

        if (method_exists($this, $method)) {
            $this->$method();
        } else {
            Response::error('Endpoint not found', 404);
        }
    }

    /**
     * Default index method
     */
    protected function index() {
        Response::error('Method not implemented', 501);
    }

    /**
     * Default show method
     */
    protected function show() {
        Response::error('Method not implemented', 501);
    }

    /**
     * Default store method
     */
    protected function store() {
        Response::error('Method not implemented', 501);
    }

    /**
     * Default update method
     */
    protected function update() {
        Response::error('Method not implemented', 501);
    }

    /**
     * Default destroy method
     */
    protected function destroy() {
        Response::error('Method not implemented', 501);
    }
}
?>
