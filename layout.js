const appRoot = new URL(".", document.currentScript.src);
const appPath = function (path) {
    return new URL(path, appRoot).href;
};

document.addEventListener("DOMContentLoaded", function () {
    // 1. Header HTML using .navbar classes
    const headerHTML = `
        <header class="navbar">
            <a class="brand" href="../mainpage.html">
                <div class="brand-logo">C</div>
                <span class="brand-name">Calm Campus</span>
            </a>
            <ul class="nav-links" aria-label="Main navigation">
                <li><a href="../mainpage.html">Home</a></li>
                <li><a href="../book/book.html">Self-Care Guides</a></li>
                <li><a href="../journal/journal_list.html">Daily Journal</a></li>
                <li><a href="../goals/goal_view.html">Goal Tracker</a></li>
                <li><a href="../forum/forum.html">Forum</a></li>
            </ul>
            <div id="headerActions" style="display: flex; align-items: center; gap: 10px;">
                <a class="cc-btn light" href="../auth/login.html" style="padding: 8px 16px;">Log in</a>
                <a class="cc-btn" href="../auth/register.html" style="padding: 8px 16px;">Register</a>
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
    document.querySelectorAll(".nav-links a").forEach(function (link) {
        const linkPage = link.getAttribute("href").split("/").pop().split("?")[0].split("#")[0].toLowerCase();
        if (linkPage === currentPage || (currentPage.startsWith("forum") && linkPage === "forum.html")) {
            link.classList.add("active");
            link.setAttribute("aria-current", "page");
        }
    });

    // 4. Fetch the logged-in user's name & role, and route to the right dashboard
       // 4. Fetch the logged-in user's name & role, and route to the right dashboard
    fetch("../auth/session_user.php")
    fetch(appPath("auth/session_user.php"))
        .then(function (response) { return response.json(); })
        .then(function (user) {
            if (user.logged_in) {
                const dashboardUrl = (user.role === "admin")
                    ? "../dashboard/admin_dashboard.html"
                    : "../dashboard/user_dashboard.html";

                const fullLabel = `${user.full_name} • ${user.role} (${user.matric_no})`;

                const actionsBox = document.getElementById("headerActions");
                actionsBox.innerHTML = `
                    <a href="${dashboardUrl}" class="user-pill" title="${fullLabel}" style="text-decoration: none;">
                        ${fullLabel}
                    </a>
                    <a class="cc-btn light" href="../auth/logout.php" style="padding: 8px 16px;">Log out</a>
                `;
            }
        });

});
