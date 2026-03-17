<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db    = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action']      ?? '';
    $name       = trim($_POST['category_name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);

    if (!$name) {
        setFlash('error', 'Category name cannot be empty.');
    } elseif ($action === 'add') {
        $exists = $db->prepare("SELECT id FROM categories WHERE LOWER(name) = LOWER(?)");
        $exists->execute([$name]);
        if ($exists->fetch()) {
            setFlash('error', "\"$name\" already exists.");
        } else {
            $db->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
            setFlash('success', "\"$name\" added successfully.");
        }
    } elseif ($action === 'edit') {
        $dup = $db->prepare("SELECT id FROM categories WHERE LOWER(name) = LOWER(?) AND id != ?");
        $dup->execute([$name, $categoryId]);
        if ($dup->fetch()) {
            setFlash('error', "\"$name\" already exists.");
        } else {
            $db->prepare("UPDATE categories SET name = ? WHERE id = ?")->execute([$name, $categoryId]);
            setFlash('success', "Category updated to \"$name\".");
        }
    } elseif ($action === 'delete') {
        $cat = $db->prepare("SELECT name FROM categories WHERE id = ?");
        $cat->execute([$categoryId]);
        $cat = $cat->fetch();
        if ($cat) {
            $db->prepare("DELETE FROM categories WHERE id = ?")->execute([$categoryId]);
            setFlash('success', "\"" . $cat['name'] . "\" deleted.");
        }
    }
    redirect('admin/categories.php');
}

$categories = $db->query("SELECT * FROM categories ORDER BY created_at DESC")->fetchAll();
$activeNav  = 'categories';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Categories — CampusEats Admin</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Categories</div><div class="topbar-breadcrumb">CampusEats › Admin › Categories</div></div>
    </div>
  </div>
  <div class="content">
    <?= renderFlash() ?>
    <div class="page-head">
      <div class="page-title">Manage Categories</div>
      <button class="btn-primary" onclick="openModal()">+ Add Category</button>
    </div>

    <div class="table-card">
      <table class="data-table">
        <thead><tr><th>#</th><th>Name</th><th>Created</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (empty($categories)): ?>
          <tr><td colspan="4" class="no-data">No categories yet.</td></tr>
        <?php else: ?>
        <?php foreach ($categories as $cat): ?>
          <tr>
            <td style="color:var(--muted);"><?= $cat['id'] ?></td>
            <td style="font-weight:500;"><?= e($cat['name']) ?></td>
            <td style="font-size:0.8rem;color:var(--muted);"><?= date('d M Y', strtotime($cat['created_at'])) ?></td>
            <td>
              <button class="btn-secondary" style="font-size:0.77rem;padding:0.3rem 0.8rem;" onclick="openEdit(<?= $cat['id'] ?>, '<?= e(addslashes($cat['name'])) ?>')">Edit</button>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Delete category?')">
                <input type="hidden" name="action" value="delete"/>
                <input type="hidden" name="category_id" value="<?= $cat['id'] ?>"/>
                <button type="submit" class="btn-danger" style="font-size:0.77rem;padding:0.3rem 0.8rem;">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="catModal">
  <div class="modal">
    <div class="modal-title" id="modalTitle">Add Category</div>
    <form method="POST">
      <input type="hidden" name="action" id="modalAction" value="add"/>
      <input type="hidden" name="category_id" id="modalCatId" value=""/>
      <div class="form-group">
        <label class="form-label">Category Name</label>
        <input class="form-input" type="text" name="category_name" id="modalCatName" placeholder="e.g. Beverages" required/>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal()">Cancel</button>
        <button type="submit" class="btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal() {
  document.getElementById('modalTitle').textContent = 'Add Category';
  document.getElementById('modalAction').value  = 'add';
  document.getElementById('modalCatId').value   = '';
  document.getElementById('modalCatName').value = '';
  document.getElementById('catModal').classList.add('show');
}
function openEdit(id, name) {
  document.getElementById('modalTitle').textContent = 'Edit Category';
  document.getElementById('modalAction').value  = 'edit';
  document.getElementById('modalCatId').value   = id;
  document.getElementById('modalCatName').value = name;
  document.getElementById('catModal').classList.add('show');
}
function closeModal() { document.getElementById('catModal').classList.remove('show'); }
document.getElementById('catModal').addEventListener('click', e => { if(e.target===e.currentTarget) closeModal(); });
</script>
</body>
</html>
