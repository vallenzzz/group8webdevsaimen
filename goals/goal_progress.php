<?php
function respondJson(array $payload, int $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    exit;
}

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawGoalId = $_GET['id'] ?? $_POST['goal_id'] ?? null;
$goalId = is_scalar($rawGoalId) ? filter_var($rawGoalId, FILTER_VALIDATE_INT) : false;
if (!$goalId || $goalId < 1) {
    if ($requestMethod === 'POST' || ($_GET['data'] ?? '') === '1') {
        respondJson(['error' => 'A valid goal ID is required.'], 400);
    }
    http_response_code(400);
    die('A valid goal ID is required.');
}

if ($requestMethod !== 'POST' && ($_GET['data'] ?? '') !== '1') {
    header('Content-Type: text/html; charset=UTF-8');
    readfile(__DIR__ . '/goal_progress.html');
    exit;
}

require_once __DIR__ . '/../database.php';

if ($requestMethod === 'POST') {
    $readPostText = function ($key) {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    };
    $formValues = [
        'what_u_did' => $readPostText('what_u_did'),
        'minutes' => $readPostText('minutes'),
        'mood' => $readPostText('mood'),
        'note' => $readPostText('note')
    ];

    $allowedStatuses = ['Done', 'Partly done', 'Skipped'];
    $minutes = filter_var($formValues['minutes'], FILTER_VALIDATE_INT);
    $mood = $formValues['mood'] === '' ? null : filter_var($formValues['mood'], FILTER_VALIDATE_INT);
    $errors = [];

    if (!in_array($formValues['what_u_did'], $allowedStatuses, true)) {
        $errors[] = 'Choose a valid check-in status.';
    }
    if ($minutes === false || $minutes < 0 || $minutes > 1440) {
        $errors[] = 'Minutes must be between 0 and 1440.';
    }
    if ($formValues['mood'] !== '' && ($mood === false || $mood < 1 || $mood > 5)) {
        $errors[] = 'Mood must be a number from 1 to 5.';
    }
    $noteLength = preg_match_all('/./us', $formValues['note'], $noteCharacters);
    if ($noteLength === false || $noteLength > 100) {
        $errors[] = 'The note must be 100 characters or fewer.';
    }

    if (!$errors) {
        $note = $formValues['note'] === '' ? null : $formValues['note'];
        $statement = mysqli_prepare(
            $conn,
            'INSERT INTO goal_checkins (goal_id, what_u_did, minutes, mood, note) VALUES (?, ?, ?, ?, ?)'
        );

        if (!$statement) {
            $errors[] = 'Unable to prepare the check-in: ' . mysqli_error($conn);
        } else {
            $whatDid = $formValues['what_u_did'];
            mysqli_stmt_bind_param($statement, 'isiis', $goalId, $whatDid, $minutes, $mood, $note);
            if (!mysqli_stmt_execute($statement)) {
                $errors[] = 'Unable to save the check-in: ' . mysqli_stmt_error($statement);
            }
            mysqli_stmt_close($statement);
        }
    }

    if ($errors) {
        mysqli_close($conn);
        respondJson(['errors' => $errors], 422);
    }

    mysqli_close($conn);
    respondJson(['saved' => true]);
}

$statement = mysqli_prepare(
    $conn,
    'SELECT id, goal_title, category, target, frequency, start_date, target_date, why_matters
     FROM goals WHERE id = ?'
);
if (!$statement) {
    $error = mysqli_error($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to load goal: ' . $error], 500);
}
mysqli_stmt_bind_param($statement, 'i', $goalId);
if (!mysqli_stmt_execute($statement)) {
    $error = mysqli_stmt_error($statement);
    mysqli_stmt_close($statement);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to load goal: ' . $error], 500);
}
$goalResult = mysqli_stmt_get_result($statement);
$goal = mysqli_fetch_assoc($goalResult);
mysqli_stmt_close($statement);

if (!$goal) {
    mysqli_close($conn);
    respondJson(['error' => 'Goal not found.'], 404);
}

$today = new DateTimeImmutable('today');
$daysSinceMonday = (int) $today->format('N') - 1;
$weekStart = $today->modify('-' . $daysSinceMonday . ' days')->format('Y-m-d 00:00:00');
$weekEnd = (new DateTimeImmutable($weekStart))->modify('+7 days')->format('Y-m-d 00:00:00');

$statement = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS checkin_count
     FROM goal_checkins
     WHERE goal_id = ? AND checkin_date >= ? AND checkin_date < ? AND what_u_did <> 'Skipped'"
);
if (!$statement) {
    $error = mysqli_error($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to calculate goal progress: ' . $error], 500);
}
mysqli_stmt_bind_param($statement, 'iss', $goalId, $weekStart, $weekEnd);
if (!mysqli_stmt_execute($statement)) {
    $error = mysqli_stmt_error($statement);
    mysqli_stmt_close($statement);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to calculate goal progress: ' . $error], 500);
}
$weeklyResult = mysqli_stmt_get_result($statement);
$weeklyCount = (int) mysqli_fetch_assoc($weeklyResult)['checkin_count'];
mysqli_stmt_close($statement);

$weeklyTarget = null;
$frequency = strtolower(trim($goal['frequency']));
if (preg_match('/(\d+)\s*(?:(?:times?|days?|nights?)\s*)?(?:a|per)\s*week/', $frequency, $matches)) {
    $weeklyTarget = (int) $matches[1];
} elseif (strpos($frequency, 'every day') !== false || strpos($frequency, 'daily') !== false) {
    $weeklyTarget = 7;
}
$progress = $weeklyTarget ? min(100, (int) round(($weeklyCount / $weeklyTarget) * 100)) : 0;

$statement = mysqli_prepare(
    $conn,
    'SELECT checkin_date, what_u_did, minutes, mood, note
     FROM goal_checkins WHERE goal_id = ? ORDER BY checkin_date DESC, id DESC LIMIT 8'
);
if (!$statement) {
    $error = mysqli_error($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to load recent check-ins: ' . $error], 500);
}
mysqli_stmt_bind_param($statement, 'i', $goalId);
if (!mysqli_stmt_execute($statement)) {
    $error = mysqli_stmt_error($statement);
    mysqli_stmt_close($statement);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to load recent check-ins: ' . $error], 500);
}
$recentResult = mysqli_stmt_get_result($statement);
$recentCheckins = [];
while ($checkin = mysqli_fetch_assoc($recentResult)) {
    $checkin['display_date'] = date('d M', strtotime($checkin['checkin_date']));
    $checkin['minutes'] = (int) $checkin['minutes'];
    $checkin['mood'] = $checkin['mood'] === null ? null : (int) $checkin['mood'];
    $recentCheckins[] = $checkin;
}
mysqli_stmt_close($statement);
mysqli_close($conn);

respondJson([
    'goal' => $goal,
    'weekly_count' => $weeklyCount,
    'weekly_target' => $weeklyTarget,
    'progress' => $progress,
    'saved' => isset($_GET['saved']) && $_GET['saved'] === '1',
    'recent_checkins' => $recentCheckins
]);
