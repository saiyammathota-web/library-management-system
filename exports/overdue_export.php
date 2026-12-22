<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin', 'librarian']);
ensure_overdue_status($pdo);

$rows = $pdo->query("SELECT l.loan_id, b.title, b.isbn, u.name AS member_name, u.email, m.member_code,
        l.issue_date, l.due_date, DATEDIFF(CURDATE(), l.due_date) AS days_late
    FROM loans l JOIN books b ON b.book_id=l.book_id
    JOIN members m ON m.member_id=l.member_id JOIN users u ON u.user_id=m.user_id
    WHERE l.return_date IS NULL AND l.due_date < CURDATE() ORDER BY l.due_date ASC")->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="overdue_export.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Loan ID', 'Book', 'ISBN', 'Member', 'Email', 'Member Code', 'Issue Date', 'Due Date', 'Days Late']);
foreach ($rows as $r) {
    fputcsv($out, [$r['loan_id'], $r['title'], $r['isbn'], $r['member_name'], $r['email'],
        $r['member_code'], $r['issue_date'], $r['due_date'], $r['days_late']]);
}
fclose($out);
exit;
