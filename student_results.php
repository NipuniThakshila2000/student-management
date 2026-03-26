<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$student_index_no = trim($_SESSION['index_no'] ?? '');

if ($student_index_no === '') {
    die("Student index number not found in your account.");
}

$student_info = null;
$stmtStudent = $conn->prepare("SELECT full_name, email, index_no, address FROM users WHERE id = ? AND role = 'student' LIMIT 1");
$stmtStudent->bind_param("i", $_SESSION['user_id']);
$stmtStudent->execute();
$resStudent = $stmtStudent->get_result();
$student_info = $resStudent->fetch_assoc();
$stmtStudent->close();

$results = [];
$stmt = $conn->prepare("
    SELECT 
        sm.student_index_number,
        sm.grade,
        sm.created_at AS result_created_at,
        sub.subject_name,
        s.semester_name,
        b.batch_name,
        dp.degree_program_name,
        dp.degree_program_code,
        d.department_name,
        d.department_code
    FROM subject_marks sm
    INNER JOIN subjects sub ON sub.id = sm.subject_id
    INNER JOIN semesters s ON s.id = sub.semester_id
    INNER JOIN batches b ON b.id = s.batch_id
    INNER JOIN degree_programs dp ON dp.id = b.degree_program_id
    INNER JOIN departments d ON d.id = dp.department_id
    WHERE sm.student_index_number = ?
    ORDER BY b.batch_name ASC, s.id ASC, sub.subject_name ASC
");
$stmt->bind_param("s", $student_index_no);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $results[] = $row;
}
$stmt->close();

$transcriptHeader = null;
if (!empty($results)) {
    $transcriptHeader = $results[0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Results</title>
    <?php include 'includes/header.php'?>

    <style>
        .transcript-action-wrap {
            display: flex;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
        }

        .transcript-action-wrap .btn {
            white-space: nowrap;
        }

        @media (max-width: 767.98px) {
            .transcript-action-wrap {
                justify-content: flex-start;
                margin-top: 12px;
            }

            .transcript-action-wrap .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'?>

<div class="main-wrapper">
    <?php include 'includes/topbar.php'?>

    <div class="content-area">

        <div class="welcome-box mb-4">
            <div class="row align-items-center g-3">
                <div class="col-md-8 col-lg-9">
                    <h3 class="fw-bold mb-2">Academic Transcript</h3>
                    <p class="mb-0">Student: <?php echo htmlspecialchars($student_info['full_name'] ?: ''); ?></p>
                    <p class="mb-0">Index Number: <?php echo htmlspecialchars($student_index_no); ?></p>
                    <p class="mb-0">Email: <?php echo htmlspecialchars($student_info['email'] ?? ''); ?></p>
                </div>

                <div class="col-md-4 col-lg-3">
                    <div class="transcript-action-wrap">
                        <a href="https://manula-sameera.github.io/GpaCal/" target="_blank" rel="noopener noreferrer" class="btn btn-light fw-semibold">
                            <i class="bi bi-calculator me-1"></i> Calculate GPA
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($transcriptHeader): ?>
            <div class="row g-4 mb-4">
                <div class="col-md-6 col-xl-3">
                    <div class="card dashboard-card">
                        <div class="card-body p-4">
                            <p class="text-muted mb-1">Department</p>
                            <h6 class="fw-bold mb-0">
                                <?php echo htmlspecialchars($transcriptHeader['department_name']); ?>
                                (<?php echo htmlspecialchars($transcriptHeader['department_code']); ?>)
                            </h6>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="card dashboard-card">
                        <div class="card-body p-4">
                            <p class="text-muted mb-1">Degree Program</p>
                            <h6 class="fw-bold mb-0">
                                <?php echo htmlspecialchars($transcriptHeader['degree_program_name']); ?>
                                (<?php echo htmlspecialchars($transcriptHeader['degree_program_code']); ?>)
                            </h6>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="card dashboard-card">
                        <div class="card-body p-4">
                            <p class="text-muted mb-1">Batch</p>
                            <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($transcriptHeader['batch_name']); ?></h6>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="card dashboard-card">
                        <div class="card-body p-4">
                            <p class="text-muted mb-1">Total Results</p>
                            <h4 class="fw-bold mb-0"><?php echo count($results); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-12">
                <div class="card dashboard-card">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Results Sheet</h5>
                        <span class="badge bg-primary"><?php echo count($results); ?> Records</span>
                    </div>

                    <div class="card-body px-4 pb-4">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">#</th>
                                        <th>Batch</th>
                                        <th>Semester</th>
                                        <th>Subject</th>
                                        <th>Grade</th>
                                        <th style="width: 180px;">Updated Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($results)): ?>
                                        <?php foreach ($results as $index => $row): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($row['batch_name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['semester_name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                                                <td><span class="badge bg-success"><?php echo htmlspecialchars($row['grade']); ?></span></td>
                                                <td><?php echo htmlspecialchars($row['result_created_at']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No results found for your index number.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');

if (menuToggle) {
    menuToggle.addEventListener('click', function () {
        sidebar.classList.toggle('show');
    });
}
</script>
</body>
</html>