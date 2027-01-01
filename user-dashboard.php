<?php
session_start();
require_once __DIR__ . '/database.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$name = $_SESSION['full_name'] ?? 'Student';
$journalCount = 0;
$bookingCount = 0;
$nextBooking = null;

if ($stmt = $conn->prepare('SELECT COUNT(*) AS total FROM daily_journals WHERE user_id=?')) {
    $stmt->bind_param('i', $userId);
    if ($stmt->execute()) {
        $journalCount = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    }
    $stmt->close();
}

if ($stmt = $conn->prepare('SELECT COUNT(*) AS total FROM counselling_bookings WHERE user_id=?')) {
    $stmt->bind_param('i', $userId);
    if ($stmt->execute()) {
        $bookingCount = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    }
    $stmt->close();
}

if ($stmt = $conn->prepare("SELECT counsellor_name, session_date, session_time, status FROM counselling_bookings WHERE user_id=? AND session_date >= CURDATE() ORDER BY session_date, session_time LIMIT 1")) {
    $stmt->bind_param('i', $userId);
    if ($stmt->execute()) {
        $nextBooking = $stmt->get_result()->fetch_assoc();
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Dashboard | Calm Campus</title>
    <link rel="stylesheet" href="extra.css">
</head>
<body>
    <header class="cc-header">
        <a class="cc-brand" href="mainpage.html"><span class="cc-mark">✦</span>Calm Campus</a>
        <nav class="cc-nav" aria-label="Main navigation">
            <a href="mainpage.html">Home</a>
            <a href="self-care-guides.html">Self-Care Guides</a>
            <a href="journal_list.html">Daily Journal</a>
            <a href="GoalTracker(azad).html">Goal Tracker</a>
            <a href="forum.html">Forum</a>
        </nav>
        <div class="cc-header-actions">
            <a class="cc-profile-link" href="user-dashboard.php" aria-label="Open student dashboard" title="Student dashboard">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <circle cx="12" cy="9" r="3"></circle>
                    <path d="M6.5 19c.8-3 2.8-4.5 5.5-4.5s4.7 1.5 5.5 4.5"></path>
                </svg>
            </a>
            <a class="cc-btn light" href="login.html">Log in</a>
            <a class="cc-btn" href="register.html">Register</a>
        </div>
    </header>

    <main class="cc-wrap cc-page">
        <section class="cc-dashboard-top">
            <span class="cc-eyebrow">Your personal space</span>
            <h1 class="cc-page-title">Welcome back, <?= htmlspecialchars($name) ?>.</h1>
            <p class="cc-muted">Take a moment for yourself. Small steps count, even on busy campus days.</p>
            <a class="cc-btn" href="self-care-guides.html">Explore self-care guides →</a>
        </section>

        <div class="cc-stats">
            <div class="cc-stat">
                <span class="cc-muted">Journal entries</span>
                <strong><?= $journalCount ?></strong>
                <a class="cc-link" href="journal_list.html">View journal →</a>
            </div>
            <div class="cc-stat">
                <span class="cc-muted">Counselling requests</span>
                <strong><?= $bookingCount ?></strong>
                <a class="cc-link" href="my-bookings.php">View bookings →</a>
            </div>
            <div class="cc-stat">
                <span class="cc-muted">Your next step</span>
                <strong style="font-size:21px">Take a pause</strong>
                <a class="cc-link" href="breathing.html">Start breathing exercise →</a>
            </div>
        </div>

        <h2 class="cc-heading" style="font-size:32px">Your wellbeing space</h2>
        <div class="cc-grid">
            <article class="cc-card">
                <div class="cc-icon">✿</div>
                <h3>Self-Care Guides</h3>
                <p>Explore practical guides for anxiety, stress, sleep and connection.</p>
                <a class="cc-link" href="self-care-guides.html">Explore guides →</a>
            </article>
            <article class="cc-card">
                <div class="cc-icon">📖</div>
                <h3>Daily Journal</h3>
                <p>Reflect on your mood, energy and daily experiences.</p>
                <a class="cc-link" href="journal_list.html">Open journal →</a>
            </article>
            <article class="cc-card">
                <div class="cc-icon">♡</div>
                <h3>Find Support</h3>
                <p>Request a private session with a campus counsellor.</p>
                <a class="cc-link" href="support.html">Find a counsellor →</a>
            </article>
        </div>

        <section class="cc-card" style="margin-top:20px">
            <span class="cc-eyebrow">Counselling appointment</span>
            <h3>Upcoming session</h3>
            <?php if ($nextBooking): ?>
                <p><?= htmlspecialchars($nextBooking['counsellor_name']) ?> · <?= htmlspecialchars($nextBooking['session_date']) ?> at <?= htmlspecialchars(substr($nextBooking['session_time'], 0, 5)) ?></p>
                <p class="cc-muted">Status: <?= htmlspecialchars($nextBooking['status']) ?></p>
            <?php else: ?>
                <p class="cc-muted">You do not have an upcoming session yet. It is okay to ask for support when you need it.</p>
            <?php endif; ?>
            <a class="cc-btn" href="support.html">Request a session</a>
        </section>
    </main>

   
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const currentPage = (window.location.pathname.split("/").pop() || "mainpage.html").toLowerCase();
            document.querySelectorAll(".cc-nav a").forEach(function (link) {
                const linkPage = link.getAttribute("href").split("?")[0].split("#")[0].toLowerCase();
                if (linkPage === currentPage) {
                    link.classList.add("active");
                    link.setAttribute("aria-current", "page");
                }
            });
        });
    </script>
    <script src="layout.js"></script>
