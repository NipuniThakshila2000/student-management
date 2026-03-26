<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$mark_id = (int) ($_POST['mark_id'] ?? 0);

if ($mark_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid mark ID."]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM subject_marks WHERE id = ?");
$stmt->bind_param("i", $mark_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Mark record deleted successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to delete mark record."]);
}

$stmt->close();
$conn->close();
?>