//Adriana
<?php

// Connect to database
require_once __DIR__ . '/database.php';


// Check user login
if (empty($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}


// Allow POST request only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: support.html');
    exit;
}


// Get form data
$userId = (int) $_SESSION['user_id'];

$counsellor = trim($_POST['counsellor_name'] ?? '');
$date       = trim($_POST['session_date'] ?? '');
$time       = trim($_POST['session_time'] ?? '');
$mode       = trim($_POST['session_mode'] ?? '');
$reason     = trim($_POST['reason'] ?? '');


// Allowed counsellors and session modes
$allowed = [
    'Elena Ruiz',
    'Jordan Lee',
    'Maya Patel'
];

$modes = [
    'In person',
    'Video call'
];


// Validate preferred date
$dt = DateTime::createFromFormat('Y-m-d', $date);

$validDate = (
    $dt &&
    $dt->format('Y-m-d') === $date &&
    $date >= date('Y-m-d')
);


// Validate booking information
if (
    !in_array($counsellor, $allowed, true) ||
    !$validDate ||
    !preg_match('/^(09|10|11|14|15|16):00$/', $time) ||
    !in_array($mode, $modes, true) ||
    strlen($reason) > 1000
) {
    header('Location: booking.html?error=1');
    exit;
}


// Insert booking into database
$sql = "INSERT INTO counselling_bookings
        (user_id, counsellor_name, session_date, session_time,
         session_mode, reason, status)
        VALUES (?, ?, ?, ?, ?, ?, 'Pending')";

$stmt = $conn->prepare($sql);


// Check SQL preparation
if (!$stmt) {
    http_response_code(500);
    exit('Unable to prepare booking request.');
}


// Bind form data
$stmt->bind_param(
    'isssss',
    $userId,
    $counsellor,
    $date,
    $time,
    $mode,
    $reason
);


// Execute booking request
if ($stmt->execute()) {

    // Redirect after successful booking
    header('Location: my-bookings.php?success=1');
    exit;

} else {

    // Display error if booking cannot be saved
    http_response_code(500);

    echo 'Unable to save booking. Please check the database table counselling_bookings.';

}


// Close statement
$stmt->close();

?>
