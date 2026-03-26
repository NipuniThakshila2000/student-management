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
    header("Location: student_exam_applications.php");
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
      AND ea.application_type = 'repeat'
      AND ea.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param("ii", $application_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$application = $result->fetch_assoc();
$stmt->close();

if (!$application) {
    header("Location: student_exam_applications_list.php?type=repeat");
    exit;
}

if (($application['submit_status'] ?? '') === 'approved') {
    header("Location: view_repeat_exam.php?id=" . $application_id);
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
    SELECT id, semester_id, subject_code, subject_name
    FROM subjects
    ORDER BY subject_code ASC, subject_name ASC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
}

/* current selected subjects */
$current_rows = [];
$stmt = $conn->prepare("
    SELECT 
        eas.subject_id,
        eas.is_ca,
        eas.is_end_exam,
        eas.is_medical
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
        'is_ca' => 0,
        'is_end_exam' => 0,
        'is_medical' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Edit Repeat Exam Application</title>
<?php include 'includes/header.php'?>

</head>
<body>

<?php include 'includes/sidebar.php'?>
<div class="main-wrapper">
<?php include 'includes/topbar.php'?>

<div class="content-area">
<div class="repeat-app-wrap">
<div class="paper">

    <div class="form-header">
        <div class="header-logo">
            <img src="assets/logo.png" alt="Logo">
        </div>
        <div class="header-text">
            <div class="centre">Examination &amp; Evaluation Centre</div>
            <h1>Edit Application for Examinations of Internal (Repeat)</h1>
            <div class="uni">University of Vocational Technology</div>
        </div>
    </div>

    <div class="form-body">
        <form id="repeatExamForm" novalidate>
            <input type="hidden" name="application_id" value="<?php echo (int)$application['id']; ?>">
            <input type="hidden" name="application_type" value="repeat">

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
                    <div class="field-num">01.</div>
                    <div class="field-inner">
                        <div class="field-name">Name in Full</div>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($application['full_name'] ?? ''); ?>" required/>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-num">02.</div>
                    <div class="field-inner">
                        <div class="field-name">National Identity Card No.</div>
                        <input type="text" name="nic" value="<?php echo htmlspecialchars($application['nic'] ?? ''); ?>" required/>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-num">03.</div>
                    <div class="field-inner">
                        <div class="field-name">Reg. No. / Index No.</div>
                        <input type="text" name="reg_no" value="<?php echo htmlspecialchars($application['index_no'] ?? ''); ?>" required/>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-num">04.</div>
                    <div class="field-inner">
                        <div class="field-name">Personal Address</div>
                        <textarea name="address" required><?php echo htmlspecialchars($application['address'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-num">05.</div>
                    <div class="field-inner">
                        <div class="two-col">
                            <div>
                                <div class="field-name">Student ID No.</div>
                                <input type="text" name="student_id" value="<?php echo htmlspecialchars($application['student_id_no'] ?? ''); ?>">
                            </div>
                            <div>
                                <div class="field-name">E-Mail</div>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($application['email'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-num">06.</div>
                    <div class="field-inner">
                        <div class="field-name">Telephone No.</div>
                        <input type="tel" name="tel" value="<?php echo htmlspecialchars($application['telephone_no'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field-num">07.</div>
                    <div class="field-inner">
                        <div class="field-name">Subjects / Modules Applied For</div>
                        <div class="table-wrap">
                            <table class="subjects-tbl">
                                <thead>
                                    <tr>
                                        <th style="width:42px">No</th>
                                        <th class="th-code" style="width:24%">Module Code</th>
                                        <th class="th-subj">Subject / Module</th>
                                        <th style="width:68px">CA</th>
                                        <th style="width:80px">End Exam</th>
                                        <th style="width:75px">Medical</th>
                                    </tr>
                                </thead>
                                <tbody id="subjectBody"></tbody>
                            </table>
                        </div>
                        <div class="note">
                            Please specify whether CA or End Exam is applied or availability of Medicals for repeat exams clearly. (Put a ✓ in relevant columns)
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="form-footer">
        <a href="student_exam_applications_list.php?type=repeat" class="btn btn-outline">Back</a>
        <button type="button" class="btn btn-primary" onclick="submitForm()" id="submitRepeatBtn">Update Application</button>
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
const tbody = document.getElementById('subjectBody');

const selectedBatchId = "<?php echo (int)$application['batch_id']; ?>";
const selectedSemesterId = "<?php echo (int)$application['semester_id']; ?>";

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function getSubjectsForSelectedSemester() {
    const semesterId = semesterSelect.value;
    if (!semesterId) return [];
    return subjects.filter(item => String(item.semester_id) === String(semesterId));
}

function buildSubjectOptions(list, type, selectedValue = '') {
    let html = '<option value="">Select ' + (type === 'code' ? 'Module Code' : 'Module Name') + '</option>';
    list.forEach(item => {
        const label = type === 'code' ? item.subject_code : item.subject_name;
        const selected = String(item.id) === String(selectedValue) ? 'selected' : '';
        html += `<option value="${item.id}" ${selected}>${escapeHtml(label)}</option>`;
    });
    return html;
}

function buildSubjectRows() {
    const selectedSubjects = getSubjectsForSelectedSemester();
    const disabledAttr = selectedSubjects.length ? '' : 'disabled';
    tbody.innerHTML = '';

    for (let i = 1; i <= 6; i++) {
        const rowData = existingRows[i - 1] || {
            subject_id: '',
            is_ca: 0,
            is_end_exam: 0,
            is_medical: 0
        };

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="td-no">${String(i).padStart(2, '0')}</td>
            <td class="td-code">
                <select name="subj_code_${i}" class="repeat-code-select" data-row="${i}" ${disabledAttr}>
                    ${buildSubjectOptions(selectedSubjects, 'code', rowData.subject_id)}
                </select>
            </td>
            <td class="td-subj">
                <select name="subj_name_${i}" class="repeat-name-select" data-row="${i}" ${disabledAttr}>
                    ${buildSubjectOptions(selectedSubjects, 'name', rowData.subject_id)}
                </select>
            </td>
            <td>
                <label class="cb-wrap">
                    <input type="checkbox" name="ca_${i}" ${parseInt(rowData.is_ca) === 1 ? 'checked' : ''}>
                    <span class="cb-box"></span>
                </label>
            </td>
            <td>
                <label class="cb-wrap">
                    <input type="checkbox" name="end_${i}" ${parseInt(rowData.is_end_exam) === 1 ? 'checked' : ''}>
                    <span class="cb-box"></span>
                </label>
            </td>
            <td>
                <label class="cb-wrap">
                    <input type="checkbox" name="med_${i}" ${parseInt(rowData.is_medical) === 1 ? 'checked' : ''}>
                    <span class="cb-box"></span>
                </label>
            </td>
        `;
        tbody.appendChild(tr);
    }
}

function populateBatches(selected = '') {
    const degreeId = degreeSelect.value;
    batchSelect.innerHTML = '<option value="">Select Batch</option>';
    semesterSelect.innerHTML = '<option value="">Select Semester</option>';

    if (!degreeId) {
        buildSubjectRows();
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
        buildSubjectRows();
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

    buildSubjectRows();
}

function syncRowByCode(rowNo) {
    const codeSelect = document.querySelector(`select[name="subj_code_${rowNo}"]`);
    const nameSelect = document.querySelector(`select[name="subj_name_${rowNo}"]`);
    const selectedId = codeSelect.value.trim();
    if (!selectedId) {
        nameSelect.value = '';
        return;
    }
    nameSelect.value = selectedId;
}

function syncRowByName(rowNo) {
    const codeSelect = document.querySelector(`select[name="subj_code_${rowNo}"]`);
    const nameSelect = document.querySelector(`select[name="subj_name_${rowNo}"]`);
    const selectedId = nameSelect.value.trim();
    if (!selectedId) {
        codeSelect.value = '';
        return;
    }
    codeSelect.value = selectedId;
}

degreeSelect.addEventListener('change', function() {
    batchSelect.value = '';
    semesterSelect.value = '';
    populateBatches();
    buildSubjectRows();
});

batchSelect.addEventListener('change', function() {
    semesterSelect.value = '';
    populateSemesters();
});

semesterSelect.addEventListener('change', function() {
    buildSubjectRows();
});

document.addEventListener('change', function(e) {
    if (e.target.matches('.repeat-code-select')) {
        syncRowByCode(e.target.getAttribute('data-row'));
    }
    if (e.target.matches('.repeat-name-select')) {
        syncRowByName(e.target.getAttribute('data-row'));
    }
});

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

    let hasSubject = false;
    const selectedIds = [];

    for (let i = 1; i <= 6; i++) {
        const code = document.querySelector(`[name="subj_code_${i}"]`).value.trim();
        const name = document.querySelector(`[name="subj_name_${i}"]`).value.trim();
        const ca = document.querySelector(`[name="ca_${i}"]`).checked;
        const endExam = document.querySelector(`[name="end_${i}"]`).checked;
        const medical = document.querySelector(`[name="med_${i}"]`).checked;

        if (code !== '' || name !== '' || ca || endExam || medical) {
            hasSubject = true;

            if (code === '' || name === '' || code !== name) {
                alert(`Please select matching module code and module name for row ${i}.`);
                return;
            }

            if (!ca && !endExam && !medical) {
                alert(`Please select CA, End Exam, or Medical for row ${i}.`);
                return;
            }

            selectedIds.push(code);
        }
    }

    if (!hasSubject) {
        alert('Please select at least one subject/module.');
        return;
    }

    const uniqueIds = [...new Set(selectedIds)];
    if (uniqueIds.length !== selectedIds.length) {
        alert('Please do not select the same subject more than once.');
        return;
    }

    const btn = document.getElementById('submitRepeatBtn');
    btn.disabled = true;
    btn.textContent = 'Updating...';

    const formData = new FormData(document.getElementById('repeatExamForm'));

    fetch('exam_application/update_repeat_exam_application.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            alert(data.message || 'Application updated successfully.');
            window.location.href = 'student_exam_applications_list.php?type=repeat';
        } else {
            alert(data.message || 'Failed to update application.');
        }
    })
    .catch(() => {
        alert('Something went wrong while updating.');
    })
    .finally(() => {
        btn.disabled = false;
        btn.textContent = 'Update Application';
    });
}

populateBatches(selectedBatchId);
populateSemesters(selectedSemesterId);
</script>
</body>
</html>