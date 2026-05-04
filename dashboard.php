<?php
session_start();
require_once 'config/Database.php';

if (!isset($_SESSION['user_name'])) {
    header("Location: index.php");
    exit;
}

$db = new Database();
$db->initTables();
$conn = $db->getConnection();
$security = $db->getSecurity();

// Regenerate CSRF token hourly
if (!isset($_SESSION['csrf_token']) || time() - ($_SESSION['token_time'] ?? 0) > 3600) {
    $_SESSION['csrf_token'] = $security->generateCSRFToken();
    $_SESSION['token_time'] = time();
}

// --- Counts ---
$stmt = $conn->prepare("SELECT COUNT(*) FROM players");
$stmt->execute();
$totalPlayers = (int) $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM players WHERE payment_status = 'Unpaid'");
$stmt->execute();
$unpaid = (int) $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM players WHERE payment_status = 'Paid'");
$stmt->execute();
$paid = (int) $stmt->fetchColumn();

// --- New players this week ---
$stmt = $conn->prepare("SELECT COUNT(*) FROM players WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute();
$newThisWeek = (int) $stmt->fetchColumn();

// --- Skill distribution ---
$stmt = $conn->prepare("SELECT skill_level, COUNT(*) as count FROM players GROUP BY skill_level ORDER BY count DESC");
$stmt->execute();
$skillData = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// --- Recent players ---
$stmt = $conn->prepare("SELECT id, name, skill_level, payment_status, created_at FROM players ORDER BY id DESC LIMIT 10");
$stmt->execute();
$recentPlayers = $stmt->fetchAll();

// --- Today's sessions (if sessions table exists) ---
$todaySessions = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM sessions WHERE DATE(session_date) = CURDATE()");
    $stmt->execute();
    $todaySessions = (int) $stmt->fetchColumn();
} catch (Exception $e) { /* table may not exist yet */ }

$paidPct  = $totalPlayers > 0 ? round(($paid / $totalPlayers) * 100) : 0;
$userName = Security::sanitizeOutput($_SESSION['user_name']);
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', trim($_SESSION['user_name'])))));
$initials = substr($initials, 0, 2);

// Skill bar colors
$skillColors = ['Beginner' => '#2563eb', 'Intermediate' => '#7c3aed', 'Advanced' => '#d97706', 'Expert' => '#dc2626'];

