<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$type = $_GET['type'] ?? '';

$allowed_types = [
    'first_time' => 'First Time Exam Requests',
    'medical'    => 'Medical Exam Requests',
    'repeat'     => 'Repeat Exam Requests'
];

if (!array_key_exists($type, $allowed_types)) {
    header("Location: student_exam_applications.php");
    exit;
}

$page_title = $allowed_types[$type];
$applications = [];

$stmt = $conn->prepare("
    SELECT 
        ea.*,
        dp.degree_program_name,
        dp.degree_program_code,
        s.semester_name,
        u.index_no AS student_index_no
    FROM exam_applications ea
    INNER JOIN degree_programs dp ON dp.id = ea.degree_program_id
    INNER JOIN semesters s ON s.id = ea.semester_id
    INNER JOIN users u ON u.id = ea.user_id
    WHERE ea.user_id = ?
      AND ea.application_type = ?
      AND ea.deleted_at IS NULL
    ORDER BY ea.id DESC
");
$stmt->bind_param("is", $user_id, $type);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $applications[] = $row;
}
$stmt->close();

$apply_url = '';
$apply_enabled = false;
$apply_note = '';

if ($type === 'first_time') {
    $apply_enabled = true;
    $apply_url = 'student_exam_application.php?type=first_time';
} elseif ($type === 'medical') {
    $apply_enabled = true;
    $apply_url = 'student_medical_exam_application.php?type=medical';
} elseif ($type === 'repeat') {
    $apply_enabled = true;
    $apply_url = 'student_repeat_exam_application.php?type=repeat';
}

function applicationTypeLabel($type) {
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
                    <p class="mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                    <p class="mb-0">View your <?php echo strtolower(htmlspecialchars(applicationTypeLabel($type))); ?> exam applications here.</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="student_exam_applications.php" class="btn btn-light fw-semibold me-2">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>

                    <?php if ($apply_enabled): ?>
                        <a href="<?php echo htmlspecialchars($apply_url); ?>" class="btn btn-primary fw-semibold">
                            <i class="bi bi-plus-circle me-1"></i> Apply New
                        </a>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary fw-semibold" disabled>
                            <i class="bi bi-plus-circle me-1"></i> Apply New
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!$apply_enabled && $apply_note !== ''): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($apply_note); ?></div>
        <?php endif; ?>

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
                                <th>Course</th>
                                <th>Semester</th>
                                <th>Index No</th>
                                <th>Type</th>
                                <th>Review Status</th>
                                <th>Applied Date</th>
                                <th style="width: 220px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($applications)): ?>
                                <?php foreach ($applications as $index => $app): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars(($app['degree_program_name'] ?? '') . ' (' . ($app['degree_program_code'] ?? '') . ')'); ?></td>
                                        <td><?php echo htmlspecialchars($app['semester_name'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($app['student_index_no'] ?? ''); ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo htmlspecialchars(applicationTypeLabel($app['application_type'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (($app['submit_status'] ?? '') === 'pending'): ?>
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            <?php elseif (($app['submit_status'] ?? '') === 'approved'): ?>
                                                <span class="badge bg-success">Approved</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($app['created_at']); ?></td>
                                        <td>
                                            <?php if ($type === 'first_time'): ?>
                                                <a href="view_exam_request.php?id=<?php echo (int)$app['id']; ?>" class="btn btn-sm btn-info text-white">
                                                    <i class="bi bi-eye"></i>
                                                </a>

                                                <?php if (($app['submit_status'] ?? '') !== 'approved'): ?>
                                                    <a href="edit_first_time_exam_application.php?id=<?php echo (int)$app['id']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <button 
                                                        type="button"
                                                        class="btn btn-sm btn-danger delete-app-btn"
                                                        data-id="<?php echo (int)$app['id']; ?>"
                                                        data-type="<?php echo htmlspecialchars($type); ?>"
                                                    >
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-secondary" disabled>
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-secondary" disabled>
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>

                                            <?php elseif ($type === 'medical'): ?>
                                                <a href="view_medical_exam.php?id=<?php echo (int)$app['id']; ?>" class="btn btn-sm btn-info text-white">
                                                    <i class="bi bi-eye"></i>
                                                </a>

                                                <?php if (($app['submit_status'] ?? '') !== 'approved'): ?>
                                                    <a href="edit_medical_exam_application.php?id=<?php echo (int)$app['id']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <button 
                                                        type="button"
                                                        class="btn btn-sm btn-danger delete-app-btn"
                                                        data-id="<?php echo (int)$app['id']; ?>"
                                                        data-type="<?php echo htmlspecialchars($type); ?>"
                                                    >
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-secondary" disabled>
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-secondary" disabled>
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>

                                            <?php elseif ($type === 'repeat'): ?>
                                                <a href="view_repeat_exam.php?id=<?php echo (int)$app['id']; ?>" class="btn btn-sm btn-info text-white">
                                                    <i class="bi bi-eye"></i>
                                                </a>

                                                <?php if (($app['submit_status'] ?? '') !== 'approved'): ?>
                                                    <a href="edit_repeat_exam_application.php?id=<?php echo (int)$app['id']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <button 
                                                        type="button"
                                                        class="btn btn-sm btn-danger delete-app-btn"
                                                        data-id="<?php echo (int)$app['id']; ?>"
                                                        data-type="<?php echo htmlspecialchars($type); ?>"
                                                    >
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-secondary" disabled>
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-secondary" disabled>
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>

                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No exam applications found.</td>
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
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');

if (menuToggle) {
    menuToggle.addEventListener('click', function () {
        sidebar.classList.toggle('show');
    });
}

$(document).on('click', '.delete-app-btn', function () {
    const applicationId = $(this).data('id');
    const type = $(this).data('type');

    Swal.fire({
        title: 'Delete this application?',
        text: 'This action will remove the application.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'exam_application/delete_exam_application.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    application_id: applicationId
                },
                success: function(response) {
                    if (response.status === 'success') {
                        Swal.fire('Deleted', response.message, 'success').then(() => {
                            window.location.href = 'student_exam_applications_list.php?type=' + encodeURIComponent(type);
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Something went wrong while deleting.', 'error');
                }
            });
        }
    });
});
</script>
</body>
</html>