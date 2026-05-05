<?php
require_once __DIR__ . '/config.php';
// Quick stats for homepage
$db = pdo();
$total_donors   = $db->query("SELECT COUNT(*) FROM donors")->fetchColumn();
$total_requests = $db->query("SELECT COUNT(*) FROM requests WHERE status='pending'")->fetchColumn();
$groups_avail   = $db->query("SELECT COUNT(DISTINCT blood_group) FROM donors")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BDMS — Blood Donation Management System</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="nav-brand">
    <span class="dot"></span> BDMS
  </a>
  <div class="nav-links">
    <a href="index.php" class="active">Home</a>
    <a href="acceptor.php">Find Blood</a>
    <a href="donor_register.php">Become Donor</a>
    <a href="request_admin.php">Request Blood</a>
  </div>
  <div class="nav-right">
    <a href="donor_login.php" class="btn btn-ghost btn-sm">Donor Login</a>
    <a href="admin_login.php" class="btn btn-sm">Admin</a>
  </div>
</nav>

<section class="page-hero">
  <div class="hero-bg" style="background-image:url(resources/main_background.jpg);"></div>
  <div class="hero-gradient"></div>
  <div class="hero-content">
    <span class="hero-badge">🩸 Save Lives Today</span>
    <h1 class="hero-title">Every Drop<br>Counts. <span class="accent">Give.</span></h1>
    <p class="hero-sub">Connect donors with those who need blood urgently. Real-time search, instant WhatsApp alerts, and a community dedicated to saving lives.</p>
    <div class="hero-actions">
      <a href="donor_register.php" class="btn btn-lg">Become a Donor</a>
      <a href="acceptor.php" class="btn btn-ghost btn-lg">Find Blood Now</a>
    </div>
    <div class="hero-stats">
      <div class="stat-item">
        <div class="stat-num"><?= number_format($total_donors) ?></div>
        <div class="stat-label">Active Donors</div>
      </div>
      <div class="stat-item">
        <div class="stat-num"><?= $groups_avail ?></div>
        <div class="stat-label">Blood Groups</div>
      </div>
      <div class="stat-item">
        <div class="stat-num"><?= number_format($total_requests) ?></div>
        <div class="stat-label">Open Requests</div>
      </div>
    </div>
  </div>
</section>

<!-- How it works -->
<section style="padding: 80px 48px; max-width: 1000px; margin: 0 auto;">
  <div style="text-align:center; margin-bottom: 48px;">
    <div style="font-size:12px; letter-spacing:.1em; text-transform:uppercase; color:var(--muted); margin-bottom:10px;">How It Works</div>
    <h2 style="font-family:var(--font-head); font-size:36px; font-weight:800; color:var(--white); letter-spacing:-1px;">Three Simple Steps</h2>
  </div>
  <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:24px;">
    <?php
require_once __DIR__ . '/config.php';
    $steps = [
      ['🔍', 'Search', 'Enter your required blood group and find available donors near you instantly.'],
      ['📱', 'Connect', 'Send a WhatsApp message directly to a matching donor with one click.'],
      ['❤️', 'Save a Life', 'Meet the donor and complete the donation. Every unit matters.'],
    ];
    foreach ($steps as $i => $step):
    ?>
    <div style="background:var(--surface); border:1px solid var(--border); border-radius:var(--radius-lg); padding:32px; animation: fadeSlideUp 0.5s <?= $i*0.1 ?>s ease both;">
      <div style="font-size:36px; margin-bottom:16px;"><?= $step[0] ?></div>
      <h3 style="font-family:var(--font-head); font-size:18px; font-weight:700; color:var(--white); margin-bottom:8px;"><?= $step[1] ?></h3>
      <p style="color:var(--muted); font-size:14px; line-height:1.7;"><?= $step[2] ?></p>
    </div>
    <?php
require_once __DIR__ . '/config.php'; endforeach; ?>
  </div>
</section>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System. All Rights Reserved.</p>
  <div class="footer-links">
    <a href="donor_register.php">Donate</a>
    <a href="acceptor.php">Find Blood</a>
    <a href="admin_login.php">Admin</a>
  </div>
</footer>

</body>
</html>
