<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized access."]);
    exit;
}

$subject_id   = (int) ($_POST['subject_id'] ?? 0);
$semester_id  = (int) ($_POST['semester_id'] ?? 0);
$subject_code = trim($_POST['subject_code'] ?? '');
$subject_name = trim($_POST['subject_name'] ?? '');

if ($subject_id <= 0 || $semester_id <= 0 || $subject_code === '' || $subject_name === '') {
    echo json_encode(["status" => "error", "message" => "Valid data is required."]);
    exit;
}

$checkName = $conn->prepare("SELECT id FROM subjects WHERE semester_id = ? AND subject_name = ? AND id != ?");
$checkName->bind_param("isi", $semester_id, $subject_name, $subject_id);
$checkName->execute();
$checkName->store_result();

if ($checkName->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Another module/subject with this name already exists in this semester."]);
    $checkName->close();
    exit;
}
$checkName->close();

$checkCode = $conn->prepare("SELECT id FROM subjects WHERE subject_code = ? AND id != ?");
$checkCode->bind_param("si", $subject_code, $subject_id);
$checkCode->execute();
$checkCode->store_result();

if ($checkCode->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Another module/subject already uses this code."]);
    $checkCode->close();
    exit;
}
$checkCode->close();

$stmt = $conn->prepare("UPDATE subjects SET subject_code = ?, subject_name = ? WHERE id = ?");
$stmt->bind_param("ssi", $subject_code, $subject_name, $subject_id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Module/subject updated successfully."]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to update module/subject."]);
}

$stmt->close();
$conn->close();
?>