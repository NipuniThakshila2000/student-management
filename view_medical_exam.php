<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'student'], true)) {
    header("Location: index.php");
    exit;
}

$current_role = $_SESSION['role'];
$current_user_id = (int) ($_SESSION['user_id'] ?? 0);

$application_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($application_id <= 0) {
    header("Location: " . ($current_role === 'admin' ? 'manage_exam_requests.php' : 'student_exam_applications.php'));
    exit;
}

function examTypeLabel($type) {
    if ($type === 'first_time') return 'First Time';
    if ($type === 'medical') return 'Medical';
    if ($type === 'repeat') return 'Repeat';
    return ucfirst((string)$type);
}

/* =========================
   Load main application
========================= */
$sql = "
    SELECT 
        ea.id,
        ea.user_id,
        ea.degree_program_id,
        ea.batch_id,
        ea.semester_id,
        ea.application_type,
        ea.status,
        ea.submit_status,
        ea.rejection_reason,
        ea.created_at,
        ea.updated_at,
        dp.degree_program_name,
        dp.degree_program_code,
        b.batch_name,
        s.semester_name,
        u.full_name AS student_name,
        u.index_no AS student_index_no,
        u.nic AS student_nic,
        u.telephone_no AS student_telephone_no,
        u.email AS student_email,
        u.student_id_no AS student_id_no,
        u.address AS student_address
    FROM exam_applications ea
    INNER JOIN users u ON u.id = ea.user_id
    INNER JOIN degree_programs dp ON dp.id = ea.degree_program_id
    INNER JOIN batches b ON b.id = ea.batch_id
    INNER JOIN semesters s ON s.id = ea.semester_id
    WHERE ea.id = ?
      AND ea.application_type = 'medical'
      AND ea.deleted_at IS NULL
";

if ($current_role === 'student') {
    $sql .= " AND ea.user_id = ? ";
}

$sql .= " LIMIT 1 ";

$stmt = $conn->prepare($sql);

if ($current_role === 'student') {
    $stmt->bind_param("ii", $application_id, $current_user_id);
} else {
    $stmt->bind_param("i", $application_id);
}

$stmt->execute();
$result = $stmt->get_result();
$application = $result->fetch_assoc();
$stmt->close();

if (!$application) {
    header("Location: " . ($current_role === 'admin' ? 'manage_exam_requests.php' : 'student_exam_applications.php'));
    exit;
}

/* =========================
   Load medical details
========================= */
$medical_detail = null;
$stmt = $conn->prepare("
    SELECT emd.*
    FROM exam_application_medical_details emd
    WHERE emd.exam_application_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $application_id);
$stmt->execute();
$result = $stmt->get_result();
$medical_detail = $result->fetch_assoc();
$stmt->close();

