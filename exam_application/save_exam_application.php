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

$degree_program_id = (int) ($_POST['degree_program_id'] ?? 0);
$batch_id          = (int) ($_POST['batch_id'] ?? 0);
$semester_id       = (int) ($_POST['semester_id'] ?? 0);

$full_name     = trim($_POST['full_name'] ?? '');
$nic           = trim($_POST['nic'] ?? '');
$index_no      = trim($_POST['index_no'] ?? '');
$address       = trim($_POST['address'] ?? '');
$student_id_no = trim($_POST['student_id'] ?? '');
$telephone_no  = trim($_POST['tel'] ?? '');

$allowed_types = ['first_time', 'medical', 'repeat'];
$application_type = trim($_POST['application_type'] ?? 'first_time');

if (!in_array($application_type, $allowed_types, true)) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid application type."
    ]);
    exit;
}

if (
    $degree_program_id <= 0 ||
    $batch_id <= 0 ||
    $semester_id <= 0 ||
    $full_name === '' ||
    $nic === '' ||
    $index_no === '' ||
    $address === '' ||
    $student_id_no === '' ||
    $telephone_no === ''
) {
    echo json_encode([
        "status" => "error",
        "message" => "Please fill in all required fields."
    ]);
    exit;
}

/* Collect selected subjects */
$subject_ids = [];
for ($i = 1; $i <= 12; $i++) {
    $key = 'subj_' . $i;
    $value = isset($_POST[$key]) ? (int) $_POST[$key] : 0;
    if ($value > 0) {
        $subject_ids[] = $value;
    }
}

$subject_ids = array_values(array_unique($subject_ids));

if (empty($subject_ids)) {
    echo json_encode([
        "status" => "error",
        "message" => "Please select at least one subject/module."
    ]);
    exit;
}

/* Validate degree -> batch */
$stmtBatchCheck = $conn->prepare("
    SELECT id
    FROM batches
    WHERE id = ? AND degree_program_id = ?
    LIMIT 1
");
$stmtBatchCheck->bind_param("ii", $batch_id, $degree_program_id);
$stmtBatchCheck->execute();
$batchResult = $stmtBatchCheck->get_result();
$validBatch = $batchResult->fetch_assoc();
$stmtBatchCheck->close();

if (!$validBatch) {
    echo json_encode([
        "status" => "error",
        "message" => "Selected batch is invalid for the selected degree program."
    ]);
    exit;
}

/* Validate batch -> semester */
$stmtSemesterCheck = $conn->prepare("
    SELECT id
    FROM semesters
    WHERE id = ? AND batch_id = ?
    LIMIT 1
");
$stmtSemesterCheck->bind_param("ii", $semester_id, $batch_id);
$stmtSemesterCheck->execute();
$semesterResult = $stmtSemesterCheck->get_result();
$validSemester = $semesterResult->fetch_assoc();
$stmtSemesterCheck->close();

if (!$validSemester) {
    echo json_encode([
        "status" => "error",
        "message" => "Selected semester is invalid for the selected batch."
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
        "message" => "One or more selected subjects are invalid."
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
$userResult = $stmtUser->get_result();
$user = $userResult->fetch_assoc();
$stmtUser->close();

if (!$user) {
    echo json_encode([
        "status" => "error",
        "message" => "Student account not found."
    ]);
    exit;
}

$conn->begin_transaction();

try {
    $new_full_name     = (!isset($user['full_name']) || trim((string)$user['full_name']) === '') ? $full_name : $user['full_name'];
    $new_nic           = (!isset($user['nic']) || trim((string)$user['nic']) === '') ? $nic : $user['nic'];
    $new_index_no      = (!isset($user['index_no']) || trim((string)$user['index_no']) === '') ? $index_no : $user['index_no'];
    $new_student_id_no = (!isset($user['student_id_no']) || trim((string)$user['student_id_no']) === '') ? $student_id_no : $user['student_id_no'];
    $new_address       = (!isset($user['address']) || trim((string)$user['address']) === '') ? $address : $user['address'];
    $new_telephone_no  = (!isset($user['telephone_no']) || trim((string)$user['telephone_no']) === '') ? $telephone_no : $user['telephone_no'];

    $stmtUpdateUser = $conn->prepare("
        UPDATE users
        SET full_name = ?, nic = ?, index_no = ?, student_id_no = ?, address = ?, telephone_no = ?
        WHERE id = ? AND role = 'student'
    ");
    $stmtUpdateUser->bind_param(
        "ssssssi",
        $new_full_name,
        $new_nic,
        $new_index_no,
        $new_student_id_no,
        $new_address,
        $new_telephone_no,
        $user_id
    );
    $stmtUpdateUser->execute();
    $stmtUpdateUser->close();

    /* Save exam application */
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

    /* Save subjects */
    $stmtInsertSubject = $conn->prepare("
        INSERT INTO exam_application_subjects (exam_application_id, subject_id, created_at)
        VALUES (?, ?, NOW())
    ");

    foreach ($subject_ids as $subject_id) {
        $stmtInsertSubject->bind_param("ii", $exam_application_id, $subject_id);
        $stmtInsertSubject->execute();
    }

    $stmtInsertSubject->close();

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Exam application submitted successfully.",
        "redirect_url" => "../student_exam_applications.php"
    ]);
} catch (Exception $e) {
    $conn->rollback();

    echo json_encode([
        "status" => "error",
        "message" => "Failed to submit exam application."
    ]);
}

$conn->close();
?>