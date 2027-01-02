<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Bookings | Calm Campus</title>
    <link rel="stylesheet" href="../css/extra.css">
</head>

<body>

    <!-- Main Content -->
    <main class="cc-wrap cc-page">

        <span class="cc-eyebrow">Your requests</span>
        <h1 class="cc-page-title">My counselling bookings</h1>

        <!-- Booking Success Message (Shown via JavaScript if ?success=1 is in URL) -->
        <p class="cc-alert" id="successAlert" style="display: none;">
            Your session request has been saved. Its status is Pending until confirmed by the counselling team.
        </p>

        <!-- Display Booking Records (Populated from book_api.php) -->
        <div id="bookingsContainer">
            <p class="cc-muted">Loading your bookings...</p>
        </div>

    </main>

   
    <script>
        // 1. Show success alert if ?success=1 is in the URL
        const params = new URLSearchParams(window.location.search);
        if (params.get("success") === "1") {
            document.getElementById("successAlert").style.display = "block";
        }

        // 2. Fetch saved bookings from book_api.php
        fetch("book_api.php?action=list")
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (data.error === "not_logged_in") {
                    window.location.href = "../login.html";
                    return;
                }

                const container = document.getElementById("bookingsContainer");

                if (!data.bookings || data.bookings.length === 0) {
                    container.innerHTML = `
                        <article class="cc-card">
                            <p class="cc-muted">You have not submitted any counselling requests yet.</p>
                            <a class="cc-btn" href="book.html">Find a counsellor</a>
                        </article>
                    `;
                    return;
                }

                container.innerHTML = "";
                data.bookings.forEach(function (r) {
                    const reasonHtml = r.reason ? `<p class="cc-muted">${r.reason}</p>` : "";
                    container.innerHTML += `
                        <article class="cc-card" style="margin: 14px 0">
                            <span class="cc-eyebrow">${r.status}</span>
                            <h3>${r.counsellor_name}</h3>
                            <p>${r.session_date} · ${r.session_time.slice(0, 5)} · ${r.session_mode}</p>
                            ${reasonHtml}
                        </article>
                    `;
                });
            });
    </script>

    <script src="../layout.js"></script>

</body>
</html>
