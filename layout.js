const appRoot = new URL(".", document.currentScript.src);
const appPath = function (path) {
    return new URL(path, appRoot).href;
};

document.addEventListener("DOMContentLoaded", function () {
    const pathname = window.location.pathname;
    const subFolderMatch = pathname.match(/\/(book|css|dashboard|forum|goals|journal|auth)\//i);
    const base = subFolderMatch
        ? pathname.slice(0, subFolderMatch.index + 1)
        : pathname.slice(0, pathname.lastIndexOf("/") + 1);

    // Clean inline SVG icons (100% offline-safe, no external CDN needed)
    const icons = {
        home: `<svg class="nav-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>`,
        guides: `<svg class="nav-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>`,
        journal: `<svg class="nav-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>`,
        goals: `<svg class="nav-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle></svg>`,
        forum: `<svg class="nav-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>`,
        user: `<svg class="nav-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>`,
        logout: `<svg class="nav-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>`
    };

    // 1. Header HTML using .navbar classes
    const headerHTML = `
        <header class="navbar">
            <a class="brand" href="${base}dashboard/index.html">
                <div class="brand-logo">C</div>
                <span class="brand-name">Calm Campus</span>
            </a>
            <ul class="nav-links" aria-label="Main navigation">
                <li><a href="${base}dashboard/index.html" title="Home">${icons.home}<span class="nav-text">Home</span></a></li>
                <li><a href="${base}book/book.html" title="Self-Care Guides">${icons.guides}<span class="nav-text">Self-Care Guides</span></a></li>
                <li><a href="${base}journal/journal_list.html" title="Daily Journal">${icons.journal}<span class="nav-text">Daily Journal</span></a></li>
                <li><a href="${base}goals/goal_view.html" title="Goal Tracker">${icons.goals}<span class="nav-text">Goal Tracker</span></a></li>
                <li><a href="${base}forum/forum.html" title="Forum">${icons.forum}<span class="nav-text">Forum</span></a></li>
            </ul>
            <div id="headerActions" style="display: flex; align-items: center; gap: 10px;">
                <a class="cc-btn light" href="${base}auth/login.html" style="padding: 8px 16px;">Log in</a>
                <a class="cc-btn" href="${base}auth/register.html" style="padding: 8px 16px;">Register</a>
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

    // 3. Highlight the active page in the navigation bar
    const currentPage = (pathname.split("/").pop() || "index.html").toLowerCase();
    document.querySelectorAll(".nav-links a").forEach(function (link) {
        const href = link.getAttribute("href") || "";
        const linkPage = href.split("/").pop().split("?")[0].split("#")[0].toLowerCase();
        if (linkPage === currentPage || (currentPage.startsWith("forum") && linkPage === "forum.html")) {
            link.classList.add("active");
            link.setAttribute("aria-current", "page");
        }
    });

    // 4. Fetch the logged-in user's name & role, and route to the right dashboard
    fetch(`${base}auth/session_user.php`, { credentials: "same-origin" })
        .then(function (response) { return response.json(); })
        .then(function (user) {
            if (user && user.logged_in) {
                const dashboardUrl = (user.role === "admin")
                    ? `${base}dashboard/admin_dashboard.html`
                    : `${base}dashboard/user_dashboard.html`;

                const fullLabel = `${user.full_name} • ${user.role} (${user.matric_no})`;

                const actionsBox = document.getElementById("headerActions");
                if (!actionsBox) return;
                actionsBox.innerHTML = `
                    <a href="${dashboardUrl}" class="user-pill" title="${fullLabel}" style="text-decoration: none;">
                        ${icons.user}<span class="nav-text">${fullLabel}</span>
                    </a>
                    <a class="cc-btn light" href="${base}auth/logout.php" title="Log out" style="padding: 8px 16px;">
                        ${icons.logout}<span class="nav-text">Log out</span>
                    </a>
                `;
            }
        })
        .catch(function () {});
});
