<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian']);
set_active_nav('categories');

$action = (string)get('action', 'list');
$id = (int)get('id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $formAction = (string)post('form_action');

    if ($formAction === 'save') {
        $categoryId = (int)post('category_id');
        $name = trim((string)post('name'));
        if ($name === '') {
            flash('danger', 'Category name is required.');
            redirect(url_for('/categories.php' . ($categoryId ? '?action=edit&id=' . $categoryId : '?action=add')));
        }
        try {
            if ($categoryId > 0) {
                $pdo->prepare('UPDATE categories SET name = ? WHERE category_id = ?')->execute([$name, $categoryId]);
                flash('success', 'Category updated.');
            } else {
                $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
                flash('success', 'Category added.');
            }
        } catch (PDOException $e) {
            flash('danger', 'Could not save category. Name may already exist.');
        }
        redirect(url_for('/categories.php'));
    }

    if ($formAction === 'delete') {
        $pdo->prepare('DELETE FROM categories WHERE category_id = ?')->execute([(int)post('category_id')]);
        flash('success', 'Category deleted. Its books remain uncategorized.');
        redirect(url_for('/categories.php'));
    }
}

$editRow = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE category_id = ?');
    $stmt->execute([$id]);
    $editRow = $stmt->fetch();
    if (!$editRow) { flash('danger', 'Category not found.'); redirect(url_for('/categories.php')); }
}

$q = trim((string)get('q'));
$params = [];
$sql = 'SELECT c.*, (SELECT COUNT(*) FROM books b WHERE b.category_id = c.category_id) AS book_count FROM categories c';
if ($q !== '') { $sql .= ' WHERE c.name LIKE ?'; $params[] = "%$q%"; }
$sql .= ' ORDER BY c.name ASC';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$categories = $stmt->fetchAll();

$pageTitle = 'Categories';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">Categories</h1><p class="text-muted mb-0">Organize books into categories.</p></div>
  <div class="no-print"><a class="btn btn-primary" href="<?php echo e(url_for('/categories.php?action=add')); ?>"><i class="bi bi-plus-lg me-1"></i>Add Category</a></div>
</div>

<div class="row g-4">
  <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-body">
    <h2 class="h6 mb-3"><?php echo $editRow ? 'Edit Category' : 'Add Category'; ?></h2>
    <form method="post">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="form_action" value="save">
      <input type="hidden" name="category_id" value="<?php echo (int)($editRow['category_id'] ?? 0); ?>">
      <div class="mb-3"><label class="form-label">Category Name</label><input name="name" class="form-control" required maxlength="100" value="<?php echo e($editRow['name'] ?? ''); ?>"></div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary"><?php echo $editRow ? 'Update' : 'Save'; ?></button>
        <?php if ($editRow): ?><a class="btn btn-outline-secondary" href="<?php echo e(url_for('/categories.php')); ?>">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div></div></div>
  <div class="col-lg-8"><div class="card border-0 shadow-sm"><div class="card-body">
    <form class="row g-2 mb-3 filters" method="get">
      <div class="col-sm-8"><input class="form-control" name="q" placeholder="Search category..." value="<?php echo e($q); ?>"></div>
      <div class="col-sm-4 d-flex gap-2"><button class="btn btn-outline-primary w-100">Search</button><a class="btn btn-outline-secondary" href="<?php echo e(url_for('/categories.php')); ?>">Reset</a></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle">
      <thead class="table-light"><tr><th>Name</th><th>Books</th><th>Created</th><th class="no-print">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $cat): ?>
          <tr><td><?php echo e($cat['name']); ?></td><td><span class="badge text-bg-light border"><?php echo (int)$cat['book_count']; ?></span></td>
            <td><?php echo e(format_date($cat['created_at'])); ?></td>
            <td class="no-print">
              <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url_for('/categories.php?action=edit&id=' . $cat['category_id'])); ?>">Edit</a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this category?');">
                <?php echo csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="category_id" value="<?php echo (int)$cat['category_id']; ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td></tr>
        <?php endforeach; ?>
        <?php if (!$categories): ?><tr><td colspan="4" class="text-center text-muted py-4">No categories found.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div></div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
