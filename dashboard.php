<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian']);
set_active_nav('dashboard');
ensure_overdue_status($pdo);

$stats = [
    'books' => (int)db_scalar($pdo, 'SELECT COUNT(*) FROM books'),
    'copies' => (int)db_scalar($pdo, 'SELECT COALESCE(SUM(total_copies),0) FROM books'),
    'members' => (int)db_scalar($pdo, 'SELECT COUNT(*) FROM members'),
    'issued' => (int)db_scalar($pdo, "SELECT COUNT(*) FROM loans WHERE return_date IS NULL"),
    'overdue' => (int)db_scalar($pdo, "SELECT COUNT(*) FROM loans WHERE return_date IS NULL AND due_date < CURDATE()"),
    'reservations' => (int)db_scalar($pdo, "SELECT COUNT(*) FROM reservations WHERE status='pending'"),
    'unpaid_fines' => (float)db_scalar($pdo, "SELECT COALESCE(SUM(amount),0) FROM fines WHERE paid_status='unpaid'"),
];

$recentLoans = $pdo->query("SELECT l.loan_id, b.title, u.name AS member_name, l.issue_date, l.due_date, l.status
    FROM loans l JOIN books b ON b.book_id=l.book_id
    JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
    ORDER BY l.loan_id DESC LIMIT 8")->fetchAll();

$overdueLoans = $pdo->query("SELECT l.loan_id, b.title, u.name AS member_name, l.due_date,
        DATEDIFF(CURDATE(), l.due_date) AS days_late
    FROM loans l JOIN books b ON b.book_id=l.book_id
    JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
    WHERE l.return_date IS NULL AND l.due_date < CURDATE()
    ORDER BY l.due_date ASC LIMIT 8")->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">Dashboard</h1><p class="text-muted mb-0">Overview of library activity and status.</p></div>
  <div class="no-print"><a class="btn btn-primary" href="<?php echo e(url_for('/issue_return.php')); ?>"><i class="bi bi-arrow-left-right me-1"></i>Issue / Return</a></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body d-flex justify-content-between align-items-center">
    <div><div class="text-muted small">Book Titles</div><div class="h4 mb-0"><?php echo $stats['books']; ?></div><div class="small text-muted"><?php echo $stats['copies']; ?> copies</div></div>
    <div class="icon bg-primary-subtle text-primary"><i class="bi bi-book"></i></div>
  </div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body d-flex justify-content-between align-items-center">
    <div><div class="text-muted small">Members</div><div class="h4 mb-0"><?php echo $stats['members']; ?></div></div>
    <div class="icon bg-success-subtle text-success"><i class="bi bi-people"></i></div>
  </div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body d-flex justify-content-between align-items-center">
    <div><div class="text-muted small">Issued Books</div><div class="h4 mb-0"><?php echo $stats['issued']; ?></div></div>
    <div class="icon bg-warning-subtle text-warning"><i class="bi bi-journal-arrow-up"></i></div>
  </div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body d-flex justify-content-between align-items-center">
    <div><div class="text-muted small">Overdue Loans</div><div class="h4 mb-0 text-danger"><?php echo $stats['overdue']; ?></div></div>
    <div class="icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-triangle"></i></div>
  </div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body d-flex justify-content-between align-items-center">
    <div><div class="text-muted small">Pending Reservations</div><div class="h4 mb-0"><?php echo $stats['reservations']; ?></div></div>
    <div class="icon bg-info-subtle text-info"><i class="bi bi-bookmark"></i></div>
  </div></div></div>
  <div class="col-md-6 col-xl-3"><div class="card card-stat"><div class="card-body d-flex justify-content-between align-items-center">
    <div><div class="text-muted small">Unpaid Fines</div><div class="h4 mb-0">Rs. <?php echo e(money_fmt($stats['unpaid_fines'])); ?></div></div>
    <div class="icon bg-secondary-subtle text-secondary"><i class="bi bi-cash-coin"></i></div>
  </div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7"><div class="card border-0 shadow-sm h-100">
    <div class="card-header bg-white"><strong>Recent Loans</strong></div>
    <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>ID</th><th>Book</th><th>Member</th><th>Issue</th><th>Due</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recentLoans as $loan): ?>
          <tr><td>#<?php echo (int)$loan['loan_id']; ?></td><td><?php echo e($loan['title']); ?></td><td><?php echo e($loan['member_name']); ?></td>
            <td><?php echo e(format_date($loan['issue_date'])); ?></td><td><?php echo e(format_date($loan['due_date'])); ?></td>
            <td><?php echo status_badge($loan['status']); ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$recentLoans): ?><tr><td colspan="6" class="text-center text-muted py-4">No loans yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div></div>
  </div></div>
  <div class="col-lg-5"><div class="card border-0 shadow-sm h-100">
    <div class="card-header bg-white"><strong>Overdue Alerts</strong></div>
    <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
      <thead class="table-light"><tr><th>Book</th><th>Member</th><th>Late</th></tr></thead>
      <tbody>
        <?php foreach ($overdueLoans as $loan): ?>
          <tr><td><?php echo e($loan['title']); ?></td><td><?php echo e($loan['member_name']); ?></td>
            <td><span class="badge text-bg-danger"><?php echo (int)$loan['days_late']; ?> day(s)</span></td></tr>
        <?php endforeach; ?>
        <?php if (!$overdueLoans): ?><tr><td colspan="3" class="text-center text-muted py-4">No overdue loans.</td></tr><?php endif; ?>
      </tbody>
    </table></div></div>
  </div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
