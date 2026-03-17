<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db     = getDB();
$search = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action']     ?? '';
    $studentId = (int)($_POST['student_id'] ?? 0);

    if ($action === 'delete') {
        $s = $db->prepare("SELECT name FROM users WHERE id=? AND role='STUDENT'");
        $s->execute([$studentId]);
        $s = $s->fetch();
        if ($s) { $db->prepare("DELETE FROM users WHERE id=?")->execute([$studentId]); setFlash('success', "Student \"" . $s['name'] . "\" removed."); }
    } elseif ($action === 'toggle_block') {
        $s = $db->prepare("SELECT name, is_blocked FROM users WHERE id=? AND role='STUDENT'");
        $s->execute([$studentId]);
        $s = $s->fetch();
        if ($s) {
            $newBlocked = $s['is_blocked'] ? 0 : 1;
            $db->prepare("UPDATE users SET is_blocked=? WHERE id=?")->execute([$newBlocked, $studentId]);
            setFlash('success', "\"" . $s['name'] . "\" " . ($newBlocked ? 'blocked' : 'unblocked') . ".");
        }
    }
    redirect('admin/students.php' . ($search ? '?q=' . urlencode($search) : ''));
}

$base = "SELECT * FROM users WHERE role='STUDENT'";
if ($search) {
    $stmt = $db->prepare("$base AND (name LIKE ? OR admission_number LIKE ? OR email LIKE ?) ORDER BY created_at DESC");
    $like = "%$search%";
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $db->query("$base ORDER BY created_at DESC");
}
$students  = $stmt->fetchAll();
$activeNav = 'students';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Students — CampusEats Admin</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Students</div><div class="topbar-breadcrumb">CampusEats › Admin › Students</div></div>
    </div>
  </div>
  <div class="content">
    <?= renderFlash() ?>
    <div class="page-head">
      <div class="page-title">Manage Students</div>
      <span style="font-size:0.82rem;color:var(--muted);"><?= count($students) ?> student<?= count($students)!==1?'s':'' ?></span>
    </div>
    <form method="GET" class="search-bar">
      <input class="search-input" type="text" name="q" placeholder="Search by name, admission no. or email…" value="<?= e($search) ?>"/>
      <button type="submit" class="btn-primary">Search</button>
      <?php if ($search): ?><a href="students.php" class="btn-secondary">Clear</a><?php endif; ?>
    </form>
    <div class="table-card">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Admission No.</th><th>Email</th><th>Wallet</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="6" class="no-data">No students found.</td></tr>
        <?php else: ?>
        <?php foreach ($students as $s): ?>
          <tr>
            <td style="font-weight:500;"><?= e($s['name']) ?></td>
            <td style="font-size:0.82rem;color:var(--muted);"><?= e($s['admission_number'] ?? '—') ?></td>
            <td style="font-size:0.82rem;color:var(--muted);"><?= e($s['email']) ?></td>
            <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent);">₹<?= number_format(getWalletBalance($s['id']), 2) ?></td>
            <td><span class="badge <?= $s['is_blocked'] ? 'badge-cancelled' : 'badge-confirmed' ?>"><?= $s['is_blocked'] ? 'Blocked' : 'Active' ?></span></td>
            <td style="display:flex;gap:5px;flex-wrap:wrap;">
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action"     value="toggle_block"/>
                <input type="hidden" name="student_id" value="<?= $s['id'] ?>"/>
                <button type="submit" class="btn-secondary" style="font-size:0.72rem;padding:0.25rem 0.6rem;"><?= $s['is_blocked'] ? 'Unblock' : 'Block' ?></button>
              </form>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this student?')">
                <input type="hidden" name="action"     value="delete"/>
                <input type="hidden" name="student_id" value="<?= $s['id'] ?>"/>
                <button type="submit" class="btn-danger" style="font-size:0.72rem;padding:0.25rem 0.6rem;">Delete</button>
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
</body>
</html>
