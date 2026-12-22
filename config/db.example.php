<?php
// Copy this file to config/db.php and adjust credentials for your local MySQL/XAMPP setup.
declare(strict_types=1);

$DB_HOST = '127.0.0.1';
$DB_NAME = 'lms_db';
$DB_USER = 'root';
$DB_PASS = ''; // XAMPP default is an empty password
$DB_CHARSET = 'utf8mb4';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHARSET}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed. Check config/db.php and ensure MySQL is running and lms_db is imported.');
}
