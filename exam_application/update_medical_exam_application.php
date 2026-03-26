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

$application_id   = (int) ($_POST['application_id'] ?? 0);
$application_type = trim($_POST['application_type'] ?? 'medical');
$reg_no           = trim($_POST['reg_no'] ?? '');
$name             = trim($_POST['name'] ?? '');
$degree_program_id = (int) ($_POST['degree_program_id'] ?? 0);
$batch_id         = (int) ($_POST['batch_id'] ?? 0);
$address          = trim($_POST['address'] ?? '');
$contact          = trim($_POST['contact'] ?? '');
$semester_id      = (int) ($_POST['semester_id'] ?? 0);
$med_from         = trim($_POST['med_from'] ?? '');
$med_to           = trim($_POST['med_to'] ?? '');

if ($application_id <= 0 || $application_type !== 'medical') {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid application."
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

/* check application */
$stmt = $conn->prepare("
    SELECT *
    FROM exam_applications
    WHERE id = ?
      AND user_id = ?
      AND application_type = 'medical'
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

/* validate degree-batch */
$stmtCheckBatch = $conn->prepare("SELECT id FROM batches WHERE id = ? AND degree_program_id = ? LIMIT 1");
$stmtCheckBatch->bind_param("ii", $batch_id, $degree_program_id);
$stmtCheckBatch->execute();
$validBatch = $stmtCheckBatch->get_result()->fetch_assoc();
$stmtCheckBatch->close();

if (!$validBatch) {
    echo json_encode([
        "status" => "error",
        "message" => "Selected batch is not valid for the selected degree."
    ]);
    exit;
}

/* validate batch-semester */
$stmtCheckSemester = $conn->prepare("SELECT id FROM semesters WHERE id = ? AND batch_id = ? LIMIT 1");
$stmtCheckSemester->bind_param("ii", $semester_id, $batch_id);
$stmtCheckSemester->execute();
$validSemester = $stmtCheckSemester->get_result()->fetch_assoc();
$stmtCheckSemester->close();

if (!$validSemester) {
    echo json_encode([
        "status" => "error",
        "message" => "Selected semester is not valid for the selected batch."
    ]);
    exit;
}

/* collect module rows */
$modules = [];
$subject_ids = [];

for ($i = 1; $i <= 6; $i++) {
    $subject_code_id = (int) ($_POST['mod_code_' . $i] ?? 0);
    $subject_name_id = (int) ($_POST['mod_name_' . $i] ?? 0);
    $eligibility = trim($_POST['mod_elig_' . $i] ?? '');
    $examination_date = trim($_POST['mod_date_' . $i] ?? '');

    if ($subject_code_id <= 0 && $subject_name_id > 0) {
        $subject_code_id = $subject_name_id;
    }

    if ($subject_code_id > 0 || $subject_name_id > 0 || $eligibility !== '' || $examination_date !== '') {
        if ($subject_code_id <= 0 || $subject_name_id <= 0 || $subject_code_id !== $subject_name_id) {
            echo json_encode([
                "status" => "error",
                "message" => "Each selected row must have matching module code and module name."
            ]);
            exit;
        }

        $modules[] = [
            'subject_id' => $subject_code_id,
            'eligibility' => $eligibility !== '' ? $eligibility : null,
            'examination_date' => $examination_date !== '' ? $examination_date : null
        ];
        $subject_ids[] = $subject_code_id;
    }
}

if (empty($modules)) {
    echo json_encode([
        "status" => "error",
        "message" => "Please select at least one module detail."
    ]);
    exit;
}

if (count($subject_ids) !== count(array_unique($subject_ids))) {
    echo json_encode([
        "status" => "error",
        "message" => "Please do not select the same module more than once."
    ]);
    exit;
}

/* validate subjects under selected semester */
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
        "message" => "One or more selected modules are invalid."
    ]);
    exit;
}

/* current user */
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

/* old medical detail */
$oldMedical = null;
$stmtOld = $conn->prepare("
    SELECT *
    FROM exam_application_medical_details
    WHERE exam_application_id = ?
    LIMIT 1
");
$stmtOld->bind_param("i", $application_id);
$stmtOld->execute();
$oldMedical = $stmtOld->get_result()->fetch_assoc();
$stmtOld->close();

/* file upload if provided */
$dbFilePath = $oldMedical['medical_report_path'] ?? null;

if (isset($_FILES['med_report']) && ($_FILES['med_report']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['med_report']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode([
            "status" => "error",
            "message" => "Failed to upload medical report."
        ]);
        exit;
    }

    $uploadDir = dirname(__DIR__) . '/uploads/medical_reports/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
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
            "message" => "Failed to save uploaded file."
        ]);
        exit;
    }
}

$conn->begin_transaction();

try {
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

    if ($oldMedical) {
        $stmtMedical = $conn->prepare("
            UPDATE exam_application_medical_details
            SET
                medical_valid_from = ?,
                medical_valid_to = ?,
                medical_report_path = ?
            WHERE exam_application_id = ?
        ");
        $stmtMedical->bind_param("sssi", $med_from, $med_to, $dbFilePath, $application_id);
    } else {
        $stmtMedical = $conn->prepare("
            INSERT INTO exam_application_medical_details
            (exam_application_id, medical_valid_from, medical_valid_to, medical_report_path)
            VALUES (?, ?, ?, ?)
        ");
        $stmtMedical->bind_param("isss", $application_id, $med_from, $med_to, $dbFilePath);
    }
    $stmtMedical->execute();
    $stmtMedical->close();

    $stmtDeleteSubjects = $conn->prepare("DELETE FROM exam_application_subjects WHERE exam_application_id = ?");
    $stmtDeleteSubjects->bind_param("i", $application_id);
    $stmtDeleteSubjects->execute();
    $stmtDeleteSubjects->close();

    $stmtInsertSubject = $conn->prepare("
        INSERT INTO exam_application_subjects
        (exam_application_id, subject_id, eligibility, examination_date, is_ca, is_end_exam, is_medical, created_at)
        VALUES (?, ?, ?, ?, 0, 0, 0, NOW())
    ");

    foreach ($modules as $module) {
        $stmtInsertSubject->bind_param(
            "iiss",
            $application_id,
            $module['subject_id'],
            $module['eligibility'],
            $module['examination_date']
        );
        $stmtInsertSubject->execute();
    }

    $stmtInsertSubject->close();

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Medical exam application updated successfully."
    ]);
} catch (Exception $e) {
    $conn->rollback();

    echo json_encode([
        "status" => "error",
        "message" => "Failed to update medical exam application."
    ]);
}

$conn->close();
?>