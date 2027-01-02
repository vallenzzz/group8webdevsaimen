document.addEventListener("DOMContentLoaded", function () {
    const mainContent = document.getElementById("forumMain");
    if (!mainContent) return;


    mainContent.className = "col-12 col-lg-7 order-3 order-lg-2";

    const sideIcons = {
        home: `<svg class="side-svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>`,
        popular: `<svg class="side-svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"></path></svg>`,
        mine: `<svg class="side-svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>`,
        stress: `<svg class="side-svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>`,
        anxiety: `<svg class="side-svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>`,
        loneliness: `<svg class="side-svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>`,
        wins: `<svg class="side-svg" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>`
    };

    const isMainForum = window.location.pathname.toLowerCase().endsWith("forum.html");


    const leftSidebarHTML = `
        <aside class="col-12 col-lg-2 order-1 order-lg-1">
            <div class="sidebar-card">
                <p class="sidebar-title">FEEDS</p>
                <button class="side-link active" id="btn-home" title="Home" onclick="${isMainForum ? "changeFeed('home', this)" : "window.location.href='forum.html'"}">
                    ${sideIcons.home}<span class="side-text">Home</span>
                </button>
                <button class="side-link" id="btn-popular" title="Popular" onclick="${isMainForum ? "changeFeed('popular', this)" : "window.location.href='forum.html'"}">
                    ${sideIcons.popular}<span class="side-text">Popular</span>
                </button>
                <button class="side-link" id="btn-mine" title="My Posts" onclick="${isMainForum ? "changeFeed('mine', this)" : "window.location.href='forum.html'"}">
                    ${sideIcons.mine}<span class="side-text">My Posts</span>
                </button>

                <hr class="side-divider">

                <p class="sidebar-title">CATEGORY</p>
                <button class="side-link" title="Academic Stress" onclick="${isMainForum ? "changeCategory('Academic Stress', this)" : "window.location.href='forum.html'"}">
                    ${sideIcons.stress}<span class="side-text">Academic Stress</span>
                </button>
                <button class="side-link" title="Anxiety" onclick="${isMainForum ? "changeCategory('Anxiety', this)" : "window.location.href='forum.html'"}">
                    ${sideIcons.anxiety}<span class="side-text">Anxiety</span>
                </button>
                <button class="side-link" title="Loneliness" onclick="${isMainForum ? "changeCategory('Loneliness', this)" : "window.location.href='forum.html'"}">
                    ${sideIcons.loneliness}<span class="side-text">Loneliness</span>
                </button>
                <button class="side-link" title="Positive Wins" onclick="${isMainForum ? "changeCategory('Positive Wins', this)" : "window.location.href='forum.html'"}">
                    ${sideIcons.wins}<span class="side-text">Positive Wins</span>
                </button>
            </div>
        </aside>
    `;


     const rightSidebarHTML = `
        <aside class="col-12 col-lg-3 order-2 order-lg-3">
            <div class="row g-2">

                <!-- TOP ROW ON SMALL SCREENS: Community Rules + Urgent Support side by side -->
                <div class="col-6 col-lg-12 order-1 order-lg-3">
                    <div class="section-box p-3 mb-2 mb-lg-3 h-100">
                        <span class="accent-tag">COMMUNITY RULES</span>
                        <p class="small mb-1" style="color: #4A635B;">1. Be kind &amp; empathetic</p>
                        <p class="small mb-1" style="color: #4A635B;">2. Respect anonymity</p>
                        <p class="small mb-0" style="color: #4A635B;">3. No hate or bullying</p>
                    </div>
                </div>

                <div class="col-6 col-lg-12 order-2 order-lg-4">
                    <div class="api-card p-3 mb-2 mb-lg-3 h-100">
                        <span class="accent-tag">URGENT SUPPORT</span>
                        <p class="small mt-1 mb-0">
                            UMPSA Counselling Unit or Befrienders KL: <strong>03-7627 2929</strong>.
                        </p>
                    </div>
                </div>

                <!-- BOTTOM ROW ON SMALL SCREENS: Unified "Let It Out" + "Conversation Starter" Box -->
                <div class="col-12 col-lg-12 order-3 order-lg-1">
                    <div class="section-box p-3 mb-2 mb-lg-3">
                        <span class="accent-tag">LET IT OUT</span>
                        <h3 class="card-title mb-1" style="font-size: 18px;">Need someone to listen?</h3>
                        <p class="subtext small mb-2">
                            Post with your name or stay 100% anonymous. You don't have to carry it alone.
                        </p>

                        <!-- Conversation Starter inside the same unified box -->
                        <div class="p-2 rounded mb-3" style="background-color: #E0ECE6; border: 1px solid #C5D8CE;">
                            <span class="accent-tag mb-1" style="font-size: 10px;">CONVERSATION STARTER</span>
                            <p id="dailyPrompt" class="font-italic small mb-0" style="color: #1B362E;">
                                Loading reflection prompt...
                            </p>
                        </div>

                        <!-- Both Action Buttons side by side on small screens, stacked on desktop -->
                        <div class="d-flex flex-row flex-lg-column gap-2">
                            <a href="forum_create.html" class="btn btn-sm btn-primary w-100 text-center mr-1 mr-lg-0 mb-lg-2">
                                + Share a Burden
                            </a>
                            <a href="forum_create.html" id="usePromptBtn" class="btn btn-sm btn-accent w-100 text-center">
                                Write About This
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </aside>
    `;

    const gridWrapper = document.createElement("div");
    gridWrapper.className = "container-fluid my-4";
    gridWrapper.style.maxWidth = "1250px";

    const rowDiv = document.createElement("div");
    rowDiv.className = "row g-4 align-items-start";

    mainContent.parentNode.insertBefore(gridWrapper, mainContent);
    gridWrapper.appendChild(rowDiv);

    rowDiv.insertAdjacentHTML("beforeend", leftSidebarHTML);
    rowDiv.appendChild(mainContent);
    rowDiv.insertAdjacentHTML("beforeend", rightSidebarHTML);

    const promptUrl = ["https:", "", "api.truthordarebot.xyz", "v1", "truth?rating=pg"].join("/");

    fetch(promptUrl)
        .then(function (response) {
            if (!response.ok) throw new Error("API unavailable");
            return response.json();
        })
        .then(function (data) {
            const question = data.question;
            document.getElementById("dailyPrompt").innerText = '"' + question + '"';
            document.getElementById("usePromptBtn").href = "forum_create.html?prompt=" + encodeURIComponent(question);
        })
        .catch(function () {
            // Fallback reflection prompt if offline or API is down
            const fallback = "What is one small win you are proud of today?";
            document.getElementById("dailyPrompt").innerText = '"' + fallback + '"';
            document.getElementById("usePromptBtn").href = "forum_create.html?prompt=" + encodeURIComponent(fallback);
        });

});
