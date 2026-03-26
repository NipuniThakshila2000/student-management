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

$application_type = trim($_POST['application_type'] ?? 'medical');
$reg_no = trim($_POST['reg_no'] ?? '');
$name = trim($_POST['name'] ?? '');
$degree_program_id = (int) ($_POST['degree_program_id'] ?? 0);
$batch_id = (int) ($_POST['batch_id'] ?? 0);
$address = trim($_POST['address'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$semester_id = (int) ($_POST['semester_id'] ?? 0);
$med_from = trim($_POST['med_from'] ?? '');
$med_to = trim($_POST['med_to'] ?? '');

if ($application_type !== 'medical') {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid application type."
    ]);
    exit;
}

if ($reg_no === '' || $name === '' || $degree_program_id <= 0 || $batch_id <= 0 || $address === '' || $contact === '' || $semester_id <= 0 || $med_from === '' || $med_to === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Please fill in all required fields."
    ]);
    exit;
}

if (!isset($_FILES['med_report']) || $_FILES['med_report']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode([
        "status" => "error",
        "message" => "Please upload the medical report."
    ]);
    exit;
}

if ($med_from > $med_to) {
    echo json_encode([
        "status" => "error",
        "message" => "Medical validity period is invalid."
    ]);
    exit;
}

/* Check batch belongs to selected degree */
$stmtCheckBatch = $conn->prepare("
    SELECT id
    FROM batches
    WHERE id = ? AND degree_program_id = ?
    LIMIT 1
");
$stmtCheckBatch->bind_param("ii", $batch_id, $degree_program_id);
$stmtCheckBatch->execute();
$resultBatch = $stmtCheckBatch->get_result();
$validBatch = $resultBatch->fetch_assoc();
$stmtCheckBatch->close();

if (!$validBatch) {
    echo json_encode([
        "status" => "error",
        "message" => "Selected batch is not valid for the selected degree."
    ]);
    exit;
}

/* Check semester belongs to selected batch */
$stmtCheckSemester = $conn->prepare("
    SELECT id
    FROM semesters
    WHERE id = ? AND batch_id = ?
    LIMIT 1
");
$stmtCheckSemester->bind_param("ii", $semester_id, $batch_id);
$stmtCheckSemester->execute();
$resultSemester = $stmtCheckSemester->get_result();
$validSemester = $resultSemester->fetch_assoc();
$stmtCheckSemester->close();

if (!$validSemester) {
    echo json_encode([
        "status" => "error",
        "message" => "Selected semester is not valid for the selected batch."
    ]);
    exit;
}

/* Collect module rows using subject ids */
$module_rows = [];
$subject_ids = [];

for ($i = 1; $i <= 6; $i++) {
    $subject_id_code = trim($_POST['mod_code_' . $i] ?? '');
    $subject_id_name = trim($_POST['mod_name_' . $i] ?? '');
    $eligibility = trim($_POST['mod_elig_' . $i] ?? '');
    $examination_date = trim($_POST['mod_date_' . $i] ?? '');

    if ($subject_id_code !== '' || $subject_id_name !== '' || $eligibility !== '' || $examination_date !== '') {
        if ($subject_id_code === '' || $subject_id_name === '' || $subject_id_code !== $subject_id_name) {
            echo json_encode([
                "status" => "error",
                "message" => "Each selected module row must have matching module code and module name."
            ]);
            exit;
        }

        $subject_id = (int) $subject_id_code;
        if ($subject_id <= 0) {
            echo json_encode([
                "status" => "error",
                "message" => "Invalid module selected."
            ]);
            exit;
        }

        $module_rows[] = [
            'subject_id' => $subject_id,
            'eligibility' => $eligibility !== '' ? $eligibility : null,
            'examination_date' => $examination_date !== '' ? $examination_date : null
        ];

        $subject_ids[] = $subject_id;
    }
}

$subject_ids = array_values(array_unique($subject_ids));

if (empty($subject_ids)) {
    echo json_encode([
        "status" => "error",
        "message" => "Please select at least one module detail."
    ]);
    exit;
}

if (count($subject_ids) !== count($module_rows)) {
    echo json_encode([
        "status" => "error",
        "message" => "Please do not select the same module more than once."
    ]);
    exit;
}

/* Validate all selected subjects belong to selected semester */
$placeholders = implode(',', array_fill(0, count($subject_ids), '?'));
$sql = "SELECT COUNT(*) AS total FROM subjects WHERE semester_id = ? AND id IN ($placeholders)";
$stmtCheckSubjects = $conn->prepare($sql);

$types = str_repeat('i', count($subject_ids) + 1);
$params = array_merge([$semester_id], $subject_ids);
$stmtCheckSubjects->bind_param($types, ...$params);
$stmtCheckSubjects->execute();
$resCheckSubjects = $stmtCheckSubjects->get_result()->fetch_assoc();
$stmtCheckSubjects->close();

if ((int) $resCheckSubjects['total'] !== count($subject_ids)) {
    echo json_encode([
        "status" => "error",
        "message" => "One or more selected modules are invalid."
    ]);
    exit;
}

/* Load current user */
$stmtUser = $conn->prepare("
    SELECT id, full_name, nic, index_no, student_id_no, address, telephone_no, email
    FROM users
    WHERE id = ? AND role = 'student'
    LIMIT 1
");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$resultUser = $stmtUser->get_result();
$user = $resultUser->fetch_assoc();
$stmtUser->close();

if (!$user) {
    echo json_encode([
        "status" => "error",
        "message" => "Student account not found."
    ]);
    exit;
}

/* Upload medical report */
$uploadDir = dirname(__DIR__) . '/uploads/medical_reports/';

if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0775, true)) {
        echo json_encode([
            "status" => "error",
            "message" => "Failed to create upload directory."
        ]);
        exit;
    }
}

