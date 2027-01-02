<?php
// Adriana
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Connect to database in parent folder
require_once __DIR__ . '/../database.php';

$action = $_REQUEST['action'] ?? ($_SERVER['REQUEST_METHOD'] === 'POST' ? 'create' : 'list');

// Check user login
if (empty($_SESSION['user_id'])) {
    if ($action === 'list') {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'not_logged_in']);
    } else {
        header('Location: ../login.html');
    }
    exit;
}

$userId = (int) $_SESSION['user_id'];

// ================= 1. CREATE NEW BOOKING (POST) =================
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $counsellor = trim($_POST['counsellor_name'] ?? '');
    $date       = trim($_POST['session_date'] ?? '');
    $time       = trim($_POST['session_time'] ?? '');
    $mode       = trim($_POST['session_mode'] ?? '');
    $reason     = trim($_POST['reason'] ?? '');

      $allowed = ['Mr. Rizqin', 'Mrs. Adlena', 'Mrs. Dayang'];
    $modes   = ['In person', 'Video call'];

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
        header('Location: book_view.html?error=1');
        exit;
    }

    // Insert booking into database
    $sql = "INSERT INTO counselling_bookings
            (user_id, counsellor_name, session_date, session_time,
             session_mode, reason, status)
            VALUES (?, ?, ?, ?, ?, ?, 'Pending')";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        exit('Unable to prepare booking request.');
    }

    $stmt->bind_param('isssss', $userId, $counsellor, $date, $time, $mode, $reason);

    if ($stmt->execute()) {
        $stmt->close();
        header('Location: book_view.html?success=1');
        exit;
    } else {
        $stmt->close();
        http_response_code(500);
        exit('Unable to save booking. Please check the database table counselling_bookings.');
    }
}

// ================= 2. RETRIEVE USER BOOKINGS (GET JSON) =================
if ($action === 'list') {
    header('Content-Type: application/json');

    $stmt = $conn->prepare(
        'SELECT counsellor_name, session_date, session_time,
                session_mode, reason, status, created_at
         FROM counselling_bookings
         WHERE user_id = ?
         ORDER BY created_at DESC'
    );

    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['error' => 'database_error']);
        exit;
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    echo json_encode(['bookings' => $rows]);
    exit;
}

// Fallback if accessed incorrectly
header('Location: book.html');
exit;
?>
