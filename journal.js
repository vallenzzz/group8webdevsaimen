const JOURNALS_KEY = "calmcampus_aishah_journal_only";

function getJournals() {
    const saved = localStorage.getItem(JOURNALS_KEY);
    if (!saved) {
        const defaults = [
            { id: 101, title: "Morning Walk Before Lab Session", date: "2026-12-14", mood: "Calm", energy: 4, content: "Took a 15-minute walk around campus before class started. Breathing fresh air helped clear my mind." },
            { id: 102, title: "Group Discussion for CalmCampus", date: "2026-12-13", mood: "Happy", energy: 5, content: "Met with Shah, Adriana, and Azad to align our website modules. Everyone has clear tasks now!" },
            { id: 103, title: "Balancing Assignments & Rest", date: "2026-12-12", mood: "Stressed", energy: 2, content: "Felt a bit overwhelmed with deadlines this week, so I wrote down a simple checklist." }
        ];
        localStorage.setItem(JOURNALS_KEY, JSON.stringify(defaults));
        return defaults;
    }
    return JSON.parse(saved);
}

function saveJournals(list) {
    localStorage.setItem(JOURNALS_KEY, JSON.stringify(list));
}

function escapeHTML(str) {
    return String(str).replace(/[&<>"']/g, m => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[m]));
}
