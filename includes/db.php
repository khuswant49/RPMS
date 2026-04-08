<?php
/**
 * db.php — PDO Database Connection
 * Usage: require_once __DIR__ . '/../includes/db.php';
 *        $pdo is available after include.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'rpms');
define('DB_USER', 'root');      // Change to your MySQL username
define('DB_PASS', '');           // Change to your MySQL password
define('DB_CHARSET', 'utf8mb4');

$dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // In production, log the error and show a generic message
    error_log('DB Connection Error: ' . $e->getMessage());
    die('<div style="font-family:sans-serif;padding:2rem;color:#c0392b;">
        <h2>Database Connection Failed</h2>
        <p>Could not connect to the database. Please check your configuration in <code>includes/db.php</code>.</p>
        <pre>' . htmlspecialchars($e->getMessage()) . '</pre>
    </div>');
}
