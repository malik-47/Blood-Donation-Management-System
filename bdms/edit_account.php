<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header("location: donor_login.php"); exit;
}

$db   = pdo();
$stmt = $db->prepare("SELECT * FROM donors WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$donor = $stmt->fetch();

if (!$donor) { session_destroy(); header("location: donor_login.php"); exit; }

$error   = '';
$success = '';

if (isset($_POST['update'])) {
    csrf_verify();

    $donorname  = trim($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $contact    = trim($_POST['contact'] ?? '');
    $age        = (int)($_POST['age'] ?? 0);
    $bloodgroup = $_POST['blood_group'] ?? '';
    $history    = trim($_POST['history'] ?? '');
    $new_pass   = $_POST['new_password'] ?? '';
    $allowed_bg = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];

    if (!$donorname || !$email || !$contact || !$age || !$bloodgroup) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($bloodgroup, $allowed_bg)) {
        $error = 'Invalid blood group.';
    } elseif ($age < 18 || $age > 65) {
        $error = 'Age must be between 18 and 65.';
    } else {
        // Check email uniqueness (excluding self)
        $check = $db->prepare("SELECT id FROM donors WHERE email = ? AND id != ?");
        $check->execute([$email, $donor['id']]);
        if ($check->fetch()) {
            $error = 'That email is already used by another account.';
        } else {
            if ($new_pass) {
                if (strlen($new_pass) < 6) {
                    $error = 'New password must be at least 6 characters.';
                } else {
                    $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                    $db->prepare("UPDATE donors SET donorname=?,email=?,contact=?,age=?,blood_group=?,history=?,password=? WHERE id=?")
                       ->execute([$donorname,$email,$contact,$age,$bloodgroup,$history,$hashed,$donor['id']]);
                    $success = 'Profile and password updated successfully.';
                }
            } else {
                $db->prepare("UPDATE donors SET donorname=?,email=?,contact=?,age=?,blood_group=?,history=? WHERE id=?")
                   ->execute([$donorname,$email,$contact,$age,$bloodgroup,$history,$donor['id']]);
                $success = 'Profile updated successfully.';
            }
            if (!$error) {
                $_SESSION['user_name'] = $donorname;
                // Refresh donor data
                $stmt = $db->prepare("SELECT * FROM donors WHERE id = ?");
                $stmt->execute([$donor['id']]);
                $donor = $stmt->fetch();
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
  <title>Edit Profile — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="nav-brand"><span class="dot"></span> BDMS</a>
  <div class="nav-links">
    <a href="donor_home.php">My Dashboard</a>
    <a href="edit_account.php" class="active">Edit Profile</a>
  </div>
  <div class="nav-right">
    <a href="logout.php" class="btn btn-ghost btn-sm">Logout</a>
  </div>
</nav>

<div class="form-page">
  <div class="bg-art"></div>
  <div class="form-card wide">
    <div class="form-card-header">
      <div class="icon-wrap">✏️</div>
      <h1>Edit Your Profile</h1>
      <p>Keep your information up to date so donors and admins can reach you.</p>
    </div>

    <?php
require_once __DIR__ . '/config.php'; if ($error): ?>
    <div class="alert alert-error">⚠️ <?= h($error) ?></div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>
    <?php
require_once __DIR__ . '/config.php'; if ($success): ?>
    <div class="alert alert-success">✅ <?= h($success) ?></div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group">
          <label>Full Name *</label>
          <input type="text" name="name" required value="<?= h($donor['donorname']) ?>">
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" name="email" required value="<?= h($donor['email']) ?>">
        </div>
        <div class="form-group">
          <label>Contact / WhatsApp *</label>
          <input type="tel" name="contact" required value="<?= h($donor['contact']) ?>">
        </div>
        <div class="form-group">
          <label>Age * (18–65)</label>
          <input type="number" name="age" min="18" max="65" required value="<?= h($donor['age']) ?>">
        </div>
      </div>

      <div class="form-group">
        <label>Blood Group *</label>
        <div class="blood-grid">
          <?php
require_once __DIR__ . '/config.php';
          $groups = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
          foreach ($groups as $g):
            $id = 'bg_' . str_replace(['+','-'], ['p','n'], $g);
          ?>
          <input type="radio" name="blood_group" id="<?= $id ?>" value="<?= $g ?>" class="blood-option" <?= $donor['blood_group']===$g?'checked':'' ?> required>
          <label for="<?= $id ?>" class="blood-label"><span class="bg-type"><?= $g ?></span></label>
          <?php
require_once __DIR__ . '/config.php'; endforeach; ?>
        </div>
      </div>

      <div class="form-group">
        <label>Medical History</label>
        <textarea name="history" placeholder="Any existing conditions, medications, or health history…"><?= h($donor['history']) ?></textarea>
      </div>

      <div class="form-divider">Change Password (optional)</div>

      <div class="form-group">
        <label>New Password <span style="color:var(--muted); font-weight:400;">(leave blank to keep current)</span></label>
        <input type="password" name="new_password" placeholder="Minimum 6 characters">
      </div>

      <div style="display:flex; gap:12px; margin-top:8px;">
        <button type="submit" name="update" class="btn btn-lg" style="flex:1;">Save Changes</button>
        <a href="donor_home.php" class="btn btn-ghost btn-lg" style="flex:1; justify-content:center;">Cancel</a>
      </div>
    </form>
  </div>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

</body>
</html>
