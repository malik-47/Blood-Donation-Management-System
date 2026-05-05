<?php
require_once __DIR__ . '/config.php';

$error   = '';
$success = '';

if (isset($_POST['submit'])) {
    csrf_verify();

    $name       = trim($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $contact    = trim($_POST['contact'] ?? '');
    $bloodgroup = $_POST['blood_group'] ?? '';
    $message    = trim($_POST['message'] ?? '');

    $allowed_bg = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];

    if (!$name || !$email || !$contact || !$bloodgroup) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($bloodgroup, $allowed_bg)) {
        $error = 'Please select a valid blood group.';
    } else {
        $db   = pdo();
        $stmt = $db->prepare("INSERT INTO requests (name, email, contact, blood_group, message) VALUES (?,?,?,?,?)");
        if ($stmt->execute([$name, $email, $contact, $bloodgroup, $message])) {
            $success = true;
        } else {
            $error = 'Could not submit request. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Request Blood — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="nav-brand"><span class="dot"></span> BDMS</a>
  <div class="nav-links">
    <a href="index.php">Home</a>
    <a href="acceptor.php">Find Blood</a>
    <a href="request_admin.php" class="active">Request Blood</a>
    <a href="donor_register.php">Become Donor</a>
  </div>
  <div class="nav-right">
    <a href="donor_login.php" class="btn btn-ghost btn-sm">Donor Login</a>
  </div>
</nav>

<div class="form-page">
  <div class="bg-art"></div>

  <?php
require_once __DIR__ . '/config.php'; if ($success): ?>
  <div class="form-card" style="text-align:center;">
    <div style="font-size:64px; margin-bottom:20px;">✅</div>
    <h1 style="font-family:var(--font-head); font-size:26px; color:var(--white); margin-bottom:12px;">Request Submitted!</h1>
    <p style="color:var(--muted); margin-bottom:28px; line-height:1.7;">
      Your blood request has been sent to the admin team. We'll find a matching donor and contact you as soon as possible.
    </p>
    <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
      <a href="acceptor.php" class="btn">Search Donors Yourself</a>
      <a href="index.php" class="btn btn-ghost">Back to Home</a>
    </div>
  </div>

  <?php
require_once __DIR__ . '/config.php'; else: ?>
  <div class="form-card wide">
    <div class="form-card-header">
      <div class="icon-wrap">🆘</div>
      <h1>Request Blood</h1>
      <p>Fill in your details. Our admin team will contact you with a matching donor as soon as possible.</p>
    </div>

    <?php
require_once __DIR__ . '/config.php'; if ($error): ?>
    <div class="alert alert-error">⚠️ <?= h($error) ?></div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="name" placeholder="Your full name" required value="<?= h($_POST['name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" name="email" placeholder="your@email.com" required value="<?= h($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group" style="grid-column:span 2;">
          <label>Contact / WhatsApp Number *</label>
          <input type="tel" name="contact" placeholder="0300-1234567" required value="<?= h($_POST['contact'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label>Required Blood Group *</label>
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
        <label>Additional Message</label>
        <textarea name="message" placeholder="Hospital name, urgency level, patient details, or any other relevant information…"><?= h($_POST['message'] ?? '') ?></textarea>
      </div>

      <button type="submit" name="submit" class="btn btn-lg btn-full">Submit Blood Request</button>

      <div class="form-footer" style="margin-top:16px;">
        Need blood urgently? <a href="acceptor.php">Search donors yourself →</a>
      </div>
    </form>
  </div>
  <?php
require_once __DIR__ . '/config.php'; endif; ?>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

</body>
</html>
