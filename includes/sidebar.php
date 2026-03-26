<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <center><img src='assets/logo.png' width='50px' height='50px'></center>
    </div>

    <ul class="nav flex-column p-3">
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>

            <li class="nav-item">
                <a href="index.php" class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['index.php']) ? 'active' : ''; ?>">
                    <i class="bi bi-house-door-fill"></i> Dashboard
                </a>
            </li>

            <li class="nav-item">
                <a href="manage_department.php" class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['manage_department.php','view_department.php','view_degree_program.php','view_batch.php','view_semester.php','view_subject.php']) ? 'active' : ''; ?>">
                    <i class="bi bi-building"></i> Manage Department
                </a>
            </li>

            <li class="nav-item">
                <a href="manage_students.php" class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['manage_students.php']) ? 'active' : ''; ?>">
                    <i class="bi bi-people-fill"></i> Students
                </a>
            </li>

            <li class="nav-item">
                <a href="manage_exam_requests.php" class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['manage_exam_requests.php', 'view_exam_request.php']) ? 'active' : ''; ?>">
                    <i class="bi bi-journal-check"></i> Exam Request
                </a>
            </li>

            <li class="nav-item">
                <a href="system_scenario.php" class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['system_scenario.php']) ? 'active' : ''; ?>">
                    <i class="bi bi-diagram-3"></i> System Scenario
                </a>
            </li>

        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'student'): ?>

            <li class="nav-item">
                <a href="student_dashboard.php" class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['student_dashboard.php']) ? 'active' : ''; ?>">
                    <i class="bi bi-house-door-fill"></i> Dashboard
                </a>
            </li>

            <li class="nav-item">
                <a href="student_results.php" class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['student_results.php']) ? 'active' : ''; ?>">
                    <i class="bi bi-file-earmark-text-fill"></i> Results
                </a>
            </li>

            <li class="nav-item">
                <a href="student_exam_applications.php" class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['student_exam_applications.php', 'student_exam_application.php']) ? 'active' : ''; ?>">
                    <i class="bi bi-journal-text"></i> Exam Application
                </a>
            </li>
        <?php endif; ?>
    </ul>
</div>
