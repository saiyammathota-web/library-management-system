<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin', 'librarian']);
require_post();
verify_csrf();

$loanId = (int)post('loan_id');
if ($loanId <= 0) { flash('danger', 'Invalid loan.'); redirect(url_for('/issue_return.php')); }

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT l.*, b.title FROM loans l JOIN books b ON b.book_id=l.book_id WHERE l.loan_id=? FOR UPDATE');
    $stmt->execute([$loanId]);
    $loan = $stmt->fetch();
    if (!$loan) throw new RuntimeException('Loan not found.');
    if (!empty($loan['return_date'])) throw new RuntimeException('This loan is already returned.');

    $returnDate = date('Y-m-d');
    $daysLate = 0;
    if (strtotime($returnDate) > strtotime($loan['due_date'])) {
        $daysLate = (int)(new DateTime($loan['due_date']))->diff(new DateTime($returnDate))->days;
    }
    $finePerDay = (float)get_setting($pdo, 'fine_per_day', '10');
    $fineAmount = $daysLate > 0 ? round($daysLate * $finePerDay, 2) : 0.00;

    $pdo->prepare("UPDATE loans SET return_date=?, status='returned', fine_amount=? WHERE loan_id=?")
        ->execute([$returnDate, $fineAmount, $loanId]);
    $pdo->prepare('UPDATE books SET available_copies = available_copies + 1 WHERE book_id=?')
        ->execute([(int)$loan['book_id']]);

    if ($fineAmount > 0) {
        $pdo->prepare("INSERT INTO fines (loan_id, member_id, amount, paid_status) VALUES (?,?,?,'unpaid')
            ON DUPLICATE KEY UPDATE amount = VALUES(amount), paid_status = IF(paid_status='paid','paid','unpaid')")
            ->execute([$loanId, (int)$loan['member_id'], $fineAmount]);
    }
    $pdo->commit();

    if ($fineAmount > 0) {
        flash('warning', 'Book returned. Overdue fine: Rs. ' . money_fmt($fineAmount) . " ({$daysLate} day(s) late).");
    } else {
        flash('success', 'Book returned successfully.');
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', ($e instanceof RuntimeException) ? $e->getMessage() : 'Failed to return book.');
}
redirect(url_for('/issue_return.php'));
