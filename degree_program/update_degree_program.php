<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$degree_program_id = (int) ($_POST['degree_program_id'] ?? 0);
$department_id = (int) ($_POST['department_id'] ?? 0);
$degree_program_name = trim($_POST['degree_program_name'] ?? '');
$degree_program_code = trim($_POST['degree_program_code'] ?? '');

if ($degree_program_id <= 0 || $department_id <= 0 || $degree_program_name === '' || $degree_program_code === '') {
    echo json_encode(["status" => "error", "message" => "Valid data is required."]);
    exit;
}

$check = $conn->prepare("SELECT id FROM degree_programs WHERE ((department_id = ? AND degree_program_name = ?) OR degree_program_code = ?) AND id != ?");
$check->bind_param("issi", $department_id, $degree_program_name, $degree_program_code, $degree_program_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Another degree program with this name or code already exists."]);
    exit;
}
$check->close();

$stmt = $conn->prepare("UPDATE degree_programs SET degree_program_name = ?, degree_program_code = ? WHERE id = ?");
$stmt->bind_param("ssi", $degree_program_name, $degree_program_code, $degree_program_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Degree program updated successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to update degree program."]);
}

$stmt->close();
$conn->close();
?>