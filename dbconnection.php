<?php
<<<<<<< HEAD
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Database connection parameters (SEMUA)
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "calmcampus";
$database_error = null;

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_errno) {
    $database_error = $conn->connect_error;
} else {
    mysqli_set_charset($conn, 'utf8mb4');

    //This one part azad
    $goalsTable = "CREATE TABLE IF NOT EXISTS goals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        goal_title VARCHAR(100) NOT NULL,
        category VARCHAR(20) NOT NULL,
        target VARCHAR(20) NOT NULL,
        frequency VARCHAR(20) NOT NULL,
        start_date DATE NOT NULL,
        target_date DATE NULL,
        why_matters VARCHAR(100) NULL
    )";

    if (!mysqli_query($conn, $goalsTable)) {
        $database_error = mysqli_error($conn);
    } else {
        $nullableColumns = [
            'target_date' => 'DATE NULL',
            'why_matters' => 'VARCHAR(100) NULL'
        ];
        foreach ($nullableColumns as $columnName => $definition) {
            $columnResult = mysqli_query($conn, "SHOW COLUMNS FROM goals LIKE '$columnName'");
            if (!$columnResult) {
                $database_error = mysqli_error($conn);
                break;
            }
            $column = mysqli_fetch_assoc($columnResult);
            mysqli_free_result($columnResult);
            if (!$column) {
                $database_error = 'The goals table is missing the ' . $columnName . ' column.';
                break;
            }
            if ($column['Null'] !== 'YES' && !mysqli_query($conn, "ALTER TABLE goals MODIFY $columnName $definition")) {
                $database_error = mysqli_error($conn);
                break;
            }
        }

        if ($database_error === null) {
            $checkinsTable = "CREATE TABLE IF NOT EXISTS goal_checkins (
                id INT AUTO_INCREMENT PRIMARY KEY,
                goal_id INT NOT NULL,
                checkin_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                what_u_did ENUM('Done', 'Partly done', 'Skipped') NOT NULL,
                minutes SMALLINT UNSIGNED NOT NULL,
                mood TINYINT UNSIGNED NULL,
                note VARCHAR(100) NULL,
                INDEX goal_checkins_goal_date (goal_id, checkin_date),
                CONSTRAINT goal_checkins_goal_fk FOREIGN KEY (goal_id)
                    REFERENCES goals(id) ON DELETE CASCADE
            )";

            if (!mysqli_query($conn, $checkinsTable)) {
                $database_error = mysqli_error($conn);
            }
        }
    }
}

// Demo session fallback until connected to team login.php
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['full_name'] = "Aishah Nabilah";
    $_SESSION['matric_no'] = "CA24039";
    $_SESSION['role'] = "student";
}
?>
=======
$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "calmcampus";

$database_error = null;
$conn = mysqli_connect($db_server, $db_user, $db_pass, $db_name);

if (!$conn) {
    $database_error = mysqli_connect_error();
} elseif (!mysqli_set_charset($conn, "utf8mb4")) {
    $database_error = mysqli_error($conn);
    mysqli_close($conn);
    $conn = null;
}
>>>>>>> 9729657e923dbfc71b6f42f813bbe2a7a1801278
