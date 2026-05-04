<?php
/**
 * Clean PHP code using PDO (test fixture).
 * This file represents the target state after migration.
 */

// Database configuration
define('DB_DSN', 'mysql:host=localhost;dbname=app_db');
define('DB_USER', 'root');
define('DB_PASS', 'password');

/**
 * User login using modern PDO with prepared statements.
 */
function pdo_login(string $username, string $password): ?array
{
    try {
        // Connect to database
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Use prepared statement (no SQL injection)
        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE username = :username AND password = :password"
        );
        $stmt->execute([
            'username' => $username,
            'password' => $password,
        ]);

        // Fetch result
        $user = $stmt->fetch();

        return $user ?: null;
    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        return null;
    }
}
