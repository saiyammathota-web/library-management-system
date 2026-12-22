<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role(['admin']);
set_active_nav('users');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $formAction = (string)post('form_action');

    if ($formAction === 'save') {
        $userId = (int)post('user_id');
        $name = trim((string)post('name'));
        $email = trim((string)post('email'));
        $role = in_array((string)post('role'), ['admin','librarian'], true) ? (string)post('role') : 'librarian';
        $status = (string)post('status') === 'inactive' ? 'inactive' : 'active';
        $password = (string)post('password');

        if ($name === '' || $email === '') {
            flash('danger', 'Name and email are required.'); redirect(url_for('/users.php'));
        }
        if ($password !== '' && strlen($password) < 6) {
            flash('danger', 'Password must be at least 6 characters.'); redirect(url_for('/users.php'));
        }
        try {
            if ($userId > 0) {
                $pdo->prepare("UPDATE users SET name=?, email=?, role=?, status=? WHERE user_id=? AND role IN ('admin','librarian')")
                    ->execute([$name, $email, $role, $status, $userId]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                }
                flash('success', 'User updated.');
            } else {
                if ($password === '') { flash('danger', 'Password is required for new users.'); redirect(url_for('/users.php')); }
                $pdo->prepare('INSERT INTO users (name,email,password_hash,role,status) VALUES (?,?,?,?,?)')
                    ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
                flash('success', 'User created.');
            }
        } catch (PDOException $e) {
            flash('danger', 'Could not save user. Email may already exist.');
        }
        redirect(url_for('/users.php'));
    }

    if ($formAction === 'delete') {
        $userId = (int)post('user_id');
        if ($userId === (int)current_user()['user_id']) {
            flash('danger', 'You cannot delete your own account.');
        } else {
            $pdo->prepare("DELETE FROM users WHERE user_id=? AND role IN ('admin','librarian')")->execute([$userId]);
            flash('success', 'User deleted.');
        }
        redirect(url_for('/users.php'));
    }
}

$editRow = null;
$editId = (int)get('edit');
if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT user_id,name,email,role,status FROM users WHERE user_id=? AND role IN ('admin','librarian')");
    $stmt->execute([$editId]);
    $editRow = $stmt->fetch();
}

$users = $pdo->query("SELECT user_id,name,email,role,status,created_at FROM users WHERE role IN ('admin','librarian') ORDER BY role, name")->fetchAll();
$pageTitle = 'Users';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header"><div><h1 class="h3 mb-1">Staff Users</h1><p class="text-muted mb-0">Manage Admin and Librarian accounts.</p></div></div>
<div class="row g-4">
  <div class="col-lg-4"><div class="card border-0 shadow-sm"><div class="card-body">
    <h2 class="h6 mb-3"><?php echo $editRow ? 'Edit User' : 'Add Staff User'; ?></h2>
    <form method="post">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="form_action" value="save">
      <input type="hidden" name="user_id" value="<?php echo (int)($editRow['user_id'] ?? 0); ?>">
      <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" required value="<?php echo e($editRow['name'] ?? ''); ?>"></div>
      <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required value="<?php echo e($editRow['email'] ?? ''); ?>"></div>
      <div class="mb-3"><label class="form-label">Role</label><select name="role" class="form-select">
        <option value="librarian" <?php echo (($editRow['role'] ?? '')==='librarian')?'selected':''; ?>>Librarian</option>
        <option value="admin" <?php echo (($editRow['role'] ?? '')==='admin')?'selected':''; ?>>Admin</option>
      </select></div>
      <div class="mb-3"><label class="form-label">Status</label><select name="status" class="form-select">
        <option value="active" <?php echo (($editRow['status'] ?? 'active')==='active')?'selected':''; ?>>Active</option>
        <option value="inactive" <?php echo (($editRow['status'] ?? '')==='inactive')?'selected':''; ?>>Inactive</option>
      </select></div>
      <div class="mb-3"><label class="form-label"><?php echo $editRow ? 'New Password (optional)' : 'Password *'; ?></label>
        <input type="password" name="password" class="form-control" <?php echo $editRow?'':'required'; ?> minlength="6"></div>
      <div class="d-flex gap-2"><button class="btn btn-primary"><?php echo $editRow?'Update':'Create'; ?></button>
        <?php if($editRow): ?><a class="btn btn-outline-secondary" href="<?php echo e(url_for('/users.php')); ?>">Cancel</a><?php endif; ?></div>
    </form>
  </div></div></div>
  <div class="col-lg-8"><div class="card border-0 shadow-sm"><div class="card-body">
    <div class="table-responsive"><table class="table table-hover align-middle">
      <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th class="no-print">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr><td><?php echo e($u['name']); ?><?php if ((int)$u['user_id']===(int)current_user()['user_id']): ?> <span class="badge text-bg-info">You</span><?php endif; ?></td>
            <td><?php echo e($u['email']); ?></td><td><?php echo status_badge($u['role']); ?></td><td><?php echo status_badge($u['status']); ?></td>
            <td><?php echo e(format_date($u['created_at'])); ?></td>
            <td class="no-print"><a class="btn btn-sm btn-outline-primary" href="<?php echo e(url_for('/users.php?edit=' . $u['user_id'])); ?>">Edit</a>
              <?php if ((int)$u['user_id'] !== (int)current_user()['user_id']): ?>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this user?');">
                <?php echo csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="user_id" value="<?php echo (int)$u['user_id']; ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
              <?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div></div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
