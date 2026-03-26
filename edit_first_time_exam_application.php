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
    header("Location: student_exam_applications_list.php?type=first_time");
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
      AND ea.application_type = 'first_time'
      AND ea.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param("ii", $application_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$application = $result->fetch_assoc();
$stmt->close();

if (!$application) {
    header("Location: student_exam_applications_list.php?type=first_time");
    exit;
}

if (($application['submit_status'] ?? '') === 'approved') {
    header("Location: view_exam_request.php?id=" . $application_id);
    exit;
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

/* Existing selected subjects */
$selected_subjects = [];
$stmt = $conn->prepare("
    SELECT subject_id
    FROM exam_application_subjects
    WHERE exam_application_id = ?
    ORDER BY id ASC
");
$stmt->bind_param("i", $application_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $selected_subjects[] = (int)$row['subject_id'];
}
$stmt->close();

while (count($selected_subjects) < 12) {
    $selected_subjects[] = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Edit First Time Exam Application</title>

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
                        <h1>Edit First Time Examination Application</h1>
                        <div class="uni">University of Vocational Technology</div>
                    </div>
                </div>

                <div class="form-body">
                    <form id="examForm" novalidate>
                        <input type="hidden" name="application_id" value="<?php echo (int)$application['id']; ?>">
                        <input type="hidden" name="application_type" value="first_time">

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
                                <div class="field-num">01. Name</div>
                                <div class="field-inner">
                                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($application['full_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">02. National Identity Card No</div>
                                <div class="field-inner">
                                    <input type="text" name="nic" value="<?php echo htmlspecialchars($application['nic'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">03. Index No</div>
                                <div class="field-inner">
                                    <input type="text" name="index_no" value="<?php echo htmlspecialchars($application['index_no'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">04. Personal Address</div>
                                <div class="field-inner">
                                    <textarea name="address" required><?php echo htmlspecialchars($application['address'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">05. Student ID No</div>
                                <div class="field-inner">
                                    <input type="text" name="student_id" value="<?php echo htmlspecialchars($application['student_id_no'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">06. Telephone No</div>
                                <div class="field-inner">
                                    <input type="tel" name="tel" value="<?php echo htmlspecialchars($application['telephone_no'] ?? ''); ?>" required>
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
                    <a href="student_exam_applications_list.php?type=first_time" class="btn-app btn-app-outline">Back</a>
                    <button type="button" class="btn-app btn-app-primary" onclick="submitForm()" id="submitExamAppBtn">Update Application</button>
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
const selectedSubjects = <?php echo json_encode($selected_subjects, JSON_UNESCAPED_UNICODE); ?>;

const selectedBatchId = "<?php echo (int)$application['batch_id']; ?>";
const selectedSemesterId = "<?php echo (int)$application['semester_id']; ?>";

const degreeSelect = document.getElementById('degree_program_id');
const batchSelect = document.getElementById('batch_id');
const semesterSelect = document.getElementById('semester_id');
const tbody = document.getElementById('subjectBody');

function buildSubjectRows() {
    tbody.innerHTML = '';
    for (let i = 1; i <= 6; i++) {
        const left = i;
        const right = i + 6;

        const leftValue = selectedSubjects[left - 1] || '';
        const rightValue = selectedSubjects[right - 1] || '';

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

function populateBatches(selected = '') {
    const selectedDegreeId = degreeSelect.value;
    batchSelect.innerHTML = '<option value="">Select Batch</option>';
    semesterSelect.innerHTML = '<option value="">Select Semester</option>';

    if (!selectedDegreeId) return;

    const filteredBatches = batches.filter(item => String(item.degree_program_id) === String(selectedDegreeId));

    filteredBatches.forEach(item => {
        const option = document.createElement('option');
        option.value = item.id;
        option.textContent = item.batch_name;
        if (String(item.id) === String(selected)) option.selected = true;
        batchSelect.appendChild(option);
    });
}

function populateSemesters(selected = '') {
    const selectedBatchIdLocal = batchSelect.value;
    semesterSelect.innerHTML = '<option value="">Select Semester</option>';

    if (!selectedBatchIdLocal) return;

    const filteredSemesters = semesters.filter(item => String(item.batch_id) === String(selectedBatchIdLocal));

    filteredSemesters.forEach(item => {
        const option = document.createElement('option');
        option.value = item.id;
        option.textContent = item.semester_name;
        if (String(item.id) === String(selected)) option.selected = true;
        semesterSelect.appendChild(option);
    });
}

function populateSubjects() {
    const selectedSemesterIdLocal = semesterSelect.value;
    const subjectSelects = document.querySelectorAll('.subject-select');

    subjectSelects.forEach((select, index) => {
        const selectedValue = selectedSubjects[index] || '';
        select.innerHTML = '<option value="">Select Subject / Module</option>';

        const codeTarget = document.getElementById(select.dataset.codeTarget);
        if (codeTarget) codeTarget.textContent = '';

        if (!selectedSemesterIdLocal) return;

        const filteredSubjects = subjects.filter(item => String(item.semester_id) === String(selectedSemesterIdLocal));

        filteredSubjects.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.subject_name;
            option.setAttribute('data-code', item.subject_code ? item.subject_code : '');
            if (String(item.id) === String(selectedValue)) option.selected = true;
            select.appendChild(option);
        });

        const selectedOption = select.options[select.selectedIndex];
        const code = selectedOption ? selectedOption.getAttribute('data-code') : '';
        if (codeTarget) {
            codeTarget.textContent = code ? ('Code: ' + code) : '';
        }
    });
}

degreeSelect.addEventListener('change', function() {
    batchSelect.value = '';
    semesterSelect.value = '';
    buildSubjectRows();
    populateBatches();
});

batchSelect.addEventListener('change', function() {
    semesterSelect.value = '';
    buildSubjectRows();
    populateSemesters();
});

semesterSelect.addEventListener('change', function() {
    buildSubjectRows();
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
        alert('Please fill in all required fields.');
        return;
    }

    const selectedSubjectValues = [];
    document.querySelectorAll('.subject-select').forEach(select => {
        if (select.value) {
            selectedSubjectValues.push(select.value);
        }
    });

    if (selectedSubjectValues.length === 0) {
        alert('Please select at least one subject/module.');
        return;
    }

    const uniqueSubjects = [...new Set(selectedSubjectValues)];
    if (uniqueSubjects.length !== selectedSubjectValues.length) {
        alert('Please do not select the same subject more than once.');
        return;
    }

    const btn = document.getElementById('submitExamAppBtn');
    btn.disabled = true;
    btn.textContent = 'Updating...';

    $.ajax({
        url: 'exam_application/update_first_time_exam_application.php',
        type: 'POST',
        data: $('#examForm').serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                alert(response.message);
                window.location.href = 'student_exam_applications_list.php?type=first_time';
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

buildSubjectRows();
populateBatches(selectedBatchId);
populateSemesters(selectedSemesterId);
populateSubjects();
</script>
</body>
</html>