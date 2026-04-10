<?php
/**
 * Notifications API
 * Handles user notifications and alerts
 */

require_once __DIR__ . '/BaseAPI.php';

class NotificationsAPI extends BaseAPI {
    /**
     * Get user notifications - GET /api/notifications
     */
    public function index() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 20));
        $unreadOnly = $this->getQuery('unread_only', false);

        $limit = min($limit, 50);
        $offset = ($page - 1) * $limit;

        $conn = $this->getConnection();

        $where = 'user_id = ' . $this->userId;
        if ($unreadOnly) {
            $where .= ' AND is_read = 0';
        }

        $countResult = $conn->query("SELECT COUNT(*) as total FROM notifications WHERE $where");
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        $stmt = $conn->prepare(
            'SELECT id, type, title, message, related_user_id, related_item_id, related_item_type, is_read, action_url, created_at 
             FROM notifications 
             WHERE user_id = ? 
             ORDER BY created_at DESC 
             LIMIT ?, ?'
        );
        $stmt->bind_param('iii', $this->userId, $offset, $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        $notifications = [];
        while ($notif = $result->fetch_assoc()) {
            // Get related user info if applicable
            if ($notif['related_user_id']) {
                $userStmt = $conn->prepare('SELECT name, profile_picture FROM users WHERE id = ?');
                $userStmt->bind_param('i', $notif['related_user_id']);
                $userStmt->execute();
                $userResult = $userStmt->get_result();
                $notif['related_user'] = $userResult->fetch_assoc();
            }
            $notifications[] = $notif;
        }

        Response::paginated($notifications, $total, $page, $limit, 'Notifications retrieved successfully');
    }

    /**
     * Get single notification - GET /api/notifications/{id}
     */
    public function show() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $notifId = $this->getQuery('id') ?? ($this->id ?? null);

        if (!$notifId || !is_numeric($notifId)) {
            Response::error('Notification ID is required', 400);
        }

        $conn = $this->getConnection();

        $stmt = $conn->prepare('SELECT * FROM notifications WHERE id = ? AND user_id = ?');
        $stmt->bind_param('ii', $notifId, $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('Notification not found', 404);
        }

        $notif = $result->fetch_assoc();

        // Mark as read
        $readStmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?');
        $readStmt->bind_param('i', $notifId);
        $readStmt->execute();

        Response::success($notif, 'Notification retrieved successfully');
    }

    /**
     * Mark notification as read - PUT /api/notifications/{id}/read
     */
    public function markAsRead() {
        if ($this->method !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $notifId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$notifId) {
            Response::error('Notification ID is required', 400);
        }

        $conn = $this->getConnection();

        // Verify ownership
        $stmt = $conn->prepare('SELECT user_id FROM notifications WHERE id = ?');
        $stmt->bind_param('i', $notifId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0 || $result->fetch_assoc()['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        // Update
        $updateStmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?');
        $updateStmt->bind_param('i', $notifId);
        $updateStmt->execute();

        Response::success(null, 'Notification marked as read');
    }

    /**
     * Mark all notifications as read - PUT /api/notifications/read-all
     */
    public function markAllAsRead() {
        if ($this->method !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $conn = $this->getConnection();

        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        $stmt->bind_param('i', $this->userId);
        $stmt->execute();

        Response::success(null, 'All notifications marked as read');
    }

    /**
     * Delete notification - DELETE /api/notifications/{id}
     */
    public function destroy() {
        if ($this->method !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $notifId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$notifId) {
            Response::error('Notification ID is required', 400);
        }

        $conn = $this->getConnection();

        // Verify ownership
        $stmt = $conn->prepare('SELECT user_id FROM notifications WHERE id = ?');
        $stmt->bind_param('i', $notifId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0 || $result->fetch_assoc()['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        // Delete
        $delStmt = $conn->prepare('DELETE FROM notifications WHERE id = ?');
        $delStmt->bind_param('i', $notifId);
        $delStmt->execute();

        Response::success(null, 'Notification deleted');
    }

    /**
     * Get unread count - GET /api/notifications/unread-count
     */
    public function getUnreadCount() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $conn = $this->getConnection();

        $stmt = $conn->prepare('SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->bind_param('i', $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        Response::success(['unread_count' => $row['count']], 'Unread count retrieved successfully');
    }

    /**
     * Delete all notifications - DELETE /api/notifications
     */
    public function deleteAll() {
        if ($this->method !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $conn = $this->getConnection();

        $stmt = $conn->prepare('DELETE FROM notifications WHERE user_id = ?');
        $stmt->bind_param('i', $this->userId);
        $stmt->execute();

        Response::success(null, 'All notifications deleted');
    }
}

// Route the request
$api = new NotificationsAPI();
$api->route();
?>
