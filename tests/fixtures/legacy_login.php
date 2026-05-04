<?php
/**
 * Legacy PHP code with mysql_* functions (test fixture).
 * This file simulates a typical legacy login page.
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'password');
define('DB_NAME', 'app_db');

/**
 * User login using legacy MySQL functions.
 */
function legacy_login(string $username, string $password): ?array
{
    // Connect to database
    $conn = mysql_connect(DB_HOST, DB_USER, DB_PASS);

    if (!$conn) {
        error_log('Database connection failed: ' . mysql_error());
        return null;
    }

    // Select database
    mysql_select_db(DB_NAME, $conn);

    // Escape user input (legacy method)
    $username = mysql_real_escape_string($username);
    $password = mysql_real_escape_string($password);

    // Execute query
    $sql = "SELECT * FROM users WHERE username = '{$username}' AND password = '{$password}'";
    $result = mysql_query($sql, $conn);

    if (!$result) {
        error_log('Query failed: ' . mysql_error($conn));
        mysql_close($conn);
        return null;
    }

    // Fetch result
    if (mysql_num_rows($result) > 0) {
        $user = mysql_fetch_assoc($result);
        mysql_free_result($result);
        mysql_close($conn);
        return $user;
    }

    mysql_free_result($result);
    mysql_close($conn);
    return null;
}
