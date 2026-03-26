<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$application_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($application_id <= 0) {
    header("Location: student_exam_applications_list.php?type=medical");
    exit;
}

$stmt = $conn->prepare("
    SELECT 
        ea.*,
        u.full_name,
        u.nic,
        u.index_no,
        u.student_id_no,
        u.email,
        u.address,
        u.telephone_no
    FROM exam_applications ea
    INNER JOIN users u ON u.id = ea.user_id
    WHERE ea.id = ?
      AND ea.user_id = ?
      AND ea.application_type = 'medical'
      AND ea.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param("ii", $application_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$application = $result->fetch_assoc();
$stmt->close();

if (!$application) {
    header("Location: student_exam_applications_list.php?type=medical");
    exit;
}

if (($application['submit_status'] ?? '') === 'approved') {
    header("Location: view_medical_exam.php?id=" . $application_id);
    exit;
}

/* Medical details */
$medical_detail = null;
$stmt = $conn->prepare("
    SELECT *
    FROM exam_application_medical_details
    WHERE exam_application_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $application_id);
$stmt->execute();
$result = $stmt->get_result();
$medical_detail = $result->fetch_assoc();
$stmt->close();

/* Degree Programs */
$degree_programs = [];
$result = $conn->query("
    SELECT id, degree_program_name, degree_program_code
    FROM degree_programs
    ORDER BY degree_program_name ASC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $degree_programs[] = $row;
    }
}

/* Batches */
$batches = [];
$result = $conn->query("
    SELECT id, batch_name, degree_program_id
    FROM batches
    ORDER BY degree_program_id ASC, batch_name ASC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $batches[] = $row;
    }
}

/* Semesters */
$semesters = [];
$result = $conn->query("
    SELECT id, semester_name, batch_id
    FROM semesters
    ORDER BY batch_id ASC, id ASC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $semesters[] = $row;
    }
}

/* Subjects */
$subjects = [];
$result = $conn->query("
    SELECT id, semester_id, subject_code, subject_name
    FROM subjects
    ORDER BY subject_code ASC, subject_name ASC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
}

