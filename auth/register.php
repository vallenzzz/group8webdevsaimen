<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.html');
    exit;
}

require_once __DIR__ . '/../database.php';

$fullName = trim($_POST['full_name'] ?? '');
$matricNo = strtoupper(trim($_POST['matric_no'] ?? ''));
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($fullName === '' || $matricNo === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($fullName) > 100 || strlen($matricNo) > 30 || strlen($email) > 150
    || strlen($password) < 8) {
    header('Location: register.html?error=invalid');
    exit;
}

if ($password !== $confirmPassword) {
    header('Location: register.html?error=mismatch');
    exit;
}

$check = $conn->prepare('SELECT user_id FROM users WHERE email = ? OR matric_no = ? LIMIT 1');
if (!$check) {
    http_response_code(500);
    exit('Unable to check account details. Please verify the users table.');
}
$check->bind_param('ss', $email, $matricNo);
$check->execute();
$exists = $check->get_result()->fetch_assoc();
$check->close();

if ($exists) {
    header('Location: register.html?error=exists');
    exit;
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$role = 'student';
$insert = $conn->prepare('INSERT INTO users (full_name, matric_no, email, password_hash, role) VALUES (?, ?, ?, ?, ?)');
if (!$insert) {
    http_response_code(500);
    exit('Unable to prepare registration. Please verify the users table structure.');
}
$insert->bind_param('sssss', $fullName, $matricNo, $email, $passwordHash, $role);

if ($insert->execute()) {
    $insert->close();
    header('Location: login.html?registered=1');
    exit;
}

$insert->close();
header('Location: register.html?error=failed');
exit;
?>

