<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.html");
    exit;
}

require_once __DIR__ . '/../database.php';

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header("Location: login.html?error=1");
    exit;
}

$stmt = $conn->prepare("SELECT user_id, full_name, matric_no, password_hash, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($account && password_verify($password, $account['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $account['user_id'];
    $_SESSION['full_name'] = $account['full_name'];
    $_SESSION['matric_no'] = $account['matric_no'];
    $_SESSION['role'] = $account['role'];

    if ($account['role'] === 'admin') {
        header("Location: ../dashboard/adminhomepage.php");
    } else {
        header("Location: ../journal/journal_list.html");
    }
    exit;
}

header("Location: login.html?error=1");
exit;
?>
