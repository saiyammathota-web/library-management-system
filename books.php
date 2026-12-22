<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian', 'member']);
set_active_nav('books');
$canManage = in_array(current_role(), ['admin', 'librarian'], true);

$action = (string)get('action', 'list');
$id = (int)get('id');
$categories = $pdo->query('SELECT category_id, name FROM categories ORDER BY name ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(['admin', 'librarian']);
    verify_csrf();
    $formAction = (string)post('form_action');

    if ($formAction === 'save') {
        $bookId = (int)post('book_id');
        $categoryId = (int)post('category_id');
        $title = trim((string)post('title'));
        $author = trim((string)post('author'));
        $isbn = trim((string)post('isbn'));
        $publisher = trim((string)post('publisher'));
        $publishYear = trim((string)post('publish_year'));
        $totalCopies = (int)post('total_copies');
        $year = $publishYear === '' ? null : (int)$publishYear;

        if ($title === '' || $author === '' || $isbn === '' || $totalCopies < 0) {
            flash('danger', 'Please complete all required fields.');
            redirect(url_for('/books.php' . ($bookId ? '?action=edit&id=' . $bookId : '?action=add')));
        }
        try {
            if ($bookId > 0) {
                $stmt = $pdo->prepare('SELECT total_copies, available_copies FROM books WHERE book_id = ?');
                $stmt->execute([$bookId]);
                $existing = $stmt->fetch();
                if (!$existing) { flash('danger', 'Book not found.'); redirect(url_for('/books.php')); }
                $issued = max(0, (int)$existing['total_copies'] - (int)$existing['available_copies']);
                if ($totalCopies < $issued) {
                    flash('danger', "Total copies cannot be less than the $issued currently issued copy/copies.");
                    redirect(url_for('/books.php?action=edit&id=' . $bookId));
                }
                $pdo->prepare('UPDATE books SET category_id=?, title=?, author=?, isbn=?, publisher=?, publish_year=?, total_copies=?, available_copies=? WHERE book_id=?')
                    ->execute([$categoryId ?: null, $title, $author, $isbn, $publisher ?: null, $year, $totalCopies, $totalCopies - $issued, $bookId]);
                flash('success', 'Book updated.');
            } else {
                $pdo->prepare('INSERT INTO books (category_id, title, author, isbn, publisher, publish_year, total_copies, available_copies) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$categoryId ?: null, $title, $author, $isbn, $publisher ?: null, $year, $totalCopies, $totalCopies]);
                flash('success', 'Book added.');
            }
        } catch (PDOException $e) {
            flash('danger', 'Could not save book. ISBN may already exist.');
            redirect(url_for('/books.php' . ($bookId ? '?action=edit&id=' . $bookId : '?action=add')));
        }
        redirect(url_for('/books.php'));
    }

    if ($formAction === 'delete') {
        $bookId = (int)post('book_id');
        $active = (int)db_scalar($pdo, 'SELECT COUNT(*) FROM loans WHERE book_id = ? AND return_date IS NULL', [$bookId]);
        if ($active > 0) {
            flash('danger', 'Cannot delete a book that has active loans.');
            redirect(url_for('/books.php'));
        }
        $pdo->prepare('DELETE FROM books WHERE book_id = ?')->execute([$bookId]);
        flash('success', 'Book deleted.');
        redirect(url_for('/books.php'));
    }
}

$editRow = null;
if ($action === 'edit' && $canManage && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM books WHERE book_id = ?');
    $stmt->execute([$id]);
    $editRow = $stmt->fetch();
    if (!$editRow) { flash('danger', 'Book not found.'); redirect(url_for('/books.php')); }
}

$q = trim((string)get('q'));
$categoryFilter = (int)get('category_id');
$availability = (string)get('availability');
$where = []; $params = [];
if ($q !== '') {
    $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($categoryFilter > 0) { $where[] = 'b.category_id = ?'; $params[] = $categoryFilter; }
if ($availability === 'available') { $where[] = 'b.available_copies > 0'; }
if ($availability === 'unavailable') { $where[] = 'b.available_copies = 0'; }
$sql = 'SELECT b.*, c.name AS category_name FROM books b LEFT JOIN categories c ON c.category_id = b.category_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY b.book_id DESC';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$books = $stmt->fetchAll();

$pageTitle = 'Books';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1"><?php echo $canManage ? 'Books Management' : 'Browse Books'; ?></h1>
    <p class="text-muted mb-0">Search books by title, author, ISBN, or category.</p></div>
  <div class="no-print d-flex gap-2">
    <?php if ($canManage): ?>
      <a class="btn btn-outline-secondary" href="<?php echo e(url_for('/exports/books_export.php?' . http_build_query($_GET))); ?>">Export CSV</a>
      <a class="btn btn-primary" href="<?php echo e(url_for('/books.php?action=add')); ?>"><i class="bi bi-plus-lg me-1"></i>Add Book</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($canManage && ($action === 'add' || ($action === 'edit' && $editRow))): ?>
<div class="card border-0 shadow-sm mb-4"><div class="card-body">
  <h2 class="h6 mb-3"><?php echo $editRow ? 'Edit Book' : 'Add New Book'; ?></h2>
  <form method="post" class="row g-3">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="form_action" value="save">
    <input type="hidden" name="book_id" value="<?php echo (int)($editRow['book_id'] ?? 0); ?>">
    <div class="col-md-6"><label class="form-label">Title *</label><input name="title" class="form-control" required value="<?php echo e($editRow['title'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label">Author *</label><input name="author" class="form-control" required value="<?php echo e($editRow['author'] ?? ''); ?>"></div>
    <div class="col-md-4"><label class="form-label">ISBN *</label><input name="isbn" class="form-control" required value="<?php echo e($editRow['isbn'] ?? ''); ?>"></div>
    <div class="col-md-4"><label class="form-label">Category</label><select name="category_id" class="form-select">
      <option value="0">-- None --</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?php echo (int)$cat['category_id']; ?>" <?php echo ((int)($editRow['category_id'] ?? 0) === (int)$cat['category_id']) ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
      <?php endforeach; ?>
    </select></div>
    <div class="col-md-4"><label class="form-label">Publisher</label><input name="publisher" class="form-control" value="<?php echo e($editRow['publisher'] ?? ''); ?>"></div>
    <div class="col-md-3"><label class="form-label">Publish Year</label><input type="number" name="publish_year" class="form-control" min="1000" max="2099" value="<?php echo e((string)($editRow['publish_year'] ?? '')); ?>"></div>
    <div class="col-md-3"><label class="form-label">Total Copies *</label><input type="number" name="total_copies" class="form-control" min="0" required value="<?php echo e((string)($editRow['total_copies'] ?? 1)); ?>"></div>
    <?php if ($editRow): ?><div class="col-md-3"><label class="form-label">Available Copies</label><input class="form-control" value="<?php echo (int)$editRow['available_copies']; ?>" disabled></div><?php endif; ?>
    <div class="col-12 d-flex gap-2"><button class="btn btn-primary"><?php echo $editRow ? 'Update Book' : 'Save Book'; ?></button>
      <a class="btn btn-outline-secondary" href="<?php echo e(url_for('/books.php')); ?>">Cancel</a></div>
  </form>
</div></div>
<?php endif; ?>

<div class="card border-0 shadow-sm"><div class="card-body">
  <form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-4"><input class="form-control" name="q" placeholder="Search title, author, ISBN..." value="<?php echo e($q); ?>"></div>
    <div class="col-md-3"><select name="category_id" class="form-select"><option value="0">All categories</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?php echo (int)$cat['category_id']; ?>" <?php echo $categoryFilter === (int)$cat['category_id'] ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
      <?php endforeach; ?>
    </select></div>
    <div class="col-md-2"><select name="availability" class="form-select">
      <option value="">All availability</option>
      <option value="available" <?php echo $availability==='available'?'selected':''; ?>>Available</option>
      <option value="unavailable" <?php echo $availability==='unavailable'?'selected':''; ?>>Unavailable</option>
    </select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-outline-primary w-100">Filter</button><a class="btn btn-outline-secondary" href="<?php echo e(url_for('/books.php')); ?>">Reset</a></div>
  </form>

  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead class="table-light"><tr><th>Title</th><th>Author</th><th>Category</th><th>ISBN</th><th>Copies</th><th>Availability</th><th class="no-print"><?php echo $canManage ? 'Actions' : 'Reserve'; ?></th></tr></thead>
    <tbody>
      <?php foreach ($books as $b): ?>
        <tr>
          <td><div class="fw-semibold"><?php echo e($b['title']); ?></div><div class="small text-muted"><?php echo e($b['publisher'] ?: '-'); ?> <?php echo $b['publish_year'] ? '(' . e((string)$b['publish_year']) . ')' : ''; ?></div></td>
          <td><?php echo e($b['author']); ?></td>
          <td><?php echo e($b['category_name'] ?? 'Uncategorized'); ?></td>
          <td><code><?php echo e($b['isbn']); ?></code></td>
          <td><?php echo (int)$b['available_copies']; ?> / <?php echo (int)$b['total_copies']; ?></td>
          <td><?php echo (int)$b['available_copies'] > 0 ? '<span class="badge text-bg-success">Available</span>' : '<span class="badge text-bg-danger">Out of stock</span>'; ?></td>
          <?php if ($canManage): ?>
          <td class="no-print">
            <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url_for('/books.php?action=edit&id=' . $b['book_id'])); ?>">Edit</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete this book?');">
              <?php echo csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="book_id" value="<?php echo (int)$b['book_id']; ?>">
              <button class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
          </td>
          <?php else: ?>
          <td class="no-print">
            <?php if ((int)$b['available_copies'] === 0): ?>
              <form method="post" action="<?php echo e(url_for('/actions/reservation_action.php')); ?>" class="d-inline">
                <?php echo csrf_field(); ?><input type="hidden" name="action" value="reserve"><input type="hidden" name="book_id" value="<?php echo (int)$b['book_id']; ?>">
                <button class="btn btn-sm btn-outline-primary">Reserve</button>
              </form>
            <?php else: ?><span class="text-muted small">Available now</span><?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$books): ?><tr><td colspan="7" class="text-center text-muted py-4">No books found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
