document.addEventListener("DOMContentLoaded", function () {
    // 1. Header HTML (includes Support Forum link & id="headerActions")
    const headerHTML = `
        <header class="cc-header">
            <a class="cc-brand" href="mainpage.html"><span class="cc-mark">✦</span>Calm Campus</a>
            <nav class="cc-nav" aria-label="Main navigation">
                <a href="mainpage.html">Home</a>
                <a href="self-care-guides.html">Self-Care Guides</a>
                <a href="journal_list.html">Daily Journal</a>
                <a href="mygoals.php">Goal Tracker</a>
                <a href="forum.html">Forum</a>
            </nav>
            <div class="cc-header-actions" id="headerActions">
                <a class="cc-profile-link" href="user-dashboard.php" aria-label="Open student dashboard" title="Student dashboard">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="9" r="3"></circle><path d="M6.5 19c.8-3 2.8-4.5 5.5-4.5s4.7 1.5 5.5 4.5"></path></svg>
                </a>
                <a class="cc-btn light" href="login.html">Log in</a>
                <a class="cc-btn" href="register.html">Register</a>
            </div>
        </header>
    `;

    // 2. Footer HTML
    const footerHTML = `
        <footer class="cc-footer">
            Calm Campus · Your wellbeing matters.
        </footer>
    `;

    document.body.insertAdjacentHTML("afterbegin", headerHTML);
    document.body.insertAdjacentHTML("beforeend", footerHTML);

    // 3. Highlight the active page in the navigation bar
    const currentPage = (window.location.pathname.split("/").pop() || "mainpage.html").toLowerCase();
    document.querySelectorAll(".cc-nav a").forEach(function (link) {
        const linkPage = link.getAttribute("href").split("?")[0].split("#")[0].toLowerCase();
        if (linkPage === currentPage || (currentPage.startsWith("forum") && linkPage === "forum.html")) {
            link.classList.add("active");
            link.setAttribute("aria-current", "page");
        }
    });

    // 4. Fetch the logged-in user's name and role for the header
    fetch("session_user.php")
        .then(function (response) { return response.json(); })
        .then(function (user) {
            if (user.logged_in) {
                const actionsBox = document.getElementById("headerActions");
                actionsBox.innerHTML = `
                    <a href="user-dashboard.php" class="user-pill" style="text-decoration: none;">
                        ${user.full_name} &bull; ${user.role} (${user.matric_no})
                    </a>
                    <a class="cc-btn light" href="logout.php">Log out</a>
                `;
            }
        });
});
