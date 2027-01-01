<?php
$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "calmcampus";

$conn = mysqli_connect(
    $db_server,
    $db_user,
    $db_pass,
    $db_name
);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

// Demo session fallback until connected to team login.php
if (!isset($_SESSION['user_id'])) {$_SESSION['user_id'] = 1;
    $_SESSION['full_name'] = "Aishah Nabilah";
    $_SESSION['matric_no'] = "CA24039";
    $_SESSION['role'] = "student";

}

