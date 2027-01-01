<?php
session_start();
require_once __DIR__ . '/../database.php';

if (!isset($_SESSION['user_id'])) {
    if (isset($_GET['action']) && ($_GET['action'] == 'list' || $_GET['action'] == 'single')) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'not_logged_in']);
    } else {
        header("Location: ../auth/login.html");
    }
    exit();
}

$user_id = $_SESSION['user_id'];
$student_name = $_SESSION['full_name'];
$action = $_REQUEST['action'] ?? 'list';

// ================= 1. GET ALL POSTS =================
if ($action == 'list') {
    header('Content-Type: application/json');
    $feed = $_GET['feed'] ?? 'home';
    $category = $_GET['category'] ?? 'All';

    if ($feed == 'mine') {
        $stmt = $conn->prepare("SELECT * FROM forum_posts WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $user_id);
    } elseif ($feed == 'popular') {
        $stmt = $conn->prepare("SELECT * FROM forum_posts ORDER BY support_count DESC, created_at DESC");
    } elseif ($category != 'All') {
        $stmt = $conn->prepare("SELECT * FROM forum_posts WHERE category = ? ORDER BY created_at DESC");
        $stmt->bind_param("s", $category);
    } else {
        $stmt = $conn->prepare("SELECT * FROM forum_posts ORDER BY created_at DESC");
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $posts = [];

    while ($row = $result->fetch_assoc()) {
        $pid = $row['post_id'];
        $rep_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM forum_replies WHERE post_id = $pid"))['total'];
        $hug_check = mysqli_query($conn, "SELECT hug_id FROM forum_hugs WHERE post_id = $pid AND user_id = $user_id");

        $posts[] = [
            'post_id' => $row['post_id'],
            'author_name' => htmlspecialchars($row['author_name']),
            'category' => htmlspecialchars($row['category']),
            'title' => htmlspecialchars($row['title']),
            'content' => nl2br(htmlspecialchars($row['content'])),
            'support_count' => $row['support_count'],
            'view_count' => $row['view_count'] ?? 0,
            'reply_count' => $rep_count,
            'has_hugged' => (mysqli_num_rows($hug_check) > 0),
            'created_at' => date("d M Y, h:i A", strtotime($row['created_at'])),
            'is_owner' => ($row['user_id'] == $user_id)
        ];
    }

    echo json_encode(['posts' => $posts]);
    exit();
}

// ================= 2. GET SINGLE POST + INCREMENT VIEWS =================
if ($action == 'single') {
    header('Content-Type: application/json');
    $post_id = intval($_GET['id'] ?? 0);

    $view_stmt = $conn->prepare("UPDATE forum_posts SET view_count = view_count + 1 WHERE post_id = ?");
    $view_stmt->bind_param("i", $post_id);
    $view_stmt->execute();

    $stmt = $conn->prepare("SELECT * FROM forum_posts WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $post = $stmt->get_result()->fetch_assoc();

    if (!$post) {
        echo json_encode(['error' => 'not_found']);
        exit();
    }

    $hug_check = mysqli_query($conn, "SELECT hug_id FROM forum_hugs WHERE post_id = $post_id AND user_id = $user_id");

    $rep_stmt = $conn->prepare("SELECT author_name, reply_text, created_at FROM forum_replies WHERE post_id = ? ORDER BY created_at ASC");
    $rep_stmt->bind_param("i", $post_id);
    $rep_stmt->execute();
    $rep_res = $rep_stmt->get_result();

    $replies = [];
    while ($rep = $rep_res->fetch_assoc()) {
        $replies[] = [
            'author_name' => htmlspecialchars($rep['author_name']),
            'reply_text' => nl2br(htmlspecialchars($rep['reply_text'])),
            'created_at' => date("d M Y, h:i A", strtotime($rep['created_at']))
        ];
    }

    echo json_encode([
        'post' => [
            'post_id' => $post['post_id'],
            'author_name' => htmlspecialchars($post['author_name']),
            'category' => htmlspecialchars($post['category']),
            'title' => htmlspecialchars($post['title']),
            'raw_title' => $post['title'],
            'content' => nl2br(htmlspecialchars($post['content'])),
            'raw_content' => $post['content'],
            'support_count' => $post['support_count'],
            'view_count' => $post['view_count'],
            'has_hugged' => (mysqli_num_rows($hug_check) > 0),
            'is_owner' => ($post['user_id'] == $user_id),
            'created_at' => date("d M Y, h:i A", strtotime($post['created_at'])),
            'replies' => $replies
        ]
    ]);
    exit();
}

// ================= 3. CREATE NEW POST (WITH VALIDATION) =================
if ($action == 'create_post' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author = isset($_POST['is_anonymous']) ? "Anonymous Student" : $student_name;

    if ($title === '' || $content === '' || strlen($title) > 200) {
        echo "<script>alert('Please enter a valid title and message.'); window.location='forum_create.html';</script>";
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO forum_posts (user_id, author_name, category, title, content) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $author, $category, $title, $content);
    $stmt->execute();

    echo "<script>alert('Your story has been posted!'); window.location='forum.html';</script>";
    exit();
}

// ================= 4. UPDATE / EDIT OWN POST (CRUD: UPDATE) =================
if ($action == 'update_post' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $post_id = intval($_POST['post_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '' || $content === '' || strlen($title) > 200) {
        echo "<script>alert('Title and message cannot be empty!'); window.location='forum_view.html?id=$post_id';</script>";
        exit();
    }

    $stmt = $conn->prepare("UPDATE forum_posts SET category = ?, title = ?, content = ? WHERE post_id = ? AND user_id = ?");
    $stmt->bind_param("sssii", $category, $title, $content, $post_id, $user_id);
    $stmt->execute();

    echo "<script>alert('Post updated successfully!'); window.location='forum_view.html?id=$post_id';</script>";
    exit();
}

// ================= 5. SUBMIT REPLY (WITH VALIDATION) =================
if ($action == 'reply' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $post_id = intval($_POST['post_id'] ?? 0);
    $reply_text = trim($_POST['reply_text'] ?? '');
    $author = isset($_POST['anon_reply']) ? "Anonymous Student" : $student_name;

    if ($reply_text === '') {
        echo "<script>alert('Reply cannot be empty!'); window.location='forum_view.html?id=$post_id';</script>";
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO forum_replies (post_id, author_name, reply_text) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $post_id, $author, $reply_text);
    $stmt->execute();

    header("Location: forum_view.html?id=$post_id");
    exit();
}

// ================= 6. TOGGLE HUG =================
if ($action == 'support') {
    $post_id = intval($_GET['id'] ?? 0);

    $check = $conn->prepare("SELECT hug_id FROM forum_hugs WHERE post_id = ? AND user_id = ?");
    $check->bind_param("ii", $post_id, $user_id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        $del = $conn->prepare("DELETE FROM forum_hugs WHERE post_id = ? AND user_id = ?");
        $del->bind_param("ii", $post_id, $user_id);
        $del->execute();

        $upd = $conn->prepare("UPDATE forum_posts SET support_count = GREATEST(support_count - 1, 0) WHERE post_id = ?");
        $upd->bind_param("i", $post_id);
        $upd->execute();
    } else {
        $ins = $conn->prepare("INSERT INTO forum_hugs (post_id, user_id) VALUES (?, ?)");
        $ins->bind_param("ii", $post_id, $user_id);
        $ins->execute();

        $upd = $conn->prepare("UPDATE forum_posts SET support_count = support_count + 1 WHERE post_id = ?");
        $upd->bind_param("i", $post_id);
        $upd->execute();
    }

    if (isset($_GET['from']) && $_GET['from'] == 'view') {
        header("Location: forum_view.html?id=$post_id");
    } else {
        header("Location: forum.html");
    }
    exit();
}

// ================= 7. DELETE OWN POST =================
if ($action == 'delete') {
    $post_id = intval($_GET['id'] ?? 0);

    $del_post = $conn->prepare("DELETE FROM forum_posts WHERE post_id = ? AND user_id = ?");
    $del_post->bind_param("ii", $post_id, $user_id);
    $del_post->execute();

    if ($del_post->affected_rows > 0) {
        $del_rep = $conn->prepare("DELETE FROM forum_replies WHERE post_id = ?");
        $del_rep->bind_param("i", $post_id);
        $del_rep->execute();

        $del_hug = $conn->prepare("DELETE FROM forum_hugs WHERE post_id = ?");
        $del_hug->bind_param("i", $post_id);
        $del_hug->execute();
    }

    echo "<script>alert('Post deleted.'); window.location='forum.html';</script>";
    exit();
}
?>
