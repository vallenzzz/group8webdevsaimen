<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    echo json_encode([
        'logged_in' => true,
        'full_name' => $_SESSION['full_name'],
        'matric_no' => $_SESSION['matric_no'],
        'role'      => $_SESSION['role'] ?? 'student'
    ]);
} else {
    echo json_encode(['logged_in' => false]);
}
?>
