<?php
require_once 'auth/auth_check.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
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
                    <h3 class="fw-bold mb-2">Student Dashboard</h3>
                    <p class="mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                    <p class="mb-0">Index No: <?php echo htmlspecialchars($_SESSION['index_no'] ?? ''); ?></p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="student_results.php" class="btn btn-light fw-semibold">
                        <i class="bi bi-file-earmark-text me-1"></i> View Results
                    </a>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Student Name</p>
                        <h4 class="fw-bold"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h4>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Index Number</p>
                        <h5 class="fw-bold"><?php echo htmlspecialchars($_SESSION['index_no'] ?? ''); ?></h5>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Email</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($_SESSION['email']); ?></h6>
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