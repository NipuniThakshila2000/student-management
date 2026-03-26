<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$subject_id = (int) ($_POST['subject_id'] ?? 0);

if ($subject_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid module/subject ID."]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM subjects WHERE id = ?");
$stmt->bind_param("i", $subject_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Module/subject deleted successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to delete module/subject."]);
}

$stmt->close();
$conn->close();
?>