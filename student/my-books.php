<?php
/**
 * LIBRIX - Student Borrowing Hub & History
 * Active loans, 1-click renewal requests, overdue fines settlement view
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('student');

$pdo = Database::getConnection();
$userId = (int)Auth::id();
$pageTitle = 'My Loans & Borrowing History';

// Handle Renewal Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'renew_loan') {
    if (validate_csrf()) {
        $loanId = (int)($_POST['loan_id'] ?? 0);

        try {
            $pdo->beginTransaction();

            $loanStmt = $pdo->prepare("
                SELECT l.*, b.title as book_title,
                       (SELECT count(*) FROM reservations WHERE book_id = l.book_id AND status = 'pending') as queue_count
                FROM loans l
                JOIN books b ON b.id = l.book_id
                WHERE l.id = ? AND l.user_id = ? AND l.status IN ('active', 'overdue')
                FOR UPDATE
            ");
            $loanStmt->execute([$loanId, $userId]);
            $loan = $loanStmt->fetch();

            if (!$loan) {
                throw new Exception('Loan record not found.');
            }

            if ($loan['renew_count'] >= $loan['max_renews']) {
                throw new Exception("Maximum renewals limit ({$loan['max_renews']}) reached for this book.");
            }

            if ($loan['queue_count'] > 0) {
                throw new Exception("Renewal denied: Another student has already reserved this title.");
            }

            $newDueDate = date('Y-m-d H:i:s', strtotime($loan['due_date'] . ' + 14 days'));
            $pdo->prepare("
                UPDATE loans 
                SET due_date = ?, renew_count = renew_count + 1, status = 'active'
                WHERE id = ?
            ")->execute([$newDueDate, $loanId]);

            create_notification(
                $userId,
                'Book Renewed',
                "Loan for '{$loan['book_title']}' extended by 14 days. New due date: " . date('M d, Y', strtotime($newDueDate)),
                'approval',
                '/student/my-books.php'
            );

            log_activity($userId, 'Book Renewed', 'CIRCULATION', "Renewed loan $loanId until $newDueDate");

            $pdo->commit();
            set_flash('success', "Renewal successful! New due date: " . date('M d, Y', strtotime($newDueDate)));
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', $e->getMessage());
        }
    }
    redirect('/student/my-books.php');
}

// Fetch Active Loans
$activeLoans = $pdo->prepare("
    SELECT l.*, b.title as book_title, bc.barcode_copy_id, bc.rack_no, bc.shelf_no
    FROM loans l
    JOIN books b ON b.id = l.book_id
    JOIN book_copies bc ON bc.id = l.copy_id
    WHERE l.user_id = ? AND l.status IN ('active', 'overdue')
    ORDER BY l.due_date ASC
");
$activeLoans->execute([$userId]);
$myActiveLoans = $activeLoans->fetchAll();

// Fetch Borrowing History
$historyLoans = $pdo->prepare("
    SELECT l.*, b.title as book_title, bc.barcode_copy_id
    FROM loans l
    JOIN books b ON b.id = l.book_id
    JOIN book_copies bc ON bc.id = l.copy_id
    WHERE l.user_id = ? AND l.status = 'returned'
    ORDER BY l.return_date DESC
    LIMIT 10
");
$historyLoans->execute([$userId]);
$myHistory = $historyLoans->fetchAll();

// Fetch Fines
$fines = $pdo->prepare("
    SELECT f.*, b.title as book_title, l.loan_code
    FROM fines f
    JOIN loans l ON l.id = f.loan_id
    JOIN books b ON b.id = l.book_id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
");
$fines->execute([$userId]);
$myFines = $fines->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Active Borrowings Table -->
<div class="data-table-card" style="margin-bottom: 1.75rem;">
    <div class="table-header">
        <div>
            <h3 style="font-size: 1.1rem;">My Borrowed Books</h3>
            <p style="font-size: 0.78rem; color: var(--text-muted);">Books you currently have checked out</p>
        </div>
        <span class="badge badge-issued"><?= count($myActiveLoans) ?> Active</span>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Barcode &amp; Shelf</th>
                    <th>Due Date</th>
                    <th>Renewals</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($myActiveLoans)): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i data-lucide="book-open"></i></div>
                                <h4>No books borrowed right now</h4>
                                <p>Visit the catalog to browse books and borrow at the desk.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($myActiveLoans as $al): ?>
                        <?php $isOverdue = (strtotime($al['due_date']) < time()); ?>
                        <tr>
                            <td>
                                <strong><?= e($al['book_title']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">Loan: <code><?= e($al['loan_code']) ?></code></div>
                            </td>
                            <td>
                                <code><?= e($al['barcode_copy_id']) ?></code>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">Rack <?= e($al['rack_no']) ?>, Shelf <?= e($al['shelf_no']) ?></div>
                            </td>
                            <td>
                                <strong style="color: <?= $isOverdue ? 'var(--danger)' : 'inherit' ?>;">
                                    <?= format_date($al['due_date']) ?>
                                </strong>
                                <?php if ($isOverdue): ?>
                                    <div class="badge badge-overdue" style="margin-top: 0.25rem;">Overdue</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $al['renew_count'] ?> / <?= $al['max_renews'] ?>
                            </td>
                            <td>
                                <?php if ($al['renew_count'] < $al['max_renews']): ?>
                                    <form method="POST" action="/student/my-books.php" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="renew_loan">
                                        <input type="hidden" name="loan_id" value="<?= $al['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            <i data-lucide="refresh-cw"></i> Extend (+14 Days)
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);">Limit Reached</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Two Columns: History & Fines -->
<div class="grid-2">
    <!-- Past History -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.05rem;">Past Loans</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Books you already returned</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Returned On</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($myHistory)): ?>
                        <tr>
                            <td colspan="2">
                                <div class="empty-state" style="padding: 1.5rem 1rem;">
                                    <div class="empty-state-icon"><i data-lucide="history"></i></div>
                                    <h4>No past loans yet</h4>
                                    <p>Returned books will appear here.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($myHistory as $h): ?>
                            <tr>
                                <td>
                                    <strong><?= e($h['book_title']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($h['barcode_copy_id']) ?></div>
                                </td>
                                <td><?= format_date($h['return_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Fines Record -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.05rem;">My Fines</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Late return charges</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($myFines)): ?>
                        <tr>
                            <td colspan="3">
                                <div class="empty-state" style="padding: 1.5rem 1rem;">
                                    <div class="empty-state-icon"><i data-lucide="check-circle-2"></i></div>
                                    <h4>No fines</h4>
                                    <p>All your books have been returned on time.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($myFines as $f): ?>
                            <tr>
                                <td>
                                    <strong><?= e($f['book_title']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= $f['days_overdue'] ?> days late</div>
                                </td>
                                <td><strong><?= format_currency($f['amount']) ?></strong></td>
                                <td>
                                    <span class="badge badge-<?= $f['status'] === 'paid' ? 'success' : 'danger' ?>">
                                        <?= ucfirst($f['status']) ?>
                                    </span>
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
