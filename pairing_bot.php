<?php
session_start();
require_once 'config/Database.php';

if (!isset($_SESSION['user_name'])) {
    header("Location: index.php");
    exit;
}

$db       = new Database();
$conn     = $db->getConnection();
$security = $db->getSecurity();

// Initialize queue if empty
$checkQueue = $conn->query("SELECT COUNT(*) FROM match_queue")->fetchColumn();
if ($checkQueue == 0) {
    $players  = $conn->query("SELECT id FROM players ORDER BY id")->fetchAll();
    $position = 1;
    foreach ($players as $player) {
        $stmt = $conn->prepare("INSERT INTO match_queue (player_id, queue_position, is_playing) 
                                VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE queue_position = ?");
        $stmt->execute([$player['id'], $position, $position]);
        $position++;
    }
}

$csrf_token = $security->generateCSRFToken();
$userName   = Security::sanitizeOutput($_SESSION['user_name']);
$initials   = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', trim($_SESSION['user_name'])))));
$initials   = substr($initials, 0, 2);

// Fetch all players for the custom pairing modal
$allPlayers = $conn->query("
    SELECT p.id, p.name, p.skill_level,
           CASE WHEN mq.is_playing = 1 THEN 'playing'
                WHEN mq.player_id IS NOT NULL THEN 'waiting'
                ELSE 'unqueued'
           END AS queue_status
    FROM players p
    LEFT JOIN match_queue mq ON mq.player_id = p.id
    ORDER BY p.name
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pairing Bot | D'Dink Valley</title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
            --teal:   #0d9488;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: #f0f2f6;
            margin: 0; min-height: 100vh; display: flex;
        }

        /* ── Sidebar ─────────────────────────────── */
        #sidebar {
            width: var(--sidebar-width); min-height: 100vh;
            background: #fff; border-right: 1px solid #e8eaf0;
            display: flex; flex-direction: column;
            position: fixed; top: 0; left: 0; z-index: 1040;
            transition: transform .25s ease;
        }
        .sidebar-brand {
            padding: 20px 16px 16px; border-bottom: 1px solid #f0f0f0; text-align: center;
        }
        .brand-icon {
            width: 44px; height: 44px; border-radius: 12px;
            background: var(--blue); color: #fff;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 8px; font-size: 20px;
        }
        .sidebar-brand h5 { font-size: 14px; font-weight: 700; margin: 0; }
        .sidebar-brand small { font-size: 11px; color: #999; }

        .user-card {
            padding: 14px 16px; border-bottom: 1px solid #f0f0f0;
            display: flex; align-items: center; gap: 10px;
        }
        .user-avatar {
            width: 40px; height: 40px; border-radius: 50%;
            background: var(--blue); color: #fff;
            font-size: 13px; font-weight: 700;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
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
            transition: background .15s, color .15s; text-decoration: none;
        }
        .sidebar-nav .nav-link i { width: 16px; text-align: center; }
        .sidebar-nav .nav-link:hover { background: #eff6ff; color: var(--blue); }
        .sidebar-nav .nav-link.active { background: #eff6ff; color: var(--blue); font-weight: 700; }
        .sidebar-nav .nav-link.danger { color: var(--red); }
        .sidebar-nav .nav-link.danger:hover { background: #fef2f2; }

        /* ── Main ────────────────────────────────── */
        #main-wrapper {
            margin-left: var(--sidebar-width); flex: 1;
            display: flex; flex-direction: column; min-height: 100vh;
        }

        /* ── Topbar ──────────────────────────────── */
        #topbar {
            height: var(--topbar-height); background: #fff;
            border-bottom: 1px solid #e8eaf0;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 28px; position: sticky; top: 0; z-index: 1030;
        }
        .topbar-breadcrumb {
            display: flex; align-items: center; gap: 8px; font-size: 13px; color: #999;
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

        #page-content { padding: 24px 28px; flex: 1; }

        /* ── Stat pills ──────────────────────────── */
        .stat-pill {
            background: #fff; border: 1px solid #eaeaea; border-radius: 12px;
            padding: 14px 18px; display: flex; align-items: center; gap: 12px;
        }
        .stat-pill .sp-icon {
            width: 38px; height: 38px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; flex-shrink: 0;
        }
        .stat-pill .sp-val  { font-size: 22px; font-weight: 800; color: #111; line-height: 1; }
        .stat-pill .sp-lbl  { font-size: 11px; color: #999; font-weight: 600; margin-top: 2px; }

        /* ── Content card ────────────────────────── */
        .content-card {
            background: #fff; border: 1px solid #eaeaea;
            border-radius: 14px; overflow: hidden;
        }
        .card-head {
            padding: 16px 20px; border-bottom: 1px solid #f0f0f0;
            display: flex; align-items: center; justify-content: space-between;
        }
        .card-head-left { display: flex; align-items: center; gap: 10px; }
        .card-head-icon {
            width: 36px; height: 36px; border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; flex-shrink: 0;
        }
        .card-head-title { font-size: 14px; font-weight: 700; color: #111; }
        .card-head-sub   { font-size: 11px; color: #999; margin-top: 1px; }
        .card-body-pad   { padding: 18px 20px; }

        /* ── Action buttons ──────────────────────── */
        .btn-action {
            display: flex; align-items: center; gap: 8px;
            padding: 9px 16px; border-radius: 9px;
            font-size: 12px; font-weight: 700; cursor: pointer;
            border: none; transition: background .15s, transform .1s;
        }
        .btn-action:hover { transform: translateY(-1px); }
        .btn-action:active { transform: translateY(0); }
        .btn-primary-solid { background: var(--blue); color: #fff; }
        .btn-primary-solid:hover { background: #1d4ed8; color: #fff; }
        .btn-green-solid { background: var(--green); color: #fff; }
        .btn-green-solid:hover { background: #15803d; color: #fff; }
        .btn-purple-solid { background: var(--purple); color: #fff; }
        .btn-purple-solid:hover { background: #6d28d9; color: #fff; }
        .btn-teal-solid { background: var(--teal); color: #fff; }
        .btn-teal-solid:hover { background: #0f766e; color: #fff; }
        .btn-outline-soft {
            background: #fff; color: #555; border: 1px solid #e0e0e0;
            border-radius: 9px; padding: 7px 14px;
            font-size: 12px; font-weight: 600; cursor: pointer;
            transition: background .15s; display: flex; align-items: center; gap: 6px;
        }
        .btn-outline-soft:hover { background: #f5f5f5; color: #333; }
        .btn-danger-soft { background: #fef2f2; color: var(--red); border: 1px solid #fecaca; }
        .btn-danger-soft:hover { background: #fee2e2; }

        /* ── Court / playing cards ───────────────── */
        .court-card {
            border: 1.5px solid #e0e7ff; border-radius: 12px;
            padding: 16px; background: linear-gradient(135deg,#eff6ff 0%,#f5f3ff 100%);
            transition: box-shadow .2s;
        }
        .court-card:hover { box-shadow: 0 4px 16px rgba(37,99,235,.1); }
        .court-badge {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: .6px; padding: 3px 10px; border-radius: 20px;
            background: var(--blue); color: #fff;
        }
        .court-name { font-size: 14px; font-weight: 800; color: #111; margin-top: 6px; }
        .court-meta { font-size: 11px; color: #777; margin-top: 2px; }

        @keyframes pulse-ring {
            0%   { box-shadow: 0 0 0 0 rgba(37,99,235,.35); }
            70%  { box-shadow: 0 0 0 8px rgba(37,99,235,0); }
            100% { box-shadow: 0 0 0 0 rgba(37,99,235,0); }
        }
        .playing-pulse { animation: pulse-ring 2s infinite; }

        /* ── Queue items ─────────────────────────── */
        .queue-item {
            background: #fff; border: 1px solid #f0f0f0;
            border-radius: 10px; padding: 12px 14px;
            display: flex; align-items: center; justify-content: space-between;
            transition: background .15s, border-color .15s;
        }
        .queue-item:hover { background: #fafbff; border-color: #c7d7fc; }
        .queue-pos {
            width: 26px; height: 26px; border-radius: 50%;
            background: #f0f0f0; color: #777;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700; flex-shrink: 0;
        }
        .queue-pos.top3 { background: var(--amber); color: #fff; }
        .queue-name  { font-size: 13px; font-weight: 700; color: #111; }
        .queue-skill { font-size: 11px; color: #999; margin-top: 2px; }

        /* ── Match pairing cards ─────────────────── */
        .match-card {
            background: #fff; border: 1px solid #eaeaea; border-radius: 12px;
            padding: 18px; transition: box-shadow .2s, transform .15s;
            position: relative; overflow: hidden;
        }
        .match-card::before {
            content: ''; position: absolute;
            top: 0; left: 0; right: 0; height: 3px;
            background: linear-gradient(90deg, var(--blue), var(--purple));
        }
        .match-card.requeued-card::before {
            background: linear-gradient(90deg, var(--teal), var(--green));
        }
        .match-card:hover { box-shadow: 0 6px 20px rgba(0,0,0,.08); transform: translateY(-2px); }
        .match-num {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: .6px; color: #bbb; margin-bottom: 12px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .requeued-badge {
            font-size: 9px; font-weight: 700; text-transform: uppercase;
            letter-spacing: .5px; padding: 2px 8px; border-radius: 20px;
            background: #f0fdf4; color: var(--green); border: 1px solid #bbf7d0;
        }
        .team-label {
            font-size: 10px; font-weight: 800; text-transform: uppercase;
            letter-spacing: .6px; margin-bottom: 6px;
        }
        .match-player {
            display: flex; align-items: center; gap: 10px; padding: 10px 12px;
            border-radius: 9px; background: #fafafa; border: 1px solid #f0f0f0;
            position: relative;
        }
        .match-player-avatar {
            width: 34px; height: 34px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 700; flex-shrink: 0;
        }
        .match-player-name  { font-size: 13px; font-weight: 700; color: #111; }
        .match-player-skill { font-size: 11px; color: #999; }
        .vs-divider {
            display: flex; align-items: center; gap: 8px;
            margin: 8px 0; color: #bbb; font-size: 10px; font-weight: 800;
        }
        .vs-divider::before, .vs-divider::after {
            content: ''; flex: 1; height: 1px; background: #f0f0f0;
        }

        /* ── Swap player button ──────────────────── */
        .swap-player-btn {
            position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
            width: 24px; height: 24px; border-radius: 50%;
            background: #eff6ff; color: var(--blue); border: 1px solid #bfdbfe;
            display: flex; align-items: center; justify-content: center;
            font-size: 10px; cursor: pointer; opacity: 0;
            transition: opacity .15s, background .15s;
        }
        .match-player:hover .swap-player-btn { opacity: 1; }
        .swap-player-btn:hover { background: var(--blue); color: #fff; }

        /* ── Empty states ────────────────────────── */
        .empty-state {
            padding: 32px; text-align: center; color: #bbb;
        }
        .empty-state i  { font-size: 32px; margin-bottom: 10px; display: block; }
        .empty-state p  { font-size: 13px; font-weight: 600; margin: 0; }
        .empty-state small { font-size: 11px; }

        /* ── Skill badges ────────────────────────── */
        .skill-badge {
            padding: 3px 9px; border-radius: 20px;
            font-size: 10px; font-weight: 700;
            background: #eff6ff; color: var(--blue);
        }
        .paid-badge   { background: #f0fdf4; color: var(--green); padding: 3px 9px; border-radius: 20px; font-size: 10px; font-weight: 700; }
        .unpaid-badge { background: #fef2f2; color: var(--red);   padding: 3px 9px; border-radius: 20px; font-size: 10px; font-weight: 700; }

        /* ── Auto-refresh indicator ──────────────── */
        #refresh-dot {
            width: 8px; height: 8px; border-radius: 50%; background: var(--green);
            display: inline-block; margin-right: 4px;
            animation: blink 2s ease-in-out infinite;
        }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

        /* ── Custom Pairing Modal ────────────────── */
        .custom-slot {
            border: 2px dashed #e0e0e0; border-radius: 10px;
            padding: 12px; min-height: 58px;
            display: flex; align-items: center; gap: 10px;
            cursor: pointer; transition: border-color .15s, background .15s;
            position: relative;
        }
        .custom-slot:hover, .custom-slot.active { border-color: var(--blue); background: #eff6ff; }
        .custom-slot.filled { border-style: solid; border-color: #d1d5db; background: #f9fafb; cursor: default; }
        .custom-slot.filled.team-a { border-color: #bfdbfe; background: #eff6ff; }
        .custom-slot.filled.team-b { border-color: #ddd6fe; background: #f5f3ff; }
        .slot-placeholder { font-size: 12px; color: #bbb; font-weight: 600; }
        .slot-remove {
            position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
            width: 22px; height: 22px; border-radius: 50%;
            background: #fef2f2; color: var(--red); border: 1px solid #fecaca;
            display: flex; align-items: center; justify-content: center;
            font-size: 10px; cursor: pointer;
        }
        .slot-remove:hover { background: #fee2e2; }

        .player-pick-item {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 12px; border-radius: 8px;
            cursor: pointer; transition: background .12s;
            border: 1px solid transparent;
        }
        .player-pick-item:hover { background: #eff6ff; border-color: #c7d7fc; }
        .player-pick-item.already-selected { opacity: .4; pointer-events: none; }
        .player-pick-item.playing-status { opacity: .5; }

        .team-divider {
            display: flex; align-items: center; gap: 8px;
            font-size: 10px; font-weight: 800; text-transform: uppercase;
            letter-spacing: .8px; color: #bbb; margin: 4px 0 8px;
        }
        .team-divider::before, .team-divider::after { content:''; flex:1; height:1px; background:#f0f0f0; }

        /* ── Swap modal player list ──────────────── */
        .swap-player-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 9px;
            cursor: pointer; transition: background .12s;
            border: 1px solid transparent;
        }
        .swap-player-item:hover { background: #eff6ff; border-color: #c7d7fc; }

        /* ── Mobile ──────────────────────────────── */
        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
            #main-wrapper { margin-left: 0; }
            #page-content { padding: 16px; }
        }
    </style>
</head>
<body>

<input type="hidden" id="csrf_token" value="<?= $csrf_token ?>">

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
        <a href="add_player.php" class="nav-link">
            <i class="fa-solid fa-user-plus"></i> Add Player
        </a>
        <a href="pairing_bot.php" class="nav-link active">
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
                    <span class="current">Pairing Bot</span>
                </div>
                <div class="topbar-title">Pairing Bot & Queue Manager</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span style="font-size:11px;color:#999">
                <span id="refresh-dot"></span>Auto-refresh on
            </span>
            <button id="refreshAllBtn" class="btn-outline-soft">
                <i class="fa-solid fa-rotate-right"></i> Refresh All
            </button>
            <div class="user-avatar" style="cursor:pointer"><?= $initials ?></div>
        </div>
    </header>

    <div id="page-content">

        <!-- ── Top stat pills ── -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-pill">
                    <div class="sp-icon" style="background:#eff6ff;color:var(--blue)">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div>
                        <div class="sp-val" id="stat-total">—</div>
                        <div class="sp-lbl">Total Players</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-pill">
                    <div class="sp-icon" style="background:#f0fdf4;color:var(--green)">
                        <i class="fa-solid fa-play"></i>
                    </div>
                    <div>
                        <div class="sp-val" id="stat-playing">—</div>
                        <div class="sp-lbl">Now Playing</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-pill">
                    <div class="sp-icon" style="background:#fffbeb;color:var(--amber)">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div>
                        <div class="sp-val" id="stat-queue">—</div>
                        <div class="sp-lbl">In Queue</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-pill">
                    <div class="sp-icon" style="background:#faf5ff;color:var(--purple)">
                        <i class="fa-solid fa-trophy"></i>
                    </div>
                    <div>
                        <div class="sp-val" id="stat-matches">—</div>
                        <div class="sp-lbl">Active Matches</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Row: Players + Queue ── -->
        <div class="row g-3 mb-3">

            <!-- Players list -->
            <div class="col-lg-4">
                <div class="content-card h-100">
                    <div class="card-head">
                        <div class="card-head-left">
                            <div class="card-head-icon" style="background:#eff6ff;color:var(--blue)">
                                <i class="fa-solid fa-users"></i>
                            </div>
                            <div>
                                <div class="card-head-title">Registered Players</div>
                                <div class="card-head-sub">All club members</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body-pad">
                        <div class="table-responsive">
                            <table id="playersTable" class="table table-sm mb-3" style="width:100%">
                                <thead>
                                    <tr>
                                        <th style="font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#aaa;font-weight:700;padding-bottom:8px">Player</th>
                                        <th style="font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#aaa;font-weight:700;padding-bottom:8px">Skill</th>
                                        <th style="font-size:10px;text-transform:uppercase;letter-spacing:.5px;color:#aaa;font-weight:700;padding-bottom:8px">Status</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-column gap-2 mt-3">
                            <button id="randomPairBtn" class="btn-action btn-green-solid w-100 justify-content-center">
                                <i class="fa-solid fa-shuffle"></i> Random Pairings
                            </button>
                            <button id="skillPairBtn" class="btn-action btn-purple-solid w-100 justify-content-center">
                                <i class="fa-solid fa-chart-line"></i> Pair by Skill Level
                            </button>
                            <button id="customPairBtn" class="btn-action btn-teal-solid w-100 justify-content-center">
                                <i class="fa-solid fa-sliders"></i> Custom Pairing
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Queue + Playing -->
            <div class="col-lg-8">
                <div class="d-flex flex-column gap-3 h-100">

                    <!-- Currently playing -->
                    <div class="content-card">
                        <div class="card-head">
                            <div class="card-head-left">
                                <div class="card-head-icon" style="background:#f0fdf4;color:var(--green)">
                                    <i class="fa-solid fa-play"></i>
                                </div>
                                <div>
                                    <div class="card-head-title">Currently Playing</div>
                                    <div class="card-head-sub">Active on court right now</div>
                                </div>
                            </div>
                            <span id="playingCount" style="font-size:13px;font-weight:700;padding:4px 12px;background:#f0fdf4;color:var(--green);border-radius:20px">0 active</span>
                        </div>
                        <div class="card-body-pad">
                            <div id="currentPlaying" class="row g-3">
                                <div class="col-12">
                                    <div class="empty-state">
                                        <i class="fa-regular fa-circle-play"></i>
                                        <p>No active matches</p>
                                        <small>Generate pairings and start a match below</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Waiting queue -->
                    <div class="content-card" style="flex:1">
                        <div class="card-head">
                            <div class="card-head-left">
                                <div class="card-head-icon" style="background:#fffbeb;color:var(--amber)">
                                    <i class="fa-solid fa-clock"></i>
                                </div>
                                <div>
                                    <div class="card-head-title">Waiting Queue</div>
                                    <div class="card-head-sub">Players waiting for a court</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span id="queueCount" style="font-size:13px;font-weight:700;padding:4px 12px;background:#fffbeb;color:var(--amber);border-radius:20px">0 waiting</span>
                                <button id="resetQueueBtn" class="btn-outline-soft btn-danger-soft">
                                    <i class="fa-solid fa-rotate-left"></i> Reset
                                </button>
                            </div>
                        </div>
                        <div class="card-body-pad">
                            <div id="queueList" class="d-flex flex-column gap-2"></div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── Match Pairings bracket ── -->
        <div class="content-card">
            <div class="card-head">
                <div class="card-head-left">
                    <div class="card-head-icon" style="background:#faf5ff;color:var(--purple)">
                        <i class="fa-solid fa-trophy"></i>
                    </div>
                    <div>
                        <div class="card-head-title">Match Pairings</div>
                        <div class="card-head-sub">Doubles bracket — 2 vs 2 · click <i class="fa-solid fa-user-pen" style="font-size:9px"></i> on any player to swap them out</div>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button id="customPairBtn2" class="btn-outline-soft" style="color:var(--teal);border-color:#99f6e4">
                        <i class="fa-solid fa-sliders"></i> Custom
                    </button>
                    <button id="randomPairBtn2" class="btn-outline-soft">
                        <i class="fa-solid fa-shuffle"></i> Random
                    </button>
                    <button id="skillPairBtn2" class="btn-outline-soft">
                        <i class="fa-solid fa-chart-line"></i> By Skill
                    </button>
                </div>
            </div>
            <div class="card-body-pad">
                <div id="pairingsContainer" class="row g-3"></div>
            </div>
        </div>

    </div><!-- /#page-content -->
</div><!-- /#main-wrapper -->

<!-- ══════════════ CUSTOM PAIRING MODAL ══════════════ -->
<div class="modal fade" id="customPairModal" tabindex="-1" aria-labelledby="customPairModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:16px;border:none;overflow:hidden">
            <div class="modal-header" style="background:linear-gradient(135deg,#0d9488,#0f766e);border:none;padding:20px 24px">
                <div>
                    <h5 class="modal-title fw-800" id="customPairModalLabel" style="color:#fff;font-size:16px;margin:0">
                        <i class="fa-solid fa-sliders me-2"></i>Custom Pairing Builder
                    </h5>
                    <small style="color:rgba(255,255,255,.75);font-size:11px">Manually select 2 players for each team to create a doubles match</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:24px;background:#f8fafc">
                <div class="row g-4">
                    <!-- Team A + Team B slots -->
                    <div class="col-md-6">
                        <!-- Team A -->
                        <div style="background:#fff;border-radius:12px;padding:16px;border:1px solid #e0e7ff;margin-bottom:16px">
                            <div class="team-divider" style="color:#2563eb">
                                <i class="fa-solid fa-shield-halved me-1"></i>Team A
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <div class="custom-slot" id="slotA1" data-slot="A1">
                                    <span class="slot-placeholder"><i class="fa-solid fa-plus me-1"></i>Click to pick Player 1</span>
                                </div>
                                <div class="custom-slot" id="slotA2" data-slot="A2">
                                    <span class="slot-placeholder"><i class="fa-solid fa-plus me-1"></i>Click to pick Player 2</span>
                                </div>
                            </div>
                        </div>
                        <!-- Team B -->
                        <div style="background:#fff;border-radius:12px;padding:16px;border:1px solid #ddd6fe">
                            <div class="team-divider" style="color:#7c3aed">
                                <i class="fa-solid fa-shield-halved me-1"></i>Team B
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <div class="custom-slot" id="slotB1" data-slot="B1">
                                    <span class="slot-placeholder"><i class="fa-solid fa-plus me-1"></i>Click to pick Player 1</span>
                                </div>
                                <div class="custom-slot" id="slotB2" data-slot="B2">
                                    <span class="slot-placeholder"><i class="fa-solid fa-plus me-1"></i>Click to pick Player 2</span>
                                </div>
                            </div>
                        </div>

                        <!-- Preview -->
                        <div id="customPreview" style="display:none;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;margin-top:14px">
                            <div style="font-size:11px;font-weight:700;color:var(--green);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px">
                                <i class="fa-solid fa-check-circle me-1"></i>Match Preview
                            </div>
                            <div id="previewContent" style="font-size:12px;color:#374151;font-weight:600"></div>
                        </div>
                    </div>

                    <!-- Player picker -->
                    <div class="col-md-6">
                        <div style="background:#fff;border-radius:12px;padding:16px;border:1px solid #eaeaea;height:100%">
                            <div style="font-size:11px;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px">
                                <i class="fa-solid fa-users me-1"></i>Available Players
                                <span style="font-size:10px;font-weight:600;color:#bbb;text-transform:none;letter-spacing:0"> — click to add to selected slot</span>
                            </div>
                            <input type="text" id="playerPickerSearch" class="form-control form-control-sm mb-2" placeholder="Search players..." style="border-radius:8px;border-color:#e0e0e0;font-size:12px">
                            <div id="playerPickerList" style="max-height:340px;overflow-y:auto;display:flex;flex-direction:column;gap:4px">
                                <!-- Populated by JS -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background:#fff;border-top:1px solid #f0f0f0;padding:16px 24px">
                <div style="font-size:11px;color:#bbb;flex:1">
                    <i class="fa-solid fa-info-circle me-1"></i>Select all 4 players (2 per team) to enable pairing
                </div>
                <button type="button" class="btn-outline-soft" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="submitCustomPairBtn" class="btn-action btn-teal-solid" disabled>
                    <i class="fa-solid fa-plus"></i> Add to Bracket
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════ SWAP PLAYER MODAL ══════════════ -->
<div class="modal fade" id="swapPlayerModal" tabindex="-1" aria-labelledby="swapPlayerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width:440px">
        <div class="modal-content" style="border-radius:16px;border:none;overflow:hidden">
            <div class="modal-header" style="background:linear-gradient(135deg,#2563eb,#7c3aed);border:none;padding:20px 24px">
                <div>
                    <h5 class="modal-title fw-800" id="swapPlayerModalLabel" style="color:#fff;font-size:16px;margin:0">
                        <i class="fa-solid fa-user-pen me-2"></i>Swap Player
                    </h5>
                    <small id="swapModalSubtitle" style="color:rgba(255,255,255,.75);font-size:11px">Choose a replacement player</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:20px;background:#f8fafc">
                <!-- Current player being replaced -->
                <div id="swapCurrentPlayer" style="background:#fff;border-radius:10px;padding:12px;border:1px solid #eaeaea;margin-bottom:16px"></div>

                <div style="font-size:11px;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px">
                    Replace with
                </div>
                <input type="text" id="swapSearch" class="form-control form-control-sm mb-2" placeholder="Search available players..." style="border-radius:8px;border-color:#e0e0e0;font-size:12px">
                <div id="swapPlayerList" style="max-height:300px;overflow-y:auto;display:flex;flex-direction:column;gap:4px"></div>
            </div>
            <div class="modal-footer" style="background:#fff;border-top:1px solid #f0f0f0;padding:14px 20px">
                <button type="button" class="btn-outline-soft" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
let playersTable;
const csrf = () => $('#csrf_token').val();

// ── All players data (from PHP) ──────────────────
const ALL_PLAYERS = <?= json_encode($allPlayers) ?>;

// ── Avatar initial helper ────────────────────────
function initials(name) {
    return name.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2);
}

// ── Avatar colors (deterministic by name) ────────
const avatarColors = ['#2563eb','#7c3aed','#16a34a','#d97706','#dc2626','#0284c7','#db2777'];
function avatarColor(name) {
    let h = 0;
    for (let i = 0; i < name.length; i++) h = name.charCodeAt(i) + ((h << 5) - h);
    return avatarColors[Math.abs(h) % avatarColors.length];
}

// ── Load players table ───────────────────────────
function loadPlayers() {
    $.ajax({
        url: 'api/dashboard_api.php',
        method: 'GET',
        success: function(players) {
            if (playersTable) {
                playersTable.clear();
                players.forEach(p => {
                    const ini = initials(p.name);
                    const col = avatarColor(p.name);
                    playersTable.row.add([
                        `<div class="d-flex align-items-center gap-2">
                            <div style="width:26px;height:26px;border-radius:50%;background:${col};color:#fff;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;flex-shrink:0">${ini}</div>
                            <span style="font-weight:600;font-size:12px">${p.name}</span>
                         </div>`,
                        `<span class="skill-badge">${p.skill_level}</span>`,
                        p.payment_status === 'Paid'
                            ? `<span class="paid-badge">Paid</span>`
                            : `<span class="unpaid-badge">Unpaid</span>`
                    ]);
                });
                playersTable.draw();
                $('#stat-total').text(players.length);
            }
        }
    });
}

// ── Load queue & playing ─────────────────────────
function loadQueueAndPlaying() {
    $.ajax({
        url: 'api/queue_api.php',
        method: 'GET',
        success: function(data) {

            // ── Currently Playing ──
            let playHtml = '';
            if (!data.playing || data.playing.length === 0) {
                playHtml = `<div class="col-12">
                    <div class="empty-state">
                        <i class="fa-regular fa-circle-play"></i>
                        <p>No active matches</p>
                        <small>Start a match from the bracket below</small>
                    </div></div>`;
            } else {
                const matches = [];
                if (data.playing[0] && data.playing[0].team1) {
                    data.playing.forEach(m => matches.push(m));
                } else {
                    for (let i = 0; i < data.playing.length; i += 4) {
                        const chunk = data.playing.slice(i, i + 4);
                        matches.push({
                            match_id: chunk.map(p => p.id).join('-'),
                            team1: chunk.slice(0, 2),
                            team2: chunk.slice(2, 4)
                        });
                    }
                }

                matches.forEach((match, courtIdx) => {
                    const ta = match.team1 || [];
                    const tb = match.team2 || [];
                    const allIds = [...ta, ...tb].map(p => p.id).join(',');

                    const renderMini = (players, accentColor) => players.map(p => {
                        const col = avatarColor(p.name);
                        const ini = initials(p.name);
                        return `<div class="d-flex align-items-center gap-2" style="gap:8px;padding:6px 8px;border-radius:8px;background:rgba(255,255,255,.6);border-left:3px solid ${accentColor}">
                            <div style="width:30px;height:30px;border-radius:50%;background:${col};color:#fff;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">${ini}</div>
                            <div>
                                <div style="font-size:12px;font-weight:700;color:#111">${p.name}</div>
                                <span class="skill-badge" style="font-size:9px">${p.skill || p.skill_level || ''}</span>
                            </div>
                        </div>`;
                    }).join('');

                    playHtml += `
                    <div class="col-md-6">
                        <div class="court-card playing-pulse">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <span class="court-badge">Court ${courtIdx + 1}</span>
                                    <span style="font-size:11px;color:#555;margin-left:6px;font-weight:600">
                                        <i class="fa-solid fa-people-group me-1"></i>Doubles
                                    </span>
                                </div>
                                <button class="btn-outline-soft finish-match" data-ids="${allIds}" style="font-size:11px;padding:5px 10px">
                                    <i class="fa-solid fa-flag-checkered"></i> Finish
                                </button>
                            </div>

                            <div style="font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#2563eb;margin-bottom:5px">
                                <i class="fa-solid fa-shield-halved me-1"></i>Team A
                            </div>
                            <div class="d-flex flex-column gap-1 mb-2">
                                ${renderMini(ta, '#2563eb')}
                            </div>

                            <div style="text-align:center;font-size:10px;font-weight:900;color:#bbb;letter-spacing:2px;margin:4px 0">— VS —</div>

                            <div style="font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#7c3aed;margin-bottom:5px">
                                <i class="fa-solid fa-shield-halved me-1"></i>Team B
                            </div>
                            <div class="d-flex flex-column gap-1">
                                ${renderMini(tb, '#7c3aed')}
                            </div>
                        </div>
                    </div>`;
                });
            }
            $('#currentPlaying').html(playHtml);
            const pc = data.playing ? data.playing.length : 0;
            $('#playingCount').text(pc + ' active');
            $('#stat-playing').text(pc);

            // ── Queue ──
            let qHtml = '';
            if (!data.queue || data.queue.length === 0) {
                qHtml = `<div class="empty-state" style="padding:20px">
                    <i class="fa-solid fa-list-check" style="font-size:24px"></i>
                    <p>Queue is empty</p>
                    <small>All players are either playing or unqueued</small>
                </div>`;
            } else {
                data.queue.forEach((p, idx) => {
                    const col = avatarColor(p.name);
                    const ini = initials(p.name);
                    const isTop = idx < 3;
                    qHtml += `
                    <div class="queue-item" data-id="${p.id}">
                        <div class="d-flex align-items-center gap-3" style="gap:10px">
                            <div class="queue-pos ${isTop ? 'top3' : ''}">${idx + 1}</div>
                            <div style="width:32px;height:32px;border-radius:50%;background:${col};color:#fff;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">${ini}</div>
                            <div>
                                <div class="queue-name">${p.name}</div>
                                <div class="queue-skill"><span class="skill-badge">${p.skill}</span></div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <button class="btn-outline-soft move-up py-1 px-2" data-id="${p.id}" ${idx === 0 ? 'disabled style="opacity:.4;cursor:not-allowed"' : ''} title="Move up">
                                <i class="fa-solid fa-chevron-up"></i>
                            </button>
                            <button class="btn-outline-soft remove-from-queue py-1 px-2" data-id="${p.id}" title="Remove" style="color:var(--red)">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>`;
                });
            }
            $('#queueList').html(qHtml);
            const qc = data.queue ? data.queue.length : 0;
            $('#queueCount').text(qc + ' waiting');
            $('#stat-queue').text(qc);
        }
    });
}

// ── Team player row helper ───────────────────────
function teamPlayerRow(p, accentColor, pairingIdx, role) {
    // role: "A1","A2","B1","B2"
    const col = avatarColor(p.name);
    return `
    <div class="match-player" style="border-left:3px solid ${accentColor}" data-player-id="${p.id}" data-role="${role}" data-pairing-idx="${pairingIdx}">
        <div class="match-player-avatar" style="background:${col};color:#fff">${initials(p.name)}</div>
        <div>
            <div class="match-player-name">${p.name}</div>
            <div class="match-player-skill"><span class="skill-badge">${p.skill}</span></div>
        </div>
        <button class="swap-player-btn" title="Swap player" data-player-id="${p.id}" data-player-name="${p.name}" data-player-skill="${p.skill}" data-role="${role}" data-pairing-idx="${pairingIdx}">
            <i class="fa-solid fa-user-pen"></i>
        </button>
    </div>`;
}

// ── Load pairings ────────────────────────────────
function loadPairings() {
    $.ajax({
        url: 'api/pairing_api.php',
        method: 'GET',
        success: function(pairs) {
            $('#stat-matches').text(pairs.length || 0);
            let html = '';
            if (!pairs || pairs.length === 0) {
                html = `<div class="col-12">
                    <div class="empty-state" style="padding:40px">
                        <i class="fa-solid fa-table-tennis-paddle-ball" style="font-size:40px;color:#ddd"></i>
                        <p style="margin-top:12px">No pairings yet</p>
                        <small>Use "Random Pairings", "Pair by Skill Level", or "Custom Pairing" to generate doubles matches</small>
                    </div></div>`;
            } else {
                pairs.forEach((pair, i) => {
                    const teamA = pair.team1 || [pair.player1, pair.player2];
                    const teamB = pair.team2 || [pair.player3, pair.player4];

                    const teamAIds = teamA.map(p => p.id).join(',');
                    const teamBIds = teamB.map(p => p.id).join(',');

                    const teamARows = teamA.map((p, ai) => teamPlayerRow(p, '#2563eb', i, `A${ai+1}`)).join('');
                    const teamBRows = teamB.map((p, bi) => teamPlayerRow(p, '#7c3aed', i, `B${bi+1}`)).join('');

                    const isRequeued = pair.requeued === true;
                    const requeuedBadge = isRequeued
                        ? `<span class="requeued-badge"><i class="fa-solid fa-rotate-right me-1"></i>Re-queued</span>`
                        : '';

                    html += `
                    <div class="col-md-6 col-xl-4">
                        <div class="match-card ${isRequeued ? 'requeued-card' : ''}">
                            <div class="match-num">
                                <span><i class="fa-solid fa-people-group me-1"></i>Doubles Match #${String(i+1).padStart(2,'0')}</span>
                                ${requeuedBadge}
                            </div>

                            <!-- Team A -->
                            <div class="team-label" style="color:#2563eb">
                                <i class="fa-solid fa-shield-halved me-1"></i>Team A
                            </div>
                            <div class="d-flex flex-column gap-2 mb-2" data-team="A" data-pairing-idx="${i}" data-team-ids="${teamAIds}">
                                ${teamARows}
                            </div>

                            <!-- VS -->
                            <div class="vs-divider">VS</div>

                            <!-- Team B -->
                            <div class="team-label" style="color:#7c3aed">
                                <i class="fa-solid fa-shield-halved me-1"></i>Team B
                            </div>
                            <div class="d-flex flex-column gap-2 mb-3" data-team="B" data-pairing-idx="${i}" data-team-ids="${teamBIds}">
                                ${teamBRows}
                            </div>

                            <div style="padding-top:12px;border-top:1px solid #f0f0f0">
                                <button class="btn-action btn-primary-solid start-match w-100 justify-content-center"
                                        data-ta="${teamAIds}" data-tb="${teamBIds}" data-pairing-idx="${i}">
                                    <i class="fa-solid fa-play"></i> Start Doubles Match
                                </button>
                            </div>
                        </div>
                    </div>`;
                });
            }
            $('#pairingsContainer').html(html);
        }
    });
}

// ── Generate pairings helper ─────────────────────
function generatePairings(type) {
    const label = type === 'random' ? 'Random' : type === 'skill' ? 'Skill-based' : 'Custom';
    $.ajax({
        url: 'api/pairing_api.php',
        method: 'POST',
        data: { action: type, csrf_token: csrf() },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                Swal.fire({
                    icon: 'success', title: `${label} Pairings Generated!`,
                    text: res.message || 'Players have been matched.',
                    confirmButtonColor: '#2563eb', timer: 2000, showConfirmButton: false
                });
                loadPairings();
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: res.message || 'Failed to generate pairings', confirmButtonColor: '#2563eb' });
            }
        },
        error: function() {
            Swal.fire({ icon: 'error', title: 'Server Error', text: 'Could not reach the server.', confirmButtonColor: '#2563eb' });
        }
    });
}

// ════════════════════════════════════════════════
// CUSTOM PAIRING MODAL LOGIC
// ════════════════════════════════════════════════
let customSlots = { A1: null, A2: null, B1: null, B2: null };
let activeSlotKey = null;
let allSelectedIds = new Set();

const customModal = new bootstrap.Modal(document.getElementById('customPairModal'));

function openCustomPairModal() {
    // Reset state
    customSlots = { A1: null, A2: null, B1: null, B2: null };
    activeSlotKey = null;
    allSelectedIds = new Set();
    renderSlots();
    renderPlayerPicker('');
    updateCustomPreview();
    $('#playerPickerSearch').val('');
    $('#submitCustomPairBtn').prop('disabled', true);
    customModal.show();
}

function renderSlots() {
    Object.keys(customSlots).forEach(key => {
        const $slot = $(`#slot${key}`);
        const player = customSlots[key];
        const teamClass = key.startsWith('A') ? 'team-a' : 'team-b';
        const accentColor = key.startsWith('A') ? '#2563eb' : '#7c3aed';

        if (player) {
            const col = avatarColor(player.name);
            const ini = initials(player.name);
            $slot.html(`
                <div style="width:30px;height:30px;border-radius:50%;background:${col};color:#fff;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">${ini}</div>
                <div>
                    <div style="font-size:13px;font-weight:700;color:#111">${player.name}</div>
                    <span class="skill-badge" style="font-size:10px">${player.skill_level}</span>
                </div>
                <div class="slot-remove" data-slot="${key}" title="Remove">
                    <i class="fa-solid fa-xmark"></i>
                </div>
            `).removeClass('active').addClass(`filled ${teamClass}`).css('border-color', accentColor + '80');
            $slot.off('click').on('click', function(e) {
                if ($(e.target).closest('.slot-remove').length) return;
                setActiveSlot(key);
            });
        } else {
            const label = key.startsWith('A') ? `Team A – Player ${key[1]}` : `Team B – Player ${key[1]}`;
            $slot.html(`<span class="slot-placeholder"><i class="fa-solid fa-plus me-1"></i>Click to pick ${label}</span>`)
                 .removeClass(`filled team-a team-b`).css('border-color', '');
            $slot.off('click').on('click', function() { setActiveSlot(key); });
        }

        if (key === activeSlotKey) $slot.addClass('active');
    });
}

function setActiveSlot(key) {
    activeSlotKey = key;
    renderSlots();
    renderPlayerPicker($('#playerPickerSearch').val());
}

function renderPlayerPicker(search) {
    const q = search.toLowerCase();
    let html = '';
    ALL_PLAYERS.forEach(p => {
        if (q && !p.name.toLowerCase().includes(q)) return;
        const alreadySel = allSelectedIds.has(p.id);
        const isPlaying  = p.queue_status === 'playing';
        const col = avatarColor(p.name);
        const ini = initials(p.name);

        let statusBadge = '';
        if (isPlaying)       statusBadge = `<span class="unpaid-badge" style="font-size:9px">On Court</span>`;
        else if (alreadySel) statusBadge = `<span class="paid-badge" style="font-size:9px">Selected</span>`;

        html += `
        <div class="player-pick-item ${alreadySel ? 'already-selected' : ''} ${isPlaying ? 'playing-status' : ''}"
             data-id="${p.id}" data-name="${p.name}" data-skill="${p.skill_level}">
            <div style="width:30px;height:30px;border-radius:50%;background:${col};color:#fff;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">${ini}</div>
            <div style="flex:1">
                <div style="font-size:12px;font-weight:700;color:#111">${p.name}</div>
                <div><span class="skill-badge" style="font-size:9px">${p.skill_level}</span></div>
            </div>
            ${statusBadge}
        </div>`;
    });
    if (!html) html = `<div class="empty-state" style="padding:20px"><p>No players found</p></div>`;
    $('#playerPickerList').html(html);
}

function updateCustomPreview() {
    const all4 = Object.values(customSlots).every(v => v !== null);
    $('#submitCustomPairBtn').prop('disabled', !all4);

    if (all4) {
        const ta = [customSlots.A1, customSlots.A2];
        const tb = [customSlots.B1, customSlots.B2];
        $('#previewContent').html(`
            <div><strong style="color:#2563eb">Team A:</strong> ${ta.map(p=>p.name).join(' & ')}</div>
            <div style="color:#bbb;margin:4px 0;font-size:10px">— vs —</div>
            <div><strong style="color:#7c3aed">Team B:</strong> ${tb.map(p=>p.name).join(' & ')}</div>
        `);
        $('#customPreview').show();
    } else {
        $('#customPreview').hide();
    }
}

// Pick a player into the active slot
$(document).on('click', '.player-pick-item', function() {
    if (!activeSlotKey) {
        Swal.fire({ icon:'info', title:'Select a slot first', text:'Click on one of the Team A or Team B slots to activate it, then pick a player.', timer:2500, showConfirmButton:false });
        return;
    }
    const id    = parseInt($(this).data('id'));
    const name  = $(this).data('name');
    const skill = $(this).data('skill');

    // Remove from any slot it was already in
    Object.keys(customSlots).forEach(k => {
        if (customSlots[k] && customSlots[k].id === id) {
            allSelectedIds.delete(id);
            customSlots[k] = null;
        }
    });

    customSlots[activeSlotKey] = { id, name, skill_level: skill };
    allSelectedIds.add(id);

    // Advance to next empty slot automatically
    const order = ['A1','A2','B1','B2'];
    const nextEmpty = order.find(k => k !== activeSlotKey && !customSlots[k]);
    activeSlotKey = nextEmpty || null;

    renderSlots();
    renderPlayerPicker($('#playerPickerSearch').val());
    updateCustomPreview();
});

// Remove from slot
$(document).on('click', '.slot-remove', function(e) {
    e.stopPropagation();
    const key = $(this).data('slot');
    if (customSlots[key]) {
        allSelectedIds.delete(customSlots[key].id);
        customSlots[key] = null;
    }
    renderSlots();
    renderPlayerPicker($('#playerPickerSearch').val());
    updateCustomPreview();
});

$('#playerPickerSearch').on('input', function() {
    renderPlayerPicker($(this).val());
});

// Submit custom pairing
$('#submitCustomPairBtn').on('click', function() {
    const teamAIds = [customSlots.A1.id, customSlots.A2.id].join(',');
    const teamBIds = [customSlots.B1.id, customSlots.B2.id].join(',');

    $.ajax({
        url: 'api/pairing_api.php',
        method: 'POST',
        data: { action: 'custom', team_a: teamAIds, team_b: teamBIds, csrf_token: csrf() },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                customModal.hide();
                Swal.fire({ icon:'success', title:'Custom Pairing Added!', text: res.message, timer:2000, showConfirmButton:false });
                loadPairings();
            } else {
                Swal.fire({ icon:'error', title:'Error', text: res.message, confirmButtonColor:'#2563eb' });
            }
        },
        error: function() {
            Swal.fire({ icon:'error', title:'Server Error', text:'Could not save custom pairing.', confirmButtonColor:'#2563eb' });
        }
    });
});

$('#customPairBtn, #customPairBtn2').on('click', openCustomPairModal);

// ════════════════════════════════════════════════
// SWAP PLAYER MODAL LOGIC
// ════════════════════════════════════════════════
let swapContext = null; // { pairingIdx, role, oldPlayerId, oldPlayerName }
const swapModal = new bootstrap.Modal(document.getElementById('swapPlayerModal'));

$(document).on('click', '.swap-player-btn', function(e) {
    e.stopPropagation();
    const pairingIdx    = parseInt($(this).data('pairing-idx'));
    const role          = $(this).data('role');
    const oldPlayerId   = parseInt($(this).data('player-id'));
    const oldPlayerName = $(this).data('player-name');
    const oldPlayerSkill= $(this).data('player-skill');

    swapContext = { pairingIdx, role, oldPlayerId, oldPlayerName };

    const col = avatarColor(oldPlayerName);
    const ini = initials(oldPlayerName);
    $('#swapCurrentPlayer').html(`
        <div style="font-size:10px;font-weight:700;color:#bbb;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px">Replacing</div>
        <div class="d-flex align-items-center gap-3">
            <div style="width:36px;height:36px;border-radius:50%;background:${col};color:#fff;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">${ini}</div>
            <div>
                <div style="font-size:13px;font-weight:700;color:#111">${oldPlayerName}</div>
                <span class="skill-badge">${oldPlayerSkill}</span>
            </div>
        </div>
    `);

    $('#swapModalSubtitle').text(`Swapping ${role.replace(/(\D)(\d)/, '$1 Player $2')} — pick a replacement`);
    $('#swapSearch').val('');
    renderSwapList('', pairingIdx);
    swapModal.show();
});

function renderSwapList(search, pairingIdx) {
    // Get all 4 player IDs currently in this pairing so we exclude them
    const $card = $(`[data-pairing-idx="${pairingIdx}"][data-team]`);
    const inPairing = new Set();
    $card.each(function() {
        const ids = $(this).data('team-ids').toString().split(',').map(Number);
        ids.forEach(id => inPairing.add(id));
    });

    const q = search.toLowerCase();
    let html = '';
    ALL_PLAYERS.forEach(p => {
        if (q && !p.name.toLowerCase().includes(q)) return;
        if (inPairing.has(p.id)) return; // skip players already in this match
        const isPlaying = p.queue_status === 'playing';
        if (isPlaying) return; // skip players currently on court

        const col = avatarColor(p.name);
        const ini = initials(p.name);
        html += `
        <div class="swap-player-item" data-id="${p.id}" data-name="${p.name}" data-skill="${p.skill_level}">
            <div style="width:34px;height:34px;border-radius:50%;background:${col};color:#fff;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">${ini}</div>
            <div style="flex:1">
                <div style="font-size:13px;font-weight:700;color:#111">${p.name}</div>
                <span class="skill-badge">${p.skill_level}</span>
            </div>
            <span style="font-size:10px;color:#bbb;font-weight:600">${p.queue_status === 'waiting' ? '🟡 Waiting' : '⚪ Unqueued'}</span>
        </div>`;
    });
    if (!html) html = `<div class="empty-state" style="padding:20px"><p>No available players</p><small>All players are either in this match or on court</small></div>`;
    $('#swapPlayerList').html(html);
}

$('#swapSearch').on('input', function() {
    if (swapContext) renderSwapList($(this).val(), swapContext.pairingIdx);
});

// Confirm swap
$(document).on('click', '.swap-player-item', function() {
    if (!swapContext) return;
    const newPlayerId   = parseInt($(this).data('id'));
    const newPlayerName = $(this).data('name');
    const newPlayerSkill= $(this).data('skill');

    Swal.fire({
        title: 'Confirm Swap?',
        html: `Replace <strong>${swapContext.oldPlayerName}</strong> with <strong>${newPlayerName}</strong> in Match #${swapContext.pairingIdx + 1}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fa-solid fa-user-pen me-1"></i>Swap Player'
    }).then(r => {
        if (!r.isConfirmed) return;
        $.ajax({
            url: 'api/pairing_api.php',
            method: 'POST',
            data: {
                action: 'edit_pairing',
                pairing_idx: swapContext.pairingIdx,
                role: swapContext.role,
                old_player_id: swapContext.oldPlayerId,
                new_player_id: newPlayerId,
                csrf_token: csrf()
            },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    swapModal.hide();
                    Swal.fire({ icon:'success', title:'Player Swapped!', text:`${newPlayerName} is now in this match.`, timer:1800, showConfirmButton:false });
                    loadPairings();
                    loadQueueAndPlaying();
                } else {
                    Swal.fire({ icon:'error', title:'Error', text: res.message, confirmButtonColor:'#2563eb' });
                }
            },
            error: function() {
                Swal.fire({ icon:'error', title:'Server Error', text:'Could not swap player.', confirmButtonColor:'#2563eb' });
            }
        });
    });
});

// ════════════════════════════════════════════════
// EVENT HANDLERS
// ════════════════════════════════════════════════
$(document).ready(function() {

    // DataTable
    playersTable = $('#playersTable').DataTable({
        columns: [{ title: 'Player' }, { title: 'Skill' }, { title: 'Status' }],
        pageLength: 5,
        order: [[0, 'asc']],
        language: {
            search: '', searchPlaceholder: 'Search players…',
            lengthMenu: 'Show _MENU_',
            info: '_TOTAL_ players',
            emptyTable: 'No players found.'
        },
        dom: '<"d-flex justify-content-between align-items-center mb-2"lf>rt<"mt-2"ip>'
    });

    loadPlayers();
    loadQueueAndPlaying();
    loadPairings();

    // Auto-refresh every 10s
    setInterval(() => { loadQueueAndPlaying(); loadPairings(); }, 10000);

    // Pairing buttons
    $('#randomPairBtn, #randomPairBtn2').click(() => generatePairings('random'));
    $('#skillPairBtn,  #skillPairBtn2').click(() => generatePairings('skill'));

    // Finish doubles match → auto-requeue same pairing
    $(document).on('click', '.finish-match', function() {
        const ids = $(this).data('ids') || $(this).data('id');
        Swal.fire({
            title: 'Complete Doubles Match?',
            html: 'Mark this court as finished? The same pairing will automatically be re-added to the bracket queue.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: '<i class="fa-solid fa-flag-checkered me-1"></i>Yes, finish it'
        }).then(r => {
            if (!r.isConfirmed) return;
            $.ajax({
                url: 'api/queue_api.php', method: 'POST',
                data: { action: 'finish_doubles', player_ids: ids, csrf_token: csrf() },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({ icon:'success', title:'Match Complete!', text: res.requeued ? 'Same pairing has been re-added to the bracket.' : 'Players returned to queue.', timer:2000, showConfirmButton:false });
                        loadQueueAndPlaying(); loadPairings();
                    } else {
                        Swal.fire({ icon:'error', title:'Error', text:res.message, confirmButtonColor:'#2563eb' });
                    }
                }
            });
        });
    });

    // Move up in queue
    $(document).on('click', '.move-up', function() {
        if ($(this).prop('disabled')) return;
        $.ajax({
            url: 'api/queue_api.php', method: 'POST',
            data: { action: 'move_up', player_id: $(this).data('id'), csrf_token: csrf() },
            dataType: 'json',
            success: res => { if (res.success) loadQueueAndPlaying(); }
        });
    });

    // Remove from queue
    $(document).on('click', '.remove-from-queue', function() {
        const pid = $(this).data('id');
        Swal.fire({
            title: 'Remove from Queue?',
            text: 'This player will be removed from the waiting list.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Remove'
        }).then(r => {
            if (!r.isConfirmed) return;
            $.ajax({
                url: 'api/queue_api.php', method: 'POST',
                data: { action: 'remove', player_id: pid, csrf_token: csrf() },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({ icon:'success', title:'Removed', timer:1200, showConfirmButton:false });
                        loadQueueAndPlaying();
                    } else {
                        Swal.fire({ icon:'error', title:'Error', text:res.message, confirmButtonColor:'#2563eb' });
                    }
                }
            });
        });
    });

    // Reset queue
    $('#resetQueueBtn').click(function() {
        Swal.fire({
            title: 'Reset Entire Queue?',
            html: 'This will clear all queue positions and stop all active matches.<br><strong>This cannot be undone.</strong>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: '<i class="fa-solid fa-rotate-left me-1"></i>Yes, reset everything'
        }).then(r => {
            if (!r.isConfirmed) return;
            $.ajax({
                url: 'api/queue_api.php', method: 'POST',
                data: { action: 'reset', csrf_token: csrf() },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({ icon:'success', title:'Queue Reset', timer:1500, showConfirmButton:false });
                        loadQueueAndPlaying(); loadPairings();
                    } else {
                        Swal.fire({ icon:'error', title:'Error', text:res.message, confirmButtonColor:'#2563eb' });
                    }
                }
            });
        });
    });

    // Start doubles match
    $(document).on('click', '.start-match', function() {
        const ta = $(this).data('ta');
        const tb = $(this).data('tb');
        $.ajax({
            url: 'api/queue_api.php', method: 'POST',
            data: { action: 'start_doubles', team_a: ta, team_b: tb, csrf_token: csrf() },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    Swal.fire({ icon:'success', title:'Doubles Match Started!', timer:1500, showConfirmButton:false });
                    loadQueueAndPlaying(); loadPairings();
                } else {
                    Swal.fire({ icon:'error', title:'Error', text:res.message, confirmButtonColor:'#2563eb' });
                }
            },
            error: function() {
                Swal.fire({ icon:'error', title:'Server Error', text:'Could not start the match.', confirmButtonColor:'#2563eb' });
            }
        });
    });

    // Refresh all
    $('#refreshAllBtn').click(function() {
        loadPlayers(); loadQueueAndPlaying(); loadPairings();
        Swal.fire({ icon:'success', title:'Refreshed', timer:1000, showConfirmButton:false });
    });

    // Mobile sidebar
    document.getElementById('sidebarToggle')?.addEventListener('click', () => {
        document.getElementById('sidebar').classList.toggle('open');
    });
});
</script>
</body>
</html>