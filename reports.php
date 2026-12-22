<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian']);
set_active_nav('reports');
ensure_overdue_status($pdo);

$summary = [
    'total_books' => (int)db_scalar($pdo, 'SELECT COUNT(*) FROM books'),
    'available_copies' => (int)db_scalar($pdo, 'SELECT COALESCE(SUM(available_copies),0) FROM books'),
    'active_loans' => (int)db_scalar($pdo, 'SELECT COUNT(*) FROM loans WHERE return_date IS NULL'),
    'overdue_loans' => (int)db_scalar($pdo, "SELECT COUNT(*) FROM loans WHERE return_date IS NULL AND due_date < CURDATE()"),
    'unpaid_fines' => (float)db_scalar($pdo, "SELECT COALESCE(SUM(amount),0) FROM fines WHERE paid_status='unpaid'"),
    'pending_reservations' => (int)db_scalar($pdo, "SELECT COUNT(*) FROM reservations WHERE status='pending'"),
];
$overdue = $pdo->query("SELECT l.loan_id, b.title, u.name AS member_name, m.member_code, l.due_date,
        DATEDIFF(CURDATE(), l.due_date) AS days_late
    FROM loans l JOIN books b ON b.book_id=l.book_id
    JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
    WHERE l.return_date IS NULL AND l.due_date < CURDATE() ORDER BY l.due_date ASC LIMIT 100")->fetchAll();
$popular = $pdo->query("SELECT b.title, b.author, COUNT(l.loan_id) AS loan_count
    FROM loans l JOIN books b ON b.book_id=l.book_id
    GROUP BY l.book_id, b.title, b.author ORDER BY loan_count DESC, b.title ASC LIMIT 10")->fetchAll();

$pageTitle = 'Reports';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">Reports</h1><p class="text-muted mb-0">Summary reports and export/print options.</p></div>
  <div class="no-print d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary" href="<?php echo e(url_for('/exports/loans_export.php')); ?>">Loans CSV</a>
    <a class="btn btn-outline-secondary" href="<?php echo e(url_for('/exports/overdue_export.php')); ?>">Overdue CSV</a>
    <a class="btn btn-outline-secondary" href="<?php echo e(url_for('/exports/fines_export.php')); ?>">Fines CSV</a>
    <button class="btn btn-outline-primary" onclick="window.print()">Print</button>
  </div>
</div>
<div class="row g-3 mb-4">
  <div class="col-md-4 col-xl-2"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Book Titles</div><div class="h5 mb-0"><?php echo $summary['total_books']; ?></div></div></div></div>
  <div class="col-md-4 col-xl-2"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Available Copies</div><div class="h5 mb-0"><?php echo $summary['available_copies']; ?></div></div></div></div>
  <div class="col-md-4 col-xl-2"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Active Loans</div><div class="h5 mb-0"><?php echo $summary['active_loans']; ?></div></div></div></div>
  <div class="col-md-4 col-xl-2"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Overdue</div><div class="h5 mb-0"><?php echo $summary['overdue_loans']; ?></div></div></div></div>
  <div class="col-md-4 col-xl-2"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Unpaid Fines</div><div class="h5 mb-0">Rs. <?php echo e(money_fmt($summary['unpaid_fines'])); ?></div></div></div></div>
  <div class="col-md-4 col-xl-2"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Pending Holds</div><div class="h5 mb-0"><?php echo $summary['pending_reservations']; ?></div></div></div></div>
</div>
<div class="row g-4">
  <div class="col-lg-7"><div class="card border-0 shadow-sm">
    <div class="card-header bg-white"><strong>Overdue Loans Report</strong></div>
    <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Loan</th><th>Book</th><th>Member</th><th>Due</th><th>Days Late</th></tr></thead>
      <tbody>
        <?php foreach ($overdue as $o): ?>
          <tr><td>#<?php echo (int)$o['loan_id']; ?></td><td><?php echo e($o['title']); ?></td>
            <td><?php echo e($o['member_name']); ?><div class="small text-muted"><?php echo e($o['member_code']); ?></div></td>
            <td><?php echo e(format_date($o['due_date'])); ?></td><td><span class="badge text-bg-danger"><?php echo (int)$o['days_late']; ?></span></td></tr>
        <?php endforeach; ?>
        <?php if (!$overdue): ?><tr><td colspan="5" class="text-center text-muted py-4">No overdue loans.</td></tr><?php endif; ?>
      </tbody>
    </table></div></div>
  </div></div>
  <div class="col-lg-5"><div class="card border-0 shadow-sm">
    <div class="card-header bg-white"><strong>Most Borrowed Books</strong></div>
    <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Book</th><th>Loans</th></tr></thead>
      <tbody>
        <?php foreach ($popular as $p): ?><tr><td><?php echo e($p['title']); ?><div class="small text-muted"><?php echo e($p['author']); ?></div></td><td><?php echo (int)$p['loan_count']; ?></td></tr><?php endforeach; ?>
        <?php if (!$popular): ?><tr><td colspan="2" class="text-center text-muted py-4">No data yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div></div>
  </div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
