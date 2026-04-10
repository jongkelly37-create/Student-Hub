<?php
/**
 * Database Configuration
 * Professional MySQL Database Connection
 */

// Database credentials - Use MySQL for production
define('USE_JSON_STORAGE', false); // Set to false to use MySQL
define('USE_SQLITE', false); // Use MySQL instead of SQLite
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'student_hub');
define('DB_PORT', 3306);
define('SQLITE_DB_PATH', __DIR__ . '/../db/student_hub.db');
define('JSON_STORAGE_PATH', __DIR__ . '/../db/storage.json');

// Environment configuration
define('ENVIRONMENT', 'development'); // development or production
define('JWT_SECRET', 'your-secret-key-change-this-in-production-min-32-chars');
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRATION', 30 * 24 * 60 * 60); // 30 days in seconds

// API Configuration
define('API_URL', 'http://localhost:8000/api');
define('FRONTEND_URL', 'http://localhost:5501');
define('API_RATE_LIMIT', 100); // requests per 15 minutes
define('API_RATE_LIMIT_WINDOW', 15 * 60); // 15 minutes in seconds

// File Upload Configuration
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_FILE_TYPES', ['pdf', 'doc', 'docx', 'xlsx', 'xls', 'ppt', 'pptx', 'txt']);
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// CORS Configuration
$ALLOWED_ORIGINS = [
    'http://localhost:3000',
    'http://127.0.0.1:3000',
    'http://localhost:5500',
    'http://127.0.0.1:5500',
    'http://localhost:5501',
    'http://127.0.0.1:5501'
];

// Security Headers
define('SECURITY_HEADERS', [
    'X-Content-Type-Options' => 'nosniff',
    'X-Frame-Options' => 'SAMEORIGIN',
    'X-XSS-Protection' => '1; mode=block',
    'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains'
]);

/**
 * Database Connection Class
 */
class Database {
    private $connection;
    private static $instance = null;

    private function __construct() {
        try {
            if (USE_JSON_STORAGE) {
                // Use JSON file storage for development
                $this->connection = new JsonStorage(JSON_STORAGE_PATH);
            } elseif (USE_SQLITE) {
                // Use SQLite for development
                $this->connection = new SQLite3(SQLITE_DB_PATH);
                
                // Enable foreign keys
                $this->connection->exec('PRAGMA foreign_keys = ON');
                
                // Create tables if they don't exist
                $this->createTablesIfNotExist();
            } else {
                // Create connection using MySQLi
                $this->connection = new mysqli(
                    DB_HOST,
                    DB_USER,
                    DB_PASS,
                    DB_NAME,
                    DB_PORT
                );

                // Check connection
                if ($this->connection->connect_error) {
                    throw new Exception('Connection failed: ' . $this->connection->connect_error);
                }

                // Set charset to utf8mb4
                if (!$this->connection->set_charset('utf8mb4')) {
                    throw new Exception('Error loading character set utf8mb4');
                }

                // Enable strict mode for better error handling
                if (ENVIRONMENT === 'development') {
                    $this->connection->query("SET sql_mode = 'STRICT_TRANS_TABLES'");
                }
            }
        } catch (Exception $e) {
            die('Database Connection Error: ' . $e->getMessage());
        }
    }

    /**
     * Get singleton instance of database connection
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Create tables if they don't exist (SQLite only)
     */
    private function createTablesIfNotExist() {
        if (!USE_SQLITE) return;
        
        $sql = file_get_contents(__DIR__ . '/../db/schema_sqlite.sql');
        if ($sql) {
            $this->connection->exec($sql);
        }
    }

    /**
     * Get database connection object
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Execute a query
     */
    public function query($sql) {
        if (USE_JSON_STORAGE) {
            return $this->connection->query($sql);
        } elseif (USE_SQLITE) {
            $result = $this->connection->query($sql);
            if (!$result) {
                throw new Exception('Query Error: ' . $this->connection->lastErrorMsg());
            }
            return $result;
        } else {
            $result = $this->connection->query($sql);
            if (!$result) {
                throw new Exception('Query Error: ' . $this->connection->error);
            }
            return $result;
        }
    }

