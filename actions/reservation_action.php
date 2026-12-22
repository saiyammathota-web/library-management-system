<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['member']);
require_post();
verify_csrf();

$memberId = current_member_id($pdo);
if (!$memberId) { flash('danger', 'Member profile not found.'); redirect(url_for('/books.php')); }

if ((string)post('action') === 'reserve') {
    $bookId = (int)post('book_id');
    $stmt = $pdo->prepare('SELECT book_id, title, available_copies FROM books WHERE book_id=?');
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
    if (!$book) { flash('danger', 'Book not found.'); redirect(url_for('/books.php')); }
    if ((int)$book['available_copies'] > 0) {
        flash('info', 'This book is currently available. Please request it at the library desk.');
        redirect(url_for('/books.php'));
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE book_id=? AND member_id=? AND status='pending'");
    $stmt->execute([$bookId, $memberId]);
    if ((int)$stmt->fetchColumn() > 0) {
        flash('warning', 'You already have a pending reservation for this book.');
        redirect(url_for('/my_reservations.php'));
    }
    $pdo->prepare("INSERT INTO reservations (book_id, member_id, status, notes) VALUES (?,?,'pending','Requested from catalog')")
        ->execute([$bookId, $memberId]);
    flash('success', 'Reservation placed for "' . $book['title'] . '".');
    redirect(url_for('/my_reservations.php'));
}
flash('danger', 'Unknown action.');
redirect(url_for('/books.php'));
