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

$weeklyCounts = [];
try {
    $today = new DateTimeImmutable('today');
    $daysSinceMonday = (int) $today->format('N') - 1;
    $weekStart = $today->modify('-' . $daysSinceMonday . ' days')->format('Y-m-d 00:00:00');
    $weekEnd = (new DateTimeImmutable($weekStart))->modify('+7 days')->format('Y-m-d 00:00:00');

    $weeklyStmt = mysqli_prepare(
        $conn,
        "SELECT goal_id, COUNT(*) AS checkin_count
         FROM goal_checkins
         WHERE checkin_date >= ? AND checkin_date < ? AND what_u_did <> 'Skipped'
         GROUP BY goal_id"
    );
    if ($weeklyStmt) {
        mysqli_stmt_bind_param($weeklyStmt, 'ss', $weekStart, $weekEnd);
        if (mysqli_stmt_execute($weeklyStmt)) {
            $weeklyResult = mysqli_stmt_get_result($weeklyStmt);
            if ($weeklyResult) {
                while ($row = mysqli_fetch_assoc($weeklyResult)) {
                    $weeklyCounts[(int) $row['goal_id']] = (int) $row['checkin_count'];
                }
                mysqli_free_result($weeklyResult);
            }
        }
        mysqli_stmt_close($weeklyStmt);
    }
} catch (Throwable $e) {
    $weeklyCounts = [];
}

mysqli_close($conn);

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function getWeeklyTarget($frequency)
{
    $normalized = strtolower(trim((string) $frequency));
    if (preg_match('/(\d+)\s*(?:(?:times?|days?|nights?)\s*)?(?:a|per)\s*week/', $normalized, $matches)) {
        return max(1, (int) $matches[1]);
    }
    if (strpos($normalized, 'every day') !== false || strpos($normalized, 'daily') !== false) {
        return 7;
    }
    return null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My goals</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        body.goals-body {
            background-color: #EBF2F1;
            color: #162928;
            font-family: 'DM Sans', sans-serif;
        }

        .goals-page {
            max-width: 1120px;
            margin: 0 auto;
            padding: 36px 24px 56px;
        }

        .goals-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
        }

        .goals-title {
            font-family: 'DM Sans', sans-serif;
            font-size: 32px;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.02em;
            color: #162928;
            margin: 0;
        }

        .goals-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: #1B6B68;
            color: #FFFFFF;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 600;
            line-height: 1;
            padding: 12px 20px;
            border-radius: 8px;
            border: none;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.15s ease;
        }

        .goals-btn-primary:hover,
        .goals-btn-primary:focus-visible {
            background-color: #145552;
        }

        .goals-quote-banner {
            background-color: #FBE9B8;
            color: #243332;
            border-radius: 10px;
            padding: 16px 20px;
            margin-bottom: 22px;
            font-size: 14px;
            line-height: 1.5;
        }

        .goals-quote-credit {
            color: #4F5B56;
            font-size: 12.5px;
            margin-left: 6px;
        }

        .goals-filter-bar {
            display: grid;
            grid-template-columns: minmax(220px, 1.9fr) repeat(3, minmax(0, 1fr));
            gap: 16px;
            align-items: end;
            margin-bottom: 22px;
        }

        .goals-filter-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin: 0;
            font-weight: 600;
            font-size: 13px;
            color: #1E3230;
        }

        .goals-filter-field input[type="search"],
        .goals-filter-field select {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            background-color: #FFFFFF;
            border: 1px solid #C6D2D0;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 400;
            color: #1E3230;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .goals-filter-field input[type="search"]::placeholder {
            color: #7F8F8D;
        }

        .goals-filter-field input[type="search"]:focus,
        .goals-filter-field select:focus {
            border-color: #1B6B68;
            box-shadow: 0 0 0 3px rgba(27, 107, 104, 0.12);
        }

        .goals-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .goal-card {
            background-color: #FFFFFF;
            border: 1px solid #E4ECEB;
            border-radius: 14px;
            padding: 22px 24px 24px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 10px rgba(22, 41, 40, 0.04);
        }

        .goal-category-badge {
            align-self: flex-start;
            display: inline-block;
            background-color: #ECEAF7;
            color: #4A456A;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.2;
            padding: 5px 11px;
            border-radius: 7px;
            margin-bottom: 14px;
        }

        .goal-card-title {
            font-family: 'DM Sans', sans-serif;
            font-size: 20px;
            font-weight: 700;
            line-height: 1.3;
            color: #162928;
            margin: 0 0 8px;
        }

        .goal-meta {
            font-size: 14px;
            line-height: 1.4;
            color: #526462;
            margin: 0 0 14px;
        }

        .goal-progress-track {
            width: 100%;
            height: 9px;
            background-color: #DCE6E5;
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 12px;
        }

        .goal-progress-fill {
            display: block;
            height: 100%;
            background-color: #1B6B68;
            border-radius: 999px;
            transition: width 0.25s ease;
        }

        .goal-progress-text {
            font-size: 13.5px;
            line-height: 1.35;
            color: #526462;
            margin: 0 0 18px;
        }

        .goal-checkin-btn {
            margin-top: auto;
            width: 100%;
            text-align: center;
        }

        .goals-empty-state {
            background-color: #FFFFFF;
            border: 1px solid #E4ECEB;
            border-radius: 14px;
            padding: 40px 24px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(22, 41, 40, 0.04);
        }

        .goals-empty-state h2 {
            font-family: 'DM Sans', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: #162928;
            margin: 0 0 8px;
        }

        .goals-empty-state p {
            color: #526462;
            font-size: 14px;
            margin: 0 0 18px;
        }

        @media (max-width: 900px) {
            .goals-filter-bar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .goals-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .goals-page {
                padding: 24px 16px 40px;
            }

            .goals-title {
                font-size: 26px;
            }

            .goals-filter-bar {
                grid-template-columns: 1fr;
            }

            .goals-grid {
                grid-template-columns: 1fr;
            }

            .goals-quote-credit {
                display: block;
                margin-left: 0;
                margin-top: 4px;
            }
        }
    </style>
