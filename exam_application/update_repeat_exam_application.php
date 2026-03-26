<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'student') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized access.'
    ]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

function clean($value) {
    return trim((string)($value ?? ''));
}

$application_id     = (int) ($_POST['application_id'] ?? 0);
$application_type   = clean($_POST['application_type'] ?? 'repeat');
$degree_program_id  = (int) ($_POST['degree_program_id'] ?? 0);
$batch_id           = (int) ($_POST['batch_id'] ?? 0);
$semester_id        = (int) ($_POST['semester_id'] ?? 0);

$full_name          = clean($_POST['full_name'] ?? '');
$nic                = clean($_POST['nic'] ?? '');
$reg_no             = clean($_POST['reg_no'] ?? '');
$address            = clean($_POST['address'] ?? '');
$student_id_no      = clean($_POST['student_id'] ?? '');
$email              = clean($_POST['email'] ?? '');
$tel                = clean($_POST['tel'] ?? '');

if ($application_id <= 0 || $application_type !== 'repeat') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request.'
    ]);
    exit;
}

if (
    $degree_program_id <= 0 ||
    $batch_id <= 0 ||
    $semester_id <= 0 ||
    $full_name === '' ||
    $nic === '' ||
    $reg_no === '' ||
    $address === '' ||
    $email === '' ||
    $tel === ''
) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please fill in all required fields.'
    ]);
    exit;
}

/* check application ownership and status */
$stmt = $conn->prepare("
    SELECT *
    FROM exam_applications
    WHERE id = ?
      AND user_id = ?
      AND application_type = 'repeat'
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
        'status' => 'error',
        'message' => 'Application not found.'
    ]);
    exit;
}

if (($application['submit_status'] ?? '') === 'approved') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Approved applications cannot be edited.'
    ]);
    exit;
}

/* collect selected subjects */
$selected_subjects = [];

for ($i = 1; $i <= 6; $i++) {
    $subject_id_code = (int) ($_POST["subj_code_$i"] ?? 0);
    $subject_id_name = (int) ($_POST["subj_name_$i"] ?? 0);

    if ($subject_id_code <= 0 && $subject_id_name > 0) {
        $subject_id_code = $subject_id_name;
    }

    $is_ca       = isset($_POST["ca_$i"]) ? 1 : 0;
    $is_end_exam = isset($_POST["end_$i"]) ? 1 : 0;
    $is_medical  = isset($_POST["med_$i"]) ? 1 : 0;

    if ($subject_id_code > 0 || $subject_id_name > 0 || $is_ca || $is_end_exam || $is_medical) {
        if ($subject_id_code <= 0 || $subject_id_name <= 0 || $subject_id_code !== $subject_id_name) {
            echo json_encode([
                'status' => 'error',
                'message' => "Please select matching subject code and subject name for row {$i}."
            ]);
            exit;
        }

        if (!$is_ca && !$is_end_exam && !$is_medical) {
            echo json_encode([
                'status' => 'error',
                'message' => "Please select CA, End Exam, or Medical for row {$i}."
            ]);
            exit;
        }

        $selected_subjects[] = [
            'subject_id'   => $subject_id_code,
            'is_ca'        => $is_ca,
            'is_end_exam'  => $is_end_exam,
            'is_medical'   => $is_medical
        ];
    }
}

if (empty($selected_subjects)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please select at least one subject/module.'
    ]);
    exit;
}

$subject_ids = array_column($selected_subjects, 'subject_id');
if (count($subject_ids) !== count(array_unique($subject_ids))) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please do not select the same subject more than once.'
    ]);
    exit;
}

/* validate batch */
$stmt = $conn->prepare("
    SELECT id
    FROM batches
    WHERE id = ? AND degree_program_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $batch_id, $degree_program_id);
$stmt->execute();
$valid_batch = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$valid_batch) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid batch selected.'
    ]);
    exit;
}

/* validate semester */
$stmt = $conn->prepare("
    SELECT id
    FROM semesters
    WHERE id = ? AND batch_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $semester_id, $batch_id);
$stmt->execute();
$valid_semester = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$valid_semester) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid semester selected.'
    ]);
    exit;
}

/* validate subject ownership under semester */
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
        'status' => 'error',
        'message' => 'One or more selected subjects are invalid.'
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
        'status' => 'error',
        'message' => 'Student account not found.'
    ]);
    exit;
}

$conn->begin_transaction();

try {
    /* update user only if DB field empty */
    $new_full_name     = (!isset($user['full_name']) || trim((string)$user['full_name']) === '') ? $full_name : $user['full_name'];
    $new_nic           = (!isset($user['nic']) || trim((string)$user['nic']) === '') ? $nic : $user['nic'];
    $new_index_no      = (!isset($user['index_no']) || trim((string)$user['index_no']) === '') ? $reg_no : $user['index_no'];
    $new_student_id_no = (!isset($user['student_id_no']) || trim((string)$user['student_id_no']) === '') ? $student_id_no : $user['student_id_no'];
    $new_address       = (!isset($user['address']) || trim((string)$user['address']) === '') ? $address : $user['address'];
    $new_telephone_no  = (!isset($user['telephone_no']) || trim((string)$user['telephone_no']) === '') ? $tel : $user['telephone_no'];
    $new_email         = (!isset($user['email']) || trim((string)$user['email']) === '') ? $email : $user['email'];

    $stmt = $conn->prepare("
        UPDATE users
        SET
            full_name = ?,
            nic = ?,
            index_no = ?,
            student_id_no = ?,
            address = ?,
            telephone_no = ?,
            email = ?
        WHERE id = ? AND role = 'student'
    ");
    $stmt->bind_param(
        "sssssssi",
        $new_full_name,
        $new_nic,
        $new_index_no,
        $new_student_id_no,
        $new_address,
        $new_telephone_no,
        $new_email,
        $user_id
    );
    $stmt->execute();
    $stmt->close();

    /* update application */
    $stmt = $conn->prepare("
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
    $stmt->bind_param(
        "iiiii",
        $degree_program_id,
        $batch_id,
        $semester_id,
        $application_id,
        $user_id
    );
    $stmt->execute();
    $stmt->close();

    /* remove old subject rows */
    $stmt = $conn->prepare("DELETE FROM exam_application_subjects WHERE exam_application_id = ?");
    $stmt->bind_param("i", $application_id);
    $stmt->execute();
    $stmt->close();

    /* insert new rows */
    $stmt = $conn->prepare("
        INSERT INTO exam_application_subjects
        (
            exam_application_id,
            subject_id,
            eligibility,
            examination_date,
            is_ca,
            is_end_exam,
            is_medical,
            created_at
        )
        VALUES (?, ?, NULL, NULL, ?, ?, ?, NOW())
    ");

    foreach ($selected_subjects as $row) {
        $stmt->bind_param(
            "iiiii",
            $application_id,
            $row['subject_id'],
            $row['is_ca'],
            $row['is_end_exam'],
            $row['is_medical']
        );
        $stmt->execute();
    }

    $stmt->close();

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Repeat exam application updated successfully.'
    ]);
    exit;

} catch (Throwable $e) {
    $conn->rollback();

    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to update application.'
    ]);
    exit;
}