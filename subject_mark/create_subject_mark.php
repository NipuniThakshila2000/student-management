<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$subject_id = (int) ($_POST['subject_id'] ?? 0);
$student_index_number = trim($_POST['student_index_number'] ?? '');
$grade = trim($_POST['grade'] ?? '');

if ($subject_id <= 0 || $student_index_number === '' || $grade === '') {
    echo json_encode(["status" => "error", "message" => "Student index number and grade are required."]);
    exit;
}

$check = $conn->prepare("SELECT id FROM subject_marks WHERE subject_id = ? AND student_index_number = ?");
$check->bind_param("is", $subject_id, $student_index_number);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "This student index number already has a grade record for this subject."]);
    exit;
}
$check->close();

$stmt = $conn->prepare("INSERT INTO subject_marks (subject_id, student_index_number, grade) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $subject_id, $student_index_number, $grade);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Grade record added successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to add grade record."]);
}

$stmt->close();
$conn->close();
?>