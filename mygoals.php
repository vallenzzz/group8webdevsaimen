<?php
require_once __DIR__ . '/database.php';

if (!$conn || $database_error !== null) {
    die('Unable to load goal data: ' . htmlspecialchars($database_error ?? 'Database connection failed.', ENT_QUOTES, 'UTF-8'));
}
$connection = $conn;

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
    $connection,
    'SELECT id, goal_title, category, target, frequency, start_date, target_date, why_matters
     FROM goals
     ORDER BY ' . $sortColumns[$sort] . ' IS NULL, ' . $sortColumns[$sort] . ', goal_title'
);

if (!$result) {
    die('Unable to load goals: ' . htmlspecialchars(mysqli_error($connection), ENT_QUOTES, 'UTF-8'));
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
mysqli_close($connection);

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
    <link rel="stylesheet" href="cssgoaltracker.css">
</head>
<body>
    <header class="site-header">
        <a class="site-name" href="mygoals.php">[Site name]</a>
        <nav class="site-nav" aria-label="Main navigation">
            <a class="active" href="mygoals.php">My goals</a>
            <a href="newgoal.html">Add a goal</a>
        </nav>
    </header>

    <main class="page">
        <div class="page-heading">
            <h1>My goals</h1>
            <a class="button button-primary" href="newgoal.html">Add a goal</a>
        </div>

        <aside class="quote-banner">Small steps, every day, add up.</aside>

        <form class="filters" method="GET" action="mygoals.php">
            <label>
                <span>Search</span>
                <input type="search" name="search" placeholder="Search by title" value="<?= h($search) ?>">
            </label>
            <label>
                <span>Category</span>
                <select name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category) { ?>
                        <option value="<?= h($category) ?>" <?= $categoryFilter === $category ? 'selected' : '' ?>><?= h($category) ?></option>
                    <?php } ?>
                </select>
            </label>
            <label>
                <span>Status</span>
                <select name="status">
                    <option value="">All goals</option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="past-target" <?= $statusFilter === 'past-target' ? 'selected' : '' ?>>Past target date</option>
                </select>
            </label>
            <label>
                <span>Sort by</span>
                <select name="sort">
                    <option value="target_date" <?= $sort === 'target_date' ? 'selected' : '' ?>>Target date</option>
                    <option value="start_date" <?= $sort === 'start_date' ? 'selected' : '' ?>>Start date</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title</option>
                </select>
            </label>
            <button class="button button-filter" type="submit">Apply filters</button>
        </form>

        <?php if (!$goals) { ?>
            <section class="empty-state">
                <h2>No goals found</h2>
                <p>Add a goal or change your filters to see it here.</p>
                <a class="button button-primary" href="newgoal.html">Add a goal</a>
            </section>
        <?php } else { ?>
            <section class="goal-grid" aria-label="Your goals">
                <?php foreach ($goals as $goal) { ?>
                    <article class="goal-card">
                        <span class="category-badge"><?= h($goal['category']) ?></span>
                        <h2><?= h($goal['goal_title']) ?></h2>
                        <?php if ($goal['target'] !== '') { ?>
                            <p class="goal-target"><?= h($goal['target']) ?></p>
                        <?php } ?>
                        <?php if ($goal['frequency'] !== '') { ?>
                            <p class="goal-frequency"><?= h($goal['frequency']) ?></p>
                        <?php } ?>
                        <p class="goal-date">
                            <?= $goal['target_date'] ? 'Target date: ' . h($goal['target_date']) : 'No target date set' ?>
                        </p>
                        <?php if (!empty($goal['why_matters'])) { ?>
                            <p class="goal-reason"><?= h($goal['why_matters']) ?></p>
                        <?php } ?>
                        <a class="button button-primary goal-card-action" href="goal.php?id=<?= (int) $goal['id'] ?>">View goal &amp; check in</a>
                    </article>
                <?php } ?>
            </section>
        <?php } ?>
    </main>
</body>
</html>
