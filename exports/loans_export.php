<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin', 'librarian']);
ensure_overdue_status($pdo);

$status = (string)get('status');
$q = trim((string)get('q'));
$where = []; $params = [];
if (in_array($status, ['issued','returned','overdue'], true)) { $where[] = 'l.status=?'; $params[] = $status; }
if ($q !== '') {
    $where[] = '(b.title LIKE ? OR b.isbn LIKE ? OR u.name LIKE ? OR m.member_code LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
$sql = "SELECT l.loan_id, b.title, b.isbn, u.name AS member_name, m.member_code,
        l.issue_date, l.due_date, l.return_date, l.status, l.fine_amount
    FROM loans l JOIN books b ON b.book_id=l.book_id
    JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY l.loan_id DESC';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="loans_export.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Loan ID', 'Book', 'ISBN', 'Member', 'Member Code', 'Issue Date', 'Due Date', 'Return Date', 'Status', 'Fine Amount']);
foreach ($rows as $r) {
    fputcsv($out, [$r['loan_id'], $r['title'], $r['isbn'], $r['member_name'], $r['member_code'],
        $r['issue_date'], $r['due_date'], $r['return_date'], $r['status'], $r['fine_amount']]);
}
fclose($out);
exit;
