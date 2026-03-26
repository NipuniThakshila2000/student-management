<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$allowed_types = ['first_time', 'medical', 'repeat'];
$application_type = $_GET['type'] ?? 'first_time';

if (!in_array($application_type, $allowed_types, true)) {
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

/* Subjects */
$subjects = [];
$result = $conn->query("
    SELECT id, semester_id, subject_name, subject_code
    FROM subjects
    ORDER BY subject_name ASC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
}

$page_titles = [
    'first_time' => 'Application for First Time Examination',
    'medical'    => 'Application for Medical Examination',
    'repeat'     => 'Application for Repeat Examination',
];

$application_title = $page_titles[$application_type] ?? 'Application for Examination';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Exam Application</title>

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
                        <img src="assets/logo.png" alt="Logo">
                    </div>
                    <div class="header-text">
                        <div class="centre">Examination &amp; Evaluation Centre</div>
                        <h1><?php echo htmlspecialchars($application_title); ?></h1>
                        <div class="uni">University of Vocational Technology</div>
                    </div>
                </div>

                <div class="form-body">
                    <form id="examForm" novalidate>
                        <input type="hidden" name="application_type" value="<?php echo htmlspecialchars($application_type); ?>">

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
                                <div class="field-num">01. Name</div>
                                <div class="field-inner">
                                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($student['full_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">02. National Identity Card No</div>
                                <div class="field-inner">
                                    <input type="text" name="nic" value="<?php echo htmlspecialchars($student['nic'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">03. Index No</div>
                                <div class="field-inner">
                                    <input type="text" name="index_no" value="<?php echo htmlspecialchars($student['index_no'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">04. Personal Address</div>
                                <div class="field-inner">
                                    <textarea name="address" required><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">05. Student ID No</div>
                                <div class="field-inner">
                                    <input type="text" name="student_id" value="<?php echo htmlspecialchars($student['student_id_no'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">06. Telephone No</div>
                                <div class="field-inner">
                                    <input type="tel" name="tel" value="<?php echo htmlspecialchars($student['telephone_no'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row" style="flex-direction: column; gap: .5rem;">
                                <div class="section-label">07. Subject / Modules applied for :</div>
                                <div class="table-wrap">
                                    <table class="subjects-tbl">
                                        <thead>
                                            <tr>
                                                <th style="width:30px">#</th>
                                                <th class="th-subj">Subject / Module</th>
                                                <th style="width:30px">#</th>
                                                <th class="th-subj">Subject / Module</th>
                                            </tr>
                                        </thead>
                                        <tbody id="subjectBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="form-footer">
                    <button type="button" class="btn-app btn-app-outline" onclick="clearForm()">Clear</button>
                    <button type="button" class="btn-app btn-app-primary" onclick="submitForm()" id="submitExamAppBtn">Submit Application</button>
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
const tbody = document.getElementById('subjectBody');

function buildSubjectRows() {
    tbody.innerHTML = '';
    for (let i = 1; i <= 6; i++) {
        const left = i;
        const right = i + 6;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="td-no">${left}.</td>
            <td class="td-subj">
                <div class="subject-block">
                    <select name="subj_${left}" class="subject-select" data-code-target="subject_code_${left}">
                        <option value="">Select Subject / Module</option>
                    </select>
                    <div class="subject-code" id="subject_code_${left}"></div>
                </div>
            </td>
            <td class="td-no">${right}.</td>
            <td class="td-subj">
                <div class="subject-block">
                    <select name="subj_${right}" class="subject-select" data-code-target="subject_code_${right}">
                        <option value="">Select Subject / Module</option>
                    </select>
                    <div class="subject-code" id="subject_code_${right}"></div>
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    }
}

function populateBatches() {
    const selectedDegreeId = degreeSelect.value;

    batchSelect.innerHTML = '<option value="">Select Batch</option>';
    semesterSelect.innerHTML = '<option value="">Select Semester</option>';

    clearSubjects();

    if (!selectedDegreeId) return;

    const filteredBatches = batches.filter(item => String(item.degree_program_id) === String(selectedDegreeId));

    filteredBatches.forEach(item => {
        const option = document.createElement('option');
        option.value = item.id;
        option.textContent = item.batch_name;
        batchSelect.appendChild(option);
    });
}

function populateSemesters() {
    const selectedBatchId = batchSelect.value;

    semesterSelect.innerHTML = '<option value="">Select Semester</option>';
    clearSubjects();

    if (!selectedBatchId) return;

    const filteredSemesters = semesters.filter(item => String(item.batch_id) === String(selectedBatchId));

    filteredSemesters.forEach(item => {
        const option = document.createElement('option');
        option.value = item.id;
        option.textContent = item.semester_name;
        semesterSelect.appendChild(option);
    });
}

function populateSubjects() {
    const selectedSemesterId = semesterSelect.value;
    const subjectSelects = document.querySelectorAll('.subject-select');

    subjectSelects.forEach(select => {
        select.innerHTML = '<option value="">Select Subject / Module</option>';
        const codeTarget = document.getElementById(select.dataset.codeTarget);
        if (codeTarget) codeTarget.textContent = '';

        if (!selectedSemesterId) return;

        const filteredSubjects = subjects.filter(item => String(item.semester_id) === String(selectedSemesterId));

        filteredSubjects.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.subject_name;
            option.setAttribute('data-code', item.subject_code ? item.subject_code : '');
            select.appendChild(option);
        });
    });
}

function clearSubjects() {
    document.querySelectorAll('.subject-select').forEach(select => {
        select.innerHTML = '<option value="">Select Subject / Module</option>';
    });
    document.querySelectorAll('.subject-code').forEach(el => {
        el.textContent = '';
    });
}

buildSubjectRows();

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
    populateSubjects();
});

