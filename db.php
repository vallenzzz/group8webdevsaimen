<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "calmcampus";

$conn = new mysqli($host,$user, $pass,$dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode([
        "ok" => false,
        "error" => "Database connection failed: " . $conn->connect_error
    ]));
}
$conn->set_charset("utf8mb4");

// Demo session fallback until connected to team login.php
if (!isset($_SESSION['user_id'])) {$_SESSION['user_id'] = 1;
    $_SESSION['full_name'] = "Aishah Nabilah";
    $_SESSION['matric_no'] = "CA24039";
    $_SESSION['role'] = "student";
}



