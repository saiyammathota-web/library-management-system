<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian']);
set_active_nav('fines');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $formAction = (string)post('form_action');
    $fineId = (int)post('fine_id');
    if ($formAction === 'mark_paid' && $fineId > 0) {
        $pdo->prepare("UPDATE fines SET paid_status='paid', paid_at=NOW() WHERE fine_id=?")->execute([$fineId]);
        flash('success', 'Fine marked as paid.');
    } elseif ($formAction === 'mark_unpaid' && $fineId > 0) {
        $pdo->prepare("UPDATE fines SET paid_status='unpaid', paid_at=NULL WHERE fine_id=?")->execute([$fineId]);
        flash('success', 'Fine marked as unpaid.');
    }
    redirect(url_for('/fines.php'));
}

$status = (string)get('status');
$q = trim((string)get('q'));
$where = []; $params = [];
if (in_array($status, ['unpaid','paid'], true)) { $where[] = 'f.paid_status=?'; $params[] = $status; }
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR m.member_code LIKE ? OR b.title LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
$sql = "SELECT f.*, u.name AS member_name, m.member_code, b.title, l.due_date, l.return_date
    FROM fines f JOIN members m ON m.member_id=f.member_id JOIN users u ON u.user_id=m.user_id
    JOIN loans l ON l.loan_id=f.loan_id JOIN books b ON b.book_id=l.book_id";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY (f.paid_status = "unpaid") DESC, f.created_at DESC LIMIT 300';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$rows = $stmt->fetchAll();
$totalUnpaid = (float)db_scalar($pdo, "SELECT COALESCE(SUM(amount),0) FROM fines WHERE paid_status='unpaid'");

$pageTitle = 'Fines';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">Fines</h1><p class="text-muted mb-0">Track and manage overdue fines.</p></div>
  <div class="no-print d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?php echo e(url_for('/exports/fines_export.php?' . http_build_query($_GET))); ?>">Export CSV</a>
    <button class="btn btn-outline-primary" onclick="window.print()">Print</button>
  </div>
</div>
<div class="alert alert-warning">Total unpaid fines: <strong>Rs. <?php echo e(money_fmt($totalUnpaid)); ?></strong>
  <span class="small text-muted ms-2">(Fine per day is configured in Reminders &amp; Settings.)</span></div>
<div class="card border-0 shadow-sm"><div class="card-body">
  <form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-6"><input class="form-control" name="q" placeholder="Search member or book..." value="<?php echo e($q); ?>"></div>
    <div class="col-md-3"><select name="status" class="form-select"><option value="">All</option>
      <option value="unpaid" <?php echo $status==='unpaid'?'selected':''; ?>>Unpaid</option>
      <option value="paid" <?php echo $status==='paid'?'selected':''; ?>>Paid</option>
    </select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-outline-primary w-100">Filter</button><a class="btn btn-outline-secondary" href="<?php echo e(url_for('/fines.php')); ?>">Reset</a></div>
  </form>
  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead class="table-light"><tr><th>ID</th><th>Member</th><th>Book / Loan</th><th>Due / Returned</th><th>Amount</th><th>Status</th><th class="no-print">Action</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td>#<?php echo (int)$r['fine_id']; ?></td>
          <td><?php echo e($r['member_name']); ?><div class="small text-muted"><?php echo e($r['member_code']); ?></div></td>
          <td><?php echo e($r['title']); ?><div class="small text-muted">Loan #<?php echo (int)$r['loan_id']; ?></div></td>
          <td><div class="small">Due: <?php echo e(format_date($r['due_date'])); ?></div><div class="small">Returned: <?php echo e(format_date($r['return_date'])); ?></div></td>
          <td>Rs. <?php echo e(money_fmt($r['amount'])); ?></td>
          <td><?php echo status_badge($r['paid_status']); ?></td>
          <td class="no-print">
            <form method="post" class="d-inline">
              <?php echo csrf_field(); ?><input type="hidden" name="fine_id" value="<?php echo (int)$r['fine_id']; ?>">
              <?php if ($r['paid_status'] === 'unpaid'): ?>
                <input type="hidden" name="form_action" value="mark_paid"><button class="btn btn-sm btn-outline-success">Mark Paid</button>
              <?php else: ?>
                <input type="hidden" name="form_action" value="mark_unpaid"><button class="btn btn-sm btn-outline-secondary">Mark Unpaid</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No fines found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
