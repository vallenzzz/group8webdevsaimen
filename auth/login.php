<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.html");
    exit;
}

require_once __DIR__ . '/../database.php';

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header("Location: ../login.html?error=1");
    exit;
}

$stmt = $conn->prepare("SELECT user_id, full_name, matric_no, password_hash, role FROM users WHERE email = ? LIMIT 1");
if (!$stmt) {
    header("Location: ../login.html?error=1");
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$account = $result ? $result->fetch_assoc() : null;
$stmt->close();

if ($account && password_verify($password, $account['password_hash'])) {
    $role = strtolower(trim((string) ($account['role'] ?? 'student')));
    if (!in_array($role, ['admin', 'student'], true)) {
        $role = 'student';
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $account['user_id'];
    $_SESSION['full_name'] = $account['full_name'];
    $_SESSION['matric_no'] = $account['matric_no'];
    $_SESSION['email'] = $email;
    $_SESSION['role'] = $role;

    if ($role === 'admin') {
        header("Location: ../dashboard/admin_dashboard.html");
    } else {
        header("Location: ../dashboard/user_dashboard.html");
    }
    exit;
}

header("Location: ../login.html?error=1");
exit;
?>
