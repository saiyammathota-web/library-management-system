<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['member']);
set_active_nav('my_reservations');
$memberId = current_member_id($pdo);
if (!$memberId) { flash('danger', 'Member profile not found.'); redirect(url_for('/logout.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $reservationId = (int)post('reservation_id');
    if ((string)post('form_action') === 'cancel' && $reservationId > 0) {
        $pdo->prepare("UPDATE reservations SET status='cancelled', fulfilled_at=NOW()
            WHERE reservation_id=? AND member_id=? AND status='pending'")
            ->execute([$reservationId, $memberId]);
        flash('success', 'Reservation cancelled.');
    }
    redirect(url_for('/my_reservations.php'));
}

$stmt = $pdo->prepare('SELECT r.*, b.title, b.author, b.available_copies FROM reservations r
    JOIN books b ON b.book_id=r.book_id WHERE r.member_id=? ORDER BY r.reserved_at DESC');
$stmt->execute([$memberId]);
$rows = $stmt->fetchAll();

$pageTitle = 'My Reservations';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">My Reservations</h1><p class="text-muted mb-0">Track your book hold requests.</p></div>
  <div class="no-print"><a class="btn btn-primary" href="<?php echo e(url_for('/books.php?availability=unavailable')); ?>">Out-of-Stock Books</a></div>
</div>
<div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>ID</th><th>Book</th><th>Reserved At</th><th>Status</th><th>Availability</th><th class="no-print">Action</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td>#<?php echo (int)$r['reservation_id']; ?></td>
    <td><div class="fw-semibold"><?php echo e($r['title']); ?></div><div class="small text-muted"><?php echo e($r['author']); ?></div></td>
    <td><?php echo e(format_datetime($r['reserved_at'])); ?></td><td><?php echo status_badge($r['status']); ?></td>
    <td><?php echo (int)$r['available_copies'] > 0 ? '<span class="text-success">Available now</span>' : '<span class="text-muted">Waiting</span>'; ?></td>
    <td class="no-print"><?php if ($r['status']==='pending'): ?>
      <form method="post" class="d-inline" onsubmit="return confirm('Cancel this reservation?');">
        <?php echo csrf_field(); ?><input type="hidden" name="form_action" value="cancel"><input type="hidden" name="reservation_id" value="<?php echo (int)$r['reservation_id']; ?>">
        <button class="btn btn-sm btn-outline-danger">Cancel</button>
      </form><?php else: ?>-<?php endif; ?></td>
  </tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No reservations yet.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
