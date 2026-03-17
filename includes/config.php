<?php
// Database Configuration — edit these to match your environment
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'campuseat');

// App root URL (no trailing slash)
define('BASE_URL', 'http://localhost/CampusEat-PHP');

// Uploads directory
define('UPLOAD_DIR', __DIR__ . '/../uploads/items/');
define('UPLOAD_URL', BASE_URL . '/uploads/items/');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create PDO connection
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:2rem;background:#1a1815;color:#ff5c5c;min-height:100vh;">
                <h2>Database Connection Error</h2>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p style="color:#8a847a;margin-top:1rem;">Please check your <code>includes/config.php</code> settings.</p>
            </div>');
        }
    }
    return $pdo;
}
