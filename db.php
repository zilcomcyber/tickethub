<?php
require_once 'config.php';

// MySQL connection for XAMPP
$host = 'localhost';
$username = 'lakeside_lakeside_intel';
$password = '*CUYJ?QU-T3!';
$database = 'lakeside_tickethub';

try {
    $conn = new mysqli($host, $username, $password, $database);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $conn->set_charset("utf8");
} catch (Exception $e) {
    die("Connection failed: " . $e->getMessage());
}
?>