<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access."
    ]);
    exit;
}

require_once '../config/db.php';

$department_name = trim($_POST['department_name'] ?? '');
$department_code = trim($_POST['department_code'] ?? '');

if ($department_name === '' || $department_code === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Department name and code are required."
    ]);
    exit;
}

$check = $conn->prepare("SELECT id FROM departments WHERE department_name = ? OR department_code = ?");
$check->bind_param("ss", $department_name, $department_code);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Department name or department code already exists."
    ]);
    exit;
}
$check->close();

$stmt = $conn->prepare("INSERT INTO departments (department_name, department_code) VALUES (?, ?)");
$stmt->bind_param("ss", $department_name, $department_code);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Department created successfully."
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to create department."
    ]);
}

$stmt->close();
$conn->close();
?>