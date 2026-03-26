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
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$subject_id = isset($_POST['subject_id']) ? (int) $_POST['subject_id'] : 0;

if ($subject_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid subject ID."
    ]);
    exit;
}

if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode([
        "status" => "error",
        "message" => "Please upload a valid Excel file."
    ]);
    exit;
}

$fileTmpPath = $_FILES['excel_file']['tmp_name'];
$fileName = $_FILES['excel_file']['name'];
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

$allowedExtensions = ['xlsx', 'xls', 'csv'];

if (!in_array($fileExt, $allowedExtensions)) {
    echo json_encode([
        "status" => "error",
        "message" => "Only .xlsx, .xls, and .csv files are allowed."
    ]);
    exit;
}

try {
    $spreadsheet = IOFactory::load($fileTmpPath);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray();

    if (count($rows) <= 1) {
        echo json_encode([
            "status" => "error",
            "message" => "The uploaded file does not contain data rows."
        ]);
        exit;
    }

    $inserted = 0;
    $updated = 0;
    $skipped = 0;

    foreach ($rows as $index => $row) {
        // Skip header row
        if ($index === 0) {
            continue;
        }

        $student_index_number = isset($row[0]) ? trim((string)$row[0]) : '';
        $grade = isset($row[1]) ? trim((string)$row[1]) : '';

        if ($student_index_number === '' || $grade === '') {
            $skipped++;
            continue;
        }

        $check = $conn->prepare("SELECT id FROM subject_marks WHERE subject_id = ? AND student_index_number = ?");
        $check->bind_param("is", $subject_id, $student_index_number);
        $check->execute();
        $result = $check->get_result();
        $existing = $result->fetch_assoc();
        $check->close();

        if ($existing) {
            $update = $conn->prepare("UPDATE subject_marks SET grade = ? WHERE id = ?");
            $update->bind_param("si", $grade, $existing['id']);
            if ($update->execute()) {
                $updated++;
            } else {
                $skipped++;
            }
            $update->close();
        } else {
            $insert = $conn->prepare("INSERT INTO subject_marks (subject_id, student_index_number, grade) VALUES (?, ?, ?)");
            $insert->bind_param("iss", $subject_id, $student_index_number, $grade);
            if ($insert->execute()) {
                $inserted++;
            } else {
                $skipped++;
            }
            $insert->close();
        }
    }

    echo json_encode([
        "status" => "success",
        "message" => "Import completed. Inserted: {$inserted}, Updated: {$updated}, Skipped: {$skipped}."
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to read Excel file. " . $e->getMessage()
    ]);
}

$conn->close();
?>