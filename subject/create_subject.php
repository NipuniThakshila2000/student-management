<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$semester_id  = (int) ($_POST['semester_id'] ?? 0);
$subject_code = trim($_POST['subject_code'] ?? '');
$subject_name = trim($_POST['subject_name'] ?? '');

if ($semester_id <= 0 || $subject_code === '' || $subject_name === '') {
    echo json_encode(["status" => "error", "message" => "All fields are required."]);
    exit;
}

$checkName = $conn->prepare("SELECT id FROM subjects WHERE semester_id = ? AND subject_name = ?");
$checkName->bind_param("is", $semester_id, $subject_name);
$checkName->execute();
$checkName->store_result();

if ($checkName->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "A module/subject with this name already exists in this semester."]);
    $checkName->close();
    exit;
}
$checkName->close();

$checkCode = $conn->prepare("SELECT id FROM subjects WHERE subject_code = ?");
$checkCode->bind_param("s", $subject_code);
$checkCode->execute();
$checkCode->store_result();

if ($checkCode->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "This module code already exists."]);
    $checkCode->close();
    exit;
}
$checkCode->close();

$stmt = $conn->prepare("INSERT INTO subjects (semester_id, subject_code, subject_name) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $semester_id, $subject_code, $subject_name);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Module/subject created successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to create module/subject."]);
}

$stmt->close();
$conn->close();
?>