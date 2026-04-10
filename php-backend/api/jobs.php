<?php
/**
 * Jobs API
 * Handles job listings, applications, and saved jobs
 */

require_once __DIR__ . '/BaseAPI.php';

class JobsAPI extends BaseAPI {
    /**
     * Get all jobs - GET /api/jobs
     */
    public function index() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $page = intval($this->getQuery('page', 1));
        $limit = intval($this->getQuery('limit', 10));
        $search = Validator::sanitize($this->getQuery('search', ''));
        $jobType = Validator::sanitize($this->getQuery('job_type', ''));

        $limit = min($limit, 50);
        $offset = ($page - 1) * $limit;

        $conn = $this->getConnection();

        $where = 'is_active = 1';
        if ($search) {
            $search = $conn->real_escape_string('%' . $search . '%');
            $where .= " AND (title LIKE '$search' OR company LIKE '$search' OR description LIKE '$search')";
        }
        if ($jobType) {
            $jobType = $conn->real_escape_string($jobType);
            $where .= " AND job_type = '$jobType'";
        }

        $countResult = $conn->query("SELECT COUNT(*) as total FROM jobs WHERE $where");
        $countRow = $countResult->fetch_assoc();
        $total = $countRow['total'];

        $query = "SELECT id, user_id, title, company, location, job_type, salary_min, salary_max, salary_currency, experience_level, views, applications_count, application_deadline, created_at FROM jobs WHERE $where ORDER BY created_at DESC LIMIT $offset, $limit";
        $result = $conn->query($query);

        $jobs = [];
        while ($job = $result->fetch_assoc()) {
            $userStmt = $conn->prepare('SELECT name, profile_picture FROM users WHERE id = ?');
            $userStmt->bind_param('i', $job['user_id']);
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            $job['poster'] = $userResult->fetch_assoc();
            $jobs[] = $job;
        }

