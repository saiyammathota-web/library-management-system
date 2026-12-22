<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian']);
set_active_nav('loans');
ensure_overdue_status($pdo);

$status = (string)get('status');
$q = trim((string)get('q'));
$where = []; $params = [];
if (in_array($status, ['issued','returned','overdue'], true)) { $where[] = 'l.status = ?'; $params[] = $status; }
if ($q !== '') {
    $where[] = '(b.title LIKE ? OR b.isbn LIKE ? OR u.name LIKE ? OR m.member_code LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
$sql = "SELECT l.*, b.title, b.isbn, u.name AS member_name, m.member_code, iu.name AS issued_by_name,
        f.amount AS fine_db, f.paid_status
    FROM loans l JOIN books b ON b.book_id=l.book_id
    JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
    JOIN users iu ON iu.user_id=l.issued_by_user_id
    LEFT JOIN fines f ON f.loan_id=l.loan_id";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY l.loan_id DESC LIMIT 200';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$loans = $stmt->fetchAll();

$pageTitle = 'Loans';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">Loans / History</h1><p class="text-muted mb-0">Track issued, overdue, and returned loans.</p></div>
  <div class="no-print d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?php echo e(url_for('/exports/loans_export.php?' . http_build_query($_GET))); ?>"><i class="bi bi-download me-1"></i>Export CSV</a>
    <button class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
  </div>
</div>
<div class="card border-0 shadow-sm"><div class="card-body">
  <form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-6"><input class="form-control" name="q" placeholder="Search book, ISBN, member name/code..." value="<?php echo e($q); ?>"></div>
    <div class="col-md-3"><select name="status" class="form-select">
      <option value="">All statuses</option>
      <option value="issued" <?php echo $status==='issued'?'selected':''; ?>>Issued</option>
      <option value="overdue" <?php echo $status==='overdue'?'selected':''; ?>>Overdue</option>
      <option value="returned" <?php echo $status==='returned'?'selected':''; ?>>Returned</option>
    </select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-outline-primary w-100">Filter</button><a class="btn btn-outline-secondary" href="<?php echo e(url_for('/loans.php')); ?>">Reset</a></div>
  </form>
  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead class="table-light"><tr><th>ID</th><th>Book</th><th>Member</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th><th>Fine</th><th>Issued By</th></tr></thead>
    <tbody>
      <?php foreach ($loans as $l): ?>
        <?php $fineAmt = $l['fine_db'] !== null ? $l['fine_db'] : $l['fine_amount']; ?>
        <tr>
          <td>#<?php echo (int)$l['loan_id']; ?></td>
          <td><div class="fw-semibold"><?php echo e($l['title']); ?></div><div class="small text-muted"><?php echo e($l['isbn']); ?></div></td>
          <td><?php echo e($l['member_name']); ?><div class="small text-muted"><?php echo e($l['member_code']); ?></div></td>
          <td><?php echo e(format_date($l['issue_date'])); ?></td>
          <td><?php echo e(format_date($l['due_date'])); ?></td>
          <td><?php echo e(format_date($l['return_date'])); ?></td>
          <td><?php echo status_badge($l['status']); ?></td>
          <td><?php if ((float)$fineAmt > 0): ?>Rs. <?php echo e(money_fmt($fineAmt)); ?>
              <?php if ($l['paid_status']): ?><div class="small text-muted"><?php echo e($l['paid_status']); ?></div><?php endif; ?>
            <?php else: ?>-<?php endif; ?></td>
          <td><?php echo e($l['issued_by_name']); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$loans): ?><tr><td colspan="9" class="text-center text-muted py-4">No loans found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
