<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$batch_id = (int) ($_POST['batch_id'] ?? 0);
$semester_name = trim($_POST['semester_name'] ?? '');

if ($batch_id <= 0 || $semester_name === '') {
    echo json_encode(["status" => "error", "message" => "All fields are required."]);
    exit;
}

$check = $conn->prepare("SELECT id FROM semesters WHERE batch_id = ? AND semester_name = ?");
$check->bind_param("is", $batch_id, $semester_name);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Semester already exists in this batch."]);
    exit;
}
$check->close();

$stmt = $conn->prepare("INSERT INTO semesters (batch_id, semester_name) VALUES (?, ?)");
$stmt->bind_param("is", $batch_id, $semester_name);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Semester created successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to create semester."]);
}

$stmt->close();
$conn->close();
?>