        Response::paginated($jobs, $total, $page, $limit, 'Jobs retrieved successfully');
    }

    /**
     * Get job by ID - GET /api/jobs/{id}
     */
    public function show() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        $jobId = $this->getQuery('id') ?? ($this->id ?? null);

        if (!$jobId || !is_numeric($jobId)) {
            Response::error('Job ID is required', 400);
        }

        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT * FROM jobs WHERE id = ?');
        $stmt->bind_param('i', $jobId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            Response::error('Job not found', 404);
        }

        $job = $result->fetch_assoc();

        $userStmt = $conn->prepare('SELECT name, profile_picture FROM users WHERE id = ?');
        $userStmt->bind_param('i', $job['user_id']);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $job['poster'] = $userResult->fetch_assoc();

        // Check if user has applied
        if ($this->isAuthenticated) {
            $appStmt = $conn->prepare('SELECT id FROM job_applications WHERE user_id = ? AND job_id = ?');
            $appStmt->bind_param('ii', $this->userId, $jobId);
            $appStmt->execute();
            $job['has_applied'] = $appStmt->get_result()->num_rows > 0;

            $savedStmt = $conn->prepare('SELECT id FROM saved_jobs WHERE user_id = ? AND job_id = ?');
            $savedStmt->bind_param('ii', $this->userId, $jobId);
            $savedStmt->execute();
            $job['is_saved'] = $savedStmt->get_result()->num_rows > 0;
        }

        // Increment views
        $viewStmt = $conn->prepare('UPDATE jobs SET views = views + 1 WHERE id = ?');
        $viewStmt->bind_param('i', $jobId);
        $viewStmt->execute();

        Response::success($job, 'Job retrieved successfully');
    }

    /**
     * Post job - POST /api/jobs
     */
    public function store() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $title = Validator::sanitize($this->getData('title'));
        $company = Validator::sanitize($this->getData('company'));
        $description = $this->getData('description');
        $jobType = $this->getData('job_type');
        $location = Validator::sanitize($this->getData('location'));
        $salaryMin = $this->getData('salary_min');
        $salaryMax = $this->getData('salary_max');
        $experienceLevel = $this->getData('experience_level');
        $applicationDeadline = $this->getData('application_deadline');

        if (!$title || !$company || !$description || !$jobType) {
            Response::error('Title, company, description, and job type are required', 400);
        }

        $validJobTypes = ['Full-time', 'Part-time', 'Internship', 'Contract', 'Freelance'];
        if (!in_array($jobType, $validJobTypes)) {
            Response::error('Invalid job type', 400);
        }

        $conn = $this->getConnection();

        $stmt = $conn->prepare(
            'INSERT INTO jobs (user_id, title, company, description, job_type, location, salary_min, salary_max, experience_level, application_deadline) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        
        $stmt->bind_param('isssssdds', $this->userId, $title, $company, $description, $jobType, $location, $salaryMin, $salaryMax, $experienceLevel, $applicationDeadline);

        if (!$stmt->execute()) {
            Response::error('Failed to post job', 500);
        }

        $jobId = $this->getLastId();

        Logger::info("Job posted by user {$this->userId}: $jobId");

        Response::success(['id' => $jobId], 'Job posted successfully', 201);
    }

    /**
     * Update job - PUT /api/jobs/{id}
     */
    public function update() {
        if ($this->method !== 'PUT') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $jobId = intval($this->getQuery('id') ?? ($this->id ?? null));

        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT user_id FROM jobs WHERE id = ?');
        $stmt->bind_param('i', $jobId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0 || $result->fetch_assoc()['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        $isActive = $this->getData('is_active');

        if ($isActive !== null) {
            $isActive = $isActive ? 1 : 0;
            $updateStmt = $conn->prepare('UPDATE jobs SET is_active = ? WHERE id = ?');
            $updateStmt->bind_param('ii', $isActive, $jobId);
            $updateStmt->execute();
        }

        Response::success(null, 'Job updated successfully');
    }

    /**
     * Delete job - DELETE /api/jobs/{id}
     */
    public function destroy() {
        if ($this->method !== 'DELETE') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $jobId = intval($this->getQuery('id') ?? ($this->id ?? null));

        $conn = $this->getConnection();
        $stmt = $conn->prepare('SELECT user_id FROM jobs WHERE id = ?');
        $stmt->bind_param('i', $jobId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0 || $result->fetch_assoc()['user_id'] !== $this->userId) {
            Response::error('Unauthorized', 403);
        }

        $delStmt = $conn->prepare('DELETE FROM jobs WHERE id = ?');
        $delStmt->bind_param('i', $jobId);
        $delStmt->execute();

        Response::success(null, 'Job deleted successfully');
    }

    /**
     * Apply for job - POST /api/jobs/{id}/apply
     */
    public function apply() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $jobId = intval($this->getQuery('id') ?? ($this->id ?? null));
        $coverLetter = Validator::sanitize($this->getData('cover_letter'));

        if (!$jobId) {
            Response::error('Job ID is required', 400);
        }

        $conn = $this->getConnection();

        // Check if already applied
        $stmt = $conn->prepare('SELECT id FROM job_applications WHERE user_id = ? AND job_id = ?');
        $stmt->bind_param('ii', $this->userId, $jobId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            Response::error('Already applied for this job', 400);
        }

        // Handle resume upload
        $resumePath = null;
        if (isset($_FILES['resume'])) {
            $uploadResult = FileUpload::uploadDocument($_FILES['resume'], 'resumes/');
            if ($uploadResult['success']) {
                $resumePath = $uploadResult['path'];
            }
        }

        $insStmt = $conn->prepare('INSERT INTO job_applications (user_id, job_id, resume_file_path, cover_letter) VALUES (?, ?, ?, ?)');
        $insStmt->bind_param('iiss', $this->userId, $jobId, $resumePath, $coverLetter);

        if (!$insStmt->execute()) {
            Response::error('Failed to apply', 500);
        }

        // Update applications count
        $updateStmt = $conn->prepare('UPDATE jobs SET applications_count = applications_count + 1 WHERE id = ?');
        $updateStmt->bind_param('i', $jobId);
        $updateStmt->execute();

        Logger::info("User {$this->userId} applied for job $jobId");

        Response::success(null, 'Application submitted successfully', 201);
    }

    /**
     * Save job - POST /api/jobs/{id}/save
     */
    public function saveJob() {
        if ($this->method !== 'POST') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $jobId = intval($this->getQuery('id') ?? ($this->id ?? null));

        if (!$jobId) {
            Response::error('Job ID is required', 400);
        }

        $conn = $this->getConnection();

        $stmt = $conn->prepare('SELECT id FROM saved_jobs WHERE user_id = ? AND job_id = ?');
        $stmt->bind_param('ii', $this->userId, $jobId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            Response::error('Job already saved', 400);
        }

        $insStmt = $conn->prepare('INSERT INTO saved_jobs (user_id, job_id) VALUES (?, ?)');
        $insStmt->bind_param('ii', $this->userId, $jobId);
        $insStmt->execute();

        Response::success(null, 'Job saved successfully', 201);
    }

    /**
     * Get saved jobs - GET /api/jobs/saved
     */
    public function getSavedJobs() {
        if ($this->method !== 'GET') {
            Response::error('Method not allowed', 405);
        }

        AuthMiddleware::verify();

        $conn = $this->getConnection();
        $stmt = $conn->prepare(
            'SELECT j.id, j.title, j.company, j.location, j.job_type, j.salary_min, j.salary_max FROM jobs j 
             JOIN saved_jobs sj ON j.id = sj.job_id WHERE sj.user_id = ? ORDER BY sj.created_at DESC'
        );
        $stmt->bind_param('i', $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $jobs = [];
        while ($job = $result->fetch_assoc()) {
            $jobs[] = $job;
        }

        Response::success($jobs, 'Saved jobs retrieved successfully');
    }
}

// Route the request
$api = new JobsAPI();
$api->route();
?>
