<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$appName = 'Library Management System';

// Compute base URL from the requested script path so url_for() works from root, actions/, and exports/.
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$segments = explode('/', trim($scriptPath, '/'));
array_pop($segments); // remove script filename
if ($segments && in_array(end($segments), ['actions', 'exports'], true)) {
    array_pop($segments); // remove subfolder for action/export scripts
}
$baseUrl = $segments ? '/' . implode('/', $segments) : '';

$dbConfigPath = __DIR__ . '/../config/db.php';
if (!file_exists($dbConfigPath)) {
    http_response_code(500);
    $msg = 'Missing config/db.php. Copy config/db.example.php to config/db.php, configure MySQL, then import database/schema.sql and database/seed.sql.';
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $msg . PHP_EOL);
        exit(1);
    }
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Setup Required</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
        . '<body class="bg-light"><div class="container py-5"><div class="alert alert-warning shadow-sm">'
        . '<h4 class="alert-heading">Setup required</h4><p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<hr><p class="mb-0 small">Place the project in XAMPP <code>htdocs</code>, start Apache &amp; MySQL, import the SQL files, then refresh.</p>'
        . '</div></div></body></html>';
    exit;
}
require_once $dbConfigPath;

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function url_for(string $path): string
{
    global $baseUrl;
    return $baseUrl . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function current_role(): ?string
{
    return $_SESSION['user']['role'] ?? null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect(url_for('/login.php'));
    }
}

function require_role(array $roles): void
{
    require_login();
    if (!in_array(current_role(), $roles, true)) {
        http_response_code(403);
        echo '403 Forbidden — you do not have permission to view this page.';
        exit;
    }
}

function post(string $key, $default = '')
{
    return $_POST[$key] ?? $default;
}

function get(string $key, $default = '')
{
    return $_GET[$key] ?? $default;
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        echo 'Method not allowed.';
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = (string)post('csrf_token');
    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(419);
        die('Invalid CSRF token. Please refresh the page and try again.');
    }
}

function set_active_nav(string $name): void
{
    $GLOBALS['active_nav'] = $name;
}

function active_nav(string $name): string
{
    return (($GLOBALS['active_nav'] ?? '') === $name) ? 'active' : '';
}

function db_scalar(PDO $pdo, string $sql, array $params = [])
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

function get_setting(PDO $pdo, string $key, $default = null)
{
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? $default : $value;
}

function set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->execute([$key, $value]);
}

function ensure_overdue_status(PDO $pdo): void
{
    $pdo->exec("UPDATE loans SET status = 'overdue'
        WHERE return_date IS NULL AND due_date < CURDATE() AND status <> 'overdue'");
}

function current_member_id(PDO $pdo): ?int
{
    $user = current_user();
    if (!$user || $user['role'] !== 'member') {
        return null;
    }
    $stmt = $pdo->prepare('SELECT member_id FROM members WHERE user_id = ? LIMIT 1');
    $stmt->execute([$user['user_id']]);
    $id = $stmt->fetchColumn();
    return $id === false ? null : (int)$id;
}

function format_date(?string $date): string
{
    if (!$date || $date === '0000-00-00') return '-';
    $ts = strtotime($date);
    return $ts ? date('M d, Y', $ts) : e($date);
}

function format_datetime(?string $dt): string
{
    if (!$dt) return '-';
    $ts = strtotime($dt);
    return $ts ? date('M d, Y h:i A', $ts) : e($dt);
}

function money_fmt($amount): string
{
    return number_format((float)$amount, 2);
}

function status_badge(string $status): string
{
    $map = [
        'active' => 'success', 'inactive' => 'secondary',
        'issued' => 'warning', 'overdue' => 'danger', 'returned' => 'success',
        'pending' => 'warning', 'fulfilled' => 'success', 'cancelled' => 'secondary',
        'unpaid' => 'danger', 'paid' => 'success',
        'admin' => 'primary', 'librarian' => 'info', 'member' => 'secondary',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $class . ' badge-status">' . e($status) . '</span>';
}
