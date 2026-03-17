<?php
// Admin sidebar partial — include with: require ADMIN_SB;
// $activeNav must be set before including
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🍽</div>
    <div class="brand-text">Campus<span>Eats</span></div>
  </div>
  <div class="admin-pill">
    <div class="admin-avatar"><?= strtoupper(mb_substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?></div>
    <div class="admin-info">
      <div class="admin-name"><?= e($_SESSION['user_name'] ?? '') ?></div>
      <div class="admin-role"><?= e($_SESSION['role'] ?? '') ?></div>
    </div>
  </div>
  <nav>
    <div class="nav-section">
      <div class="nav-label">Overview</div>
      <a href="dashboard.php" class="nav-item <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>"><span class="nav-icon">⊞</span> Dashboard</a>
    </div>
    <div class="nav-section">
      <div class="nav-label">User Management</div>
      <a href="staff.php"    class="nav-item <?= ($activeNav ?? '') === 'staff'    ? 'active' : '' ?>"><span class="nav-icon">👤</span> Staff</a>
      <a href="students.php" class="nav-item <?= ($activeNav ?? '') === 'students' ? 'active' : '' ?>"><span class="nav-icon">🎓</span> Students</a>
    </div>
    <div class="nav-section">
      <div class="nav-label">Menu Management</div>
      <a href="categories.php"  class="nav-item <?= ($activeNav ?? '') === 'categories'  ? 'active' : '' ?>"><span class="nav-icon">◈</span> Categories</a>
      <a href="items.php"       class="nav-item <?= ($activeNav ?? '') === 'items'       ? 'active' : '' ?>"><span class="nav-icon">▤</span> Items</a>
      <a href="prepare_menu.php" class="nav-item <?= ($activeNav ?? '') === 'menu'        ? 'active' : '' ?>"><span class="nav-icon">✦</span> Prepare Menu</a>
    </div>
    <div class="nav-section">
      <div class="nav-label">Wallet &amp; Finance</div>
      <a href="recharge_wallet.php" class="nav-item <?= ($activeNav ?? '') === 'recharge' ? 'active' : '' ?>"><span class="nav-icon">◎</span> Recharge Wallet</a>
      <a href="transactions.php"   class="nav-item <?= ($activeNav ?? '') === 'transactions' ? 'active' : '' ?>"><span class="nav-icon">↕</span> Transactions</a>
      <a href="revenue.php"        class="nav-item <?= ($activeNav ?? '') === 'revenue'   ? 'active' : '' ?>"><span class="nav-icon">◉</span> Revenue</a>
    </div>
    <div class="nav-section">
      <div class="nav-label">Orders</div>
      <a href="orders.php" class="nav-item <?= ($activeNav ?? '') === 'orders' ? 'active' : '' ?>"><span class="nav-icon">≡</span> Order History</a>
    </div>
  </nav>
  <div class="sidebar-footer">
    <a href="../logout.php" class="logout-btn"><span>⇤</span> Logout</a>
  </div>
</aside>
