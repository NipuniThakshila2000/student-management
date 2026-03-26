<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$semester_id = (int) ($_POST['semester_id'] ?? 0);
$batch_id = (int) ($_POST['batch_id'] ?? 0);
$semester_name = trim($_POST['semester_name'] ?? '');

if ($semester_id <= 0 || $batch_id <= 0 || $semester_name === '') {
    echo json_encode(["status" => "error", "message" => "Valid data is required."]);
    exit;
}

$check = $conn->prepare("SELECT id FROM semesters WHERE batch_id = ? AND semester_name = ? AND id != ?");
$check->bind_param("isi", $batch_id, $semester_name, $semester_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Another semester with this name already exists in this batch."]);
    exit;
}
$check->close();

$stmt = $conn->prepare("UPDATE semesters SET semester_name = ? WHERE id = ?");
$stmt->bind_param("si", $semester_name, $semester_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Semester updated successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to update semester."]);
}

$stmt->close();
$conn->close();
?>