<?php
if (!isset($appName)) { $appName = 'Library Management System'; }
$user = current_user();
$role = $user['role'] ?? null;
$flashes = get_flashes();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e(($pageTitle ?? 'Dashboard') . ' | ' . $appName); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?php echo e(url_for('/assets/css/style.css')); ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm no-print">
  <div class="container-fluid container-page">
    <a class="navbar-brand fw-semibold" href="<?php echo e(url_for('/index.php')); ?>">
      <i class="bi bi-book-half me-2"></i><?php echo e($appName); ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php if ($role === 'admin' || $role === 'librarian'): ?>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('dashboard'); ?>" href="<?php echo e(url_for('/dashboard.php')); ?>">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('books'); ?>" href="<?php echo e(url_for('/books.php')); ?>">Books</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('categories'); ?>" href="<?php echo e(url_for('/categories.php')); ?>">Categories</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('members'); ?>" href="<?php echo e(url_for('/members.php')); ?>">Members</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('issue_return'); ?>" href="<?php echo e(url_for('/issue_return.php')); ?>">Issue/Return</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('loans'); ?>" href="<?php echo e(url_for('/loans.php')); ?>">Loans</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('reservations'); ?>" href="<?php echo e(url_for('/reservations.php')); ?>">Reservations</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('fines'); ?>" href="<?php echo e(url_for('/fines.php')); ?>">Fines</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('reminders'); ?>" href="<?php echo e(url_for('/reminders.php')); ?>">Reminders</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('reports'); ?>" href="<?php echo e(url_for('/reports.php')); ?>">Reports</a></li>
          <?php if ($role === 'admin'): ?>
            <li class="nav-item"><a class="nav-link <?php echo active_nav('users'); ?>" href="<?php echo e(url_for('/users.php')); ?>">Users</a></li>
          <?php endif; ?>
        <?php elseif ($role === 'member'): ?>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('member_dashboard'); ?>" href="<?php echo e(url_for('/member_dashboard.php')); ?>">My Dashboard</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('books'); ?>" href="<?php echo e(url_for('/books.php')); ?>">Browse Books</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('my_loans'); ?>" href="<?php echo e(url_for('/my_loans.php')); ?>">My Loans</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('my_reservations'); ?>" href="<?php echo e(url_for('/my_reservations.php')); ?>">My Reservations</a></li>
          <li class="nav-item"><a class="nav-link <?php echo active_nav('my_fines'); ?>" href="<?php echo e(url_for('/my_fines.php')); ?>">My Fines</a></li>
        <?php endif; ?>
      </ul>
      <div class="d-flex align-items-center gap-2 text-white">
        <?php if ($user): ?>
          <span class="small d-none d-xl-inline"><?php echo e($user['name']); ?></span>
          <span class="badge text-bg-light text-uppercase"><?php echo e($user['role']); ?></span>
          <a class="btn btn-outline-light btn-sm" href="<?php echo e(url_for('/profile.php')); ?>">Profile</a>
          <a class="btn btn-light btn-sm" href="<?php echo e(url_for('/logout.php')); ?>">Logout</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<main class="py-4">
  <div class="container-page">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?php echo e($f['type']); ?> alert-dismissible fade show" role="alert">
        <?php echo e($f['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endforeach; ?>
