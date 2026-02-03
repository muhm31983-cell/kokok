<?php
/**
 * Database Configuration - SIAKAD SMKN 1 LEMAHABANG
 * PDO Connection with Prepared Statements Support
 * 
 * @version 2.0
 */

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'siakad_smkn1');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP password is empty

// PDO Options for security and performance
$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Throw exceptions on errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Return associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                    // Use real prepared statements
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"       // UTF-8 support
];

// Create PDO Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        $pdoOptions
    );
} catch (PDOException $e) {
    // Log error for debugging (in production, log to file instead)
    error_log("Database Connection Error: " . $e->getMessage());
    
    // Show user-friendly error message
    die("
        <div style='font-family: Arial, sans-serif; padding: 20px; text-align: center;'>
            <h2 style='color: #dc3545;'>⚠️ Database Connection Failed</h2>
            <p>Unable to connect to the database. Please check:</p>
            <ul style='text-align: left; display: inline-block;'>
                <li>MySQL/MariaDB service is running in XAMPP</li>
                <li>Database <strong>siakad_smkn1la</strong> exists</li>
                <li>Database credentials are correct</li>
            </ul>
            <p style='color: #666; font-size: 12px;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>
        </div>
    ");
}

/**
 * Helper function to get PDO connection
 * Use this when you need to get the connection in other files
 * 
 * @return PDO
 */
function getDB(): PDO {
    global $pdo;
    return $pdo;
}
