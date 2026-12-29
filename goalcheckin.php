<?php
function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$rawGoalId = $_GET['id'] ?? $_POST['goal_id'] ?? null;
$goalId = is_scalar($rawGoalId) ? filter_var($rawGoalId, FILTER_VALIDATE_INT) : false;
if (!$goalId || $goalId < 1) {
    http_response_code(400);
    die('A valid goal ID is required.');
}

require_once __DIR__ . '/dbconnection.php';
if (!$conn || $database_error !== null) {
    die('Unable to load goal data: ' . h($database_error ?? 'Database connection failed.'));
}

$errors = [];
$readPostText = function ($key) {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};
$formValues = [
    'what_u_did' => 'Done',
    'minutes' => '15',
    'mood' => '',
    'note' => ''
];
$saved = isset($_GET['saved']) && $_GET['saved'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formValues['what_u_did'] = $readPostText('what_u_did');
    $formValues['minutes'] = $readPostText('minutes');
    $formValues['mood'] = $readPostText('mood');
    $formValues['note'] = $readPostText('note');

    $allowedStatuses = ['Done', 'Partly done', 'Skipped'];
    $minutes = filter_var($formValues['minutes'], FILTER_VALIDATE_INT);
    $mood = $formValues['mood'] === '' ? null : filter_var($formValues['mood'], FILTER_VALIDATE_INT);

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
            } else {
                mysqli_stmt_close($statement);
                mysqli_close($conn);
                header('Location: goalcheckin.php?id=' . $goalId . '&saved=1');
                exit;
            }
            mysqli_stmt_close($statement);
        }
    }
}

$statement = mysqli_prepare(
    $conn,
    'SELECT id, goal_title, category, target, frequency, start_date, target_date, why_matters
     FROM goals WHERE id = ?'
);
if (!$statement) {
    die('Unable to load goal: ' . h(mysqli_error($conn)));
}
mysqli_stmt_bind_param($statement, 'i', $goalId);
if (!mysqli_stmt_execute($statement)) {
    die('Unable to load goal: ' . h(mysqli_stmt_error($statement)));
}
$goalResult = mysqli_stmt_get_result($statement);
$goal = mysqli_fetch_assoc($goalResult);
mysqli_stmt_close($statement);