document.addEventListener('change', function(e) {
    if (e.target.matches('.subject-select')) {
        const selectedOption = e.target.options[e.target.selectedIndex];
        const code = selectedOption ? selectedOption.getAttribute('data-code') : '';
        const codeTargetId = e.target.dataset.codeTarget;
        const codeEl = document.getElementById(codeTargetId);
        if (codeEl) {
            codeEl.textContent = code ? ('Code: ' + code) : '';
        }
    }
});

document.addEventListener('input', function(e) {
    if (e.target.matches('input, textarea, select')) {
        e.target.style.borderColor = '';
        e.target.style.boxShadow = '';
    }
});

function submitForm() {
    let ok = true;

    document.querySelectorAll('[required]').forEach(el => {
        if (!String(el.value).trim()) {
            el.style.borderColor = '#e53e3e';
            el.style.boxShadow = '0 0 0 3px rgba(229,62,62,.12)';
            ok = false;
        }
    });

    if (!ok) {
        showToast('Please fill in all required fields.', true);
        return;
    }

    const selectedSubjects = [];
    document.querySelectorAll('.subject-select').forEach(select => {
        if (select.value) {
            selectedSubjects.push(select.value);
        }
    });

    if (selectedSubjects.length === 0) {
        showToast('Please select at least one subject/module.', true);
        return;
    }

    const uniqueSubjects = [...new Set(selectedSubjects)];
    if (uniqueSubjects.length !== selectedSubjects.length) {
        showToast('Please do not select the same subject more than once.', true);
        return;
    }

    const btn = document.getElementById('submitExamAppBtn');
    btn.disabled = true;
    btn.textContent = 'Submitting...';

    $.ajax({
        url: 'exam_application/save_exam_application.php',
        type: 'POST',
        data: $('#examForm').serialize(),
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
        document.getElementById('examForm').reset();

        document.querySelectorAll('input, textarea, select').forEach(el => {
            el.style.borderColor = '';
            el.style.boxShadow = '';
        });

        document.querySelector('input[name="full_name"]').value = "<?php echo htmlspecialchars($student['full_name'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="nic"]').value = "<?php echo htmlspecialchars($student['nic'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="index_no"]').value = "<?php echo htmlspecialchars($student['index_no'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('textarea[name="address"]').value = "<?php echo htmlspecialchars($student['address'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="student_id"]').value = "<?php echo htmlspecialchars($student['student_id_no'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="tel"]').value = "<?php echo htmlspecialchars($student['telephone_no'] ?? '', ENT_QUOTES); ?>";

        degreeSelect.value = '';
        batchSelect.innerHTML = '<option value="">Select Batch</option>';
        semesterSelect.innerHTML = '<option value="">Select Semester</option>';
        buildSubjectRows();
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