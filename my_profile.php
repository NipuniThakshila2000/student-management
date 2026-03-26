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
    SELECT id, full_name, email, role, nic, index_no, address, telephone_no, created_at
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
    <title>My Profile</title>
    <?php include 'includes/header.php'; ?>

    <style>
        .profile-action-wrap {
            display: flex;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
        }

        .profile-avatar-large {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0d2c6c, #2b62b5);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
            font-weight: 700;
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
        }

        @media (max-width: 767.98px) {
            .profile-action-wrap {
                justify-content: flex-start;
                margin-top: 12px;
            }

            .profile-action-wrap .btn {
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
                    <h3 class="fw-bold mb-2">My Profile</h3>
                    <p class="mb-0">View your account information and personal details.</p>
                </div>
                <div class="col-md-4">
                    <div class="profile-action-wrap">
                        <a href="<?php echo $back_url; ?>" class="btn btn-light fw-semibold">
                            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-4">
                <div class="card dashboard-card h-100">
                    <div class="card-body p-4 text-center">
                        <div class="d-flex justify-content-center mb-3">
                            <div class="profile-avatar-large">
                                <?php echo strtoupper(substr($user['full_name'] ?? 'A', 0, 1)); ?>
                            </div>
                        </div>

                        <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($user['full_name'] ?? ''); ?></h4>
                        <p class="text-muted mb-2"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                        <span class="badge bg-primary text-uppercase">
                            <?php echo htmlspecialchars($user['role'] ?? ''); ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-xl-8">
                <div class="card dashboard-card h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4">
                        <h5 class="mb-0 fw-bold">User Details</h5>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <p class="text-muted mb-1">Full Name</p>
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($user['full_name'] ?? 'N/A'); ?></h6>
                            </div>

                            <div class="col-md-6">
                                <p class="text-muted mb-1">Email</p>
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></h6>
                            </div>

                            <div class="col-md-6">
                                <p class="text-muted mb-1">Role</p>
                                <h6 class="fw-bold mb-0 text-capitalize"><?php echo htmlspecialchars($user['role'] ?? 'N/A'); ?></h6>
                            </div>

                            <div class="col-md-6">
                                <p class="text-muted mb-1">NIC</p>
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($user['nic'] ?? 'N/A'); ?></h6>
                            </div>

                            <div class="col-md-6">
                                <p class="text-muted mb-1">Index Number</p>
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($user['index_no'] ?? 'N/A'); ?></h6>
                            </div>

                            <div class="col-md-6">
                                <p class="text-muted mb-1">Telephone Number</p>
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($user['telephone_no'] ?? 'N/A'); ?></h6>
                            </div>

                            <div class="col-md-12">
                                <p class="text-muted mb-1">Address</p>
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($user['address'] ?? 'N/A'); ?></h6>
                            </div>

                            <div class="col-md-6">
                                <p class="text-muted mb-1">Joined Date</p>
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($user['created_at'] ?? 'N/A'); ?></h6>
                            </div>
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