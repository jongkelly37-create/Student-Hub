<?php
/**
 * Chat API
 * Handles direct messages and group chats
 */

require_once __DIR__ . '/BaseAPI.php';

class ChatAPI extends BaseAPI {
    /**
     * Get messages - GET /api/chat/messages
     */
    public function getMessages() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $otherUserId = intval($this->getQuery('user_id'));
        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 20));

        if (!$otherUserId) {
            Response::error('User ID is required', 400);
        }

        $limit = min($limit, 50);
        $offset = ($page - 1) * $limit;

        $conn = $this->getConnection();

        // Get total count
        $countResult = $conn->query(
            "SELECT COUNT(*) as total FROM messages 
             WHERE (sender_id = {$this->userId} AND receiver_id = $otherUserId) 
             OR (sender_id = $otherUserId AND receiver_id = {$this->userId})"
        );
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        // Get messages
        $stmt = $conn->prepare(
            'SELECT id, sender_id, receiver_id, content, is_read, created_at FROM messages 
             WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
             ORDER BY created_at DESC LIMIT ?, ?'
        );
        $stmt->bind_param('iiiiii', $this->userId, $otherUserId, $otherUserId, $this->userId, $offset, $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        $messages = [];
        while ($message = $result->fetch_assoc()) {
            $messages[] = $message;
        }

        // Mark messages as read
        $readStmt = $conn->prepare('UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0');
        $readStmt->bind_param('ii', $this->userId, $otherUserId);
        $readStmt->execute();

        Response::paginated($messages, $total, $page, $limit, 'Messages retrieved successfully');
    }

    /**
     * Send message - POST /api/chat/messages
     */
    public function sendMessage() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $receiverId = intval($this->getData('receiver_id'));
        $content = Validator::sanitize($this->getData('content'));

        if (!$receiverId || !$content) {
            Response::error('Receiver ID and content are required', 400);
        }

        if ($receiverId === $this->userId) {
            Response::error('Cannot message yourself', 400);
        }

        $conn = $this->getConnection();

        $stmt = $conn->prepare('INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)');
        $stmt->bind_param('iis', $this->userId, $receiverId, $content);

        if (!$stmt->execute()) {
            Response::error('Failed to send message', 500);
        }

        $messageId = $this->getLastId();

        // Create notification
        $notifTitle = 'New Message';
        $notifMessage = 'You have a new message';
        $notifType = 'message';
        $notifStmt = $conn->prepare(
            'INSERT INTO notifications (user_id, type, title, message, related_user_id) VALUES (?, ?, ?, ?, ?)'
        );
        $notifStmt->bind_param('isssi', $receiverId, $notifType, $notifTitle, $notifMessage, $this->userId);
        $notifStmt->execute();

        Logger::info("Message sent from user {$this->userId} to user $receiverId");

        Response::success(['id' => $messageId], 'Message sent successfully', 201);
    }

    /**
     * Get conversations - GET /api/chat/conversations
     */
    public function getConversations() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $conn = $this->getConnection();

        // Get unique conversations
        $stmt = $conn->prepare(
            'SELECT DISTINCT IF(sender_id = ?, receiver_id, sender_id) as user_id, 
             MAX(created_at) as last_message_time
             FROM messages 
             WHERE sender_id = ? OR receiver_id = ?
             GROUP BY user_id 
             ORDER BY last_message_time DESC'
        );
        $stmt->bind_param('iii', $this->userId, $this->userId, $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $conversations = [];
        while ($row = $result->fetch_assoc()) {
            $userId = $row['user_id'];
            $userStmt = $conn->prepare('SELECT id, name, profile_picture, is_online FROM users WHERE id = ?');
            $userStmt->bind_param('i', $userId);
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            $user = $userResult->fetch_assoc();

            // Get unread count
            $unreadStmt = $conn->prepare('SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND sender_id = ? AND is_read = 0');
            $unreadStmt->bind_param('ii', $this->userId, $userId);
            $unreadStmt->execute();
            $unreadResult = $unreadStmt->get_result();
            $unreadRow = $unreadResult->fetch_assoc();

            $user['unread_count'] = $unreadRow['count'];
            $conversations[] = $user;
        }

        Response::success($conversations, 'Conversations retrieved successfully');
    }

    /**
     * Create group - POST /api/chat/groups
     */
    public function createGroup() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $name = Validator::sanitize($this->getData('name'));
        $description = Validator::sanitize($this->getData('description'));
        $isPublic = $this->getData('is_public', false);

        if (!$name) {
            Response::error('Group name is required', 400);
        }

        $conn = $this->getConnection();

        // Create group
        $stmt = $conn->prepare('INSERT INTO groups (creator_id, name, description, is_public) VALUES (?, ?, ?, ?)');
        $isPublic = $isPublic ? 1 : 0;
        $stmt->bind_param('issi', $this->userId, $name, $description, $isPublic);

        if (!$stmt->execute()) {
            Response::error('Failed to create group', 500);
        }

        $groupId = $this->getLastId();

        // Add creator as admin member
        $role = 'admin';
        $memberStmt = $conn->prepare('INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, ?)');
        $memberStmt->bind_param('iis', $groupId, $this->userId, $role);
        $memberStmt->execute();

        Logger::info("Group created by user {$this->userId}: $groupId");

        Response::success(['id' => $groupId], 'Group created successfully', 201);
    }

    /**
     * Get group messages - GET /api/chat/groups/{id}/messages
     */
    public function getGroupMessages() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $groupId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 20));

        if (!$groupId) {
            Response::error('Group ID is required', 400);
        }

        // Check membership
        $conn = $this->getConnection();
        $memberStmt = $conn->prepare('SELECT id FROM group_members WHERE group_id = ? AND user_id = ?');
        $memberStmt->bind_param('ii', $groupId, $this->userId);
        $memberStmt->execute();
        if ($memberStmt->get_result()->num_rows === 0) {
            Response::error('Not a member of this group', 403);
        }

        $limit = min($limit, 50);
        $offset = ($page - 1) * $limit;

        $countResult = $conn->query("SELECT COUNT(*) as total FROM group_messages WHERE group_id = $groupId");
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        $stmt = $conn->prepare(
            'SELECT gm.id, gm.user_id, gm.content, gm.created_at, u.name, u.profile_picture 
             FROM group_messages gm 
             JOIN users u ON gm.user_id = u.id 
             WHERE gm.group_id = ? 
             ORDER BY gm.created_at DESC 
             LIMIT ?, ?'
        );
        $stmt->bind_param('iii', $groupId, $offset, $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        $messages = [];
        while ($message = $result->fetch_assoc()) {
            $messages[] = $message;
        }

        Response::paginated($messages, $total, $page, $limit, 'Group messages retrieved successfully');
    }

    /**
     * Send group message - POST /api/chat/groups/{id}/messages
     */
    public function sendGroupMessage() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $groupId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $content = Validator::sanitize($this->getData('content'));

        if (!$groupId || !$content) {
            Response::error('Group ID and content are required', 400);
        }

        $conn = $this->getConnection();

        // Check membership
        $memberStmt = $conn->prepare('SELECT id FROM group_members WHERE group_id = ? AND user_id = ?');
        $memberStmt->bind_param('ii', $groupId, $this->userId);
        $memberStmt->execute();
        if ($memberStmt->get_result()->num_rows === 0) {
            Response::error('Not a member of this group', 403);
        }

        $stmt = $conn->prepare('INSERT INTO group_messages (group_id, user_id, content) VALUES (?, ?, ?)');
        $stmt->bind_param('iis', $groupId, $this->userId, $content);

        if (!$stmt->execute()) {
            Response::error('Failed to send message', 500);
        }

        $messageId = $this->getLastId();

        Logger::info("Group message sent by user {$this->userId} to group $groupId");

        Response::success(['id' => $messageId], 'Message sent successfully', 201);
    }

    /**
     * Add member to group - POST /api/chat/groups/{id}/members
     */
    public function addMember() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $groupId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $newMemberId = intval($this->getData('user_id'));

        if (!$groupId || !$newMemberId) {
            Response::error('Group ID and user ID are required', 400);
        }

        $conn = $this->getConnection();

        // Check if admin
        $adminStmt = $conn->prepare('SELECT role FROM group_members WHERE group_id = ? AND user_id = ?');
        $adminStmt->bind_param('ii', $groupId, $this->userId);
        $adminStmt->execute();
        $adminResult = $adminStmt->get_result();

        if ($adminResult->num_rows === 0) {
            Response::error('Not a member of this group', 403);
        }

        $admin = $adminResult->fetch_assoc();
        if ($admin['role'] !== 'admin' && $admin['role'] !== 'moderator') {
            Response::error('Only admins can add members', 403);
        }

        // Add member
        $role = 'member';
        $memberStmt = $conn->prepare('INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, ?)');
        $memberStmt->bind_param('iis', $groupId, $newMemberId, $role);

        if (!$memberStmt->execute()) {
            Response::error('Failed to add member', 500);
        }

        Response::success(null, 'Member added successfully', 201);
    }
}

// Route the request
$api = new ChatAPI();
$api->route();
?>
