<?php
/**
 * Marketplace API
 * Handles product listings, buying/selling, reviews
 */

require_once __DIR__ . '/BaseAPI.php';

class MarketplaceAPI extends BaseAPI {
    /**
     * Get all items - GET /api/marketplace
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

        $where = 'is_available = 1';
        if ($search) {
            $search = $conn->real_escape_string('%' . $search . '%');
            $where .= " AND (title LIKE '$search' OR description LIKE '$search')";
        }
        if ($category) {
            $category = $conn->real_escape_string($category);
            $where .= " AND category = '$category'";
        }

        $countResult = $conn->query("SELECT COUNT(*) as total FROM marketplace_items WHERE $where");
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        $query = "SELECT id, user_id, title, description, category, price, currency, image_url, condition, created_at FROM marketplace_items WHERE $where ORDER BY created_at DESC LIMIT $offset, $limit";
        $result = $conn->query($query);

        $items = [];
        while ($item = $result->fetch_assoc()) {
            $userStmt = $conn->prepare('SELECT name, profile_picture FROM users WHERE id = ?');
            $userStmt->bind_param('i', $item['user_id']);
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            $item['seller'] = $userResult->fetch_assoc();
            $items[] = $item;
        }

        Response::paginated($items, $total, $page, $limit, 'Items retrieved successfully');
    }

    /**
     * Get item by ID - GET /api/marketplace/{id}
     */
    public function show() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $itemId = $this->getQuery('id') ?? ($this->id ?? null);

        if (!$itemId || !is_numeric($itemId)) {
            Response::error('Item ID is required', 400);
        }

        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT * FROM marketplace_items WHERE id = ?');
        $stmt->bind_param('i', $itemId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('Item not found', 404);
        }

        $item = $result->fetch_assoc();

        // Get seller info
        $userStmt = $conn->prepare('SELECT id, name, profile_picture, reputation FROM users WHERE id = ?');
        $userStmt->bind_param('i', $item['user_id']);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $item['seller'] = $userResult->fetch_assoc();

        // Get reviews
        $reviewStmt = $conn->prepare('SELECT rating, review, created_at FROM marketplace_reviews WHERE item_id = ? ORDER BY created_at DESC');
        $reviewStmt->bind_param('i', $itemId);
        $reviewStmt->execute();
        $reviewResult = $reviewStmt->get_result();
        $item['reviews'] = [];
        while ($review = $reviewResult->fetch_assoc()) {
            $item['reviews'][] = $review;
        }

        // Increment views
        $viewStmt = $conn->prepare('UPDATE marketplace_items SET views = views + 1 WHERE id = ?');
        $viewStmt->bind_param('i', $itemId);
        $viewStmt->execute();

