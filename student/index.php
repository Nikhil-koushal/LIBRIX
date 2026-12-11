<?php
/**
 * LIBRIX - Student Learning & Library Hub
 * Active Loans, Overdue Alerts, Enrolled StudyPath Progress, Digital Card Preview
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('student');

$pdo = Database::getConnection();
$user = Auth::user();
$userId = (int)$user['id'];
$pageTitle = 'Student Learning Hub';

// 1. Student's Active Loans
$activeLoans = $pdo->prepare("
    SELECT l.*, b.title as book_title, b.isbn, b.cover_image, bc.barcode_copy_id, bc.rack_no, bc.shelf_no
    FROM loans l
    JOIN books b ON b.id = l.book_id
    JOIN book_copies bc ON bc.id = l.copy_id
    WHERE l.user_id = ? AND l.status IN ('active', 'overdue')
    ORDER BY l.due_date ASC
");
$activeLoans->execute([$userId]);
$myLoans = $activeLoans->fetchAll();

// 2. Student's Unpaid Fines
$fineStmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total_fines
    FROM fines
    WHERE user_id = ? AND status = 'unpaid'
");
$fineStmt->execute([$userId]);
$unpaidFines = (float)$fineStmt->fetchColumn();

// 3. Student's Active StudyPath & Progress
$pathStmt = $pdo->prepare("
    SELECT sp.*, 
           COUNT(DISTINCT spb.book_id) as total_steps,
           COUNT(DISTINCT CASE WHEN rp.status = 'completed' THEN rp.book_id END) as completed_steps
    FROM reading_progress rp
    JOIN study_paths sp ON sp.id = rp.study_path_id
    JOIN study_path_books spb ON spb.study_path_id = sp.id
    WHERE rp.user_id = ?
    GROUP BY sp.id
    LIMIT 1
");
$pathStmt->execute([$userId]);
$activePath = $pathStmt->fetch();

$progressPercent = 0;
if ($activePath && $activePath['total_steps'] > 0) {
    $progressPercent = (int)round(($activePath['completed_steps'] / $activePath['total_steps']) * 100);
}

// 4. Personalized Catalog Recommendations based on student's loans/interests
$recStmt = $pdo->prepare("
    SELECT b.*, c.name as category_name
    FROM books b
    JOIN book_categories c ON c.id = b.category_id
    WHERE b.id NOT IN (SELECT book_id FROM loans WHERE user_id = ?)
    ORDER BY b.available_copies DESC
    LIMIT 3
");
$recStmt->execute([$userId]);
$recommendedBooks = $recStmt->fetchAll();

// 5. In-App Notifications
$notifStmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 4
");
$notifStmt->execute([$userId]);
$notifications = $notifStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Welcome Banner -->
<div class="hero-banner-card" style="margin-bottom: 1.75rem;">
    <div class="flex justify-between items-center" style="flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="font-size: 0.78rem; font-weight: 700; color: #93c5fd; text-transform: uppercase; letter-spacing: 0.04em;">
                <?= e($user['department'] ?? 'Computer Science') ?>
            </div>
            <h2 style="font-size: 1.65rem; margin-top: 0.25rem;">Welcome back, <?= e($user['name']) ?>!</h2>
            <p style="font-size: 0.875rem; margin-top: 0.25rem;">
                Student ID: <code><?= e($user['admission_no'] ?? '') ?></code> &bull; Books Borrowed: <strong><?= count($myLoans) ?> / <?= $user['max_borrow_limit'] ?? 4 ?></strong>
            </p>
        </div>
        <div class="flex gap-2" style="flex-wrap: wrap;">
            <a href="/student/card.php" class="btn btn-accent">
                <i data-lucide="qr-code"></i> My QR Library Card
            </a>
            <a href="/student/catalog.php" class="btn btn-outline" style="color: #ffffff; border-color: rgba(255,255,255,0.28); background: rgba(255,255,255,0.08);">
                <i data-lucide="search"></i> Browse Books
            </a>
        </div>
    </div>
</div>

<!-- Metrics & Active StudyPath Grid -->
<div class="grid-2-1" style="margin-bottom: 1.75rem;">
    <!-- Active StudyPath Card -->
    <div class="card">
        <div class="flex justify-between items-center" style="margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <span class="badge badge-info">My Learning Path</span>
                <h3 style="font-size: 1.2rem; margin-top: 0.35rem;">
                    <?= $activePath ? e($activePath['title']) : 'Start a Learning Path' ?>
                </h3>
            </div>
            <a href="/student/studypath.php" class="btn btn-outline btn-sm">
                <?= $activePath ? 'Continue Learning' : 'View Paths' ?> &rarr;
            </a>
        </div>

        <?php if ($activePath): ?>
            <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                <?= e($activePath['description']) ?>
            </p>
            <div style="margin-bottom: 0.5rem;" class="flex justify-between items-center">
                <span style="font-size: 0.8125rem; font-weight: 600;">Progress</span>
                <span style="font-size: 0.8125rem; font-weight: 700; color: var(--accent);"><?= $progressPercent ?>%</span>
            </div>
            <div class="progress-bar-wrap">
                <div class="progress-bar-fill" style="width: <?= $progressPercent ?>%;"></div>
            </div>
            <div style="margin-top: 0.75rem; font-size: 0.78rem; color: var(--text-muted);">
                <?= $activePath['completed_steps'] ?> of <?= $activePath['total_steps'] ?> books completed
            </div>
        <?php else: ?>
            <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                Follow step-by-step book guides created by faculty from beginner to advanced levels.
            </p>
            <a href="/student/studypath.php" class="btn btn-primary btn-sm">Explore Learning Paths</a>
        <?php endif; ?>
    </div>

    <!-- Quick Status & Fines -->
    <div class="card">
        <h3 style="font-size: 1.1rem; margin-bottom: 1rem;">Account Summary</h3>
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <div class="flex justify-between items-center" style="padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-color);">
                <span style="font-size: 0.875rem; color: var(--text-muted);">Books Borrowed</span>
                <strong style="font-size: 1rem;"><?= count($myLoans) ?></strong>
            </div>
            <div class="flex justify-between items-center" style="padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-color);">
                <span style="font-size: 0.875rem; color: var(--text-muted);">Unpaid Fines</span>
                <strong style="font-size: 1rem; color: <?= $unpaidFines > 0 ? 'var(--danger)' : 'var(--success)' ?>;">
                    <?= format_currency($unpaidFines) ?>
                </strong>
            </div>
            <div class="flex justify-between items-center">
                <span style="font-size: 0.875rem; color: var(--text-muted);">Study Seat</span>
                <a href="/student/reading-room.php" class="btn btn-outline btn-sm">Book a Seat</a>
            </div>
        </div>
    </div>
</div>

<!-- Active Issued Books Table -->
<div class="data-table-card" style="margin-bottom: 1.75rem;">
    <div class="table-header">
        <div>
            <h3 style="font-size: 1.1rem;">My Borrowed Books</h3>
            <p style="font-size: 0.78rem; color: var(--text-muted);">Check due dates or renew your current loans</p>
        </div>
        <a href="/student/my-books.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Book &amp; Shelf</th>
                    <th>Copy Barcode</th>
                    <th>Borrowed On</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($myLoans)): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i data-lucide="book-check"></i></div>
                                <h4>No books borrowed right now</h4>
                                <p>Browse the catalog to find your next study book.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($myLoans as $loan): ?>
                        <?php $isOverdue = (strtotime($loan['due_date']) < time()); ?>
                        <tr>
                            <td>
                                <strong><?= e($loan['book_title']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">
                                    Rack <?= e($loan['rack_no']) ?> &bull; Shelf <?= e($loan['shelf_no']) ?>
                                </div>
                            </td>
                            <td><code><?= e($loan['barcode_copy_id']) ?></code></td>
                            <td><?= format_date($loan['issue_date']) ?></td>
                            <td>
                                <strong style="color: <?= $isOverdue ? 'var(--danger)' : 'inherit' ?>;">
                                    <?= format_date($loan['due_date']) ?>
                                </strong>
                            </td>
                            <td>
                                <?php if ($isOverdue): ?>
                                    <span class="badge badge-overdue">Overdue</span>
                                <?php else: ?>
                                    <span class="badge badge-issued">Borrowed</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="/student/my-books.php" class="btn btn-outline btn-sm">
                                    Renew / Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Recommended For You & Notifications -->
<div class="grid-2-1">
    <!-- Recommended Books -->
    <div class="card">
        <div class="flex justify-between items-center" style="margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.5rem;">
            <div>
                <h3 style="font-size: 1.1rem;">Recommended Books</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Popular reads and faculty picks for your courses</p>
            </div>
            <a href="/student/catalog.php" class="btn btn-outline btn-sm">Browse All</a>
        </div>
        <div style="display: flex; flex-direction: column; gap: 0.875rem;">
            <?php if (empty($recommendedBooks)): ?>
                <div class="empty-state" style="padding: 1.5rem 1rem;">
                    <div class="empty-state-icon"><i data-lucide="book-open"></i></div>
                    <h4>No recommendations yet</h4>
                    <p>Browse the catalog to explore available books.</p>
                </div>
            <?php else: ?>
                <?php foreach ($recommendedBooks as $rb): ?>
                    <div class="flex justify-between items-center" style="padding-bottom: 0.875rem; border-bottom: 1px solid var(--border-color); gap: 0.75rem;">
                        <div>
                            <strong><?= e($rb['title']) ?></strong>
                            <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($rb['category_name']) ?> &bull; <?= $rb['available_copies'] ?> available</div>
                        </div>
                        <a href="/student/catalog.php?book=<?= $rb['id'] ?>" class="btn btn-outline btn-sm" style="flex-shrink: 0;">View</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- In-App Notifications -->
    <div class="card">
        <h3 style="font-size: 1.1rem; margin-bottom: 1.15rem;">Notifications</h3>
        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            <?php if (empty($notifications)): ?>
                <div class="empty-state" style="padding: 1.5rem 1rem;">
                    <div class="empty-state-icon"><i data-lucide="bell"></i></div>
                    <h4>All caught up</h4>
                    <p>No unread alerts right now.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <div class="card-subtle" style="padding: 0.85rem; border-left: 3px solid var(--accent);">
                        <strong style="font-size: 0.8125rem; display: block; color: var(--text-heading);"><?= e($n['title']) ?></strong>
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;"><?= e($n['message']) ?></p>
                        <span style="font-size: 0.6875rem; color: var(--text-subtle);"><?= format_date($n['created_at']) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
