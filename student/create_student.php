<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access."
    ]);
    exit;
}

$full_name = trim($_POST['full_name'] ?? '');
$index_no = trim($_POST['index_no'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');
$password = $_POST['password'] ?? '';

if ($full_name === '' || $index_no === '' || $email === '' || $address === '' || $password === '') {
    echo json_encode([
        "status" => "error",
        "message" => "All fields are required."
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        "status" => "error",
        "message" => "Please enter a valid email address."
    ]);
    exit;
}

$check = $conn->prepare("SELECT id FROM users WHERE email = ? OR index_no = ?");
$check->bind_param("ss", $email, $index_no);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Email or index number already exists."
    ]);
    exit;
}
$check->close();

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$role = 'student';
$status = 'active';
$name = $full_name;

$stmt = $conn->prepare("INSERT INTO users (full_name, index_no, email, address, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssss", $full_name, $index_no, $email, $address, $hashedPassword, $role, $status);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Student created successfully."
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to create student."
    ]);
}

$stmt->close();
$conn->close();
?>