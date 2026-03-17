<?php
// Staff sidebar partial
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🍽</div>
    <div class="brand-text">Campus<span>Eats</span></div>
  </div>
  <div class="admin-pill">
    <div class="admin-avatar"><?= strtoupper(mb_substr($_SESSION['user_name'] ?? 'S', 0, 1)) ?></div>
    <div class="admin-info">
      <div class="admin-name"><?= e($_SESSION['user_name'] ?? '') ?></div>
      <div class="admin-role">STAFF</div>
    </div>
  </div>
  <nav>
    <div class="nav-section">
      <div class="nav-label">Overview</div>
      <a href="dashboard.php"   class="nav-item <?= ($activeNav ?? '') === 'dashboard'   ? 'active' : '' ?>"><span class="nav-icon">⊞</span> Dashboard</a>
    </div>
    <div class="nav-section">
      <div class="nav-label">Menu</div>
      <a href="prepare_menu.php" class="nav-item <?= ($activeNav ?? '') === 'menu'         ? 'active' : '' ?>"><span class="nav-icon">✦</span> Prepare Menu</a>
    </div>
    <div class="nav-section">
      <div class="nav-label">Orders</div>
      <a href="orders.php"      class="nav-item <?= ($activeNav ?? '') === 'orders'        ? 'active' : '' ?>"><span class="nav-icon">≡</span> Manage Orders</a>
      <a href="order_history.php" class="nav-item <?= ($activeNav ?? '') === 'history'     ? 'active' : '' ?>"><span class="nav-icon">↺</span> Order History</a>
    </div>
  </nav>
  <div class="sidebar-footer">
    <a href="../logout.php" class="logout-btn"><span>⇤</span> Logout</a>
  </div>
</aside>
