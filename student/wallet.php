<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();

$db       = getDB();
$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$balance  = getWalletBalance($userId);

$stmt = $db->prepare("SELECT * FROM wallet WHERE user_id = ? ORDER BY date DESC, time DESC");
$stmt->execute([$userId]);
$transactions = $stmt->fetchAll();

$cartCount = getCartCount($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Wallet — CampusEats</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body>
<header class="site-header">
  <a href="dashboard.php" class="logo"><div class="logo-mark">🍽</div><div class="logo-text">Campus<span>Eats</span></div></a>
  <nav class="header-nav">
    <a href="dashboard.php" class="nav-link">Menu</a>
    <a href="order_status.php" class="nav-link">Order Status</a>
    <a href="orders.php" class="nav-link">Orders</a>
    <a href="wallet.php" class="nav-link active">Wallet</a>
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
<div style="max-width:700px;margin:2rem auto;padding:0 2rem;">
  <div class="wallet-balance-card">
    <div class="wallet-balance-label">Wallet Balance</div>
    <div class="wallet-balance-amount">₹<?= number_format($balance, 2) ?></div>
    <div style="font-size:0.78rem;color:rgba(255,255,255,0.4);margin-top:0.5rem;">Contact admin to recharge</div>
  </div>

  <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1rem;margin-bottom:1rem;">Transaction History</div>
  <?php if (empty($transactions)): ?>
    <div class="no-data">No transactions yet.</div>
  <?php else: ?>
  <div class="table-card">
    <table class="data-table">
      <thead><tr>
        <th>Date</th><th>Type</th><th>Amount</th><th>Balance After</th>
      </tr></thead>
      <tbody>
      <?php foreach ($transactions as $t): ?>
        <tr>
          <td style="font-size:0.82rem;"><?= e($t['date']) ?> <?= e($t['time']) ?></td>
          <td><span class="badge badge-<?= strtolower($t['transaction_type']) ?>"><?= $t['transaction_type'] ?></span></td>
          <td style="font-family:'Syne',sans-serif;font-weight:700;">
            <?= $t['transaction_type'] === 'DEBIT' ? '-' : '+' ?>₹<?= number_format($t['amount'], 2) ?>
          </td>
          <td style="font-size:0.875rem;">₹<?= number_format($t['balance'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
