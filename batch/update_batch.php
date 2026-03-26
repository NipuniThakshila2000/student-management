<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$batch_id = (int) ($_POST['batch_id'] ?? 0);
$degree_program_id = (int) ($_POST['degree_program_id'] ?? 0);
$batch_name = trim($_POST['batch_name'] ?? '');

if ($batch_id <= 0 || $degree_program_id <= 0 || $batch_name === '') {
    echo json_encode(["status" => "error", "message" => "Valid data is required."]);
    exit;
}

$check = $conn->prepare("SELECT id FROM batches WHERE degree_program_id = ? AND batch_name = ? AND id != ?");
$check->bind_param("isi", $degree_program_id, $batch_name, $batch_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Another batch with this name already exists in this degree program."]);
    exit;
}
$check->close();

$stmt = $conn->prepare("UPDATE batches SET batch_name = ? WHERE id = ?");
$stmt->bind_param("si", $batch_name, $batch_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Batch updated successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to update batch."]);
}

$stmt->close();
$conn->close();
?>