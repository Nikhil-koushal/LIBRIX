<?php
/**
 * LIBRIX - USP 4: Book Demand Intelligence & Procurement Advisory
 * Computes live demand algorithms based on loans, reservations, and search frequency
 * Real MySQL analytics generating actionable purchasing recommendations
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('admin');

$pdo = Database::getConnection();
$pageTitle = 'Book Demand Intelligence';

// 1. Live Demand Analytics Query
// Joins books with loans count, active reservations count, and search query hits
$demandQuery = "
    SELECT b.id, b.title, b.isbn, b.total_copies, b.available_copies,
           c.name as category_name,
           (SELECT COUNT(*) FROM loans WHERE book_id = b.id) as total_borrowed_count,
           (SELECT COUNT(*) FROM reservations WHERE book_id = b.id AND status = 'pending') as pending_reservations_count,
           (SELECT COUNT(*) FROM catalog_searches WHERE LOWER(search_query) LIKE CONCAT('%', LOWER(SUBSTRING_INDEX(b.title, ' ', 2)), '%')) as search_hits,
           -- Compute dynamic Demand Ratio:
           -- High reservations + high loans relative to total physical copies
           ROUND(
               ((SELECT COUNT(*) FROM reservations WHERE book_id = b.id AND status = 'pending') * 3.0) +
               ((SELECT COUNT(*) FROM loans WHERE book_id = b.id) * 1.5) +
               ((SELECT COUNT(*) FROM catalog_searches WHERE LOWER(search_query) LIKE CONCAT('%', LOWER(SUBSTRING_INDEX(b.title, ' ', 2)), '%')) * 0.8) -
               (b.available_copies * 1.2), 
               1
           ) as demand_score
    FROM books b
    JOIN book_categories c ON c.id = b.category_id
    ORDER BY demand_score DESC
";
$booksAnalytics = $pdo->query($demandQuery)->fetchAll();

// 2. High Demand Actionable Recommendations
$recommendations = [];
foreach ($booksAnalytics as $b) {
    $resCount = (int)$b['pending_reservations_count'];
    $availCount = (int)$b['available_copies'];
    $totCopies = (int)$b['total_copies'];
    $score = (float)$b['demand_score'];

    if ($resCount > 0 && $availCount === 0) {
        $needed = max(2, $resCount + 1);
        $recommendations[] = [
            'type' => 'critical',
            'book_title' => $b['title'],
            'isbn' => $b['isbn'],
            'reason' => "This book has {$resCount} student reservation requests waiting with ZERO available copies on shelf.",
            'action' => "Procure {$needed} additional copies immediately to eliminate student bottleneck."
        ];
    } elseif ($resCount > 0 && $availCount < 2) {
        $recommendations[] = [
            'type' => 'warning',
            'book_title' => $b['title'],
            'isbn' => $b['isbn'],
            'reason' => "High waiting pressure: {$resCount} reservations queued with only {$availCount} copy currently available.",
            'action' => "Consider acquiring 2-3 extra physical copies."
        ];
    } elseif ($score > 10.0 && $availCount < 2) {
        $recommendations[] = [
            'type' => 'advisory',
            'book_title' => $b['title'],
            'isbn' => $b['isbn'],
            'reason' => "Consistently elevated borrowing velocity and high search frequency.",
            'action' => "Recommended for supplementary budget allocation."
        ];
    } elseif ($b['total_borrowed_count'] === 0 && $totCopies >= 3) {
        $recommendations[] = [
            'type' => 'underutilized',
            'book_title' => $b['title'],
            'isbn' => $b['isbn'],
            'reason' => "Zero borrowings recorded with {$totCopies} idle copies occupying shelf space.",
            'action' => "Feature in student StudyPaths or promote via library announcement."
        ];
    }
}

// 3. Search Term Frequency Analysis (Demand Intelligence)
$searchStats = $pdo->query("
    SELECT MAX(search_query) as search_query, count(*) as query_count, MAX(searched_at) as last_searched
    FROM catalog_searches
    GROUP BY LOWER(search_query)
    ORDER BY query_count DESC
    LIMIT 6
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Intelligence Overview Notice -->
<div class="hero-banner-card" style="margin-bottom: 1.75rem;">
    <div class="flex justify-between items-center" style="flex-wrap: wrap; gap: 1rem;">
        <div>
            <div class="flex items-center gap-2">
                <span class="badge badge-info">Live Analytics</span>
                <span style="font-size: 0.78rem; color: #cbd5e1;">Calculated directly from library activity</span>
            </div>
            <h2 style="font-size: 1.45rem; margin-top: 0.4rem;">Popular Books &amp; Purchasing Insights</h2>
            <p style="font-size: 0.875rem; max-width: 680px;">
                Combines waiting lists, student searches, borrow counts, and unused stock to help decide which books need extra copies.
            </p>
        </div>
        <div>
            <button type="button" class="btn btn-outline no-print" style="color: #ffffff; border-color: rgba(255,255,255,0.28); background: rgba(255,255,255,0.08);" onclick="window.print()">
                <i data-lucide="printer"></i> Print Report
            </button>
        </div>
    </div>
</div>

<!-- Dynamic Actionable Recommendations Stream -->
<div class="card" style="margin-bottom: 1.75rem; border-left: 4px solid var(--accent);">
    <div class="flex justify-between items-center" style="margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
        <div>
            <h3 style="font-size: 1.1rem;">Suggested Actions</h3>
            <p style="font-size: 0.8125rem;">Recommendations based on reservations, stock levels, and recent borrows</p>
        </div>
        <span class="badge badge-info"><?= count($recommendations) ?> Suggestions</span>
    </div>

    <div style="display: flex; flex-direction: column; gap: 0.875rem;">
        <?php if (empty($recommendations)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i data-lucide="check-circle-2"></i></div>
                <h4>Stock levels look balanced</h4>
                <p>No urgent shortages or unused books detected right now.</p>
            </div>
        <?php else: ?>
            <?php foreach ($recommendations as $rec): ?>
                <?php
                $borderColor = match ($rec['type']) {
                    'critical' => 'var(--danger)',
                    'warning' => 'var(--warning)',
                    'underutilized' => '#64748b',
                    default => 'var(--accent)'
                };
                ?>
                <div class="card-subtle" style="border-left: 4px solid <?= $borderColor ?>;">
                    <div class="flex justify-between items-center" style="flex-wrap: wrap; gap: 0.5rem;">
                        <strong style="font-size: 1rem; color: var(--text-heading);"><?= e($rec['book_title']) ?></strong>
                        <span class="badge badge-<?= $rec['type'] === 'critical' ? 'danger' : ($rec['type'] === 'warning' ? 'warning' : 'neutral') ?>">
                            <?= strtoupper($rec['type']) ?>
                        </span>
                    </div>
                    <p style="font-size: 0.8125rem; color: var(--text-muted); margin: 0.35rem 0;">
                        <strong>Why:</strong> <?= e($rec['reason']) ?>
                    </p>
                    <div style="font-size: 0.875rem; color: var(--text-main); font-weight: 600; margin-top: 0.35rem;">
                        <i data-lucide="arrow-right-circle" style="width: 14px; height: 14px; color: var(--accent); vertical-align: middle;"></i>
                        <strong>Next Step:</strong> <?= e($rec['action']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Two-Column Demand Analytics Table & Top Search Terms -->
<div class="grid-2-1" style="gap: 1.5rem; align-items: start;">
    <!-- Live Demand Scoreboard -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.1rem;">Most Requested Books</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Ranked by borrows, waiting lists, and demand score</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Book &amp; Category</th>
                        <th>Copies</th>
                        <th>Borrows</th>
                        <th>Waiting</th>
                        <th>Score</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($booksAnalytics)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-state-icon"><i data-lucide="trending-up"></i></div>
                                    <h4>No demand data yet</h4>
                                    <p>Data will appear here once books are cataloged and borrowed.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($booksAnalytics as $bk): ?>
                            <tr>
                                <td>
                                    <strong><?= e($bk['title']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($bk['category_name']) ?></div>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: <?= $bk['available_copies'] === 0 ? 'var(--danger)' : 'var(--success)' ?>;">
                                        <?= $bk['available_copies'] ?> / <?= $bk['total_copies'] ?>
                                    </span>
                                </td>
                                <td><?= $bk['total_borrowed_count'] ?></td>
                                <td>
                                    <?php if ($bk['pending_reservations_count'] > 0): ?>
                                        <span class="badge badge-warning"><?= $bk['pending_reservations_count'] ?> Waiting</span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.8125rem;">0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="font-size: 0.95rem; color: <?= (float)$bk['demand_score'] > 8 ? 'var(--accent)' : 'var(--text-muted)' ?>;">
                                        <?= $bk['demand_score'] ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Search Queries Frequency Intelligence -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.1rem;">Top Student Searches</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Popular keywords from catalog searches</p>
            </div>
            <i data-lucide="search" style="color: var(--accent); width: 18px; height: 18px;"></i>
        </div>
        <div style="padding: 1.25rem;">
            <?php if (empty($searchStats)): ?>
                <div class="empty-state" style="padding: 1.5rem 1rem;">
                    <div class="empty-state-icon"><i data-lucide="search"></i></div>
                    <h4>No searches yet</h4>
                    <p>Student search keywords will show up here.</p>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 0.875rem;">
                    <?php foreach ($searchStats as $term): ?>
                        <div class="flex justify-between items-center" style="padding-bottom: 0.65rem; border-bottom: 1px solid var(--border-color); gap: 0.5rem;">
                            <div style="min-width: 0;">
                                <strong style="font-size: 0.875rem; word-break: break-word;">"<?= e($term['search_query']) ?>"</strong>
                                <div style="font-size: 0.72rem; color: var(--text-muted);"><?= format_date($term['last_searched'], true) ?></div>
                            </div>
                            <span class="badge badge-neutral" style="flex-shrink: 0;"><?= $term['query_count'] ?> Searches</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
