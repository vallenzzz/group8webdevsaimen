<?php
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'equipment_db';

$connection = mysqli_connect($host, $user, $password, $database);

if (!$connection) {
    die("Connection failed: " . mysqli_connect_error());
}

$student_name = $_POST['student_name'];
$matric_no = $_POST['matric_no'];
$equipment_code = $_POST['equipment_code'];
$collection_date = $_POST['collection_date'];
$return_date = $_POST['return_date'];
$collection_point = $_POST['collection_point'];

validate_dates($collection_date, $return_date);
if (validate_dates($collection_date, $return_date)) {
    echo "Dates are valid.";
} else {
    echo "Invalid dates. Collection date must be before return date.";
    exit;
}

if (empty($student_name) || empty($matric_no) || empty($equipment_code) || empty($collection_date) || empty($return_date) || empty($collection_point)) {
    echo "All fields are required.";
    exit;
}

$stmt = $connection->prepare("INSERT INTO loans (student_name, matric_no, equipment_code, collection_date, return_date, collection_point) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssss", $student_name, $matric_no, $equipment_code, $collection_date, $return_date, $collection_point);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "Loan request submitted successfully.";
} else {
    echo "Error: " . $stmt->error;
}

$connection ->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Submit Loan</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h1>Submit Loan Request</h1>
    <p>Loan request submitted successfully.</p>
    <button><a href="MainPage.html">Return to Main Page</a></button>
    <button><a href="view_loans.php">View All Loans</a></button>
    <button><a href="Loan.html">Submit Another Loan Request</a></button>
</body>
</html>