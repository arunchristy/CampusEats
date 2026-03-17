<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();

$db        = getDB();
$userId    = (int)$_SESSION['user_id'];
$today     = date('Y-m-d');
$cartId    = getOrCreateCart($userId);
$userName  = $_SESSION['user_name'];

// Handle remove
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item_id'])) {
    $cid = (int)$_POST['remove_item_id'];
    $db->prepare("DELETE FROM cart_items WHERE id = ? AND cart_id = ? AND order_id IS NULL")->execute([$cid, $cartId]);
    redirect('student/cart.php');
}

// Handle place order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $stmtItems = $db->prepare("SELECT ci.*, i.name AS item_name FROM cart_items ci JOIN items i ON ci.item_id = i.id WHERE ci.cart_id = ? AND ci.order_id IS NULL");
    $stmtItems->execute([$cartId]);
    $cartItems = $stmtItems->fetchAll();

    if (empty($cartItems)) {
        setFlash('error', 'Your cart is empty.');
        redirect('student/cart.php');
    }

    $grandTotal = array_sum(array_column($cartItems, 'subtotal'));
    $balance    = getWalletBalance($userId);

    // Check all items still in today menu
    $unavailable = [];
    foreach ($cartItems as $ci) {
        $chk = $db->prepare("SELECT id FROM menu WHERE item_id = ? AND date_added = ? AND status = 'AVAILABLE'");
        $chk->execute([$ci['item_id'], $today]);
        if (!$chk->fetch()) $unavailable[] = $ci['item_name'];
    }
    if ($unavailable) {
        setFlash('error', 'Some items are not in today\'s menu: ' . implode(', ', $unavailable) . '. Please remove them.');
        redirect('student/cart.php');
    }

    if ($balance < $grandTotal) {
        setFlash('error', sprintf('Insufficient wallet balance. Balance: ₹%.2f, Order total: ₹%.2f', $balance, $grandTotal));
        redirect('student/cart.php');
    }

    // Place order atomically
    $db->beginTransaction();
    try {
        $db->prepare("INSERT INTO orders (user_id, total_amount, status, date) VALUES (?,?,'PENDING',?)")->execute([$userId, $grandTotal, $today]);
        $orderId = (int)$db->lastInsertId();
        // Link cart items to order
        $db->prepare("UPDATE cart_items SET order_id = ? WHERE cart_id = ? AND order_id IS NULL")->execute([$orderId, $cartId]);
        // Deduct wallet
        $newBalance = $balance - $grandTotal;
        $db->prepare("INSERT INTO wallet (user_id, balance, amount, transaction_type, order_id) VALUES (?,?,?,'DEBIT',?)")->execute([$userId, $newBalance, $grandTotal, $orderId]);
        $db->commit();
        setFlash('success', "Order #$orderId placed! ₹" . number_format($grandTotal, 2) . " deducted from wallet.");
        redirect('student/orders.php');
    } catch (Exception $e) {
        $db->rollBack();
        setFlash('error', 'Order failed. Please try again.');
        redirect('student/cart.php');
    }
}

