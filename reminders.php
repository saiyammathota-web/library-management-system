<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian']);
set_active_nav('reminders');
ensure_overdue_status($pdo);

$dueSoonDays = (int)get_setting($pdo, 'due_soon_days', 2);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $formAction = (string)post('form_action');

    if ($formAction === 'save_settings') {
        $loanDays = max(1, (int)post('loan_days'));
        $finePerDay = max(0, (float)post('fine_per_day'));
        $dueSoon = max(0, (int)post('due_soon_days'));
        set_setting($pdo, 'loan_days', (string)$loanDays);
        set_setting($pdo, 'fine_per_day', (string)$finePerDay);
        set_setting($pdo, 'due_soon_days', (string)$dueSoon);
        flash('success', 'Circulation settings saved.');
        redirect(url_for('/reminders.php'));
    }

    if ($formAction === 'send_reminders') {
        $type = (string)post('reminder_type') === 'due_soon' ? 'due_soon' : 'overdue';
        $wantedEmail = (string)post('channel') === 'email';
        $mailConfig = file_exists(__DIR__ . '/config/mail.php')
            ? (require __DIR__ . '/config/mail.php')
            : (require __DIR__ . '/config/mail.example.php');
        $emailEnabled = is_array($mailConfig) && !empty($mailConfig['enabled']);
        $channel = ($wantedEmail && $emailEnabled) ? 'email' : 'system';

        if ($type === 'overdue') {
            $stmt = $pdo->prepare("SELECT l.loan_id, l.member_id, l.due_date, b.title, u.name AS member_name, u.email
                FROM loans l JOIN books b ON b.book_id=l.book_id
                JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
                WHERE l.return_date IS NULL AND l.due_date < CURDATE()");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("SELECT l.loan_id, l.member_id, l.due_date, b.title, u.name AS member_name, u.email
                FROM loans l JOIN books b ON b.book_id=l.book_id
                JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
                WHERE l.return_date IS NULL AND l.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)");
            $stmt->execute([$dueSoonDays]);
        }
        $targets = $stmt->fetchAll();

        $insert = $pdo->prepare("INSERT INTO reminder_logs (loan_id, member_id, reminder_type, channel, recipient_email, message, sent_by_user_id)
            VALUES (?,?,?,?,?,?,?)");
        $count = 0;
        foreach ($targets as $t) {
            $msg = $type === 'overdue'
                ? "Dear {$t['member_name']}, your borrowed book \"{$t['title']}\" was due on {$t['due_date']} and is overdue. Please return it to the library."
                : "Dear {$t['member_name']}, reminder: your borrowed book \"{$t['title']}\" is due on {$t['due_date']}. Please return it on time.";
            $insert->execute([$t['loan_id'], $t['member_id'], $type, $channel, $t['email'], $msg, current_user()['user_id']]);
            $count++;
        }
        $extra = ($wantedEmail && !$emailEnabled) ? ' Email delivery is not configured; reminders were logged as system reminders.' : '';
        flash('success', "Reminders processed: {$count} ({$type}, {$channel})." . $extra);
        redirect(url_for('/reminders.php'));
    }
}

