<?php
ini_set("display_errors", "1");
error_reporting(E_ALL);

set_exception_handler(function ($e) {
    if (!headers_sent()) {
        http_response_code(500);
        header("Content-Type: text/plain; charset=utf-8");
    }
    echo "EXCEPTION: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine();
    exit;
});

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../database.php";

if (!isset($conn) || !($conn instanceof mysqli)) {
    ob_end_clean();
    http_response_code(500);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["ok" => false, "error" => "Database connection missing."]);
    exit;
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$email = trim($data["email"] ?? "");
$newPassword = $data["new_password"] ?? "";

if ($email === "" || strlen($newPassword) < 6) {
    ob_end_clean();
    http_response_code(400);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["ok" => false, "error" => "Please enter a valid email and a password of at least 6 characters."]);
    exit;
}

$stmt = $conn->prepare("SELECT user_id, full_name, matric_no, email, role FROM users WHERE email = ? LIMIT 1");
if (!$stmt) {
    ob_end_clean();
    http_response_code(500);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["ok" => false, "error" => "Prepare SELECT failed: " . $conn->error]);
    exit;
}
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($uid, $fullName, $matricNo, $userEmail, $role);
$found = $stmt->fetch();
$stmt->close();

if (!$found) {
    ob_end_clean();
    http_response_code(404);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["ok" => false, "error" => "Email not found in users table."]);
    exit;
}

$hash = password_hash($newPassword, PASSWORD_DEFAULT);
$uid = (int) $uid;

$upd = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
if (!$upd) {
    ob_end_clean();
    http_response_code(500);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["ok" => false, "error" => "Prepare UPDATE failed: " . $conn->error]);
    exit;
}
$upd->bind_param("si", $hash, $uid);

if (!$upd->execute()) {
    $err = $upd->error;
    $upd->close();
    ob_end_clean();
    http_response_code(500);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["ok" => false, "error" => "Execute UPDATE failed: " . $err]);
    exit;
}
$upd->close();

$_SESSION["user_id"] = $uid;
$_SESSION["full_name"] = $fullName ?? "Student";
$_SESSION["matric_no"] = $matricNo ?? "";
$_SESSION["email"] = $userEmail ?? $email;
$_SESSION["role"] = $role ?? "student";

ob_end_clean();
header("Content-Type: application/json; charset=utf-8");
echo json_encode(["ok" => true]);
