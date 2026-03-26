<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$back_url = ($role === 'student') ? 'student_dashboard.php' : 'index.php';

$stmt = $conn->prepare("
    SELECT id, full_name, email, role
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings</title>
    <?php include 'includes/header.php'; ?>

    <style>
        .settings-action-wrap {
            display: flex;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
        }

        @media (max-width: 767.98px) {
            .settings-action-wrap {
                justify-content: flex-start;
                margin-top: 12px;
            }

            .settings-action-wrap .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="main-wrapper">
    <?php include 'includes/topbar.php'; ?>

    <div class="content-area">

        <div class="welcome-box mb-4">
            <div class="row align-items-center g-3">
                <div class="col-md-8">
                    <h3 class="fw-bold mb-2">Account Settings</h3>
                    <p class="mb-0">Manage your account security settings.</p>
                </div>
                <div class="col-md-4">
                    <div class="settings-action-wrap">
                        <a href="<?php echo $back_url; ?>" class="btn btn-light fw-semibold">
                            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($_SESSION['password_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php
                echo htmlspecialchars($_SESSION['password_success']);
                unset($_SESSION['password_success']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['password_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php
                echo htmlspecialchars($_SESSION['password_error']);
                unset($_SESSION['password_error']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">User</p>
                        <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                        <p class="mb-1"><?php echo htmlspecialchars($user['email']); ?></p>
                        <span class="badge bg-primary text-uppercase">
                            <?php echo htmlspecialchars($user['role']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card dashboard-card">
                    <div class="card-header bg-white border-0 pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Change Password</h5>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <form action="./update_password.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary fw-semibold">
                                    <i class="bi bi-shield-lock me-1"></i> Update Password
                                </button>
                            </div>
                        </form>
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