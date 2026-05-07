<?php
/**
 * Secure database connection using PDO
 * Supports prepared statements and proper error handling
 */

// Database configuration (XAMPP default MySQL settings)
define('DB_HOST', 'localhost');
define('DB_NAME', 'cfrs_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP MySQL default has no password

/**
 * Returns a singleton PDO database connection
 * @return PDO
 */
function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false, // Use real prepared statements
                PDO::ATTR_PERSISTENT => false
            );
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log error in production, show generic message
            die("Database connection failed. Please contact administrator.");
        }
    }
    return $pdo;
}
?>