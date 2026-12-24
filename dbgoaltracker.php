<?php
function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$errors = [];
$saved = false;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $errors[] = 'Submit the add-goal form to save a goal.';
} else {
    $goalTitle = trim($_POST['goal_title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $target = trim($_POST['target'] ?? '');
    $frequency = trim($_POST['how_often'] ?? '');
    $startDate = trim($_POST['start_date'] ?? '');
    $targetDate = trim($_POST['target_date'] ?? '');
    $whyMatters = trim($_POST['why_matters'] ?? '');

    if ($goalTitle === '' || $category === '' || $target === '' || $frequency === '' || $startDate === '') {
        $errors[] = 'Please complete all required fields.';
    }

    $validStartDate = DateTime::createFromFormat('!Y-m-d', $startDate);
    if (!$validStartDate || $validStartDate->format('Y-m-d') !== $startDate) {
        $errors[] = 'Enter a valid start date.';
    }

    if ($targetDate !== '') {
        $validTargetDate = DateTime::createFromFormat('!Y-m-d', $targetDate);
        if (!$validTargetDate || $validTargetDate->format('Y-m-d') !== $targetDate) {
            $errors[] = 'Enter a valid target date.';
        } elseif ($validStartDate && $targetDate < $startDate) {
            $errors[] = 'Target date must be on or after the start date.';
        }
    } else {
        $targetDate = null;
    }

    if (strlen($goalTitle) > 50 || strlen($category) > 20 || strlen($target) > 20 || strlen($frequency) > 20 || strlen($whyMatters) > 100) {
        $errors[] = 'One or more fields exceed the allowed length.';
    }

    if (!$errors) {
        require_once __DIR__ . '/database.php';
        $connection = $conn;
        if (!$connection || $database_error !== null) {
            $errors[] = 'Unable to connect to the goal database: ' . ($database_error ?? 'Database connection failed.');
        } else {
            $statement = mysqli_prepare(
                $connection,
                'INSERT INTO goals (goal_title, category, target, frequency, start_date, target_date, why_matters)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            if (!$statement) {
                $errors[] = 'Unable to prepare the goal for saving: ' . mysqli_error($connection);
            } else {
                mysqli_stmt_bind_param($statement, 'sssssss', $goalTitle, $category, $target, $frequency, $startDate, $targetDate, $whyMatters);
                if (!mysqli_stmt_execute($statement)) {
                    $errors[] = 'Unable to save the goal: ' . mysqli_stmt_error($statement);
                } else {
                    $saved = true;
                }
                mysqli_stmt_close($statement);
            }
            mysqli_close($connection);
            $conn = null;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $saved ? 'Goal saved' : 'Unable to save goal' ?></title>
    <link rel="stylesheet" href="cssgoaltracker.css">
</head>
<body>
    <header class="site-header">
        <a class="site-name" href="mygoals.php">[Site name]</a>
        <nav class="site-nav" aria-label="Main navigation">
            <a href="mygoals.php">My goals</a>
            <a href="newgoal.html">Add a goal</a>
        </nav>
    </header>
    <main class="page form-page">
        <section class="form-card result-card">
            <?php if ($saved) { ?>
                <h1>Goal saved</h1>
                <p>Your goal has been added.</p>
                <a class="button button-primary" href="mygoals.php">View my goals</a>
                <a class="button button-secondary" href="newgoal.html">Add another goal</a>
            <?php } else { ?>
                <h1>Goal not saved</h1>
                <?php foreach ($errors as $error) { ?>
                    <p class="error-message"><?= h($error) ?></p>
                <?php } ?>
                <a class="button button-primary" href="newgoal.html">Back to the form</a>
            <?php } ?>
        </section>
    </main>
</body>
</html>
