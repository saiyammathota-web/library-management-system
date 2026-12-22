<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian']);
set_active_nav('reservations');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $formAction = (string)post('form_action');
    $reservationId = (int)post('reservation_id');
    if ($reservationId > 0) {
        if ($formAction === 'fulfill') {
            $pdo->prepare("UPDATE reservations SET status='fulfilled', fulfilled_at=NOW() WHERE reservation_id=? AND status='pending'")
                ->execute([$reservationId]);
            flash('success', 'Reservation marked as fulfilled.');
        } elseif ($formAction === 'cancel') {
            $pdo->prepare("UPDATE reservations SET status='cancelled', fulfilled_at=NOW() WHERE reservation_id=? AND status='pending'")
                ->execute([$reservationId]);
            flash('success', 'Reservation cancelled.');
        }
    }
    redirect(url_for('/reservations.php'));
}

$status = (string)get('status');
$q = trim((string)get('q'));
$where = []; $params = [];
if (in_array($status, ['pending','fulfilled','cancelled'], true)) { $where[] = 'r.status=?'; $params[] = $status; }
if ($q !== '') {
    $where[] = '(b.title LIKE ? OR u.name LIKE ? OR m.member_code LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
$sql = "SELECT r.*, b.title, b.available_copies, u.name AS member_name, m.member_code
    FROM reservations r JOIN books b ON b.book_id=r.book_id
    JOIN members m ON m.member_id=r.member_id JOIN users u ON u.user_id=m.user_id";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY (r.status = "pending") DESC, r.reserved_at DESC LIMIT 200';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Reservations';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header"><div><h1 class="h3 mb-1">Reservations</h1><p class="text-muted mb-0">Manage member hold requests and fulfillment queue.</p></div></div>
<div class="card border-0 shadow-sm"><div class="card-body">
  <form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-6"><input class="form-control" name="q" placeholder="Search book or member..." value="<?php echo e($q); ?>"></div>
    <div class="col-md-3"><select name="status" class="form-select">
      <option value="">All statuses</option>
      <option value="pending" <?php echo $status==='pending'?'selected':''; ?>>Pending</option>
      <option value="fulfilled" <?php echo $status==='fulfilled'?'selected':''; ?>>Fulfilled</option>
      <option value="cancelled" <?php echo $status==='cancelled'?'selected':''; ?>>Cancelled</option>
    </select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-outline-primary w-100">Filter</button><a class="btn btn-outline-secondary" href="<?php echo e(url_for('/reservations.php')); ?>">Reset</a></div>
  </form>
  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead class="table-light"><tr><th>ID</th><th>Book</th><th>Member</th><th>Reserved At</th><th>Status</th><th>Availability</th><th class="no-print">Actions</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td>#<?php echo (int)$r['reservation_id']; ?></td>
          <td><?php echo e($r['title']); ?></td>
          <td><?php echo e($r['member_name']); ?><div class="small text-muted"><?php echo e($r['member_code']); ?></div></td>
          <td><?php echo e(format_datetime($r['reserved_at'])); ?></td>
          <td><?php echo status_badge($r['status']); ?></td>
          <td><?php echo (int)$r['available_copies'] > 0 ? '<span class="text-success">Available</span>' : '<span class="text-muted">Not available</span>'; ?></td>
          <td class="no-print">
            <?php if ($r['status'] === 'pending'): ?>
              <form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="reservation_id" value="<?php echo (int)$r['reservation_id']; ?>"><input type="hidden" name="form_action" value="fulfill"><button class="btn btn-sm btn-outline-success">Fulfill</button></form>
              <form method="post" class="d-inline" onsubmit="return confirm('Cancel this reservation?');"><?php echo csrf_field(); ?><input type="hidden" name="reservation_id" value="<?php echo (int)$r['reservation_id']; ?>"><input type="hidden" name="form_action" value="cancel"><button class="btn btn-sm btn-outline-danger">Cancel</button></form>
            <?php else: ?><span class="text-muted small">-</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No reservations found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
