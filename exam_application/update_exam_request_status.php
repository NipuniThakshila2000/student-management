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

$application_id = isset($_POST['application_id']) ? (int) $_POST['application_id'] : 0;
$submit_status = trim($_POST['status'] ?? '');
$rejection_reason = trim($_POST['rejection_reason'] ?? '');

if ($application_id <= 0 || !in_array($submit_status, ['approved', 'rejected'], true)) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request."
    ]);
    exit;
}

if ($submit_status === 'rejected' && $rejection_reason === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Rejection reason is required."
    ]);
    exit;
}

$stmtCheck = $conn->prepare("
    SELECT id, status, submit_status
    FROM exam_applications
    WHERE id = ? AND deleted_at IS NULL
    LIMIT 1
");
$stmtCheck->bind_param("i", $application_id);
$stmtCheck->execute();
$result = $stmtCheck->get_result();
$application = $result->fetch_assoc();
$stmtCheck->close();

if (!$application) {
    echo json_encode([
        "status" => "error",
        "message" => "Application not found."
    ]);
    exit;
}

if (($application['status'] ?? '') !== 'active') {
    echo json_encode([
        "status" => "error",
        "message" => "This application is not active."
    ]);
    exit;
}

if (($application['submit_status'] ?? '') !== 'pending') {
    echo json_encode([
        "status" => "error",
        "message" => "This application has already been reviewed."
    ]);
    exit;
}

if ($submit_status === 'approved') {
    $stmt = $conn->prepare("
        UPDATE exam_applications
        SET submit_status = 'approved',
            rejection_reason = NULL,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->bind_param("i", $application_id);
} else {
    $stmt = $conn->prepare("
        UPDATE exam_applications
        SET submit_status = 'rejected',
            rejection_reason = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->bind_param("si", $rejection_reason, $application_id);
}

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Application status updated successfully."
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to update application status."
    ]);
}

$stmt->close();
$conn->close();
?>