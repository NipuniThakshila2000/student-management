<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$first_time_total = 0;
$medical_total = 0;
$repeat_total = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM exam_applications
    WHERE user_id = ? AND application_type = 'first_time' AND deleted_at IS NULL
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $first_time_total = (int) $row['total'];
}
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM exam_applications
    WHERE user_id = ? AND application_type = 'medical' AND deleted_at IS NULL
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $medical_total = (int) $row['total'];
}
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM exam_applications
    WHERE user_id = ? AND application_type = 'repeat' AND deleted_at IS NULL
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $repeat_total = (int) $row['total'];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Applications</title>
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
                    <h3 class="fw-bold mb-2">Exam Application Dashboard</h3>
                    <p class="mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Student'); ?></p>
                    <p class="mb-0">View your examination requests by application type.</p>
                </div>
            </div>
        </div>

        <div class="row g-4">

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="text-muted mb-1">First Time Exam Request</p>
                                <h2 class="fw-bold mb-0"><?php echo $first_time_total; ?></h2>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-journal-check"></i>
                            </div>
                        </div>

                        <p class="text-muted small mb-3">View all first-time exam applications you have submitted.</p>

                        <a href="student_exam_applications_list.php?type=first_time" class="btn btn-primary btn-sm">
                            <i class="bi bi-eye me-1"></i> View
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="text-muted mb-1">Medical Exam Request</p>
                                <h2 class="fw-bold mb-0"><?php echo $medical_total; ?></h2>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-heart-pulse"></i>
                            </div>
                        </div>

                        <p class="text-muted small mb-3">View all medical exam applications you have submitted.</p>

                        <a href="student_exam_applications_list.php?type=medical" class="btn btn-primary btn-sm">
                            <i class="bi bi-eye me-1"></i> View
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <p class="text-muted mb-1">Repeat Exam Request</p>
                                <h2 class="fw-bold mb-0"><?php echo $repeat_total; ?></h2>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-arrow-repeat"></i>
                            </div>
                        </div>

                        <p class="text-muted small mb-3">View all repeat exam applications you have submitted.</p>

                        <a href="student_exam_applications_list.php?type=repeat" class="btn btn-primary btn-sm">
                            <i class="bi bi-eye me-1"></i> View
                        </a>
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