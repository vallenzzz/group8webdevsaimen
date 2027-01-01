const appRoot = new URL(".", document.currentScript.src);
const appPath = function (path) {
    return new URL(path, appRoot).href;
};

document.addEventListener("DOMContentLoaded", function () {
    // 1. Header HTML (includes Support Forum link & id="headerActions")
    const headerHTML = `
        <header class="cc-header">
            <a class="cc-brand" href="${appPath("mainpage.html")}"><span class="cc-mark">✦</span>Calm Campus</a>
            <nav class="cc-nav" aria-label="Main navigation">
                <a href="${appPath("mainpage.html")}">Home</a>
                <a href="${appPath("book/book.html")}">Self-Care Guides</a>
                <a href="${appPath("journal/journal_list.html")}">Daily Journal</a>
                <a href="${appPath("goals/goals_view.php")}">Goal Tracker</a>
                <a href="${appPath("forum/forum.html")}">Forum</a>
            </nav>
            <div class="cc-header-actions" id="headerActions">
                <a class="cc-profile-link" href="${appPath("dashboard/user_dashboard.php")}" aria-label="Open student dashboard" title="Student dashboard">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="9" r="3"></circle><path d="M6.5 19c.8-3 2.8-4.5 5.5-4.5s4.7 1.5 5.5 4.5"></path></svg>
                </a>
                <a class="cc-btn light" href="${appPath("auth/login.html")}">Log in</a>
                <a class="cc-btn" href="${appPath("auth/register.html")}">Register</a>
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
        const linkPage = new URL(link.href).pathname.split("/").pop().toLowerCase();
        if (linkPage === currentPage || (currentPage.startsWith("forum") && linkPage === "forum.html")) {
            link.classList.add("active");
            link.setAttribute("aria-current", "page");
        }
    });

    // 4. Fetch the logged-in user's name and role for the header
    fetch("../auth/session_user.php")
    fetch(appPath("auth/session_user.php"))
        .then(function (response) { return response.json(); })
        .then(function (user) {
            if (user.logged_in) {
                const actionsBox = document.getElementById("headerActions");
                actionsBox.innerHTML = `
                    <a href="${appPath("dashboard/user_dashboard.php")}" class="user-pill" style="text-decoration: none;">
                        ${user.full_name} &bull; ${user.role} (${user.matric_no})
                    </a>
                    <a class="cc-btn light" href="${appPath("auth/logout.php")}">Log out</a>
                `;
            }
        });
});
