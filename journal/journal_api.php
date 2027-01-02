
<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['full_name'] = "Aishah Nabilah";
    $_SESSION['matric_no'] = "CA24039";
    $_SESSION['role'] = "student";
}

ini_set("display_errors", "0");
header("Content-Type: application/json; charset=utf-8");

function send_json(int $status, array $payload): void {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

$dbCandidates = [
    __DIR__ . "/db.php",
    __DIR__ . "/../db.php",
    __DIR__ . "/database.php",
    __DIR__ . "/../database.php",
];
$dbLoaded = false;
foreach ($dbCandidates as $dbFile) {
    if (is_file($dbFile)) {
        require_once $dbFile;
        $dbLoaded = true;
        break;
    }
}

if (!$dbLoaded || !isset($conn) || !($conn instanceof mysqli)) {
    send_json(500, ["ok" => false, "error" => "Database connection file not found or invalid."]);
}

$conn->set_charset("utf8mb4");

$user_id = (int) ($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
if ($user_id <= 0) {
    send_json(401, ["ok" => false, "error" => "Unauthorized. Please log in first."]);
}

$action = $_GET['action'] ?? 'list';
$allowed_moods = ['Calm', 'Happy', 'Stressed', 'Anxious', 'Tired'];

if ($action === 'me') {
    send_json(200, [
        "ok" => true,
        "user" => [
            "full_name" => $_SESSION['full_name'] ?? 'Student',
            "matric_no" => $_SESSION['matric_no'] ?? '',
            "role" => $_SESSION['role'] ?? 'student'
        ]
    ]);
}

if ($action === 'list') {
    $search = trim($_GET['search'] ?? '');
    $mood = $_GET['mood'] ?? 'All';
    $sort = $_GET['sort'] ?? 'newest';
    if (!in_array($mood, array_merge(['All'], $allowed_moods), true)) {
        $mood = 'All';
    }

    $order = "entry_date DESC, journal_id DESC";
    if ($sort === 'oldest') {
        $order = "entry_date ASC, journal_id ASC";
    } elseif ($sort === 'energy') {
        $order = "energy_level DESC, entry_date DESC";
    }

    $like = "%" . $search . "%";
    $sql = "SELECT journal_id, title, entry_date, mood, energy_level, content
            FROM daily_journals
            WHERE user_id = ? AND (title LIKE ? OR content LIKE ?)";
    $params = [$user_id, $like, $like];
    $types = "iss";

    if ($mood !== 'All') {
        $sql .= " AND mood = ?";
        $params[] = $mood;
        $types .= "s";
    }
    $sql .= " ORDER BY " . $order;

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        send_json(500, ["ok" => false, "error" => $conn->error]);
    }
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        send_json(500, ["ok" => false, "error" => $err]);
    }
    $entries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $kpi = $conn->prepare("SELECT COUNT(*) AS total, AVG(energy_level) AS avg_e FROM daily_journals WHERE user_id = ?");
    if (!$kpi) {
        send_json(500, ["ok" => false, "error" => $conn->error]);
    }
    $kpi->bind_param("i", $user_id);
    $kpi->execute();
    $krow = $kpi->get_result()->fetch_assoc();
    $kpi->close();

    $mq = $conn->prepare("SELECT mood FROM daily_journals WHERE user_id = ? GROUP BY mood ORDER BY COUNT(*) DESC LIMIT 1");
    if (!$mq) {
        send_json(500, ["ok" => false, "error" => $conn->error]);
    }
    $mq->bind_param("i", $user_id);
    $mq->execute();
    $mrow = $mq->get_result()->fetch_assoc();
    $mq->close();

    $total = (int) ($krow['total'] ?? 0);
    send_json(200, [
        "ok" => true,
        "kpi" => [
            "total" => $total,
            "avg_energy" => $total > 0 ? number_format((float) $krow['avg_e'], 1) : "0.0",
            "top_mood" => $mrow['mood'] ?? "-"
        ],
        "entries" => $entries
    ]);
}

