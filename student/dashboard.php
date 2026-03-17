<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();

$db     = getDB();
$today  = date('Y-m-d');
$userId = (int)$_SESSION['user_id'];

// Fetch today's menu grouped by category
$stmt = $db->prepare("
    SELECT m.id AS menu_id, m.status, i.id AS item_id, i.name, i.description, i.price, i.image,
           c.name AS category_name
    FROM menu m
    JOIN items i ON m.item_id = i.id
    JOIN categories c ON i.category_id = c.id
    WHERE m.date_added = ?
    ORDER BY c.name, i.name
");
$stmt->execute([$today]);
$menuRows = $stmt->fetchAll();

$categories = [];
foreach ($menuRows as $row) {
    $categories[$row['category_name']][] = $row;
}
$hasMenu   = !empty($categories);
$cartCount = getCartCount($userId);

$userName  = $_SESSION['user_name'];
$todayFmt  = date('l, d F Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard — CampusEats</title>
  <meta name="description" content="Browse today's canteen menu and add to cart."/>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body>

<header class="site-header">
  <a href="dashboard.php" class="logo">
    <div class="logo-mark">🍽</div>
    <div class="logo-text">Campus<span>Eats</span></div>
  </a>
  <nav class="header-nav">
    <a href="dashboard.php" class="nav-link active">Menu</a>
    <a href="order_status.php" class="nav-link">Order Status</a>
    <a href="orders.php" class="nav-link">Orders</a>
    <a href="wallet.php" class="nav-link">Wallet</a>
  </nav>
  <div class="header-right">
    <div class="user-chip">
      <div class="user-avatar"><?= strtoupper(mb_substr($userName, 0, 1)) ?></div>
      <span class="user-name"><?= e($userName) ?></span>
    </div>
    <a href="cart.php" class="cart-btn" id="cartBtn">
      🛒
      <span class="cart-count <?= $cartCount === 0 ? 'hidden' : '' ?>" id="cartCount"><?= $cartCount ?></span>
    </a>
    <a href="../logout.php" class="btn-logout">Logout</a>
  </div>
</header>

<div class="hero-strip">
  <div>
    <div class="hero-greeting">Hey, <span><?= e(explode(' ', $userName)[0]) ?></span> 👋</div>
    <div class="hero-sub"><?= $todayFmt ?> &nbsp;·&nbsp; Pre-order your meal below</div>
  </div>
  <?php if ($hasMenu): ?>
    <div class="live-badge"><div class="live-dot"></div> Menu is Live</div>
  <?php endif; ?>
</div>

<div class="toast" id="toast"></div>

<?php echo renderFlash(); ?>

<?php if ($hasMenu): ?>
<div class="filter-bar">
  <button class="filter-pill active" onclick="filterCat('all', this)">All</button>
  <?php foreach (array_keys($categories) as $cat): ?>
    <button class="filter-pill" onclick="filterCat('<?= e(slugify($cat)) ?>', this)"><?= e($cat) ?></button>
  <?php endforeach; ?>
</div>

<?php foreach ($categories as $catName => $entries): $slug = slugify($catName); ?>
<div class="section-divider cat-section" data-cat="<?= e($slug) ?>">
  <div class="section-cat-name"><?= e($catName) ?></div>
  <div class="section-line"></div>
  <div class="section-count"><?= count($entries) ?> item<?= count($entries) !== 1 ? 's' : '' ?></div>
</div>
<div class="menu-section">
  <div class="menu-grid">
    <?php foreach ($entries as $entry): ?>
    <div class="item-card <?= $entry['status'] === 'UNAVAILABLE' ? 'unavailable' : '' ?> cat-item" data-cat="<?= e($slug) ?>">
      <?php if ($entry['status'] === 'UNAVAILABLE'): ?>
        <div class="unavail-badge">Unavailable</div>
      <?php endif; ?>
      <div class="item-img-wrap">
        <?php if ($entry['image']): ?>
          <img src="../uploads/items/<?= e($entry['image']) ?>" alt="<?= e($entry['name']) ?>"/>
        <?php else: ?>🍽<?php endif; ?>
      </div>
      <div class="item-body">
        <div class="item-cat-tag"><?= e($entry['category_name']) ?></div>
        <div class="item-name"><?= e($entry['name']) ?></div>
        <div class="item-desc"><?= e(mb_strimwidth($entry['description'] ?: 'Freshly prepared in our canteen.', 0, 55, '…')) ?></div>
        <div class="item-footer">
          <div class="item-price"><sup>₹</sup><?= number_format((float)$entry['price'], 2) ?></div>
          <?php if ($entry['status'] === 'AVAILABLE'): ?>
            <div class="qty-control" id="qty-<?= $entry['item_id'] ?>" style="display:none;">
              <button class="qty-btn" onclick="changeQty(<?= $entry['item_id'] ?>, -1)">−</button>
              <span class="qty-num" id="qtyNum-<?= $entry['item_id'] ?>">1</span>
              <button class="qty-btn" onclick="changeQty(<?= $entry['item_id'] ?>, 1)">＋</button>
            </div>
            <button class="add-btn" id="addBtn-<?= $entry['item_id'] ?>" onclick="addToCart(<?= $entry['item_id'] ?>, this)">＋</button>
          <?php else: ?>
            <button class="add-btn disabled" disabled>✕</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endforeach; ?>

<?php else: ?>
<div class="no-menu">
  <div class="no-menu-icon">🍳</div>
  <div class="no-menu-title">Menu not ready yet</div>
  <div class="no-menu-sub">Check back soon — today's menu hasn't been prepared yet.</div>
</div>
<?php endif; ?>

<script>
  const cartCountEl = document.getElementById('cartCount');

  function addToCart(itemId, btn) {
    const fd = new FormData();
    fd.append('item_id', itemId);
    fetch('add_to_cart.php', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          btn.style.display = 'none';
          const qtyCtrl = document.getElementById('qty-' + itemId);
          qtyCtrl.style.display = 'flex';
          document.getElementById('qtyNum-' + itemId).textContent = data.quantity;
          updateCartCount(data.cart_count);
          showToast('Added to cart!', 'success');
        } else {
          showToast(data.error || 'Could not add item.', 'error');
        }
      })
      .catch(() => showToast('Something went wrong.', 'error'));
  }

  function changeQty(itemId, delta) {
    const qtyEl   = document.getElementById('qtyNum-' + itemId);
    const current = parseInt(qtyEl.textContent);
    const newQty  = current + delta;
    if (newQty < 1) {
      // Remove from cart
      const fd = new FormData();
      fd.append('item_id', itemId);
      fd.append('action', 'remove');
      fetch('add_to_cart.php', { method: 'POST', body: fd }).then(() => {});
      document.getElementById('qty-' + itemId).style.display = 'none';
      document.getElementById('addBtn-' + itemId).style.display = 'grid';
      qtyEl.textContent = 0;
      const count = parseInt(cartCountEl.textContent || '0') - 1;
      updateCartCount(Math.max(0, count));
      showToast('Removed from cart', 'success');
      return;
    }
    const fd = new FormData();
    fd.append('item_id', itemId);
    fd.append('action', delta > 0 ? 'increment' : 'decrement');
    fetch('add_to_cart.php', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          qtyEl.textContent = data.quantity;
          updateCartCount(data.cart_count);
        }
      });
  }

  function updateCartCount(count) {
    cartCountEl.textContent = count;
    cartCountEl.classList.toggle('hidden', count === 0);
  }

  function filterCat(cat, btn) {
    document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    const sections = document.querySelectorAll('.cat-section');
    const items    = document.querySelectorAll('.cat-item');
    if (cat === 'all') { sections.forEach(s => s.style.display = ''); items.forEach(i => i.style.display = ''); return; }
    sections.forEach(s => s.style.display = s.dataset.cat === cat ? '' : 'none');
    items.forEach(i    => i.style.display = i.dataset.cat === cat    ? '' : 'none');
  }

  document.querySelectorAll('.item-card').forEach((c, i) => c.style.animationDelay = (i * 0.04) + 's');

  function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast ' + type + ' show';
    setTimeout(() => t.classList.remove('show'), 3000);
  }
</script>
</body>
</html>
