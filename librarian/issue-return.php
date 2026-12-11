<?php
/**
 * LIBRIX - Manual Circulation Desk (Fallback for non-QR transactions)
 * Search student, select copy, issue with custom loan days, return active loans
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole(['librarian', 'admin']);

$pdo = Database::getConnection();
$librarianId = (int)Auth::id();
$pageTitle = 'Manual Circulation Desk';

// Handle Manual Issue
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'manual_issue') {
    if (!validate_csrf()) {
        set_flash('error', 'Security token expired.');
    } else {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $copyId = (int)($_POST['copy_id'] ?? 0);
        $loanDays = (int)($_POST['loan_days'] ?? DEFAULT_LOAN_DAYS);

        try {
            $pdo->beginTransaction();

            $copyStmt = $pdo->prepare("SELECT * FROM book_copies WHERE id = ? FOR UPDATE");
            $copyStmt->execute([$copyId]);
            $copy = $copyStmt->fetch();

            if (!$copy || $copy['status'] !== 'available') {
                throw new Exception('Selected copy is not available.');
            }

            // Student limit check
            $stuStmt = $pdo->prepare("
                SELECT s.max_borrow_limit, 
                       (SELECT count(*) FROM loans WHERE user_id = ? AND status IN ('active', 'overdue')) as active_count
                FROM students s WHERE s.user_id = ? FOR UPDATE
            ");
            $stuStmt->execute([$studentId, $studentId]);
            $stu = $stuStmt->fetch();

            if (!$stu || $stu['active_count'] >= $stu['max_borrow_limit']) {
                throw new Exception('Borrowing limit exceeded for this student.');
            }

            $loanCode = 'LN-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $dueDate = date('Y-m-d H:i:s', strtotime("+$loanDays days"));

            $insertLoan = $pdo->prepare("
                INSERT INTO loans (loan_code, copy_id, book_id, user_id, issued_by, issue_date, due_date, status)
                VALUES (?, ?, ?, ?, ?, NOW(), ?, 'active')
            ");
            $insertLoan->execute([$loanCode, $copyId, $copy['book_id'], $studentId, $librarianId, $dueDate]);

            $pdo->prepare("UPDATE book_copies SET status = 'issued' WHERE id = ?")->execute([$copyId]);
            $pdo->prepare("UPDATE books SET available_copies = GREATEST(0, available_copies - 1) WHERE id = ?")->execute([$copy['book_id']]);

            create_notification(
                $studentId,
                'Book Issued',
                "Loan code $loanCode processed at circulation desk. Due date: " . date('M d, Y', strtotime($dueDate)),
                'due_reminder',
                '/student/my-books.php'
            );

            log_activity($librarianId, 'Manual Loan Issued', 'CIRCULATION', "Issued copy $copyId to student $studentId ($loanCode)");

            $pdo->commit();
            set_flash('success', "Book successfully issued! Loan Code: $loanCode");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', $e->getMessage());
        }
    }
    redirect('/librarian/issue-return.php');
}

// Handle Manual Return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'manual_return') {
    if (!validate_csrf()) {
        set_flash('error', 'Security token expired.');
    } else {
        $loanId = (int)($_POST['loan_id'] ?? 0);

        try {
            $pdo->beginTransaction();

            $loanStmt = $pdo->prepare("
                SELECT l.*, b.title as book_title
                FROM loans l 
                JOIN books b ON b.id = l.book_id 
                WHERE l.id = ? AND l.status IN ('active', 'overdue')
                FOR UPDATE
            ");
            $loanStmt->execute([$loanId]);
            $loan = $loanStmt->fetch();

            if (!$loan) {
                throw new Exception('Active loan record not found.');
            }

            $returnDate = date('Y-m-d H:i:s');
            $pdo->prepare("UPDATE loans SET status = 'returned', return_date = ?, returned_to = ? WHERE id = ?")
                ->execute([$returnDate, $librarianId, $loanId]);

            $pdo->prepare("UPDATE book_copies SET status = 'available' WHERE id = ?")
                ->execute([$loan['copy_id']]);

            $pdo->prepare("UPDATE books SET available_copies = LEAST(total_copies, available_copies + 1) WHERE id = ?")
                ->execute([$loan['book_id']]);

            // Calculate overdue
            $overdueDays = calculate_overdue_days($loan['due_date'], $returnDate);
            if ($overdueDays > 0) {
                $dailyRate = (float)get_library_setting('daily_fine_rate', DEFAULT_DAILY_FINE);
                $fineAmount = round($overdueDays * $dailyRate, 2);

                $pdo->prepare("
                    INSERT INTO fines (loan_id, user_id, days_overdue, amount, status)
                    VALUES (?, ?, ?, ?, 'unpaid')
                ")->execute([$loanId, $loan['user_id'], $overdueDays, $fineAmount]);

                create_notification(
                    $loan['user_id'],
                    'Overdue Fine Generated',
                    "Overdue by $overdueDays days for '{$loan['book_title']}'. Fine: $" . number_format($fineAmount, 2),
                    'overdue',
                    '/student/my-books.php'
                );
            }

            log_activity($librarianId, 'Manual Loan Returned', 'CIRCULATION', "Returned loan $loanId. Overdue days: $overdueDays");

            $pdo->commit();
            set_flash('success', "Book returned successfully!");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', $e->getMessage());
        }
    }
    redirect('/librarian/issue-return.php');
}

// Fetch active students
$students = $pdo->query("
    SELECT u.id, u.name, u.user_code, s.admission_no, s.department
    FROM users u
    JOIN students s ON s.user_id = u.id
    WHERE u.status = 'active'
    ORDER BY u.name ASC
")->fetchAll();

// Fetch available copies
$availableCopies = $pdo->query("
    SELECT bc.id, bc.barcode_copy_id, bc.rack_no, bc.shelf_no, b.title, b.isbn
    FROM book_copies bc
    JOIN books b ON b.id = bc.book_id
    WHERE bc.status = 'available'
    ORDER BY b.title ASC
")->fetchAll();

// Fetch currently active loans for return desk
$activeLoans = $pdo->query("
    SELECT l.*, b.title as book_title, u.name as student_name, u.user_code, s.admission_no, bc.barcode_copy_id
    FROM loans l
    JOIN books b ON b.id = l.book_id
    JOIN users u ON u.id = l.user_id
    JOIN students s ON s.user_id = u.id
    JOIN book_copies bc ON bc.id = l.copy_id
    WHERE l.status IN ('active', 'overdue')
    ORDER BY l.due_date ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-1-2" style="gap: 1.5rem; align-items: start;">
    <!-- Issue Desk Form -->
    <div class="card">
        <h3 style="font-size: 1.15rem; margin-bottom: 0.4rem;">Issue a Book</h3>
        <p style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 1.25rem;">
            Choose a student and an available book copy to record a new loan.
        </p>

        <form method="POST" action="/librarian/issue-return.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="manual_issue">

            <div class="form-group">
                <label class="form-label" for="student_id">Student <span class="required-mark">*</span></label>
                <select name="student_id" id="student_id" class="form-select" required>
                    <option value="">Select a student...</option>
                    <?php foreach ($students as $stu): ?>
                        <option value="<?= $stu['id'] ?>">
                            <?= e($stu['name']) ?> (<?= e($stu['admission_no']) ?> &bull; <?= e($stu['user_code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="copy_id">Book Copy <span class="required-mark">*</span></label>
                <select name="copy_id" id="copy_id" class="form-select" required>
                    <option value="">Select an available copy...</option>
                    <?php foreach ($availableCopies as $cp): ?>
                        <option value="<?= $cp['id'] ?>">
                            <?= e($cp['title']) ?> [<?= e($cp['barcode_copy_id']) ?> - Rack <?= e($cp['rack_no']) ?>]
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="loan_days">Loan Period (Days) <span class="required-mark">*</span></label>
                <input type="number" name="loan_days" id="loan_days" class="form-control" value="14" min="1" max="60" required>
                <small class="form-hint">Standard loan period is 14 days.</small>
            </div>

            <button type="submit" class="btn btn-accent" style="width: 100%; padding: 0.75rem;">
                <i data-lucide="check"></i> Issue Book
            </button>
        </form>
    </div>

    <!-- Active Return Desk Table -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.1rem;">Borrowed Books (Return Desk)</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Mark books as returned when brought back to the desk</p>
            </div>
            <span class="badge badge-issued"><?= count($activeLoans) ?> Active Loans</span>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Book &amp; Loan ID</th>
                        <th>Student</th>
                        <th>Due Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activeLoans)): ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <div class="empty-state-icon"><i data-lucide="book-check"></i></div>
                                    <h4>No active loans</h4>
                                    <p>All borrowed books have been returned.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($activeLoans as $al): ?>
                            <?php $isOverdue = (strtotime($al['due_date']) < time()); ?>
                            <tr>
                                <td>
                                    <strong><?= e($al['book_title']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        <code><?= e($al['loan_code']) ?></code> &bull; <?= e($al['barcode_copy_id']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div><strong><?= e($al['student_name']) ?></strong></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($al['admission_no']) ?></div>
                                </td>
                                <td>
                                    <span style="color: <?= $isOverdue ? 'var(--danger)' : 'inherit' ?>; font-weight: <?= $isOverdue ? '700' : 'normal' ?>;">
                                        <?= format_date($al['due_date']) ?>
                                    </span>
                                    <?php if ($isOverdue): ?>
                                        <div class="badge badge-overdue" style="margin-top: 0.25rem;">Overdue</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="/librarian/issue-return.php" onsubmit="return confirm('Return this book copy to the shelf?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="manual_return">
                                        <input type="hidden" name="loan_id" value="<?= $al['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            <i data-lucide="arrow-down-left"></i> Return Book
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
