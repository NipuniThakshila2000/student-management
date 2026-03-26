<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access."
    ]);
    exit;
}

require_once '../config/db.php';

$department_id = intval($_POST['department_id'] ?? 0);

if ($department_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid department ID."
    ]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM departments WHERE id = ?");
$stmt->bind_param("i", $department_id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Department deleted successfully."
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to delete department."
    ]);
}

$stmt->close();
$conn->close();
?>