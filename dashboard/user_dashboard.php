<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = strtolower(trim((string) ($_SESSION['role'] ?? '')));

if (empty($_SESSION['user_id']) || $role === '') {
    header("Location: login.html?error=auth");
    exit;
}

if ($role !== 'student') {
    http_response_code(403);
    header("Location: admin_dashboard.php?error=forbidden");
    exit;
}

require_once __DIR__ . '/db.php';

$userId = (int) $_SESSION['user_id'];
$name = $_SESSION['full_name'] ?? 'Student';
$journalCount = 0;
$bookingCount = 0;
$nextBooking = null;

if ($stmt = $conn->prepare('SELECT COUNT(*) AS total FROM daily_journals WHERE user_id = ?')) {
    $stmt->bind_param('i', $userId);
    if ($stmt->execute()) {
        $journalCount = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    }
    $stmt->close();
}

if ($stmt = $conn->prepare('SELECT COUNT(*) AS total FROM counselling_bookings WHERE user_id = ?')) {
    $stmt->bind_param('i', $userId);
    if ($stmt->execute()) {
        $bookingCount = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    }
    $stmt->close();
}

if ($stmt = $conn->prepare("SELECT counsellor_name, session_date, session_time, status FROM counselling_bookings WHERE user_id = ? AND session_date >= CURDATE() ORDER BY session_date, session_time LIMIT 1")) {
    $stmt->bind_param('i', $userId);
    if ($stmt->execute()) {
        $nextBooking = $stmt->get_result()->fetch_assoc();
    }
    $stmt->close();
}
?>
