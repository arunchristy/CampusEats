<?php
require_once __DIR__ . '/includes/helpers.php';

// Landing: public menu browser
$db    = getDB();
$today = date('Y-m-d');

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

// Group by category
$categories = [];
foreach ($menuRows as $row) {
    $categories[$row['category_name']][] = $row;
}
$hasMenu          = !empty($categories);
$todaysMenuCount  = count($menuRows);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>CampusEats — College Canteen Pre-Order</title>
  <meta name="description" content="Browse today's canteen menu and pre-order your meal to skip the queue."/>
  <link rel="stylesheet" href="assets/css/main.css"/>
  <style>
    .hero { padding: 4rem 2rem 3rem; max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr auto; align-items: end; gap: 2rem; animation: heroIn 0.7s ease both; }
    @keyframes heroIn { from { opacity:0; transform: translateY(20px); } to { opacity:1; transform:translateY(0); } }
    .hero-eyebrow { display: inline-flex; align-items: center; gap: 6px; background: rgba(212,82,26,0.08); border: 1px solid rgba(212,82,26,0.18); border-radius: 20px; padding: 4px 12px; font-size: 0.72rem; font-weight: 600; color: var(--accent); letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 1rem; }
    .hero-title { font-family: 'Syne', sans-serif; font-weight: 900; font-size: clamp(2.2rem, 5vw, 3.4rem); line-height: 1.08; letter-spacing: -0.03em; margin-bottom: 0.8rem; }
    .hero-title em { color: var(--accent); font-style: italic; }
    .hero-sub { font-size: 0.95rem; color: var(--muted); line-height: 1.6; max-width: 480px; }
    .hero-stats { display: flex; gap: 1.5rem; padding: 1.5rem; background: var(--dark); border-radius: 16px; flex-shrink: 0; }
    .stat { text-align: center; }
    .stat-num { font-family: 'Syne', sans-serif; font-weight: 900; font-size: 1.8rem; color: #fff; line-height: 1; }
    .stat-label { font-size: 0.68rem; color: rgba(255,255,255,0.4); text-transform: uppercase; letter-spacing: 0.08em; margin-top: 3px; }
    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(26,24,21,0.6); backdrop-filter: blur(6px); z-index: 500; align-items: center; justify-content: center; }
    .modal-overlay.show { display: flex; }
    .modal-inner { background: var(--card); border: 1px solid var(--border); border-radius: 24px; padding: 2.2rem; max-width: 380px; width: 90%; text-align: center; animation: modalIn 0.28s cubic-bezier(.34,1.56,.64,1); position: relative; }
    @keyframes modalIn { from { opacity:0; transform: scale(0.88) translateY(20px); } to { opacity:1; transform:scale(1) translateY(0); } }
    .modal-food-icon { font-size: 3rem; margin-bottom: 1rem; }
    .modal-title { font-family: 'Syne', sans-serif; font-weight: 900; font-size: 1.4rem; margin-bottom: 0.5rem; }
    .modal-sub { font-size: 0.85rem; color: var(--muted); line-height: 1.6; margin-bottom: 1.6rem; }
    .modal-item-name { font-weight: 600; color: var(--accent); }
    .modal-actions { display: flex; flex-direction: column; gap: 0.6rem; }
    .modal-btn-primary { padding: 0.8rem; border-radius: 12px; border: none; background: var(--accent); color: #fff; font-family: inherit; font-weight: 700; font-size: 0.9rem; cursor: pointer; text-decoration: none; display: block; transition: opacity 0.2s; }
    .modal-btn-primary:hover { opacity: 0.88; }
    .modal-btn-secondary { padding: 0.8rem; border-radius: 12px; border: 1px solid var(--border); background: transparent; color: var(--muted); font-family: inherit; font-size: 0.85rem; cursor: pointer; text-decoration: none; display: block; transition: border-color 0.2s, color 0.2s; }
    .modal-btn-secondary:hover { border-color: var(--accent); color: var(--accent); }
    .modal-close-btn { position: absolute; top: 1rem; right: 1rem; width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--border); background: transparent; color: var(--muted); cursor: pointer; font-size: 0.8rem; display: grid; place-items: center; }
    footer { border-top: 1px solid var(--border); padding: 1.5rem 2rem; text-align: center; font-size: 0.78rem; color: var(--muted); }
    @media (max-width: 700px) { .hero { grid-template-columns: 1fr; } .hero-stats { display: none; } }
  </style>
</head>
<body>

<!-- Header -->
<header class="site-header">
  <a href="index.php" class="logo">
    <div class="logo-mark">🍽</div>
    <div class="logo-text">Campus<span>Eats</span></div>
  </a>
  <div class="header-right">
    <a href="login.php" class="btn-ghost-sm">Login</a>
    <a href="register.php" class="btn-accent-sm">Sign Up</a>
  </div>
