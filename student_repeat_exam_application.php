<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$application_type = $_GET['type'] ?? 'repeat';

if ($application_type !== 'repeat') {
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
<title>Application for Examinations of Internal (Repeat)</title>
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
                        <h1>Application for Examinations of Internal (Repeat)</h1>
                        <div class="uni">University of Vocational Technology</div>
                    </div>
                </div>

                <div class="form-body">
                    <form id="repeatExamForm" novalidate>
                        <input type="hidden" name="application_type" value="repeat">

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
                                <div class="field-num">01.</div>
                                <div class="field-inner">
                                    <div class="field-name">Name in Full</div>
                                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($student['full_name'] ?? ''); ?>" required/>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">02.</div>
                                <div class="field-inner">
                                    <div class="field-name">National Identity Card No.</div>
                                    <input type="text" name="nic" value="<?php echo htmlspecialchars($student['nic'] ?? ''); ?>" required/>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">03.</div>
                                <div class="field-inner">
                                    <div class="field-name">Reg. No. / Index No.</div>
                                    <input type="text" name="reg_no" value="<?php echo htmlspecialchars($student['index_no'] ?? ''); ?>" required/>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">04.</div>
                                <div class="field-inner">
                                    <div class="field-name">Personal Address</div>
                                    <textarea name="address" required><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">05.</div>
                                <div class="field-inner">
                                    <div class="two-col">
                                        <div>
                                            <div class="field-name">Student ID No.</div>
                                            <input type="text" name="student_id" value="<?php echo htmlspecialchars($student['student_id_no'] ?? ''); ?>" placeholder="Enter Student ID No."/>
                                        </div>
                                        <div>
                                            <div class="field-name">E-Mail</div>
                                            <input type="email" name="email" value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" required/>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="field-row">
                                <div class="field-num">06.</div>
                                <div class="field-inner">
                                    <div class="field-name">Telephone No.</div>
                                    <input type="tel" name="tel" value="<?php echo htmlspecialchars($student['telephone_no'] ?? ''); ?>" required/>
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
                    <button type="button" class="btn btn-outline" onclick="clearForm()">
                        <svg viewBox="0 0 24 24"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                        Clear
                    </button>
                    <button type="button" class="btn btn-primary" onclick="submitForm()" id="submitRepeatBtn">
                        <svg viewBox="0 0 24 24"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                        Submit Application
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>

<div class="toast" id="toast">
    <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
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

function buildSubjectOptions(list, type) {
    let html = '<option value="">Select ' + (type === 'code' ? 'Module Code' : 'Module Name') + '</option>';
    list.forEach(item => {
        const label = type === 'code' ? item.subject_code : item.subject_name;
        html += `<option value="${item.id}">${escapeHtml(label)}</option>`;
    });
    return html;
}

function buildSubjectRows() {
    const selectedSubjects = getSubjectsForSelectedSemester();
    const disabledAttr = selectedSubjects.length ? '' : 'disabled';
    tbody.innerHTML = '';

    for (let i = 1; i <= 6; i++) {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="td-no">${String(i).padStart(2, '0')}</td>
            <td class="td-code">
                <select name="subj_code_${i}" class="repeat-code-select" data-row="${i}" ${disabledAttr}>
                    ${buildSubjectOptions(selectedSubjects, 'code')}
                </select>
            </td>
            <td class="td-subj">
                <select name="subj_name_${i}" class="repeat-name-select" data-row="${i}" ${disabledAttr}>
                    ${buildSubjectOptions(selectedSubjects, 'name')}
                </select>
            </td>
            ${['ca','end','med'].map(k => `
                <td>
                    <label class="cb-wrap">
                        <input type="checkbox" name="${k}_${i}"/>
                        <span class="cb-box"></span>
                    </label>
                </td>
            `).join('')}
        `;
        tbody.appendChild(tr);
    }
}

function populateBatches() {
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
        batchSelect.appendChild(option);
    });

    buildSubjectRows();
}

function populateSemesters() {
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
                showToast(`Please select matching module code and module name for row ${i}.`, true);
                return;
            }

            if (!ca && !endExam && !medical) {
                showToast(`Please select CA, End Exam, or Medical for row ${i}.`, true);
                return;
            }

            selectedIds.push(code);
        }
    }

    if (!hasSubject) {
        showToast('Please select at least one subject/module.', true);
        return;
    }

    const uniqueIds = [...new Set(selectedIds)];
    if (uniqueIds.length !== selectedIds.length) {
        showToast('Please do not select the same subject more than once.', true);
        return;
    }

    const submitBtn = document.getElementById('submitRepeatBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = `
        <svg viewBox="0 0 24 24"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
        Saving...
    `;

    const form = document.getElementById('repeatExamForm');
    const formData = new FormData(form);

    fetch('exam_application/save_repeat_exam_application.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            showToast(data.message || 'Application submitted successfully.');
            setTimeout(() => {
                window.location.href = 'student_exam_applications.php';
            }, 1200);
        } else {
            showToast(data.message || 'Failed to save application.', true);
        }
    })
    .catch(error => {
        showToast('Something went wrong while saving.', true);
        console.error(error);
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = `
            <svg viewBox="0 0 24 24"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            Submit Application
        `;
    });
}

function clearForm() {
    if (confirm('Clear all form data?')) {
        document.getElementById('repeatExamForm').reset();

        document.querySelectorAll('input, textarea, select').forEach(el => {
            el.style.borderColor = '';
            el.style.boxShadow = '';
        });

        document.querySelector('input[name="full_name"]').value = "<?php echo htmlspecialchars($student['full_name'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="nic"]').value = "<?php echo htmlspecialchars($student['nic'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="reg_no"]').value = "<?php echo htmlspecialchars($student['index_no'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="student_id"]').value = "<?php echo htmlspecialchars($student['student_id_no'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('textarea[name="address"]').value = "<?php echo htmlspecialchars($student['address'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="email"]').value = "<?php echo htmlspecialchars($student['email'] ?? '', ENT_QUOTES); ?>";
        document.querySelector('input[name="tel"]').value = "<?php echo htmlspecialchars($student['telephone_no'] ?? '', ENT_QUOTES); ?>";

        degreeSelect.value = '';
        batchSelect.innerHTML = '<option value="">Select Batch</option>';
        semesterSelect.innerHTML = '<option value="">Select Semester</option>';
        buildSubjectRows();
    }
}

function showToast(msg, err = false) {
    const t = document.getElementById('toast');
    document.getElementById('toastMsg').textContent = msg;
    t.style.background = err ? '#7f1d1d' : '#0d1f4e';
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3500);
}

buildSubjectRows();
</script>
</body>
</html>