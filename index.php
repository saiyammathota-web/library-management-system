<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!is_logged_in()) {
    redirect(url_for('/login.php'));
}
redirect(current_role() === 'member' ? url_for('/member_dashboard.php') : url_for('/dashboard.php'));
