<?php
/**
 * LIBRIX - Librarian Operational Reports & Export
 * Printable and audit-ready reports on circulation, active loans, and fine collections
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole(['librarian', 'admin']);

$pdo = Database::getConnection();
$pageTitle = 'Circulation Reports & Analytics';

// Summary metrics
$totalIssued = (int)$pdo->query("SELECT count(*) FROM loans")->fetchColumn();
$activeIssued = (int)$pdo->query("SELECT count(*) FROM loans WHERE status = 'active'")->fetchColumn();
$overdueCount = (int)$pdo->query("SELECT count(*) FROM loans WHERE status = 'overdue' OR (status = 'active' AND due_date < NOW())")->fetchColumn();
$finesCollected = (float)$pdo->query("SELECT COALESCE(SUM(amount_paid), 0) FROM payments")->fetchColumn();

// Detailed active loans list
$loans = $pdo->query("
    SELECT l.*, b.title as book_title, b.isbn, u.name as student_name, s.admission_no, bc.barcode_copy_id, bc.rack_no, bc.shelf_no
    FROM loans l
    JOIN books b ON b.id = l.book_id
    JOIN users u ON u.id = l.user_id
    JOIN students s ON s.user_id = u.id
    JOIN book_copies bc ON bc.id = l.copy_id
    ORDER BY l.status ASC, l.due_date ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex justify-between items-center" style="margin-bottom: 2rem;">
    <div>
        <h2 style="font-size: 1.5rem;">Circulation & Operations Report</h2>
        <p style="font-size: 0.8125rem; color: var(--text-muted);">Generated on <?= date('M d, Y h:i A') ?> &bull; Institutional Academic Audit</p>
    </div>
    <button type="button" class="btn btn-outline" onclick="window.print()">
        <i data-lucide="printer"></i> Print / Export Report
    </button>
</div>

<!-- Report Summary Cards -->
<div class="metrics-grid">
    <div class="stat-card">
        <div class="stat-info">
            <p>Total Loans</p>
            <h2><?= $totalIssued ?></h2>
            <small class="stat-sub" style="color: var(--text-muted);">All-time loans recorded</small>
        </div>
        <div class="stat-icon stat-icon-teal">
            <i data-lucide="arrow-left-right"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Currently Borrowed</p>
            <h2><?= $activeIssued ?></h2>
            <small class="stat-sub" style="color: var(--success);">Out with students</small>
        </div>
        <div class="stat-icon stat-icon-success">
            <i data-lucide="book-open"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Overdue Books</p>
            <h2 style="color: var(--danger);"><?= $overdueCount ?></h2>
            <small class="stat-sub" style="color: var(--danger);">Past due date</small>
        </div>
        <div class="stat-icon stat-icon-danger">
            <i data-lucide="alert-triangle"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Fines Collected</p>
            <h2><?= format_currency($finesCollected) ?></h2>
            <small class="stat-sub" style="color: var(--text-muted);">Settled receipts</small>
        </div>
        <div class="stat-icon stat-icon-pink">
            <i data-lucide="receipt"></i>
        </div>
    </div>
</div>

<!-- Detailed Circulation Records -->
<div class="data-table-card">
    <div class="table-header">
        <div>
            <h3 style="font-size: 1.1rem;">Loan History</h3>
            <p style="font-size: 0.78rem; color: var(--text-muted);">Current and completed book loans</p>
        </div>
        <button type="button" class="btn btn-outline btn-sm no-print" onclick="window.print()">
            <i data-lucide="printer"></i> Print Report
        </button>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Loan ID</th>
                    <th>Book &amp; Barcode</th>
                    <th>Student</th>
                    <th>Issued</th>
                    <th>Due Date</th>
                    <th>Returned</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loans)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i data-lucide="bar-chart-3"></i></div>
                                <h4>No loan records yet</h4>
                                <p>Completed and active loans will appear here.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loans as $l): ?>
                        <tr>
                            <td><code><?= e($l['loan_code']) ?></code></td>
                            <td>
                                <strong><?= e($l['book_title']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($l['barcode_copy_id']) ?> &bull; Rack <?= e($l['rack_no']) ?></div>
                            </td>
                            <td>
                                <div><strong><?= e($l['student_name']) ?></strong></div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($l['admission_no']) ?></div>
                            </td>
                            <td><?= format_date($l['issue_date']) ?></td>
                            <td><?= format_date($l['due_date']) ?></td>
                            <td><?= format_date($l['return_date']) ?></td>
                            <td>
                                <span class="badge badge-<?= $l['status'] === 'active' ? 'issued' : ($l['status'] === 'returned' ? 'available' : 'overdue') ?>">
                                    <?= ucfirst($l['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
