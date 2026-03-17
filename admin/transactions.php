<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db          = getDB();
$search      = trim($_GET['q']          ?? '');
$studentId   = (int)($_GET['student_id'] ?? 0);
$selectedDate = trim($_GET['date']       ?? '');

$students     = null;
$student      = null;
$transactions = null;

if ($search) {
    $stmt = $db->prepare("SELECT id, name, admission_number FROM users WHERE role='STUDENT' AND (name LIKE ? OR admission_number LIKE ?)");
    $like = "%$search%";
    $stmt->execute([$like, $like]);
    $students = $stmt->fetchAll();
}

if ($studentId) {
    $s = $db->prepare("SELECT id, name, admission_number FROM users WHERE id=? AND role='STUDENT'");
    $s->execute([$studentId]);
    $student = $s->fetch();

    if ($student) {
        $base = "SELECT w.*, o.id AS oid FROM wallet w LEFT JOIN orders o ON w.order_id=o.id WHERE w.user_id=?";
        if ($selectedDate) {
            $t = $db->prepare("$base AND w.date=? ORDER BY w.date DESC, w.time DESC");
            $t->execute([$studentId, $selectedDate]);
        } else {
            $t = $db->prepare("$base ORDER BY w.date DESC, w.time DESC");
            $t->execute([$studentId]);
        }
        $transactions = $t->fetchAll();
    }
}

$activeNav = 'transactions';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Transaction History — CampusEats Admin</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Transaction History</div><div class="topbar-breadcrumb">CampusEats › Admin › Transactions</div></div>
    </div>
  </div>
  <div class="content">
    <?= renderFlash() ?>
    <div class="page-title" style="margin-bottom:1.2rem;">Transaction History</div>

    <!-- Search -->
    <form method="GET" class="search-bar">
      <input class="search-input" type="text" name="q" placeholder="Search student…" value="<?= e($search) ?>"/>
      <?php if ($studentId): ?><input type="hidden" name="student_id" value="<?= $studentId ?>"/><?php endif; ?>
      <button type="submit" class="btn-primary">Search</button>
    </form>

    <?php if ($students !== null && !$student): ?>
    <div class="table-card" style="margin-bottom:1rem;">
      <?php if (empty($students)): ?>
        <div class="no-data">No students found.</div>
      <?php else: ?>
        <?php foreach ($students as $s): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:0.65rem 0;border-bottom:1px solid var(--border);">
            <div>
              <div style="font-weight:500;"><?= e($s['name']) ?></div>
              <div style="font-size:0.72rem;color:var(--muted);"><?= e($s['admission_number'] ?? '') ?></div>
            </div>
            <a href="?q=<?= urlencode($search) ?>&student_id=<?= $s['id'] ?>" class="btn-secondary" style="font-size:0.77rem;padding:0.3rem 0.8rem;">View →</a>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($student): ?>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:0.5rem;">
      <div>
        <div style="font-weight:700;font-family:'Syne',sans-serif;"><?= e($student['name']) ?></div>
        <div style="font-size:0.75rem;color:var(--muted);"><?= e($student['admission_number'] ?? '') ?></div>
      </div>
      <form method="GET" style="display:flex;gap:8px;align-items:center;">
        <input type="hidden" name="q"          value="<?= e($search) ?>"/>
        <input type="hidden" name="student_id" value="<?= $studentId ?>"/>
        <input class="form-input" type="date" name="date" value="<?= e($selectedDate) ?>" style="width:auto;"/>
        <button type="submit" class="btn-secondary" style="font-size:0.78rem;">Filter</button>
        <?php if ($selectedDate): ?><a href="?student_id=<?= $studentId ?>&q=<?= urlencode($search) ?>" class="btn-secondary" style="font-size:0.78rem;">Clear</a><?php endif; ?>
      </form>
    </div>

    <div class="table-card">
      <?php if (empty($transactions)): ?>
        <div class="no-data">No transactions<?= $selectedDate ? " on $selectedDate" : '' ?>.</div>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>Date &amp; Time</th><th>Type</th><th>Amount</th><th>Balance After</th><th>Order</th></tr></thead>
          <tbody>
          <?php foreach ($transactions as $t): ?>
            <tr>
              <td style="font-size:0.8rem;"><?= e($t['date']) ?> <?= e($t['time']) ?></td>
              <td><span class="badge badge-<?= strtolower($t['transaction_type']) ?>"><?= $t['transaction_type'] ?></span></td>
              <td style="font-family:'Syne',sans-serif;font-weight:700;">
                <?= $t['transaction_type']==='DEBIT' ? '-' : '+' ?>₹<?= number_format($t['amount'],2) ?>
              </td>
              <td>₹<?= number_format($t['balance'],2) ?></td>
              <td style="font-size:0.78rem;color:var(--muted);"><?= $t['oid'] ? '#'.$t['oid'] : '—' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
</div>
</body>
</html>
