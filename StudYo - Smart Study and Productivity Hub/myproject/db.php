<?php
// db.php

// --- Database Configuration ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'studyo_db'); // <-- Your database name
define('DB_USER', 'root');      // <-- Your database username
define('DB_PASS', '');          // <-- Your database password
define('DB_CHARSET', 'utf8mb4');

// --- PDO Connection ---
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (\PDOException $e) {
    // In a real application, you would log this error and show a generic message
    // For now, we'll just kill the script for debugging purposes.
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
