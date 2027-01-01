<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.html");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../journal/journal_list.html");
    exit;
}

require_once __DIR__ . '/../database.php';

function fetchCount(mysqli $conn, string $sql): int {
    try {
        $result = $conn->query($sql);
        if (!$result) {
            return 0;
        }
        $row = $result->fetch_assoc();
        return (int) ($row['total'] ?? 0);
    } catch (mysqli_sql_exception $e) {
        return 0;
    }
}

$totalUsers      = fetchCount($conn, "SELECT COUNT(*) AS total FROM users");
$newThisWeek     = fetchCount($conn, "SELECT COUNT(*) AS total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$forumPosts      = fetchCount($conn, "SELECT COUNT(*) AS total FROM forum_posts");
$goalsCreated    = fetchCount($conn, "SELECT COUNT(*) AS total FROM goals");
$publishedGuides = 6; // Static count from self-care-guides.html until a guides table is added

// Latest registration & latest forum post for "Recent activity"
$latestUser = null;
$userRes = $conn->query("SELECT full_name, created_at FROM users ORDER BY created_at DESC LIMIT 1");
if ($userRes) {
    $latestUser = $userRes->fetch_assoc();
}

$latestPost = null;
$postRes = $conn->query("SELECT title, created_at FROM forum_posts ORDER BY created_at DESC LIMIT 1");
if ($postRes) {
    $latestPost = $postRes->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="adminhomepage.php" class="brand">
            <span class="brand-logo">C</span>
            <span class="brand-name">CalmCampus Admin</span>
        </a>
        <ul class="nav-links" aria-label="Admin navigation">
            <li><a class="active" href="adminhomepage.php">Dashboard</a></li>
            <li><a href="../forum/forum.html">Support forum</a></li>
            <li><a href="../book/book.html">Self-care guides</a></li>
            <li><a href="../auth/logout.php">Log out</a></li>
        </ul>
    </nav>

    <main class="container">
        <h1 class="hero-heading">Dashboard</h1>

        <section class="kpi-grid" aria-label="Dashboard totals">
    <article class="kpi-card">
        <span>Total users</span>
        <p class="kpi-value"><?= $totalUsers ?></p>
    </article>
    <article class="kpi-card">
        <span>New this week</span>
        <p class="kpi-value"><?= $newThisWeek ?></p>
    </article>
    <article class="kpi-card">
        <span>Forum posts</span>
        <p class="kpi-value"><?= $forumPosts ?></p>
    </article>
    <article class="kpi-card">
        <span>Published guides</span>
        <p class="kpi-value"><?= $publishedGuides ?></p>
    </article>
    <article class="kpi-card">
        <span>Goals created</span>
        <p class="kpi-value"><?= $goalsCreated ?></p>
    </article>
</section>

        <section class="api-grid">
            <article class="section-box">
                <h2 class="section-heading">Needs attention</h2>
                <div class="journal-list">
                    <div class="journal-card">
                        <p class="card-title">Urgent: possible risk of harm</p>
                        <p class="subtext">Forum post reported: [time]</p>
                        <a class="btn btn-secondary btn-sm" href="#">Review</a>
                    </div>
                    <div class="journal-card">
                        <p class="card-title">Reported comment: unkind language</p>
                        <p class="subtext">Forum comment reported: [time]</p>
                        <a class="btn btn-secondary btn-sm" href="#">Review</a>
                    </div>
                    <div class="journal-card">
                        <p class="card-title">Reported post: spam</p>
                        <p class="subtext">Forum post reported: [time]</p>
                        <a class="btn btn-secondary btn-sm" href="#">Review</a>
                    </div>
                </div>
            </article>

            <article class="section-box">
                <h2 class="section-heading">Recent activity</h2>
                <div class="journal-list">
                    <div class="journal-card">
                    <p class="card-title">New registration</p>
                    <p class="subtext">
                    <?php if ($latestUser): ?>
                    <?= htmlspecialchars($latestUser['full_name']) ?>, <?= htmlspecialchars($latestUser['created_at']) ?>
                    <?php else: ?>
                    No registrations yet
                    <?php endif; ?>
                    </p>
                </div>
                <div class="journal-card">
                    <p class="card-title">New forum post</p>
                    <p class="subtext">
                    <?php if ($latestPost): ?>
                    <?= htmlspecialchars($latestPost['title']) ?>, <?= htmlspecialchars($latestPost['created_at']) ?>
                    <?php else: ?>
                    No forum posts yet
                    <?php endif; ?>
                    </p>
                </div>
                <div class="journal-card">
                    <p class="card-title">New guide published</p>
                    <p class="subtext">
                    <?php if ($latestGuide): ?>
                    <?= htmlspecialchars($latestGuide['title']) ?>, <?= htmlspecialchars($latestGuide['created_at']) ?>
                    <?php else: ?>
                    No new guides yet
                    <?php endif; ?>
                    </p>
                </div>
            </article>
        </section>

        <p class="subtext">Journal entries, goals, moods and notes are private. Only totals appear here.</p>
    </main>
</body>
</html>