$fileName = $_FILES['med_report']['name'];
$fileTmp = $_FILES['med_report']['tmp_name'];
$fileSize = $_FILES['med_report']['size'] ?? 0;
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
$allowed = ['pdf', 'jpg', 'jpeg', 'png'];

$maxSize = 5 * 1024 * 1024;
if ($fileSize > $maxSize) {
    echo json_encode([
        "status" => "error",
        "message" => "Medical report must be 5MB or smaller."
    ]);
    exit;
}

if (!in_array($fileExt, $allowed, true)) {
    echo json_encode([
        "status" => "error",
        "message" => "Medical report must be PDF, JPG, JPEG, or PNG."
    ]);
    exit;
}

$newFileName = 'medical_' . time() . '_' . uniqid() . '.' . $fileExt;
$targetPath = $uploadDir . $newFileName;
$dbFilePath = 'uploads/medical_reports/' . $newFileName;

if (!move_uploaded_file($fileTmp, $targetPath)) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to upload medical report."
    ]);
    exit;
}

$conn->begin_transaction();

try {
    /* Update student details only if DB field is empty */
    $new_full_name     = (!isset($user['full_name']) || trim((string)$user['full_name']) === '') ? $name : $user['full_name'];
    $new_index_no      = (!isset($user['index_no']) || trim((string)$user['index_no']) === '') ? $reg_no : $user['index_no'];
    $new_address       = (!isset($user['address']) || trim((string)$user['address']) === '') ? $address : $user['address'];
    $new_telephone_no  = (!isset($user['telephone_no']) || trim((string)$user['telephone_no']) === '') ? $contact : $user['telephone_no'];

    $stmtUpdateUser = $conn->prepare("
        UPDATE users
        SET full_name = ?, index_no = ?, address = ?, telephone_no = ?
        WHERE id = ? AND role = 'student'
    ");
    $stmtUpdateUser->bind_param("ssssi", $new_full_name, $new_index_no, $new_address, $new_telephone_no, $user_id);
    $stmtUpdateUser->execute();
    $stmtUpdateUser->close();

    /* Create parent application */
    $status = 'active';
    $submit_status = 'pending';

    $stmtInsertApp = $conn->prepare("
        INSERT INTO exam_applications
        (user_id, degree_program_id, batch_id, semester_id, application_type, status, submit_status, created_at, updated_at, deleted_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), NULL)
    ");
    $stmtInsertApp->bind_param(
        "iiiisss",
        $user_id,
        $degree_program_id,
        $batch_id,
        $semester_id,
        $application_type,
        $status,
        $submit_status
    );
    $stmtInsertApp->execute();
    $exam_application_id = $stmtInsertApp->insert_id;
    $stmtInsertApp->close();

    /* Save medical details */
    $stmtMedical = $conn->prepare("
        INSERT INTO exam_application_medical_details
        (exam_application_id, medical_valid_from, medical_valid_to, medical_report_path, created_at, updated_at)
        VALUES (?, ?, ?, ?, NOW(), NOW())
    ");
    $stmtMedical->bind_param("isss", $exam_application_id, $med_from, $med_to, $dbFilePath);
    $stmtMedical->execute();
    $stmtMedical->close();

    /* Save selected subjects */
    $stmtSubject = $conn->prepare("
        INSERT INTO exam_application_subjects
        (exam_application_id, subject_id, eligibility, examination_date, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");

    foreach ($module_rows as $row) {
        $stmtSubject->bind_param(
            "iiss",
            $exam_application_id,
            $row['subject_id'],
            $row['eligibility'],
            $row['examination_date']
        );
        $stmtSubject->execute();
    }

    $stmtSubject->close();

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Medical exam application submitted successfully.",
        "redirect_url" => "../student_exam_applications.php"
    ]);
} catch (Exception $e) {
    $conn->rollback();

    echo json_encode([
        "status" => "error",
        "message" => "Failed to submit medical exam application."
    ]);
}

$conn->close();
?>