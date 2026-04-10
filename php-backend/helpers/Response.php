<?php
/**
 * API Response Helper
 * Standardized JSON responses for all API endpoints
 */

class Response {
    /**
     * Success response
     */
    public static function success($data = null, $message = 'Success', $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => time()
        ]);
        exit;
    }

    /**
     * Error response
     */
    public static function error($message = 'An error occurred', $statusCode = 400) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $message,
            'timestamp' => time()
        ]);
        exit;
    }

    /**
     * Pagination response
     */
    public static function paginated($data, $total, $page, $limit, $message = 'Success') {
        $totalPages = ceil($total / $limit);
        Response::success([
            'items' => $data,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total_items' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ]
        ], $message);
    }

    /**
     * Not found response
     */
    public static function notFound($resource = 'Resource') {
        self::error("$resource not found", 404);
    }

    /**
     * Unauthorized response
     */
    public static function unauthorized($message = 'Unauthorized') {
        self::error($message, 401);
    }

    /**
     * Forbidden response
     */
    public static function forbidden($message = 'Forbidden') {
        self::error($message, 403);
    }

    /**
     * Validation error response
     */
    public static function validationError($errors) {
        self::error('Validation failed', 422);
    }
}