// Payment ring SVG values
$circumference = 2 * M_PI * 48; // r=48 → ~301.6
$paidArc   = $totalPlayers > 0 ? ($paid   / $totalPlayers) * $circumference : 0;
$unpaidArc = $totalPlayers > 0 ? ($unpaid / $totalPlayers) * $circumference : 0;
$paidOffset  = -90; // start at top
$unpaidOffset = $paidOffset + ($paid / max($totalPlayers,1)) * 360;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | D'Dink Valley</title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">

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
        .user-name  { font-size: 13px; font-weight: 700; color: #111; margin: 0; }
        .user-role  { font-size: 11px; color: #999; margin: 0; }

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
        .sidebar-nav .nav-link.active {
            background: #eff6ff; color: var(--blue); font-weight: 700;
        }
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
        .topbar-title { font-size: 18px; font-weight: 700; color: #111; }
        .topbar-date  { font-size: 12px; color: #777; }
        #live-clock   { font-size: 13px; font-weight: 600; color: #333; }

        .icon-btn {
            width: 36px; height: 36px; border-radius: 50%;
            background: #f5f5f5; border: none; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            color: #555; font-size: 14px;
            position: relative; transition: background .15s;
        }
        .icon-btn:hover { background: #e8f0fe; color: var(--blue); }
        .notif-dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: var(--red); border: 2px solid #fff;
            position: absolute; top: 5px; right: 5px;
        }

        /* ── Page content ────────────────────────── */
        #page-content { padding: 24px 28px; flex: 1; }

        /* ── Stat cards ──────────────────────────── */
        .stat-card {
            background: #fff;
            border-radius: 14px;
            border: 1px solid #eaeaea;
            padding: 20px 22px;
        }
        .stat-icon {
            width: 40px; height: 40px; border-radius: 11px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; margin-bottom: 14px;
        }
        .stat-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: #999; }
        .stat-value { font-size: 32px; font-weight: 800; color: #111; line-height: 1.1; }
        .stat-sub   { font-size: 12px; color: #aaa; margin-top: 4px; }

        /* ── Quick actions ───────────────────────── */
        .quick-action {
            background: #fff;
            border: 1px solid #eaeaea;
            border-radius: 12px;
            padding: 16px 12px;
            display: flex; flex-direction: column;
            align-items: center; gap: 8px;
            text-decoration: none;
            transition: border-color .15s, box-shadow .15s;
            cursor: pointer;
        }
        .quick-action:hover {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(37,99,235,.07);
        }
        .qa-icon {
            width: 38px; height: 38px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px;
        }
        .qa-label { font-size: 12px; font-weight: 600; color: #333; text-align: center; }

        /* ── Cards ───────────────────────────────── */
        .content-card {
            background: #fff;
            border: 1px solid #eaeaea;
            border-radius: 14px;
            padding: 20px 22px;
        }
        .card-heading {
            font-size: 14px; font-weight: 700; color: #111;
            margin-bottom: 16px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .card-heading a { font-size: 12px; font-weight: 500; color: var(--blue); text-decoration: none; }

        /* ── Table ───────────────────────────────── */
        #playersTable th {
            font-size: 10px; text-transform: uppercase;
            letter-spacing: .5px; color: #aaa; font-weight: 700;
            border-bottom: 1px solid #f0f0f0; padding: 0 8px 10px;
        }
        #playersTable td { padding: 11px 8px; vertical-align: middle; font-size: 13px; }
        #playersTable tbody tr { border-bottom: 1px solid #f7f7f7; }
        #playersTable tbody tr:hover { background: #fafbff; }

        .badge-skill {
            padding: 4px 10px; border-radius: 20px;
            font-size: 11px; font-weight: 700;
            background: #eff6ff; color: var(--blue);
        }
        .badge-paid   { background: #f0fdf4; color: var(--green); padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
        .badge-unpaid { background: #fef2f2; color: var(--red);   padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }

        /* ── Skill bars ──────────────────────────── */
        .skill-bar-track {
            height: 7px; background: #f0f0f0;
            border-radius: 4px; overflow: hidden; margin-top: 4px;
        }
        .skill-bar-fill { height: 100%; border-radius: 4px; transition: width .8s ease; }

        /* ── Ring chart ──────────────────────────── */
        .ring-legend-dot {
            display: inline-block; width: 9px; height: 9px;
            border-radius: 50%; margin-right: 6px;
        }

        /* ── Responsive sidebar ──────────────────── */
        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.open { transform: translateX(0); }
            #main-wrapper { margin-left: 0; }
        }
    </style>
</head>
<body>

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
        <a href="dashboard.php" class="nav-link active">
            <i class="fa-solid fa-gauge-high"></i> Dashboard
        </a>
        <a href="players.php" class="nav-link">
            <i class="fa-solid fa-users"></i> All Players
        </a>
        <a href="add_player.php" class="nav-link">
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
        <a href="logout.php" class="nav-link danger mt-auto">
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
                <div style="font-size:11px;color:#aaa">Welcome back, <?= $userName ?></div>
                <div class="topbar-title">Dashboard</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span id="live-clock"></span>
            <span class="topbar-date">
                <i class="fa-regular fa-calendar me-1"></i><?= date('F j, Y') ?>
            </span>
            <button class="icon-btn" title="Notifications">
                <i class="fa-regular fa-bell"></i>
                <?php if ($unpaid > 0): ?>
                <span class="notif-dot"></span>
                <?php endif; ?>
            </button>
            <div class="user-avatar" style="cursor:pointer" title="Profile"><?= $initials ?></div>
        </div>
    </header>

    <!-- Page content -->
    <div id="page-content">

        <!-- ── Stat cards ── -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#eff6ff;color:var(--blue)">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="stat-label">Total Players</div>
                    <div class="stat-value"><?= $totalPlayers ?></div>
                    <div class="stat-sub">
                        <?= $newThisWeek > 0 ? "+{$newThisWeek} this week" : "No new players" ?>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#f0fdf4;color:var(--green)">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div class="stat-label">Paid Players</div>
                    <div class="stat-value"><?= $paid ?></div>
                    <div class="stat-sub"><?= $paidPct ?>% of total</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#fffbeb;color:var(--amber)">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div class="stat-label">Unpaid Players</div>
                    <div class="stat-value"><?= $unpaid ?></div>
                    <div class="stat-sub">Needs follow-up</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#faf5ff;color:var(--purple)">
                        <i class="fa-solid fa-stopwatch"></i>
                    </div>
                    <div class="stat-label">Today's Sessions</div>
                    <div class="stat-value"><?= $todaySessions ?></div>
                    <div class="stat-sub">Active today</div>
                </div>
            </div>
        </div>

        <!-- ── Quick actions ── -->
        <div class="row g-3 mb-4">
            <div class="col-12">
                <div class="content-card">
                    <div class="card-heading">Quick Actions</div>
                    <div class="row g-3">
                        <div class="col-4 col-md-2">
                            <a href="add_player.php" class="quick-action">
                                <div class="qa-icon" style="background:#eff6ff;color:var(--blue)">
                                    <i class="fa-solid fa-user-plus"></i>
                                </div>
                                <span class="qa-label">Add Player</span>
                            </a>
                        </div>
                        <div class="col-4 col-md-2">
                            <a href="payments.php" class="quick-action">
                                <div class="qa-icon" style="background:#f0fdf4;color:var(--green)">
                                    <i class="fa-solid fa-credit-card"></i>
                                </div>
                                <span class="qa-label">Mark Payment</span>
                            </a>
                        </div>
                        <div class="col-4 col-md-2">
                            <a href="pairing_bot.php" class="quick-action">
                                <div class="qa-icon" style="background:#fffbeb;color:var(--amber)">
                                    <i class="fa-solid fa-robot"></i>
                                </div>
                                <span class="qa-label">Pairing Bot</span>
                            </a>
                        </div>
                        <div class="col-4 col-md-2">
                            <a href="sessions.php" class="quick-action">
                                <div class="qa-icon" style="background:#faf5ff;color:var(--purple)">
                                    <i class="fa-regular fa-calendar-plus"></i>
                                </div>
                                <span class="qa-label">New Session</span>
                            </a>
                        </div>
                        <div class="col-4 col-md-2">
                            <a href="reports.php?export=1" class="quick-action">
                                <div class="qa-icon" style="background:#fef2f2;color:var(--red)">
                                    <i class="fa-solid fa-file-arrow-down"></i>
                                </div>
                                <span class="qa-label">Export CSV</span>
                            </a>
                        </div>
                        <div class="col-4 col-md-2">
                            <a href="reports.php" class="quick-action">
                                <div class="qa-icon" style="background:#f0f9ff;color:#0284c7">
                                    <i class="fa-solid fa-chart-pie"></i>
                                </div>
                                <span class="qa-label">View Stats</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Players table + sidebar charts ── -->
        <div class="row g-3">

            <!-- Players table -->
            <div class="col-lg-8">
                <div class="content-card">
                    <div class="card-heading">
                        <span><i class="fa-solid fa-table me-2 text-primary"></i>Recent Players</span>
                        <a href="players.php">View all &rarr;</a>
                    </div>
                    <div class="table-responsive">
                        <table id="playersTable" class="table mb-0" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Player Name</th>
                                    <th>Skill Level</th>
                                    <th>Payment</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentPlayers as $p): ?>
                                <tr>
                                    <td style="color:#bbb;font-size:11px"><?= str_pad($p['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div style="width:30px;height:30px;border-radius:50%;background:#eff6ff;color:var(--blue);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0">
                                                <?= strtoupper(substr(Security::sanitizeOutput($p['name']), 0, 1)) ?>
                                            </div>
                                            <span style="font-weight:600"><?= Security::sanitizeOutput($p['name']) ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge-skill"><?= Security::sanitizeOutput($p['skill_level']) ?></span></td>
                                    <td>
                                        <?php if ($p['payment_status'] === 'Paid'): ?>
                                            <span class="badge-paid"><i class="fa-solid fa-check me-1"></i>Paid</span>
                                        <?php else: ?>
                                            <span class="badge-unpaid"><i class="fa-solid fa-xmark me-1"></i>Unpaid</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color:#aaa;font-size:12px">
                                        <?= isset($p['created_at']) ? date('M j', strtotime($p['created_at'])) : '—' ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="edit_player.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="Edit">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                            <a href="view_player.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" title="View">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right column: ring chart + skill bars -->
            <div class="col-lg-4 d-flex flex-column gap-3">

                <!-- Payment overview -->
                <div class="content-card">
                    <div class="card-heading">Payment Overview</div>
                    <div class="text-center mb-3">
                        <svg width="130" height="130" viewBox="0 0 120 120">
                            <!-- Background ring -->
                            <circle cx="60" cy="60" r="48" fill="none" stroke="#f0f0f0" stroke-width="14"/>
                            <!-- Paid arc -->
                            <circle cx="60" cy="60" r="48" fill="none"
                                stroke="#16a34a" stroke-width="14"
                                stroke-dasharray="<?= round($paidArc, 2) ?> <?= round($circumference, 2) ?>"
                                stroke-linecap="round"
                                transform="rotate(-90 60 60)"/>
                            <!-- Unpaid arc -->
                            <circle cx="60" cy="60" r="48" fill="none"
                                stroke="#dc2626" stroke-width="14"
                                stroke-dasharray="<?= round($unpaidArc, 2) ?> <?= round($circumference, 2) ?>"
                                stroke-linecap="round"
                                transform="rotate(<?= $unpaidOffset ?> 60 60)"/>
                            <text x="60" y="55" text-anchor="middle" font-size="22" font-weight="800" fill="#111"><?= $paidPct ?>%</text>
                            <text x="60" y="70" text-anchor="middle" font-size="10" fill="#aaa">paid</text>
                        </svg>
                    </div>
                    <div class="d-flex flex-column gap-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <div><span class="ring-legend-dot" style="background:#16a34a"></span><span style="font-size:13px">Paid</span></div>
                            <strong><?= $paid ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div><span class="ring-legend-dot" style="background:#dc2626"></span><span style="font-size:13px">Unpaid</span></div>
                            <strong><?= $unpaid ?></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center" style="border-top:1px solid #f0f0f0;padding-top:8px">
                            <div><span class="ring-legend-dot" style="background:#e0e0e0"></span><span style="font-size:13px">Total</span></div>
                            <strong><?= $totalPlayers ?></strong>
                        </div>
                    </div>
                </div>

                <!-- Skill distribution -->
                <div class="content-card">
                    <div class="card-heading">Skill Distribution</div>
                    <?php
                    $skillOrder = ['Beginner', 'Intermediate', 'Advanced', 'Expert'];
                    foreach ($skillOrder as $level):
                        $count = $skillData[$level] ?? 0;
                        if ($count === 0) continue;
                        $pct   = $totalPlayers > 0 ? round(($count / $totalPlayers) * 100) : 0;
                        $color = $skillColors[$level] ?? '#888';
                    ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between" style="font-size:12px;color:#555;margin-bottom:4px">
                            <span><?= $level ?></span>
                            <span><?= $count ?> players</span>
                        </div>
                        <div class="skill-bar-track">
                            <div class="skill-bar-fill" style="width:<?= $pct ?>%;background:<?= $color ?>"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

            </div>
        </div><!-- /row -->

    </div><!-- /#page-content -->
</div><!-- /#main-wrapper -->

<!-- Unpaid alert toast -->
<?php if ($unpaid > 0): ?>
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:9999">
    <div id="unpaidToast" class="toast align-items-center text-bg-warning border-0 show" role="alert">
        <div class="d-flex">
            <div class="toast-body">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong><?= $unpaid ?></strong> unpaid player<?= $unpaid > 1 ? 's' : '' ?> need attention.
                <a href="payments.php" class="text-dark fw-bold ms-1">Review &rarr;</a>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script>
// Live clock
function updateClock() {
    const now = new Date();
    let h = now.getHours(), m = String(now.getMinutes()).padStart(2,'0');
    let s = String(now.getSeconds()).padStart(2,'0');
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    document.getElementById('live-clock').textContent = `${h}:${m}:${s} ${ampm}`;
}
updateClock();
setInterval(updateClock, 1000);

// DataTable
$(function() {
    $('#playersTable').DataTable({
        pageLength: 10,
        order: [[0, 'desc']],
        columnDefs: [{ orderable: false, targets: 5 }],
        language: {
            search: '',
            searchPlaceholder: 'Search players…',
            lengthMenu: 'Show _MENU_',
            info: '_START_–_END_ of _TOTAL_ players',
            emptyTable: 'No players found.',
            zeroRecords: 'No matching players.'
        },
        dom: '<"d-flex justify-content-between align-items-center mb-3"lf>rt<"d-flex justify-content-between align-items-center mt-3"ip>'
    });
});

// Mobile sidebar toggle
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('open');
});
</script>
</body>
</html>