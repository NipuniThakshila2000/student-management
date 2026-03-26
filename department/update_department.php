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

$department_id = intval($_POST['department_id'] ?? 0);
$department_name = trim($_POST['department_name'] ?? '');
$department_code = trim($_POST['department_code'] ?? '');

if ($department_id <= 0 || $department_name === '' || $department_code === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Valid department name and code are required."
    ]);
    exit;
}

$check = $conn->prepare("SELECT id FROM departments WHERE (department_name = ? OR department_code = ?) AND id != ?");
$check->bind_param("ssi", $department_name, $department_code, $department_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Another department with this name or code already exists."
    ]);
    exit;
}
$check->close();

$stmt = $conn->prepare("UPDATE departments SET department_name = ?, department_code = ? WHERE id = ?");
$stmt->bind_param("ssi", $department_name, $department_code, $department_id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Department updated successfully."
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to update department."
    ]);
}

$stmt->close();
$conn->close();
?>