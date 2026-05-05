<?php
require_once __DIR__ . '/config.php';

$error = '';

if (isset($_POST['submit'])) {
    csrf_verify();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please enter your email and password.';
    } else {
        $db   = pdo();
        $stmt = $db->prepare("SELECT * FROM donors WHERE email = ?");
        $stmt->execute([$email]);
        $donor = $stmt->fetch();

        if ($donor && password_verify($password, $donor['password'])) {
            $_SESSION['user_id']   = $donor['id'];
            $_SESSION['user_name'] = $donor['donorname'];
            header("location: donor_home.php");
            exit;
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Donor Login — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="nav-brand"><span class="dot"></span> BDMS</a>
  <div class="nav-links">
    <a href="index.php">Home</a>
    <a href="acceptor.php">Find Blood</a>
  </div>
  <div class="nav-right">
    <a href="donor_register.php" class="btn btn-ghost btn-sm">Create Account</a>
  </div>
</nav>

<div class="form-page">
  <div class="bg-art"></div>
  <div class="form-card">
    <div class="form-card-header">
      <div class="icon-wrap">🩸</div>
      <h1>Donor Login</h1>
      <p>Welcome back. Access your donor profile and help save lives.</p>
    </div>

    <?php
require_once __DIR__ . '/config.php'; if ($error): ?>
    <div class="alert alert-error">⚠️ <?= h($error) ?></div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="your@email.com" required autofocus value="<?= h($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Your password" required>
      </div>
      <div style="margin-top:8px;">
        <button type="submit" name="submit" class="btn btn-lg btn-full">Sign In</button>
      </div>
      <div class="form-footer">
        New donor? <a href="donor_register.php">Create an account</a>
      </div>
    </form>
  </div>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

</body>
</html>
