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

$application_id     = (int) ($_POST['application_id'] ?? 0);
$degree_program_id  = (int) ($_POST['degree_program_id'] ?? 0);
$batch_id           = (int) ($_POST['batch_id'] ?? 0);
$semester_id        = (int) ($_POST['semester_id'] ?? 0);
$full_name          = trim($_POST['full_name'] ?? '');
$nic                = trim($_POST['nic'] ?? '');
$index_no           = trim($_POST['index_no'] ?? '');
$address            = trim($_POST['address'] ?? '');
$student_id_no      = trim($_POST['student_id'] ?? '');
$telephone_no       = trim($_POST['tel'] ?? '');
$application_type   = trim($_POST['application_type'] ?? 'first_time');

if ($application_id <= 0 || $application_type !== 'first_time') {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid application."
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

/* check application ownership */
$stmt = $conn->prepare("
    SELECT *
    FROM exam_applications
    WHERE id = ?
      AND user_id = ?
      AND application_type = 'first_time'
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
        "message" => "Approved applications cannot be edited."
    ]);
    exit;
}

/* collect subjects */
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

/* validate degree -> batch */
$stmtBatchCheck = $conn->prepare("
    SELECT id
    FROM batches
    WHERE id = ? AND degree_program_id = ?
    LIMIT 1
");
$stmtBatchCheck->bind_param("ii", $batch_id, $degree_program_id);
$stmtBatchCheck->execute();
$validBatch = $stmtBatchCheck->get_result()->fetch_assoc();
$stmtBatchCheck->close();

if (!$validBatch) {
    echo json_encode([
        "status" => "error",
        "message" => "Selected batch is invalid for the selected degree program."
    ]);
    exit;
}

/* validate batch -> semester */
$stmtSemesterCheck = $conn->prepare("
    SELECT id
    FROM semesters
    WHERE id = ? AND batch_id = ?
    LIMIT 1
");
$stmtSemesterCheck->bind_param("ii", $semester_id, $batch_id);
$stmtSemesterCheck->execute();
$validSemester = $stmtSemesterCheck->get_result()->fetch_assoc();
$stmtSemesterCheck->close();

if (!$validSemester) {
    echo json_encode([
        "status" => "error",
        "message" => "Selected semester is invalid for the selected batch."
    ]);
    exit;
}

/* validate selected subjects belong to semester */
$placeholders = implode(',', array_fill(0, count($subject_ids), '?'));
$sql = "SELECT COUNT(*) AS total FROM subjects WHERE semester_id = ? AND id IN ($placeholders)";
$stmtCheckSubjects = $conn->prepare($sql);

$types = str_repeat('i', count($subject_ids) + 1);
$params = array_merge([$semester_id], $subject_ids);
$stmtCheckSubjects->bind_param($types, ...$params);
$stmtCheckSubjects->execute();
$resCheckSubjects = $stmtCheckSubjects->get_result()->fetch_assoc();
$stmtCheckSubjects->close();

if ((int)$resCheckSubjects['total'] !== count($subject_ids)) {
    echo json_encode([
        "status" => "error",
        "message" => "One or more selected subjects are invalid."
    ]);
    exit;
}

/* load current user */
$stmtUser = $conn->prepare("
    SELECT id, full_name, nic, index_no, student_id_no, address, telephone_no, email
    FROM users
    WHERE id = ? AND role = 'student'
    LIMIT 1
");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();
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

    $stmtUpdateApp = $conn->prepare("
        UPDATE exam_applications
        SET
            degree_program_id = ?,
            batch_id = ?,
            semester_id = ?,
            submit_status = 'pending',
            rejection_reason = NULL,
            updated_at = NOW()
        WHERE id = ? AND user_id = ?
    ");
    $stmtUpdateApp->bind_param("iiiii", $degree_program_id, $batch_id, $semester_id, $application_id, $user_id);
    $stmtUpdateApp->execute();
    $stmtUpdateApp->close();

    $stmtDeleteSubjects = $conn->prepare("DELETE FROM exam_application_subjects WHERE exam_application_id = ?");
    $stmtDeleteSubjects->bind_param("i", $application_id);
    $stmtDeleteSubjects->execute();
    $stmtDeleteSubjects->close();

    $stmtInsertSubject = $conn->prepare("
        INSERT INTO exam_application_subjects
        (exam_application_id, subject_id, eligibility, examination_date, is_ca, is_end_exam, is_medical, created_at)
        VALUES (?, ?, NULL, NULL, 0, 0, 0, NOW())
    ");

    foreach ($subject_ids as $subject_id) {
        $stmtInsertSubject->bind_param("ii", $application_id, $subject_id);
        $stmtInsertSubject->execute();
    }

    $stmtInsertSubject->close();

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "First time exam application updated successfully."
    ]);
} catch (Exception $e) {
    $conn->rollback();

    echo json_encode([
        "status" => "error",
        "message" => "Failed to update first time exam application."
    ]);
}

$conn->close();
?>