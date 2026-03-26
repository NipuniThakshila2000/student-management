<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$degree_program_id = (int) ($_POST['degree_program_id'] ?? 0);

if ($degree_program_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid degree program ID."]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM degree_programs WHERE id = ?");
$stmt->bind_param("i", $degree_program_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Degree program deleted successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to delete degree program."]);
}

$stmt->close();
$conn->close();
?>