    /**
     * Prepare a statement for secure queries
     */
    public function prepare($sql) {
        if (USE_JSON_STORAGE) {
            return $this->connection->prepare($sql);
        } elseif (USE_SQLITE) {
            $stmt = $this->connection->prepare($sql);
            if (!$stmt) {
                throw new Exception('Prepare Error: ' . $this->connection->lastErrorMsg());
            }
            return $stmt;
        } else {
            $stmt = $this->connection->prepare($sql);
            if (!$stmt) {
                throw new Exception('Prepare Error: ' . $this->connection->error);
            }
            return $stmt;
        }
    }

    /**
     * Escape string for safe use in queries
     */
    public function escape($string) {
        if (USE_JSON_STORAGE) {
            return $this->connection->escape($string);
        } elseif (USE_SQLITE) {
            return SQLite3::escapeString($string);
        } else {
            return $this->connection->real_escape_string($string);
        }
    }

    /**
     * Get last inserted ID
     */
    public function getLastInsertId() {
        if (USE_JSON_STORAGE) {
            return $this->connection->getLastInsertId();
        } elseif (USE_SQLITE) {
            return $this->connection->lastInsertRowID();
        } else {
            return $this->connection->insert_id;
        }
    }
    }

    /**
     * Get affected rows count
     */
    public function getAffectedRows() {
        return $this->connection->affected_rows;
    }

    /**
     * Begin transaction
     */
    public function beginTransaction() {
        $this->connection->begin_transaction();
    }

    /**
     * Commit transaction
     */
    public function commit() {
        $this->connection->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback() {
        $this->connection->rollback();
    }

    /**
     * Close connection
     */
    public function close() {
        if ($this->connection) {
            $this->connection->close();
        }
    }
}

/**
 * JSON File Storage Class for Development
 */
class JsonStorage {
    private $filePath;
    private $data = [];

    public function __construct($filePath) {
        $this->filePath = $filePath;
        $this->loadData();
    }

    private function loadData() {
        if (file_exists($this->filePath)) {
            $content = file_get_contents($this->filePath);
            $this->data = json_decode($content, true) ?: [];
        } else {
            $this->data = $this->getInitialData();
            $this->saveData();
        }
    }

    private function saveData() {
        file_put_contents($this->filePath, json_encode($this->data, JSON_PRETTY_PRINT));
    }

    private function getInitialData() {
        return [
            'users' => [],
            'user_skills' => [],
            'user_interests' => [],
            'user_badges' => [],
            'user_follows' => [],
            'forum_posts' => [],
            'forum_replies' => [],
            'post_likes' => [],
            'notes' => [],
            'marketplace_items' => [],
            'jobs' => [],
            'messages' => [],
            'notifications' => []
        ];
    }

    public function query($sql) {
        // Simple simulation - not a real SQL parser
        if (preg_match('/SELECT \* FROM (\w+)/', $sql, $matches)) {
            $table = $matches[1];
            return $this->data[$table] ?? [];
        }
        return [];
    }

    public function prepare($sql) {
        return new JsonStatement($this, $sql);
    }

    public function escape($string) {
        return addslashes($string);
    }

    public function getLastInsertId() {
        return rand(1000, 9999); // Simple ID generation
    }
}

/**
 * JSON Statement Class
 */
class JsonStatement {
    private $storage;
    private $sql;
    private $params = [];

    public function __construct($storage, $sql) {
        $this->storage = $storage;
        $this->sql = $sql;
    }

    public function bind_param($types, ...$params) {
        $this->params = $params;
    }

    public function execute() {
        return true;
    }

    public function get_result() {
        return new JsonResult($this->storage, $this->sql, $this->params);
    }
}

/**
 * JSON Result Class
 */
class JsonResult {
    private $data = [];

    public function __construct($storage, $sql, $params) {
        // Parse simple SELECT queries
        if (preg_match('/SELECT \* FROM (\w+) WHERE id = \?/', $sql, $matches)) {
            $table = $matches[1];
            $id = $params[0];
            $this->data = [$storage->findOne($table, ['id' => $id])];
        } elseif (preg_match('/SELECT \* FROM (\w+)/', $sql, $matches)) {
            $table = $matches[1];
            $this->data = $storage->find($table);
        }
    }

    public function fetch_assoc() {
        return array_shift($this->data);
    }

    public function num_rows() {
        return count($this->data);
    }
}

// Create global database instance
$db = Database::getInstance();
?>
