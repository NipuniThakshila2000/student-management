<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$students = [];
$result = $conn->query("SELECT * FROM users WHERE role = 'student' ORDER BY id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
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
                    <h3 class="fw-bold mb-2">Manage Students</h3>
                    <p class="mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</p>
                    <p class="mb-0">Create, update, and delete student user records from this page.</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <button class="btn btn-light fw-semibold" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                        <i class="bi bi-plus-circle me-1"></i> Add Student
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12">
                <div class="card dashboard-card">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Student List</h5>
                        <span class="badge bg-primary"><?php echo count($students); ?> Total</span>
                    </div>

                    <div class="card-body px-4 pb-4">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">#</th>
                                        <th>Student Name</th>
                                        <th>Index No</th>
                                        <th>Email</th>
                                        <th>Address</th>
                                        <th>Status</th>
                                        <th style="width: 180px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($students)): ?>
                                        <?php foreach ($students as $index => $student): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($student['full_name'] ?? $student['name'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($student['index_no'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                                <td><?php echo htmlspecialchars($student['address'] ?? ''); ?></td>
                                                <td>
                                                    <?php if (($student['status'] ?? 'active') === 'active'): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-warning editStudentBtn"
                                                        data-id="<?php echo $student['id']; ?>"
                                                        data-full_name="<?php echo htmlspecialchars($student['full_name'] ?? $student['name'] ?? '', ENT_QUOTES); ?>"
                                                        data-index_no="<?php echo htmlspecialchars($student['index_no'] ?? '', ENT_QUOTES); ?>"
                                                        data-email="<?php echo htmlspecialchars($student['email'], ENT_QUOTES); ?>"
                                                        data-address="<?php echo htmlspecialchars($student['address'] ?? '', ENT_QUOTES); ?>"
                                                        data-status="<?php echo htmlspecialchars($student['status'] ?? 'active', ENT_QUOTES); ?>">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger deleteStudentBtn"
                                                        data-id="<?php echo $student['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($student['full_name'] ?? $student['name'] ?? '', ENT_QUOTES); ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No students found.</td>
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

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="addStudentForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Student Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Index No</label>
                        <input type="text" name="index_no" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Temporary Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-primary" id="addStudentBtn">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="editStudentForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="student_id" id="edit_student_id">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Student Name</label>
                        <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Index No</label>
                        <input type="text" name="index_no" id="edit_index_no" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">New Password <small class="text-muted">(optional)</small></label>
                        <input type="password" name="password" id="edit_password" class="form-control">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" id="edit_address" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-warning" id="editStudentBtn">Update</button>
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

    $("#addStudentForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#addStudentBtn");
        btn.prop("disabled", true).text("Creating...");

        $.ajax({
            url: "student/create_student.php",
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

    $(".editStudentBtn").on("click", function(){
        $("#edit_student_id").val($(this).data("id"));
        $("#edit_full_name").val($(this).data("full_name"));
        $("#edit_index_no").val($(this).data("index_no"));
        $("#edit_email").val($(this).data("email"));
        $("#edit_address").val($(this).data("address"));
        $("#edit_status").val($(this).data("status"));
        $("#edit_password").val("");

        let editModal = new bootstrap.Modal(document.getElementById('editStudentModal'));
        editModal.show();
    });

    $("#editStudentForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#editStudentBtn");
        btn.prop("disabled", true).text("Updating...");

        $.ajax({
            url: "student/update_student.php",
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

    $(".deleteStudentBtn").on("click", function(){
        let id = $(this).data("id");
        let name = $(this).data("name");

        Swal.fire({
            title: "Are you sure?",
            text: "Delete student: " + name + " ?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            confirmButtonText: "Yes, delete it"
        }).then((result) => {
            if(result.isConfirmed){
                $.ajax({
                    url: "student/delete_student.php",
                    type: "POST",
                    data: { student_id: id },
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