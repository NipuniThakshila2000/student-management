<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$batch_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($batch_id <= 0) {
    header("Location: manage_department.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT b.*, dp.degree_program_name, dp.degree_program_code, dp.department_id, d.department_name
    FROM batches b
    INNER JOIN degree_programs dp ON dp.id = b.degree_program_id
    INNER JOIN departments d ON d.id = dp.department_id
    WHERE b.id = ?
");
$stmt->bind_param("i", $batch_id);
$stmt->execute();
$result = $stmt->get_result();
$batch = $result->fetch_assoc();
$stmt->close();

if (!$batch) {
    header("Location: manage_department.php");
    exit;
}

$semesters = [];
$stmt2 = $conn->prepare("SELECT * FROM semesters WHERE batch_id = ? ORDER BY id DESC");
$stmt2->bind_param("i", $batch_id);
$stmt2->execute();
$result2 = $stmt2->get_result();

while ($row = $result2->fetch_assoc()) {
    $semesters[] = $row;
}
$stmt2->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Batch</title>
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
                    <h3 class="fw-bold mb-2">Batch Details</h3>
                    <p class="mb-0">Department: <?php echo htmlspecialchars($batch['department_name']); ?></p>
                    <p class="mb-0">Degree Program: <?php echo htmlspecialchars($batch['degree_program_name']); ?> (<?php echo htmlspecialchars($batch['degree_program_code']); ?>)</p>
                    <p class="mb-0">Manage semesters under this batch.</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="view_degree_program.php?id=<?php echo $batch['degree_program_id']; ?>" class="btn btn-light fw-semibold me-2">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                    <button class="btn btn-light fw-semibold" data-bs-toggle="modal" data-bs-target="#addSemesterModal">
                        <i class="bi bi-plus-circle me-1"></i> Add Semester
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Batch Name</p>
                        <h4 class="fw-bold"><?php echo htmlspecialchars($batch['batch_name']); ?></h4>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Degree Program</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($batch['degree_program_name']); ?></h6>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Created Date</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($batch['created_at']); ?></h6>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12">
                <div class="card dashboard-card">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Semester List</h5>
                        <span class="badge bg-primary"><?php echo count($semesters); ?> Total</span>
                    </div>

                    <div class="card-body px-4 pb-4">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">#</th>
                                        <th>Semester Name</th>
                                        <th style="width: 200px;">Created Date</th>
                                        <th style="width: 220px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($semesters)): ?>
                                        <?php foreach ($semesters as $index => $semester): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($semester['semester_name']); ?></td>
                                                <td><?php echo htmlspecialchars($semester['created_at']); ?></td>
                                                <td>
                                                    <a href="view_semester.php?id=<?php echo $semester['id']; ?>" class="btn btn-sm btn-info text-white">
                                                        <i class="bi bi-eye"></i>
                                                    </a>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-warning editSemesterBtn"
                                                        data-id="<?php echo $semester['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($semester['semester_name']); ?>">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger deleteSemesterBtn"
                                                        data-id="<?php echo $semester['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($semester['semester_name']); ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">No semesters found.</td>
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

<!-- Add Semester Modal -->
<div class="modal fade" id="addSemesterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="addSemesterForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Semester</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="batch_id" value="<?php echo $batch['id']; ?>">
                <div class="mb-3">
                    <label class="form-label">Semester Name</label>
                    <input type="text" name="semester_name" class="form-control" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-primary" id="addSemesterBtn">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Semester Modal -->
<div class="modal fade" id="editSemesterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editSemesterForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Semester</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="semester_id" id="edit_semester_id">
                <input type="hidden" name="batch_id" value="<?php echo $batch['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Semester Name</label>
                    <input type="text" name="semester_name" id="edit_semester_name" class="form-control" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-warning" id="editSemesterBtn">Update</button>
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

    $("#addSemesterForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#addSemesterBtn");
        btn.prop("disabled", true).text("Creating...");

        $.ajax({
            url: "semester/create_semester.php",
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

    $(".editSemesterBtn").on("click", function(){
        let id = $(this).data("id");
        let name = $(this).data("name");

        $("#edit_semester_id").val(id);
        $("#edit_semester_name").val(name);

        let editModal = new bootstrap.Modal(document.getElementById('editSemesterModal'));
        editModal.show();
    });

    $("#editSemesterForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#editSemesterBtn");
        btn.prop("disabled", true).text("Updating...");

        $.ajax({
            url: "semester/update_semester.php",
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

    $(".deleteSemesterBtn").on("click", function(){
        let id = $(this).data("id");
        let name = $(this).data("name");

        Swal.fire({
            title: "Are you sure?",
            text: "Delete semester: " + name + " ?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            confirmButtonText: "Yes, delete it"
        }).then((result) => {
            if(result.isConfirmed){
                $.ajax({
                    url: "semester/delete_semester.php",
                    type: "POST",
                    data: { semester_id: id },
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