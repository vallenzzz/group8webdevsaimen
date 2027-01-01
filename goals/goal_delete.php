<?php
function respondJson(array $payload, int $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respondJson(['error' => 'Only POST requests are allowed.'], 405);
}

$rawGoalId = $_POST['goal_id'] ?? null;
$goalId = is_scalar($rawGoalId) ? filter_var($rawGoalId, FILTER_VALIDATE_INT) : false;
if (!$goalId || $goalId < 1) {
    respondJson(['error' => 'A valid goal ID is required.'], 400);
}

require_once __DIR__ . '/../database.php';

if (!mysqli_begin_transaction($conn)) {
    $error = mysqli_error($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to start goal deletion: ' . $error], 500);
}

$checkinStatement = mysqli_prepare($conn, 'DELETE FROM goal_checkins WHERE goal_id = ?');
if (!$checkinStatement) {
    $error = mysqli_error($conn);
    mysqli_rollback($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to prepare goal check-in deletion: ' . $error], 500);
}
mysqli_stmt_bind_param($checkinStatement, 'i', $goalId);
if (!mysqli_stmt_execute($checkinStatement)) {
    $error = mysqli_stmt_error($checkinStatement);
    mysqli_stmt_close($checkinStatement);
    mysqli_rollback($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to delete goal check-ins: ' . $error], 500);
}
mysqli_stmt_close($checkinStatement);

$goalStatement = mysqli_prepare($conn, 'DELETE FROM goals WHERE id = ?');
if (!$goalStatement) {
    $error = mysqli_error($conn);
    mysqli_rollback($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to prepare goal deletion: ' . $error], 500);
}
mysqli_stmt_bind_param($goalStatement, 'i', $goalId);
if (!mysqli_stmt_execute($goalStatement)) {
    $error = mysqli_stmt_error($goalStatement);
    mysqli_stmt_close($goalStatement);
    mysqli_rollback($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to delete the goal: ' . $error], 500);
}

$deleted = mysqli_stmt_affected_rows($goalStatement) === 1;
mysqli_stmt_close($goalStatement);
if (!$deleted) {
    mysqli_rollback($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Goal not found.'], 404);
}

if (!mysqli_commit($conn)) {
    $error = mysqli_error($conn);
    mysqli_rollback($conn);
    mysqli_close($conn);
    respondJson(['error' => 'Unable to finish goal deletion: ' . $error], 500);
}

mysqli_close($conn);
respondJson(['deleted' => true]);
