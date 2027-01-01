<?php
if (($_GET['data'] ?? '') !== '1') {
    header('Content-Type: text/html; charset=UTF-8');
    readfile(__DIR__ . '/goals_view.html');
    exit;
}

require_once __DIR__ . '/../database.php';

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
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['error' => 'Unable to load goals: ' . mysqli_error($conn)]);
    mysqli_close($conn);
    exit;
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

$goalCards = [];
foreach ($goals as $goal) {
    $goalId = (int) $goal['id'];
    $weeklyCount = $weeklyCounts[$goalId] ?? 0;
    $weeklyTarget = getWeeklyTarget($goal['frequency']);
    $metaParts = array_filter(
        [trim((string) $goal['target']), trim((string) $goal['frequency'])],
        function ($part) {
            return $part !== '';
        }
    );
    $progressLabel = $weeklyTarget
        ? $weeklyCount . ' of ' . $weeklyTarget . ' this week'
        : $weeklyCount . ($weeklyCount === 1 ? ' check-in this week' : ' check-ins this week');

    $goalCards[] = [
        'id' => $goalId,
        'goal_title' => $goal['goal_title'],
        'category' => $goal['category'],
        'meta_text' => implode(', ', $metaParts),
        'weekly_count' => $weeklyCount,
        'weekly_target' => $weeklyTarget,
        'progress' => $weeklyTarget ? min(100, (int) round(($weeklyCount / $weeklyTarget) * 100)) : 0,
        'progress_label' => $progressLabel
    ];
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode([
    'search' => $search,
    'category' => $categoryFilter,
    'status' => $statusFilter,
    'sort' => $sort,
    'categories' => $categories,
    'goals' => $goalCards
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
