<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['admin_id'])) {
    header("location: admin_login.php"); exit;
}

$db = pdo();

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->prepare("DELETE FROM donors WHERE id = ?")->execute([$id]);
    header("location: manage_donors.php?deleted=1"); exit;
}

// Search/filter
$search = trim($_GET['q'] ?? '');
$filter_bg = $_GET['bg'] ?? '';
$allowed_bg = ['','A+','A-','B+','B-','AB+','AB-','O+','O-'];
if (!in_array($filter_bg, $allowed_bg)) $filter_bg = '';

$where  = [];
$params = [];

if ($search) {
    $where[]  = "(donorname LIKE ? OR email LIKE ? OR contact LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filter_bg) {
    $where[]  = "blood_group = ?";
    $params[] = $filter_bg;
}

$sql = "SELECT * FROM donors" . ($where ? " WHERE " . implode(" AND ", $where) : "") . " ORDER BY created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$donors = $stmt->fetchAll();
$total  = count($donors);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Donors — BDMS</title>
  <link rel="stylesheet" href="main_stylesheet.css">
</head>
<body>

<nav class="topnav">
  <a href="admin_home.php" class="nav-brand"><span class="dot"></span> BDMS Admin</a>
  <div class="nav-right">
    <a href="logout.php" class="btn btn-ghost btn-sm">Logout</a>
  </div>
</nav>

<div class="dashboard-wrap">
  <aside class="sidebar">
    <div class="sidebar-label">Overview</div>
    <a href="admin_home.php"><span class="icon">📊</span> Dashboard</a>
    <div class="sidebar-label">Management</div>
    <a href="manage_donors.php" class="active"><span class="icon">🩸</span> Donors</a>
    <a href="manage_requests.php"><span class="icon">📋</span> Requests</a>
    <div class="sidebar-label">Account</div>
    <a href="admin_register.php"><span class="icon">➕</span> Add Admin</a>
    <a href="logout.php"><span class="icon">🚪</span> Logout</a>
  </aside>

  <main class="dashboard-main">
    <div class="page-header">
      <h1>Manage Donors</h1>
      <p><?= $total ?> donor<?= $total !== 1 ? 's' : '' ?> found<?= $search || $filter_bg ? ' (filtered)' : '' ?></p>
    </div>

    <?php
require_once __DIR__ . '/config.php'; if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success" style="margin-bottom:20px;">✅ Donor deleted successfully.</div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>

    <!-- Filter Bar -->
    <form method="GET" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:24px;">
      <div class="search-bar" style="flex:1; min-width:200px; max-width:360px;">
        <span class="search-icon">🔍</span>
        <input type="text" name="q" placeholder="Search name, email, contact…" value="<?= h($search) ?>">
      </div>
      <select name="bg" style="width:140px;">
        <option value="">All Blood Groups</option>
        <?php
require_once __DIR__ . '/config.php'; foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g): ?>
        <option value="<?= $g ?>" <?= $filter_bg===$g?'selected':'' ?>><?= $g ?></option>
        <?php
require_once __DIR__ . '/config.php'; endforeach; ?>
      </select>
      <button type="submit" class="btn btn-sm">Filter</button>
      <?php
require_once __DIR__ . '/config.php'; if ($search || $filter_bg): ?>
      <a href="manage_donors.php" class="btn btn-ghost btn-sm">Clear</a>
      <?php
require_once __DIR__ . '/config.php'; endif; ?>

      <?php
require_once __DIR__ . '/config.php'; if ($total > 0): ?>
      <button type="button" onclick="notifyAll()" class="btn btn-whatsapp btn-sm" style="margin-left:auto;">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M11.997 2C6.477 2 2 6.477 2 12c0 1.821.487 3.53 1.338 5L2 22l5.132-1.338A9.954 9.954 0 0011.997 22C17.52 22 22 17.523 22 12S17.52 2 11.997 2zm.003 18c-1.66 0-3.204-.453-4.53-1.24L4 20l1.24-3.47A7.955 7.955 0 014 12c0-4.411 3.589-8 8-8s8 3.589 8 8-3.588 8-8 8z"/></svg>
        Notify All via WhatsApp
      </button>
      <?php
require_once __DIR__ . '/config.php'; endif; ?>
    </form>

    <!-- WhatsApp Broadcast Modal -->
    <div class="modal-overlay" id="broadcastModal">
      <div class="modal-box" style="max-width:480px;">
        <h3>📢 WhatsApp Broadcast</h3>
        <p style="margin-bottom:14px;">Customize the message to send to all <?= $total ?> donor<?= $total!==1?'s':'' ?>.</p>
        <div class="form-group">
          <label>Message Template</label>
          <textarea id="broadcastMsg" style="width:100%; padding:12px 16px; background:var(--surface2); border:1px solid var(--border); border-radius:var(--radius); color:var(--text); font-family:var(--font-body); font-size:14px; min-height:100px; outline:none; resize:vertical;">Hello [NAME], this is a message from the Blood Donation Management System. We urgently need [BLOOD_GROUP] blood donors. Your registered blood type matches. Please contact us if you can donate. Thank you for saving lives! 🩸</textarea>
        </div>
        <div class="modal-actions">
          <button onclick="document.getElementById('broadcastModal').classList.remove('open')" class="btn btn-ghost" style="flex:1;">Cancel</button>
          <button onclick="startBroadcast()" class="btn btn-whatsapp" style="flex:1;">Send Messages</button>
        </div>
      </div>
    </div>

    <!-- Delete Confirm Modal -->
    <div class="modal-overlay" id="deleteModal">
      <div class="modal-box">
        <h3>Delete Donor?</h3>
        <p>This will permanently remove this donor from the system. This cannot be undone.</p>
        <div class="modal-actions">
          <button onclick="document.getElementById('deleteModal').classList.remove('open')" class="btn btn-ghost" style="flex:1;">Cancel</button>
          <a id="deleteConfirmBtn" href="#" class="btn" style="flex:1; background:var(--red); justify-content:center;">Delete</a>
        </div>
      </div>
    </div>

    <?php
