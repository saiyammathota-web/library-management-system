<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin', 'librarian']);

$status = (string)get('status');
$q = trim((string)get('q'));
$where = []; $params = [];
if (in_array($status, ['paid','unpaid'], true)) { $where[] = 'f.paid_status=?'; $params[] = $status; }
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR m.member_code LIKE ? OR b.title LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
$sql = "SELECT f.fine_id, f.loan_id, u.name AS member_name, m.member_code, b.title,
        f.amount, f.paid_status, f.paid_at, f.created_at
    FROM fines f JOIN members m ON m.member_id=f.member_id
    JOIN users u ON u.user_id=m.user_id
    JOIN loans l ON l.loan_id=f.loan_id JOIN books b ON b.book_id=l.book_id";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY f.created_at DESC';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="fines_export.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Fine ID', 'Loan ID', 'Member', 'Member Code', 'Book', 'Amount', 'Paid Status', 'Paid At', 'Created At']);
foreach ($rows as $r) {
    fputcsv($out, [$r['fine_id'], $r['loan_id'], $r['member_name'], $r['member_code'], $r['title'],
        $r['amount'], $r['paid_status'], $r['paid_at'], $r['created_at']]);
}
fclose($out);
exit;
