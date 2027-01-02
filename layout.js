const appRoot = new URL(".", document.currentScript.src);
const appPath = function (path) {
    return new URL(path, appRoot).href;
};

document.addEventListener("DOMContentLoaded", function () {
    // Shared header HTML used by every page.
    const headerHTML = `
        <header class="navbar">
            <a class="brand" href="${appPath("mainpage.html")}">
                <div class="brand-logo">C</div>
                <span class="brand-name">Calm Campus</span>
            </a>
            <ul class="nav-links" aria-label="Main navigation">
                <li><a href="${appPath("mainpage.html")}">Home</a></li>
                <li><a href="${appPath("book/book.html")}">Self-Care Guides</a></li>
                <li><a href="${appPath("journal/journal_list.html")}">Daily Journal</a></li>
                <li><a href="${appPath("goals/goal_view.html")}">Goal Tracker</a></li>
                <li><a href="${appPath("forum/forum.html")}">Forum</a></li>
            </ul>
            <div id="headerActions" style="display: flex; align-items: center; gap: 10px;">
                <a class="cc-btn light" href="${appPath("auth/login.html")}" style="padding: 8px 16px;">Log in</a>
                <a class="cc-btn" href="${appPath("auth/register.html")}" style="padding: 8px 16px;">Register</a>
            </div>
        </header>
    `;

    // Shared footer HTML.
    const footerHTML = `
        <footer class="cc-footer">
            Calm Campus · Your wellbeing matters.
        </footer>
    `;

    document.body.insertAdjacentHTML("afterbegin", headerHTML);
    document.body.insertAdjacentHTML("beforeend", footerHTML);

    // Highlight the active page in the navigation bar.
    const currentPage = (window.location.pathname.split("/").pop() || "mainpage.html").toLowerCase();
    document.querySelectorAll(".nav-links a").forEach(function (link) {
        const linkPage = link.getAttribute("href").split("/").pop().split("?")[0].split("#")[0].toLowerCase();
        const isForumPage = currentPage.startsWith("forum") && linkPage === "forum.html";
        const isGoalPage = currentPage.startsWith("goal_") && linkPage === "goal_view.html";
        const isJournalPage = currentPage.startsWith("journal_") && linkPage === "journal_list.html";
        if (linkPage === currentPage || isForumPage || isGoalPage || isJournalPage) {
            link.classList.add("active");
            link.setAttribute("aria-current", "page");
        }
    });

    // Fetch the logged-in user's name and role, then update the header actions.
    fetch(appPath("auth/session_user.php"), { credentials: "same-origin" })
        .then(function (response) { return response.json(); })
        .then(function (user) {
            if (user.logged_in) {
                const dashboardUrl = (user.role === "admin")
                    ? appPath("dashboard/admin_dashboard.html")
                    : appPath("dashboard/user_dashboard.html");

                const fullLabel = `${user.full_name} • ${user.role} (${user.matric_no})`;

                const actionsBox = document.getElementById("headerActions");
                actionsBox.innerHTML = `
                    <a href="${dashboardUrl}" class="user-pill" title="${fullLabel}" style="text-decoration: none;">
                        ${fullLabel}
                    </a>
                    <a class="cc-btn light" href="${appPath("auth/logout.php")}" style="padding: 8px 16px;">Log out</a>
                `;
            }
        })
        .catch(function () {
            // Keep the default login and register links if session lookup fails.
        });

});
