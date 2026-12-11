<?php
/**
 * LIBRIX - Librarian Operations Hub
 * Circulation Desk, Quick Issue/Return, Reservations, Today's Transactions
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole(['librarian', 'admin']);

$pdo = Database::getConnection();
$pageTitle = 'Librarian Operations Desk';

// Real database metrics
$totalBooks = (int)$pdo->query("SELECT count(*) FROM books")->fetchColumn();
$totalCopies = (int)$pdo->query("SELECT count(*) FROM book_copies")->fetchColumn();
$availableCopies = (int)$pdo->query("SELECT count(*) FROM book_copies WHERE status = 'available'")->fetchColumn();
$activeLoans = (int)$pdo->query("SELECT count(*) FROM loans WHERE status = 'active'")->fetchColumn();
$overdueLoans = (int)$pdo->query("SELECT count(*) FROM loans WHERE status = 'overdue' OR (status = 'active' AND due_date < NOW())")->fetchColumn();
$pendingReservations = (int)$pdo->query("SELECT count(*) FROM reservations WHERE status = 'pending'")->fetchColumn();

// Today's Transactions
$todayLoans = $pdo->query("
    SELECT l.*, b.title as book_title, u.name as student_name, bc.barcode_copy_id, u.user_code
    FROM loans l
    JOIN books b ON b.id = l.book_id
    JOIN users u ON u.id = l.user_id
    JOIN book_copies bc ON bc.id = l.copy_id
    WHERE DATE(l.issue_date) = CURRENT_DATE() OR DATE(l.return_date) = CURRENT_DATE()
    ORDER BY l.created_at DESC
    LIMIT 8
")->fetchAll();

// Pending Reservations ready for action
$waitingQueue = $pdo->query("
    SELECT r.*, b.title as book_title, u.name as student_name, u.email as student_email
    FROM reservations r
    JOIN books b ON b.id = r.book_id
    JOIN users u ON u.id = r.user_id
    WHERE r.status = 'pending'
    ORDER BY r.reservation_date ASC
    LIMIT 5
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Operational Stats -->
<div class="metrics-grid">
    <div class="stat-card">
        <div class="stat-info">
            <p>Active Loans</p>
            <h2><?= $activeLoans ?></h2>
            <small class="stat-sub" style="color: var(--text-muted);"><?= $availableCopies ?> copies available on shelves</small>
        </div>
        <div class="stat-icon stat-icon-teal">
            <i data-lucide="book-check"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Overdue Books</p>
            <h2 style="color: var(--danger);"><?= $overdueLoans ?></h2>
            <small class="stat-sub" style="color: var(--danger);">Follow-up needed on returns</small>
        </div>
        <div class="stat-icon stat-icon-danger">
            <i data-lucide="alert-circle"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Waiting Holds</p>
            <h2><?= $pendingReservations ?></h2>
            <small class="stat-sub" style="color: var(--text-muted);">Requests in queue</small>
        </div>
        <div class="stat-icon stat-icon-warning">
            <i data-lucide="clock"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Total Copies</p>
            <h2><?= $totalCopies ?></h2>
            <small class="stat-sub" style="color: var(--text-muted);"><?= $totalBooks ?> book titles</small>
        </div>
        <div class="stat-icon stat-icon-success">
            <i data-lucide="layers"></i>
        </div>
    </div>
</div>

<!-- Fast Action Toolbar -->
<div class="hero-banner-card" style="margin-bottom: 1.75rem;">
    <div class="flex justify-between items-center" style="flex-wrap: wrap; gap: 1rem;">
        <div>
            <h3 style="font-size: 1.25rem;">QR Issue &amp; Return Desk</h3>
            <p style="font-size: 0.875rem; margin-top: 0.25rem;">Quick 2-step scan: Scan the student's QR card, then scan the book barcode.</p>
        </div>
        <div class="flex gap-2" style="flex-wrap: wrap;">
            <a href="/librarian/qr-scanner.php" class="btn btn-accent btn-lg">
                <i data-lucide="qr-code"></i> Open QR Scanner
            </a>
            <a href="/librarian/issue-return.php" class="btn btn-outline btn-lg" style="color: #ffffff; border-color: rgba(255,255,255,0.28); background: rgba(255,255,255,0.08);">
                <i data-lucide="keyboard"></i> Issue or Return Manually
            </a>
        </div>
    </div>
</div>

<!-- Two Column Layout: Today's Transactions & Pending Waiting List -->
<div class="grid-2-1" style="gap: 1.5rem;">
    <!-- Recent Transactions -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.05rem;">Today's Loans &amp; Returns</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Books issued or returned today</p>
            </div>
            <a href="/librarian/reports.php" class="btn btn-outline btn-sm">View Reports</a>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Loan ID</th>
                        <th>Book &amp; Copy</th>
                        <th>Student</th>
                        <th>Due Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($todayLoans)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state" style="padding: 1.75rem 1rem;">
                                    <div class="empty-state-icon"><i data-lucide="book-open"></i></div>
                                    <h4>No activity today yet</h4>
                                    <p>Books issued or returned today will appear here.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($todayLoans as $loan): ?>
                            <tr>
                                <td><code><?= e($loan['loan_code']) ?></code></td>
                                <td>
                                    <strong><?= e($loan['book_title']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($loan['barcode_copy_id']) ?></div>
                                </td>
                                <td>
                                    <?= e($loan['student_name']) ?>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($loan['user_code']) ?></div>
                                </td>
                                <td><?= format_date($loan['due_date']) ?></td>
                                <td>
                                    <?php
                                    $badge = match ($loan['status']) {
                                        'active' => 'badge-issued',
                                        'returned' => 'badge-available',
                                        'overdue' => 'badge-overdue',
                                        default => 'badge-neutral'
                                    };
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= e(ucfirst($loan['status'])) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Active Reservations Waiting Queue -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.05rem;">Waiting Queue</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Students waiting for checked-out books</p>
            </div>
            <a href="/librarian/reservations.php" class="btn btn-outline btn-sm">Manage</a>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Book</th>
                        <th>Queue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($waitingQueue)): ?>
                        <tr>
                            <td colspan="3">
                                <div class="empty-state" style="padding: 1.75rem 1rem;">
                                    <div class="empty-state-icon"><i data-lucide="bookmark-check"></i></div>
                                    <h4>No pending holds</h4>
                                    <p>All active book requests are up to date.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($waitingQueue as $res): ?>
                            <tr>
                                <td>
                                    <strong><?= e($res['student_name']) ?></strong>
                                </td>
                                <td>
                                    <span style="font-size: 0.8125rem;"><?= e($res['book_title']) ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-info">#<?= $res['queue_position'] ?></span>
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