if ($action === 'get') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        send_json(400, ["ok" => false, "error" => "Invalid journal id."]);
    }
    $stmt = $conn->prepare("SELECT journal_id, title, entry_date, mood, energy_level, content FROM daily_journals WHERE journal_id = ? AND user_id = ?");
    if (!$stmt) {
        send_json(500, ["ok" => false, "error" => $conn->error]);
    }
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $entry = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    send_json(200, ["ok" => (bool) $entry, "entry" => $entry]);
}

$rawInput = file_get_contents("php://input");
$input = json_decode($rawInput, true);
if (!is_array($input)) {
    $input = $_POST;
}

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($input['title'] ?? '');
    $entry_date = trim($input['entry_date'] ?? '');
    $mood = $input['mood'] ?? 'Calm';
    $energy = (int) ($input['energy_level'] ?? 3);
    $content = trim($input['content'] ?? '');

    $dateValid = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $entry_date);
    if (strlen($title) < 3 || !$dateValid || !in_array($mood, $allowed_moods, true) || $energy < 1 || $energy > 5 || $content === '') {
        send_json(400, ["ok" => false, "error" => "Invalid input."]);
    }

    $stmt = $conn->prepare("INSERT INTO daily_journals (user_id, title, entry_date, mood, energy_level, content) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        send_json(500, ["ok" => false, "error" => $conn->error]);
    }
    $stmt->bind_param("isssis", $user_id, $title, $entry_date, $mood, $energy, $content);
    $ok = $stmt->execute();
    $insert_id = $stmt->insert_id;
    $error = $stmt->error;
    $stmt->close();

    send_json($ok ? 200 : 500, [
        "ok" => $ok,
        "journal_id" => $insert_id,
        "error" => $ok ? null : $error
    ]);
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($input['journal_id'] ?? 0);
    $title = trim($input['title'] ?? '');
    $entry_date = trim($input['entry_date'] ?? '');
    $mood = $input['mood'] ?? 'Calm';
    $energy = (int) ($input['energy_level'] ?? 3);
    $content = trim($input['content'] ?? '');

    $dateValid = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $entry_date);
    if ($id <= 0 || strlen($title) < 3 || !$dateValid || !in_array($mood, $allowed_moods, true) || $energy < 1 || $energy > 5 || $content === '') {
        send_json(400, ["ok" => false, "error" => "Invalid input."]);
    }

    $stmt = $conn->prepare("UPDATE daily_journals SET title = ?, entry_date = ?, mood = ?, energy_level = ?, content = ? WHERE journal_id = ? AND user_id = ?");
    if (!$stmt) {
        send_json(500, ["ok" => false, "error" => $conn->error]);
    }
    $stmt->bind_param("sssisii", $title, $entry_date, $mood, $energy, $content, $id, $user_id);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;
    $error = $stmt->error;
    $stmt->close();

    send_json($ok ? 200 : 500, [
        "ok" => $ok && $affected > 0,
        "affected_rows" => $affected,
        "error" => !$ok ? $error : ($affected === 0 ? "No matching row updated for this user." : null)
    ]);
}

if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($input['journal_id'] ?? 0);
    if ($id <= 0) {
        send_json(400, ["ok" => false, "error" => "Invalid journal_id."]);
    }

    $stmt = $conn->prepare("DELETE FROM daily_journals WHERE journal_id = ? AND user_id = ?");
    if (!$stmt) {
        send_json(500, ["ok" => false, "error" => $conn->error]);
    }
    $stmt->bind_param("ii", $id, $user_id);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;
    $error = $stmt->error;
    $stmt->close();

    send_json($ok ? 200 : 500, [
        "ok" => $ok && $affected > 0,
        "affected_rows" => $affected,
        "error" => !$ok ? $error : ($affected === 0 ? "No matching row deleted for this user." : null)
    ]);
}

send_json(400, ["ok" => false, "error" => "Unknown action"]);
