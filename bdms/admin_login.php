<?php
require_once __DIR__ . '/config.php';

$error = '';

if (isset($_POST['submit'])) {
    csrf_verify();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = 'Please enter your username and password.';
    } else {
        $db   = pdo();
        $stmt = $db->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_user'] = $admin['username'];
            header("location: admin_home.php");
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="nav-brand"><span class="dot"></span> BDMS</a>
  <div class="nav-right">
    <a href="index.php" class="btn btn-ghost btn-sm">← Back to Site</a>
  </div>
</nav>

<div class="form-page">
  <div class="bg-art"></div>
  <div class="form-card">
    <div class="form-card-header">
      <div class="icon-wrap">🔐</div>
      <h1>Admin Access</h1>
      <p>Restricted area. Enter your admin credentials to continue.</p>
    </div>

    <?php
require_once __DIR__ . '/config.php'; if ($error): ?>
    <div class="alert alert-error">⚠️ <?= h($error) ?></div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" placeholder="Admin username" required autofocus value="<?= h($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Admin password" required>
      </div>
      <div style="margin-top:8px;">
        <button type="submit" name="submit" class="btn btn-lg btn-full">Sign In as Admin</button>
      </div>
      <div class="form-footer">
        Need an account? <a href="admin_register.php">Register admin</a>
      </div>
    </form>
  </div>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

</body>
</html>
