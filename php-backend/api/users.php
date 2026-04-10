<?php
/**
 * Users API
 * Handles user profiles, follow system, and user data
 */

require_once __DIR__ . '/BaseAPI.php';

class UsersAPI extends BaseAPI {
    /**
     * Get all users - GET /api/users
     */
    public function index() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 10));
        $search = Validator::sanitize($this->getQuery('search', ''));

        $limit = min($limit, 50); // Max 50 per page
        $offset = ($page - 1) * $limit;

        $conn = $this->getConnection();

        // Build query
        $where = '1=1';
        if ($search) {
            $search = $conn->real_escape_string('%' . $search . '%');
            $where = "(name LIKE '$search' OR university LIKE '$search' OR department LIKE '$search')";
        }

        // Get total count
        $countResult = $conn->query("SELECT COUNT(*) as total FROM users WHERE $where");
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        // Get users
        $query = "SELECT id, name, email, university, department, year_of_study, profile_picture, bio, reputation, is_verified FROM users WHERE $where LIMIT $offset, $limit";
        $result = $conn->query($query);

        $users = [];
        while ($user = $result->fetch_assoc()) {
            // Get follower count
            $followerStmt = $conn->prepare('SELECT COUNT(*) as count FROM user_follows WHERE following_id = ?');
            $followerStmt->bind_param('i', $user['id']);
            $followerStmt->execute();
            $followerResult = $followerStmt->get_result();
            $followerRow = $followerResult->fetch_assoc();
            $user['follower_count'] = $followerRow['count'];

            $users[] = $user;
        }

        Response::paginated($users, $total, $page, $limit, 'Users retrieved successfully');
    }

    /**
     * Get user by ID - GET /api/users/{id}
     */
    public function show() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $userId = $this->getQuery('id') ?? ($this->id ?? null);
        
        if (!$userId || !is_numeric($userId)) {
            Response::error('User ID is required', 400);
        }

        $conn = $this->getConnection();

        // Get user
        $stmt = $conn->prepare(
            'SELECT id, name, email, university, department, year_of_study, profile_picture, bio, reputation, is_verified, created_at FROM users WHERE id = ?'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('User not found', 404);
        }

        $user = $result->fetch_assoc();

        // Get skills
        $skillStmt = $conn->prepare('SELECT skill FROM user_skills WHERE user_id = ?');
        $skillStmt->bind_param('i', $userId);
        $skillStmt->execute();
        $skillResult = $skillStmt->get_result();
        $user['skills'] = [];
        while ($skill = $skillResult->fetch_assoc()) {
            $user['skills'][] = $skill['skill'];
        }

        // Get interests
        $interestStmt = $conn->prepare('SELECT interest FROM user_interests WHERE user_id = ?');
        $interestStmt->bind_param('i', $userId);
        $interestStmt->execute();
        $interestResult = $interestStmt->get_result();
        $user['interests'] = [];
        while ($interest = $interestResult->fetch_assoc()) {
            $user['interests'][] = $interest['interest'];
        }

        // Get follower count
        $followerStmt = $conn->prepare('SELECT COUNT(*) as count FROM user_follows WHERE following_id = ?');
        $followerStmt->bind_param('i', $userId);
        $followerStmt->execute();
        $followerResult = $followerStmt->get_result();
        $followerRow = $followerResult->fetch_assoc();
        $user['follower_count'] = $followerRow['count'];

        // Get following count
        $followingStmt = $conn->prepare('SELECT COUNT(*) as count FROM user_follows WHERE follower_id = ?');
        $followingStmt->bind_param('i', $userId);
        $followingStmt->execute();
        $followingResult = $followingStmt->get_result();
        $followingRow = $followingResult->fetch_assoc();
        $user['following_count'] = $followingRow['count'];

        // Check if current user follows this user
        if ($this->isAuthenticated && $this->userId !== $userId) {
            $followStmt = $conn->prepare('SELECT id FROM user_follows WHERE follower_id = ? AND following_id = ?');
            $followStmt->bind_param('ii', $this->userId, $userId);
            $followStmt->execute();
            $followResult = $followStmt->get_result();
            $user['is_following'] = $followResult->num_rows > 0;
        }

        Response::success($user, 'User retrieved successfully');
    }

    /**
     * Update user profile - PUT /api/users/{id}
     */
    public function update() {
        if ($this->method !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        // Verify authentication
        AuthMiddleware::verify();

        $userId = $this->getQuery('id') ?? ($this->id ?? $this->userId);
        
        // Users can only update their own profile
        if ($this->userId !== intval($userId)) {
            Response::error('Unauthorized', 403);
        }

        $name = $this->getData('name');
        $bio = $this->getData('bio');
        $university = $this->getData('university');
        $department = $this->getData('department');
        $skills = $this->getData('skills', []);
        $interests = $this->getData('interests', []);

        $conn = $this->getConnection();

        // Build update query
        $updates = [];
        $params = [];
        $types = '';

        if ($name) {
            $updates[] = 'name = ?';
            $name = Validator::sanitize($name);
            $params[] = $name;
            $types .= 's';
        }

        if ($bio !== null) {
            $updates[] = 'bio = ?';
            $bio = Validator::sanitize($bio);
            $params[] = $bio;
            $types .= 's';
        }

        if ($university) {
            $updates[] = 'university = ?';
            $university = Validator::sanitize($university);
            $params[] = $university;
            $types .= 's';
        }

        if ($department) {
            $updates[] = 'department = ?';
            $department = Validator::sanitize($department);
            $params[] = $department;
            $types .= 's';
        }

        if (empty($updates)) {
            Response::error('No data provided to update', 400);
        }

        // Add user ID to params
        $params[] = $userId;
        $types .= 'i';

        // Execute update
        $query = 'UPDATE users SET ' . implode(', ', $updates) . ', updated_at = NOW() WHERE id = ?';
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);

        if (!$stmt->execute()) {
            Response::error('Failed to update user', 500);
        }

        // Update skills
        if (is_array($skills)) {
            // Delete old skills
            $delStmt = $conn->prepare('DELETE FROM user_skills WHERE user_id = ?');
            $delStmt->bind_param('i', $userId);
            $delStmt->execute();

            // Insert new skills
            foreach ($skills as $skill) {
                $skill = Validator::sanitize($skill);
                $insStmt = $conn->prepare('INSERT INTO user_skills (user_id, skill) VALUES (?, ?)');
                $insStmt->bind_param('is', $userId, $skill);
                $insStmt->execute();
            }
        }

        // Update interests
        if (is_array($interests)) {
            // Delete old interests
            $delStmt = $conn->prepare('DELETE FROM user_interests WHERE user_id = ?');
            $delStmt->bind_param('i', $userId);
            $delStmt->execute();

            // Insert new interests
            foreach ($interests as $interest) {
                $interest = Validator::sanitize($interest);
                $insStmt = $conn->prepare('INSERT INTO user_interests (user_id, interest) VALUES (?, ?)');
                $insStmt->bind_param('is', $userId, $interest);
                $insStmt->execute();
            }
        }

        Logger::info("User profile updated: $userId");

        Response::success(null, 'Profile updated successfully');
    }

    /**
     * Upload profile picture - POST /api/users/{id}/upload-picture
     */
    public function uploadProfilePicture() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $userId = $this->getQuery('id') ?? ($this->id ?? $this->userId);

        if ($this->userId !== intval($userId)) {
            Response::error('Unauthorized', 403);
        }

        if (!isset($_FILES['profile_picture'])) {
            Response::error('No file provided', 400);
        }

        $uploadResult = FileUpload::uploadImage($_FILES['profile_picture'], 'profiles/');

        if (!$uploadResult['success']) {
            Response::error($uploadResult['error'], 400);
        }

        // Update database
        $conn = $this->getConnection();
        $path = $uploadResult['path'];
        $stmt = $conn->prepare('UPDATE users SET profile_picture = ? WHERE id = ?');
        $stmt->bind_param('si', $path, $userId);

        if (!$stmt->execute()) {
            Response::error('Failed to update profile picture', 500);
        }

        Logger::info("Profile picture uploaded for user: $userId");

        Response::success([
            'profile_picture' => $path
        ], 'Profile picture uploaded successfully', 201);
    }

    /**
     * Follow user - POST /api/users/{id}/follow
     */
    public function follow() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $userId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$userId) {
            Response::error('User ID is required', 400);
        }

        if ($this->userId === $userId) {
            Response::error('Cannot follow yourself', 400);
        }

        $conn = $this->getConnection();

        // Check if already following
        $stmt = $conn->prepare('SELECT id FROM user_follows WHERE follower_id = ? AND following_id = ?');
        $stmt->bind_param('ii', $this->userId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            Response::error('Already following this user', 400);
        }

        // Insert follow
        $insStmt = $conn->prepare('INSERT INTO user_follows (follower_id, following_id) VALUES (?, ?)');
        $insStmt->bind_param('ii', $this->userId, $userId);

        if (!$insStmt->execute()) {
            Response::error('Failed to follow user', 500);
        }

        // Create notification
        $notifTitle = 'User Followed';
        $notifMessage = 'Someone followed you';
        $notifStmt = $conn->prepare(
            'INSERT INTO notifications (user_id, type, title, message, related_user_id) VALUES (?, ?, ?, ?, ?)'
        );
        $notifType = 'follow';
        $notifStmt->bind_param('isssi', $userId, $notifType, $notifTitle, $notifMessage, $this->userId);
        $notifStmt->execute();

        Logger::info("User {$this->userId} followed user $userId");

        Response::success(null, 'User followed successfully', 201);
    }

    /**
     * Unfollow user - DELETE /api/users/{id}/follow
     */
    public function unfollow() {
        if ($this->method !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $userId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$userId) {
            Response::error('User ID is required', 400);
        }

        $conn = $this->getConnection();

        // Delete follow
        $stmt = $conn->prepare('DELETE FROM user_follows WHERE follower_id = ? AND following_id = ?');
        $stmt->bind_param('ii', $this->userId, $userId);

        if (!$stmt->execute()) {
            Response::error('Failed to unfollow user', 500);
        }

        Logger::info("User {$this->userId} unfollowed user $userId");

        Response::success(null, 'User unfollowed successfully');
    }
}

// Route the request
$api = new UsersAPI();
$api->route();
?>
