<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin', 'librarian']);
require_post();
verify_csrf();

$memberId = (int)post('member_id');
$bookId = (int)post('book_id');
$dueDate = trim((string)post('due_date'));
$notes = trim((string)post('notes'));
$issuedBy = (int)current_user()['user_id'];

if ($memberId <= 0 || $bookId <= 0 || $dueDate === '') {
    flash('danger', 'Member, book, and due date are required.');
    redirect(url_for('/issue_return.php'));
}
if (strtotime($dueDate) < strtotime(date('Y-m-d'))) {
    flash('danger', 'Due date cannot be in the past.');
    redirect(url_for('/issue_return.php'));
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT m.member_id, u.status, u.name FROM members m JOIN users u ON u.user_id=m.user_id WHERE m.member_id=? FOR UPDATE');
    $stmt->execute([$memberId]);
    $member = $stmt->fetch();
    if (!$member) throw new RuntimeException('Member not found.');
    if ($member['status'] !== 'active') throw new RuntimeException('Member account is inactive.');

    $stmt = $pdo->prepare('SELECT book_id, title, available_copies FROM books WHERE book_id=? FOR UPDATE');
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
    if (!$book) throw new RuntimeException('Book not found.');
    if ((int)$book['available_copies'] <= 0) throw new RuntimeException('No available copies for this book.');

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE member_id=? AND book_id=? AND return_date IS NULL');
    $stmt->execute([$memberId, $bookId]);
    if ((int)$stmt->fetchColumn() > 0) throw new RuntimeException('This member already has an active loan for this book.');

    $pdo->prepare("INSERT INTO loans (book_id, member_id, issued_by_user_id, issue_date, due_date, status, notes)
        VALUES (?,?,?,?,?,'issued',?)")
        ->execute([$bookId, $memberId, $issuedBy, date('Y-m-d'), $dueDate, $notes ?: null]);

    $stmt = $pdo->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE book_id=? AND available_copies > 0');
    $stmt->execute([$bookId]);
    if ($stmt->rowCount() !== 1) throw new RuntimeException('Could not update book availability.');

    // Fulfill this member's oldest pending reservation for the book, if any.
    $pdo->prepare("UPDATE reservations SET status='fulfilled', fulfilled_at=NOW()
        WHERE reservation_id = (SELECT reservation_id FROM (
            SELECT reservation_id FROM reservations
            WHERE book_id=? AND member_id=? AND status='pending' ORDER BY reserved_at ASC LIMIT 1
        ) AS t)")
        ->execute([$bookId, $memberId]);

    $pdo->commit();
    flash('success', 'Book issued successfully to ' . $member['name'] . '.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', ($e instanceof RuntimeException) ? $e->getMessage() : 'Failed to issue book.');
}
redirect(url_for('/issue_return.php'));
