<?php
// ============================================================
// Love Sunday Registration System
// File: config/db.php
// Description: Database connection configuration
//              This file is included by all PHP files that
//              need to interact with the MySQL database.
//              Uses PDO for secure, consistent DB access.
// ============================================================

// -- Database credentials --
// These match the default XAMPP MySQL setup.
// If you change your MySQL password in phpMyAdmin,
// update DB_PASS below accordingly.

define('DB_HOST', 'localhost');       // XAMPP runs MySQL on localhost
define('DB_NAME', 'love_sunday');     // The database we created in database.sql
define('DB_USER', 'root');            // Default XAMPP MySQL username
define('DB_PASS', '');                // Default XAMPP MySQL password is empty

// ============================================================
// PDO Connection
// PDO (PHP Data Objects) is used instead of mysqli because:
//   - It supports prepared statements (prevents SQL injection)
//   - It works with multiple database types if needed later
//   - Cleaner, more modern PHP approach
// ============================================================
try {
    // Create a new PDO connection
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            // Throw exceptions on errors instead of silent failures
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            // Return rows as associative arrays by default
            // e.g. $row['full_name'] instead of $row[0]
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            // Disable emulated prepares for true prepared statements
            // This improves security against SQL injection
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // If the connection fails, stop everything and show an error
    // In production, you would log this instead of displaying it
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed. Please try again later.'
    ]));
}
// ============================================================
// NOTE: Do NOT close the connection manually.
// PHP automatically closes it when the script finishes.
// The $pdo variable is available to any file that includes
// this config file using: require_once 'config/db.php';
// ============================================================
?>