</head>
<body class="goals-body">
    <main class="goals-page">
        <div class="goals-toolbar">
            <h1 class="goals-title">My goals</h1>
            <a class="goals-btn-primary" href="newgoal.html">Add a goal</a>
        </div>

        <aside class="goals-quote-banner" aria-label="Motivational quote">
            <span id="goalQuoteText">Loading motivational quote...</span>
            <span class="goals-quote-credit">Quote provided by ZenQuotes</span>
        </aside>

        <form class="goals-filter-bar" id="goalFilterForm" method="GET" action="mygoals.php">
            <label class="goals-filter-field">
                <span>Search</span>
                <input type="search" name="search" id="goalSearchInput" placeholder="Search by title" value="<?= h($search) ?>">
            </label>
            <label class="goals-filter-field">
                <span>Category</span>
                <select name="category" data-auto-submit>
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category) { ?>
                        <option value="<?= h($category) ?>" <?= $categoryFilter === $category ? 'selected' : '' ?>><?= h($category) ?></option>
                    <?php } ?>
                </select>
            </label>
            <label class="goals-filter-field">
                <span>Status</span>
                <select name="status" data-auto-submit>
                    <option value="">All goals</option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="past-target" <?= $statusFilter === 'past-target' ? 'selected' : '' ?>>Past target date</option>
                </select>
            </label>
            <label class="goals-filter-field">
                <span>Sort by</span>
                <select name="sort" data-auto-submit>
                    <option value="target_date" <?= $sort === 'target_date' ? 'selected' : '' ?>>Target date</option>
                    <option value="start_date" <?= $sort === 'start_date' ? 'selected' : '' ?>>Start date</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title</option>
                </select>
            </label>
            <noscript>
                <button class="goals-btn-primary" type="submit">Apply filters</button>
            </noscript>
        </form>

        <?php if (!$goals) { ?>
            <section class="goals-empty-state">
                <h2>No goals found</h2>
                <p>Add a goal or change your filters to see it here.</p>
                <a class="goals-btn-primary" href="newgoal.html">Add a goal</a>
            </section>
        <?php } else { ?>
            <section class="goals-grid" aria-label="Your goals">
                <?php foreach ($goals as $goal) {
                    $goalId = (int) $goal['id'];
                    $weeklyCount = $weeklyCounts[$goalId] ?? 0;
                    $weeklyTarget = getWeeklyTarget($goal['frequency']);
                    $progress = $weeklyTarget ? min(100, (int) round(($weeklyCount / $weeklyTarget) * 100)) : 0;
                    $metaParts = array_filter(
                        [trim((string) $goal['target']), trim((string) $goal['frequency'])],
                        function ($part) {
                            return $part !== '';
                        }
                    );
                    $metaText = implode(', ', $metaParts);
                    $progressLabel = $weeklyTarget
                        ? $weeklyCount . ' of ' . $weeklyTarget . ' this week'
                        : $weeklyCount . ($weeklyCount === 1 ? ' check-in this week' : ' check-ins this week');
                ?>
                    <article class="goal-card">
                        <span class="goal-category-badge"><?= h($goal['category']) ?></span>
                        <h2 class="goal-card-title"><?= h($goal['goal_title']) ?></h2>
                        <?php if ($metaText !== '') { ?>
                            <p class="goal-meta"><?= h($metaText) ?></p>
                        <?php } ?>
                        <div class="goal-progress-track" role="progressbar"
                             aria-label="Weekly goal progress"
                             aria-valuemin="0"
                             aria-valuemax="<?= $weeklyTarget ?: 100 ?>"
                             aria-valuenow="<?= $weeklyTarget ? min($weeklyCount, $weeklyTarget) : 0 ?>">
                            <span class="goal-progress-fill" style="width: <?= $progress ?>%"></span>
                        </div>
                        <p class="goal-progress-text"><?= h($progressLabel) ?></p>
                        <a class="goals-btn-primary goal-checkin-btn" href="goalcheckin.php?id=<?= $goalId ?>">Check in</a>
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

        const filterForm = document.getElementById("goalFilterForm");
        document.querySelectorAll("#goalFilterForm [data-auto-submit]").forEach(function (select) {
            select.addEventListener("change", function () {
                filterForm.submit();
            });
        });

        const searchInput = document.getElementById("goalSearchInput");
        if (searchInput) {
            searchInput.addEventListener("search", function () {
                filterForm.submit();
            });
        }

        fetchGoalQuote();
    </script>
    <script src="layout.js"></script>
</body>
</html>
