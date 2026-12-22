<?php
// Optional SMTP configuration for real email reminders.
// Copy to config/mail.php to enable. If absent, reminders are logged in the database only.
return [
    'enabled' => false,
    'from_email' => 'library@example.com',
    'from_name' => 'Library Management System',
    'smtp_host' => 'smtp.example.com',
    'smtp_port' => 587,
    'smtp_user' => '',
    'smtp_pass' => '',
    'smtp_secure' => 'tls',
];
