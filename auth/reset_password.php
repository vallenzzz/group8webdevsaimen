<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbCandidates = [
    __DIR__ . "/database.php",
    dirname(__DIR__) . "/database.php",
    dirname(__DIR__) . "/db.php",
];

$dbLoaded = false;
foreach ($dbCandidates as $candidate) {
    if (is_file($candidate)) {
        require_once $candidate;
        $dbLoaded = true;
        break;
    }
}

function send_json(int $status, array $payload): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($status);
        header("Content-Type: application/json; charset=utf-8");
    }
    echo json_encode($payload);
    exit;
}

set_exception_handler(function ($e) {
    send_json(500, [
        "ok" => false,
        "error" => "Server error: " . $e->getMessage(),
    ]);
});

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

if (!$dbLoaded || !isset($conn) || !($conn instanceof mysqli)) {
    send_json(500, ["ok" => false, "error" => "Database connection missing."]);
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!is_array($data) || empty($data)) {
    $data = $_POST;
}

$email = trim((string)($data["email"] ?? ""));
$newPassword = (string)($data["new_password"] ?? "");

if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($newPassword) < 6) {
    send_json(400, [
        "ok" => false,
        "error" => "Please enter a valid email and a password of at least 6 characters.",
    ]);
}

$stmt = $conn->prepare("SELECT user_id, full_name, matric_no, email, role FROM users WHERE email = ? LIMIT 1");
if (!$stmt) {
    send_json(500, ["ok" => false, "error" => "Prepare SELECT failed: " . $conn->error]);
}
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($uid, $fullName, $matricNo, $userEmail, $role);
$found = $stmt->fetch();
$stmt->close();

if (!$found) {
    send_json(404, ["ok" => false, "error" => "Email not found in users table."]);
}

$hash = password_hash($newPassword, PASSWORD_DEFAULT);
$uid = (int) $uid;

$upd = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
if (!$upd) {
    send_json(500, ["ok" => false, "error" => "Prepare UPDATE failed: " . $conn->error]);
}
$upd->bind_param("si", $hash, $uid);

if (!$upd->execute()) {
    $err = $upd->error;
    $upd->close();
    send_json(500, ["ok" => false, "error" => "Execute UPDATE failed: " . $err]);
}
$upd->close();

$_SESSION["user_id"] = $uid;
$_SESSION["full_name"] = $fullName ?? "Student";
$_SESSION["matric_no"] = $matricNo ?? "";
$_SESSION["email"] = $userEmail ?? $email;
$_SESSION["role"] = $role ?? "student";

$scriptDir = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? ""));
$projectBase = preg_replace("#/auth$#", "", $scriptDir);
$projectBase = rtrim($projectBase, "/");

$roleNormalized = strtolower(trim((string)($role ?? "student")));
$targetPath = ($roleNormalized === "admin")
    ? "/dashboard/admin_dashboard.html"
    : "/dashboard/user_dashboard.html";

$redirect = ($projectBase !== "" ? $projectBase : "") . $targetPath;

send_json(200, [
    "ok" => true,
    "redirect" => $redirect,
]);
