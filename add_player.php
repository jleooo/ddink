<?php
session_start();
require_once 'config/Database.php';

if (!isset($_SESSION['user_name'])) {
    header("Location: index.php");
    exit;
}

$db       = new Database();
$security = $db->getSecurity();
$csrf_token = $security->generateCSRFToken();

$userName = Security::sanitizeOutput($_SESSION['user_name']);
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', trim($_SESSION['user_name'])))));
$initials = substr($initials, 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Player | D'Dink Valley</title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-width: 240px;
            --topbar-height: 64px;
            --blue:   #2563eb;
            --green:  #16a34a;
            --amber:  #d97706;
            --red:    #dc2626;
            --purple: #7c3aed;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: #f0f2f6;
            margin: 0;
            min-height: 100vh;
            display: flex;
        }

        /* ── Sidebar ─────────────────────────────── */
        #sidebar {
            width: var(--sidebar-width);
            min-height: 100vh;
            background: #fff;
            border-right: 1px solid #e8eaf0;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0;
            z-index: 1040;
            transition: transform .25s ease;
        }
        .sidebar-brand {
            padding: 20px 16px 16px;
            border-bottom: 1px solid #f0f0f0;
            text-align: center;
        }
        .brand-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            background: var(--blue);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 8px;
            font-size: 20px;
        }
        .sidebar-brand h5 { font-size: 14px; font-weight: 700; margin: 0; }
        .sidebar-brand small { font-size: 11px; color: #999; }

        .user-card {
            padding: 14px 16px;
            border-bottom: 1px solid #f0f0f0;
            display: flex; align-items: center; gap: 10px;
        }
        .user-avatar {
            width: 40px; height: 40px; border-radius: 50%;
            background: var(--blue); color: #fff;
            font-size: 13px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .user-name { font-size: 13px; font-weight: 700; color: #111; margin: 0; }
        .user-role { font-size: 11px; color: #999; margin: 0; }

        .nav-section {
            font-size: 10px; text-transform: uppercase;
            letter-spacing: .8px; color: #bbb; font-weight: 700;
            padding: 14px 18px 4px;
        }
        .sidebar-nav .nav-link {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 14px; margin: 2px 8px;
            border-radius: 8px; font-size: 13px; color: #555;
            transition: background .15s, color .15s;
            text-decoration: none;
        }
        .sidebar-nav .nav-link i { width: 16px; text-align: center; }
        .sidebar-nav .nav-link:hover { background: #eff6ff; color: var(--blue); }
        .sidebar-nav .nav-link.active { background: #eff6ff; color: var(--blue); font-weight: 700; }
        .sidebar-nav .nav-link.danger { color: var(--red); }
        .sidebar-nav .nav-link.danger:hover { background: #fef2f2; }

        /* ── Main wrapper ────────────────────────── */
        #main-wrapper {
            margin-left: var(--sidebar-width);
            flex: 1;
            display: flex; flex-direction: column;
            min-height: 100vh;
        }

        /* ── Topbar ──────────────────────────────── */
        #topbar {
            height: var(--topbar-height);
            background: #fff;
            border-bottom: 1px solid #e8eaf0;
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            position: sticky; top: 0; z-index: 1030;
        }
        .topbar-breadcrumb {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; color: #999;
        }
        .topbar-breadcrumb a { color: #999; text-decoration: none; }
        .topbar-breadcrumb a:hover { color: var(--blue); }
        .topbar-breadcrumb .sep { color: #ddd; }
        .topbar-breadcrumb .current { color: #111; font-weight: 700; }
        .topbar-title { font-size: 18px; font-weight: 700; color: #111; }

        .icon-btn {
            width: 36px; height: 36px; border-radius: 50%;
            background: #f5f5f5; border: none; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            color: #555; font-size: 14px; transition: background .15s;
        }
        .icon-btn:hover { background: #e8f0fe; color: var(--blue); }

        /* ── Page content ────────────────────────── */
        #page-content { padding: 28px; flex: 1; }

        /* ── Mode switcher tabs ───────────────────── */
        .mode-tabs {
            display: flex;
            background: #fff;
            border: 1px solid #eaeaea;
            border-radius: 14px;
            padding: 6px;
            gap: 4px;
            margin-bottom: 24px;
            width: fit-content;
        }
        .mode-tab {
            display: flex; align-items: center; gap: 8px;
            padding: 9px 20px;
            border-radius: 10px;
            border: none; background: none;
            font-size: 13px; font-weight: 600; color: #888;
            cursor: pointer;
            transition: background .15s, color .15s;
        }
        .mode-tab:hover { background: #f5f5f5; color: #333; }
        .mode-tab.active {
            background: var(--blue);
            color: #fff;
        }
        .mode-tab .tab-badge {
            background: rgba(255,255,255,0.25);
            color: #fff;
            font-size: 10px; font-weight: 700;
            padding: 2px 7px; border-radius: 20px;
        }
        .mode-tab:not(.active) .tab-badge {
            background: #eaeaea;
            color: #888;
        }

        /* ── Form card ───────────────────────────── */
        .form-card {
            background: #fff;
            border: 1px solid #eaeaea;
            border-radius: 16px;
            overflow: hidden;
        }
        .form-card-header {
            padding: 20px 24px;
            border-bottom: 1px solid #f0f0f0;
            display: flex; align-items: center; gap: 12px;
        }
        .form-card-icon {
            width: 40px; height: 40px; border-radius: 10px;
            background: #eff6ff; color: var(--blue);
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; flex-shrink: 0;
        }
        .form-card-title { font-size: 15px; font-weight: 700; color: #111; margin: 0; }
        .form-card-sub   { font-size: 12px; color: #999; margin: 2px 0 0; }
        .form-card-body  { padding: 24px; }

        /* ── Form elements ───────────────────────── */
        .form-label {
            font-size: 12px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .4px;
            color: #555; margin-bottom: 6px;
        }
        .form-label .req { color: var(--red); margin-left: 2px; }

        .form-control, .form-select {
            border: 1px solid #e0e0e0;
            border-radius: 9px;
            padding: 10px 14px;
            font-size: 13px;
            color: #111;
            background: #fafafa;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(37,99,235,.1);
            background: #fff;
            outline: none;
        }
        .form-control::placeholder { color: #bbb; }
        .form-control.is-valid, .form-select.is-valid {
            border-color: var(--green);
            background-image: none;
            background-color: #fff;
        }
        .form-control.is-invalid, .form-select.is-invalid {
            border-color: var(--red);
            background-image: none;
            background-color: #fff;
        }
        .form-control.is-valid:focus { box-shadow: 0 0 0 3px rgba(22,163,74,.1); }
        .form-control.is-invalid:focus { box-shadow: 0 0 0 3px rgba(220,38,38,.1); }

        .invalid-feedback {
            font-size: 11px; font-weight: 600;
            color: var(--red); margin-top: 5px;
        }
        .valid-feedback  { font-size: 11px; font-weight: 600; color: var(--green); margin-top: 5px; }
        .form-text       { font-size: 11px; color: #aaa; margin-top: 5px; }

        /* Input with icon prefix */
        .input-group-icon { position: relative; }
        .input-group-icon .icon-prefix {
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
            color: #bbb; font-size: 13px; pointer-events: none; z-index: 5;
        }
        .input-group-icon .form-control { padding-left: 34px; }

        /* Field validation tick/cross inline */
        .field-status {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            font-size: 13px; display: none;
        }
        .field-status.show { display: block; }
        .field-status.ok   { color: var(--green); }
        .field-status.err  { color: var(--red); }

        /* ── DUPR rating slider ───────────────────── */
        #dupr_display {
            font-size: 28px; font-weight: 800; color: var(--blue);
            line-height: 1; text-align: center;
        }
        #dupr_label {
            font-size: 11px; color: #aaa; text-align: center; margin-top: 2px;
        }
        .dupr-meter {
            height: 8px; background: #f0f0f0; border-radius: 4px;
            overflow: hidden; margin: 10px 0 4px;
        }
        #dupr_bar { height: 100%; border-radius: 4px; transition: width .2s, background .2s; }
        .dupr-scale {
            display: flex; justify-content: space-between;
            font-size: 10px; color: #bbb; font-weight: 600;
        }

        /* ── Skill selector cards ────────────────── */
        .skill-options { display: grid; grid-template-columns: repeat(4,1fr); gap: 10px; }
        .skill-option {
            border: 1.5px solid #eaeaea;
            border-radius: 11px; padding: 12px 10px;
            cursor: pointer; text-align: center;
            transition: border-color .15s, background .15s;
            user-select: none;
        }
        .skill-option:hover { border-color: #c7d7fc; background: #f8faff; }
        .skill-option.selected { border-color: var(--blue); background: #eff6ff; }
        .skill-option .sk-icon {
            width: 34px; height: 34px; border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; margin: 0 auto 8px;
        }
        .skill-option .sk-name  { font-size: 12px; font-weight: 700; color: #111; }
        .skill-option .sk-range { font-size: 10px; color: #aaa; margin-top: 2px; }

        /* ── Payment method cards ────────────────── */
        .payment-options { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; }
        .payment-option {
            border: 1.5px solid #eaeaea;
            border-radius: 11px; padding: 12px 10px;
            cursor: pointer; text-align: center;
            transition: border-color .15s, background .15s;
            user-select: none;
        }
        .payment-option:hover { border-color: #c7d7fc; background: #f8faff; }
        .payment-option.selected { border-color: var(--blue); background: #eff6ff; }
        .payment-option .pm-icon {
            width: 32px; height: 32px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; margin: 0 auto 6px;
            background: #f5f5f5; color: #555;
        }
        .payment-option.selected .pm-icon { background: #dbeafe; color: var(--blue); }
        .payment-option .pm-name { font-size: 11px; font-weight: 700; color: #333; }

        /* ── Payment status toggle ───────────────── */
        .status-toggle {
            display: flex; gap: 0; border: 1px solid #eaeaea;
            border-radius: 10px; overflow: hidden; width: 100%;
        }
        .status-btn {
            flex: 1; padding: 10px;
            background: #fafafa; border: none; cursor: pointer;
            font-size: 13px; font-weight: 600; color: #888;
            transition: background .15s, color .15s;
        }
        .status-btn:first-child { border-right: 1px solid #eaeaea; }
        .status-btn.active-paid   { background: #f0fdf4; color: var(--green); }
        .status-btn.active-unpaid { background: #fef2f2; color: var(--red); }

        /* ── Section divider ─────────────────────── */
        .form-section {
            margin-bottom: 28px;
        }
        .form-section-title {
            font-size: 11px; font-weight: 800;
            text-transform: uppercase; letter-spacing: .8px;
            color: #bbb; margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px;
        }
        .form-section-title::after {
            content: ''; flex: 1; height: 1px; background: #f0f0f0;
        }

        /* ── Progress steps ──────────────────────── */
        .progress-steps {
            display: flex; align-items: center; gap: 0;
            margin-bottom: 28px;
        }
        .step {
            display: flex; align-items: center; gap: 8px;
            flex: 1;
        }
        .step-dot {
            width: 28px; height: 28px; border-radius: 50%;
            background: #f0f0f0; color: #bbb;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 700; flex-shrink: 0;
            transition: background .2s, color .2s;
        }
        .step.active .step-dot { background: var(--blue); color: #fff; }
        .step.done   .step-dot { background: var(--green); color: #fff; }
        .step-label { font-size: 11px; font-weight: 600; color: #bbb; }
        .step.active .step-label { color: var(--blue); }
        .step.done   .step-label { color: var(--green); }
        .step-line { flex: 1; height: 2px; background: #f0f0f0; margin: 0 6px; }
        .step-line.done { background: var(--green); }

        /* ── Action buttons ──────────────────────── */
        .btn-save {
            background: var(--blue); color: #fff;
            border: none; border-radius: 10px;
            padding: 11px 28px; font-size: 13px; font-weight: 700;
            cursor: pointer; transition: background .15s, transform .1s;
            display: flex; align-items: center; gap: 8px;
        }
        .btn-save:hover { background: #1d4ed8; transform: translateY(-1px); }
        .btn-save:active { transform: translateY(0); }
        .btn-save:disabled { background: #93c5fd; cursor: not-allowed; transform: none; }

        .btn-outline-action {
            background: #fff; color: #555;
            border: 1px solid #e0e0e0; border-radius: 10px;
            padding: 11px 20px; font-size: 13px; font-weight: 600;
            cursor: pointer; transition: background .15s, border-color .15s;
            text-decoration: none; display: flex; align-items: center; gap: 8px;
        }
        .btn-outline-action:hover { background: #f5f5f5; border-color: #ccc; color: #333; }

        /* ── Spinner overlay ─────────────────────── */
        #loadingOverlay {
            display: none; position: fixed; inset: 0;
            background: rgba(255,255,255,.75); z-index: 9999;
            align-items: center; justify-content: center; flex-direction: column;
            gap: 12px;
        }
        #loadingOverlay.show { display: flex; }
        .spinner-ring {
            width: 44px; height: 44px; border-radius: 50%;
            border: 4px solid #e8eaf0;
            border-top-color: var(--blue);
            animation: spin .8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── Bulk Add ────────────────────────────── */
        #bulk-panel { display: none; }
        #single-panel { display: block; }

        .bulk-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 36px;
            gap: 8px;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f5f5f5;
            animation: fadeSlideIn .2s ease;
        }
        .bulk-row:last-child { border-bottom: none; }
        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateY(-6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .bulk-row .form-control,
        .bulk-row .form-select {
            padding: 8px 10px;
            font-size: 12px;
        }
        .bulk-row-header {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 36px;
            gap: 8px;
            padding: 0 0 8px;
            border-bottom: 2px solid #f0f0f0;
            margin-bottom: 4px;
        }
        .bulk-row-header span {
            font-size: 10px; font-weight: 800;
            text-transform: uppercase; letter-spacing: .6px; color: #bbb;
        }
        .btn-remove-row {
            width: 32px; height: 32px; border-radius: 8px;
            background: #fef2f2; color: var(--red);
            border: none; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px;
            transition: background .15s;
            flex-shrink: 0;
        }
        .btn-remove-row:hover { background: #fee2e2; }
        .btn-add-row {
            display: flex; align-items: center; gap: 6px;
            background: #f0f9ff; color: #0284c7;
            border: 1.5px dashed #bae6fd;
            border-radius: 9px;
            padding: 9px 16px; font-size: 12px; font-weight: 700;
            cursor: pointer; width: 100%;
            justify-content: center;
            transition: background .15s, border-color .15s;
            margin-top: 10px;
        }
        .btn-add-row:hover { background: #e0f2fe; border-color: #7dd3fc; }

        .bulk-counter {
            display: flex; align-items: center; gap: 8px;
            font-size: 12px; color: #888;
        }
        .bulk-counter strong { color: var(--blue); }

        .bulk-summary-bar {
            background: #f8faff;
            border: 1px solid #e0e9ff;
            border-radius: 12px;
            padding: 14px 18px;
            display: flex; align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap; gap: 10px;
        }
        .bulk-stat {
            display: flex; flex-direction: column; align-items: center;
            gap: 2px;
        }
        .bulk-stat-val {
            font-size: 22px; font-weight: 800; color: var(--blue); line-height: 1;
        }
        .bulk-stat-lbl {
            font-size: 10px; font-weight: 600; color: #aaa; text-transform: uppercase;
        }
        .bulk-divider { width: 1px; height: 36px; background: #e0e9ff; }

        .paste-zone {
            border: 2px dashed #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: border-color .15s, background .15s;
            margin-bottom: 16px;
            background: #fafafa;
        }
        .paste-zone:hover, .paste-zone.drag-over {
            border-color: var(--blue);
            background: #eff6ff;
        }
        .paste-zone i { font-size: 22px; color: #bbb; margin-bottom: 8px; }
        .paste-zone p { font-size: 12px; color: #aaa; margin: 0; }
        .paste-zone strong { color: #555; }

        /* ── Mobile ──────────────────────────────── */
        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
            #main-wrapper { margin-left: 0; }
            .skill-options  { grid-template-columns: repeat(2,1fr); }
            .payment-options { grid-template-columns: repeat(3,1fr); }
            .bulk-row {
                grid-template-columns: 1fr 1fr;
                grid-template-rows: auto auto;
            }
            .bulk-row-header { display: none; }
        }
    </style>
</head>
<body>

<!-- Loading overlay -->
<div id="loadingOverlay">
    <div class="spinner-ring"></div>
    <span style="font-size:13px;font-weight:600;color:#555" id="loadingText">Saving player…</span>
</div>

<!-- ══════════════ SIDEBAR ══════════════ -->
<nav id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fa-solid fa-table-tennis-paddle-ball"></i></div>
        <h5>D'Dink Valley</h5>
        <small>Pickleball Club</small>
    </div>
    <div class="user-card">
        <div class="user-avatar"><?= $initials ?></div>
        <div>
            <p class="user-name"><?= $userName ?></p>
            <p class="user-role">Admin</p>
        </div>
    </div>
    <div class="sidebar-nav flex-column mt-1 d-flex" style="flex:1;overflow-y:auto">
        <div class="nav-section">Main</div>
        <a href="dashboard.php" class="nav-link">
            <i class="fa-solid fa-gauge-high"></i> Dashboard
        </a>
        <a href="players.php" class="nav-link">
            <i class="fa-solid fa-users"></i> All Players
        </a>
        <a href="add_player.php" class="nav-link active">
            <i class="fa-solid fa-user-plus"></i> Add Player
        </a>
        <a href="pairing_bot.php" class="nav-link">
            <i class="fa-solid fa-robot"></i> Pairing Bot
        </a>
        <div class="nav-section">Manage</div>
        <a href="sessions.php" class="nav-link">
            <i class="fa-regular fa-calendar-check"></i> Sessions
        </a>
        <a href="payments.php" class="nav-link">
            <i class="fa-solid fa-credit-card"></i> Payments
        </a>
        <a href="reports.php" class="nav-link">
            <i class="fa-solid fa-chart-bar"></i> Reports
        </a>
        <div class="nav-section">Account</div>
        <a href="profile.php" class="nav-link">
            <i class="fa-solid fa-circle-user"></i> Profile
        </a>
        <a href="settings.php" class="nav-link">
            <i class="fa-solid fa-gear"></i> Settings
        </a>
        <a href="logout.php" class="nav-link danger">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>
</nav>

<!-- ══════════════ MAIN ══════════════ -->
<div id="main-wrapper">

    <!-- Topbar -->
    <header id="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="icon-btn d-md-none" id="sidebarToggle">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div>
                <div class="topbar-breadcrumb">
                    <a href="dashboard.php"><i class="fa-solid fa-gauge-high"></i></a>
                    <span class="sep">/</span>
                    <a href="players.php">Players</a>
                    <span class="sep">/</span>
                    <span class="current">Add New</span>
                </div>
                <div class="topbar-title">Register New Player</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <a href="players.php" class="btn-outline-action" style="padding:8px 16px;font-size:12px">
                <i class="fa-solid fa-arrow-left"></i> Back to Players
            </a>
            <div class="user-avatar" style="cursor:pointer"><?= $initials ?></div>
        </div>
    </header>

    <div id="page-content">

        <!-- Mode Switcher -->
        <div class="mode-tabs">
            <button class="mode-tab active" id="tab-single" onclick="switchMode('single')">
                <i class="fa-solid fa-user-plus"></i>
                Single Player
            </button>
            <button class="mode-tab" id="tab-bulk" onclick="switchMode('bulk')">
                <i class="fa-solid fa-users"></i>
                Bulk Add
                <span class="tab-badge" id="bulk-count-badge">0</span>
            </button>
        </div>

        <!-- ══════════════ SINGLE PLAYER PANEL ══════════════ -->
        <div id="single-panel">

            <!-- Progress steps -->
            <div class="progress-steps">
                <div class="step active" id="step1-indicator">
                    <div class="step-dot">1</div>
                    <div class="step-label">Player Info</div>
                </div>
                <div class="step-line" id="line1"></div>
                <div class="step" id="step2-indicator">
                    <div class="step-dot">2</div>
                    <div class="step-label">Skill & Rating</div>
                </div>
                <div class="step-line" id="line2"></div>
                <div class="step" id="step3-indicator">
                    <div class="step-dot">3</div>
                    <div class="step-label">Payment</div>
                </div>
            </div>

            <form id="addPlayerForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <!-- Hidden selects for form submission -->
                <input type="hidden" id="skill_level"    name="skill_level"    value="">
                <input type="hidden" id="mode_of_payment" name="mode_of_payment" value="">
                <input type="hidden" id="payment_status" name="payment_status" value="Unpaid">

                <div class="row g-3">

                    <!-- Left / main column -->
                    <div class="col-lg-8">

                        <!-- Section 1: Player info -->
                        <div class="form-card mb-3">
                            <div class="form-card-header">
                                <div class="form-card-icon"><i class="fa-solid fa-user"></i></div>
                                <div>
                                    <div class="form-card-title">Player Information</div>
                                    <div class="form-card-sub">Basic details about the new player</div>
                                </div>
                            </div>
                            <div class="form-card-body">
                                <div class="form-section-title">Identity</div>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label">Full Name <span class="req">*</span></label>
                                        <div class="input-group-icon position-relative">
                                            <span class="icon-prefix"><i class="fa-regular fa-user"></i></span>
                                            <input type="text" class="form-control" id="name" name="name"
                                                   required minlength="2" maxlength="100"
                                                   placeholder="e.g. Maria Santos"
                                                   pattern="[A-Za-z\s\-\'\.]+"
                                                   autocomplete="name">
                                            <span class="field-status" id="name-status"></span>
                                        </div>
                                        <div class="invalid-feedback">Name must be 2–100 characters (letters only)</div>
                                        <div class="valid-feedback">Looks good!</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Skill & DUPR -->
                        <div class="form-card mb-3">
                            <div class="form-card-header">
                                <div class="form-card-icon" style="background:#faf5ff;color:var(--purple)">
                                    <i class="fa-solid fa-star"></i>
                                </div>
                                <div>
                                    <div class="form-card-title">Skill Level & Rating</div>
                                    <div class="form-card-sub">Select the player's competitive level</div>
                                </div>
                            </div>
                            <div class="form-card-body">
                                <div class="form-section-title">Skill Level <span class="req" style="color:var(--red)">*</span></div>
                                <div class="skill-options mb-1" id="skill-options">
                                    <div class="skill-option" data-value="Novice">
                                        <div class="sk-icon" style="background:#f0fdf4;color:#16a34a">
                                            <i class="fa-solid fa-seedling"></i>
                                        </div>
                                        <div class="sk-name">Novice</div>
                                        <div class="sk-range">1.0 – 2.0</div>
                                    </div>
                                    <div class="skill-option" data-value="Beginner">
                                        <div class="sk-icon" style="background:#eff6ff;color:var(--blue)">
                                            <i class="fa-solid fa-person-walking"></i>
                                        </div>
                                        <div class="sk-name">Beginner</div>
                                        <div class="sk-range">2.5 – 3.0</div>
                                    </div>
                                    <div class="skill-option" data-value="Intermediate">
                                        <div class="sk-icon" style="background:#faf5ff;color:var(--purple)">
                                            <i class="fa-solid fa-dumbbell"></i>
                                        </div>
                                        <div class="sk-name">Intermediate</div>
                                        <div class="sk-range">3.5 – 4.0</div>
                                    </div>
                                    <div class="skill-option" data-value="Advanced">
                                        <div class="sk-icon" style="background:#fffbeb;color:var(--amber)">
                                            <i class="fa-solid fa-trophy"></i>
                                        </div>
                                        <div class="sk-name">Advanced</div>
                                        <div class="sk-range">4.5 – 5.0+</div>
                                    </div>
                                </div>
                                <div id="skill-error" style="font-size:11px;color:var(--red);font-weight:600;display:none;margin-top:6px">
                                    <i class="fa-solid fa-circle-exclamation me-1"></i>Please select a skill level
                                </div>

                                <div class="form-section-title mt-4">DUPR Rating</div>
                                <div class="row g-3 align-items-center">
                                    <div class="col-md-3 text-center">
                                        <div id="dupr_display">—</div>
                                        <div id="dupr_label">Not set</div>
                                    </div>
                                    <div class="col-md-9">
                                        <input type="range" class="form-range" id="dupr_slider"
                                               min="0" max="8" step="0.1" value="0">
                                        <div class="dupr-meter">
                                            <div id="dupr_bar" style="width:0%;background:var(--blue)"></div>
                                        </div>
                                        <div class="dupr-scale">
                                            <span>1.0</span><span>2.0</span><span>3.0</span>
                                            <span>4.0</span><span>5.0</span><span>6.0</span>
                                            <span>7.0</span><span>8.0</span>
                                        </div>
                                        <input type="hidden" id="dupr_rating" name="dupr_rating" value="">
                                        <div class="form-text mt-2">Drag to set DUPR rating, or leave at 0 to skip</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Payment -->
                        <div class="form-card mb-3">
                            <div class="form-card-header">
                                <div class="form-card-icon" style="background:#f0fdf4;color:var(--green)">
                                    <i class="fa-solid fa-credit-card"></i>
                                </div>
                                <div>
                                    <div class="form-card-title">Payment Details</div>
                                    <div class="form-card-sub">Set payment status and preferred method</div>
                                </div>
                            </div>
                            <div class="form-card-body">
                                <div class="form-section-title">Payment Status <span class="req" style="color:var(--red)">*</span></div>
                                <div class="status-toggle mb-4">
                                    <button type="button" class="status-btn active-unpaid" id="btn-unpaid" onclick="setPaymentStatus('Unpaid')">
                                        <i class="fa-solid fa-clock me-2"></i>Unpaid
                                    </button>
                                    <button type="button" class="status-btn" id="btn-paid" onclick="setPaymentStatus('Paid')">
                                        <i class="fa-solid fa-check me-2"></i>Paid
                                    </button>
                                </div>

                                <div class="form-section-title">Payment Method</div>
                                <div class="payment-options" id="payment-options">
                                    <div class="payment-option" data-value="Cash">
                                        <div class="pm-icon"><i class="fa-solid fa-money-bill-wave"></i></div>
                                        <div class="pm-name">Cash</div>
                                    </div>
                                    <div class="payment-option" data-value="Card">
                                        <div class="pm-icon"><i class="fa-solid fa-credit-card"></i></div>
                                        <div class="pm-name">Card</div>
                                    </div>
                                    <div class="payment-option" data-value="GCash">
                                        <div class="pm-icon"><i class="fa-solid fa-mobile-screen-button"></i></div>
                                        <div class="pm-name">GCash</div>
                                    </div>
                                    <div class="payment-option" data-value="Online">
                                        <div class="pm-icon"><i class="fa-solid fa-globe"></i></div>
                                        <div class="pm-name">Online</div>
                                    </div>
                                    <div class="payment-option" data-value="Bank Transfer">
                                        <div class="pm-icon"><i class="fa-solid fa-building-columns"></i></div>
                                        <div class="pm-name">Bank Transfer</div>
                                    </div>
                                    <div class="payment-option" data-value="Check">
                                        <div class="pm-icon"><i class="fa-solid fa-file-invoice"></i></div>
                                        <div class="pm-name">Check</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="form-card mb-3">
                            <div class="form-card-header">
                                <div class="form-card-icon" style="background:#fff7ed;color:#ea580c">
                                    <i class="fa-regular fa-note-sticky"></i>
                                </div>
                                <div>
                                    <div class="form-card-title">Notes</div>
                                    <div class="form-card-sub">Any additional information (optional)</div>
                                </div>
                            </div>
                            <div class="form-card-body">
                                <textarea class="form-control" id="notes" name="notes"
                                          rows="3" maxlength="500"
                                          placeholder="e.g. Prefers morning sessions, has knee injury, referred by…"
                                          style="resize:vertical"></textarea>
                                <div class="d-flex justify-content-end mt-1">
                                    <span id="notes-count" style="font-size:11px;color:#bbb">0 / 500</span>
                                </div>
                            </div>
                        </div>

                    </div><!-- /left col -->

                    <!-- Right / summary column -->
                    <div class="col-lg-4">
                        <div class="form-card" style="position:sticky;top:calc(var(--topbar-height) + 16px)">
                            <div class="form-card-header">
                                <div class="form-card-icon" style="background:#f0f9ff;color:#0284c7">
                                    <i class="fa-solid fa-eye"></i>
                                </div>
                                <div>
                                    <div class="form-card-title">Summary</div>
                                    <div class="form-card-sub">Live preview of entry</div>
                                </div>
                            </div>
                            <div class="form-card-body">
                                <!-- Player avatar preview -->
                                <div class="text-center mb-4">
                                    <div id="preview-avatar"
                                         style="width:64px;height:64px;border-radius:50%;background:#eff6ff;color:var(--blue);font-size:22px;font-weight:800;display:flex;align-items:center;justify-content:center;margin:0 auto 10px">
                                        ?
                                    </div>
                                    <div id="preview-name"  style="font-size:15px;font-weight:700;color:#111">—</div>
                                </div>

                                <div style="border-top:1px solid #f0f0f0;padding-top:16px">
                                    <div class="d-flex flex-column gap-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span style="font-size:12px;color:#999">Skill Level</span>
                                            <span id="preview-skill" style="font-size:12px;font-weight:700;color:#111">—</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span style="font-size:12px;color:#999">DUPR Rating</span>
                                            <span id="preview-dupr" style="font-size:12px;font-weight:700;color:#111">Not set</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span style="font-size:12px;color:#999">Payment</span>
                                            <span id="preview-payment" style="font-size:12px;font-weight:700;padding:3px 10px;border-radius:20px;background:#fef2f2;color:var(--red)">Unpaid</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span style="font-size:12px;color:#999">Method</span>
                                            <span id="preview-method" style="font-size:12px;font-weight:700;color:#111">—</span>
                                        </div>
                                    </div>
                                </div>

                                <div style="border-top:1px solid #f0f0f0;margin-top:20px;padding-top:20px">
                                    <button type="submit" class="btn-save w-100 justify-content-center" id="submitBtn">
                                        <i class="fa-solid fa-floppy-disk"></i> Save Player
                                    </button>
                                    <button type="reset" class="btn-outline-action w-100 justify-content-center mt-2" onclick="resetForm()">
                                        <i class="fa-solid fa-rotate-left"></i> Reset Form
                                    </button>
                                    <a href="dashboard.php" class="btn-outline-action w-100 justify-content-center mt-2">
                                        <i class="fa-solid fa-xmark"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div><!-- /right col -->

                </div><!-- /row -->
            </form>
        </div><!-- /#single-panel -->

        <!-- ══════════════ BULK ADD PANEL ══════════════ -->
        <div id="bulk-panel">
            <div class="row g-3">
                <div class="col-lg-9">

                    <!-- Summary bar -->
                    <div class="bulk-summary-bar">
                        <div class="bulk-stat">
                            <div class="bulk-stat-val" id="bulk-total">0</div>
                            <div class="bulk-stat-lbl">Players</div>
                        </div>
                        <div class="bulk-divider"></div>
                        <div class="bulk-stat">
                            <div class="bulk-stat-val" id="bulk-valid" style="color:var(--green)">0</div>
                            <div class="bulk-stat-lbl">Valid</div>
                        </div>
                        <div class="bulk-divider"></div>
                        <div class="bulk-stat">
                            <div class="bulk-stat-val" id="bulk-errors" style="color:var(--red)">0</div>
                            <div class="bulk-stat-lbl">Errors</div>
                        </div>
                        <div class="bulk-divider"></div>
                        <div class="bulk-stat">
                            <div class="bulk-stat-val" id="bulk-paid-count" style="color:var(--amber)">0</div>
                            <div class="bulk-stat-lbl">Paid</div>
                        </div>
                    </div>

                    <!-- Paste zone -->
                    <div class="paste-zone" id="pasteZone" onclick="document.getElementById('csvFileInput').click()">
                        <i class="fa-solid fa-file-csv d-block text-center mb-2" style="font-size:28px;color:#bbb"></i>
                        <p><strong>Click to import CSV</strong> or drag &amp; drop a file here</p>
                        <p style="margin-top:4px">Expected columns: <code>Name, Skill Level, DUPR Rating, Payment Status, Payment Method</code></p>
                        <input type="file" id="csvFileInput" accept=".csv" style="display:none" onchange="handleCSVUpload(this)">
                    </div>

                    <!-- Bulk table -->
                    <div class="form-card">
                        <div class="form-card-header">
                            <div class="form-card-icon" style="background:#eff6ff;color:var(--blue)">
                                <i class="fa-solid fa-table-list"></i>
                            </div>
                            <div style="flex:1">
                                <div class="form-card-title">Player Roster</div>
                                <div class="form-card-sub">Add or edit players in the list below</div>
                            </div>
                            <div class="bulk-counter">
                                <strong id="bulk-row-count">0</strong> players
                            </div>
                        </div>
                        <div class="form-card-body" style="padding-bottom:12px">
                            <div class="bulk-row-header">
                                <span>Full Name *</span>
                                <span>Skill Level *</span>
                                <span>DUPR Rating</span>
                                <span>Payment</span>
                                <span></span>
                            </div>
                            <div id="bulk-rows-container">
                                <!-- Rows injected by JS -->
                            </div>
                            <button type="button" class="btn-add-row" onclick="addBulkRow()">
                                <i class="fa-solid fa-plus"></i> Add Player Row
                            </button>
                        </div>
                    </div>

                </div>

                <!-- Bulk sidebar -->
                <div class="col-lg-3">
                    <div class="form-card" style="position:sticky;top:calc(var(--topbar-height) + 16px)">
                        <div class="form-card-header">
                            <div class="form-card-icon" style="background:#f0fdf4;color:var(--green)">
                                <i class="fa-solid fa-bolt"></i>
                            </div>
                            <div>
                                <div class="form-card-title">Quick Actions</div>
                            </div>
                        </div>
                        <div class="form-card-body">
                            <p style="font-size:12px;color:#888;margin-bottom:16px">
                                Apply defaults to all rows at once.
                            </p>

                            <div class="mb-3">
                                <label class="form-label">Set All Skill Levels</label>
                                <select class="form-select" id="bulk-skill-all" onchange="applyAllSkill(this.value)">
                                    <option value="">— pick one —</option>
                                    <option value="Novice">Novice</option>
                                    <option value="Beginner">Beginner</option>
                                    <option value="Intermediate">Intermediate</option>
                                    <option value="Advanced">Advanced</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Set All Payment Status</label>
                                <select class="form-select" id="bulk-status-all" onchange="applyAllStatus(this.value)">
                                    <option value="">— pick one —</option>
                                    <option value="Unpaid">Unpaid</option>
                                    <option value="Paid">Paid</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Set All Payment Method</label>
                                <select class="form-select" id="bulk-method-all" onchange="applyAllMethod(this.value)">
                                    <option value="">— pick one —</option>
                                    <option value="Cash">Cash</option>
                                    <option value="Card">Card</option>
                                    <option value="GCash">GCash</option>
                                    <option value="Online">Online</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Check">Check</option>
                                </select>
                            </div>

                            <div style="border-top:1px solid #f0f0f0;padding-top:16px">
                                <button type="button" class="btn-save w-100 justify-content-center" id="bulkSubmitBtn" onclick="submitBulk()">
                                    <i class="fa-solid fa-floppy-disk"></i> Save All Players
                                </button>
                                <button type="button" class="btn-outline-action w-100 justify-content-center mt-2" onclick="clearBulkRows()">
                                    <i class="fa-solid fa-trash"></i> Clear All Rows
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div><!-- /#bulk-panel -->

    </div><!-- /#page-content -->
</div><!-- /#main-wrapper -->

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// ══════════════════════════════════════════════
// MODE SWITCHER
// ══════════════════════════════════════════════
function switchMode(mode) {
    const isSingle = mode === 'single';
    document.getElementById('single-panel').style.display = isSingle ? 'block' : 'none';
    document.getElementById('bulk-panel').style.display   = isSingle ? 'none'  : 'block';
    document.getElementById('tab-single').classList.toggle('active', isSingle);
    document.getElementById('tab-bulk').classList.toggle('active', !isSingle);
}

// ══════════════════════════════════════════════
// SINGLE PLAYER — Progress step tracker
// ══════════════════════════════════════════════
function updateSteps() {
    const nameOk  = document.getElementById('name').value.trim().length >= 2;
    const skillOk = document.getElementById('skill_level').value !== '';
    const payOk   = true;

    setStep(1, nameOk, false);
    setStep(2, skillOk, nameOk);
    setStep(3, payOk && skillOk, skillOk);
}
function setStep(n, done, active) {
    const el = document.getElementById(`step${n}-indicator`);
    el.className = 'step' + (done ? ' done' : active ? ' active' : '');
    if (n > 1) {
        const line = document.getElementById(`line${n-1}`);
        line.className = 'step-line' + (done || active ? ' done' : '');
    }
}

// Skill selector
document.querySelectorAll('.skill-option').forEach(opt => {
    opt.addEventListener('click', function() {
        document.querySelectorAll('.skill-option').forEach(o => o.classList.remove('selected'));
        this.classList.add('selected');
        document.getElementById('skill_level').value = this.dataset.value;
        document.getElementById('preview-skill').textContent = this.dataset.value;
        document.getElementById('skill-error').style.display = 'none';
        updateSteps();
    });
});

// Payment method selector
document.querySelectorAll('.payment-option').forEach(opt => {
    opt.addEventListener('click', function() {
        document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
        this.classList.add('selected');
        document.getElementById('mode_of_payment').value = this.dataset.value;
        document.getElementById('preview-method').textContent = this.dataset.value;
    });
});

// Payment status toggle
function setPaymentStatus(val) {
    document.getElementById('payment_status').value = val;
    const btnPaid   = document.getElementById('btn-paid');
    const btnUnpaid = document.getElementById('btn-unpaid');
    btnPaid.className   = 'status-btn' + (val === 'Paid'   ? ' active-paid'   : '');
    btnUnpaid.className = 'status-btn' + (val === 'Unpaid' ? ' active-unpaid' : '');
    const prev = document.getElementById('preview-payment');
    if (val === 'Paid') {
        prev.textContent = 'Paid';
        prev.style.background = '#f0fdf4';
        prev.style.color = 'var(--green)';
    } else {
        prev.textContent = 'Unpaid';
        prev.style.background = '#fef2f2';
        prev.style.color = 'var(--red)';
    }
}

// DUPR slider
const slider  = document.getElementById('dupr_slider');
const display = document.getElementById('dupr_display');
const label   = document.getElementById('dupr_label');
const bar     = document.getElementById('dupr_bar');
const hidden  = document.getElementById('dupr_rating');

const duprColors = [
    { max: 2,   color: '#16a34a', text: 'Novice' },
    { max: 3,   color: '#2563eb', text: 'Beginner' },
    { max: 4,   color: '#7c3aed', text: 'Intermediate' },
    { max: 5.5, color: '#d97706', text: 'Advanced' },
    { max: 8,   color: '#dc2626', text: 'Pro' },
];

slider.addEventListener('input', function() {
    const v = parseFloat(this.value);
    if (v === 0) {
        display.textContent = '—';
        label.textContent   = 'Not set';
        bar.style.width     = '0%';
        hidden.value        = '';
        document.getElementById('preview-dupr').textContent = 'Not set';
    } else {
        display.textContent = v.toFixed(1);
        const tier = duprColors.find(t => v <= t.max) || duprColors.at(-1);
        label.textContent   = tier.text;
        bar.style.background = tier.color;
        bar.style.width     = ((v / 8) * 100) + '%';
        hidden.value        = v;
        document.getElementById('preview-dupr').textContent = v.toFixed(1);
    }
});

// Name live preview
document.getElementById('name').addEventListener('input', function() {
    const v = this.value.trim();
    const avatar = document.getElementById('preview-avatar');
    document.getElementById('preview-name').textContent = v || '—';
    avatar.textContent = v ? v.split(' ').map(w=>w[0]).join('').toUpperCase().slice(0,2) : '?';
    const status = document.getElementById('name-status');
    const ok = v.length >= 2 && /^[A-Za-z\s\-'\.]+$/.test(v);
    status.className = 'field-status show ' + (ok ? 'ok' : 'err');
    status.innerHTML = ok
        ? '<i class="fa-solid fa-circle-check"></i>'
        : '<i class="fa-solid fa-circle-xmark"></i>';
    this.classList.toggle('is-valid',   ok && v.length > 0);
    this.classList.toggle('is-invalid', !ok && v.length > 0);
    updateSteps();
});

// Notes character count
document.getElementById('notes').addEventListener('input', function() {
    document.getElementById('notes-count').textContent = this.value.length + ' / 500';
});

// Single form submit
document.getElementById('addPlayerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    let valid = true;
    if (!document.getElementById('name').classList.contains('is-valid')) {
        document.getElementById('name').classList.add('is-invalid');
        valid = false;
    }
    if (!document.getElementById('skill_level').value) {
        document.getElementById('skill-error').style.display = 'block';
        valid = false;
    }
    if (!valid) {
        Swal.fire({ icon:'warning', title:'Incomplete Form',
            text:'Please fill in all required fields before saving.',
            confirmButtonColor:'#2563eb', confirmButtonText:'Got it' });
        return;
    }

    document.getElementById('loadingText').textContent = 'Saving player…';
    document.getElementById('loadingOverlay').classList.add('show');
    document.getElementById('submitBtn').disabled = true;

    $.ajax({
        url: 'api/add_player_api.php',
        method: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(res) {
            document.getElementById('loadingOverlay').classList.remove('show');
            if (res.success) {
                Swal.fire({
                    icon: 'success', title: 'Player Added!',
                    html: `<strong>${document.getElementById('name').value}</strong> has been registered successfully.`,
                    confirmButtonColor: '#2563eb', confirmButtonText: 'Go to Dashboard',
                    showCancelButton: true, cancelButtonText: 'Add Another'
                }).then(r => {
                    window.location.href = r.isConfirmed ? 'dashboard.php' : 'add_player.php';
                });
            } else {
                document.getElementById('submitBtn').disabled = false;
                Swal.fire({ icon:'error', title:'Error', text:res.message, confirmButtonColor:'#2563eb' });
            }
        },
        error: function() {
            document.getElementById('loadingOverlay').classList.remove('show');
            document.getElementById('submitBtn').disabled = false;
            Swal.fire({ icon:'error', title:'Server Error',
                text:'Something went wrong. Please try again.', confirmButtonColor:'#2563eb' });
        }
    });
});

// Reset single form
function resetForm() {
    document.querySelectorAll('.skill-option, .payment-option').forEach(o => o.classList.remove('selected'));
    document.getElementById('skill_level').value     = '';
    document.getElementById('mode_of_payment').value = '';
    document.getElementById('payment_status').value  = 'Unpaid';
    document.getElementById('dupr_slider').value     = 0;
    document.getElementById('dupr_rating').value     = '';
    document.getElementById('dupr_display').textContent = '—';
    document.getElementById('dupr_label').textContent   = 'Not set';
    document.getElementById('dupr_bar').style.width     = '0%';
    document.getElementById('preview-avatar').textContent  = '?';
    document.getElementById('preview-name').textContent    = '—';
    document.getElementById('preview-skill').textContent   = '—';
    document.getElementById('preview-dupr').textContent    = 'Not set';
    document.getElementById('preview-method').textContent  = '—';
    document.getElementById('name-status').className = 'field-status';
    document.getElementById('notes-count').textContent = '0 / 500';
    setPaymentStatus('Unpaid');
    updateSteps();
    ['name'].forEach(id => {
        const el = document.getElementById(id);
        if (el) { el.classList.remove('is-valid','is-invalid'); }
    });
}

// Mobile sidebar
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('open');
});

// Init
updateSteps();

// ══════════════════════════════════════════════
// BULK ADD
// ══════════════════════════════════════════════
let bulkRowId = 0;

function addBulkRow(data = {}) {
    bulkRowId++;
    const id = bulkRowId;
    const name   = data.name   || '';
    const skill  = data.skill  || '';
    const dupr   = data.dupr   || '';
    const status = data.status || 'Unpaid';
    const method = data.method || '';

    const row = document.createElement('div');
    row.className = 'bulk-row';
    row.id = `bulk-row-${id}`;
    row.innerHTML = `
        <div style="position:relative">
            <input type="text" class="form-control bulk-name" placeholder="Full name *"
                   value="${escHtml(name)}" oninput="validateBulkRow(${id}); updateBulkStats()">
        </div>
        <select class="form-select bulk-skill" onchange="validateBulkRow(${id}); updateBulkStats()">
            <option value="">Skill *</option>
            <option value="Novice"       ${skill==='Novice'       ?'selected':''}>Novice</option>
            <option value="Beginner"     ${skill==='Beginner'     ?'selected':''}>Beginner</option>
            <option value="Intermediate" ${skill==='Intermediate' ?'selected':''}>Intermediate</option>
            <option value="Advanced"     ${skill==='Advanced'     ?'selected':''}>Advanced</option>
        </select>
        <input type="number" class="form-control bulk-dupr" placeholder="DUPR (opt)"
               min="1" max="8" step="0.1" value="${escHtml(dupr)}">
        <select class="form-select bulk-status" onchange="updateBulkStats()">
            <option value="Unpaid" ${status==='Unpaid'?'selected':''}>Unpaid</option>
            <option value="Paid"   ${status==='Paid'  ?'selected':''}>Paid</option>
        </select>
        <button type="button" class="btn-remove-row" onclick="removeBulkRow(${id})" title="Remove row">
            <i class="fa-solid fa-xmark"></i>
        </button>
    `;
    document.getElementById('bulk-rows-container').appendChild(row);
    updateBulkStats();
    row.querySelector('.bulk-name').focus();
}

function removeBulkRow(id) {
    const row = document.getElementById(`bulk-row-${id}`);
    if (row) { row.remove(); updateBulkStats(); }
}

function validateBulkRow(id) {
    const row = document.getElementById(`bulk-row-${id}`);
    if (!row) return true;
    const nameEl  = row.querySelector('.bulk-name');
    const skillEl = row.querySelector('.bulk-skill');
    const nameOk  = nameEl.value.trim().length >= 2 && /^[A-Za-z\s\-'\.]+$/.test(nameEl.value.trim());
    const skillOk = skillEl.value !== '';
    nameEl.classList.toggle('is-invalid', !nameOk && nameEl.value.trim().length > 0);
    nameEl.classList.toggle('is-valid',   nameOk);
    return nameOk && skillOk;
}

function updateBulkStats() {
    const rows = document.querySelectorAll('#bulk-rows-container .bulk-row');
    let valid = 0, errors = 0, paidCount = 0;

    rows.forEach(row => {
        const nameOk  = row.querySelector('.bulk-name').value.trim().length >= 2;
        const skillOk = row.querySelector('.bulk-skill').value !== '';
        const isPaid  = row.querySelector('.bulk-status').value === 'Paid';
        if (nameOk && skillOk) valid++; else errors++;
        if (isPaid) paidCount++;
    });

    const total = rows.length;
    document.getElementById('bulk-total').textContent     = total;
    document.getElementById('bulk-valid').textContent     = valid;
    document.getElementById('bulk-errors').textContent    = errors;
    document.getElementById('bulk-paid-count').textContent = paidCount;
    document.getElementById('bulk-row-count').textContent  = total;
    document.getElementById('bulk-count-badge').textContent = total;
}

function clearBulkRows() {
    Swal.fire({
        icon: 'warning', title: 'Clear all rows?',
        text: 'This will remove all players from the list.',
        showCancelButton: true,
        confirmButtonColor: '#dc2626', confirmButtonText: 'Yes, clear all',
        cancelButtonText: 'Cancel'
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('bulk-rows-container').innerHTML = '';
            bulkRowId = 0;
            updateBulkStats();
        }
    });
}

function applyAllSkill(val) {
    if (!val) return;
    document.querySelectorAll('.bulk-skill').forEach(el => el.value = val);
    updateBulkStats();
    document.getElementById('bulk-skill-all').value = '';
}
function applyAllStatus(val) {
    if (!val) return;
    document.querySelectorAll('.bulk-status').forEach(el => el.value = val);
    updateBulkStats();
    document.getElementById('bulk-status-all').value = '';
}
function applyAllMethod(val) {
    if (!val) return;
    // store as data attribute since method is not shown per row (lightweight)
    document.querySelectorAll('#bulk-rows-container .bulk-row').forEach(row => {
        row.dataset.method = val;
    });
    document.getElementById('bulk-method-all').value = '';
}

function submitBulk() {
    const rows = document.querySelectorAll('#bulk-rows-container .bulk-row');
    if (rows.length === 0) {
        Swal.fire({ icon:'warning', title:'No players', text:'Add at least one player row.', confirmButtonColor:'#2563eb' });
        return;
    }

    const players = [];
    let hasErrors = false;

    rows.forEach(row => {
        const nameEl  = row.querySelector('.bulk-name');
        const skillEl = row.querySelector('.bulk-skill');
        const duprEl  = row.querySelector('.bulk-dupr');
        const statusEl = row.querySelector('.bulk-status');

        const nameOk  = nameEl.value.trim().length >= 2 && /^[A-Za-z\s\-'\.]+$/.test(nameEl.value.trim());
        const skillOk = skillEl.value !== '';

        if (!nameOk || !skillOk) { hasErrors = true; return; }

        players.push({
            name:           nameEl.value.trim(),
            skill_level:    skillEl.value,
            dupr_rating:    duprEl.value || '',
            payment_status: statusEl.value,
            mode_of_payment: row.dataset.method || ''
        });
    });

    if (hasErrors) {
        Swal.fire({
            icon:'warning', title:'Fix errors first',
            text:'Some rows have missing or invalid name/skill. Please fix them before saving.',
            confirmButtonColor:'#2563eb'
        });
        return;
    }

    document.getElementById('loadingText').textContent = `Saving ${players.length} players…`;
    document.getElementById('loadingOverlay').classList.add('show');
    document.getElementById('bulkSubmitBtn').disabled = true;

    $.ajax({
        url: 'api/add_players_bulk_api.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            csrf_token: '<?= $csrf_token ?>',
            players: players
        }),
        dataType: 'json',
        success: function(res) {
            document.getElementById('loadingOverlay').classList.remove('show');
            document.getElementById('bulkSubmitBtn').disabled = false;
            if (res.success) {
                Swal.fire({
                    icon: 'success', title: 'Players Added!',
                    html: `<strong>${res.added}</strong> player(s) registered successfully.` +
                          (res.failed > 0 ? `<br><span style="color:#dc2626">${res.failed} failed.</span>` : ''),
                    confirmButtonColor: '#2563eb', confirmButtonText: 'Go to Dashboard',
                    showCancelButton: true, cancelButtonText: 'Add More'
                }).then(r => {
                    window.location.href = r.isConfirmed ? 'dashboard.php' : 'add_player.php';
                });
            } else {
                Swal.fire({ icon:'error', title:'Error', text: res.message, confirmButtonColor:'#2563eb' });
            }
        },
        error: function() {
            document.getElementById('loadingOverlay').classList.remove('show');
            document.getElementById('bulkSubmitBtn').disabled = false;
            Swal.fire({ icon:'error', title:'Server Error',
                text:'Something went wrong. Please try again.', confirmButtonColor:'#2563eb' });
        }
    });
}

// CSV Import
function handleCSVUpload(input) {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const lines = e.target.result.split('\n').filter(l => l.trim());
        let imported = 0;
        lines.forEach((line, i) => {
            if (i === 0 && line.toLowerCase().includes('name')) return; // skip header
            const cols = line.split(',').map(c => c.trim().replace(/^"|"$/g,''));
            if (!cols[0]) return;
            addBulkRow({
                name:   cols[0] || '',
                skill:  cols[1] || '',
                dupr:   cols[2] || '',
                status: cols[3] || 'Unpaid',
                method: cols[4] || ''
            });
            imported++;
        });
        if (imported > 0) {
            Swal.fire({ icon:'success', title:`${imported} rows imported`,
                text:'Review and adjust before saving.', confirmButtonColor:'#2563eb', timer:2500, showConfirmButton:false });
        }
    };
    reader.readAsText(file);
    input.value = ''; // reset so same file can be re-uploaded
}

// Drag & drop CSV
const pasteZone = document.getElementById('pasteZone');
pasteZone.addEventListener('dragover', e => { e.preventDefault(); pasteZone.classList.add('drag-over'); });
pasteZone.addEventListener('dragleave', () => pasteZone.classList.remove('drag-over'));
pasteZone.addEventListener('drop', e => {
    e.preventDefault();
    pasteZone.classList.remove('drag-over');
    const file = e.dataTransfer.files[0];
    if (file && file.name.endsWith('.csv')) {
        const fakeInput = { files: [file] };
        handleCSVUpload(fakeInput);
    } else {
        Swal.fire({ icon:'warning', title:'CSV only', text:'Please drop a .csv file.', confirmButtonColor:'#2563eb' });
    }
});

function escHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Start with 3 empty rows in bulk
addBulkRow(); addBulkRow(); addBulkRow();
</script>
</body>
</html>