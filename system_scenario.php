<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: student_dashboard.php");
    exit;
}

$scenario_roles = [
    'Student',
    'Lecturer',
    'Coordinator',
    'Head of Department (HOD)',
    'Dean',
    'Exam Board Member',
    'Exam Department / Examination AR',
    'Exam Data Entry MA',
    'Student Services Unit',
    'University Doctor',
    'Finance Board',
];

$general_behaviors = [
    'Every user role logs in with unique credentials.',
    'All transactions generate a timestamp and log entry.',
    'System sends notifications (email/SMS/portal alerts) at each approval stage.',
    'Data cannot be modified after exam department archiving unless re-opened formally.',
];

$flow_summaries = [
    'Exam Results Flow' => ['Coordinator', 'HOD', 'Dean', 'Exam Department', 'Exam Board (Authentication)'],
    'Medical Application Flow' => ['Student', 'University Doctor', 'Faculty Board'],
    'Exam Application Flow' => ['Student', 'Lecturer', 'Exam Department'],
    'Repeat Application Flow' => ['Student', 'Student Services Unit', 'Finance Board', 'Exam Department'],
    'Student Account Approval' => ['Student', 'HOD'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Scenario</title>

    <?php include 'includes/header.php'?>
    <style>
        .scenario-hero {
            background: var(--white);
            border: 1px solid rgba(13, 31, 78, 0.08);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(13, 31, 78, 0.05);
        }

        .eyebrow {
            text-transform: uppercase;
            letter-spacing: 0.12rem;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--blue-main);
        }

        .scenario-section {
            background: var(--white);
            border: 1px solid rgba(13, 31, 78, 0.08);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 6px 24px rgba(13, 31, 78, 0.04);
        }

        .scenario-section + .scenario-section {
            margin-top: 24px;
        }

        .section-heading h5 {
            font-weight: 700;
            color: var(--navy-dark);
        }

        .role-card {
            background: var(--blue-light-bg);
            border: 1px dashed var(--blue-border-soft);
            border-radius: 14px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
            color: var(--navy-dark);
            box-shadow: inset 0 0 0 1px rgba(30, 86, 160, 0.05);
        }

        .role-icon {
            width: 36px;
            height: 36px;
            border-radius: 12px;
            background: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--blue-main);
            box-shadow: 0 4px 12px rgba(13, 31, 78, 0.15);
        }

        .scenario-card {
            border: 1px solid rgba(13, 31, 78, 0.08);
            border-radius: 18px;
            padding: 20px;
            height: 100%;
            background: #fdfefe;
        }

        .section-label {
            text-transform: uppercase;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            letter-spacing: 0.08rem;
            margin-bottom: 0.5rem;
        }

        .scenario-steps {
            padding-left: 1.25rem;
            margin-bottom: 0;
            color: var(--text-dark);
        }

        .scenario-steps li {
            margin-bottom: 0.45rem;
            line-height: 1.5;
        }

        .scenario-list {
            padding-left: 1.1rem;
            color: var(--text-dark);
        }

        .scenario-note {
            background: var(--blue-light-bg);
            border-radius: 12px;
            padding: 12px 16px;
            border: 1px solid var(--blue-border-soft);
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .flow-card {
            border: 1px solid rgba(13, 31, 78, 0.08);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 16px;
            background: var(--white);
        }

        .flow-title {
            font-weight: 600;
            color: var(--navy-dark);
            margin-bottom: 0.5rem;
        }

        .flow-track {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.4rem;
        }

        .flow-node {
            background: var(--blue-light-bg);
            border-radius: 999px;
            padding: 6px 14px;
            font-weight: 600;
            color: var(--blue-main);
            border: 1px solid var(--blue-border-soft);
        }

        .flow-arrow {
            color: var(--text-muted);
            font-weight: 700;
        }

        @media (max-width: 767px) {
            .scenario-hero,
            .scenario-section {
                padding: 18px;
            }
        }
    </style>
</head>
<body>

    <?php include 'includes/sidebar.php'?>

    <div class="main-wrapper">
        <?php include 'includes/topbar.php'?>

        <div class="content-area">
            <div class="scenario-hero mb-4">
                <p class="eyebrow mb-2">System Scenario &mdash; University Exam Management System</p>
                <h2 class="fw-bold text-dark mb-3">End-to-end oversight for exam results and student applications</h2>
                <p class="mb-0 text-muted">This view captures how every academic and administrative touchpoint collaborates when results are uploaded, validated, approved, and when students request access, medical relief, normal exams, or repeat attempts.</p>
            </div>

            <div class="scenario-section mb-4">
                <div class="section-heading mb-3">
                    <h5 class="mb-1">1. User Roles in the System</h5>
                    <p class="text-muted mb-0">Each workflow references these dedicated responsibilities.</p>
                </div>
                <div class="row g-3">
                    <?php foreach ($scenario_roles as $role): ?>
                        <div class="col-sm-6 col-lg-3">
                            <div class="role-card h-100">
                                <span class="role-icon">
                                    <i class="bi bi-person-check"></i>
                                </span>
                                <span><?php echo htmlspecialchars($role); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="scenario-section mb-4">
                <div class="section-heading mb-4">
                    <h5 class="mb-1">2. Exam Result Upload &amp; Approval Scenario</h5>
                    <p class="text-muted mb-0">Result entry, approvals, and restricted editing rights.</p>
                </div>
                <div class="row g-4">
                    <div class="col-lg-5">
                        <div class="scenario-card">
                            <div class="section-label">2.1 Result Entry Process</div>
                            <ol class="scenario-steps">
                                <li>Coordinator uploads exam results for each course.</li>
                                <li>System validates marks entry.</li>
                                <li>Coordinator submits results for review.</li>
                                <li>Results are sent to HOD for approval/commit.</li>
                                <li>HOD can review, approve, or reject.</li>
                                <li>If rejected &rarr; returned to Coordinator for correction.</li>
                                <li>After HOD approval &rarr; results are sent to Dean.</li>
                                <li>Dean reviews and approves the results.</li>
                                <li>After Dean approval &rarr; results are forwarded to the Examination Department for archiving.</li>
                            </ol>
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <div class="scenario-card">
                            <div class="section-label">2.2 Examination Board Approval</div>
                            <ul class="scenario-list mb-0">
                                <li>Examination Board provides the final result authentication.</li>
                                <li>They do not edit results.</li>
                                <li>They only authenticate and approve the finalized results.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="scenario-card">
                            <div class="section-label">2.3 Editing Rights</div>
                            <ul class="scenario-list mb-3">
                                <li>Only Examination Board can request edits, but actual editing is done by Coordinator/Lecturer based on official instruction.</li>
                            </ul>
                            <div class="scenario-note">
                                Edited results re-enter the same approval workflow: Coordinator &rarr; HOD &rarr; Dean &rarr; Exam Department &rarr; Exam Board.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="scenario-section mb-4">
                <div class="section-heading mb-3">
                    <h5 class="mb-1">3. Student Application Process Scenario</h5>
                    <p class="text-muted mb-0">3.1 Student Account Creation</p>
                </div>
                <ol class="scenario-steps">
                    <li>Student registers and creates an account.</li>
                    <li>Account request is sent to HOD.</li>
                    <li>HOD approves the student account.</li>
                    <li>Student gains access to the portal.</li>
                </ol>
            </div>

            <div class="scenario-section mb-4">
                <div class="section-heading mb-3">
                    <h5 class="mb-1">4. Student Applications (Medical, Exam, Repeat)</h5>
                    <p class="text-muted mb-0">Dedicated approval path for every application type.</p>
                </div>
                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="scenario-card h-100">
                            <div class="section-label">4.1 Medical Application Process</div>
                            <ol class="scenario-steps">
                                <li>Student submits medical application + medical documents.</li>
                                <li>Application goes to University Doctor.</li>
                                <li>Doctor approves or rejects.</li>
                                <li>If approved &rarr; sent to Faculty Board for final approval.</li>
                                <li>Final result stored in system (Approved/Rejected).</li>
                            </ol>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="scenario-card h-100">
                            <div class="section-label">4.2 Normal Exam Application Process</div>
                            <ol class="scenario-steps">
                                <li>Student submits exam application for upcoming exams.</li>
                                <li>Application goes to the Lecturer.</li>
                                <li>Lecturer approves or rejects (with mandatory reason if rejected).</li>
                                <li>Approved exam applications are forwarded to the Exam Department for processing.</li>
                            </ol>
                            <div class="scenario-note mt-3">
                                Rejection reasons:<br>
                                &bull; Assessment incomplete<br>
                                &bull; Attendance shortage<br>
                                &bull; Any other reason
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="scenario-card h-100">
                            <div class="section-label">4.3 Repeat Exam Application Process</div>
                            <ol class="scenario-steps">
                                <li>Student submits a repeat exam application.</li>
                                <li>Application is reviewed by Student Services Unit (SSU).</li>
                                <li>After SSU approval &rarr; sent to Finance Board for payment verification.</li>
                                <li>After finance approval &rarr; passed to Exam Department for final approval.</li>
                                <li>System updates the student&rsquo;s repeat eligibility status.</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <div class="scenario-section mb-4">
                <div class="section-heading mb-3">
                    <h5 class="mb-1">5. General System Behaviour</h5>
                </div>
                <ul class="scenario-list mb-0">
                    <?php foreach ($general_behaviors as $behavior): ?>
                        <li><?php echo htmlspecialchars($behavior); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="scenario-section">
                <div class="section-heading mb-3">
                    <h5 class="mb-1">6. High-Level Workflow Summary (Short Version)</h5>
                    <p class="text-muted mb-0">Visual guide to approvals and ownership.</p>
                </div>
                <?php foreach ($flow_summaries as $title => $actors): ?>
                    <div class="flow-card">
                        <div class="flow-title"><?php echo htmlspecialchars($title); ?></div>
                        <div class="flow-track">
                            <?php foreach ($actors as $index => $actor): ?>
                                <?php if ($index > 0): ?>
                                    <span class="flow-arrow">&rarr;</span>
                                <?php endif; ?>
                                <span class="flow-node"><?php echo htmlspecialchars($actor); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');

        if (menuToggle) {
            menuToggle.addEventListener('click', function () {
                sidebar.classList.toggle('show');
            });
        }
    </script>
</body>
</html>
