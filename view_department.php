<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$department_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($department_id <= 0) {
    header("Location: manage_department.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM departments WHERE id = ?");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$department_result = $stmt->get_result();
$department = $department_result->fetch_assoc();
$stmt->close();

if (!$department) {
    header("Location: manage_department.php");
    exit;
}

$degree_programs = [];
$stmt2 = $conn->prepare("SELECT * FROM degree_programs WHERE department_id = ? ORDER BY id DESC");
$stmt2->bind_param("i", $department_id);
$stmt2->execute();
$result2 = $stmt2->get_result();

while ($row = $result2->fetch_assoc()) {
    $degree_programs[] = $row;
}
$stmt2->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Department</title>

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
                        <h3 class="fw-bold mb-2">Department Details</h3>
                        <p class="mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</p>
                        <p class="mb-0">Manage degree programs under this department.</p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <a href="manage_department.php" class="btn btn-light fw-semibold me-2">
                            <i class="bi bi-arrow-left me-1"></i> Back
                        </a>
                        <button class="btn btn-light fw-semibold" data-bs-toggle="modal" data-bs-target="#addDegreeProgramModal">
                            <i class="bi bi-plus-circle me-1"></i> Add Degree Program
                        </button>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <div>
                            <p class="text-muted mb-1">Department Name</p>
                            <h4 class="fw-bold mb-0"><?php echo htmlspecialchars($department['department_name']); ?></h4>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <div>
                            <p class="text-muted mb-1">Department Code</p>
                            <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($department['department_code']); ?></h5>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <div>
                            <p class="text-muted mb-1">Created Date</p>
                            <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($department['created_at']); ?></h5>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <div>
                            <p class="text-muted mb-1">Total Degree Programs</p>
                            <h3 class="fw-bold mb-0"><?php echo count($degree_programs); ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12">
                    <div class="card dashboard-card">
                        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                            <h5 class="mb-0 fw-bold">Degree Program List</h5>
                            <span class="badge bg-primary"><?php echo count($degree_programs); ?> Total</span>
                        </div>

                        <div class="card-body px-4 pb-4">
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr>
                                            <th style="width: 80px;">#</th>
                                            <th>Degree Program Name</th>
                                            <th>Degree Program Code</th>
                                            <th style="width: 200px;">Created Date</th>
                                            <th style="width: 220px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($degree_programs)): ?>
                                            <?php foreach ($degree_programs as $index => $program): ?>
                                                <tr>
                                                    <td><?php echo $index + 1; ?></td>
                                                    <td><?php echo htmlspecialchars($program['degree_program_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($program['degree_program_code']); ?></td>
                                                    <td><?php echo htmlspecialchars($program['created_at']); ?></td>
                                                    <td>
                                                        <a href="view_degree_program.php?id=<?php echo $program['id']; ?>" class="btn btn-sm btn-info text-white">
                                                            <i class="bi bi-eye"></i>
                                                        </a>

                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-warning editDegreeBtn"
                                                            data-id="<?php echo $program['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($program['degree_program_name']); ?>"
                                                            data-code="<?php echo htmlspecialchars($program['degree_program_code']); ?>">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </button>

                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-danger deleteDegreeBtn"
                                                            data-id="<?php echo $program['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($program['degree_program_name']); ?>">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">No degree programs found.</td>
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

    <!-- Add Degree Program Modal -->
    <div class="modal fade" id="addDegreeProgramModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="addDegreeProgramForm" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Degree Program</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="department_id" value="<?php echo $department['id']; ?>">

                    <div class="mb-3">
                        <label class="form-label">Degree Program Name</label>
                        <input type="text" name="degree_program_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Degree Program Code</label>
                        <input type="text" name="degree_program_code" class="form-control" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary" id="addDegreeProgramBtn">Create</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Degree Program Modal -->
    <div class="modal fade" id="editDegreeProgramModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="editDegreeProgramForm" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Degree Program</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="degree_program_id" id="edit_degree_program_id">
                    <input type="hidden" name="department_id" value="<?php echo $department['id']; ?>">

                    <div class="mb-3">
                        <label class="form-label">Degree Program Name</label>
                        <input type="text" name="degree_program_name" id="edit_degree_program_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Degree Program Code</label>
                        <input type="text" name="degree_program_code" id="edit_degree_program_code" class="form-control" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-warning" id="editDegreeProgramBtn">Update</button>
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

            $("#addDegreeProgramForm").on("submit", function(e){
                e.preventDefault();

                let btn = $("#addDegreeProgramBtn");
                btn.prop("disabled", true).text("Creating...");

                $.ajax({
                    url: "degree_program/create_degree_program.php",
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

            $(".editDegreeBtn").on("click", function(){
                let id = $(this).data("id");
                let name = $(this).data("name");
                let code = $(this).data("code");

                $("#edit_degree_program_id").val(id);
                $("#edit_degree_program_name").val(name);
                $("#edit_degree_program_code").val(code);

                let editModal = new bootstrap.Modal(document.getElementById('editDegreeProgramModal'));
                editModal.show();
            });

            $("#editDegreeProgramForm").on("submit", function(e){
                e.preventDefault();

                let btn = $("#editDegreeProgramBtn");
                btn.prop("disabled", true).text("Updating...");

                $.ajax({
                    url: "degree_program/update_degree_program.php",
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

            $(".deleteDegreeBtn").on("click", function(){
                let id = $(this).data("id");
                let name = $(this).data("name");

                Swal.fire({
                    title: "Are you sure?",
                    text: "Delete degree program: " + name + " ?",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#d33",
                    confirmButtonText: "Yes, delete it"
                }).then((result) => {
                    if(result.isConfirmed){
                        $.ajax({
                            url: "degree_program/delete_degree_program.php",
                            type: "POST",
                            data: { degree_program_id: id },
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