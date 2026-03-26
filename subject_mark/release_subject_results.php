<?php
require_once '../auth/auth_check.php';
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized access.'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request method.'
    ]);
    exit;
}

$subject_id = isset($_POST['subject_id']) ? (int) $_POST['subject_id'] : 0;

if ($subject_id <= 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid subject ID.'
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| Load PHPMailer
|--------------------------------------------------------------------------
| composer require phpmailer/phpmailer
*/
require_once dirname(__DIR__) . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mailConfig = require dirname(__DIR__) . '/config/mail_config.php';

/*
|--------------------------------------------------------------------------
| Get subject details
|--------------------------------------------------------------------------
*/
$stmtSubject = $conn->prepare("
    SELECT sub.id, sub.subject_name, s.semester_name, b.batch_name, dp.degree_program_name
    FROM subjects sub
    INNER JOIN semesters s ON s.id = sub.semester_id
    INNER JOIN batches b ON b.id = s.batch_id
    INNER JOIN degree_programs dp ON dp.id = b.degree_program_id
    WHERE sub.id = ?
    LIMIT 1
");
$stmtSubject->bind_param("i", $subject_id);
$stmtSubject->execute();
$subjectResult = $stmtSubject->get_result();
$subject = $subjectResult->fetch_assoc();
$stmtSubject->close();

if (!$subject) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Subject not found.'
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| Get matched students by subject mark index number -> users.index_no
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT 
        sm.student_index_number,
        sm.grade,
        u.full_name,
        u.email
    FROM subject_marks sm
    INNER JOIN users u ON u.index_no = sm.student_index_number
    WHERE sm.subject_id = ?
      AND u.role = 'student'
      AND u.status = 'active'
      AND u.email IS NOT NULL
      AND u.email <> ''
    ORDER BY sm.id ASC
");
$stmt->bind_param("i", $subject_id);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
$stmt->close();

/*
|--------------------------------------------------------------------------
| Count all marks
|--------------------------------------------------------------------------
*/
$stmtCountAll = $conn->prepare("SELECT COUNT(*) AS total_marks FROM subject_marks WHERE subject_id = ?");
$stmtCountAll->bind_param("i", $subject_id);
$stmtCountAll->execute();
$countAllResult = $stmtCountAll->get_result()->fetch_assoc();
$stmtCountAll->close();

$totalMarks = (int)($countAllResult['total_marks'] ?? 0);

if ($totalMarks === 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'No grades found for this subject.'
    ]);
    exit;
}

$matchedCount = count($students);
$sentCount = 0;
$failedCount = 0;
$failedEmails = [];

foreach ($students as $student) {
    $studentName  = $student['full_name'];
    $studentEmail = $student['email'];
    $studentIndex = $student['student_index_number'];
    $grade        = $student['grade'];

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $mailConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $mailConfig['username'];
        $mail->Password   = $mailConfig['password'];
        $mail->SMTPSecure = $mailConfig['encryption'] === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int)$mailConfig['port'];

        $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
        $mail->addAddress($studentEmail, $studentName);

        $mail->isHTML(true);
        $mail->Subject = 'Result Released - ' . $subject['subject_name'];

        $body = '
            <div style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #222; line-height: 1.7;">
                <p>Dear ' . htmlspecialchars($studentName) . ',</p>

                <p>Your result has been released for the following subject.</p>

                <table cellpadding="8" cellspacing="0" border="1" style="border-collapse: collapse; width: 100%; max-width: 650px;">
                    <tr>
                        <td><strong>Subject</strong></td>
                        <td>' . htmlspecialchars($subject['subject_name']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Degree Program</strong></td>
                        <td>' . htmlspecialchars($subject['degree_program_name']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Batch</strong></td>
                        <td>' . htmlspecialchars($subject['batch_name']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Semester</strong></td>
                        <td>' . htmlspecialchars($subject['semester_name']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Student Index Number</strong></td>
                        <td>' . htmlspecialchars($studentIndex) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Grade</strong></td>
                        <td>' . htmlspecialchars($grade) . '</td>
                    </tr>
                </table>

                <p style="margin-top: 20px;">
                    Please log in to the system for more details.
                </p>

                <p>Thank you,<br>' . htmlspecialchars($mailConfig['from_name']) . '</p>
            </div>
        ';

        $altBody = "Dear {$studentName},\n\n"
            . "Your result has been released.\n\n"
            . "Subject: {$subject['subject_name']}\n"
            . "Degree Program: {$subject['degree_program_name']}\n"
            . "Batch: {$subject['batch_name']}\n"
            . "Semester: {$subject['semester_name']}\n"
            . "Student Index Number: {$studentIndex}\n"
            . "Grade: {$grade}\n\n"
            . "Please log in to the system for more details.\n\n"
            . "Thank you,\n"
            . $mailConfig['from_name'];

        $mail->Body    = $body;
        $mail->AltBody = $altBody;

        $mail->send();
        $sentCount++;
    } catch (Exception $e) {
        $failedCount++;
        $failedEmails[] = $studentEmail . ' (' . $studentIndex . ')';
    }
}

$notMatchedCount = $totalMarks - $matchedCount;

$message = "
    Total grade records: <b>{$totalMarks}</b><br>
    Matched student accounts: <b>{$matchedCount}</b><br>
    Emails sent successfully: <b>{$sentCount}</b><br>
    Not matched with users table: <b>{$notMatchedCount}</b><br>
    Failed email sends: <b>{$failedCount}</b>
";

if (!empty($failedEmails)) {
    $message .= "<br><br><b>Failed recipients:</b><br>" . implode("<br>", array_map('htmlspecialchars', $failedEmails));
}

echo json_encode([
    'status' => 'success',
    'message' => $message
]);
exit;