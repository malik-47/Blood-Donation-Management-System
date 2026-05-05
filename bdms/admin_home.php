<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['admin_id'])) {
    header("location: admin_login.php"); exit;
}

$db = pdo();
$total_donors   = $db->query("SELECT COUNT(*) FROM donors")->fetchColumn();
$total_requests = $db->query("SELECT COUNT(*) FROM requests")->fetchColumn();
$pending_req    = $db->query("SELECT COUNT(*) FROM requests WHERE status='pending'")->fetchColumn();
$blood_groups   = $db->query("SELECT blood_group, COUNT(*) as cnt FROM donors GROUP BY blood_group ORDER BY cnt DESC")->fetchAll();

// Recent donors
$recent_donors = $db->query("SELECT donorname, blood_group, created_at FROM donors ORDER BY created_at DESC LIMIT 5")->fetchAll();
// Recent requests
$recent_req = $db->query("SELECT name, blood_group, status, created_at FROM requests ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="admin_home.php" class="nav-brand"><span class="dot"></span> BDMS Admin</a>
  <div class="nav-right">
    <span style="color:var(--muted); font-size:13px; margin-right:8px;">👤 <?= h($_SESSION['admin_user'] ?? 'Admin') ?></span>
    <a href="logout.php" class="btn btn-ghost btn-sm">Logout</a>
  </div>
</nav>

<div class="dashboard-wrap">
  <aside class="sidebar">
    <div class="sidebar-label">Overview</div>
    <a href="admin_home.php" class="active"><span class="icon">📊</span> Dashboard</a>
    <div class="sidebar-label">Management</div>
    <a href="manage_donors.php"><span class="icon">🩸</span> Donors</a>
    <a href="manage_requests.php"><span class="icon">📋</span> Requests
      <?php
require_once __DIR__ . '/config.php'; if ($pending_req > 0): ?>
      <span style="margin-left:auto; background:var(--red); color:white; font-size:10px; padding:2px 7px; border-radius:100px;"><?= $pending_req ?></span>
      <?php
require_once __DIR__ . '/config.php'; endif; ?>
    </a>
    <div class="sidebar-label">Account</div>
    <a href="admin_register.php"><span class="icon">➕</span> Add Admin</a>
    <a href="logout.php"><span class="icon">🚪</span> Logout</a>
  </aside>

  <main class="dashboard-main">
    <div class="page-header">
      <h1>Dashboard</h1>
      <p>Overview of the Blood Donation Management System.</p>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="label">Total Donors</div>
        <div class="value"><?= number_format($total_donors) ?></div>
        <div class="sub">Registered blood donors</div>
        <div class="bg-icon">🩸</div>
      </div>
      <div class="stat-card">
        <div class="label">Total Requests</div>
        <div class="value"><?= number_format($total_requests) ?></div>
        <div class="sub">Blood requests received</div>
        <div class="bg-icon">📋</div>
      </div>
      <div class="stat-card">
        <div class="label">Pending Requests</div>
        <div class="value" style="color:var(--warning);"><?= number_format($pending_req) ?></div>
        <div class="sub">Awaiting action</div>
        <div class="bg-icon">⏳</div>
      </div>
      <div class="stat-card">
        <div class="label">Blood Groups</div>
        <div class="value"><?= count($blood_groups) ?></div>
        <div class="sub">Types currently available</div>
        <div class="bg-icon">💉</div>
      </div>
    </div>

    <!-- Blood Group Distribution -->
    <?php
require_once __DIR__ . '/config.php'; if (!empty($blood_groups)): ?>
    <div class="table-card" style="margin-bottom:24px;">
      <div class="table-card-header">
        <h2>Blood Group Distribution</h2>
      </div>
      <div style="padding:20px; display:flex; flex-wrap:wrap; gap:12px;">
        <?php
require_once __DIR__ . '/config.php'; foreach ($blood_groups as $bg): ?>
        <div style="background:var(--surface2); border:1px solid var(--border); border-radius:var(--radius); padding:16px 22px; text-align:center; min-width:90px;">
          <div class="badge badge-blood" style="margin-bottom:8px;"><?= h($bg['blood_group']) ?></div>
          <div style="font-family:var(--font-head); font-size:24px; font-weight:800; color:var(--white);"><?= $bg['cnt'] ?></div>
          <div style="font-size:11px; color:var(--muted);">donor<?= $bg['cnt']!=1?'s':'' ?></div>
        </div>
        <?php
require_once __DIR__ . '/config.php'; endforeach; ?>
      </div>
    </div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
      <!-- Recent Donors -->
      <div class="table-card">
        <div class="table-card-header">
          <h2>Recent Donors</h2>
          <a href="manage_donors.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Name</th><th>Blood</th><th>Joined</th></tr></thead>
            <tbody>
              <?php
require_once __DIR__ . '/config.php'; if (empty($recent_donors)): ?>
              <tr><td colspan="3" style="text-align:center; color:var(--muted); padding:30px;">No donors yet</td></tr>
              <?php
require_once __DIR__ . '/config.php'; else: foreach ($recent_donors as $d): ?>
              <tr>
                <td><?= h($d['donorname']) ?></td>
                <td><span class="badge badge-blood"><?= h($d['blood_group']) ?></span></td>
                <td style="color:var(--muted); font-size:12px;"><?= date('d M Y', strtotime($d['created_at'])) ?></td>
              </tr>
              <?php
require_once __DIR__ . '/config.php'; endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Recent Requests -->
      <div class="table-card">
        <div class="table-card-header">
          <h2>Recent Requests</h2>
          <a href="manage_requests.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Name</th><th>Blood</th><th>Status</th></tr></thead>
            <tbody>
              <?php
require_once __DIR__ . '/config.php'; if (empty($recent_req)): ?>
              <tr><td colspan="3" style="text-align:center; color:var(--muted); padding:30px;">No requests yet</td></tr>
              <?php
require_once __DIR__ . '/config.php'; else: foreach ($recent_req as $r): ?>
              <tr>
                <td><?= h($r['name']) ?></td>
                <td><span class="badge badge-blood"><?= h($r['blood_group']) ?></span></td>
                <td><span class="badge badge-<?= h($r['status']) ?>"><?= ucfirst(h($r['status'])) ?></span></td>
              </tr>
              <?php
require_once __DIR__ . '/config.php'; endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

</body>
</html>