</body>
</html>
if (empty($_SESSION['user_id'])) { header('Location: login.html'); exit; }
$userId=(int)$_SESSION['user_id'];
$name=$_SESSION['full_name'] ?? 'Student';
$journalCount=0; $bookingCount=0; $nextBooking=null;
if ($stmt=$conn->prepare('SELECT COUNT(*) AS total FROM daily_journals WHERE user_id=?')) { $stmt->bind_param('i',$userId); if($stmt->execute()) $journalCount=(int)($stmt->get_result()->fetch_assoc()['total']??0); $stmt->close(); }
if ($stmt=$conn->prepare('SELECT COUNT(*) AS total FROM counselling_bookings WHERE user_id=?')) { $stmt->bind_param('i',$userId); if($stmt->execute()) $bookingCount=(int)($stmt->get_result()->fetch_assoc()['total']??0); $stmt->close(); }
if ($stmt=$conn->prepare("SELECT counsellor_name, session_date, session_time, status FROM counselling_bookings WHERE user_id=? AND session_date >= CURDATE() ORDER BY session_date,session_time LIMIT 1")) { $stmt->bind_param('i',$userId); if($stmt->execute()) $nextBooking=$stmt->get_result()->fetch_assoc(); $stmt->close(); }
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Student Dashboard | Calm Campus</title><link rel="stylesheet" href="style.css"></head><body><header class="cc-header">
    <a class="cc-brand" href="mainpage.html"><span class="cc-mark">✦</span>Calm Campus</a>
    <nav class="cc-nav" aria-label="Main navigation">
        <a href="mainpage.html">Home</a>
        <a href="self-care-guides.html">Self-Care Guides</a>
        <a href="journal_list.html">Daily Journal</a>
        <a href="mygoals.php">Goal Tracker</a>
    </nav>
    <div class="cc-header-actions">
        <a class="cc-profile-link" href="user-dashboard.php" aria-label="Open student dashboard" title="Student dashboard">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="9" r="3"></circle><path d="M6.5 19c.8-3 2.8-4.5 5.5-4.5s4.7 1.5 5.5 4.5"></path></svg>
        </a>
        <a class="cc-btn light" href="login.html">Log in</a>
        <a class="cc-btn" href="register.html">Register</a>
    </div>
</header><main class="cc-wrap cc-page"><section class="cc-dashboard-top"><span class="cc-eyebrow">Your personal space</span><h1 class="cc-page-title">Welcome back, <?=htmlspecialchars($name)?>.</h1><p class="cc-muted">Take a moment for yourself. Small steps count, even on busy campus days.</p><a class="cc-btn" href="self-care-guides.html">Explore self-care guides →</a></section><div class="cc-stats"><div class="cc-stat"><span class="cc-muted">Journal entries</span><strong><?=$journalCount?></strong><a class="cc-link" href="journal_list.html">View journal →</a></div><div class="cc-stat"><span class="cc-muted">Counselling requests</span><strong><?=$bookingCount?></strong><a class="cc-link" href="my-bookings.php">View bookings →</a></div><div class="cc-stat"><span class="cc-muted">Your next step</span><strong style="font-size:21px">Take a pause</strong><a class="cc-link" href="breathing.html">Start breathing exercise →</a></div></div><h2 class="cc-heading" style="font-size:32px">Your wellbeing space</h2><div class="cc-grid"><article class="cc-card"><div class="cc-icon">✿</div><h3>Self-Care Guides</h3><p>Explore practical guides for anxiety, stress, sleep and connection.</p><a class="cc-link" href="self-care-guides.html">Explore guides →</a></article><article class="cc-card"><div class="cc-icon">📖</div><h3>Daily Journal</h3><p>Reflect on your mood, energy and daily experiences.</p><a class="cc-link" href="journal_list.html">Open journal →</a></article><article class="cc-card"><div class="cc-icon">♡</div><h3>Find Support</h3><p>Request a private session with a campus counsellor.</p><a class="cc-link" href="support.html">Find a counsellor →</a></article></div><section class="cc-card" style="margin-top:20px"><span class="cc-eyebrow">Counselling appointment</span><h3>Upcoming session</h3><?php if($nextBooking): ?><p><?=htmlspecialchars($nextBooking['counsellor_name'])?> · <?=htmlspecialchars($nextBooking['session_date'])?> at <?=htmlspecialchars(substr($nextBooking['session_time'],0,5))?></p><p class="cc-muted">Status: <?=htmlspecialchars($nextBooking['status'])?></p><?php else: ?><p class="cc-muted">You do not have an upcoming session yet. It is okay to ask for support when you need it.</p><?php endif; ?><a class="cc-btn" href="support.html">Request a session</a></section></main><footer class="cc-footer">Calm Campus · Your wellbeing matters.</footer>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const currentPage = (window.location.pathname.split("/").pop() || "mainpage.html").toLowerCase();
    document.querySelectorAll(".cc-nav a").forEach(function (link) {
        const linkPage = link.getAttribute("href").split("?")[0].split("#")[0].toLowerCase();
        if (linkPage === currentPage) {
            link.classList.add("active");
            link.setAttribute("aria-current", "page");
        }
    });
});
</script>

</body></html>
