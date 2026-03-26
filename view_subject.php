<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$subject_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($subject_id <= 0) {
    header("Location: manage_department.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT sub.*, s.semester_name, s.batch_id, b.batch_name, dp.degree_program_name, d.department_name
    FROM subjects sub
    INNER JOIN semesters s ON s.id = sub.semester_id
    INNER JOIN batches b ON b.id = s.batch_id
    INNER JOIN degree_programs dp ON dp.id = b.degree_program_id
    INNER JOIN departments d ON d.id = dp.department_id
    WHERE sub.id = ?
");
$stmt->bind_param("i", $subject_id);
$stmt->execute();
$result = $stmt->get_result();
$subject = $result->fetch_assoc();
$stmt->close();

if (!$subject) {
    header("Location: manage_department.php");
    exit;
}

$marks = [];
$stmt2 = $conn->prepare("SELECT * FROM subject_marks WHERE subject_id = ? ORDER BY id DESC");
$stmt2->bind_param("i", $subject_id);
$stmt2->execute();
$result2 = $stmt2->get_result();

while ($row = $result2->fetch_assoc()) {
    $marks[] = $row;
}
$stmt2->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Subject</title>
    <?php include 'includes/header.php'?>

    <style>
        .subject-action-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: flex-end;
        }

        .subject-action-wrap .btn {
            white-space: nowrap;
        }

        @media (max-width: 767.98px) {
            .subject-action-wrap {
                justify-content: flex-start;
            }

            .subject-action-wrap .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'?>

<div class="main-wrapper">
    <?php include 'includes/topbar.php'?>

    <div class="content-area">
        <div class="welcome-box mb-4">
            <div class="row align-items-center g-3">
                <div class="col-md-8">
                    <h3 class="fw-bold mb-2">Subject Details</h3>
                    <p class="mb-0">Department: <?php echo htmlspecialchars($subject['department_name']); ?></p>
                    <p class="mb-0">Degree Program: <?php echo htmlspecialchars($subject['degree_program_name']); ?></p>
                    <p class="mb-0">Batch: <?php echo htmlspecialchars($subject['batch_name']); ?> | Semester: <?php echo htmlspecialchars($subject['semester_name']); ?></p>
                </div>

                <div class="col-md-4">
                    <div class="subject-action-wrap">
                        <a href="view_semester.php?id=<?php echo $subject['semester_id']; ?>" class="btn btn-light fw-semibold">
                            <i class="bi bi-arrow-left me-1"></i> Back
                        </a>

                        <button type="button" class="btn btn-success fw-semibold" id="releaseResultBtn">
                            <i class="bi bi-send-check me-1"></i> Release Result
                        </button>

                        <button type="button" class="btn btn-light fw-semibold" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                            <i class="bi bi-file-earmark-excel me-1"></i> Import Excel
                        </button>

                        <button type="button" class="btn btn-light fw-semibold" data-bs-toggle="modal" data-bs-target="#addMarkModal">
                            <i class="bi bi-plus-circle me-1"></i> Add Grade
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Subject Name</p>
                        <h4 class="fw-bold"><?php echo htmlspecialchars($subject['subject_name']); ?></h4>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Semester</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($subject['semester_name']); ?></h6>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl-4">
                <div class="card dashboard-card">
                    <div class="card-body p-4">
                        <p class="text-muted mb-1">Created Date</p>
                        <h6 class="fw-bold"><?php echo htmlspecialchars($subject['created_at']); ?></h6>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12">
                <div class="card dashboard-card">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center pt-4 px-4">
                        <h5 class="mb-0 fw-bold">Student Grade List</h5>
                        <span class="badge bg-primary"><?php echo count($marks); ?> Total</span>
                    </div>

                    <div class="card-body px-4 pb-4">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">#</th>
                                        <th>Student Index Number</th>
                                        <th>Grade</th>
                                        <th style="width: 200px;">Created Date</th>
                                        <th style="width: 180px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($marks)): ?>
                                        <?php foreach ($marks as $index => $mark): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($mark['student_index_number']); ?></td>
                                                <td><?php echo htmlspecialchars($mark['grade']); ?></td>
                                                <td><?php echo htmlspecialchars($mark['created_at']); ?></td>
                                                <td>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-warning editMarkBtn"
                                                        data-id="<?php echo $mark['id']; ?>"
                                                        data-index="<?php echo htmlspecialchars($mark['student_index_number']); ?>"
                                                        data-grade="<?php echo htmlspecialchars($mark['grade']); ?>">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger deleteMarkBtn"
                                                        data-id="<?php echo $mark['id']; ?>"
                                                        data-index="<?php echo htmlspecialchars($mark['student_index_number']); ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No grades found.</td>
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

<!-- Add Grade Modal -->
<div class="modal fade" id="addMarkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="addMarkForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Grade</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Student Index Number</label>
                    <input type="text" name="student_index_number" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Grade</label>
                    <input type="text" name="grade" class="form-control" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-primary" id="addMarkBtn">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Grade Modal -->
<div class="modal fade" id="editMarkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editMarkForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Grade</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="mark_id" id="edit_mark_id">
                <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Student Index Number</label>
                    <input type="text" name="student_index_number" id="edit_student_index_number" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Grade</label>
                    <input type="text" name="grade" id="edit_grade" class="form-control" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-warning" id="editMarkBtn">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Import Excel Modal -->
<div class="modal fade" id="importExcelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="importExcelForm" class="modal-content" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title">Import Grades from Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">

                <div class="alert alert-info small mb-3">
                    First row must be header.<br>
                    Column 1 = Student Index Number<br>
                    Column 2 = Grade
                </div>

                <div class="mb-3">
                    <label class="form-label">Select Excel File</label>
                    <input type="file" name="excel_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-success" id="importExcelBtn">Upload & Update</button>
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

    $("#addMarkForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#addMarkBtn");
        btn.prop("disabled", true).text("Creating...");

        $.ajax({
            url: "subject_mark/create_subject_mark.php",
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

    $(".editMarkBtn").on("click", function(){
        $("#edit_mark_id").val($(this).data("id"));
        $("#edit_student_index_number").val($(this).data("index"));
        $("#edit_grade").val($(this).data("grade"));

        let editModal = new bootstrap.Modal(document.getElementById('editMarkModal'));
        editModal.show();
    });

    $("#editMarkForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#editMarkBtn");
        btn.prop("disabled", true).text("Updating...");

        $.ajax({
            url: "subject_mark/update_subject_mark.php",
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

    $(".deleteMarkBtn").on("click", function(){
        let id = $(this).data("id");
        let index = $(this).data("index");

        Swal.fire({
            title: "Are you sure?",
            text: "Delete grade record of: " + index + " ?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            confirmButtonText: "Yes, delete it"
        }).then((result) => {
            if(result.isConfirmed){
                $.ajax({
                    url: "subject_mark/delete_subject_mark.php",
                    type: "POST",
                    data: { mark_id: id },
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

    $("#importExcelForm").on("submit", function(e){
        e.preventDefault();

        let btn = $("#importExcelBtn");
        btn.prop("disabled", true).text("Uploading...");

        let formData = new FormData(this);

        $.ajax({
            url: "subject_mark/import_subject_marks_excel.php",
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            dataType: "json",
            success: function(response){
                if(response.status === "success"){
                    Swal.fire({
                        icon: "success",
                        title: "Import Completed",
                        text: response.message
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Import Failed",
                        text: response.message
                    });
                }
            },
            error: function(){
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "Something went wrong during import."
                });
            },
            complete: function(){
                btn.prop("disabled", false).text("Upload & Update");
            }
        });
    });

    $("#releaseResultBtn").on("click", function(){
        let btn = $(this);

        Swal.fire({
            title: "Release Results?",
            text: "This will send result release emails to students whose index number matches a user account.",
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#198754",
            confirmButtonText: "Yes, release now"
        }).then((result) => {
            if(result.isConfirmed){
                btn.prop("disabled", true).html('<i class="bi bi-send-check me-1"></i> Sending...');

                $.ajax({
                    url: "subject_mark/release_subject_results.php",
                    type: "POST",
                    data: {
                        subject_id: <?php echo (int) $subject['id']; ?>
                    },
                    dataType: "json",
                    success: function(response){
                        if(response.status === "success"){
                            Swal.fire({
                                icon: "success",
                                title: "Result Released",
                                html: response.message
                            });
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Release Failed",
                                html: response.message
                            });
                        }
                    },
                    error: function(xhr){
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: "Something went wrong while releasing results."
                        });
                    },
                    complete: function(){
                        btn.prop("disabled", false).html('<i class="bi bi-send-check me-1"></i> Release Result');
                    }
                });
            }
        });
    });

});
</script>
</body>
</html>