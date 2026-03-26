<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$semester_id = (int) ($_POST['semester_id'] ?? 0);

if ($semester_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid semester ID."]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM semesters WHERE id = ?");
$stmt->bind_param("i", $semester_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Semester deleted successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to delete semester."]);
}

$stmt->close();
$conn->close();
?>