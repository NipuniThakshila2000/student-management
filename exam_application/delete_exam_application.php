<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access."
    ]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$application_id = isset($_POST['application_id']) ? (int) $_POST['application_id'] : 0;

if ($application_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid application."
    ]);
    exit;
}

$stmt = $conn->prepare("
    SELECT id, submit_status, deleted_at
    FROM exam_applications
    WHERE id = ?
      AND user_id = ?
      AND deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param("ii", $application_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$application = $result->fetch_assoc();
$stmt->close();

if (!$application) {
    echo json_encode([
        "status" => "error",
        "message" => "Application not found."
    ]);
    exit;
}

if (($application['submit_status'] ?? '') === 'approved') {
    echo json_encode([
        "status" => "error",
        "message" => "Approved applications cannot be deleted."
    ]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE exam_applications
    SET deleted_at = NOW(),
        status = 'inactive',
        updated_at = NOW()
    WHERE id = ? AND user_id = ?
");
$stmt->bind_param("ii", $application_id, $user_id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Application deleted successfully."
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to delete application."
    ]);
}

$stmt->close();
$conn->close();
?>