/* existing medical module rows */
$current_rows = [];
$stmt = $conn->prepare("
    SELECT 
        eas.subject_id,
        eas.eligibility,
        eas.examination_date
    FROM exam_application_subjects eas
    WHERE eas.exam_application_id = ?
    ORDER BY eas.id ASC
");
$stmt->bind_param("i", $application_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $current_rows[] = $row;
}
$stmt->close();

while (count($current_rows) < 6) {
    $current_rows[] = [
        'subject_id' => '',
        'eligibility' => '',
        'examination_date' => ''
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Edit Medical Exam Application</title>

<?php include 'includes/header.php'?>

</head>
<body>

<?php include 'includes/sidebar.php'?>

<div class="main-wrapper">
    <?php include 'includes/topbar.php'?>

    <div class="content-area">
        <div class="exam-app-wrap">
            <div class="paper">

                <div class="form-header">
                    <div class="header-logo">
                        <img src="assets/logo.png" alt="Logo"/>
                    </div>
                    <div class="header-text">
                        <h1>Edit Medical Exam Application</h1>
                        <div class="uni">University of Vocational Technology</div>
                    </div>
                </div>

                <div class="form-body">
                    <form id="medicalExamForm" novalidate enctype="multipart/form-data">
                        <input type="hidden" name="application_id" value="<?php echo (int)$application['id']; ?>">
                        <input type="hidden" name="application_type" value="medical">

                        <div class="course-box">
                            <div class="course-row">
                                <div class="course-field">
                                    <span class="lbl">Degree Program</span>
                                    <select name="degree_program_id" id="degree_program_id" required>
                                        <option value="">Select Degree Program</option>
                                        <?php foreach ($degree_programs as $degree): ?>
                                            <option value="<?php echo (int) $degree['id']; ?>" <?php echo ((int)$application['degree_program_id'] === (int)$degree['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($degree['degree_program_name'] . ' (' . $degree['degree_program_code'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="course-field">
                                    <span class="lbl">Batch</span>
                                    <select name="batch_id" id="batch_id" required>
                                        <option value="">Select Batch</option>
                                    </select>
                                </div>

                                <div class="course-field">
                                    <span class="lbl">Semester</span>
                                    <select name="semester_id" id="semester_id" required>
                                        <option value="">Select Semester</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="fields-list">
                            <div class="field-row">
                                <div class="field-num">1.</div>
                                <div class="field-label-text">Registration No.:</div>
                                <div class="field-inner">
                                    <input type="text" name="reg_no" value="<?php echo htmlspecialchars($application['index_no'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">2.</div>
                                <div class="field-label-text">Name with Initials:</div>
                                <div class="field-inner">
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($application['full_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">3.</div>
                                <div class="field-label-text">Address:</div>
                                <div class="field-inner">
                                    <textarea name="address" required><?php echo htmlspecialchars($application['address'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">4.</div>
                                <div class="field-label-text">Contact No.:</div>
                                <div class="field-inner">
                                    <input type="tel" name="contact" value="<?php echo htmlspecialchars($application['telephone_no'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row" style="flex-direction: column; gap: .3rem;">
                                <div style="display:flex; align-items:center; gap:.6rem;">
                                    <div class="field-num">5.</div>
                                    <div class="field-label-text md">Medical Validity Period:</div>
                                    <div class="inline-row">
                                        <span class="lbl">From</span>
                                        <input type="date" name="med_from" value="<?php echo htmlspecialchars($medical_detail['medical_valid_from'] ?? ''); ?>" required>
                                        <span class="lbl">To</span>
                                        <input type="date" name="med_to" value="<?php echo htmlspecialchars($medical_detail['medical_valid_to'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="med-note">(Please indicate the dates for which the medical certificate is valid)</div>

                                <div class="upload-wrap">
                                    <label class="upload-btn">
                                        Upload New Medical Report
                                        <input type="file" id="medFile" name="med_report" accept=".pdf,.jpg,.jpeg,.png" onchange="showFileName(this)">
                                    </label>
                                    <div class="upload-filename" id="fileName">
                                        <?php echo !empty($medical_detail['medical_report_path']) ? htmlspecialchars(basename($medical_detail['medical_report_path'])) : 'No file chosen'; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="field-row" style="flex-direction: column; gap: .6rem;">
                                <div style="display:flex; align-items:center; gap:.6rem;">
                                    <div class="field-num">6.</div>
                                    <div class="section-label" style="margin-bottom:0">Details of the Modules that Concession is Requested:</div>
                                </div>
                                <div class="table-wrap">
                                    <table class="subjects-tbl">
                                        <thead>
                                            <tr>
                                                <th style="width:40px">No.</th>
                                                <th class="th-left" style="width:20%">Module Code</th>
                                                <th class="th-left">Module Name</th>
                                                <th style="width:140px">Eligibility</th>
                                                <th style="width:150px">Examination Date</th>
                                            </tr>
                                        </thead>
                                        <tbody id="moduleBody"></tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </form>
                </div>

                <div class="form-footer">
                    <a href="student_exam_applications_list.php?type=medical" class="btn-app btn-app-outline">Back</a>
                    <button type="button" class="btn-app btn-app-primary" onclick="submitForm()" id="submitMedicalBtn">Update Application</button>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
const batches = <?php echo json_encode($batches, JSON_UNESCAPED_UNICODE); ?>;
const semesters = <?php echo json_encode($semesters, JSON_UNESCAPED_UNICODE); ?>;
const subjects = <?php echo json_encode($subjects, JSON_UNESCAPED_UNICODE); ?>;
const existingRows = <?php echo json_encode($current_rows, JSON_UNESCAPED_UNICODE); ?>;

const degreeSelect = document.getElementById('degree_program_id');
const batchSelect = document.getElementById('batch_id');
const semesterSelect = document.getElementById('semester_id');
const moduleBody = document.getElementById('moduleBody');

const selectedBatchId = "<?php echo (int)$application['batch_id']; ?>";
const selectedSemesterId = "<?php echo (int)$application['semester_id']; ?>";

function getSubjectsForSelectedSemester() {
    const semesterId = semesterSelect.value;
    if (!semesterId) return [];
    return subjects.filter(item => String(item.semester_id) === String(semesterId));
}

function buildSubjectOptions(list, type, selectedValue = '') {
    let html = '<option value="">Select ' + (type === 'code' ? 'Module Code' : 'Module Name') + '</option>';
    list.forEach(item => {
        const label = type === 'code' ? item.subject_code : item.subject_name;
        const selected = String(selectedValue) === String(item.id) ? 'selected' : '';
        html += `<option value="${item.id}" ${selected}>${escapeHtml(label)}</option>`;
    });
    return html;
}

function buildModuleRows() {
    const selectedSubjects = getSubjectsForSelectedSemester();
    const disabledAttr = selectedSubjects.length ? '' : 'disabled';

    moduleBody.innerHTML = '';

    for (let i = 1; i <= 6; i++) {
        const rowData = existingRows[i - 1] || {
            subject_id: '',
            eligibility: '',
            examination_date: ''
        };

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="td-no">${i}</td>
            <td class="td-input">
                <select name="mod_code_${i}" class="module-code-select" data-row="${i}" ${disabledAttr}>
                    ${buildSubjectOptions(selectedSubjects, 'code', rowData.subject_id)}
                </select>
            </td>
            <td class="td-input">
                <select name="mod_name_${i}" class="module-name-select" data-row="${i}" ${disabledAttr}>
                    ${buildSubjectOptions(selectedSubjects, 'name', rowData.subject_id)}
                </select>
            </td>
            <td class="td-input">
                <input type="text" name="mod_elig_${i}" value="${escapeHtml(rowData.eligibility || '')}" placeholder="Optional">
            </td>
            <td class="td-input">
                <input type="date" name="mod_date_${i}" value="${escapeHtml(rowData.examination_date || '')}">
            </td>
        `;
        moduleBody.appendChild(tr);
    }
}

function populateBatches(selected = '') {
    const degreeId = degreeSelect.value;
    batchSelect.innerHTML = '<option value="">Select Batch</option>';
    semesterSelect.innerHTML = '<option value="">Select Semester</option>';

    if (!degreeId) {
        buildModuleRows();
        return;
    }

    const filtered = batches.filter(item => String(item.degree_program_id) === String(degreeId));
    filtered.forEach(item => {
        const option = document.createElement('option');
        option.value = item.id;
        option.textContent = item.batch_name;
        if (String(item.id) === String(selected)) option.selected = true;
        batchSelect.appendChild(option);
    });
}

function populateSemesters(selected = '') {
    const batchId = batchSelect.value;
    semesterSelect.innerHTML = '<option value="">Select Semester</option>';

    if (!batchId) {
        buildModuleRows();
        return;
    }

    const filtered = semesters.filter(item => String(item.batch_id) === String(batchId));
    filtered.forEach(item => {
        const option = document.createElement('option');
        option.value = item.id;
        option.textContent = item.semester_name;
        if (String(item.id) === String(selected)) option.selected = true;
        semesterSelect.appendChild(option);
    });

    buildModuleRows();
}

function syncRowByCode(rowNo) {
    const codeSelect = document.querySelector(`select[name="mod_code_${rowNo}"]`);
    const nameSelect = document.querySelector(`select[name="mod_name_${rowNo}"]`);
    const selectedId = codeSelect.value.trim();
    if (!selectedId) {
        nameSelect.value = '';
        return;
    }
    nameSelect.value = selectedId;
}

function syncRowByName(rowNo) {
    const codeSelect = document.querySelector(`select[name="mod_code_${rowNo}"]`);
    const nameSelect = document.querySelector(`select[name="mod_name_${rowNo}"]`);
    const selectedId = nameSelect.value.trim();
    if (!selectedId) {
        codeSelect.value = '';
        return;
    }
    codeSelect.value = selectedId;
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

degreeSelect.addEventListener('change', function() {
    batchSelect.value = '';
    semesterSelect.value = '';
    populateBatches();
});

batchSelect.addEventListener('change', function() {
    semesterSelect.value = '';
    populateSemesters();
});

semesterSelect.addEventListener('change', function() {
    buildModuleRows();
});

document.addEventListener('change', function(e) {
    if (e.target.matches('.module-code-select')) {
        syncRowByCode(e.target.getAttribute('data-row'));
    }

    if (e.target.matches('.module-name-select')) {
        syncRowByName(e.target.getAttribute('data-row'));
    }
});

function showFileName(input) {
    const fileName = document.getElementById('fileName');
    fileName.textContent = input.files.length ? input.files[0].name : fileName.textContent;
}

function submitForm() {
    let ok = true;
    document.querySelectorAll('[required]').forEach(el => {
        if (!String(el.value).trim()) {
            ok = false;
            el.style.borderColor = '#e53e3e';
            el.style.boxShadow = '0 0 0 3px rgba(229,62,62,.12)';
        }
    });

    if (!ok) {
        alert('Please fill in all required fields.');
        return;
    }

    let hasModule = false;
    const selectedIds = [];

    for (let i = 1; i <= 6; i++) {
        const codeVal = document.querySelector(`[name="mod_code_${i}"]`).value.trim();
        const nameVal = document.querySelector(`[name="mod_name_${i}"]`).value.trim();

        if (codeVal !== '' || nameVal !== '') {
            hasModule = true;

            if (codeVal === '' || nameVal === '' || codeVal !== nameVal) {
                alert('Each selected row must have matching module code and module name.');
                return;
            }
            selectedIds.push(codeVal);
        }
    }

    if (!hasModule) {
        alert('Please select at least one module detail.');
        return;
    }

    const uniqueIds = [...new Set(selectedIds)];
    if (uniqueIds.length !== selectedIds.length) {
        alert('Please do not select the same module more than once.');
        return;
    }

    const btn = document.getElementById('submitMedicalBtn');
    btn.disabled = true;
    btn.textContent = 'Updating...';

    const form = document.getElementById('medicalExamForm');
    const formData = new FormData(form);

    $.ajax({
        url: 'exam_application/update_medical_exam_application.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                alert(response.message);
                window.location.href = 'student_exam_applications_list.php?type=medical';
            } else {
                alert(response.message);
            }
        },
        error: function() {
            alert('Something went wrong while updating application.');
        },
        complete: function() {
            btn.disabled = false;
            btn.textContent = 'Update Application';
        }
    });
}

populateBatches(selectedBatchId);
populateSemesters(selectedSemesterId);
</script>
</body>
</html>