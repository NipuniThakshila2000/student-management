<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$departments = [];
$result = $conn->query("SELECT * FROM departments ORDER BY id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $departments[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Department</title>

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
                        <h3 class="fw-bold mb-2">Manage Department</h3>
                        <p class="mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</p>
                        <p class="mb-0">Create, update, and delete department records from this page.</p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <button class="btn btn-light fw-semibold" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                            <i class="bi bi-plus-circle me-1"></i> Add Department
                        </button>
                    </div>
                </div>
            </div>

            <!-- Department List -->
            <div class="row g-4">
                <div class="col-12">
                    <div class="card dashboard-card">
                        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                            <h5 class="mb-0 fw-bold">Department List</h5>
                            <span class="badge bg-primary"><?php echo count($departments); ?> Total</span>
                        </div>

                        <div class="card-body px-4 pb-4">
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr>
                                            <th style="width: 80px;">#</th>
                                            <th>Department Name</th>
                                            <th>Department Code</th>
                                            <th style="width: 200px;">Created Date</th>
                                            <th style="width: 220px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($departments)): ?>
                                            <?php foreach ($departments as $index => $department): ?>
                                                <tr>
                                                    <td><?php echo $index + 1; ?></td>
                                                    <td><?php echo htmlspecialchars($department['department_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($department['department_code']); ?></td>
                                                    <td><?php echo htmlspecialchars($department['created_at']); ?></td>
                                                    <td>
                                                        <a 
                                                            href="view_department.php?id=<?php echo $department['id']; ?>" 
                                                            class="btn btn-sm btn-info text-white">
                                                            <i class="bi bi-eye"></i>
                                                        </a>

                                                        <button 
                                                            type="button"
                                                            class="btn btn-sm btn-warning editBtn"
                                                            data-id="<?php echo $department['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($department['department_name']); ?>"
                                                            data-code="<?php echo htmlspecialchars($department['department_code']); ?>">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </button>

                                                        <button 
                                                            type="button"
                                                            class="btn btn-sm btn-danger deleteBtn"
                                                            data-id="<?php echo $department['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($department['department_name']); ?>">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">No departments found.</td>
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

    <!-- Add Department Modal -->
    <div class="modal fade" id="addDepartmentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="addDepartmentForm" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Department Name</label>
                        <input type="text" name="department_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Department Code</label>
                        <input type="text" name="department_code" class="form-control" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary" id="addDepartmentBtn">Create</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Department Modal -->
    <div class="modal fade" id="editDepartmentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form id="editDepartmentForm" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="department_id" id="edit_department_id">

                    <div class="mb-3">
                        <label class="form-label">Department Name</label>
                        <input type="text" name="department_name" id="edit_department_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Department Code</label>
                        <input type="text" name="department_code" id="edit_department_code" class="form-control" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-warning" id="editDepartmentBtn">Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap JS -->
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

            // Add Department
            $("#addDepartmentForm").on("submit", function(e){
                e.preventDefault();

                let btn = $("#addDepartmentBtn");
                btn.prop("disabled", true).text("Creating...");

                $.ajax({
                    url: "department/create_department.php",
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

            // Open Edit Modal
            $(".editBtn").on("click", function(){
                let id = $(this).data("id");
                let name = $(this).data("name");
                let code = $(this).data("code");

                $("#edit_department_id").val(id);
                $("#edit_department_name").val(name);
                $("#edit_department_code").val(code);

                let editModal = new bootstrap.Modal(document.getElementById('editDepartmentModal'));
                editModal.show();
            });

            // Update Department
            $("#editDepartmentForm").on("submit", function(e){
                e.preventDefault();

                let btn = $("#editDepartmentBtn");
                btn.prop("disabled", true).text("Updating...");

                $.ajax({
                    url: "department/update_department.php",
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

            // Delete Department
            $(".deleteBtn").on("click", function(){
                let id = $(this).data("id");
                let name = $(this).data("name");

                Swal.fire({
                    title: "Are you sure?",
                    text: "Delete department: " + name + " ?",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#d33",
                    confirmButtonText: "Yes, delete it"
                }).then((result) => {
                    if(result.isConfirmed){
                        $.ajax({
                            url: "department/delete_department.php",
                            type: "POST",
                            data: { department_id: id },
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