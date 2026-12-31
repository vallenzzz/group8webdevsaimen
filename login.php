
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.html");
    exit;
}

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "calmcampus";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . htmlspecialchars($conn->connect_error));
}
$conn->set_charset("utf8mb4");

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

    header("Location: journal_list.html");
    exit;
}

header("Location: login.html?error=1");
exit;
?>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.html");
    exit;
}

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "calmcampus";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . htmlspecialchars($conn->connect_error));
}
$conn->set_charset("utf8mb4");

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

    header("Location: journal_list.html");
    exit;
}

header("Location: login.html?error=1");
exit;
?>
