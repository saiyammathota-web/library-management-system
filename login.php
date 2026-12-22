<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(url_for('/index.php'));
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)post('email'));
    $password = (string)post('password');

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } elseif ($user['status'] !== 'active') {
            $error = 'Your account is inactive. Please contact the administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id' => (int)$user['user_id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect(url_for('/index.php'));
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | <?php echo e($appName); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?php echo e(url_for('/assets/css/style.css')); ?>" rel="stylesheet">
</head>
<body>
  <div class="container">
    <div class="login-wrap">
      <div class="text-center mb-4">
        <i class="bi bi-book-half fs-1 text-primary"></i>
        <h1 class="h3 mb-1 mt-2">Library Management System</h1>
        <p class="text-muted mb-0">Sign in to continue</p>
      </div>
      <div class="card shadow-sm border-0">
        <div class="card-body p-4">
          <?php if ($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
          <?php foreach (get_flashes() as $f): ?>
            <div class="alert alert-<?php echo e($f['type']); ?>"><?php echo e($f['message']); ?></div>
          <?php endforeach; ?>
          <form method="post">
            <?php echo csrf_field(); ?>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required value="<?php echo e($email); ?>" placeholder="you@example.com">
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required placeholder="Enter password">
            </div>
            <button class="btn btn-primary w-100" type="submit">Login</button>
          </form>
        </div>
      </div>
      <div class="card border-0 mt-3">
        <div class="card-body small text-muted">
          <div class="fw-semibold mb-1 text-dark">Demo accounts (after importing seed.sql)</div>
          <div>Admin: <code>admin@library.com</code> / <code>password</code></div>
          <div>Librarian: <code>librarian@library.com</code> / <code>password</code></div>
          <div>Member: <code>member@library.com</code> / <code>password</code></div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