$overdue = $pdo->query("SELECT l.loan_id, b.title, u.name AS member_name, u.email, l.due_date,
        DATEDIFF(CURDATE(), l.due_date) AS days_late
    FROM loans l JOIN books b ON b.book_id=l.book_id
    JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
    WHERE l.return_date IS NULL AND l.due_date < CURDATE() ORDER BY l.due_date ASC")->fetchAll();

$stmt = $pdo->prepare("SELECT l.loan_id, b.title, u.name AS member_name, u.email, l.due_date
    FROM loans l JOIN books b ON b.book_id=l.book_id
    JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
    WHERE l.return_date IS NULL AND l.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
    ORDER BY l.due_date ASC");
$stmt->execute([$dueSoonDays]);
$dueSoon = $stmt->fetchAll();

$logs = $pdo->query("SELECT r.*, u.name AS member_name, b.title, su.name AS sent_by_name
    FROM reminder_logs r JOIN members m ON m.member_id=r.member_id JOIN users u ON u.user_id=m.user_id
    JOIN loans l ON l.loan_id=r.loan_id JOIN books b ON b.book_id=l.book_id
    LEFT JOIN users su ON su.user_id=r.sent_by_user_id
    ORDER BY r.sent_at DESC LIMIT 50")->fetchAll();

$finePerDay = get_setting($pdo, 'fine_per_day', '10');
$loanDays = get_setting($pdo, 'loan_days', '14');
$pageTitle = 'Reminders';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">Reminders &amp; Settings</h1><p class="text-muted mb-0">Generate due-soon/overdue reminders and configure circulation rules.</p></div>
</div>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
      <h2 class="h6 mb-3">Circulation Settings</h2>
      <form method="post">
        <?php echo csrf_field(); ?><input type="hidden" name="form_action" value="save_settings">
        <div class="mb-3"><label class="form-label">Loan Days (default due)</label><input type="number" min="1" name="loan_days" class="form-control" value="<?php echo e((string)$loanDays); ?>"></div>
        <div class="mb-3"><label class="form-label">Fine Per Day (Rs.)</label><input type="number" min="0" step="0.01" name="fine_per_day" class="form-control" value="<?php echo e((string)$finePerDay); ?>"></div>
        <div class="mb-3"><label class="form-label">Due Soon Window (days)</label><input type="number" min="0" name="due_soon_days" class="form-control" value="<?php echo e((string)$dueSoonDays); ?>"></div>
        <button class="btn btn-primary">Save Settings</button>
      </form>
    </div></div>
    <div class="card border-0 shadow-sm"><div class="card-body">
      <h2 class="h6 mb-3">Generate Reminders</h2>
      <form method="post" class="mb-3">
        <?php echo csrf_field(); ?><input type="hidden" name="form_action" value="send_reminders"><input type="hidden" name="reminder_type" value="due_soon">
        <label class="form-label">Channel</label>
        <select name="channel" class="form-select mb-2"><option value="system">System log (default)</option><option value="email">Email (if configured)</option></select>
        <button class="btn btn-outline-warning w-100">Log Due-Soon Reminders (<?php echo count($dueSoon); ?>)</button>
      </form>
      <form method="post">
        <?php echo csrf_field(); ?><input type="hidden" name="form_action" value="send_reminders"><input type="hidden" name="reminder_type" value="overdue">
        <label class="form-label">Channel</label>
        <select name="channel" class="form-select mb-2"><option value="system">System log (default)</option><option value="email">Email (if configured)</option></select>
        <button class="btn btn-outline-danger w-100">Log Overdue Reminders (<?php echo count($overdue); ?>)</button>
      </form>
      <p class="small text-muted mt-2 mb-0">This version logs reminders in <code>reminder_logs</code>. Configure <code>config/mail.php</code> and integrate PHPMailer to deliver real emails.</p>
    </div></div>
  </div>
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white"><strong>Overdue Loans</strong></div><div class="card-body p-0">
      <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead class="table-light"><tr><th>Member</th><th>Book</th><th>Due</th><th>Late</th></tr></thead><tbody>
        <?php foreach ($overdue as $o): ?><tr><td><?php echo e($o['member_name']); ?><div class="small text-muted"><?php echo e($o['email']); ?></div></td><td><?php echo e($o['title']); ?></td><td><?php echo e(format_date($o['due_date'])); ?></td><td><span class="badge text-bg-danger"><?php echo (int)$o['days_late']; ?> day(s)</span></td></tr><?php endforeach; ?>
        <?php if (!$overdue): ?><tr><td colspan="4" class="text-center text-muted py-3">No overdue loans.</td></tr><?php endif; ?>
      </tbody></table></div></div></div>
    <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white"><strong>Due Soon (next <?php echo (int)$dueSoonDays; ?> day(s))</strong></div><div class="card-body p-0">
      <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead class="table-light"><tr><th>Member</th><th>Book</th><th>Due Date</th></tr></thead><tbody>
        <?php foreach ($dueSoon as $d): ?><tr><td><?php echo e($d['member_name']); ?><div class="small text-muted"><?php echo e($d['email']); ?></div></td><td><?php echo e($d['title']); ?></td><td><?php echo e(format_date($d['due_date'])); ?></td></tr><?php endforeach; ?>
        <?php if (!$dueSoon): ?><tr><td colspan="3" class="text-center text-muted py-3">No due-soon loans.</td></tr><?php endif; ?>
      </tbody></table></div></div></div>
    <div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>Reminder Log (latest 50)</strong></div><div class="card-body p-0">
      <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead class="table-light"><tr><th>When</th><th>Type</th><th>Member</th><th>Book</th><th>Channel</th><th>By</th></tr></thead><tbody>
        <?php foreach ($logs as $log): ?><tr><td><?php echo e(format_datetime($log['sent_at'])); ?></td><td><span class="badge text-bg-light border"><?php echo e($log['reminder_type']); ?></span></td><td><?php echo e($log['member_name']); ?></td><td><?php echo e($log['title']); ?></td><td><?php echo e($log['channel']); ?></td><td><?php echo e($log['sent_by_name'] ?? 'System'); ?></td></tr><?php endforeach; ?>
        <?php if (!$logs): ?><tr><td colspan="6" class="text-center text-muted py-3">No reminders logged yet.</td></tr><?php endif; ?>
      </tbody></table></div></div></div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