</header>

<!-- Login Prompt Modal -->
<div class="modal-overlay" id="loginModal">
  <div class="modal-inner">
    <button class="modal-close-btn" onclick="closeModal()">✕</button>
    <div class="modal-food-icon">🛒</div>
    <div class="modal-title">Login to Pre-Order</div>
    <div class="modal-sub">
      You're adding <span class="modal-item-name" id="modalItemName"></span> to your cart.
      Login or create an account to place a pre-order and skip the queue!
    </div>
    <div class="modal-actions">
      <a href="login.php" class="modal-btn-primary">Login to Continue</a>
      <a href="register.php" class="modal-btn-secondary">Create Account</a>
    </div>
  </div>
</div>

<!-- Hero -->
<section class="hero">
  <div>
    <div class="hero-eyebrow">
      <div class="live-dot"></div>
      Today's Menu is Live
    </div>
    <h1 class="hero-title">
      Pre-order your meal,<br/>
      <em>skip the queue.</em>
    </h1>
    <p class="hero-sub">Browse today's fresh canteen menu, pick your favourites and place a pre-order — your food will be ready when you arrive.</p>
  </div>
  <div class="hero-stats">
    <div class="stat">
      <div class="stat-num"><?= $todaysMenuCount ?></div>
      <div class="stat-label">Items Today</div>
    </div>
    <div class="stat">
      <div class="stat-num">0₹</div>
      <div class="stat-label">Booking Fee</div>
    </div>
    <div class="stat">
      <div class="stat-num">⚡</div>
      <div class="stat-label">Instant Order</div>
    </div>
  </div>
</section>

<?php if ($hasMenu): ?>
<!-- Filter pills -->
<div class="filter-bar">
  <button class="filter-pill active" onclick="filterCat('all', this)">All</button>
  <?php foreach (array_keys($categories) as $cat): ?>
    <button class="filter-pill" onclick="filterCat('<?= e(slugify($cat)) ?>', this)"><?= e($cat) ?></button>
  <?php endforeach; ?>
</div>

<!-- Menu sections -->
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
        <div class="unavail-badge">Currently Unavailable</div>
      <?php endif; ?>
      <div class="item-img-wrap">
        <?php if ($entry['image']): ?>
          <img src="uploads/items/<?= e($entry['image']) ?>" alt="<?= e($entry['name']) ?>"/>
        <?php else: ?>🍽<?php endif; ?>
      </div>
      <div class="item-body">
        <div class="item-cat-tag"><?= e($entry['category_name']) ?></div>
        <div class="item-name"><?= e($entry['name']) ?></div>
        <div class="item-desc"><?= e(mb_strimwidth($entry['description'] ?: 'Freshly prepared in our canteen kitchen.', 0, 60, '…')) ?></div>
        <div class="item-footer">
          <div class="item-price"><sup>₹</sup><?= number_format((float)$entry['price'], 2) ?></div>
          <?php if ($entry['status'] === 'AVAILABLE'): ?>
            <button class="add-btn" onclick="handleAdd('<?= e(addslashes($entry['name'])) ?>', <?= $entry['item_id'] ?>)" title="Add to cart">＋</button>
          <?php else: ?>
            <button class="add-btn disabled" disabled title="Not available">✕</button>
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
  <div class="no-menu-sub">The canteen hasn't prepared today's menu yet. Please check back soon — it usually goes live by morning.</div>
</div>
<?php endif; ?>

<footer>© <?= date('Y') ?> CampusEats &nbsp;·&nbsp; Canteen Pre-Order System</footer>

<script>
  function handleAdd(itemName, itemId) {
    document.getElementById('modalItemName').textContent = itemName;
    document.getElementById('loginModal').classList.add('show');
  }
  function closeModal() {
    document.getElementById('loginModal').classList.remove('show');
  }
  document.getElementById('loginModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });
  function filterCat(cat, btn) {
    document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    const sections = document.querySelectorAll('.cat-section');
    const items    = document.querySelectorAll('.cat-item');
    if (cat === 'all') { sections.forEach(s => s.style.display = ''); items.forEach(i => i.style.display = ''); return; }
    sections.forEach(s => s.style.display = s.dataset.cat === cat ? '' : 'none');
    items.forEach(i    => i.style.display = i.dataset.cat === cat ? '' : 'none');
  }
  document.querySelectorAll('.item-card').forEach((c, i) => c.style.animationDelay = (i * 0.04) + 's');
</script>
</body>
</html>
