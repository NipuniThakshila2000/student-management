<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$semester_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($semester_id <= 0) {
    header("Location: manage_department.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT s.*, b.batch_name, b.degree_program_id, dp.degree_program_name, d.department_name
    FROM semesters s
    INNER JOIN batches b ON b.id = s.batch_id
    INNER JOIN degree_programs dp ON dp.id = b.degree_program_id
    INNER JOIN departments d ON d.id = dp.department_id
    WHERE s.id = ?
");
$stmt->bind_param("i", $semester_id);
$stmt->execute();
$result = $stmt->get_result();
$semester = $result->fetch_assoc();
$stmt->close();

if (!$semester) {
    header("Location: manage_department.php");
    exit;
}

$subjects = [];
$stmt2 = $conn->prepare("SELECT * FROM subjects WHERE semester_id = ? ORDER BY id DESC");
$stmt2->bind_param("i", $semester_id);
$stmt2->execute();
$result2 = $stmt2->get_result();

while ($row = $result2->fetch_assoc()) {
    $subjects[] = $row;
}
$stmt2->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Semester</title>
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
                    <h3 class="fw-bold mb-2">Semester Details</h3>
                    <p class="mb-0">Department: <?php echo htmlspecialchars($semester['department_name']); ?></p>
                    <p class="mb-0">Degree Program: <?php echo htmlspecialchars($semester['degree_program_name']); ?></p>
                    <p class="mb-0">Batch: <?php echo htmlspecialchars($semester['batch_name']); ?></p>
                    <p class="mb-0">Manage modules/subjects under this semester.</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="view_batch.php?id=<?php echo $semester['batch_id']; ?>" class="btn btn-light fw-semibold me-2">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                    <button class="btn btn-light fw-semibold" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                        <i class="bi bi-plus-circle me-1"></i> Add Module/Subject
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Semester Name</p>
                        <h4 class="fw-bold"><?php echo htmlspecialchars($semester['semester_name']); ?></h4>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Degree Program</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($semester['degree_program_name']); ?></h6>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Created Date</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($semester['created_at']); ?></h6>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12">
                <div class="card dashboard-card">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Module/Subject List</h5>
                        <span class="badge bg-primary"><?php echo count($subjects); ?> Total</span>
                    </div>

                    <div class="card-body px-4 pb-4">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">#</th>
                                        <th style="width: 180px;">Module Code</th>
                                        <th>Module Name / Subject Name</th>
                                        <th style="width: 200px;">Created Date</th>
                                        <th style="width: 220px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($subjects)): ?>
                                        <?php foreach ($subjects as $index => $subject): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($subject['subject_code']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['created_at']); ?></td>
                                                <td>
                                                    <a href="view_subject.php?id=<?php echo $subject['id']; ?>" class="btn btn-sm btn-info text-white" title="View Module/Subject">
                                                        <i class="bi bi-eye"></i>
                                                    </a>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-warning editSubjectBtn"
                                                        data-id="<?php echo $subject['id']; ?>"
                                                        data-code="<?php echo htmlspecialchars($subject['subject_code']); ?>"
                                                        data-name="<?php echo htmlspecialchars($subject['subject_name']); ?>"
                                                        title="Edit Module/Subject">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger deleteSubjectBtn"
                                                        data-id="<?php echo $subject['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($subject['subject_name']); ?>"
                                                        title="Delete Module/Subject">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No modules/subjects found.</td>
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

<!-- Add Module/Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="addSubjectForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Module/Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="semester_id" value="<?php echo $semester['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Module Code</label>
                    <input type="text" name="subject_code" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Module Name / Subject Name</label>
                    <input type="text" name="subject_name" class="form-control" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-primary" id="addSubjectBtn">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Module/Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editSubjectForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Module/Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="subject_id" id="edit_subject_id">
                <input type="hidden" name="semester_id" value="<?php echo $semester['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Module Code</label>
                    <input type="text" name="subject_code" id="edit_subject_code" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Module Name / Subject Name</label>
                    <input type="text" name="subject_name" id="edit_subject_name" class="form-control" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-warning" id="editSubjectBtn">Update</button>
            </div>
        </form>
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

$(document).ready(function(){

    $("#addSubjectForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#addSubjectBtn");
        btn.prop("disabled", true).text("Creating...");

        $.ajax({
            url: "subject/create_subject.php",
            type: "POST",
            data: $(this).serialize(),
            dataType: "json",
            success: function(response){
                if(response.status === "success"){
                    Swal.fire({
                        icon: "success",
                        title: "Success",
                        text: response.message
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: response.message
                    });
                }
            },
            error: function(){
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "Something went wrong."
                });
            },
            complete: function(){
                btn.prop("disabled", false).text("Create");
            }
        });
    });

    $(".editSubjectBtn").on("click", function(){
        let id = $(this).data("id");
        let code = $(this).data("code");
        let name = $(this).data("name");

        $("#edit_subject_id").val(id);
        $("#edit_subject_code").val(code);
        $("#edit_subject_name").val(name);

        let editModal = new bootstrap.Modal(document.getElementById('editSubjectModal'));
        editModal.show();
    });

    $("#editSubjectForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#editSubjectBtn");
        btn.prop("disabled", true).text("Updating...");

        $.ajax({
            url: "subject/update_subject.php",
            type: "POST",
            data: $(this).serialize(),
            dataType: "json",
            success: function(response){
                if(response.status === "success"){
                    Swal.fire({
                        icon: "success",
                        title: "Success",
                        text: response.message
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: response.message
                    });
                }
            },
            error: function(){
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "Something went wrong."
                });
            },
            complete: function(){
                btn.prop("disabled", false).text("Update");
            }
        });
    });

    $(".deleteSubjectBtn").on("click", function(){
        let id = $(this).data("id");
        let name = $(this).data("name");

        Swal.fire({
            title: "Are you sure?",
            text: "Delete module/subject: " + name + " ?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            confirmButtonText: "Yes, delete it"
        }).then((result) => {
            if(result.isConfirmed){
                $.ajax({
                    url: "subject/delete_subject.php",
                    type: "POST",
                    data: { subject_id: id },
                    dataType: "json",
                    success: function(response){
                        if(response.status === "success"){
                            Swal.fire({
                                icon: "success",
                                title: "Deleted",
                                text: response.message
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: response.message
                            });
                        }
                    },
                    error: function(){
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: "Something went wrong."
                        });
                    }
                });
            }
        });
    });

});
</script>
</body>
</html>