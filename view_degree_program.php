<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$degree_program_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($degree_program_id <= 0) {
    header("Location: manage_department.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT dp.*, d.department_name, d.department_code
    FROM degree_programs dp
    INNER JOIN departments d ON d.id = dp.department_id
    WHERE dp.id = ?
");
$stmt->bind_param("i", $degree_program_id);
$stmt->execute();
$result = $stmt->get_result();
$program = $result->fetch_assoc();
$stmt->close();

if (!$program) {
    header("Location: manage_department.php");
    exit;
}

$batches = [];
$stmt2 = $conn->prepare("SELECT * FROM batches WHERE degree_program_id = ? ORDER BY id DESC");
$stmt2->bind_param("i", $degree_program_id);
$stmt2->execute();
$result2 = $stmt2->get_result();

while ($row = $result2->fetch_assoc()) {
    $batches[] = $row;
}
$stmt2->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Degree Program</title>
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
                    <h3 class="fw-bold mb-2">Degree Program Details</h3>
                    <p class="mb-0">Department: <?php echo htmlspecialchars($program['department_name']); ?> (<?php echo htmlspecialchars($program['department_code']); ?>)</p>
                    <p class="mb-0">View degree program details and manage student registration batches.</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="view_department.php?id=<?php echo $program['department_id']; ?>" class="btn btn-light fw-semibold me-2">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                    <button class="btn btn-light fw-semibold" data-bs-toggle="modal" data-bs-target="#addBatchModal">
                        <i class="bi bi-plus-circle me-1"></i> Add Batch
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Degree Program Name</p>
                        <h4 class="fw-bold"><?php echo htmlspecialchars($program['degree_program_name']); ?></h4>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Degree Program Code</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($program['degree_program_code']); ?></h6>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Department</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($program['department_name']); ?></h6>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Created Date</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($program['created_at']); ?></h6>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12">
                <div class="card dashboard-card">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Batch List</h5>
                        <span class="badge bg-primary"><?php echo count($batches); ?> Total</span>
                    </div>

                    <div class="card-body px-4 pb-4">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">#</th>
                                        <th>Batch Name</th>
                                        <th style="width: 200px;">Created Date</th>
                                        <th style="width: 220px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($batches)): ?>
                                        <?php foreach ($batches as $index => $batch): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($batch['batch_name']); ?></td>
                                                <td><?php echo htmlspecialchars($batch['created_at']); ?></td>
                                                <td>
                                                    <a href="view_batch.php?id=<?php echo $batch['id']; ?>" class="btn btn-sm btn-info text-white">
                                                        <i class="bi bi-eye"></i>
                                                    </a>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-warning editBatchBtn"
                                                        data-id="<?php echo $batch['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($batch['batch_name']); ?>">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger deleteBatchBtn"
                                                        data-id="<?php echo $batch['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($batch['batch_name']); ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">No batches found.</td>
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

<!-- Add Batch Modal -->
<div class="modal fade" id="addBatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="addBatchForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Batch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="degree_program_id" value="<?php echo $program['id']; ?>">
                <div class="mb-3">
                    <label class="form-label">Batch Name</label>
                    <input type="text" name="batch_name" class="form-control" placeholder="Example: 2024/2025" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-primary" id="addBatchBtn">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Batch Modal -->
<div class="modal fade" id="editBatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editBatchForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Batch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="batch_id" id="edit_batch_id">
                <input type="hidden" name="degree_program_id" value="<?php echo $program['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Batch Name</label>
                    <input type="text" name="batch_name" id="edit_batch_name" class="form-control" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-warning" id="editBatchBtn">Update</button>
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

    $("#addBatchForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#addBatchBtn");
        btn.prop("disabled", true).text("Creating...");

        $.ajax({
            url: "batch/create_batch.php",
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

    $(".editBatchBtn").on("click", function(){
        let id = $(this).data("id");
        let name = $(this).data("name");

        $("#edit_batch_id").val(id);
        $("#edit_batch_name").val(name);

        let editModal = new bootstrap.Modal(document.getElementById('editBatchModal'));
        editModal.show();
    });

    $("#editBatchForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#editBatchBtn");
        btn.prop("disabled", true).text("Updating...");

        $.ajax({
            url: "batch/update_batch.php",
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

    $(".deleteBatchBtn").on("click", function(){
        let id = $(this).data("id");
        let name = $(this).data("name");

        Swal.fire({
            title: "Are you sure?",
            text: "Delete batch: " + name + " ?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            confirmButtonText: "Yes, delete it"
        }).then((result) => {
            if(result.isConfirmed){
                $.ajax({
                    url: "batch/delete_batch.php",
                    type: "POST",
                    data: { batch_id: id },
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