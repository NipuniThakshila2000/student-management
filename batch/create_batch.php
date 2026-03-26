<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$degree_program_id = (int) ($_POST['degree_program_id'] ?? 0);
$batch_name = trim($_POST['batch_name'] ?? '');

if ($degree_program_id <= 0 || $batch_name === '') {
    echo json_encode(["status" => "error", "message" => "All fields are required."]);
    exit;
}

$check = $conn->prepare("SELECT id FROM batches WHERE degree_program_id = ? AND batch_name = ?");
$check->bind_param("is", $degree_program_id, $batch_name);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Batch already exists in this degree program."]);
    exit;
}
$check->close();

$stmt = $conn->prepare("INSERT INTO batches (degree_program_id, batch_name) VALUES (?, ?)");
$stmt->bind_param("is", $degree_program_id, $batch_name);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Batch created successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to create batch."]);
}

$stmt->close();
$conn->close();
?>