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
        require_once __DIR__ . '/../database.php';
        $statement = mysqli_prepare(
            $conn,
            'INSERT INTO goals (goal_title, category, target, frequency, start_date, target_date, why_matters)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        if (!$statement) {
            $errors[] = 'Unable to prepare the goal for saving: ' . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($statement, 'sssssss', $goalTitle, $category, $target, $frequency, $startDate, $targetDate, $whyMatters);
            if (!mysqli_stmt_execute($statement)) {
                $errors[] = 'Unable to save the goal: ' . mysqli_stmt_error($statement);
            } else {
                $saved = true;
            }
            mysqli_stmt_close($statement);
        }
        mysqli_close($conn);
        $conn = null;
    }
}

if ($saved) {
    header('Location: goals_add.html?saved=1');
} else {
    if (!$errors) {
        $errors[] = 'Submit the add-goal form to save a goal.';
    }
    header('Location: goals_add.html?' . http_build_query(['error' => implode("\n", $errors)]));
}
exit;
