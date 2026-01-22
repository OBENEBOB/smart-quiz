<?php
/**
 * Database Connection File
 * Connects to the smart_quiz_db database
 */

// Check if installed - resolve path relative to project root
$root_dir = dirname(__DIR__);
$flag_file = $root_dir . DIRECTORY_SEPARATOR . 'installed.flag';
if (!file_exists($flag_file)) {
    // Determine redirect path
    $current_dir = dirname($_SERVER['PHP_SELF']);
    if (strpos($current_dir, '/admin') !== false || strpos($current_dir, '/student') !== false) {
        header('Location: ../../setup.php');
    } else {
        header('Location: ../setup.php');
    }
    exit;
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'smart_quiz_db';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
