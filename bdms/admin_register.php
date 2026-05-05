<?php
require_once __DIR__ . '/config.php';
// ── admin_register.php ──────────────────────────────────────
// Separated into its own file to keep routing clean

$error   = '';
$success = '';

if (isset($_POST['submit'])) {
    csrf_verify();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (!$username || !$password) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db = pdo();
        $check = $db->prepare("SELECT id FROM admin WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) {
            $error = 'Username already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $db->prepare("INSERT INTO admin (username, password) VALUES (?,?)")->execute([$username, $hashed]);
            $success = 'Admin account created successfully.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register Admin — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>
<nav class="topnav">
  <a href="index.php" class="nav-brand"><span class="dot"></span> BDMS</a>
  <div class="nav-right">
    <a href="admin_login.php" class="btn btn-ghost btn-sm">← Admin Login</a>
  </div>
</nav>
<div class="form-page">
  <div class="bg-art"></div>
  <div class="form-card">
    <div class="form-card-header">
      <div class="icon-wrap">🛡️</div>
      <h1>Register Admin</h1>
      <p>Create a new admin account for the BDMS system.</p>
    </div>
    <?php
require_once __DIR__ . '/config.php'; if ($error): ?>
    <div class="alert alert-error">⚠️ <?= h($error) ?></div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>
    <?php
require_once __DIR__ . '/config.php'; if ($success): ?>
    <div class="alert alert-success">✅ <?= h($success) ?> <a href="admin_login.php" style="color:var(--success);">Login now →</a></div>
    <?php
require_once __DIR__ . '/config.php'; else: ?>
    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label>Username *</label>
        <input type="text" name="username" placeholder="Choose a username" required value="<?= h($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password *</label>
        <input type="password" name="password" placeholder="Minimum 6 characters" required>
      </div>
      <div class="form-group">
        <label>Confirm Password *</label>
        <input type="password" name="confirm" placeholder="Repeat password" required>
      </div>
      <button type="submit" name="submit" class="btn btn-lg btn-full">Create Admin Account</button>
      <div class="form-footer">Already have an account? <a href="admin_login.php">Login</a></div>
    </form>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>
  </div>
</div>
<footer class="footer"><p>© <?= date('Y') ?> Blood Donation Management System.</p></footer>
</body>
</html>
