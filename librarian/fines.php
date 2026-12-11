<?php
/**
 * LIBRIX - Librarian Overdue Fines & Cashier Desk
 * Review assessed penalties, collect payment, issue official receipts
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole(['librarian', 'admin']);

$pdo = Database::getConnection();
$librarianId = (int)Auth::id();
$pageTitle = 'Fines & Payment Cashier Desk';

// Handle Settle Fine Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay_fine') {
    if (validate_csrf()) {
        $fineId = (int)($_POST['fine_id'] ?? 0);
        $method = trim($_POST['payment_method'] ?? 'cash');

        try {
            $pdo->beginTransaction();

            $fineStmt = $pdo->prepare("SELECT * FROM fines WHERE id = ? FOR UPDATE");
            $fineStmt->execute([$fineId]);
            $fine = $fineStmt->fetch();

            if (!$fine || $fine['status'] !== 'unpaid') {
                throw new Exception('Fine record not found or already settled.');
            }

            $receiptNo = 'RCP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            // Record payment
            $pdo->prepare("
                INSERT INTO payments (receipt_no, fine_id, user_id, amount_paid, payment_method, collected_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ")->execute([$receiptNo, $fineId, $fine['user_id'], $fine['amount'], $method, $librarianId]);

            // Mark fine paid
            $pdo->prepare("UPDATE fines SET status = 'paid' WHERE id = ?")->execute([$fineId]);

            create_notification(
                $fine['user_id'],
                'Fine Payment Received',
                "Your payment of $" . number_format((float)$fine['amount'], 2) . " has been recorded. Receipt: $receiptNo",
                'general',
                '/student/my-books.php'
            );

            log_activity($librarianId, 'Fine Settled', 'CASHIER', "Collected payment of {$fine['amount']} for fine $fineId (Receipt $receiptNo)");

            $pdo->commit();
            set_flash('success', "Payment successfully recorded! Receipt Number: $receiptNo");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', $e->getMessage());
        }
    }
    redirect('/librarian/fines.php');
}

// Fetch all unpaid fines
$unpaidFines = $pdo->query("
    SELECT f.*, u.name as student_name, u.email as student_email, s.admission_no,
           b.title as book_title, l.loan_code
    FROM fines f
    JOIN users u ON u.id = f.user_id
    JOIN students s ON s.user_id = u.id
    JOIN loans l ON l.id = f.loan_id
    JOIN books b ON b.id = l.book_id
    WHERE f.status = 'unpaid'
    ORDER BY f.created_at DESC
")->fetchAll();

// Fetch recent payment receipts
$recentPayments = $pdo->query("
    SELECT p.*, u.name as student_name, s.admission_no, col.name as collector_name
    FROM payments p
    JOIN users u ON u.id = p.user_id
    JOIN students s ON s.user_id = u.id
    JOIN users col ON col.id = p.collected_by
    ORDER BY p.payment_date DESC
    LIMIT 6
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-2-1" style="gap: 1.5rem; align-items: start;">
    <!-- Unpaid Fines Table -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.1rem;">Unpaid Late Fines</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Record payments and mark fines as settled</p>
            </div>
            <span class="badge badge-overdue"><?= count($unpaidFines) ?> Pending</span>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Book &amp; Loan ID</th>
                        <th>Days Late</th>
                        <th>Amount</th>
                        <th>Payment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($unpaidFines)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-state-icon"><i data-lucide="check-circle-2"></i></div>
                                    <h4>No unpaid fines</h4>
                                    <p>All overdue charges have been settled.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($unpaidFines as $f): ?>
                            <tr>
                                <td>
                                    <strong><?= e($f['student_name']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($f['admission_no']) ?></div>
                                </td>
                                <td>
                                    <strong><?= e($f['book_title']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><code><?= e($f['loan_code']) ?></code></div>
                                </td>
                                <td><?= $f['days_overdue'] ?> Days</td>
                                <td><strong style="color: var(--danger); font-size: 1rem;"><?= format_currency($f['amount']) ?></strong></td>
                                <td>
                                    <form method="POST" action="/librarian/fines.php" class="flex items-center gap-2" style="flex-wrap: wrap;" onsubmit="return confirm('Record payment of <?= format_currency($f['amount']) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="pay_fine">
                                        <input type="hidden" name="fine_id" value="<?= $f['id'] ?>">
                                        <select name="payment_method" class="form-select" style="width: auto; min-width: 105px; padding: 0.35rem 0.6rem; font-size: 0.8rem;">
                                            <option value="cash">Cash</option>
                                            <option value="card">Card</option>
                                            <option value="online">Online / UPI</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i data-lucide="check"></i> Mark Paid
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

    <!-- Recent Payment Receipts -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.05rem;">Recent Receipts</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Latest fine payments recorded</p>
            </div>
            <i data-lucide="receipt" style="width: 18px; height: 18px; color: var(--accent);"></i>
        </div>
        <div style="padding: 1.25rem;">
            <?php if (empty($recentPayments)): ?>
                <div class="empty-state" style="padding: 1.5rem 1rem;">
                    <div class="empty-state-icon"><i data-lucide="receipt"></i></div>
                    <h4>No receipts yet</h4>
                    <p>Paid fines will show receipts here.</p>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 0.875rem;">
                    <?php foreach ($recentPayments as $p): ?>
                        <div style="padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-color);">
                            <div class="flex justify-between items-center" style="gap: 0.5rem;">
                                <strong style="font-size: 0.875rem;"><?= e($p['student_name']) ?></strong>
                                <span style="font-weight: 700; color: var(--success);"><?= format_currency($p['amount_paid']) ?></span>
                            </div>
                            <div class="flex justify-between items-center" style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem; flex-wrap: wrap; gap: 0.25rem;">
                                <code><?= e($p['receipt_no']) ?></code>
                                <span><?= strtoupper($p['payment_method']) ?> &bull; <?= format_date($p['payment_date']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
