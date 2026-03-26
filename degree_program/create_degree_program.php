<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$department_id = (int) ($_POST['department_id'] ?? 0);
$degree_program_name = trim($_POST['degree_program_name'] ?? '');
$degree_program_code = trim($_POST['degree_program_code'] ?? '');

if ($department_id <= 0 || $degree_program_name === '' || $degree_program_code === '') {
    echo json_encode(["status" => "error", "message" => "All fields are required."]);
    exit;
}

$check = $conn->prepare("SELECT id FROM degree_programs WHERE (department_id = ? AND degree_program_name = ?) OR degree_program_code = ?");
$check->bind_param("iss", $department_id, $degree_program_name, $degree_program_code);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Degree program name in this department or degree code already exists."]);
    exit;
}
$check->close();

$stmt = $conn->prepare("INSERT INTO degree_programs (department_id, degree_program_name, degree_program_code) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $department_id, $degree_program_name, $degree_program_code);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Degree program created successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to create degree program."]);
}

$stmt->close();
$conn->close();
?>