// Fetch cart items
$stmt = $db->prepare("
    SELECT ci.id, ci.item_id, ci.price, ci.quantity, ci.subtotal,
           i.name AS item_name, i.image, c.name AS category_name
    FROM cart_items ci
    JOIN items i ON ci.item_id = i.id
    JOIN categories c ON i.category_id = c.id
    WHERE ci.cart_id = ? AND ci.order_id IS NULL
");
$stmt->execute([$cartId]);
$cartItems = $stmt->fetchAll();

$grandTotal = array_sum(array_column($cartItems, 'subtotal'));
$balance    = getWalletBalance($userId);
$cartCount  = count($cartItems);

// Flag unavailable items
foreach ($cartItems as &$ci) {
    $chk = $db->prepare("SELECT id FROM menu WHERE item_id = ? AND date_added = ? AND status = 'AVAILABLE'");
    $chk->execute([$ci['item_id'], $today]);
    $ci['available'] = (bool)$chk->fetch();
}
unset($ci);
$hasUnavailable = count(array_filter($cartItems, fn($c) => !$c['available'])) > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Cart — CampusEats</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body>
<header class="site-header">
  <a href="dashboard.php" class="logo">
    <div class="logo-mark">🍽</div>
    <div class="logo-text">Campus<span>Eats</span></div>
  </a>
  <nav class="header-nav">
    <a href="dashboard.php" class="nav-link">Menu</a>
    <a href="order_status.php" class="nav-link">Order Status</a>
    <a href="orders.php" class="nav-link">Orders</a>
    <a href="wallet.php" class="nav-link">Wallet</a>
  </nav>
  <div class="header-right">
    <div class="user-chip">
      <div class="user-avatar"><?= strtoupper(mb_substr($userName, 0, 1)) ?></div>
      <span class="user-name"><?= e($userName) ?></span>
    </div>
    <a href="cart.php" class="cart-btn">
      🛒
      <span class="cart-count <?= $cartCount === 0 ? 'hidden' : '' ?>"><?= $cartCount ?></span>
    </a>
    <a href="../logout.php" class="btn-logout">Logout</a>
  </div>
</header>

<div style="max-width:1000px;margin:2rem auto;padding:0 2rem;">
  <?= renderFlash() ?>
  <div style="margin-bottom:1.5rem;">
    <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.5rem;margin-bottom:0.3rem;">Your Cart 🛒</div>
    <div style="font-size:0.85rem;color:var(--muted);"><?= $cartCount ?> item<?= $cartCount !== 1 ? 's' : '' ?> in cart</div>
  </div>

  <?php if ($hasUnavailable): ?>
    <div class="flash flash-error">⚠ Some items are no longer available in today's menu. Please remove them before placing your order.</div>
  <?php endif; ?>

  <?php if (empty($cartItems)): ?>
    <div class="no-menu"><div class="no-menu-icon">🛒</div><div class="no-menu-title">Cart is empty</div><div class="no-menu-sub"><a href="dashboard.php" style="color:var(--accent);text-decoration:none;">Browse today's menu →</a></div></div>
  <?php else: ?>
  <div style="display:grid;grid-template-columns:1fr 320px;gap:1.5rem;align-items:start;">
    <div class="table-card">
      <table class="cart-table">
        <thead><tr>
          <th>Item</th><th>Price</th><th>Qty</th><th>Subtotal</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($cartItems as $ci): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:44px;height:44px;border-radius:10px;overflow:hidden;background:var(--bg2);display:grid;place-items:center;font-size:1.2rem;flex-shrink:0;">
                  <?php if ($ci['image']): ?>
                    <img src="../uploads/items/<?= e($ci['image']) ?>" style="width:100%;height:100%;object-fit:cover;" alt=""/>
                  <?php else: ?>🍽<?php endif; ?>
                </div>
                <div>
                  <div style="font-weight:600;font-size:0.875rem;"><?= e($ci['item_name']) ?></div>
                  <div style="font-size:0.72rem;color:var(--muted);"><?= e($ci['category_name']) ?></div>
                  <?php if (!$ci['available']): ?>
                    <span class="badge badge-cancelled" style="margin-top:2px;">Unavailable</span>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td style="font-size:0.875rem;">₹<?= number_format((float)$ci['price'], 2) ?></td>
            <td style="font-size:0.875rem;"><?= $ci['quantity'] ?></td>
            <td style="font-family:'Syne',sans-serif;font-weight:700;">₹<?= number_format((float)$ci['subtotal'], 2) ?></td>
            <td>
              <form method="POST">
                <input type="hidden" name="remove_item_id" value="<?= $ci['id'] ?>"/>
                <button type="submit" class="btn-danger" style="padding:0.3rem 0.65rem;font-size:0.75rem;">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="cart-summary">
      <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1rem;margin-bottom:1.2rem;">Order Summary</div>
      <div class="cart-total-row">
        <span style="color:var(--muted);">Subtotal</span>
        <span>₹<?= number_format((float)$grandTotal, 2) ?></span>
      </div>
      <div class="cart-total-row">
        <span style="color:var(--muted);">Wallet Balance</span>
        <span style="color:<?= $balance >= $grandTotal ? 'var(--success)' : '#ff5c5c' ?>;">₹<?= number_format($balance, 2) ?></span>
      </div>
      <div class="cart-total-row final">
        <span>Total</span>
        <span>₹<?= number_format((float)$grandTotal, 2) ?></span>
      </div>
      <?php if ($balance < $grandTotal): ?>
        <div class="flash flash-error" style="margin:1rem 0 0;">Insufficient balance. Please recharge your wallet.</div>
      <?php elseif ($hasUnavailable): ?>
        <button class="btn-primary" style="width:100%;margin-top:1rem;opacity:0.5;cursor:not-allowed;" disabled>Remove unavailable items first</button>
      <?php else: ?>
        <form method="POST">
          <input type="hidden" name="place_order" value="1"/>
          <button type="submit" class="btn-primary" style="width:100%;margin-top:1rem;justify-content:center;">Place Order →</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
