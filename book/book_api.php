<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../database.php';

// Check whether the user is logged in
if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.html');
    exit;
}

// Get the logged-in user's ID
$userId = (int) $_SESSION['user_id'];

// Retrieve the user's counselling bookings
$stmt = $conn->prepare(
    'SELECT counsellor_name, session_date, session_time,
            session_mode, reason, status, created_at
     FROM counselling_bookings
     WHERE user_id = ?
     ORDER BY created_at DESC'
);

$stmt->bind_param('i', $userId);
$stmt->execute();

$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();

?>
