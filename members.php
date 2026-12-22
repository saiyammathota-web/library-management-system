<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin', 'librarian']);
set_active_nav('members');

$action = (string)get('action', 'list');
$id = (int)get('id');

function generate_member_code(PDO $pdo): string {
    $n = (int)db_scalar($pdo, 'SELECT COUNT(*) FROM members') + 1;
    do {
        $code = 'MEM-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
        $exists = db_scalar($pdo, 'SELECT COUNT(*) FROM members WHERE member_code = ?', [$code]);
        $n++;
    } while ($exists);
    return $code;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $formAction = (string)post('form_action');

    if ($formAction === 'save') {
        $memberId = (int)post('member_id');
        $name = trim((string)post('name'));
        $email = trim((string)post('email'));
        $phone = trim((string)post('phone'));
        $address = trim((string)post('address'));
        $memberCode = trim((string)post('member_code'));
        $status = (string)post('status') === 'inactive' ? 'inactive' : 'active';
        $password = (string)post('password');

        if ($name === '' || $email === '') {
            flash('danger', 'Name and email are required.');
            redirect(url_for('/members.php' . ($memberId ? '?action=edit&id=' . $memberId : '?action=add')));
        }
        try {
            $pdo->beginTransaction();
            if ($memberId > 0) {
                $stmt = $pdo->prepare('SELECT m.*, u.user_id FROM members m JOIN users u ON u.user_id=m.user_id WHERE m.member_id=?');
                $stmt->execute([$memberId]);
                $existing = $stmt->fetch();
                if (!$existing) throw new RuntimeException('Member not found.');
                $pdo->prepare('UPDATE users SET name=?, email=?, status=? WHERE user_id=?')->execute([$name, $email, $status, $existing['user_id']]);
                if ($password !== '') {
                    if (strlen($password) < 6) throw new RuntimeException('Password must be at least 6 characters.');
                    $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $existing['user_id']]);
                }
                $pdo->prepare('UPDATE members SET member_code=?, phone=?, address=? WHERE member_id=?')
                    ->execute([$memberCode ?: $existing['member_code'], $phone ?: null, $address ?: null, $memberId]);
                $pdo->commit();
                flash('success', 'Member updated.');
            } else {
                if (strlen($password) < 6) throw new RuntimeException('Member password must be at least 6 characters.');
                $pdo->prepare('INSERT INTO users (name,email,password_hash,role,status) VALUES (?,?,?,?,?)')
                    ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'member', $status]);
                $userId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO members (user_id, member_code, phone, address) VALUES (?,?,?,?)')
                    ->execute([$userId, $memberCode ?: generate_member_code($pdo), $phone ?: null, $address ?: null]);
                $pdo->commit();
                flash('success', 'Member created. Login email: ' . $email);
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $msg = ($e instanceof RuntimeException) ? $e->getMessage() : 'Could not save member.';
            if ($e instanceof PDOException && stripos($e->getMessage(), 'Duplicate') !== false) $msg = 'Email or member code already exists.';
            flash('danger', $msg);
            redirect(url_for('/members.php' . ($memberId ? '?action=edit&id=' . $memberId : '?action=add')));
        }
        redirect(url_for('/members.php'));
    }

    if ($formAction === 'delete') {
        $memberId = (int)post('member_id');
        $stmt = $pdo->prepare('SELECT user_id FROM members WHERE member_id=?');
        $stmt->execute([$memberId]);
        $row = $stmt->fetch();
        if ($row) {
            $active = (int)db_scalar($pdo, 'SELECT COUNT(*) FROM loans WHERE member_id=? AND return_date IS NULL', [$memberId]);
            if ($active > 0) {
                flash('danger', 'Cannot delete a member with active loans.');
            } else {
                $pdo->prepare('DELETE FROM users WHERE user_id=?')->execute([$row['user_id']]); // cascades to members
                flash('success', 'Member deleted.');
            }
        }
        redirect(url_for('/members.php'));
    }
}

$editRow = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare('SELECT m.*, u.name, u.email, u.status FROM members m JOIN users u ON u.user_id=m.user_id WHERE m.member_id=?');
    $stmt->execute([$id]);
    $editRow = $stmt->fetch();
    if (!$editRow) { flash('danger', 'Member not found.'); redirect(url_for('/members.php')); }
}

$q = trim((string)get('q'));
$params = [];
$sql = "SELECT m.*, u.name, u.email, u.status,
    (SELECT COUNT(*) FROM loans l WHERE l.member_id=m.member_id AND l.return_date IS NULL) AS active_loans
    FROM members m JOIN users u ON u.user_id=m.user_id";
