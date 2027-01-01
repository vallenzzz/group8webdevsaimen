
<?php
require_once __DIR__ . '/book_api.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>My Bookings | Calm Campus</title>

    <link rel="stylesheet" href="../css/calm-campus-extra.css">
</head>

<body>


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

                <a class="cc-btn" href="book.html#find-support">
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
    <script src="../layout.js"></script>

</body>
</html>
