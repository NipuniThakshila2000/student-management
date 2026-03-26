<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$batch_id = (int) ($_POST['batch_id'] ?? 0);

if ($batch_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid batch ID."]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM batches WHERE id = ?");
$stmt->bind_param("i", $batch_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Batch deleted successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to delete batch."]);
}

$stmt->close();
$conn->close();
?>