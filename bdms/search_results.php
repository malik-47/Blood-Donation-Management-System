<?php
require_once __DIR__ . '/config.php';

$bloodgroup = $_SESSION['bloodGroup'] ?? '';
$allowed = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];

if (!in_array($bloodgroup, $allowed)) {
    header("location: acceptor.php");
    exit;
}

$db   = pdo();
$stmt = $db->prepare("SELECT id, donorname, email, contact, blood_group, age FROM donors WHERE blood_group = ?");
$stmt->execute([$bloodgroup]);
$donors = $stmt->fetchAll();
$total  = count($donors);

// Keep session for request_admin fallback
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Search Results — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="index.php" class="nav-brand"><span class="dot"></span> BDMS</a>
  <div class="nav-links">
    <a href="index.php">Home</a>
    <a href="acceptor.php" class="active">Find Blood</a>
    <a href="request_admin.php">Request Blood</a>
  </div>
  <div class="nav-right">
    <a href="donor_login.php" class="btn btn-ghost btn-sm">Donor Login</a>
  </div>
</nav>

<div style="padding: 48px; max-width: 1100px; margin: 0 auto; flex:1;">

  <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:32px; flex-wrap:wrap; gap:16px;">
    <div>
      <div style="font-size:12px; letter-spacing:.1em; text-transform:uppercase; color:var(--muted); margin-bottom:6px;">Search Results</div>
      <h1 style="font-family:var(--font-head); font-size:30px; font-weight:800; color:var(--white); letter-spacing:-0.5px;">
        <?= $total ?> Donor<?= $total !== 1 ? 's' : '' ?> Found
        <span class="badge badge-blood" style="font-size:18px; margin-left:10px;"><?= h($bloodgroup) ?></span>
      </h1>
    </div>
    <div style="display:flex; gap:10px;">
      <a href="acceptor.php" class="btn btn-ghost btn-sm">← Search Again</a>
      <a href="request_admin.php" class="btn btn-sm">Request Admin</a>
    </div>
  </div>

  <?php
require_once __DIR__ . '/config.php'; if ($total === 0): ?>
  <div class="empty-state" style="background:var(--surface); border:1px solid var(--border); border-radius:var(--radius-lg); margin-top:24px;">
    <div class="empty-icon">😔</div>
    <h3>No Donors Found for <?= h($bloodgroup) ?></h3>
    <p>No registered donors with this blood group right now. You can request the admin for help.</p>
    <div style="margin-top:24px; display:flex; gap:12px; justify-content:center;">
      <a href="acceptor.php" class="btn btn-ghost">Search Again</a>
      <a href="request_admin.php" class="btn">Request Admin →</a>
    </div>
  </div>
  <?php
require_once __DIR__ . '/config.php'; else: ?>

  <!-- WhatsApp blast notice -->
  <div class="alert alert-success" style="margin-bottom:20px;">
    ✅ <strong><?= $total ?> donor<?= $total !== 1?'s':'' ?> found.</strong> Click "WhatsApp" on any card to message them directly, or use "Message All" to notify every matching donor at once.
  </div>

  <!-- Message all button -->
  <div style="margin-bottom:24px;">
    <button onclick="messageAll()" class="btn btn-whatsapp">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M11.997 2C6.477 2 2 6.477 2 12c0 1.821.487 3.53 1.338 5L2 22l5.132-1.338A9.954 9.954 0 0011.997 22C17.52 22 22 17.523 22 12S17.52 2 11.997 2zm.003 18c-1.66 0-3.204-.453-4.53-1.24L4 20l1.24-3.47A7.955 7.955 0 014 12c0-4.411 3.589-8 8-8s8 3.589 8 8-3.588 8-8 8z"/></svg>
      Message All <?= $total ?> Donors via WhatsApp
    </button>
  </div>

  <div class="results-grid">
    <?php
require_once __DIR__ . '/config.php'; foreach ($donors as $i => $donor):
      // Clean contact for WhatsApp: strip non-digits, ensure country code
      $raw_contact = preg_replace('/\D/', '', $donor['contact']);
      // If starts with 0, assume Pakistan +92
      if (strlen($raw_contact) > 0 && $raw_contact[0] === '0') {
        $wa_number = '92' . substr($raw_contact, 1);
      } else {
        $wa_number = $raw_contact;
      }
      $wa_msg = urlencode("Hello " . $donor['donorname'] . ", I urgently need " . $bloodgroup . " blood. I found your contact on the Blood Donation Management System. Could you please help? Thank you!");
      $wa_url = "https://wa.me/{$wa_number}?text={$wa_msg}";
      $initial = strtoupper(substr($donor['donorname'], 0, 1));
    ?>
    <div class="donor-card" style="animation-delay: <?= $i * 0.07 ?>s;">
      <div class="donor-avatar"><?= h($initial) ?></div>
      <h3><?= h($donor['donorname']) ?></h3>
      <span class="badge badge-blood"><?= h($donor['blood_group']) ?></span>

      <div class="donor-meta">
        <div class="meta-row">
          <span class="icon">✉️</span>
          <span><?= h($donor['email']) ?></span>
        </div>
        <div class="meta-row">
          <span class="icon">📞</span>
          <span><?= h($donor['contact']) ?></span>
        </div>
        <div class="meta-row">
          <span class="icon">🎂</span>
          <span>Age <?= h($donor['age']) ?></span>
        </div>
      </div>

      <div class="card-actions">
        <a href="<?= $wa_url ?>" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm"
           data-name="<?= h($donor['donorname']) ?>"
           data-number="<?= h($wa_number) ?>"
           data-blood="<?= h($donor['blood_group']) ?>"
           style="flex:1; justify-content:center;">
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M11.997 2C6.477 2 2 6.477 2 12c0 1.821.487 3.53 1.338 5L2 22l5.132-1.338A9.954 9.954 0 0011.997 22C17.52 22 22 17.523 22 12S17.52 2 11.997 2zm.003 18c-1.66 0-3.204-.453-4.53-1.24L4 20l1.24-3.47A7.955 7.955 0 014 12c0-4.411 3.589-8 8-8s8 3.589 8 8-3.588 8-8 8z"/></svg>
          WhatsApp
        </a>
        <a href="mailto:<?= h($donor['email']) ?>" class="btn btn-ghost btn-sm" style="flex:1; justify-content:center;">Email</a>
      </div>
    </div>
    <?php
require_once __DIR__ . '/config.php'; endforeach; ?>
  </div>
  <?php
require_once __DIR__ . '/config.php'; endif; ?>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

<script>
// Collect all donor WhatsApp numbers for bulk messaging
const donors = <?= json_encode(array_map(function($d) use ($bloodgroup) {
  $raw = preg_replace('/\D/', '', $d['contact']);
  $num = (strlen($raw) > 0 && $raw[0] === '0') ? '92' . substr($raw, 1) : $raw;
  $msg = urlencode("Hello " . $d['donorname'] . ", I urgently need {$bloodgroup} blood. I found your contact on the Blood Donation Management System. Could you please help? Thank you!");
  return ['name' => $d['donorname'], 'number' => $num, 'msg' => $msg];
}, $donors)) ?>;

let currentIdx = 0;

function messageAll() {
  if (donors.length === 0) return;
  currentIdx = 0;
  openNext();
}

function openNext() {
  if (currentIdx >= donors.length) return;
  const d = donors[currentIdx];
  window.open(`https://wa.me/${d.number}?text=${d.msg}`, '_blank');
  currentIdx++;
  if (currentIdx < donors.length) {
    setTimeout(openNext, 1500); // stagger to avoid popup blockers
  }
}
</script>

</body>
</html>
