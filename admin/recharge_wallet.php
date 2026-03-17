<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db          = getDB();
$search      = trim($_GET['q'] ?? '');
$students    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $amountStr = trim($_POST['amount'] ?? '');

    $s = $db->prepare("SELECT * FROM users WHERE id=? AND role='STUDENT' AND is_blocked=0");
    $s->execute([$studentId]);
    $student = $s->fetch();

    if (!$student) {
        setFlash('error', 'Student not found.');
    } elseif (!is_numeric($amountStr) || (float)$amountStr <= 0) {
        setFlash('error', 'Enter a valid amount greater than 0.');
    } else {
        $amount      = (float)$amountStr;
        $prevBalance = getWalletBalance($studentId);
        $newBalance  = $prevBalance + $amount;
        $db->prepare("INSERT INTO wallet (user_id, balance, amount, transaction_type) VALUES (?,?,?,'CREDIT')")->execute([$studentId, $newBalance, $amount]);
        setFlash('success', "₹" . number_format($amount, 0) . " credited to " . $student['name'] . ". New balance: ₹" . number_format($newBalance, 0));
    }
    redirect('admin/recharge_wallet.php' . ($search ? '?q=' . urlencode($search) : ''));
}

if ($search) {
    $stmt = $db->prepare("SELECT * FROM users WHERE role='STUDENT' AND is_blocked=0 AND (name LIKE ? OR admission_number LIKE ?) ORDER BY name");
    $like = "%$search%";
    $stmt->execute([$like, $like]);
    $students = $stmt->fetchAll();
    foreach ($students as &$s) {
        $s['balance'] = getWalletBalance($s['id']);
    }
    unset($s);
}

$activeNav = 'recharge';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Recharge Wallet — CampusEats Admin</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Recharge Wallet</div><div class="topbar-breadcrumb">CampusEats › Admin › Wallet Recharge</div></div>
    </div>
  </div>
  <div class="content">
    <?= renderFlash() ?>
    <div class="page-title" style="margin-bottom:1.2rem;">Recharge Student Wallet</div>

    <form method="GET" class="search-bar">
      <input class="search-input" type="text" name="q" placeholder="Search student by name or admission number…" value="<?= e($search) ?>"/>
      <button type="submit" class="btn-primary">Search</button>
      <?php if ($search): ?><a href="recharge_wallet.php" class="btn-secondary">Clear</a><?php endif; ?>
    </form>

    <?php if ($students !== null): ?>
      <?php if (empty($students)): ?>
        <div class="no-data">No students found for "<?= e($search) ?>".</div>
      <?php else: ?>
        <div class="table-card">
          <table class="data-table">
            <thead><tr><th>Name</th><th>Admission No.</th><th>Current Balance</th><th>Recharge</th></tr></thead>
            <tbody>
            <?php foreach ($students as $s): ?>
              <tr>
                <td style="font-weight:500;"><?= e($s['name']) ?></td>
                <td style="font-size:0.82rem;color:var(--muted);"><?= e($s['admission_number'] ?? '—') ?></td>
                <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent);">₹<?= number_format($s['balance'], 2) ?></td>
                <td>
                  <form method="POST" style="display:flex;gap:8px;align-items:center;">
                    <input type="hidden" name="student_id" value="<?= $s['id'] ?>"/>
                    <input class="form-input" style="width:120px;padding:0.4rem 0.7rem;" type="number" name="amount" placeholder="Amount" min="1" step="0.01" required/>
                    <button type="submit" class="btn-primary" style="font-size:0.77rem;padding:0.4rem 0.9rem;">Credit</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <div style="text-align:center;padding:4rem 2rem;color:var(--muted);">
        <div style="font-size:3rem;opacity:0.2;margin-bottom:1rem;">◎</div>
        <div style="font-size:0.875rem;">Search for a student above to recharge their wallet.</div>
      </div>
    <?php endif; ?>
  </div>
</div>
</div>
</body>
</html>
