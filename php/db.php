<?php
date_default_timezone_set('Asia/Manila');

$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal  = ($httpHost === 'localhost' || str_starts_with($httpHost, '127.0.0.1'));

if ($isLocal) {
    // Local XAMPP settings
    $host = "localhost";
    $user = "root";
    $pass = "";
    $db   = "surf_to_sawa";
} else {
    // InfinityFree hosting settings
    $host = "sql306.infinityfree.com";
    $user = "if0_43554886";
    $pass = "YOUR_VPANEL_PASSWORD"; // Replace with your actual hosting/vPanel password
    $db   = "if0_43554886_surftosawa";
}

try {
    $conn = new mysqli($host, $user, $pass, $db);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    header("Content-Type: application/json");
    die(json_encode(["success" => false, "message" => "DB connection failed: " . $e->getMessage()]));
}

if ($conn->connect_error) {
    http_response_code(500);
    header("Content-Type: application/json");
    die(json_encode(["success" => false, "message" => "DB connection failed: " . $conn->connect_error]));
}

$conn->set_charset("utf8mb4");
$conn->query("SET time_zone = '+08:00'");
?>