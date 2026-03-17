<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action']   ?? '';
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $phone    = trim($_POST['phone']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $staffId  = (int)($_POST['staff_id'] ?? 0);

    if (!$name || !$email) {
        setFlash('error', 'Name and email are required.');
    } elseif ($action === 'add') {
        $exists = $db->prepare("SELECT id FROM users WHERE email=?");
        $exists->execute([$email]);
        if ($exists->fetch()) {
            setFlash('error', "Email \"$email\" is already registered.");
        } elseif (!$password) {
            setFlash('error', 'Password is required when adding staff.');
        } else {
            $db->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?,?,?,?,'STAFF')")->execute([$name,$email,$phone,$password]);
            setFlash('success', "Staff member \"$name\" added.");
        }
    } elseif ($action === 'edit') {
        $dup = $db->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $dup->execute([$email, $staffId]);
        if ($dup->fetch()) {
            setFlash('error', "Email \"$email\" is already in use.");
        } else {
            if ($password) {
                $db->prepare("UPDATE users SET name=?,email=?,phone=?,password=? WHERE id=? AND role='STAFF'")->execute([$name,$email,$phone,$password,$staffId]);
            } else {
                $db->prepare("UPDATE users SET name=?,email=?,phone=? WHERE id=? AND role='STAFF'")->execute([$name,$email,$phone,$staffId]);
            }
            setFlash('success', "\"$name\" updated.");
        }
    } elseif ($action === 'delete') {
        $s = $db->prepare("SELECT name FROM users WHERE id=? AND role='STAFF'");
        $s->execute([$staffId]);
        $s = $s->fetch();
        if ($s) {
            $db->prepare("DELETE FROM users WHERE id=?")->execute([$staffId]);
            setFlash('success', "\"" . $s['name'] . "\" removed.");
        }
    }
    redirect('admin/staff.php');
}

$staffList = $db->query("SELECT * FROM users WHERE role='STAFF' ORDER BY created_at DESC")->fetchAll();
$activeNav = 'staff';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Staff — CampusEats Admin</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Staff Management</div><div class="topbar-breadcrumb">CampusEats › Admin › Staff</div></div>
    </div>
  </div>
  <div class="content">
    <?= renderFlash() ?>
    <div class="page-head">
      <div class="page-title">Staff Members</div>
      <button class="btn-primary" onclick="openAdd()">+ Add Staff</button>
    </div>
    <div class="table-card">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (empty($staffList)): ?>
          <tr><td colspan="5" class="no-data">No staff members yet.</td></tr>
        <?php else: ?>
        <?php foreach ($staffList as $s): ?>
          <tr>
            <td style="font-weight:500;"><?= e($s['name']) ?></td>
            <td style="font-size:0.82rem;color:var(--muted);"><?= e($s['email']) ?></td>
            <td style="font-size:0.82rem;color:var(--muted);"><?= e($s['phone']) ?: '—' ?></td>
            <td style="font-size:0.78rem;color:var(--muted);"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
            <td>
              <button class="btn-secondary" style="font-size:0.77rem;padding:0.3rem 0.8rem;" onclick="openEdit(<?= htmlspecialchars(json_encode($s), ENT_QUOTES) ?>)">Edit</button>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Delete staff member?')">
                <input type="hidden" name="action"   value="delete"/>
                <input type="hidden" name="staff_id" value="<?= $s['id'] ?>"/>
                <button type="submit" class="btn-danger" style="font-size:0.77rem;padding:0.3rem 0.8rem;">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>

<div class="modal-overlay" id="staffModal">
  <div class="modal" style="max-width:480px;">
    <div class="modal-title" id="staffModalTitle">Add Staff Member</div>
    <form method="POST">
      <input type="hidden" name="action"   id="staffAction"  value="add"/>
      <input type="hidden" name="staff_id" id="staffId"      value=""/>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.8rem;">
        <div class="form-group" style="grid-column:span 2;">
          <label class="form-label">Full Name</label>
          <input class="form-input" type="text" name="name" id="staffName" required placeholder="Staff Name"/>
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <input class="form-input" type="email" name="email" id="staffEmail" required placeholder="staff@canteen.com"/>
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input class="form-input" type="tel" name="phone" id="staffPhone" placeholder="+91 9876543210"/>
        </div>
        <div class="form-group" style="grid-column:span 2;">
          <label class="form-label">Password <span id="pwdHint" style="font-size:0.7rem;color:var(--muted);font-weight:normal;">(leave blank to keep existing)</span></label>
          <input class="form-input" type="password" name="password" id="staffPwd" placeholder="••••••••"/>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal()">Cancel</button>
        <button type="submit" class="btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function openAdd() {
  document.getElementById('staffModalTitle').textContent = 'Add Staff Member';
  document.getElementById('staffAction').value = 'add';
  document.getElementById('staffId').value     = '';
  document.getElementById('staffName').value   = '';
  document.getElementById('staffEmail').value  = '';
  document.getElementById('staffPhone').value  = '';
  document.getElementById('staffPwd').value    = '';
  document.getElementById('staffPwd').required = true;
  document.getElementById('pwdHint').style.display = 'none';
  document.getElementById('staffModal').classList.add('show');
}
function openEdit(s) {
  document.getElementById('staffModalTitle').textContent = 'Edit Staff Member';
  document.getElementById('staffAction').value = 'edit';
  document.getElementById('staffId').value     = s.id;
  document.getElementById('staffName').value   = s.name;
  document.getElementById('staffEmail').value  = s.email;
  document.getElementById('staffPhone').value  = s.phone || '';
  document.getElementById('staffPwd').value    = '';
  document.getElementById('staffPwd').required = false;
  document.getElementById('pwdHint').style.display = '';
  document.getElementById('staffModal').classList.add('show');
}
function closeModal() { document.getElementById('staffModal').classList.remove('show'); }
document.getElementById('staffModal').addEventListener('click', e => { if(e.target===e.currentTarget) closeModal(); });
</script>
</body>
</html>
