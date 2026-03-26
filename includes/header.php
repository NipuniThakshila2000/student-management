<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
    /* =========================================================
       Theme Colors
    ========================================================= */
    :root {
        --navy-dark: #0d1f4e;
        --navy-mid: #1a3a7c;
        --blue-main: #1e56a0;
        --blue-soft: #2b5c99;
        --blue-light-bg: #edf4ff;
        --blue-light-hover: #e3eefc;
        --blue-light-icon: #e7f0fb;
        --blue-border-soft: #c9daef;
        --text-dark: #1a2340;
        --text-muted: #5a6a85;
        --page-bg: #f5f7fb;
        --white: #ffffff;
        --border: #c8d3e8;
    }

    /* =========================================================
       Base
    ========================================================= */
    body {
        background-color: var(--page-bg);
        font-family: Arial, sans-serif;
    }

    /* =========================================================
       Layout
    ========================================================= */
    .main-wrapper {
        margin-left: 260px;
    }

    .content-area {
        padding: 24px;
    }

    /* =========================================================
       Sidebar
    ========================================================= */
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 1030;
        width: 260px;
        min-height: 100vh;
        background: var(--white);
        border-right: 1px solid #e5e7eb;
    }

    .sidebar-brand {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 70px;
        padding: 10px 20px;
        font-size: 20px;
        font-weight: 700;
        color: var(--blue-main);
        border-bottom: 1px solid #e5e7eb;
    }

    .sidebar .nav-link {
        display: flex;
        align-items: center;
        margin: 4px 12px;
        padding: 12px 18px;
        border-radius: 12px;
        color: #4e5b6c;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .sidebar .nav-link i {
        margin-right: 10px;
        color: var(--blue-soft);
        transition: all 0.2s ease;
    }

    .sidebar .nav-link:hover {
        background: linear-gradient(135deg, var(--blue-light-bg) 0%, var(--blue-light-hover) 100%);
        color: var(--navy-dark);
    }

    .sidebar .nav-link:hover i {
        color: var(--blue-main);
    }

    .sidebar .nav-link.active {
        background: linear-gradient(135deg, #dce9fb 0%, #eaf2fd 100%);
        color: var(--navy-dark);
        font-weight: 600;
        box-shadow: inset 0 0 0 1px rgba(30, 86, 160, 0.10);
    }

    .sidebar .nav-link.active i {
        color: var(--blue-main);
    }

    /* =========================================================
       Topbar
    ========================================================= */
    .topbar {
        position: sticky;
        top: 0;
        z-index: 1020;
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 70px;
        padding: 0 24px;
        background: var(--white);
        border-bottom: 1px solid #e5e7eb;
    }

    .profile-btn {
        border: none;
        background: transparent;
    }

    .profile-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--navy-dark) 0%, var(--blue-main) 100%);
        color: #fff;
        font-weight: 700;
        box-shadow: 0 3px 10px rgba(13, 31, 78, 0.18);
    }

    /* =========================================================
       Cards / Dashboard
    ========================================================= */
    .dashboard-card,
    .stat-card {
        border: none;
        border-radius: 16px;
        background: var(--white);
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    }

    .stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 12px;
        font-size: 22px;
        background: var(--blue-light-icon);
        color: var(--blue-main);
    }

    .welcome-box {
        padding: 25px;
        border-radius: 18px;
        color: #ffffff;
        background: linear-gradient(135deg, var(--navy-dark) 0%, var(--blue-main) 100%);
        box-shadow: 0 4px 18px rgba(13, 31, 78, 0.18);
    }

    .table thead th {
        background: #f8f9fa;
        font-size: 14px;
    }

    /* =========================================================
       Common Form Wrappers
    ========================================================= */
    .exam-app-wrap,
    .repeat-app-wrap {
        display: flex;
        justify-content: center;
    }

    .paper {
        width: 100%;
        max-width: 980px;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid #c8d3e8;
        border-radius: 10px;
        box-shadow: 0 4px 32px rgba(13, 31, 78, 0.13);
    }

    /* =========================================================
       Form Header
    ========================================================= */
    .form-header {
        display: flex;
        align-items: center;
        gap: 1.2rem;
        padding: 1.4rem 2rem;
        background: #ffffff;
        border-bottom: 1.5px solid #c8d3e8;
    }

    .header-logo {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        width: 62px;
        height: 62px;
        padding: 4px;
        border-radius: 50%;
        background: #ffffff;
    }

    .header-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 50%;
    }

    .header-text {
        flex: 1;
        text-align: center;
    }

    .header-text .centre {
        margin-bottom: 4px;
        font-size: 0.72rem;
        font-weight: 500;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: var(--text-muted);
    }

    .header-text h1 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        line-height: 1.35;
        color: var(--text-dark);
    }

    .header-text .uni {
        margin-top: 3px;
        font-size: 0.78rem;
        color: var(--text-muted);
    }

    /* =========================================================
       Form Body
    ========================================================= */
    .form-body {
        padding: 1.8rem 2rem;
    }

    .fields-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .field-row {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
    }

    .field-num {
        min-width: 26px;
        padding-top: 0.55rem;
        white-space: nowrap;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--text-dark);
    }

    .field-name {
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 0.28rem;
    }

    .field-label-text {
        min-width: 160px;
        padding-top: 0.55rem;
        white-space: nowrap;
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--text-dark);
    }

    .field-label-text.md {
        min-width: 130px;
    }

    .field-inner {
        flex: 1;
    }

    .section-label {
        margin-bottom: 0.7rem;
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--text-dark);
    }

    .two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.2rem;
    }

    /* =========================================================
       Course Section
    ========================================================= */
    .course-box {
        margin-bottom: 1.6rem;
        padding: 0.9rem 1rem;
        background: #f8faff;
        border: 1.5px solid var(--navy-mid);
        border-radius: 6px;
    }

    .course-row {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.8rem;
    }

    .course-field {
        display: flex;
        align-items: center;
        gap: 0.7rem;
    }

    .course-field .lbl {
        min-width: 120px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--text-dark);
    }

    /* =========================================================
       Inputs / Textareas / Selects
    ========================================================= */
    .course-field select,
    .field-inner input[type="text"],
    .field-inner input[type="email"],
    .field-inner input[type="tel"],
    .field-inner input[type="date"],
    .field-inner textarea,
    .subject-select,
    .subjects-tbl tbody td.td-input select,
    .subjects-tbl tbody td.td-input input,
    .subjects-tbl tbody td.td-code select,
    .subjects-tbl tbody td.td-code input,
    input[type="text"],
    input[type="email"],
    input[type="tel"],
    input[type="date"],
    textarea,
    select {
        width: 100%;
        border: 1.5px solid #c8d3e8;
        border-radius: 5px;
        padding: 0.55rem 0.75rem;
        font-size: 0.88rem;
        color: var(--text-dark);
        background: #f5f7fb;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    }

    .subject-select {
        padding: 0.5rem 0.55rem;
        font-size: 0.85rem;
    }

    .course-field select:focus,
    .field-inner input:focus,
    .field-inner textarea:focus,
    .subject-select:focus,
    input:focus,
    textarea:focus,
    select:focus {
        background: #ffffff;
        border-color: var(--blue-main);
        box-shadow: 0 0 0 3px rgba(30, 86, 160, 0.10);
    }

    .field-inner textarea,
    textarea {
        resize: vertical;
        min-height: 68px;
    }

    /* =========================================================
       Inline Fields / Notes / Upload
    ========================================================= */
    .inline-row {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        flex-wrap: wrap;
    }

    .inline-row .lbl {
        font-size: 0.83rem;
        font-weight: 500;
        color: var(--text-dark);
        white-space: nowrap;
    }

    .inline-row input[type="date"] {
        width: 160px;
    }

    .med-note {
        margin-top: 0.3rem;
        margin-left: 26px;
        font-size: 0.73rem;
        font-style: italic;
        color: var(--text-muted);
    }

    .note {
        background: #eff5ff;
        border: 1px solid #c3d8f8;
        border-left: 4px solid var(--blue-main);
        border-radius: 6px;
        padding: 0.65rem 0.9rem;
        font-size: 0.78rem;
        color: var(--navy-mid);
        line-height: 1.55;
        margin-top: 0.9rem;
        font-style: italic;
    }

    .upload-wrap {
        margin-top: 0.3rem;
        margin-left: 26px;
    }

    .upload-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.55rem 1.2rem;
        background: var(--blue-light-bg);
        border: 1.5px dashed var(--blue-soft);
        border-radius: 6px;
        color: var(--blue-main);
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s, border-color 0.2s, color 0.2s;
    }

    .upload-btn:hover {
        background: var(--blue-light-hover);
        border-color: var(--blue-main);
        color: var(--navy-dark);
    }

    .upload-btn input[type="file"] {
        display: none;
    }

    .upload-filename {
        margin-top: 0.3rem;
        font-size: 0.78rem;
        font-style: italic;
        color: var(--text-muted);
    }

    /* =========================================================
       Subjects Table
    ========================================================= */
    .table-wrap {
        overflow: hidden;
        border: 1.5px solid #c8d3e8;
        border-radius: 7px;
    }

    .subjects-tbl {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        font-size: 0.83rem;
    }

    .subjects-tbl thead tr {
        background: linear-gradient(90deg, var(--navy-dark) 0%, var(--navy-mid) 100%);
    }

    .subjects-tbl thead th {
        padding: 0.7rem 0.6rem;
        text-align: center;
        font-size: 0.73rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        color: #ffffff;
        border-right: 1px solid rgba(255, 255, 255, 0.15);
    }

    .subjects-tbl thead th:last-child {
        border-right: none;
    }

    .subjects-tbl thead th.th-subj,
    .subjects-tbl thead th.th-left,
    .subjects-tbl thead th.th-code {
        text-align: left;
    }

    .subjects-tbl tbody tr:nth-child(even) {
        background: #f7f9fd;
    }

    .subjects-tbl tbody td {
        padding: 0.6rem;
        text-align: center;
        vertical-align: middle;
        border-top: 1px solid #c8d3e8;
        border-right: 1px solid #e4eaf5;
    }

    .subjects-tbl tbody td:last-child {
        border-right: none;
    }

    .subjects-tbl tbody td.td-no {
        width: 36px;
        white-space: nowrap;
        font-size: 0.77rem;
        font-weight: 600;
        color: var(--text-muted);
    }

    .subjects-tbl tbody td.td-subj,
    .subjects-tbl tbody td.td-input,
    .subjects-tbl tbody td.td-code {
        text-align: left;
    }

    .subject-block {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .subject-code {
        min-height: 18px;
        padding-left: 0.15rem;
        font-size: 0.77rem;
        color: #475569;
    }

    /* =========================================================
       Checkbox Helpers
    ========================================================= */
    .cb-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        position: relative;
        cursor: pointer;
        margin: 0;
    }

    .cb-wrap input[type="checkbox"] {
        width: 16px;
        height: 16px;
        margin: 0;
        accent-color: var(--blue-main);
        cursor: pointer;
    }

    .cb-box {
        display: none;
    }

    /* =========================================================
       Form Footer / Buttons
    ========================================================= */
    .form-footer {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 0.7rem;
        margin-top: 2rem;
        padding: 1.1rem 2rem;
        background: #f0f3fa;
        border-top: 1.5px solid #c8d3e8;
    }

    .btn,
    .btn-app {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        font-weight: 600;
        border-radius: 8px;
        transition: all 0.2s;
    }

    .btn-app {
        padding: 0.62rem 1.5rem;
        border: none;
        font-size: 0.86rem;
        cursor: pointer;
    }

    .btn-app-outline {
        color: var(--text-muted);
        text-decoration: none;
        background: #ffffff;
        border: 1.5px solid #c8d3e8;
    }

    .btn-app-primary {
        color: #ffffff;
        background: linear-gradient(135deg, var(--navy-dark) 0%, var(--blue-main) 100%);
        box-shadow: 0 3px 12px rgba(13, 31, 78, 0.22);
    }

    .btn-outline {
        color: var(--text-muted) !important;
        background: #ffffff !important;
        border: 1.5px solid #c8d3e8 !important;
    }

    .btn-outline:hover {
        color: var(--navy-dark) !important;
        background: var(--blue-light-bg) !important;
        border-color: var(--blue-border-soft) !important;
    }

    .btn svg,
    .btn-app svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        stroke: currentColor;
        fill: none;
        stroke-width: 2.2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    /* =========================================================
       Global Button Theme
    ========================================================= */
    .btn-primary,
    .btn.btn-primary,
    .btn-app-primary {
        color: #ffffff !important;
        border: none !important;
        background: linear-gradient(135deg, var(--navy-dark) 0%, var(--blue-main) 100%) !important;
        box-shadow: 0 3px 12px rgba(13, 31, 78, 0.22);
    }

    .btn-primary:hover,
    .btn.btn-primary:hover,
    .btn-app-primary:hover {
        color: #ffffff !important;
        background: linear-gradient(135deg, #12265c 0%, #2764b3 100%) !important;
        box-shadow: 0 5px 16px rgba(13, 31, 78, 0.28);
        transform: translateY(-1px);
    }

    .btn-primary:focus,
    .btn.btn-primary:focus,
    .btn-app-primary:focus {
        color: #ffffff !important;
        box-shadow: 0 0 0 0.2rem rgba(30, 86, 160, 0.22) !important;
    }

    .btn-primary:active,
    .btn.btn-primary:active,
    .btn-app-primary:active {
        color: #ffffff !important;
        background: linear-gradient(135deg, #091634 0%, #153f74 100%) !important;
        transform: translateY(0);
    }

    .btn-outline-primary,
    .btn.btn-outline-primary {
        color: var(--blue-main) !important;
        border: 1.5px solid var(--blue-border-soft) !important;
        background: var(--blue-light-bg) !important;
    }

    .btn-outline-primary:hover,
    .btn.btn-outline-primary:hover {
        color: #ffffff !important;
        border-color: transparent !important;
        background: linear-gradient(135deg, var(--navy-dark) 0%, var(--blue-main) 100%) !important;
        box-shadow: 0 3px 12px rgba(13, 31, 78, 0.22);
    }

    .btn-outline-primary:focus,
    .btn.btn-outline-primary:focus {
        box-shadow: 0 0 0 0.2rem rgba(30, 86, 160, 0.15) !important;
    }

    .welcome-box .btn-light {
        color: #ffffff !important;
        border: none !important;
        background: linear-gradient(135deg, var(--navy-dark) 0%, var(--blue-main) 100%) !important;
        box-shadow: 0 3px 12px rgba(13, 31, 78, 0.22);
    }

    .welcome-box .btn-light:hover {
        color: #ffffff !important;
        background: linear-gradient(135deg, #12265c 0%, #2764b3 100%) !important;
    }

    /* =========================================================
       Toast
    ========================================================= */
    .toast {
        position: fixed;
        bottom: 2rem;
        right: 2rem;
        background: var(--navy-dark);
        color: #fff;
        padding: 0.85rem 1.3rem;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        box-shadow: 0 6px 24px rgba(0, 0, 0, 0.22);
        transform: translateY(20px);
        opacity: 0;
        transition: all 0.35s cubic-bezier(.34,1.5,.64,1);
        pointer-events: none;
        z-index: 9999;
    }

    .toast.show {
        transform: translateY(0);
        opacity: 1;
    }

    .toast svg {
        width: 17px;
        height: 17px;
        stroke: #6ee7b7;
        fill: none;
        stroke-width: 2.2;
        flex-shrink: 0;
    }

    /* =========================================================
       Responsive
    ========================================================= */
    @media (max-width: 991px) {
        .sidebar {
            left: -260px;
            transition: 0.3s;
        }

        .sidebar.show {
            left: 0;
        }

        .main-wrapper {
            margin-left: 0;
        }
    }

    @media (max-width: 768px) {
        .field-row {
            flex-direction: column;
        }

        .field-num,
        .field-label-text {
            min-width: auto;
            padding-top: 0;
        }

        .course-field {
            flex-direction: column;
            align-items: stretch;
        }

        .course-field .lbl {
            min-width: auto;
        }

        .form-footer {
            flex-direction: column-reverse;
        }

        .btn-app,
        .btn {
            width: 100%;
            justify-content: center;
        }

        .two-col {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .form-body,
        .form-footer {
            padding: 1.2rem 1rem;
        }

        .field-label-text {
            min-width: unset;
        }

        .field-row {
            flex-wrap: wrap;
        }

        .form-footer {
            flex-direction: column-reverse;
        }

        .btn-app,
        .btn {
            width: 100%;
            justify-content: center;
        }

        .course-field {
            flex-direction: column;
            align-items: stretch;
        }

        .course-field .lbl {
            min-width: unset;
        }

        .repeat-app-wrap {
            display: block;
        }
    }
</style>