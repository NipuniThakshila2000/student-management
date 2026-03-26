<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$mark_id = (int) ($_POST['mark_id'] ?? 0);
$subject_id = (int) ($_POST['subject_id'] ?? 0);
$student_index_number = trim($_POST['student_index_number'] ?? '');
$grade = trim($_POST['grade'] ?? '');

if ($mark_id <= 0 || $subject_id <= 0 || $student_index_number === '' || $grade === '') {
    echo json_encode(["status" => "error", "message" => "Valid data is required."]);
    exit;
}

$check = $conn->prepare("SELECT id FROM subject_marks WHERE subject_id = ? AND student_index_number = ? AND id != ?");
$check->bind_param("isi", $subject_id, $student_index_number, $mark_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Another record with this student index number already exists for this subject."]);
    exit;
}
$check->close();

$stmt = $conn->prepare("UPDATE subject_marks SET student_index_number = ?, grade = ? WHERE id = ?");
$stmt->bind_param("ssi", $student_index_number, $grade, $mark_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Grade record updated successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to update grade record."]);
}

$stmt->close();
$conn->close();
?>