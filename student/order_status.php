<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();

$db       = getDB();
$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$today    = date('Y-m-d');

$stmt = $db->prepare("
    SELECT o.id, o.status, o.total_amount, o.ordered_at, o.rejected_reason
    FROM orders o
    WHERE o.user_id = ? AND o.date = ?
    ORDER BY o.ordered_at DESC
");
$stmt->execute([$userId, $today]);
$orders = $stmt->fetchAll();

// For each order, get its items
foreach ($orders as &$order) {
    $istmt = $db->prepare("
        SELECT ci.quantity, ci.price, ci.subtotal, i.name AS item_name, c.name AS cat_name
        FROM cart_items ci
        JOIN items i ON ci.item_id = i.id
        JOIN categories c ON i.category_id = c.id
        WHERE ci.order_id = ?
    ");
    $istmt->execute([$order['id']]);
    $order['items'] = $istmt->fetchAll();
}
unset($order);

$cartCount = getCartCount($userId);

$statusSteps = ['PENDING','CONFIRMED','PREPARING','READY','COMPLETED'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Order Status — CampusEats</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
  <style>
    .stepper { display: flex; align-items: center; gap: 0; margin: 1rem 0; }
    .step { display: flex; flex-direction: column; align-items: center; flex: 1; }
    .step-circle { width: 32px; height: 32px; border-radius: 50%; border: 2px solid var(--border); background: var(--bg2); display: grid; place-items: center; font-size: 0.7rem; font-weight: 700; color: var(--muted); transition: all 0.3s; }
    .step.done .step-circle { background: var(--success); border-color: var(--success); color: #fff; }
    .step.current .step-circle { background: var(--accent); border-color: var(--accent); color: #fff; animation: pulse 1.5s infinite; }
    .step-label { font-size: 0.62rem; color: var(--muted); margin-top: 4px; text-align: center; white-space: nowrap; }
    .step.done .step-label, .step.current .step-label { color: var(--text); font-weight: 600; }
    .step-line { flex: 1; height: 2px; background: var(--border); margin: 0 4px; margin-bottom: 16px; transition: background 0.3s; }
    .step-line.done { background: var(--success); }
    .page-wrap { max-width: 800px; margin: 2rem auto; padding: 0 2rem; }
  </style>
</head>
<body>
<header class="site-header">
  <a href="dashboard.php" class="logo"><div class="logo-mark">🍽</div><div class="logo-text">Campus<span>Eats</span></div></a>
  <nav class="header-nav">
    <a href="dashboard.php" class="nav-link">Menu</a>
    <a href="order_status.php" class="nav-link active">Order Status</a>
    <a href="orders.php" class="nav-link">Orders</a>
    <a href="wallet.php" class="nav-link">Wallet</a>
  </nav>
  <div class="header-right">
    <div class="user-chip">
      <div class="user-avatar"><?= strtoupper(mb_substr($userName, 0, 1)) ?></div>
      <span class="user-name"><?= e($userName) ?></span>
    </div>
    <a href="cart.php" class="cart-btn">🛒<span class="cart-count <?= $cartCount === 0 ? 'hidden' : '' ?>"><?= $cartCount ?></span></a>
    <a href="../logout.php" class="btn-logout">Logout</a>
  </div>
</header>

<div class="page-wrap">
  <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.4rem;margin-bottom:1.5rem;">Today's Orders</div>

  <?php if (empty($orders)): ?>
    <div class="no-menu"><div class="no-menu-icon">📋</div><div class="no-menu-title">No orders today</div><div class="no-menu-sub"><a href="dashboard.php" style="color:var(--accent);text-decoration:none;">Browse menu →</a></div></div>
  <?php else: ?>
    <?php foreach ($orders as $order): ?>
    <?php
      $st = $order['status'];
      $isRejCan = in_array($st, ['REJECTED','CANCELLED']);
      $currentIdx = array_search($st, $statusSteps);
    ?>
    <div class="order-card">
      <div class="order-header">
        <div>
          <div class="order-id">Order #<?= $order['id'] ?></div>
          <div style="font-size:0.75rem;color:var(--muted);"><?= date('h:i A', strtotime($order['ordered_at'])) ?></div>
        </div>
        <span class="badge badge-<?= strtolower($st) ?>"><?= $st ?></span>
      </div>

      <?php if (!$isRejCan): ?>
      <!-- Stepper -->
      <div class="stepper">
        <?php foreach ($statusSteps as $idx => $step): ?>
          <?php
            if ($currentIdx !== false) {
              $cls = $idx < $currentIdx ? 'done' : ($idx === $currentIdx ? 'current' : '');
            } else { $cls = ''; }
          ?>
          <div class="step <?= $cls ?>">
            <div class="step-circle"><?= $idx < $currentIdx ? '✓' : ($idx + 1) ?></div>
            <div class="step-label"><?= $step === 'CONFIRMED' ? 'Accepted' : ucfirst(strtolower($step)) ?></div>
          </div>
          <?php if ($idx < count($statusSteps) - 1): ?>
            <div class="step-line <?= $idx < $currentIdx ? 'done' : '' ?>"></div>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($order['rejected_reason']): ?>
        <div class="flash flash-error">Reason: <?= e($order['rejected_reason']) ?></div>
      <?php endif; ?>

      <div style="border-top:1px solid var(--border);padding-top:0.8rem;margin-top:0.8rem;">
        <?php foreach ($order['items'] as $it): ?>
          <div style="display:flex;justify-content:space-between;font-size:0.82rem;padding:0.2rem 0;">
            <span><?= (int)$it['quantity'] ?>× <?= e($it['item_name']) ?></span>
            <span style="color:var(--muted);">₹<?= number_format($it['subtotal'], 2) ?></span>
          </div>
        <?php endforeach; ?>
        <div style="display:flex;justify-content:space-between;font-family:'Syne',sans-serif;font-weight:700;margin-top:0.5rem;padding-top:0.5rem;border-top:1px solid var(--border);">
          <span>Total</span>
          <span>₹<?= number_format($order['total_amount'], 2) ?></span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<script>
// Auto-refresh every 30 seconds for live status
setTimeout(() => location.reload(), 30000);
</script>
</body>
</html>
