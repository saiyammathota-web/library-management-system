<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['member']);
set_active_nav('my_loans');
ensure_overdue_status($pdo);
$memberId = current_member_id($pdo);
if (!$memberId) { flash('danger', 'Member profile not found.'); redirect(url_for('/logout.php')); }

$stmt = $pdo->prepare("SELECT l.*, b.title, b.author, b.isbn, f.amount AS fine_db, f.paid_status
    FROM loans l JOIN books b ON b.book_id=l.book_id
    LEFT JOIN fines f ON f.loan_id=l.loan_id
    WHERE l.member_id=? ORDER BY l.loan_id DESC");
$stmt->execute([$memberId]);
$rows = $stmt->fetchAll();

$pageTitle = 'My Loans';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">My Loans</h1><p class="text-muted mb-0">Your borrowing history and due dates.</p></div>
  <div class="no-print"><button class="btn btn-outline-primary" onclick="window.print()">Print</button></div>
</div>
<div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>ID</th><th>Book</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th><th>Fine</th></tr></thead><tbody>
<?php foreach ($rows as $l): ?>
  <?php $fineAmt = $l['fine_db'] !== null ? $l['fine_db'] : $l['fine_amount']; ?>
  <tr><td>#<?php echo (int)$l['loan_id']; ?></td>
    <td><div class="fw-semibold"><?php echo e($l['title']); ?></div><div class="small text-muted"><?php echo e($l['author']); ?></div></td>
    <td><?php echo e(format_date($l['issue_date'])); ?></td><td><?php echo e(format_date($l['due_date'])); ?></td>
    <td><?php echo e(format_date($l['return_date'])); ?></td><td><?php echo status_badge($l['status']); ?></td>
    <td><?php if ((float)$fineAmt > 0): ?>Rs. <?php echo e(money_fmt($fineAmt)); ?><div class="small text-muted"><?php echo e($l['paid_status'] ?? 'unpaid'); ?></div><?php else: ?>-<?php endif; ?></td>
  </tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No loans found.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
