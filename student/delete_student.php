<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access."
    ]);
    exit;
}

$student_id = (int) ($_POST['student_id'] ?? 0);

if ($student_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid student ID."
    ]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
$stmt->bind_param("i", $student_id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Student deleted successfully."
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to delete student."
    ]);
}

$stmt->close();
$conn->close();
?>