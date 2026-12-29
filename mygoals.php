<?php
require_once __DIR__ . '/dbconnection.php';
if (!$conn || $database_error !== null) {
    die('Unable to load goal data: ' . htmlspecialchars($database_error ?? 'Database connection failed.', ENT_QUOTES, 'UTF-8'));
}

$search = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$sort = $_GET['sort'] ?? 'target_date';

$sortColumns = [
    'target_date' => 'target_date',
    'start_date' => 'start_date',
    'title' => 'goal_title'
];
if (!isset($sortColumns[$sort])) {
    $sort = 'target_date';
}

$result = mysqli_query(
    $conn,
    'SELECT id, goal_title, category, target, frequency, start_date, target_date, why_matters
     FROM goals
     ORDER BY ' . $sortColumns[$sort] . ' IS NULL, ' . $sortColumns[$sort] . ', goal_title'
);

if (!$result) {
    die('Unable to load goals: ' . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, 'UTF-8'));
}

$goals = [];
$categories = ['Exercise', 'Sleep', 'Mindfulness'];
while ($goal = mysqli_fetch_assoc($result)) {
    if (!in_array($goal['category'], $categories, true)) {
        $categories[] = $goal['category'];
    }
    $isActive = empty($goal['target_date']) || $goal['target_date'] >= date('Y-m-d');
    if ($search !== '' && stripos($goal['goal_title'], $search) === false) {
        continue;
    }
    if ($categoryFilter !== '' && $goal['category'] !== $categoryFilter) {
        continue;
    }
    if ($statusFilter === 'active' && !$isActive) {
        continue;
    }
    if ($statusFilter === 'past-target' && $isActive) {
        continue;
    }
    $goals[] = $goal;
}

mysqli_free_result($result);
mysqli_close($conn);

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My goals</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <a href="mygoals.php" class="brand">
            <span class="brand-logo">C</span>
            <span class="brand-name">CalmCampus</span>
        </a>
        <ul class="nav-links">
            <li><a href="mygoals.php" class="active">My goals</a></li>
            <li><a href="newgoal.html">Add a goal</a></li>
        </ul>
    </nav>

    <main class="container">
        <div class="toolbar">
            <h1 class="hero-heading">My goals</h1>
            <a class="btn btn-primary" href="newgoal.html">Add a goal</a>
        </div>

        <aside class="section-box goal-quote">
            <span class="accent-tag">A gentle reminder</span>
            <p id="goalQuoteText">Loading a gentle reminder...</p>
            <button type="button" class="btn btn-secondary btn-sm" id="refreshGoalQuote">New quote</button>
        </aside>

        <form class="goal-filter-bar" method="GET" action="mygoals.php">
            <label class="form-group">
                <span>Search</span>
                <input type="search" name="search" placeholder="Search by title" value="<?= h($search) ?>">
            </label>
            <label class="form-group">
                <span>Category</span>
                <select name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category) { ?>
                        <option value="<?= h($category) ?>" <?= $categoryFilter === $category ? 'selected' : '' ?>><?= h($category) ?></option>
                    <?php } ?>
                </select>
            </label>
            <label class="form-group">
                <span>Status</span>
                <select name="status">
                    <option value="">All goals</option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="past-target" <?= $statusFilter === 'past-target' ? 'selected' : '' ?>>Past target date</option>
                </select>
            </label>
            <label class="form-group">
                <span>Sort by</span>
                <select name="sort">
                    <option value="target_date" <?= $sort === 'target_date' ? 'selected' : '' ?>>Target date</option>
                    <option value="start_date" <?= $sort === 'start_date' ? 'selected' : '' ?>>Start date</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title</option>
                </select>
            </label>
            <button class="btn btn-secondary" type="submit">Apply filters</button>
        </form>

        <?php if (!$goals) { ?>
            <section class="section-box goal-empty-state">
                <h2 class="section-heading">No goals found</h2>
                <p class="subtext">Add a goal or change your filters to see it here.</p>
                <a class="btn btn-primary" href="newgoal.html">Add a goal</a>
            </section>
        <?php } else { ?>
            <section class="goal-grid" aria-label="Your goals">
                <?php foreach ($goals as $goal) { ?>
                    <article class="api-card goal-card">
                        <span class="goal-category"><?= h($goal['category']) ?></span>
                        <h2 class="card-title goal-card-title"><?= h($goal['goal_title']) ?></h2>
                        <?php if ($goal['target'] !== '') { ?>
                            <p class="subtext"><?= h($goal['target']) ?></p>
                        <?php } ?>
                        <?php if ($goal['frequency'] !== '') { ?>
                            <p class="subtext"><?= h($goal['frequency']) ?></p>
                        <?php } ?>
                        <p class="subtext">
                            <?= $goal['target_date'] ? 'Target date: ' . h($goal['target_date']) : 'No target date set' ?>
                        </p>
                        <?php if (!empty($goal['why_matters'])) { ?>
                            <p class="goal-reason"><?= h($goal['why_matters']) ?></p>
                        <?php } ?>
                        <a class="btn btn-primary" href="goalcheckin.php?id=<?= (int) $goal['id'] ?>">View goal &amp; check in</a>
                    </article>
                <?php } ?>
            </section>
        <?php } ?>
    </main>
    <script>
        async function fetchGoalQuote() {
            const quoteElement = document.getElementById("goalQuoteText");

            try {
                const response = await fetch("https://zenquotes.io/api/today", { cache: "no-store" });
                if (!response.ok) {
                    throw new Error("Quote API request failed");
                }

                const quotes = await response.json();
                if (!Array.isArray(quotes) || !quotes[0]?.q) {
                    throw new Error("Invalid quote response");
                }

                quoteElement.textContent = `"${quotes[0].q}"`;
                if (quotes[0].a) {
                    quoteElement.textContent += ` - ${quotes[0].a}`;
                }
            } catch (error) {
                quoteElement.textContent = "Small steps, every day, add up.";
            }
        }

        document.getElementById("refreshGoalQuote").addEventListener("click", fetchGoalQuote);
        fetchGoalQuote();
    </script>
</body>
</html>