if (!$goal) {
    http_response_code(404);
    mysqli_close($conn);
    die('Goal not found. <a href="mygoals.php">Return to my goals</a>.');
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
    die('Unable to calculate goal progress: ' . h(mysqli_error($conn)));
}
mysqli_stmt_bind_param($statement, 'iss', $goalId, $weekStart, $weekEnd);
if (!mysqli_stmt_execute($statement)) {
    die('Unable to calculate goal progress: ' . h(mysqli_stmt_error($statement)));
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
    die('Unable to load recent check-ins: ' . h(mysqli_error($conn)));
}
mysqli_stmt_bind_param($statement, 'i', $goalId);
if (!mysqli_stmt_execute($statement)) {
    die('Unable to load recent check-ins: ' . h(mysqli_stmt_error($statement)));
}
$recentResult = mysqli_stmt_get_result($statement);
$recentCheckins = [];
while ($checkin = mysqli_fetch_assoc($recentResult)) {
    $recentCheckins[] = $checkin;
}
mysqli_stmt_close($statement);
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($goal['goal_title']) ?> - Goal details</title>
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
        <div class="goal-detail-heading">
            <div>
                <a class="btn btn-secondary btn-sm" href="mygoals.php">My goals</a>
                <h1 class="hero-heading"><?= h($goal['goal_title']) ?></h1>
            </div>
            <span class="goal-category"><?= h($goal['category']) ?></span>
        </div>

        <div class="goal-progress-track" role="progressbar"
             aria-label="Weekly goal progress"
             aria-valuemin="0"
             aria-valuemax="<?= $weeklyTarget ?: 100 ?>"
             aria-valuenow="<?= $weeklyTarget ? min($weeklyCount, $weeklyTarget) : 0 ?>">
            <span style="width: <?= $progress ?>%"></span>
        </div>
        <p class="subtext">
            <?= $weeklyTarget ? h($weeklyCount) . ' of ' . h($weeklyTarget) . ' this week' : h($weeklyCount) . ' check-ins this week' ?>
        </p>

        <?php if ($saved) { ?>
            <p class="goal-success" role="status">Check-in saved.</p>
        <?php } ?>
        <?php foreach ($errors as $error) { ?>
            <p class="goal-error" role="alert"><?= h($error) ?></p>
        <?php } ?>

        <div class="goal-detail-grid">
            <section class="goal-detail-panel">
                <h2 class="section-heading">Today's check-in</h2>
                <form class="goal-checkin-form" action="goalcheckin.php?id=<?= (int) $goal['id'] ?>" method="POST">
                    <input type="hidden" name="goal_id" value="<?= (int) $goal['id'] ?>">

                    <label for="what_u_did">What you did</label>
                    <select id="what_u_did" name="what_u_did" required>
                        <?php foreach (['Done', 'Partly done', 'Skipped'] as $status) { ?>
                            <option value="<?= h($status) ?>" <?= $formValues['what_u_did'] === $status ? 'selected' : '' ?>><?= h($status) ?></option>
                        <?php } ?>
                    </select>

                    <label for="minutes">Minutes/Distance</label>
                    <input type="number" id="minutes" name="minutes" min="0" max="1440" value="<?= h($formValues['minutes']) ?>" required>

                    <fieldset class="mood-field">
                        <legend>Mood, 1 low to 5 good <span class="optional">(optional)</span></legend>
                        <div class="goal-mood-options">
                            <?php for ($moodOption = 1; $moodOption <= 5; $moodOption++) { ?>
                                <label>
                                    <input type="radio" name="mood" value="<?= $moodOption ?>" <?= $formValues['mood'] === (string) $moodOption ? 'checked' : '' ?>>
                                    <span><?= $moodOption ?></span>
                                </label>
                            <?php } ?>
                        </div>
                    </fieldset>

                    <label for="note">Note <span class="optional">(optional)</span></label>
                    <input type="text" id="note" name="note" maxlength="100" placeholder="How did this feel?" value="<?= h($formValues['note']) ?>">

                    <button class="btn btn-primary" type="submit">Save check-in</button>
                </form>
            </section>

            <div class="goal-detail-side">
                <section class="goal-detail-panel">
                    <h2 class="section-heading">About this goal</h2>
                    <dl class="goal-facts">
                        <div><dt>Target</dt><dd><?= h($goal['target']) ?></dd></div>
                        <div><dt>Frequency</dt><dd><?= h($goal['frequency']) ?></dd></div>
                        <div><dt>Started</dt><dd><?= h($goal['start_date']) ?></dd></div>
                        <div><dt>Target date</dt><dd><?= $goal['target_date'] ? h($goal['target_date']) : 'Not set' ?></dd></div>
                    </dl>
                    <?php if (!empty($goal['why_matters'])) { ?>
                        <p class="goal-reason"><?= h($goal['why_matters']) ?></p>
                    <?php } ?>
                </section>

                <section class="goal-detail-panel">
                    <h2 class="section-heading">Recent check-ins</h2>
                    <?php if (!$recentCheckins) { ?>
                        <p class="subtext">Your saved check-ins will appear here.</p>
                    <?php } else { ?>
                        <ul class="goal-recent-checkins">
                            <?php foreach ($recentCheckins as $checkin) { ?>
                                <li>
                                    <div class="goal-recent-meta">
                                        <time datetime="<?= h($checkin['checkin_date']) ?>"><?= h(date('d M', strtotime($checkin['checkin_date']))) ?></time>
                                        <span><?= h($checkin['what_u_did']) ?>, <?= (int) $checkin['minutes'] ?> minutes</span>
                                    </div>
                                    <?php if ($checkin['mood'] !== null) { ?>
                                        <span class="subtext">Mood <?= (int) $checkin['mood'] ?>/5</span>
                                    <?php } ?>
                                    <?php if (!empty($checkin['note'])) { ?>
                                        <p class="goal-recent-note"><?= h($checkin['note']) ?></p>
                                    <?php } ?>
                                </li>
                            <?php } ?>
                        </ul>
                    <?php } ?>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
