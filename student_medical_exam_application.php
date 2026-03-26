<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$application_type = $_GET['type'] ?? 'medical';

if ($application_type !== 'medical') {
    header("Location: student_exam_applications.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT id, full_name, nic, index_no, student_id_no, email, address, telephone_no
    FROM users
    WHERE id = ? AND role = 'student'
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    die("Student record not found.");
}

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

/* Subjects / Modules */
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Medical Exam Application</title>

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
                        <h1>Requesting Permission to Sit the Next Immediate<br>Semester-End Examination as the Medical Attempt</h1>
                        <div class="uni">University of Vocational Technology</div>
                    </div>
                </div>

                <div class="form-body">
                    <form id="medicalExamForm" novalidate enctype="multipart/form-data">
                        <input type="hidden" name="application_type" value="medical">

                        <div class="course-box">
                            <div class="course-row">
                                <div class="course-field">
                                    <span class="lbl">Degree Program</span>
                                    <select name="degree_program_id" id="degree_program_id" required>
                                        <option value="">Select Degree Program</option>
                                        <?php foreach ($degree_programs as $degree): ?>
                                            <option value="<?php echo (int) $degree['id']; ?>">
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
                                    <input type="text" name="reg_no" value="<?php echo htmlspecialchars($student['index_no'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">2.</div>
                                <div class="field-label-text">Name with Initials:</div>
                                <div class="field-inner">
                                    <input type="text" name="name" value="<?php echo htmlspecialchars($student['full_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">3.</div>
                                <div class="field-label-text">Address:</div>
                                <div class="field-inner">
                                    <textarea name="address" required><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">4.</div>
                                <div class="field-label-text">Contact No.:</div>
                                <div class="field-inner">
                                    <input type="tel" name="contact" value="<?php echo htmlspecialchars($student['telephone_no'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row" style="flex-direction: column; gap: .3rem;">
                                <div style="display:flex; align-items:center; gap:.6rem;">
                                    <div class="field-num">5.</div>
                                    <div class="field-label-text md">Medical Validity Period:</div>
                                    <div class="inline-row">
                                        <span class="lbl">From</span>
                                        <input type="date" name="med_from" required>
                                        <span class="lbl">To</span>
                                        <input type="date" name="med_to" required>
                                    </div>
                                </div>
                                <div class="med-note">(Please indicate the dates for which the medical certificate is valid)</div>

                                <div class="upload-wrap">
                                    <label class="upload-btn">
                                        Upload Medical Report
                                        <input type="file" id="medFile" name="med_report" accept=".pdf,.jpg,.jpeg,.png" onchange="showFileName(this)" required>
                                    </label>
                                    <div class="upload-filename" id="fileName">No file chosen</div>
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
                    <button type="button" class="btn-app btn-app-outline" onclick="clearForm()">Clear</button>
                    <button type="button" class="btn-app btn-app-primary" onclick="submitForm()" id="submitMedicalBtn">Submit Application</button>
                </div>

            </div>
        </div>
    </div>
</div>

<div class="toast-app" id="toastApp">
    <span id="toastMsg">Submitted successfully!</span>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');

if (menuToggle) {
    menuToggle.addEventListener('click', function () {
        sidebar.classList.toggle('show');
    });
}

const batches = <?php echo json_encode($batches, JSON_UNESCAPED_UNICODE); ?>;
const semesters = <?php echo json_encode($semesters, JSON_UNESCAPED_UNICODE); ?>;
const subjects = <?php echo json_encode($subjects, JSON_UNESCAPED_UNICODE); ?>;

const degreeSelect = document.getElementById('degree_program_id');
const batchSelect = document.getElementById('batch_id');
const semesterSelect = document.getElementById('semester_id');
const moduleBody = document.getElementById('moduleBody');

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
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="td-no">${i}</td>
            <td class="td-input">
                <select name="mod_code_${i}" class="module-code-select" data-row="${i}" ${disabledAttr}>
                    ${buildSubjectOptions(selectedSubjects, 'code')}
                </select>
            </td>
            <td class="td-input">
                <select name="mod_name_${i}" class="module-name-select" data-row="${i}" ${disabledAttr}>
                    ${buildSubjectOptions(selectedSubjects, 'name')}
                </select>
            </td>
            <td class="td-input">
                <input type="text" name="mod_elig_${i}" placeholder="Optional">
            </td>
            <td class="td-input">
                <input type="date" name="mod_date_${i}">
            </td>
        `;
        moduleBody.appendChild(tr);
    }
}

function populateBatches() {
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
        batchSelect.appendChild(option);
    });

    buildModuleRows();
}

function populateSemesters() {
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

buildModuleRows();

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

document.addEventListener('input', function(e) {
    if (e.target.matches('input, textarea, select')) {
        e.target.style.borderColor = '';
        e.target.style.boxShadow = '';
    }
});

function showFileName(input) {
    const fileName = document.getElementById('fileName');
    fileName.textContent = input.files.length ? input.files[0].name : 'No file chosen';
}

function submitForm() {
    let ok = true;
    document.querySelectorAll('[required]').forEach(el => {
        if (el.type === 'file') {
            if (!el.files || el.files.length === 0) {
                ok = false;
            }
        } else if (!String(el.value).trim()) {
            ok = false;
            el.style.borderColor = '#e53e3e';
            el.style.boxShadow = '0 0 0 3px rgba(229,62,62,.12)';
        }
    });

    if (!ok) {
        showToast('Please fill in all required fields.', true);
        return;
    }

    let hasModule = false;
    for (let i = 1; i <= 6; i++) {
        const code = document.querySelector(`[name="mod_code_${i}"]`).value.trim();
        const name = document.querySelector(`[name="mod_name_${i}"]`).value.trim();
        if (code !== '' || name !== '') {
            hasModule = true;
            break;
        }
    }

    if (!hasModule) {
        showToast('Please select at least one module detail.', true);
        return;
    }

    const selectedIds = [];
    for (let i = 1; i <= 6; i++) {
        const codeVal = document.querySelector(`[name="mod_code_${i}"]`).value.trim();
        const nameVal = document.querySelector(`[name="mod_name_${i}"]`).value.trim();

        if (codeVal !== '' || nameVal !== '') {
            if (codeVal === '' || nameVal === '' || codeVal !== nameVal) {
                showToast('Each selected row must have matching module code and module name.', true);
                return;
            }
            selectedIds.push(codeVal);
        }
    }

    const uniqueIds = [...new Set(selectedIds)];
    if (uniqueIds.length !== selectedIds.length) {
        showToast('Please do not select the same module more than once.', true);
        return;
    }

    const btn = document.getElementById('submitMedicalBtn');
    btn.disabled = true;
    btn.textContent = 'Submitting...';

    const form = document.getElementById('medicalExamForm');
    const formData = new FormData(form);

    $.ajax({
        url: 'exam_application/save_medical_exam_application.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                showToast(response.message, false);
                setTimeout(function() {
                    window.location.href = response.redirect_url;
                }, 1200);
            } else {
                showToast(response.message, true);
            }
        },
        error: function() {
            showToast('Something went wrong while submitting application.', true);
        },
        complete: function() {
            btn.disabled = false;
            btn.textContent = 'Submit Application';
        }
    });
}

function clearForm() {
    if (confirm('Clear all form data?')) {
        document.getElementById('medicalExamForm').reset();
        document.getElementById('fileName').textContent = 'No file chosen';

        document.querySelectorAll('input, textarea, select').forEach(el => {
            el.style.borderColor = '';
            el.style.boxShadow = '';
        });

        document.querySelector('input[name="reg_no"]').value = "<?php echo htmlspecialchars($student['index_no'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="name"]').value = "<?php echo htmlspecialchars($student['full_name'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('textarea[name="address"]').value = "<?php echo htmlspecialchars($student['address'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="contact"]').value = "<?php echo htmlspecialchars($student['telephone_no'] ?? '', ENT_QUOTES); ?>";

        degreeSelect.value = '';
        batchSelect.innerHTML = '<option value="">Select Batch</option>';
        semesterSelect.innerHTML = '<option value="">Select Semester</option>';
        buildModuleRows();
    }
}

function showToast(msg, err = false) {
    const t = document.getElementById('toastApp');
    document.getElementById('toastMsg').textContent = msg;
    t.style.background = err ? '#7f1d1d' : '#0d1f4e';
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3500);
}
</script>
</body>
</html>