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

$student_id = (int) ($_POST['student_id'] ?? 0);
$full_name = trim($_POST['full_name'] ?? '');
$index_no = trim($_POST['index_no'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');
$status = trim($_POST['status'] ?? '');
$password = $_POST['password'] ?? '';

if ($student_id <= 0 || $full_name === '' || $index_no === '' || $email === '' || $address === '' || $status === '') {
    echo json_encode([
        "status" => "error",
        "message" => "All required fields must be filled."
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

$check = $conn->prepare("SELECT id FROM users WHERE role = 'student' AND (email = ? OR index_no = ?) AND id != ?");
$check->bind_param("ssi", $email, $index_no, $student_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Another student with this email or index number already exists."
    ]);
    exit;
}
$check->close();

$name = $full_name;

if ($password !== '') {
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, index_no = ?, email = ?, address = ?, password = ?, status = ? WHERE id = ? AND role = 'student'");
    $stmt->bind_param("ssssssi", $full_name, $index_no, $email, $address, $hashedPassword, $status, $student_id);
} else {
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, index_no = ?, email = ?, address = ?, status = ? WHERE id = ? AND role = 'student'");
    $stmt->bind_param("sssssi", $full_name, $index_no, $email, $address, $status, $student_id);
}

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Student updated successfully."
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to update student."
    ]);
}

$stmt->close();
$conn->close();
?>