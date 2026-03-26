<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: student_dashboard.php");
    exit;
}

$type = $_GET['type'] ?? '';

$allowed_types = [
    'first_time' => 'First Time Exam Requests',
    'medical'    => 'Medical Exam Requests',
    'repeat'     => 'Repeat Exam Requests'
];

if (!array_key_exists($type, $allowed_types)) {
    header("Location: manage_exam_requests.php");
    exit;
}

$page_title = $allowed_types[$type];

$applications = [];
$stmt = $conn->prepare("
    SELECT 
        ea.id,
        ea.application_type,
        ea.status,
        ea.submit_status,
        ea.created_at,
        u.full_name AS student_name,
        u.index_no AS student_index_no,
        dp.degree_program_name,
        dp.degree_program_code,
        b.batch_name,
        s.semester_name
    FROM exam_applications ea
    INNER JOIN users u ON u.id = ea.user_id
    INNER JOIN degree_programs dp ON dp.id = ea.degree_program_id
    INNER JOIN batches b ON b.id = ea.batch_id
    INNER JOIN semesters s ON s.id = ea.semester_id
    WHERE ea.application_type = ?
      AND ea.status = 'active'
      AND ea.deleted_at IS NULL
    ORDER BY ea.id DESC
");
$stmt->bind_param("s", $type);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $applications[] = $row;
}
$stmt->close();

function examTypeLabel($type) {
    if ($type === 'first_time') return 'First Time';
    if ($type === 'medical') return 'Medical';
    if ($type === 'repeat') return 'Repeat';
    return ucfirst((string)$type);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <?php include 'includes/header.php'?>
</head>
<body>

<?php include 'includes/sidebar.php'?>

<div class="main-wrapper">
    <?php include 'includes/topbar.php'?>

    <div class="content-area">

        <div class="welcome-box mb-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h3 class="fw-bold mb-2"><?php echo htmlspecialchars($page_title); ?></h3>
                    <p class="mb-0">Review and manage <?php echo strtolower(htmlspecialchars($page_title)); ?>.</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="manage_exam_requests.php" class="btn btn-light fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>
        </div>

        <div class="card dashboard-card">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                <h5 class="mb-0 fw-bold"><?php echo htmlspecialchars($page_title); ?></h5>
                <span class="badge bg-primary"><?php echo count($applications); ?> Total</span>
            </div>

            <div class="card-body px-4 pb-4">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Index No</th>
                                <th>Course</th>
                                <th>Batch</th>
                                <th>Semester</th>
                                <th>Type</th>
                                <th>Submit Status</th>
                                <th>Applied Date</th>
                                <th style="width:120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($applications)): ?>
                                <?php foreach ($applications as $index => $app): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($app['student_name'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($app['student_index_no'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars(($app['degree_program_name'] ?? '') . ' (' . ($app['degree_program_code'] ?? '') . ')'); ?></td>
                                        <td><?php echo htmlspecialchars($app['batch_name'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($app['semester_name'] ?? ''); ?></td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars(examTypeLabel($app['application_type'])); ?></span>
                                        </td>
                                        <td>
                                            <?php if (($app['submit_status'] ?? '') === 'pending'): ?>
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            <?php elseif (($app['submit_status'] ?? '') === 'approved'): ?>
                                                <span class="badge bg-success">Approved</span>
                                            <?php elseif (($app['submit_status'] ?? '') === 'rejected'): ?>
                                                <span class="badge bg-danger">Rejected</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($app['submit_status'] ?? 'Unknown'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($app['created_at']); ?></td>
                                        <td>
                                            <?php if ($app['application_type'] === 'repeat'): ?>
                                                <a href="view_repeat_exam.php?id=<?php echo (int) $app['id']; ?>" class="btn btn-sm btn-info text-white">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            <?php elseif ($app['application_type'] === 'medical'): ?>
                                                <a href="view_medical_exam.php?id=<?php echo (int) $app['id']; ?>" class="btn btn-sm btn-info text-white">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="view_exam_request.php?id=<?php echo (int) $app['id']; ?>" class="btn btn-sm btn-info text-white">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center text-muted">No exam requests found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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