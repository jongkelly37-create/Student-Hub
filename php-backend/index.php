<?php
/**
 * Main API Router
 * Routes all API requests to appropriate endpoints
 */

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/helpers/Validator.php';
require_once __DIR__ . '/helpers/Response.php';
require_once __DIR__ . '/helpers/JWT.php';
require_once __DIR__ . '/helpers/Password.php';
require_once __DIR__ . '/helpers/Logger.php';
require_once __DIR__ . '/middleware/Middleware.php';

// Setup error handling and security headers
ErrorHandler::handle();
SecurityHeaders::apply();
CORSMiddleware::handle();
RateLimitMiddleware::check();

// Parse the request URL
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = $_SERVER['SCRIPT_NAME'];

// Remove script name from URI if present
if (strpos($request_uri, $script_name) === 0) {
    $request_uri = substr($request_uri, strlen($script_name));
}

// Remove /api/ prefix and query string
$request_path = parse_url($request_uri, PHP_URL_PATH);
$request_path = str_replace('/api/', '', $request_path);
$request_path = trim($request_path, '/');

// Health check endpoint
if ($request_path === 'health' || empty($request_path)) {
    Response::success(['status' => 'OK', 'timestamp' => date('Y-m-d H:i:s')], 'API is running');
    exit;
}

// Route to appropriate API endpoint
$paths = explode('/', $request_path);
$resource = $paths[0] ?? null;

switch ($resource) {
    case 'auth':
        require_once __DIR__ . '/api/auth.php';
        break;
    
    case 'users':
        require_once __DIR__ . '/api/users.php';
        break;
    
    case 'notes':
        require_once __DIR__ . '/api/notes.php';
        break;
    
    case 'marketplace':
        require_once __DIR__ . '/api/marketplace.php';
        break;
    
    case 'jobs':
        require_once __DIR__ . '/api/jobs.php';
        break;
    
    case 'forum':
        require_once __DIR__ . '/api/forum.php';
        break;
    
    case 'chat':
        require_once __DIR__ . '/api/chat.php';
        break;
    
    case 'notifications':
        require_once __DIR__ . '/api/notifications.php';
        break;
    
    default:
        Response::error('Endpoint not found', 404);
        break;
}
?>
