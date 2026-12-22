<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
set_active_nav('profile');

$user = current_user();
$stmt = $pdo->prepare('SELECT user_id, name, email, role, status, created_at FROM users WHERE user_id = ?');
$stmt->execute([$user['user_id']]);
$dbUser = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)post('name'));
    $password = (string)post('password');
    $confirm = (string)post('confirm_password');

    if ($name === '') {
        flash('danger', 'Name is required.');
    } elseif ($password !== '' && strlen($password) < 6) {
        flash('danger', 'Password must be at least 6 characters.');
    } elseif ($password !== $confirm) {
        flash('danger', 'Passwords do not match.');
    } else {
        if ($password !== '') {
            $pdo->prepare('UPDATE users SET name = ?, password_hash = ? WHERE user_id = ?')
                ->execute([$name, password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
        } else {
            $pdo->prepare('UPDATE users SET name = ? WHERE user_id = ?')
                ->execute([$name, $user['user_id']]);
        }
        $_SESSION['user']['name'] = $name;
        flash('success', 'Profile updated.');
        redirect(url_for('/profile.php'));
    }
    redirect(url_for('/profile.php'));
}

$pageTitle = 'Profile';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header"><div><h1 class="h3 mb-1">My Profile</h1><p class="text-muted mb-0">Manage your account details and password.</p></div></div>
<div class="row g-4">
  <div class="col-lg-5"><div class="card border-0 shadow-sm"><div class="card-body">
    <h2 class="h6 text-muted mb-3">Account Info</h2>
    <dl class="row mb-0">
      <dt class="col-sm-4">Name</dt><dd class="col-sm-8"><?php echo e($dbUser['name']); ?></dd>
      <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?php echo e($dbUser['email']); ?></dd>
      <dt class="col-sm-4">Role</dt><dd class="col-sm-8"><?php echo status_badge($dbUser['role']); ?></dd>
      <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?php echo status_badge($dbUser['status']); ?></dd>
      <dt class="col-sm-4">Joined</dt><dd class="col-sm-8"><?php echo e(format_datetime($dbUser['created_at'])); ?></dd>
    </dl>
  </div></div></div>
  <div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-body">
    <h2 class="h6 text-muted mb-3">Update Profile</h2>
    <form method="post">
      <?php echo csrf_field(); ?>
      <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" required value="<?php echo e($dbUser['name']); ?>"></div>
      <div class="mb-3"><label class="form-label">New Password <span class="text-muted">(leave blank to keep current)</span></label><input type="password" name="password" class="form-control" minlength="6"></div>
      <div class="mb-3"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" minlength="6"></div>
      <button class="btn btn-primary">Save Changes</button>
    </form>
  </div></div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
