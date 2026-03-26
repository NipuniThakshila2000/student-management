<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: student_dashboard.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| Simple dashboard statistics from existing tables
|--------------------------------------------------------------------------
*/

$total_departments = 0;
$total_degree_programs = 0;
$total_batches = 0;
$total_students = 0;
$active_students = 0;
$recent_students = [];

/* Total Departments */
$result = $conn->query("SELECT COUNT(*) AS total FROM departments");
if ($result && $row = $result->fetch_assoc()) {
    $total_departments = (int) $row['total'];
}

/* Total Degree Programs */
$result = $conn->query("SELECT COUNT(*) AS total FROM degree_programs");
if ($result && $row = $result->fetch_assoc()) {
    $total_degree_programs = (int) $row['total'];
}

/* Total Batches */
$result = $conn->query("SELECT COUNT(*) AS total FROM batches");
if ($result && $row = $result->fetch_assoc()) {
    $total_batches = (int) $row['total'];
}

/* Total Students */
$result = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'student'");
if ($result && $row = $result->fetch_assoc()) {
    $total_students = (int) $row['total'];
}

/* Active Students */
$result = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'student' AND status = 'active'");
if ($result && $row = $result->fetch_assoc()) {
    $active_students = (int) $row['total'];
}

/* Recent Students */
$result = $conn->query("
    SELECT id, full_name, index_no, email, status, created_at
    FROM users
    WHERE role = 'student'
    ORDER BY id DESC
    LIMIT 5
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_students[] = $row;
    }
}

$current_datetime = date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

    <?php include 'includes/header.php'?>
</head>
<body>

    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'?>

    <!-- Main -->
    <div class="main-wrapper">
        <!-- Top Navbar -->
        <?php include 'includes/topbar.php'?>

        <!-- Content -->
        <div class="content-area">

            <!-- Welcome Section -->
            <div class="welcome-box mb-4">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h3 class="fw-bold mb-2">Welcome back, Admin</h3>
                        <p class="mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</p>
                        <p class="mb-0">Here is the summary of your student result management system.</p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <a href="manage_students.php" class="btn btn-light fw-semibold">
                            <i class="bi bi-plus-circle me-1"></i> Add Student
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="row g-4 mb-4">
                <div class="col-md-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Total Departments</p>
                                <h3 class="fw-bold mb-0"><?php echo $total_departments; ?></h3>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-building"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Degree Programs</p>
                                <h3 class="fw-bold mb-0"><?php echo $total_degree_programs; ?></h3>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-mortarboard"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Batches</p>
                                <h3 class="fw-bold mb-0"><?php echo $total_batches; ?></h3>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-collection"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-1">Students</p>
                                <h3 class="fw-bold mb-0"><?php echo $total_students; ?></h3>
                            </div>
                            <div class="stat-icon">
                                <i class="bi bi-people-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Row -->
            <div class="row g-4">
                <!-- Recent Students -->
                <div class="col-lg-8">
                    <div class="card dashboard-card">
                        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                            <h5 class="mb-0 fw-bold">Recent Students</h5>
                            <a href="manage_students.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body px-4 pb-4">
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Student Name</th>
                                            <th>Index No</th>
                                            <th>Email</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($recent_students)): ?>
                                            <?php foreach ($recent_students as $index => $student): ?>
                                                <tr>
                                                    <td><?php echo $index + 1; ?></td>
                                                    <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['index_no'] ?? ''); ?></td>
                                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                                    <td>
                                                        <?php if (($student['status'] ?? 'active') === 'active'): ?>
                                                            <span class="badge bg-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Inactive</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">No students found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="col-lg-4">
                    <div class="card dashboard-card mb-4">
                        <div class="card-header bg-white border-0 pt-4 px-4">
                            <h5 class="mb-0 fw-bold">Quick Actions</h5>
                        </div>
                        <div class="card-body px-4 pb-4">
                            <div class="d-grid gap-3">
                                <a href="manage_department.php" class="btn btn-outline-primary text-start">
                                    <i class="bi bi-building me-2"></i> Manage Departments
                                </a>
                                <a href="manage_students.php" class="btn btn-outline-success text-start">
                                    <i class="bi bi-people-fill me-2"></i> Manage Students
                                </a>
                                <a href="manage_department.php" class="btn btn-outline-secondary text-start">
                                    <i class="bi bi-diagram-3 me-2"></i> Academic Structure
                                </a>
                                <a href="logout.php" class="btn btn-outline-dark text-start">
                                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="card dashboard-card">
                        <div class="card-header bg-white border-0 pt-4 px-4">
                            <h5 class="mb-0 fw-bold">System Summary</h5>
                        </div>
                        <div class="card-body px-4 pb-4">
                            <div class="mb-3">
                                <small class="text-muted">Total Students</small>
                                <h6 class="fw-bold mb-0"><?php echo $total_students; ?> Students</h6>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted">Active Students</small>
                                <h6 class="fw-bold mb-0"><?php echo $active_students; ?> Students</h6>
                            </div>
                            <div class="mb-3">
                                <small class="text-muted">Degree Programs</small>
                                <h6 class="fw-bold mb-0"><?php echo $total_degree_programs; ?> Programs</h6>
                            </div>
                            <div>
                                <small class="text-muted">Current Time</small>
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($current_datetime); ?></h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Bootstrap JS -->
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