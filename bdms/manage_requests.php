<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['admin_id'])) {
    header("location: admin_login.php"); exit;
}

$db = pdo();

// Handle status update
if (isset($_POST['update_status'])) {
    $req_id = (int)$_POST['req_id'];
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['pending','fulfilled','rejected'])) {
        $db->prepare("UPDATE requests SET status = ? WHERE id = ?")->execute([$status, $req_id]);
    }
    header("location: manage_requests.php?updated=1"); exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM requests WHERE id = ?")->execute([(int)$_GET['delete']]);
    header("location: manage_requests.php?deleted=1"); exit;
}

// Filters
$filter_status = $_GET['status'] ?? '';
$filter_bg     = $_GET['bg'] ?? '';
$search        = trim($_GET['q'] ?? '');

$where  = [];
$params = [];
if ($filter_status && in_array($filter_status, ['pending','fulfilled','rejected'])) {
    $where[] = "status = ?"; $params[] = $filter_status;
}
if ($filter_bg && in_array($filter_bg, ['A+','A-','B+','B-','AB+','AB-','O+','O-'])) {
    $where[] = "blood_group = ?"; $params[] = $filter_bg;
}
if ($search) {
    $where[] = "(name LIKE ? OR email LIKE ? OR contact LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}

$sql  = "SELECT * FROM requests" . ($where ? " WHERE ".implode(" AND ",$where) : "") . " ORDER BY created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();
$total    = count($requests);

$pending_count = $db->query("SELECT COUNT(*) FROM requests WHERE status='pending'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Requests — BDMS</title>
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
    <a href="manage_donors.php"><span class="icon">🩸</span> Donors</a>
    <a href="manage_requests.php" class="active"><span class="icon">📋</span> Requests
      <?php
require_once __DIR__ . '/config.php'; if ($pending_count > 0): ?>
      <span style="margin-left:auto; background:var(--red); color:white; font-size:10px; padding:2px 7px; border-radius:100px;"><?= $pending_count ?></span>
      <?php
require_once __DIR__ . '/config.php'; endif; ?>
    </a>
    <div class="sidebar-label">Account</div>
    <a href="admin_register.php"><span class="icon">➕</span> Add Admin</a>
    <a href="logout.php"><span class="icon">🚪</span> Logout</a>
  </aside>

  <main class="dashboard-main">
    <div class="page-header">
      <h1>Blood Requests</h1>
      <p><?= $total ?> request<?= $total!==1?'s':'' ?> found<?= $search||$filter_status||$filter_bg?' (filtered)':'' ?></p>
    </div>

    <?php
require_once __DIR__ . '/config.php'; if (isset($_GET['updated'])): ?>
    <div class="alert alert-success" style="margin-bottom:20px;">✅ Request status updated.</div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>
    <?php
require_once __DIR__ . '/config.php'; if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success" style="margin-bottom:20px;">✅ Request deleted.</div>
    <?php
require_once __DIR__ . '/config.php'; endif; ?>

    <!-- Filter Bar -->
    <form method="GET" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:24px;">
      <div class="search-bar" style="flex:1; min-width:180px; max-width:300px;">
        <span class="search-icon">🔍</span>
        <input type="text" name="q" placeholder="Search name, email…" value="<?= h($search) ?>">
      </div>
      <select name="status" style="width:140px;">
        <option value="">All Statuses</option>
        <option value="pending"   <?= $filter_status==='pending'  ?'selected':'' ?>>Pending</option>
        <option value="fulfilled" <?= $filter_status==='fulfilled'?'selected':'' ?>>Fulfilled</option>
        <option value="rejected"  <?= $filter_status==='rejected' ?'selected':'' ?>>Rejected</option>
      </select>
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
require_once __DIR__ . '/config.php'; if ($search||$filter_status||$filter_bg): ?>
      <a href="manage_requests.php" class="btn btn-ghost btn-sm">Clear</a>
      <?php
require_once __DIR__ . '/config.php'; endif; ?>
    </form>

    <!-- Status Update Modal -->
    <div class="modal-overlay" id="statusModal">
      <div class="modal-box">
        <h3>Update Request Status</h3>
        <p style="margin-bottom:16px;" id="statusModalDesc">Update the status for this request.</p>
        <form method="POST" id="statusForm">
          <input type="hidden" name="req_id" id="statusReqId">
          <input type="hidden" name="update_status" value="1">
          <div class="form-group">
            <label>New Status</label>
            <select name="status" id="statusSelect">
              <option value="pending">⏳ Pending</option>
              <option value="fulfilled">✅ Fulfilled</option>
              <option value="rejected">❌ Rejected</option>
            </select>
          </div>
          <div class="modal-actions">
            <button type="button" onclick="document.getElementById('statusModal').classList.remove('open')" class="btn btn-ghost" style="flex:1;">Cancel</button>
            <button type="submit" class="btn" style="flex:1;">Update Status</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Delete Confirm Modal -->
    <div class="modal-overlay" id="deleteModal">
      <div class="modal-box">
        <h3>Delete Request?</h3>
        <p>This will permanently remove this blood request. This cannot be undone.</p>
        <div class="modal-actions">
          <button onclick="document.getElementById('deleteModal').classList.remove('open')" class="btn btn-ghost" style="flex:1;">Cancel</button>
          <a id="deleteConfirmBtn" href="#" class="btn" style="flex:1; background:var(--red); justify-content:center;">Delete</a>
        </div>
      </div>
    </div>

    <!-- Notify Donors Modal (for a specific request blood group) -->
    <div class="modal-overlay" id="notifyModal">
      <div class="modal-box" style="max-width:480px;">
        <h3>📢 Notify Matching Donors</h3>
        <p id="notifyDesc" style="margin-bottom:14px;">Send WhatsApp messages to all donors with matching blood group.</p>
        <div class="form-group">
          <label>Message</label>
          <textarea id="notifyMsg" style="width:100%; padding:12px 16px; background:var(--surface2); border:1px solid var(--border); border-radius:var(--radius); color:var(--text); font-family:var(--font-body); font-size:14px; min-height:100px; outline:none; resize:vertical;"></textarea>
        </div>
        <div class="modal-actions">
          <button onclick="document.getElementById('notifyModal').classList.remove('open')" class="btn btn-ghost" style="flex:1;">Cancel</button>
          <button onclick="startNotify()" class="btn btn-whatsapp" style="flex:1;">Send WhatsApp</button>
        </div>
      </div>
    </div>

    <?php
require_once __DIR__ . '/config.php'; if (empty($requests)): ?>
    <div class="empty-state" style="background:var(--surface); border:1px solid var(--border); border-radius:var(--radius-lg);">
      <div class="empty-icon">📋</div>
      <h3>No Requests Found</h3>
      <p><?= $search||$filter_status||$filter_bg ? 'No requests match your filters.' : 'No blood requests have been submitted yet.' ?></p>
    </div>
    <?php
require_once __DIR__ . '/config.php'; else: ?>

    <div class="table-card">
      <div class="table-card-header">
        <h2>All Requests</h2>
        <span style="font-size:13px; color:var(--muted);"><?= $total ?> result<?= $total!==1?'s':'' ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Requester</th>
              <th>Blood</th>
              <th>Contact</th>
              <th>Message</th>
              <th>Status</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
require_once __DIR__ . '/config.php'; foreach ($requests as $i => $req):
              $raw = preg_replace('/\D/', '', $req['contact']);
              $wa_num = (strlen($raw)>0 && $raw[0]==='0') ? '92'.substr($raw,1) : $raw;
              $wa_msg = urlencode("Hello ".$req['name'].", this is the BDMS admin. We are following up on your blood request for ".$req['blood_group'].". We may have found a donor for you. Please contact us. Thank you!");
            ?>
            <tr>
              <td style="color:var(--muted); font-size:12px;"><?= $i+1 ?></td>
              <td>
                <div style="font-weight:500; color:var(--white);"><?= h($req['name']) ?></div>
                <div style="font-size:12px; color:var(--muted);"><?= h($req['email']) ?></div>
              </td>
              <td><span class="badge badge-blood"><?= h($req['blood_group']) ?></span></td>
              <td style="font-size:13px;"><?= h($req['contact']) ?></td>
              <td style="max-width:180px;">
                <?php
require_once __DIR__ . '/config.php'; if ($req['message']): ?>
                <span style="font-size:12px; color:var(--muted);" title="<?= h($req['message']) ?>">
                  <?= h(strlen($req['message'])>60 ? substr($req['message'],0,60).'…' : $req['message']) ?>
                </span>
                <?php
require_once __DIR__ . '/config.php'; else: ?>
                <span style="color:var(--muted); font-size:12px;">—</span>
                <?php
require_once __DIR__ . '/config.php'; endif; ?>
              </td>
              <td>
                <span class="badge badge-<?= h($req['status']) ?>"><?= ucfirst(h($req['status'])) ?></span>
              </td>
              <td style="color:var(--muted); font-size:12px; white-space:nowrap;"><?= date('d M Y', strtotime($req['created_at'])) ?></td>
              <td>
                <div style="display:flex; gap:6px; flex-wrap:nowrap;">
                  <!-- WhatsApp to requester -->
                  <a href="https://wa.me/<?= $wa_num ?>?text=<?= $wa_msg ?>"
                     target="_blank" rel="noopener"
                     class="btn btn-whatsapp btn-sm" title="WhatsApp requester">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M11.997 2C6.477 2 2 6.477 2 12c0 1.821.487 3.53 1.338 5L2 22l5.132-1.338A9.954 9.954 0 0011.997 22C17.52 22 22 17.523 22 12S17.52 2 11.997 2zm.003 18c-1.66 0-3.204-.453-4.53-1.24L4 20l1.24-3.47A7.955 7.955 0 014 12c0-4.411 3.589-8 8-8s8 3.589 8 8-3.588 8-8 8z"/></svg>
                  </a>
                  <!-- Notify matching donors -->
                  <button onclick="openNotify('<?= h($req['blood_group']) ?>','<?= h($req['name']) ?>')" class="btn btn-ghost btn-sm" title="Notify matching donors" style="font-size:11px;">🔔 Donors</button>
                  <!-- Update status -->
                  <button onclick="openStatus(<?= $req['id'] ?>,'<?= h($req['status']) ?>','<?= h($req['name']) ?>')" class="btn btn-ghost btn-sm" title="Update status">⚙️</button>
                  <!-- Delete -->
                  <button onclick="confirmDelete(<?= $req['id'] ?>)" class="btn btn-ghost btn-sm" style="color:#FF8A8A; border-color:rgba(200,16,46,0.2);" title="Delete">🗑️</button>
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
// Donors data keyed by blood group for notify feature
const donorsByGroup = <?= json_encode((function() use ($db) {
  $map = [];
  $rows = $db->query("SELECT donorname, blood_group, contact FROM donors")->fetchAll();
  foreach ($rows as $r) {
    $raw = preg_replace('/\D/', '', $r['contact']);
    $num = (strlen($raw)>0 && $raw[0]==='0') ? '92'.substr($raw,1) : $raw;
    $map[$r['blood_group']][] = ['name'=>$r['donorname'], 'number'=>$num];
  }
  return $map;
})()); ?>;

let currentNotifyGroup = '';
let notifyIdx = 0;

function openNotify(bloodGroup, requesterName) {
  currentNotifyGroup = bloodGroup;
  const donors = donorsByGroup[bloodGroup] || [];
  const count  = donors.length;
  document.getElementById('notifyDesc').textContent =
    count > 0
      ? `Send WhatsApp to ${count} donor${count!==1?'s':''} with ${bloodGroup} blood for ${requesterName}'s request.`
      : `No registered donors found for ${bloodGroup}. Cannot send messages.`;
  document.getElementById('notifyMsg').value =
    `Hello [NAME], there is an urgent request for ${bloodGroup} blood from someone in need. As a registered ${bloodGroup} donor, you can help save a life today. Please contact the Blood Donation Management System admin as soon as possible. Thank you! 🩸`;
  if (count > 0) {
    document.getElementById('notifyModal').classList.add('open');
  } else {
    alert(`No ${bloodGroup} donors registered in the system.`);
  }
}

function startNotify() {
  document.getElementById('notifyModal').classList.remove('open');
  const donors = donorsByGroup[currentNotifyGroup] || [];
  const template = document.getElementById('notifyMsg').value;
  notifyIdx = 0;
  sendNotifyNext(donors, template);
}

function sendNotifyNext(donors, template) {
  if (notifyIdx >= donors.length) return;
  const d = donors[notifyIdx];
  const msg = template.replace(/\[NAME\]/g, d.name);
  window.open(`https://wa.me/${d.number}?text=${encodeURIComponent(msg)}`, '_blank');
  notifyIdx++;
  if (notifyIdx < donors.length) setTimeout(() => sendNotifyNext(donors, template), 1600);
}

function openStatus(id, currentStatus, name) {
  document.getElementById('statusReqId').value = id;
  document.getElementById('statusSelect').value = currentStatus;
  document.getElementById('statusModalDesc').textContent = `Update status for request by ${name}.`;
  document.getElementById('statusModal').classList.add('open');
}

function confirmDelete(id) {
  document.getElementById('deleteConfirmBtn').href = 'manage_requests.php?delete=' + id;
  document.getElementById('deleteModal').classList.add('open');
}

document.querySelectorAll('.modal-overlay').forEach(el => {
  el.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('open');
  });
});
</script>

</body>
</html>
