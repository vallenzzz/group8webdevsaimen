<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = strtolower(trim((string) ($_SESSION['role'] ?? '')));

if (empty($_SESSION['user_id']) || $role === '') {
    header("Location: ../login.html?error=auth");
    exit;
}

if ($role !== 'admin') {
    http_response_code(403);
    header("Location: user_dashboard.php?error=forbidden");
    exit;
}

require_once __DIR__ . '/../database.php';

function fetchCount(mysqli $conn, string $sql): int {
    $result = $conn->query($sql);
    if (!$result) {
        throw new RuntimeException('Unable to load dashboard statistics: ' . $conn->error);
    }
    $row = $result->fetch_assoc();
    $result->free();
    return (int) ($row['total'] ?? 0);
}

$totalUsers      = fetchCount($conn, "SELECT COUNT(*) AS total FROM users");
$newThisWeek     = fetchCount($conn, "SELECT COUNT(*) AS total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$forumPosts      = fetchCount($conn, "SELECT COUNT(*) AS total FROM forum_posts");
$goalsCreated    = fetchCount($conn, "SELECT COUNT(*) AS total FROM goals");
$publishedGuides = 6; // Static count from self-care-guides.html until a guides table is added

// Latest registration & latest forum post for "Recent activity"
$latestUser = null;
$userRes = $conn->query("SELECT full_name, created_at FROM users ORDER BY created_at DESC LIMIT 1");
$latestUser = $userRes->fetch_assoc();
$userRes->free();

$latestPost = null;
$postRes = $conn->query("SELECT title, created_at FROM forum_posts ORDER BY created_at DESC LIMIT 1");
$latestPost = $postRes->fetch_assoc();
$postRes->free();
$latestGuide = null;

mysqli_close($conn);

require __DIR__ . '/admin_dashboard.html';
?>
