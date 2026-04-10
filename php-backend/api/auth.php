<?php
/**
 * Authentication API
 * Handles user registration, login, logout, and password reset
 */

require_once __DIR__ . '/BaseAPI.php';

class AuthAPI extends BaseAPI {
    /**
     * Register - POST /api/auth/register
     */
    public function register() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $name = Validator::sanitize($this->getData('name'));
        $email = Validator::sanitize($this->getData('email'));
        $password = $this->getData('password');
        $university = Validator::sanitize($this->getData('university'));
        $department = Validator::sanitize($this->getData('department'));
        $yearOfStudy = $this->getData('year_of_study');

        // Validate input
        if (!$name || !$email || !$password || !$university || !$department || !$yearOfStudy) {
            Response::error('All fields are required', 400);
        }

        if (!Validator::email($email)) {
            Response::error('Invalid email format', 400);
        }

        if (!Validator::passwordStrength($password)) {
            Response::error('Password must be at least 6 characters', 400);
        }

        // Validate enum
        $validYears = ['Freshman', 'Sophomore', 'Junior', 'Senior', 'Graduate', 'PhD', 'Other'];
        if (!in_array($yearOfStudy, $validYears)) {
            Response::error('Invalid year of study', 400);
        }

        // Check if user exists
        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            Response::error('User already exists with this email', 400);
        }

        // Hash password
        $hashedPassword = Password::hash($password);

        // Create user
        $stmt = $conn->prepare(
            'INSERT INTO users (name, email, password, university, department, year_of_study) 
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('ssssss', $name, $email, $hashedPassword, $university, $department, $yearOfStudy);

        if (!$stmt->execute()) {
            Response::error('Failed to create user', 500);
        }

        $userId = $this->getLastId();

        // Generate token
        $token = JWT::generate(['id' => $userId, 'email' => $email]);

        // Get user data
        $userStmt = $conn->prepare('SELECT id, name, email, university, department, year_of_study, profile_picture, bio, reputation, is_verified FROM users WHERE id = ?');
        $userStmt->bind_param('i', $userId);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $user = $userResult->fetch_assoc();
        $user['skills'] = [];
        $user['interests'] = [];

        Logger::info("User registered: $email");

        Response::success([
            'token' => $token,
            'user' => $user
        ], 'Registration successful', 201);
    }

    /**
     * Login - POST /api/auth/login
     */
    public function login() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $email = Validator::sanitize($this->getData('email'));
        $password = $this->getData('password');

        // Validate input
        if (!$email || !$password) {
            Response::error('Email and password are required', 400);
        }

        if (!Validator::email($email)) {
            Response::error('Invalid email format', 400);
        }

        // Get user
        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT id, name, email, password, university, department, year_of_study, profile_picture, bio, reputation, is_verified FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('Invalid email or password', 401);
        }

        $user = $result->fetch_assoc();

        // Verify password
        if (!Password::verify($password, $user['password'])) {
            Response::error('Invalid email or password', 401);
        }

        // Load skills and interests
        $userId = $user['id'];
        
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

        // Remove password from response
        unset($user['password']);

        // Update last login
        $updateStmt = $conn->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
        $updateStmt->bind_param('i', $userId);
        $updateStmt->execute();

        // Generate token
        $token = JWT::generate(['id' => $userId, 'email' => $email]);

        Logger::info("User logged in: $email");

        Response::success([
            'token' => $token,
            'user' => $user
        ], 'Login successful');
    }

    /**
     * Logout - POST /api/auth/logout
     */
    public function logout() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        // Verify token
        AuthMiddleware::verify();

        Logger::info("User logged out: {$this->userId}");

        Response::success(null, 'Logout successful');
    }

    /**
     * Get current user - GET /api/auth/me
     */
    public function me() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $user = AuthMiddleware::getCurrentUser();

        if (!$user) {
            Response::error('User not found', 404);
        }

        Response::success($user, 'User retrieved successfully');
    }

    /**
     * Forgot Password - POST /api/auth/forgot-password
     */
    public function forgotPassword() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $email = Validator::sanitize($this->getData('email'));

        if (!$email || !Validator::email($email)) {
            Response::error('Valid email is required', 400);
        }

        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            // Don't reveal if email exists
            Response::success(null, 'If email exists, password reset link has been sent');
        }

        $user = $result->fetch_assoc();
        $userId = $user['id'];

        // Generate reset token
        $resetToken = bin2hex(random_bytes(32));
        $resetExpires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

        $updateStmt = $conn->prepare('UPDATE users SET reset_password_token = ?, reset_password_expires = ? WHERE id = ?');
        $updateStmt->bind_param('ssi', $resetToken, $resetExpires, $userId);
        $updateStmt->execute();

        // TODO: Send email with reset link
        Logger::info("Password reset requested for: $email");

        Response::success([
            'resetToken' => $resetToken // Only for testing, remove in production
        ], 'Password reset link sent to email');
    }

    /**
     * Reset Password - POST /api/auth/reset-password
     */
    public function resetPassword() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        $resetToken = $this->getData('reset_token');
        $newPassword = $this->getData('password');

        if (!$resetToken || !$newPassword) {
            Response::error('Reset token and password are required', 400);
        }

        if (!Validator::passwordStrength($newPassword)) {
            Response::error('Password must be at least 6 characters', 400);
        }

        $conn = $this->getConnection();
        
        // Find user with valid reset token
        $stmt = $conn->prepare(
            'SELECT id FROM users WHERE reset_password_token = ? AND reset_password_expires > NOW()'
        );
        $stmt->bind_param('s', $resetToken);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('Invalid or expired reset token', 400);
        }

        $user = $result->fetch_assoc();
        $userId = $user['id'];

        // Hash new password
        $hashedPassword = Password::hash($newPassword);

        // Update password and clear reset token
        $updateStmt = $conn->prepare(
            'UPDATE users SET password = ?, reset_password_token = NULL, reset_password_expires = NULL WHERE id = ?'
        );
        $updateStmt->bind_param('si', $hashedPassword, $userId);

        if (!$updateStmt->execute()) {
            Response::error('Failed to reset password', 500);
        }

        Logger::info("Password reset successful for user ID: $userId");

        Response::success(null, 'Password reset successful');
    }
}

// Route the request
$api = new AuthAPI();
$api->route();
?>