require_once __DIR__ . '/config.php'; if (empty($donors)): ?>
    <div class="empty-state" style="background:var(--surface); border:1px solid var(--border); border-radius:var(--radius-lg);">
      <div class="empty-icon">🩸</div>
      <h3>No Donors Found</h3>
      <p><?= $search || $filter_bg ? 'No donors match your search criteria.' : 'No donors have registered yet.' ?></p>
    </div>
    <?php
require_once __DIR__ . '/config.php'; else: ?>

    <div class="table-card">
      <div class="table-card-header">
        <h2>All Donors</h2>
        <span style="font-size:13px; color:var(--muted);"><?= $total ?> result<?= $total!==1?'s':'' ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Donor</th>
              <th>Blood</th>
              <th>Contact</th>
              <th>Age</th>
              <th>Joined</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
require_once __DIR__ . '/config.php'; foreach ($donors as $i => $donor):
              $raw = preg_replace('/\D/', '', $donor['contact']);
              $wa_num = (strlen($raw)>0 && $raw[0]==='0') ? '92'.substr($raw,1) : $raw;
            ?>
            <tr>
              <td style="color:var(--muted); font-size:12px;"><?= $i+1 ?></td>
              <td>
                <div style="display:flex; align-items:center; gap:10px;">
                  <div style="width:34px; height:34px; border-radius:50%; background:var(--red-soft); border:1px solid var(--border-red); display:flex; align-items:center; justify-content:center; font-family:var(--font-head); font-size:14px; font-weight:800; color:var(--red); flex-shrink:0;">
                    <?= strtoupper(substr($donor['donorname'],0,1)) ?>
                  </div>
                  <div>
                    <div style="font-weight:500; color:var(--white);"><?= h($donor['donorname']) ?></div>
                    <div style="font-size:12px; color:var(--muted);"><?= h($donor['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="badge badge-blood"><?= h($donor['blood_group']) ?></span></td>
              <td style="font-size:13px;"><?= h($donor['contact']) ?></td>
              <td style="color:var(--muted);"><?= h($donor['age']) ?></td>
              <td style="color:var(--muted); font-size:12px;"><?= date('d M Y', strtotime($donor['created_at'])) ?></td>
              <td>
                <div style="display:flex; gap:6px;">
                  <a href="https://wa.me/<?= $wa_num ?>?text=<?= urlencode("Hello ".$donor['donorname'].", this is the Blood Donation Management System admin. We need your help with a blood donation request. Please get in touch with us. Thank you! 🩸") ?>"
                     target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm" title="WhatsApp">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M11.997 2C6.477 2 2 6.477 2 12c0 1.821.487 3.53 1.338 5L2 22l5.132-1.338A9.954 9.954 0 0011.997 22C17.52 22 22 17.523 22 12S17.52 2 11.997 2zm.003 18c-1.66 0-3.204-.453-4.53-1.24L4 20l1.24-3.47A7.955 7.955 0 014 12c0-4.411 3.589-8 8-8s8 3.589 8 8-3.588 8-8 8z"/></svg>
                  </a>
                  <button onclick="confirmDelete(<?= $donor['id'] ?>)" class="btn btn-ghost btn-sm" style="color:#FF8A8A; border-color:rgba(200,16,46,0.2);" title="Delete">🗑️</button>
                </div>
              </td>
            </tr>
            <?php
require_once __DIR__ . '/config.php'; endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>
  </main>
</div>

<footer class="footer">
  <p>© <?= date('Y') ?> Blood Donation Management System.</p>
</footer>

<script>
const donorsData = <?= json_encode(array_map(function($d) {
  $raw = preg_replace('/\D/', '', $d['contact']);
  $num = (strlen($raw)>0 && $raw[0]==='0') ? '92'.substr($raw,1) : $raw;
  return ['name' => $d['donorname'], 'number' => $num, 'blood_group' => $d['blood_group']];
}, $donors)) ?>;

function confirmDelete(id) {
  document.getElementById('deleteConfirmBtn').href = 'manage_donors.php?delete=' + id;
  document.getElementById('deleteModal').classList.add('open');
}

function notifyAll() {
  document.getElementById('broadcastModal').classList.add('open');
}

let broadcastIdx = 0;

function startBroadcast() {
  document.getElementById('broadcastModal').classList.remove('open');
  const template = document.getElementById('broadcastMsg').value;
  broadcastIdx = 0;
  sendNext(template);
}

function sendNext(template) {
  if (broadcastIdx >= donorsData.length) return;
  const d = donorsData[broadcastIdx];
  const msg = template
    .replace(/\[NAME\]/g, d.name)
    .replace(/\[BLOOD_GROUP\]/g, d.blood_group);
  window.open(`https://wa.me/${d.number}?text=${encodeURIComponent(msg)}`, '_blank');
  broadcastIdx++;
  if (broadcastIdx < donorsData.length) {
    setTimeout(() => sendNext(template), 1600);
  }
}

// Close modals on overlay click
document.querySelectorAll('.modal-overlay').forEach(el => {
  el.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('open');
  });
});
</script>

</body>
</html>
