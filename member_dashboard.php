<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['member']);
set_active_nav('member_dashboard');
ensure_overdue_status($pdo);
$memberId = current_member_id($pdo);
if (!$memberId) { flash('danger', 'Member profile not found. Please contact the administrator.'); redirect(url_for('/logout.php')); }

$stats = [
    'active_loans' => (int)db_scalar($pdo, 'SELECT COUNT(*) FROM loans WHERE member_id=? AND return_date IS NULL', [$memberId]),
    'overdue' => (int)db_scalar($pdo, 'SELECT COUNT(*) FROM loans WHERE member_id=? AND return_date IS NULL AND due_date < CURDATE()', [$memberId]),
    'reservations' => (int)db_scalar($pdo, "SELECT COUNT(*) FROM reservations WHERE member_id=? AND status='pending'", [$memberId]),
    'unpaid_fines' => (float)db_scalar($pdo, "SELECT COALESCE(SUM(amount),0) FROM fines WHERE member_id=? AND paid_status='unpaid'", [$memberId]),
];
$stmt = $pdo->prepare('SELECT l.loan_id, b.title, l.issue_date, l.due_date, l.status
    FROM loans l JOIN books b ON b.book_id=l.book_id WHERE l.member_id=? ORDER BY l.loan_id DESC LIMIT 5');
$stmt->execute([$memberId]);
$recentLoans = $stmt->fetchAll();

$pageTitle = 'My Dashboard';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">My Dashboard</h1><p class="text-muted mb-0">Your borrowing activity at a glance.</p></div>
  <div class="no-print"><a class="btn btn-primary" href="<?php echo e(url_for('/books.php')); ?>">Browse Books</a></div>
</div>
<div class="row g-3 mb-4">
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Active Loans</div><div class="h4 mb-0"><?php echo $stats['active_loans']; ?></div></div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Overdue</div><div class="h4 mb-0 text-danger"><?php echo $stats['overdue']; ?></div></div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Pending Reservations</div><div class="h4 mb-0"><?php echo $stats['reservations']; ?></div></div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body"><div class="small text-muted">Unpaid Fines</div><div class="h4 mb-0">Rs. <?php echo e(money_fmt($stats['unpaid_fines'])); ?></div></div></div></div>
</div>
<div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>Recent Loans</strong></div><div class="card-body p-0">
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>ID</th><th>Book</th><th>Issued</th><th>Due</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($recentLoans as $l): ?>
        <tr><td>#<?php echo (int)$l['loan_id']; ?></td><td><?php echo e($l['title']); ?></td>
          <td><?php echo e(format_date($l['issue_date'])); ?></td><td><?php echo e(format_date($l['due_date'])); ?></td>
          <td><?php echo status_badge($l['status']); ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$recentLoans): ?><tr><td colspan="5" class="text-center text-muted py-4">No loans yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
