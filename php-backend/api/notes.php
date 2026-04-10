<?php
/**
 * Notes API
 * Handles note CRUD operations, likes, and comments
 */

require_once __DIR__ . '/BaseAPI.php';

class NotesAPI extends BaseAPI {
    /**
     * Get all notes - GET /api/notes
     */
    public function index() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 10));
        $search = Validator::sanitize($this->getQuery('search', ''));
        $subject = Validator::sanitize($this->getQuery('subject', ''));

        $limit = min($limit, 50);
        $offset = ($page - 1) * $limit;

        $conn = $this->getConnection();

        // Build query
        $where = 'is_public = 1';
        if ($search) {
            $search = $conn->real_escape_string('%' . $search . '%');
            $where .= " AND (title LIKE '$search' OR description LIKE '$search' OR subject LIKE '$search')";
        }
        if ($subject) {
            $subject = $conn->real_escape_string($subject);
            $where .= " AND subject = '$subject'";
        }

        // Get total count
        $countResult = $conn->query("SELECT COUNT(*) as total FROM notes WHERE $where");
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        // Get notes
        $query = "SELECT id, user_id, title, description, subject, course_code, university, department, fellow_count, view_count, created_at FROM notes WHERE $where ORDER BY created_at DESC LIMIT $offset, $limit";
        $result = $conn->query($query);

        $notes = [];
        while ($note = $result->fetch_assoc()) {
            // Get user info
            $userStmt = $conn->prepare('SELECT name, profile_picture FROM users WHERE id = ?');
            $userStmt->bind_param('i', $note['user_id']);
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            $user = $userResult->fetch_assoc();
            $note['user'] = $user;

            $notes[] = $note;
        }

        Response::paginated($notes, $total, $page, $limit, 'Notes retrieved successfully');
    }

    /**
     * Get note by ID - GET /api/notes/{id}
     */
    public function show() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $noteId = $this->getQuery('id') ?? ($this->id ?? null);

        if (!$noteId || !is_numeric($noteId)) {
            Response::error('Note ID is required', 400);
        }

        $conn = $this->getConnection();

        // Get note
        $stmt = $conn->prepare('SELECT * FROM notes WHERE id = ?');
        $stmt->bind_param('i', $noteId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('Note not found', 404);
        }

        $note = $result->fetch_assoc();

        // Check access
        if (!$note['is_public'] && $note['user_id'] !== $this->userId) {
            Response::error('Access denied', 403);
        }

        // Get user info
        $userStmt = $conn->prepare('SELECT name, profile_picture FROM users WHERE id = ?');
        $userStmt->bind_param('i', $note['user_id']);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $note['user'] = $userResult->fetch_assoc();

        // Get like count
        $likeStmt = $conn->prepare('SELECT COUNT(*) as count FROM note_likes WHERE note_id = ?');
        $likeStmt->bind_param('i', $noteId);
        $likeStmt->execute();
        $likeResult = $likeStmt->get_result();
        $likeRow = $likeResult->fetch_assoc();
        $note['like_count'] = $likeRow['count'];

        // Check if current user liked
        if ($this->isAuthenticated) {
            $userLikeStmt = $conn->prepare('SELECT id FROM note_likes WHERE note_id = ? AND user_id = ?');
            $userLikeStmt->bind_param('ii', $noteId, $this->userId);
            $userLikeStmt->execute();
            $userLikeResult = $userLikeStmt->get_result();
            $note['is_liked'] = $userLikeResult->num_rows > 0;
        }

        // Increment view count
        $viewStmt = $conn->prepare('UPDATE notes SET view_count = view_count + 1 WHERE id = ?');
        $viewStmt->bind_param('i', $noteId);
        $viewStmt->execute();

        Response::success($note, 'Note retrieved successfully');
    }

    /**
     * Create note - POST /api/notes
     */
    public function store() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $title = Validator::sanitize($this->getData('title'));
        $description = Validator::sanitize($this->getData('description'));
        $subject = Validator::sanitize($this->getData('subject'));
        $courseCode = Validator::sanitize($this->getData('course_code'));
        $university = Validator::sanitize($this->getData('university'));
        $department = Validator::sanitize($this->getData('department'));
        $content = $this->getData('content'); // Don't sanitize content to preserve formatting
        $isPublic = $this->getData('is_public', true);

        if (!$title || !$content) {
            Response::error('Title and content are required', 400);
        }

        $conn = $this->getConnection();

        // Save file if provided
        $filePath = null;
        if (isset($_FILES['file'])) {
            $uploadResult = FileUpload::uploadDocument($_FILES['file'], 'notes/');
            if ($uploadResult['success']) {
                $filePath = $uploadResult['path'];
            }
        }

        // Insert note
        $stmt = $conn->prepare(
            'INSERT INTO notes (user_id, title, description, subject, course_code, university, department, content, file_path, is_public) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        
        $isPublic = $isPublic ? 1 : 0;
        $stmt->bind_param('issssssssi', $this->userId, $title, $description, $subject, $courseCode, $university, $department, $content, $filePath, $isPublic);

        if (!$stmt->execute()) {
            Response::error('Failed to create note', 500);
        }

        $noteId = $this->getLastId();

        Logger::info("Note created by user {$this->userId}: $noteId");

        Response::success(['id' => $noteId], 'Note created successfully', 201);
    }

    /**
     * Update note - PUT /api/notes/{id}
     */
    public function update() {
        if ($this->method !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $noteId = $this->getQuery('id') ?? ($this->id ?? null);

        if (!$noteId || !is_numeric($noteId)) {
            Response::error('Note ID is required', 400);
        }

        $conn = $this->getConnection();

        // Check ownership
        $stmt = $conn->prepare('SELECT user_id FROM notes WHERE id = ?');
        $stmt->bind_param('i', $noteId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('Note not found', 404);
        }

        $note = $result->fetch_assoc();

        if ($note['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        $title = $this->getData('title');
        $description = $this->getData('description');
        $subject = $this->getData('subject');
        $content = $this->getData('content');
        $isPublic = $this->getData('is_public');

        $updates = [];
        $params = [];
        $types = '';

        if ($title) {
            $updates[] = 'title = ?';
            $title = Validator::sanitize($title);
            $params[] = $title;
            $types .= 's';
        }

        if ($description !== null) {
            $updates[] = 'description = ?';
            $description = Validator::sanitize($description);
            $params[] = $description;
            $types .= 's';
        }

        if ($subject !== null) {
            $updates[] = 'subject = ?';
            $subject = Validator::sanitize($subject);
            $params[] = $subject;
            $types .= 's';
        }

        if ($content !== null) {
            $updates[] = 'content = ?';
            $params[] = $content;
            $types .= 's';
        }

        if ($isPublic !== null) {
            $updates[] = 'is_public = ?';
            $isPublic = $isPublic ? 1 : 0;
            $params[] = $isPublic;
            $types .= 'i';
        }

        if (empty($updates)) {
            Response::error('No data provided to update', 400);
        }

        $params[] = $noteId;
        $types .= 'i';

        $query = 'UPDATE notes SET ' . implode(', ', $updates) . ', updated_at = NOW() WHERE id = ?';
        $updateStmt = $conn->prepare($query);
        $updateStmt->bind_param($types, ...$params);

        if (!$updateStmt->execute()) {
            Response::error('Failed to update note', 500);
        }

        Logger::info("Note updated by user {$this->userId}: $noteId");

        Response::success(null, 'Note updated successfully');
    }

    /**
     * Delete note - DELETE /api/notes/{id}
     */
    public function destroy() {
        if ($this->method !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $noteId = $this->getQuery('id') ?? ($this->id ?? null);

        if (!$noteId || !is_numeric($noteId)) {
            Response::error('Note ID is required', 400);
        }

        $conn = $this->getConnection();

        // Check ownership
        $stmt = $conn->prepare('SELECT user_id, file_path FROM notes WHERE id = ?');
        $stmt->bind_param('i', $noteId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('Note not found', 404);
        }

        $note = $result->fetch_assoc();

        if ($note['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        // Delete associated file
        if ($note['file_path']) {
            FileUpload::deleteFile($note['file_path']);
        }

        // Delete note and associated data
        $delStmt = $conn->prepare('DELETE FROM notes WHERE id = ?');
        $delStmt->bind_param('i', $noteId);

        if (!$delStmt->execute()) {
            Response::error('Failed to delete note', 500);
        }

        Logger::info("Note deleted by user {$this->userId}: $noteId");

        Response::success(null, 'Note deleted successfully');
    }

    /**
     * Like note - POST /api/notes/{id}/like
     */
    public function like() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $noteId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$noteId) {
            Response::error('Note ID is required', 400);
        }

        $conn = $this->getConnection();

        // Check if already liked
        $stmt = $conn->prepare('SELECT id FROM note_likes WHERE user_id = ? AND note_id = ?');
        $stmt->bind_param('ii', $this->userId, $noteId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            Response::error('Already liked this note', 400);
        }

        // Insert like
        $insStmt = $conn->prepare('INSERT INTO note_likes (user_id, note_id) VALUES (?, ?)');
        $insStmt->bind_param('ii', $this->userId, $noteId);

        if (!$insStmt->execute()) {
            Response::error('Failed to like note', 500);
        }

        // Update fellow_count
        $updateStmt = $conn->prepare('UPDATE notes SET fellow_count = fellow_count + 1 WHERE id = ?');
        $updateStmt->bind_param('i', $noteId);
        $updateStmt->execute();

        Logger::info("Note liked by user {$this->userId}: $noteId");

        Response::success(null, 'Note liked successfully', 201);
    }

    /**
     * Unlike note - DELETE /api/notes/{id}/like
     */
    public function unlike() {
        if ($this->method !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $noteId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$noteId) {
            Response::error('Note ID is required', 400);
        }

        $conn = $this->getConnection();

        // Delete like
        $stmt = $conn->prepare('DELETE FROM note_likes WHERE user_id = ? AND note_id = ?');
        $stmt->bind_param('ii', $this->userId, $noteId);

        if (!$stmt->execute()) {
            Response::error('Failed to unlike note', 500);
        }

        // Update fellow_count
        $updateStmt = $conn->prepare('UPDATE notes SET fellow_count = GREATEST(0, fellow_count - 1) WHERE id = ?');
        $updateStmt->bind_param('i', $noteId);
        $updateStmt->execute();

        Logger::info("Note unliked by user {$this->userId}: $noteId");

        Response::success(null, 'Note unliked successfully');
    }

    /**
     * Add comment to note - POST /api/notes/{id}/comments
     */
    public function comment() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $noteId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $comment = Validator::sanitize($this->getData('comment'));

        if (!$noteId || !$comment) {
            Response::error('Note ID and comment are required', 400);
        }

        $conn = $this->getConnection();

        // Insert comment
        $stmt = $conn->prepare('INSERT INTO note_comments (user_id, note_id, comment) VALUES (?, ?, ?)');
        $stmt->bind_param('iis', $this->userId, $noteId, $comment);

        if (!$stmt->execute()) {
            Response::error('Failed to add comment', 500);
        }

        $commentId = $this->getLastId();

        Logger::info("Comment added by user {$this->userId} to note $noteId");

        Response::success(['id' => $commentId], 'Comment added successfully', 201);
    }

    /**
     * Get note comments - GET /api/notes/{id}/comments
     */
    public function getComments() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $noteId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 10));

        if (!$noteId) {
            Response::error('Note ID is required', 400);
        }

        $limit = min($limit, 50);
        $offset = ($page - 1) * $limit;

        $conn = $this->getConnection();

        // Get total count
        $countResult = $conn->query("SELECT COUNT(*) as total FROM note_comments WHERE note_id = $noteId");
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        // Get comments
        $stmt = $conn->prepare('SELECT nc.id, nc.user_id, nc.comment, nc.created_at, u.name, u.profile_picture FROM note_comments nc JOIN users u ON nc.user_id = u.id WHERE nc.note_id = ? ORDER BY nc.created_at DESC LIMIT ?, ?');
        $stmt->bind_param('iii', $noteId, $offset, $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        $comments = [];
        while ($comment = $result->fetch_assoc()) {
            $comments[] = $comment;
        }

        Response::paginated($comments, $total, $page, $limit, 'Comments retrieved successfully');
    }
}

// Route the request
$api = new NotesAPI();
$api->route();
?>
