<?php
// includes/db.php – Database connection
// Edit these credentials to match your XAMPP MySQL setup

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // default XAMPP has no password
define('DB_NAME', 'swap_lab');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die(json_encode(['error' => 'DB connection failed: ' . $conn->connect_error]));
}

$conn->set_charset('utf8mb4');
