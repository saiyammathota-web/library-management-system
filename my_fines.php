<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['member']);
set_active_nav('my_fines');
$memberId = current_member_id($pdo);
if (!$memberId) { flash('danger', 'Member profile not found.'); redirect(url_for('/logout.php')); }

$stmt = $pdo->prepare("SELECT f.*, b.title, l.due_date, l.return_date FROM fines f
    JOIN loans l ON l.loan_id=f.loan_id JOIN books b ON b.book_id=l.book_id
    WHERE f.member_id=? ORDER BY f.created_at DESC");
$stmt->execute([$memberId]);
$rows = $stmt->fetchAll();
$totalUnpaid = (float)db_scalar($pdo, "SELECT COALESCE(SUM(amount),0) FROM fines WHERE member_id=? AND paid_status='unpaid'", [$memberId]);

$pageTitle = 'My Fines';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header"><div><h1 class="h3 mb-1">My Fines</h1><p class="text-muted mb-0">View your fine history and unpaid balance.</p></div></div>
<div class="alert alert-<?php echo $totalUnpaid>0?'warning':'success'; ?>">
  Unpaid balance: <strong>Rs. <?php echo e(money_fmt($totalUnpaid)); ?></strong>
  <?php echo $totalUnpaid>0 ? ' (Please contact the librarian to pay.)' : ' — No pending fines.'; ?>
</div>
<div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>ID</th><th>Book</th><th>Due</th><th>Returned</th><th>Amount</th><th>Status</th><th>Paid At</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td>#<?php echo (int)$r['fine_id']; ?></td><td><?php echo e($r['title']); ?></td>
    <td><?php echo e(format_date($r['due_date'])); ?></td><td><?php echo e(format_date($r['return_date'])); ?></td>
    <td>Rs. <?php echo e(money_fmt($r['amount'])); ?></td><td><?php echo status_badge($r['paid_status']); ?></td>
    <td><?php echo e(format_datetime($r['paid_at'])); ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No fines.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
