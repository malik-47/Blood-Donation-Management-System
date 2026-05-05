<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header("location: donor_login.php"); exit;
}

$db   = pdo();
$stmt = $db->prepare("SELECT * FROM donors WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$donor = $stmt->fetch();

if (!$donor) {
    session_destroy();
    header("location: donor_login.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Dashboard — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="nav-brand"><span class="dot"></span> BDMS</a>
  <div class="nav-links">
    <a href="donor_home.php" class="active">My Dashboard</a>
    <a href="edit_account.php">Edit Profile</a>
  </div>
  <div class="nav-right">
    <span style="color:var(--muted); font-size:13px; margin-right:8px;">👋 <?= h($donor['donorname']) ?></span>
    <a href="logout.php" class="btn btn-ghost btn-sm">Logout</a>
  </div>
</nav>

<div class="dashboard-wrap">
  <aside class="sidebar">
    <div class="sidebar-label">Menu</div>
    <a href="donor_home.php" class="active"><span class="icon">🏠</span> Dashboard</a>
    <a href="edit_account.php"><span class="icon">✏️</span> Edit Profile</a>
    <a href="acceptor.php"><span class="icon">🔍</span> Find Blood</a>
    <a href="request_admin.php"><span class="icon">📋</span> Request Blood</a>
    <div class="sidebar-label">Account</div>
    <a href="#" onclick="document.getElementById('deleteModal').classList.add('open'); return false;" style="color:#FF8A8A;">
      <span class="icon">🗑️</span> Delete Account
    </a>
    <a href="logout.php"><span class="icon">🚪</span> Logout</a>
  </aside>

  <main class="dashboard-main">
    <div class="page-header">
      <h1>Welcome back, <?= h(explode(' ', $donor['donorname'])[0]) ?>! 👋</h1>
      <p>Manage your donor profile and track your contribution.</p>
    </div>

    <!-- Profile card -->
    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:32px;">
      <div class="stat-card" style="grid-column: span 2; display:flex; align-items:center; gap:24px; padding:28px;">
        <div style="width:72px; height:72px; border-radius:50%; background:var(--red-soft); border:3px solid var(--border-red); display:flex; align-items:center; justify-content:center; font-family:var(--font-head); font-size:30px; font-weight:800; color:var(--red); flex-shrink:0;">
          <?= h(strtoupper(substr($donor['donorname'], 0, 1))) ?>
        </div>
        <div>
          <div style="font-family:var(--font-head); font-size:22px; font-weight:700; color:var(--white);"><?= h($donor['donorname']) ?></div>
          <div style="color:var(--muted); font-size:13px; margin-top:2px;"><?= h($donor['email']) ?></div>
          <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <span class="badge badge-blood">🩸 <?= h($donor['blood_group']) ?></span>
            <span style="color:var(--muted); font-size:13px;">📞 <?= h($donor['contact']) ?></span>
            <span style="color:var(--muted); font-size:13px;">🎂 Age <?= h($donor['age']) ?></span>
          </div>
        </div>
        <a href="edit_account.php" class="btn btn-ghost btn-sm" style="margin-left:auto; align-self:flex-start;">Edit Profile</a>
      </div>

      <div class="stat-card">
        <div class="label">Blood Group</div>
        <div class="value" style="color:var(--red);"><?= h($donor['blood_group']) ?></div>
        <div class="sub">Your registered blood type</div>
        <div class="bg-icon">🩸</div>
      </div>

      <div class="stat-card">
        <div class="label">Medical History</div>
        <div style="font-size:14px; color:var(--text); margin-top:8px; line-height:1.5;">
          <?= $donor['history'] ? h($donor['history']) : '<span style="color:var(--muted)">No history recorded</span>' ?>
        </div>
        <div class="bg-icon">🏥</div>
      </div>
    </div>

    <div class="table-card">
      <div class="table-card-header">
        <h2>Quick Actions</h2>
      </div>
      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:16px; padding:24px;">
        <a href="acceptor.php" class="btn btn-ghost" style="padding:20px; flex-direction:column; gap:8px; height:auto;">
          <span style="font-size:28px;">🔍</span>
          <span>Find Blood</span>
        </a>
        <a href="request_admin.php" class="btn btn-ghost" style="padding:20px; flex-direction:column; gap:8px; height:auto;">
          <span style="font-size:28px;">📋</span>
          <span>Request Blood</span>
        </a>
        <a href="edit_account.php" class="btn btn-ghost" style="padding:20px; flex-direction:column; gap:8px; height:auto;">
          <span style="font-size:28px;">✏️</span>
          <span>Edit Profile</span>
        </a>
      </div>
    </div>
  </main>
</div>

<!-- Delete account modal -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal-box">
    <h3>Delete Account?</h3>
    <p>This action is permanent and cannot be undone. All your donor information will be removed from the system.</p>
    <div class="modal-actions">
      <button onclick="document.getElementById('deleteModal').classList.remove('open')" class="btn btn-ghost" style="flex:1;">Cancel</button>
      <a href="delete_account.php" class="btn" style="flex:1; background:#C8102E;">Yes, Delete</a>
    </div>
  </div>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

</body>
</html>
