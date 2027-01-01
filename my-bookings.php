//Adriana
<?php

require_once __DIR__ . '/database.php';

// Check whether the user is logged in
if (empty($_SESSION['user_id'])) {
    header('Location: login.html');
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

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>My Bookings | Calm Campus</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- Shared Header -->
    <header class="cc-header">

        <a class="cc-brand" href="mainpage.html">
            <span class="cc-mark">✦</span>
            Calm Campus
        </a>

        <nav class="cc-nav" aria-label="Main navigation">
            <a href="mainpage.html">Home</a>
            <a href="self-care-guides.html">Self-Care Guides</a>
            <a href="journal_list.html">Daily Journal</a>
            <a href="GoalTracker(azad).html">Goal Tracker</a>
        </nav>

        <div class="cc-header-actions">

            <a class="cc-profile-link"
               href="user-dashboard.php"
               aria-label="Open student dashboard"
               title="Student dashboard">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <circle cx="12" cy="9" r="3"></circle>
                    <path d="M6.5 19c.8-3 2.8-4.5 5.5-4.5s4.7 1.5 5.5 4.5"></path>
                </svg>

            </a>

            <a class="cc-btn light" href="login.html">
                Log in
            </a>

            <a class="cc-btn" href="register.html">
                Register
            </a>

        </div>

    </header>

    <!-- Main Content -->
    <main class="cc-wrap cc-page">

        <span class="cc-eyebrow">
            Your requests
        </span>

        <h1 class="cc-page-title">
            My counselling bookings
        </h1>

        <!-- Booking Success Message -->
        <?php if (isset($_GET['success'])): ?>

            <p class="cc-alert">
                Your session request has been saved.
                Its status is Pending until confirmed by the counselling team.
            </p>

        <?php endif; ?>

        <!-- Display Booking Records -->
        <?php if (!$rows): ?>

            <article class="cc-card">

                <p class="cc-muted">
                    You have not submitted any counselling requests yet.
                </p>

                <a class="cc-btn" href="self-care-guides.html">
                    Find a counsellor
                </a>

            </article>

        <?php else: ?>

            <?php foreach ($rows as $r): ?>

                <article class="cc-card" style="margin: 14px 0">

                    <span class="cc-eyebrow">
                        <?= htmlspecialchars($r['status']) ?>
                    </span>

                    <h3>
                        <?= htmlspecialchars($r['counsellor_name']) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($r['session_date']) ?>
                        ·
                        <?= htmlspecialchars(substr($r['session_time'], 0, 5)) ?>
                        ·
                        <?= htmlspecialchars($r['session_mode']) ?>
                    </p>

                    <?php if ($r['reason'] !== ''): ?>

                        <p class="cc-muted">
                            <?= nl2br(htmlspecialchars($r['reason'])) ?>
                        </p>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </main>

    <!-- Footer -->
    <footer class="cc-footer">
        Calm Campus
    </footer>

    <!-- Active Navigation Script -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {

            const currentPage = (
                window.location.pathname.split("/").pop() || "mainpage.html"
            ).toLowerCase();

            document.querySelectorAll(".cc-nav a").forEach(function (link) {

                const linkPage = link.getAttribute("href")
                    .split("?")[0]
                    .split("#")[0]
                    .toLowerCase();

                if (linkPage === currentPage) {
                    link.classList.add("active");
                    link.setAttribute("aria-current", "page");
                }

            });

        });
    </script>

</body>
</html>
