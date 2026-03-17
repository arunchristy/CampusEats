<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();

$db       = getDB();
$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'];

$stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY ordered_at DESC");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

foreach ($orders as &$order) {
    $istmt = $db->prepare("SELECT ci.quantity, ci.subtotal, i.name AS item_name FROM cart_items ci JOIN items i ON ci.item_id = i.id WHERE ci.order_id = ?");
    $istmt->execute([$order['id']]);
    $order['items'] = $istmt->fetchAll();
}
unset($order);

$cartCount = getCartCount($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Orders — CampusEats</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body>
<header class="site-header">
  <a href="dashboard.php" class="logo"><div class="logo-mark">🍽</div><div class="logo-text">Campus<span>Eats</span></div></a>
  <nav class="header-nav">
    <a href="dashboard.php" class="nav-link">Menu</a>
    <a href="order_status.php" class="nav-link">Order Status</a>
    <a href="orders.php" class="nav-link active">Orders</a>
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
<div style="max-width:800px;margin:2rem auto;padding:0 2rem;">
  <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.4rem;margin-bottom:1.5rem;">Order History</div>
  <?php if (empty($orders)): ?>
    <div class="no-menu"><div class="no-menu-icon">📋</div><div class="no-menu-title">No orders yet</div><div class="no-menu-sub"><a href="dashboard.php" style="color:var(--accent);text-decoration:none;">Browse menu →</a></div></div>
  <?php else: ?>
    <?php foreach ($orders as $order): ?>
    <div class="order-card" style="margin-bottom:1rem;">
      <div class="order-header">
        <div>
          <div class="order-id">Order #<?= $order['id'] ?></div>
          <div style="font-size:0.75rem;color:var(--muted);"><?= date('d M Y, h:i A', strtotime($order['ordered_at'])) ?></div>
        </div>
        <span class="badge badge-<?= strtolower($order['status']) ?>"><?= $order['status'] ?></span>
      </div>
      <?php foreach ($order['items'] as $it): ?>
        <div style="font-size:0.82rem;color:var(--muted);margin-bottom:2px;"><?= (int)$it['quantity'] ?>× <?= e($it['item_name']) ?> — ₹<?= number_format($it['subtotal'],2) ?></div>
      <?php endforeach; ?>
      <div style="margin-top:0.8rem;display:flex;justify-content:space-between;font-family:'Syne',sans-serif;font-weight:700;font-size:0.95rem;padding-top:0.7rem;border-top:1px solid var(--border);">
        <span>Total</span><span>₹<?= number_format($order['total_amount'],2) ?></span>
      </div>
      <?php if ($order['rejected_reason']): ?>
        <div style="font-size:0.78rem;color:#ff5c5c;margin-top:0.5rem;">Reason: <?= e($order['rejected_reason']) ?></div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
</body>
</html>
