<?php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if (isset($_POST['signup'])) {
    csrf_verify();

    $donorname  = trim($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $contact    = trim($_POST['contact'] ?? '');
    $age        = (int)($_POST['age'] ?? 0);
    $bloodgroup = $_POST['blood_group'] ?? '';
    $password   = $_POST['password'] ?? '';
    $history    = trim($_POST['history'] ?? '');

    $allowed_bg = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];

    if (!$donorname || !$email || !$contact || !$age || !$bloodgroup || !$password) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($bloodgroup, $allowed_bg)) {
        $error = 'Please select a valid blood group.';
    } elseif ($age < 18 || $age > 65) {
        $error = 'Donors must be between 18 and 65 years old.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $db = pdo();
        // Check duplicate email
        $check = $db->prepare("SELECT id FROM donors WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists. Please login.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("INSERT INTO donors (donorname, email, contact, age, blood_group, password, history) VALUES (?,?,?,?,?,?,?)");
            if ($stmt->execute([$donorname, $email, $contact, $age, $bloodgroup, $hashed, $history])) {
                $success = 'Registration successful! You can now login.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Donor Registration — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="nav-brand"><span class="dot"></span> BDMS</a>
  <div class="nav-links">
    <a href="index.php">Home</a>
    <a href="acceptor.php">Find Blood</a>
    <a href="donor_register.php" class="active">Become Donor</a>
  </div>
  <div class="nav-right">
    <a href="donor_login.php" class="btn btn-ghost btn-sm">Already have an account?</a>
  </div>
</nav>

<div class="form-page">
  <div class="bg-art"></div>
  <div class="form-card wide">
    <div class="form-card-header">
      <div class="icon-wrap">❤️</div>
      <h1>Register as Donor</h1>
      <p>Join our community and help save lives. Your donation matters.</p>
    </div>

    <?php
require_once __DIR__ . '/config.php'; if ($error): ?>
    <div class="alert alert-error">⚠️ <?= h($error) ?></div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>

    <?php
require_once __DIR__ . '/config.php'; if ($success): ?>
    <div class="alert alert-success">✅ <?= h($success) ?> <a href="donor_login.php" style="color:var(--success); font-weight:600;">Login now →</a></div>
    <?php
require_once __DIR__ . '/config.php'; else: ?>

    <form method="POST">
      <?= csrf_field() ?>

      <div class="form-grid">
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="name" placeholder="Ali Hassan" required value="<?= h($_POST['name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" name="email" placeholder="ali@example.com" required value="<?= h($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Contact / WhatsApp *</label>
          <input type="tel" name="contact" placeholder="0300-1234567" required value="<?= h($_POST['contact'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Age * (18–65)</label>
          <input type="number" name="age" placeholder="25" min="18" max="65" required value="<?= h($_POST['age'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label>Blood Group *</label>
        <div class="blood-grid">
          <?php
require_once __DIR__ . '/config.php';
          $groups = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
          $sel = $_POST['blood_group'] ?? '';
          foreach ($groups as $g):
            $id = 'bg_' . str_replace(['+','-'], ['p','n'], $g);
          ?>
          <input type="radio" name="blood_group" id="<?= $id ?>" value="<?= $g ?>" class="blood-option" <?= $sel===$g?'checked':'' ?> required>
          <label for="<?= $id ?>" class="blood-label"><span class="bg-type"><?= $g ?></span></label>
          <?php
require_once __DIR__ . '/config.php'; endforeach; ?>
        </div>
      </div>

      <div class="form-group">
        <label>Password *</label>
        <input type="password" name="password" placeholder="Minimum 6 characters" required>
      </div>

      <div class="form-group">
        <label>Medical History</label>
        <textarea name="history" placeholder="Any existing conditions, medications, recent surgeries, or relevant health history... (write 'None' if healthy)"><?= h($_POST['history'] ?? '') ?></textarea>
      </div>

      <div style="margin-top:8px;">
        <button type="submit" name="signup" class="btn btn-lg btn-full">Create Donor Account</button>
      </div>

      <div class="form-footer">
        Already a donor? <a href="donor_login.php">Log in here</a>
      </div>
    </form>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>
  </div>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

</body>
</html>
