<?php
require_once __DIR__ . '/config.php';
if (isset($_GET['submit'])) {
    $bloodgroup = $_GET['blood_group'] ?? '';
    $allowed = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
    if (in_array($bloodgroup, $allowed)) {
        $_SESSION['bloodGroup'] = $bloodgroup;
        header("location: search_results.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Find Blood — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="nav-brand"><span class="dot"></span> BDMS</a>
  <div class="nav-links">
    <a href="index.php">Home</a>
    <a href="acceptor.php" class="active">Find Blood</a>
    <a href="donor_register.php">Become Donor</a>
    <a href="request_admin.php">Request Blood</a>
  </div>
  <div class="nav-right">
    <a href="donor_login.php" class="btn btn-ghost btn-sm">Donor Login</a>
  </div>
</nav>

<div class="form-page">
  <div class="bg-art"></div>
  <div class="form-card wide" style="text-align:center;">
    <div class="form-card-header" style="margin-bottom:28px;">
      <div class="icon-wrap" style="margin:0 auto 16px;">🔍</div>
      <h1>Find Blood Donors</h1>
      <p>Select the blood group you need. We'll show you available donors immediately.</p>
    </div>

    <form method="GET">
      <div class="blood-grid">
        <?php
require_once __DIR__ . '/config.php';
        $groups = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
        foreach ($groups as $g):
          $id = 'bg_' . str_replace(['+','-'], ['p','n'], $g);
        ?>
        <input type="radio" name="blood_group" id="<?= $id ?>" value="<?= $g ?>" class="blood-option" required>
        <label for="<?= $id ?>" class="blood-label">
          <span class="bg-type"><?= $g ?></span>
        </label>
        <?php
require_once __DIR__ . '/config.php'; endforeach; ?>
      </div>

      <div style="margin-top:28px;">
        <button type="submit" name="submit" class="btn btn-lg btn-full">Search Donors →</button>
      </div>
    </form>

    <div class="form-divider">or</div>
    <p style="color:var(--muted); font-size:13px; margin-bottom:12px;">Can't find a donor? Send a direct request to our admin team.</p>
    <a href="request_admin.php" class="btn btn-ghost btn-full">Request Admin for Help</a>
  </div>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

</body>
</html>