if ($q !== '') {
    $sql .= ' WHERE (u.name LIKE ? OR u.email LIKE ? OR m.member_code LIKE ? OR m.phone LIKE ?)';
    $params = ["%$q%", "%$q%", "%$q%", "%$q%"];
}
$sql .= ' ORDER BY m.member_id DESC';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$members = $stmt->fetchAll();

$pageTitle = 'Members';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1 class="h3 mb-1">Members</h1><p class="text-muted mb-0">Manage members and their login accounts.</p></div>
  <div class="no-print"><a class="btn btn-primary" href="<?php echo e(url_for('/members.php?action=add')); ?>"><i class="bi bi-plus-lg me-1"></i>Add Member</a></div>
</div>

<?php if ($action === 'add' || ($action === 'edit' && $editRow)): ?>
<div class="card border-0 shadow-sm mb-4"><div class="card-body">
  <h2 class="h6 mb-3"><?php echo $editRow ? 'Edit Member' : 'Add New Member'; ?></h2>
  <form method="post" class="row g-3">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="form_action" value="save">
    <input type="hidden" name="member_id" value="<?php echo (int)($editRow['member_id'] ?? 0); ?>">
    <div class="col-md-4"><label class="form-label">Full Name *</label><input name="name" class="form-control" required value="<?php echo e($editRow['name'] ?? ''); ?>"></div>
    <div class="col-md-4"><label class="form-label">Email (login) *</label><input type="email" name="email" class="form-control" required value="<?php echo e($editRow['email'] ?? ''); ?>"></div>
    <div class="col-md-4"><label class="form-label">Member Code</label><input name="member_code" class="form-control" value="<?php echo e($editRow['member_code'] ?? ''); ?>" placeholder="Auto-generated if blank"></div>
    <div class="col-md-4"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?php echo e($editRow['phone'] ?? ''); ?>"></div>
    <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select">
      <option value="active" <?php echo (($editRow['status'] ?? 'active')==='active')?'selected':''; ?>>Active</option>
      <option value="inactive" <?php echo (($editRow['status'] ?? '')==='inactive')?'selected':''; ?>>Inactive</option>
    </select></div>
    <div class="col-md-4"><label class="form-label"><?php echo $editRow ? 'New Password (optional)' : 'Password *'; ?></label>
      <input type="password" name="password" class="form-control" <?php echo $editRow ? '' : 'required'; ?> minlength="6" placeholder="<?php echo $editRow ? 'Leave blank to keep current' : 'Min 6 characters'; ?>"></div>
    <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?php echo e($editRow['address'] ?? ''); ?></textarea></div>
    <div class="col-12 d-flex gap-2"><button class="btn btn-primary"><?php echo $editRow ? 'Update Member' : 'Create Member'; ?></button>
      <a class="btn btn-outline-secondary" href="<?php echo e(url_for('/members.php')); ?>">Cancel</a></div>
  </form>
</div></div>
<?php endif; ?>

<div class="card border-0 shadow-sm"><div class="card-body">
  <form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-9"><input class="form-control" name="q" placeholder="Search name, email, code, phone..." value="<?php echo e($q); ?>"></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-outline-primary w-100">Search</button><a class="btn btn-outline-secondary" href="<?php echo e(url_for('/members.php')); ?>">Reset</a></div>
  </form>
  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead class="table-light"><tr><th>Code</th><th>Name</th><th>Email</th><th>Phone</th><th>Active Loans</th><th>Status</th><th class="no-print">Actions</th></tr></thead>
    <tbody>
      <?php foreach ($members as $m): ?>
        <tr><td><code><?php echo e($m['member_code']); ?></code></td><td><?php echo e($m['name']); ?></td><td><?php echo e($m['email']); ?></td>
          <td><?php echo e($m['phone'] ?: '-'); ?></td><td><?php echo (int)$m['active_loans']; ?></td><td><?php echo status_badge($m['status']); ?></td>
          <td class="no-print">
            <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url_for('/members.php?action=edit&id=' . $m['member_id'])); ?>">Edit</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete this member and their login?');">
              <?php echo csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="member_id" value="<?php echo (int)$m['member_id']; ?>">
              <button class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
          </td></tr>
      <?php endforeach; ?>
      <?php if (!$members): ?><tr><td colspan="7" class="text-center text-muted py-4">No members found.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
