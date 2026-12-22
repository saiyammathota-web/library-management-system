<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin', 'librarian']);

$q = trim((string)get('q'));
$categoryFilter = (int)get('category_id');
$where = []; $params = [];
if ($q !== '') {
    $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($categoryFilter > 0) { $where[] = 'b.category_id = ?'; $params[] = $categoryFilter; }
$sql = 'SELECT b.*, c.name AS category_name FROM books b LEFT JOIN categories c ON c.category_id=b.category_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY b.book_id DESC';
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="books_export.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Book ID', 'Title', 'Author', 'ISBN', 'Category', 'Publisher', 'Year', 'Total Copies', 'Available Copies']);
foreach ($rows as $r) {
    fputcsv($out, [$r['book_id'], $r['title'], $r['author'], $r['isbn'], $r['category_name'] ?? '',
        $r['publisher'], $r['publish_year'], $r['total_copies'], $r['available_copies']]);
}
fclose($out);
exit;