/* =========================
   Load requested medical modules
========================= */
$medical_modules = [];
$stmt = $conn->prepare("
    SELECT 
        eas.id,
        eas.eligibility,
        eas.examination_date,
        sub.subject_code,
        sub.subject_name
    FROM exam_application_subjects eas
    INNER JOIN subjects sub ON sub.id = eas.subject_id
    WHERE eas.exam_application_id = ?
    ORDER BY sub.subject_code ASC, sub.subject_name ASC
");
$stmt->bind_param("i", $application_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $medical_modules[] = $row;
}
$stmt->close();

$total_requested_modules = count($medical_modules);

$back_url = $current_role === 'admin'
    ? 'manage_exam_requests_list.php?type=medical'
    : 'student_exam_applications_list.php?type=medical';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Medical Exam Request</title>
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
                    <h3 class="fw-bold mb-2">Medical Exam Request Details</h3>
                    <p class="mb-0">Student: <?php echo htmlspecialchars($application['student_name'] ?? ''); ?></p>
                    <p class="mb-0">Index No: <?php echo htmlspecialchars($application['student_index_no'] ?? ''); ?></p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="<?php echo htmlspecialchars($back_url); ?>" class="btn btn-light fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Student Name</p>
                        <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($application['student_name'] ?? ''); ?></h6>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Index No</p>
                        <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($application['student_index_no'] ?? ''); ?></h6>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Review Status</p>
                        <h6 class="fw-bold mb-0">
                            <?php if (($application['submit_status'] ?? '') === 'pending'): ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php elseif (($application['submit_status'] ?? '') === 'approved'): ?>
                                <span class="badge bg-success">Approved</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Rejected</span>
                            <?php endif; ?>
                        </h6>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card dashboard-card h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Application Details</h5>
                    </div>
                    <div class="card-body px-4 pb-4">

                        <div class="mb-3">
                            <small class="text-muted">Application Type</small>
                            <div class="fw-bold"><?php echo htmlspecialchars(examTypeLabel($application['application_type'])); ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Degree Program</small>
                            <div class="fw-bold">
                                <?php echo htmlspecialchars(($application['degree_program_name'] ?? '') . ' (' . ($application['degree_program_code'] ?? '') . ')'); ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Batch</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($application['batch_name'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Semester</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($application['semester_name'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">NIC</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($application['student_nic'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Telephone</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($application['student_telephone_no'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Email</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($application['student_email'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Student ID No</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($application['student_id_no'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Record Status</small>
                            <div class="fw-bold">
                                <?php if (($application['status'] ?? '') === 'active'): ?>
                                    <span class="badge bg-primary">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-0">
                            <small class="text-muted">Address</small>
                            <div class="fw-bold"><?php echo nl2br(htmlspecialchars($application['student_address'] ?? '')); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card dashboard-card h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Medical Exam Details</h5>
                    </div>
                    <div class="card-body px-4 pb-4">

                        <div class="mb-3">
                            <small class="text-muted">Registration / Index No</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($application['student_index_no'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Batch</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($application['batch_name'] ?? ''); ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Medical Validity</small>
                            <div class="fw-bold">
                                <?php echo htmlspecialchars($medical_detail['medical_valid_from'] ?? ''); ?>
                                <?php if (!empty($medical_detail['medical_valid_from']) || !empty($medical_detail['medical_valid_to'])): ?>
                                    to
                                <?php endif; ?>
                                <?php echo htmlspecialchars($medical_detail['medical_valid_to'] ?? ''); ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Requested Module Count</small>
                            <div class="fw-bold"><?php echo (int) $total_requested_modules; ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Submitted Date</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($application['created_at'] ?? ''); ?></div>
                        </div>

                        <div class="mb-0">
                            <small class="text-muted">Medical Report</small>
                            <div class="fw-bold">
                                <?php if (!empty($medical_detail['medical_report_path'])): ?>
                                    <a href="<?php echo htmlspecialchars($medical_detail['medical_report_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                                        <i class="bi bi-file-earmark-medical me-1"></i> View Medical Report
                                    </a>
                                <?php else: ?>
                                    Not uploaded
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3 mt-2">
                            <small class="text-muted">Current Review Status</small>
                            <div class="fw-bold">
                                <?php if (($application['submit_status'] ?? '') === 'pending'): ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php elseif (($application['submit_status'] ?? '') === 'approved'): ?>
                                    <span class="badge bg-success">Approved</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Rejected</span>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card dashboard-card">
                    <div class="card-header bg-white border-0 pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Requested Modules</h5>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">No.</th>
                                        <th style="width: 180px;">Module Code</th>
                                        <th>Module Name</th>
                                        <th style="width: 180px;">Eligibility</th>
                                        <th style="width: 180px;">Examination Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($medical_modules)): ?>
                                        <?php foreach ($medical_modules as $index => $module): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($module['subject_code'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($module['subject_name'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($module['eligibility'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($module['examination_date'] ?? ''); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No requested modules found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (($application['submit_status'] ?? '') === 'rejected' && !empty($application['rejection_reason'])): ?>
            <div class="card dashboard-card mb-4">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h5 class="mb-0 fw-bold text-danger">Rejection Reason</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <?php echo nl2br(htmlspecialchars($application['rejection_reason'])); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($current_role === 'admin'): ?>
        <div class="card dashboard-card">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h5 class="mb-0 fw-bold">Review Action</h5>
            </div>
            <div class="card-body px-4 pb-4">
                <?php if (($application['submit_status'] ?? '') === 'pending'): ?>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-success" id="approveBtn">
                            <i class="bi bi-check-circle me-1"></i> Approve
                        </button>

                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                            <i class="bi bi-x-circle me-1"></i> Reject
                        </button>
                    </div>
                <?php else: ?>
                    <div class="text-muted">This application has already been reviewed.</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php if ($current_role === 'admin'): ?>
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="rejectForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reject Application</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="application_id" value="<?php echo (int) $application['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Reason</label>
                    <textarea name="rejection_reason" class="form-control" rows="4" required></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-danger" id="rejectBtn">Reject</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<?php if ($current_role === 'admin'): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php endif; ?>

<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');

if (menuToggle) {
    menuToggle.addEventListener('click', function () {
        sidebar.classList.toggle('show');
    });
}
</script>

<?php if ($current_role === 'admin'): ?>
<script>
$("#approveBtn").on("click", function(){
    Swal.fire({
        title: "Approve this application?",
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Yes, approve"
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "exam_application/update_exam_request_status.php",
                type: "POST",
                data: {
                    application_id: <?php echo (int) $application['id']; ?>,
                    status: "approved"
                },
                dataType: "json",
                success: function(response){
                    if (response.status === "success") {
                        Swal.fire("Approved", response.message, "success").then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire("Error", response.message, "error");
                    }
                },
                error: function(){
                    Swal.fire("Error", "Something went wrong.", "error");
                }
            });
        }
    });
});

$("#rejectForm").on("submit", function(e){
    e.preventDefault();

    let btn = $("#rejectBtn");
    btn.prop("disabled", true).text("Rejecting...");

    $.ajax({
        url: "exam_application/update_exam_request_status.php",
        type: "POST",
        data: $(this).serialize() + "&status=rejected",
        dataType: "json",
        success: function(response){
            if (response.status === "success") {
                Swal.fire("Rejected", response.message, "success").then(() => {
                    location.reload();
                });
            } else {
                Swal.fire("Error", response.message, "error");
            }
        },
        error: function(){
            Swal.fire("Error", "Something went wrong.", "error");
        },
        complete: function(){
            btn.prop("disabled", false).text("Reject");
        }
    });
});
</script>
<?php endif; ?>
</body>
</html>