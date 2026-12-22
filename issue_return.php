<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian']);
set_active_nav('issue_return');
ensure_overdue_status($pdo);

$books = $pdo->query('SELECT book_id, title, author, available_copies, total_copies FROM books ORDER BY title ASC')->fetchAll();
$members = $pdo->query("SELECT m.member_id, m.member_code, u.name, u.email FROM members m
    JOIN users u ON u.user_id=m.user_id WHERE u.status='active' ORDER BY u.name ASC")->fetchAll();
$activeLoans = $pdo->query("SELECT l.loan_id, l.issue_date, l.due_date, l.status, b.title, b.isbn, u.name AS member_name, m.member_code
    FROM loans l JOIN books b ON b.book_id=l.book_id
    JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
    WHERE l.return_date IS NULL ORDER BY l.due_date ASC, l.loan_id DESC")->fetchAll();

$defaultDueDays = (int)get_setting($pdo, 'loan_days', 14);
$defaultDueDate = date('Y-m-d', strtotime("+{$defaultDueDays} days"));
$pageTitle = 'Issue / Return';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">Issue / Return</h1><p class="text-muted mb-0">Issue books to members and process returns with fine calculation.</p></div>
</div>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
      <h2 class="h6 mb-3">Issue Book</h2>
      <form method="post" action="<?php echo e(url_for('/actions/issue_action.php')); ?>">
        <?php echo csrf_field(); ?>
        <div class="mb-3"><label class="form-label">Member *</label><select name="member_id" class="form-select" required>
          <option value="">Select member</option>
          <?php foreach ($members as $m): ?>
            <option value="<?php echo (int)$m['member_id']; ?>"><?php echo e($m['name'] . ' (' . $m['member_code'] . ' - ' . $m['email'] . ')'); ?></option>
          <?php endforeach; ?>
        </select></div>
        <div class="mb-3"><label class="form-label">Book *</label><select name="book_id" class="form-select" required>
          <option value="">Select book</option>
          <?php foreach ($books as $b): ?>
            <option value="<?php echo (int)$b['book_id']; ?>" <?php echo ((int)$b['available_copies'] <= 0) ? 'disabled' : ''; ?>>
              <?php echo e($b['title'] . ' — ' . $b['author'] . ' (Avail: ' . $b['available_copies'] . '/' . $b['total_copies'] . ')'); ?>
            </option>
          <?php endforeach; ?>
        </select><div class="form-text">Books with no available copies are disabled.</div></div>
        <div class="mb-3"><label class="form-label">Due Date *</label><input type="date" name="due_date" class="form-control" required value="<?php echo e($defaultDueDate); ?>"></div>
        <div class="mb-3"><label class="form-label">Notes (optional)</label><input name="notes" class="form-control" maxlength="255" placeholder="Optional note"></div>
        <button class="btn btn-primary w-100"><i class="bi bi-box-arrow-right me-1"></i>Issue Book</button>
      </form>
    </div></div>
    <div class="card border-0 shadow-sm"><div class="card-body">
      <h2 class="h6 mb-2">Business Rules</h2>
      <ul class="small text-muted mb-0 ps-3">
        <li>Issue uses a MySQL transaction (loan insert + stock decrement).</li>
        <li>Only active members can borrow books.</li>
        <li>Available copies must be greater than 0.</li>
        <li>Return auto-calculates a fine for overdue days using the configured fine/day.</li>
      </ul>
    </div></div>
  </div>
  <div class="col-lg-7"><div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Active Loans (Return)</strong>
      <span class="badge text-bg-light border"><?php echo count($activeLoans); ?> active</span></div>
    <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Loan</th><th>Book</th><th>Member</th><th>Due</th><th>Status</th><th class="no-print">Action</th></tr></thead>
      <tbody>
        <?php foreach ($activeLoans as $l): ?>
          <?php $isOverdue = strtotime($l['due_date']) < strtotime(date('Y-m-d')); ?>
          <tr>
            <td>#<?php echo (int)$l['loan_id']; ?><div class="small text-muted"><?php echo e(format_date($l['issue_date'])); ?></div></td>
            <td><div class="fw-semibold"><?php echo e($l['title']); ?></div><div class="small text-muted"><?php echo e($l['isbn']); ?></div></td>
            <td><?php echo e($l['member_name']); ?><div class="small text-muted"><?php echo e($l['member_code']); ?></div></td>
            <td><?php echo e(format_date($l['due_date'])); ?></td>
            <td><?php echo $isOverdue ? '<span class="badge text-bg-danger">Overdue</span>' : '<span class="badge text-bg-warning">Issued</span>'; ?></td>
            <td class="no-print">
              <form method="post" action="<?php echo e(url_for('/actions/return_action.php')); ?>" onsubmit="return confirm('Mark this book as returned?');">
                <?php echo csrf_field(); ?><input type="hidden" name="loan_id" value="<?php echo (int)$l['loan_id']; ?>">
                <button class="btn btn-sm btn-success">Return</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$activeLoans): ?><tr><td colspan="6" class="text-center text-muted py-4">No active loans.</td></tr><?php endif; ?>
      </tbody>
    </table></div></div>
  </div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
