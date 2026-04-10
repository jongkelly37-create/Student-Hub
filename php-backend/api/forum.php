<?php
/**
 * Forum API
 * Handles forum posts, replies, and discussions
 */

require_once __DIR__ . '/BaseAPI.php';

class ForumAPI extends BaseAPI {
    /**
     * Get all posts - GET /api/forum
     */
    public function index() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 10));
        $search = Validator::sanitize($this->getQuery('search', ''));
        $category = Validator::sanitize($this->getQuery('category', ''));

        $limit = min($limit, 50);
        $offset = ($page - 1) * $limit;

        $conn = $this->getConnection();

        $where = 'is_locked = 0';
        if ($search) {
            $search = $conn->real_escape_string('%' . $search . '%');
            $where .= " AND (title LIKE '$search' OR content LIKE '$search' OR tags LIKE '$search')";
        }
        if ($category) {
            $category = $conn->real_escape_string($category);
            $where .= " AND category = '$category'";
        }

        $countResult = $conn->query("SELECT COUNT(*) as total FROM forum_posts WHERE $where");
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        $query = "SELECT fp.id, fp.user_id, fp.title, fp.content, fp.category, fp.views, fp.is_pinned, fp.created_at, 
                          u.name, u.profile_picture, u.university, u.department, u.year_of_study
                   FROM forum_posts fp 
                   JOIN users u ON fp.user_id = u.id 
                   WHERE $where ORDER BY fp.is_pinned DESC, fp.created_at DESC LIMIT $offset, $limit";
        $result = $conn->query($query);

        $posts = [];
        while ($post = $result->fetch_assoc()) {
            // Get likes count
            $likeStmt = $conn->prepare('SELECT COUNT(*) as likes FROM forum_likes WHERE post_id = ?');
            $likeStmt->bind_param('i', $post['id']);
            $likeStmt->execute();
            $likeResult = $likeStmt->get_result();
            $likes = $likeResult->fetch_assoc()['likes'];

            // Get comments count
            $commentStmt = $conn->prepare('SELECT COUNT(*) as comments FROM forum_replies WHERE post_id = ?');
            $commentStmt->bind_param('i', $post['id']);
            $commentStmt->execute();
            $commentResult = $commentStmt->get_result();
            $comments = $commentResult->fetch_assoc()['comments'];

            // Check if current user liked
            $userLiked = false;
            if ($this->isAuthenticated) {
                $userLikeStmt = $conn->prepare('SELECT id FROM forum_likes WHERE post_id = ? AND user_id = ?');
                $userLikeStmt->bind_param('ii', $post['id'], $this->userId);
                $userLikeStmt->execute();
                $userLiked = $userLikeStmt->get_result()->num_rows > 0;
            }

            $posts[] = [
                '_id' => $post['id'],
                'title' => $post['title'],
                'content' => $post['content'],
                'category' => $post['category'],
                'views' => $post['views'],
                'is_pinned' => (bool)$post['is_pinned'],
                'createdAt' => $post['created_at'],
                'author' => [
                    '_id' => $post['user_id'],
                    'name' => $post['name'],
                    'profilePicture' => $post['profile_picture'],
                    'school' => $post['university'],
                    'educationLevel' => $post['year_of_study'],
                    'isOnline' => false
                ],
                'likes' => array_fill(0, $likes, ['user' => ['_id' => 'dummy']]),
                'comments' => array_fill(0, $comments, ['user' => ['_id' => 'dummy']]),
                'userLiked' => $userLiked,
                'images' => []
            ];
        }

        Response::paginated($posts, $total, $page, $limit, 'Posts retrieved successfully');
    }

    /**
     * Get post by ID - GET /api/forum/{id}
     */
    public function show() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $postId = $this->getQuery('id') ?? ($this->id ?? null);

        if (!$postId || !is_numeric($postId)) {
            Response::error('Post ID is required', 400);
        }

        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT * FROM forum_posts WHERE id = ?');
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('Post not found', 404);
        }

        $post = $result->fetch_assoc();

        $userStmt = $conn->prepare('SELECT name, profile_picture FROM users WHERE id = ?');
        $userStmt->bind_param('i', $post['user_id']);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $post['author'] = $userResult->fetch_assoc();

        // Increment views
        $viewStmt = $conn->prepare('UPDATE forum_posts SET views = views + 1 WHERE id = ?');
        $viewStmt->bind_param('i', $postId);
        $viewStmt->execute();

        Response::success($post, 'Post retrieved successfully');
    }

    /**
     * Create post - POST /api/forum
     */
    public function store() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $title = Validator::sanitize($this->getData('title'));
        $content = $this->getData('content');
        $category = Validator::sanitize($this->getData('category', ''));
        $tags = Validator::sanitize($this->getData('tags', ''));

        if (!$title || !$content) {
            Response::error('Title and content are required', 400);
        }

        $conn = $this->getConnection();

        $stmt = $conn->prepare('INSERT INTO forum_posts (user_id, title, content, category, tags) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('issss', $this->userId, $title, $content, $category, $tags);

        if (!$stmt->execute()) {
            Response::error('Failed to create post', 500);
        }

        $postId = $this->getLastId();

        Logger::info("Forum post created by user {$this->userId}: $postId");

        Response::success(['id' => $postId], 'Post created successfully', 201);
    }

    /**
     * Update post - PUT /api/forum/{id}
     */
    public function update() {
        if ($this->method !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $postId = intval($this->getQuery('id') ?? ($this->id ?? null));

        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT user_id FROM forum_posts WHERE id = ?');
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0 || $result->fetch_assoc()['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        $title = $this->getData('title');
        $content = $this->getData('content');

        $updates = [];
        $params = [];
        $types = '';

        if ($title) {
            $updates[] = 'title = ?';
            $title = Validator::sanitize($title);
            $params[] = $title;
            $types .= 's';
        }

        if ($content) {
            $updates[] = 'content = ?';
            $params[] = $content;
            $types .= 's';
        }

        if (!empty($updates)) {
            $params[] = $postId;
            $types .= 'i';
            $query = 'UPDATE forum_posts SET ' . implode(', ', $updates) . ' WHERE id = ?';
            $updateStmt = $conn->prepare($query);
            $updateStmt->bind_param($types, ...$params);
            $updateStmt->execute();
        }

        Response::success(null, 'Post updated successfully');
    }

    /**
     * Delete post - DELETE /api/forum/{id}
     */
    public function destroy() {
        if ($this->method !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $postId = intval($this->getQuery('id') ?? ($this->id ?? null));

        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT user_id FROM forum_posts WHERE id = ?');
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0 || $result->fetch_assoc()['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        $delStmt = $conn->prepare('DELETE FROM forum_posts WHERE id = ?');
        $delStmt->bind_param('i', $postId);
        $delStmt->execute();

        Response::success(null, 'Post deleted successfully');
    }

    /**
     * Add reply to post - POST /api/forum/{id}/replies
     */
    public function reply() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $postId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $content = $this->getData('content');

        if (!$postId || !$content) {
            Response::error('Post ID and content are required', 400);
        }

        $conn = $this->getConnection();

        $stmt = $conn->prepare('INSERT INTO forum_replies (post_id, user_id, content) VALUES (?, ?, ?)');
        $stmt->bind_param('iis', $postId, $this->userId, $content);

        if (!$stmt->execute()) {
            Response::error('Failed to add reply', 500);
        }

        $replyId = $this->getLastId();

        Logger::info("Forum reply added by user {$this->userId} to post $postId");

        Response::success(['id' => $replyId], 'Reply added successfully', 201);
    }

    /**
     * Get replies for post - GET /api/forum/{id}/replies
     */
    public function getReplies() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $postId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 10));

        if (!$postId) {
            Response::error('Post ID is required', 400);
        }

        $limit = min($limit, 50);
        $offset = ($page - 1) * $limit;

        $conn = $this->getConnection();

        $countResult = $conn->query("SELECT COUNT(*) as total FROM forum_replies WHERE post_id = $postId");
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        $stmt = $conn->prepare(
            'SELECT fr.id, fr.user_id, fr.content, fr.upvotes, fr.is_answer, fr.created_at, u.name, u.profile_picture 
             FROM forum_replies fr 
             JOIN users u ON fr.user_id = u.id 
             WHERE fr.post_id = ? 
             ORDER BY fr.is_answer DESC, fr.upvotes DESC, fr.created_at ASC 
             LIMIT ?, ?'
        );
        $stmt->bind_param('iii', $postId, $offset, $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        $replies = [];
        while ($reply = $result->fetch_assoc()) {
            if ($this->isAuthenticated) {
                $upvoteStmt = $conn->prepare('SELECT id FROM forum_reply_upvotes WHERE reply_id = ? AND user_id = ?');
                $upvoteStmt->bind_param('ii', $reply['id'], $this->userId);
                $upvoteStmt->execute();
                $reply['is_upvoted'] = $upvoteStmt->get_result()->num_rows > 0;
            }
            $replies[] = $reply;
        }

        Response::paginated($replies, $total, $page, $limit, 'Replies retrieved successfully');
    }

    /**
     * Like post - POST /api/forum/{id}/like
     */
    public function like() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $postId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$postId) {
            Response::error('Post ID is required', 400);
        }

        $conn = $this->getConnection();

        // Check if already liked
        $checkStmt = $conn->prepare('SELECT id FROM forum_likes WHERE post_id = ? AND user_id = ?');
        $checkStmt->bind_param('ii', $postId, $this->userId);
        $checkStmt->execute();
        $exists = $checkStmt->get_result()->num_rows > 0;

        if ($exists) {
            // Unlike
            $delStmt = $conn->prepare('DELETE FROM forum_likes WHERE post_id = ? AND user_id = ?');
            $delStmt->bind_param('ii', $postId, $this->userId);
            $delStmt->execute();
            $action = 'unliked';
        } else {
            // Like
            $insStmt = $conn->prepare('INSERT INTO forum_likes (post_id, user_id) VALUES (?, ?)');
            $insStmt->bind_param('ii', $postId, $this->userId);
            $insStmt->execute();
            $action = 'liked';
        }

        // Get new like count
        $countStmt = $conn->prepare('SELECT COUNT(*) as count FROM forum_likes WHERE post_id = ?');
        $countStmt->bind_param('i', $postId);
        $countStmt->execute();
        $count = $countStmt->get_result()->fetch_assoc()['count'];

        Logger::info("User {$this->userId} $action post $postId");

        Response::success(['likes' => $count, 'action' => $action], "Post $action successfully");
    }

    /**
     * Get comments for post - GET /api/forum/{id}/comments
     */
    public function getComments() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $postId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 20));

        if (!$postId) {
            Response::error('Post ID is required', 400);
        }

        $limit = min($limit, 50);
        $offset = ($page - 1) * $limit;

        $conn = $this->getConnection();

        // Get total count
        $countStmt = $conn->prepare('SELECT COUNT(*) as total FROM forum_replies WHERE post_id = ?');
        $countStmt->bind_param('i', $postId);
        $countStmt->execute();
        $total = $countStmt->get_result()->fetch_assoc()['total'];

        // Get comments
        $stmt = $conn->prepare(
            'SELECT fr.id, fr.content, fr.created_at, u.name, u.profile_picture 
             FROM forum_replies fr 
             JOIN users u ON fr.user_id = u.id 
             WHERE fr.post_id = ? 
             ORDER BY fr.created_at ASC 
             LIMIT ? OFFSET ?'
        );
        $stmt->bind_param('iii', $postId, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();

        $comments = [];
        while ($comment = $result->fetch_assoc()) {
            $comments[] = [
                'id' => $comment['id'],
                'content' => $comment['content'],
                'createdAt' => $comment['created_at'],
                'author' => [
                    'name' => $comment['name'],
                    'profilePicture' => $comment['profile_picture']
                ]
            ];
        }

        Response::paginated($comments, $total, $page, $limit, 'Comments retrieved successfully');
    }

    /**
     * Add comment to post - POST /api/forum/{id}/comments
     */
    public function addComment() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $postId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $content = $this->getData('content');

        if (!$postId || !$content) {
            Response::error('Post ID and content are required', 400);
        }

        $conn = $this->getConnection();

        $stmt = $conn->prepare('INSERT INTO forum_replies (post_id, user_id, content) VALUES (?, ?, ?)');
        $stmt->bind_param('iis', $postId, $this->userId, $content);

        if (!$stmt->execute()) {
            Response::error('Failed to add comment', 500);
        }

        $commentId = $this->getLastId();

        Logger::info("Comment added by user {$this->userId} to post $postId");

        Response::success(['id' => $commentId], 'Comment added successfully', 201);
    }

    /**
     * Upvote reply - POST /api/forum/replies/{id}/upvote
     */
    public function upvoteReply() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $replyId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$replyId) {
            Response::error('Reply ID is required', 400);
        }

        $conn = $this->getConnection();

        $stmt = $conn->prepare('SELECT id FROM forum_reply_upvotes WHERE reply_id = ? AND user_id = ?');
        $stmt->bind_param('ii', $replyId, $this->userId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            Response::error('Already upvoted', 400);
        }

        $insStmt = $conn->prepare('INSERT INTO forum_reply_upvotes (reply_id, user_id) VALUES (?, ?)');
        $insStmt->bind_param('ii', $replyId, $this->userId);
        $insStmt->execute();

        // Update upvote count
        $updateStmt = $conn->prepare('UPDATE forum_replies SET upvotes = upvotes + 1 WHERE id = ?');
        $updateStmt->bind_param('i', $replyId);
        $updateStmt->execute();

        Response::success(null, 'Reply upvoted successfully', 201);
    }
}

// Route the request
$api = new ForumAPI();

// Parse endpoint for sub-actions
$parts = explode('/', trim($api->endpoint, '/'));
$resource = $parts[0] ?? null;
$id = $parts[1] ?? null;
$action = $parts[2] ?? null;

if ($id && is_numeric($id)) {
    $api->id = $id;
    if ($action === 'like') {
        $api->like();
    } elseif ($action === 'comment') {
        $api->addComment();
    } elseif ($action === 'comments') {
        $api->getComments();
    } elseif ($action === 'replies') {
        if ($api->method === 'GET') {
            $api->getReplies();
        } elseif ($api->method === 'POST') {
            $api->reply();
        }
    } else {
        $api->show();
    }
} else {
    if ($api->method === 'GET') {
        $api->index();
    } elseif ($api->method === 'POST') {
        $api->store();
    }
}
?>