        Response::success($item, 'Item retrieved successfully');
    }

    /**
     * Create item listing - POST /api/marketplace
     */
    public function store() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $title = Validator::sanitize($this->getData('title'));
        $description = Validator::sanitize($this->getData('description'));
        $category = Validator::sanitize($this->getData('category'));
        $price = floatval($this->getData('price'));
        $currency = $this->getData('currency', 'USD');
        $condition = Validator::sanitize($this->getData('condition'));

        if (!$title || !$price) {
            Response::error('Title and price are required', 400);
        }

        if ($price < 0) {
            Response::error('Price must be positive', 400);
        }

        $conn = $this->getConnection();

        $imageUrl = null;
        if (isset($_FILES['image'])) {
            $uploadResult = FileUpload::uploadImage($_FILES['image'], 'marketplace/');
            if ($uploadResult['success']) {
                $imageUrl = $uploadResult['path'];
            }
        }

        $stmt = $conn->prepare(
            'INSERT INTO marketplace_items (user_id, title, description, category, price, currency, image_url, condition) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('isssdsss', $this->userId, $title, $description, $category, $price, $currency, $imageUrl, $condition);

        if (!$stmt->execute()) {
            Response::error('Failed to create listing', 500);
        }

        $itemId = $this->getLastId();

        Logger::info("Marketplace item created by user {$this->userId}: $itemId");

        Response::success(['id' => $itemId], 'Item listed successfully', 201);
    }

    /**
     * Update item - PUT /api/marketplace/{id}
     */
    public function update() {
        if ($this->method !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $itemId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$itemId) {
            Response::error('Item ID is required', 400);
        }

        $conn = $this->getConnection();

        // Check ownership
        $stmt = $conn->prepare('SELECT user_id FROM marketplace_items WHERE id = ?');
        $stmt->bind_param('i', $itemId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0 || $result->fetch_assoc()['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        $title = $this->getData('title');
        $price = $this->getData('price');
        $isAvailable = $this->getData('is_available');

        $updates = [];
        $params = [];
        $types = '';

        if ($title) {
            $updates[] = 'title = ?';
            $title = Validator::sanitize($title);
            $params[] = $title;
            $types .= 's';
        }

        if ($price !== null) {
            $updates[] = 'price = ?';
            $params[] = floatval($price);
            $types .= 'd';
        }

        if ($isAvailable !== null) {
            $updates[] = 'is_available = ?';
            $params[] = $isAvailable ? 1 : 0;
            $types .= 'i';
        }

        if (!empty($updates)) {
            $params[] = $itemId;
            $types .= 'i';
            $query = 'UPDATE marketplace_items SET ' . implode(', ', $updates) . ', updated_at = NOW() WHERE id = ?';
            $updateStmt = $conn->prepare($query);
            $updateStmt->bind_param($types, ...$params);
            $updateStmt->execute();
        }

        Response::success(null, 'Item updated successfully');
    }

    /**
     * Delete item - DELETE /api/marketplace/{id}
     */
    public function destroy() {
        if ($this->method !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $itemId = intval($this->getQuery('id') ?? ($this->id ?? null));

        $conn = $this->getConnection();

        $stmt = $conn->prepare('SELECT user_id, image_url FROM marketplace_items WHERE id = ?');
        $stmt->bind_param('i', $itemId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0 || $result->fetch_assoc()['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        $item = $result->fetch_assoc();
        if ($item['image_url']) {
            FileUpload::deleteFile($item['image_url']);
        }

        $delStmt = $conn->prepare('DELETE FROM marketplace_items WHERE id = ?');
        $delStmt->bind_param('i', $itemId);
        $delStmt->execute();

        Response::success(null, 'Item deleted successfully');
    }

    /**
     * Add to favorites - POST /api/marketplace/{id}/favorite
     */
    public function favorite() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $itemId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$itemId) {
            Response::error('Item ID is required', 400);
        }

        $conn = $this->getConnection();

        $stmt = $conn->prepare('SELECT id FROM marketplace_favorites WHERE user_id = ? AND item_id = ?');
        $stmt->bind_param('ii', $this->userId, $itemId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            Response::error('Already favorited', 400);
        }

        $insStmt = $conn->prepare('INSERT INTO marketplace_favorites (user_id, item_id) VALUES (?, ?)');
        $insStmt->bind_param('ii', $this->userId, $itemId);
        $insStmt->execute();

        Response::success(null, 'Item added to favorites', 201);
    }

    /**
     * Remove from favorites - DELETE /api/marketplace/{id}/favorite
     */
    public function unfavorite() {
        if ($this->method !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $itemId = intval($this->getQuery('id') ?? ($this->id ?? null));

        $conn = $this->getConnection();
        $stmt = $conn->prepare('DELETE FROM marketplace_favorites WHERE user_id = ? AND item_id = ?');
        $stmt->bind_param('ii', $this->userId, $itemId);
        $stmt->execute();

        Response::success(null, 'Item removed from favorites');
    }

    /**
     * Add review - POST /api/marketplace/{id}/review
     */
    public function addReview() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $itemId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $rating = intval($this->getData('rating'));
        $review = Validator::sanitize($this->getData('review'));

        if (!$itemId || $rating < 1 || $rating > 5) {
            Response::error('Valid item ID and rating (1-5) are required', 400);
        }

        $conn = $this->getConnection();

        // Get seller ID
        $itemStmt = $conn->prepare('SELECT user_id FROM marketplace_items WHERE id = ?');
        $itemStmt->bind_param('i', $itemId);
        $itemStmt->execute();
        $itemResult = $itemStmt->get_result();

        if ($itemResult->num_rows === 0) {
            Response::error('Item not found', 404);
        }

        $item = $itemResult->fetch_assoc();
        $sellerId = $item['user_id'];

        $stmt = $conn->prepare('INSERT INTO marketplace_reviews (user_id, seller_id, item_id, rating, review) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('iiiis', $this->userId, $sellerId, $itemId, $rating, $review);
        $stmt->execute();

        Response::success(null, 'Review added successfully', 201);
    }
}

// Route the request
$api = new MarketplaceAPI();
$api->route();
?>
