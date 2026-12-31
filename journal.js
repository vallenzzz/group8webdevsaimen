const API_URL = "journal_api.php";

async function apiRequest(url, options = {}) {
    const res = await fetch(url, {
        credentials: "same-origin",
        ...options
    });
    const data = await res.json().catch(() => ({
        ok: false,
        error: "Invalid JSON response from server."
    }));
    if (!res.ok && data.ok === undefined) {
        return { ok: false, error: `HTTP ${res.status}` };
    }
    return data;
}

async function apiMe() {
    return apiRequest(`${API_URL}?action=me`);
}

async function apiList({ search = "", mood = "All", sort = "newest" } = {}) {
    const params = new URLSearchParams({ action: "list", search, mood, sort });
    return apiRequest(`${API_URL}?${params.toString()}`);
}

async function apiGet(id) {
    const params = new URLSearchParams({ action: "get", id });
    return apiRequest(`${API_URL}?${params.toString()}`);
}

async function apiCreate(payload) {
    return apiRequest(`${API_URL}?action=create`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
    });
}

async function apiUpdate(payload) {
    return apiRequest(`${API_URL}?action=update`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
    });
}

async function apiDelete(journalId) {
    return apiRequest(`${API_URL}?action=delete`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ journal_id: journalId })
    });
}

function escapeHTML(str) {
    return String(str ?? "").replace(/[&<>"']/g, m => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
    }[m]));
}
