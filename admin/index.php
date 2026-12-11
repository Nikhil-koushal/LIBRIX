<?php
/**
 * LIBRIX - Administrator Overview Dashboard
 * Real MySQL-backed Metrics, Chart.js Analytics, System Audit
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('admin');

$pdo = Database::getConnection();
$pageTitle = 'Executive Overview';

// 1. Live System Statistics
$totalBooks = (int)$pdo->query("SELECT count(*) FROM books")->fetchColumn();
$totalCopies = (int)$pdo->query("SELECT count(*) FROM book_copies")->fetchColumn();
$totalMembers = (int)$pdo->query("SELECT count(*) FROM users WHERE role = 'student'")->fetchColumn();
$activeLoans = (int)$pdo->query("SELECT count(*) FROM loans WHERE status = 'active'")->fetchColumn();
$overdueLoans = (int)$pdo->query("SELECT count(*) FROM loans WHERE status = 'overdue' OR (status = 'active' AND due_date < NOW())")->fetchColumn();
$totalFinesCollected = (float)$pdo->query("SELECT COALESCE(SUM(amount_paid), 0) FROM payments")->fetchColumn();
$totalUnpaidFines = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'unpaid'")->fetchColumn();

// 2. Category Distribution for Chart.js
$catData = $pdo->query("
    SELECT c.name, count(b.id) as book_count
    FROM book_categories c
    LEFT JOIN books b ON b.category_id = c.id
    GROUP BY c.id
    ORDER BY book_count DESC
")->fetchAll();

$catLabels = array_column($catData, 'name');
$catCounts = array_map('intval', array_column($catData, 'book_count'));

// 3. Circulation Status Breakdown
$loanBreakdown = $pdo->query("
    SELECT status, count(*) as count
    FROM loans
    GROUP BY status
")->fetchAll();

// 4. Recent System Audit Trail
$recentAudits = $pdo->query("
    SELECT a.*, u.name as user_name, u.role as user_role
    FROM activity_logs a
    LEFT JOIN users u ON u.id = a.user_id
    ORDER BY a.created_at DESC
    LIMIT 6
")->fetchAll();

// 5. Recent Circulation Transactions
$recentLoans = $pdo->query("
    SELECT l.*, b.title as book_title, u.name as student_name, bc.barcode_copy_id
    FROM loans l
    JOIN books b ON b.id = l.book_id
    JOIN users u ON u.id = l.user_id
    JOIN book_copies bc ON bc.id = l.copy_id
    ORDER BY l.created_at DESC
    LIMIT 5
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Metric Cards -->
<div class="metrics-grid">
    <div class="stat-card">
        <div class="stat-info">
            <p>Book Titles</p>
            <h2><?= $totalBooks ?></h2>
            <small class="stat-sub" style="color: var(--text-muted);"><?= $totalCopies ?> physical copies</small>
        </div>
        <div class="stat-icon stat-icon-teal">
            <i data-lucide="book-open"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Students</p>
            <h2><?= $totalMembers ?></h2>
            <small class="stat-sub" style="color: var(--success);">Active accounts</small>
        </div>
        <div class="stat-icon stat-icon-success">
            <i data-lucide="users"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Borrowed Books</p>
            <h2><?= $activeLoans ?></h2>
            <small class="stat-sub" style="color: <?= $overdueLoans > 0 ? 'var(--danger)' : 'var(--text-muted)' ?>;"><?= $overdueLoans ?> overdue</small>
        </div>
        <div class="stat-icon stat-icon-warning">
            <i data-lucide="arrow-left-right"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Fines Collected</p>
            <h2><?= format_currency($totalFinesCollected) ?></h2>
            <small class="stat-sub" style="color: var(--text-muted);">Pending: <?= format_currency($totalUnpaidFines) ?></small>
        </div>
        <div class="stat-icon stat-icon-pink">
            <i data-lucide="receipt"></i>
        </div>
    </div>
</div>

<!-- Analytics Charts Grid -->
<div class="grid-2-1" style="margin-bottom: 1.75rem;">
    <div class="card">
        <div class="flex justify-between items-center" style="margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h3 style="font-size: 1.1rem;">Books by Category</h3>
                <p style="font-size: 0.8125rem;">Book titles across each subject area</p>
            </div>
            <span class="badge badge-neutral"><?= count($catData) ?> Categories</span>
        </div>
        <div style="height: 280px; position: relative;">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>

    <div class="card">
        <div style="margin-bottom: 1.25rem;">
            <h3 style="font-size: 1.1rem;">Quick Shortcuts</h3>
            <p style="font-size: 0.8125rem;">Jump to insights, accounts, seats, and rules</p>
        </div>
        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            <a href="/admin/demand.php" class="btn btn-outline" style="justify-content: flex-start; text-align: left; padding: 0.875rem; white-space: normal;">
                <i data-lucide="trending-up" style="color: var(--accent);"></i>
                <div>
                    <div style="font-weight: 600;">Popular Books &amp; Demand</div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);">See purchasing tips and search trends</div>
                </div>
            </a>
            <a href="/admin/users.php" class="btn btn-outline" style="justify-content: flex-start; text-align: left; padding: 0.875rem; white-space: normal;">
                <i data-lucide="user-plus" style="color: var(--success);"></i>
                <div>
                    <div style="font-weight: 600;">Users &amp; Staff</div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);">Add librarians and manage accounts</div>
                </div>
            </a>
            <a href="/admin/reading-room.php" class="btn btn-outline" style="justify-content: flex-start; text-align: left; padding: 0.875rem; white-space: normal;">
                <i data-lucide="armchair" style="color: var(--warning);"></i>
                <div>
                    <div style="font-weight: 600;">Reading Room Seats</div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);">Add or manage study desks</div>
                </div>
            </a>
            <a href="/admin/policies.php" class="btn btn-outline" style="justify-content: flex-start; text-align: left; padding: 0.875rem; white-space: normal;">
                <i data-lucide="sliders" style="color: var(--secondary);"></i>
                <div>
                    <div style="font-weight: 600;">Borrowing &amp; Fine Rules</div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);">Set loan days, limits, and late fees</div>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- Two-Column Recent Activity & Live Loans -->
<div class="grid-2">
    <!-- Recent Loans -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.05rem;">Recent Book Loans</h3>
                <p style="font-size: 0.75rem; color: var(--text-muted);">Latest issues and returns</p>
            </div>
            <a href="/librarian/issue-return.php" class="btn btn-outline btn-sm">Open Desk</a>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Book Title</th>
                        <th>Student</th>
                        <th>Status</th>
                        <th>Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentLoans)): ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state" style="padding: 1.75rem 1rem;">
                                    <div class="empty-state-icon"><i data-lucide="book-open"></i></div>
                                    <h4>No loans yet</h4>
                                    <p>Recent checkouts and returns will appear here.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentLoans as $loan): ?>
                            <tr>
                                <td>
                                    <strong><?= e($loan['book_title']) ?></strong>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);"><?= e($loan['barcode_copy_id']) ?></div>
                                </td>
                                <td><?= e($loan['student_name']) ?></td>
                                <td>
                                    <?php
                                    $badgeClass = match ($loan['status']) {
                                        'active' => 'badge-issued',
                                        'returned' => 'badge-available',
                                        'overdue' => 'badge-overdue',
                                        default => 'badge-neutral'
                                    };
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= e(ucfirst($loan['status'])) ?></span>
                                </td>
                                <td><?= format_date($loan['due_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- System Audit Log -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.05rem;">Activity History</h3>
                <p style="font-size: 0.75rem; color: var(--text-muted);">Recent system events</p>
            </div>
            <a href="/admin/audit.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Action</th>
                        <th>Area</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentAudits)): ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state" style="padding: 1.75rem 1rem;">
                                    <div class="empty-state-icon"><i data-lucide="activity"></i></div>
                                    <h4>No recent activity</h4>
                                    <p>Events will be logged automatically as users interact with LIBRIX.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentAudits as $log): ?>
                            <tr>
                                <td>
                                    <strong><?= e($log['user_name'] ?? 'System') ?></strong>
                                    <div style="font-size: 0.7rem; color: var(--text-muted);"><?= e($log['user_role'] ?? 'system') ?></div>
                                </td>
                                <td>
                                    <span><?= e($log['action']) ?></span>
                                    <?php if (!empty($log['details'])): ?>
                                        <div style="font-size: 0.7rem; color: var(--text-muted);"><?= e(substr($log['details'], 0, 45)) ?>...</div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-neutral"><?= e($log['module']) ?></span></td>
                                <td style="font-size: 0.75rem; color: var(--text-muted);"><?= format_date($log['created_at'], true) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('categoryChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    function getChartTheme() {
        const isDark = (typeof getLibrixTheme === 'function' ? getLibrixTheme() : document.documentElement.getAttribute('data-theme')) === 'dark';
        return {
            text: isDark ? '#94a3b8' : '#475569',
            grid: isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(15, 23, 42, 0.08)',
            bar: isDark ? '#3b82f6' : '#2563eb',
            barHover: isDark ? '#14b8a6' : '#0d9488',
            tooltipBg: isDark ? '#0f172a' : '#1e293b',
            tooltipBorder: isDark ? '#334155' : '#cbd5e1'
        };
    }

    const palette = getChartTheme();
    const categoryChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($catLabels) ?>,
            datasets: [{
                label: 'Book Titles',
                data: <?= json_encode($catCounts) ?>,
                backgroundColor: palette.bar,
                hoverBackgroundColor: palette.barHover,
                borderRadius: 6,
                maxBarThickness: 38
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: palette.tooltipBg,
                    borderColor: palette.tooltipBorder,
                    borderWidth: 1,
                    titleColor: '#f8fafc',
                    bodyColor: '#e2e8f0',
                    padding: 10
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, color: palette.text },
                    grid: { color: palette.grid }
                },
                x: {
                    ticks: {
                        color: palette.text,
                        callback: function(val) {
                            let label = this.getLabelForValue(val);
                            return label.length > 15 ? label.substr(0, 15) + '...' : label;
                        }
                    },
                    grid: { display: false }
                }
            }
        }
    });

    window.addEventListener('librix:themechange', () => {
        const next = getChartTheme();
        categoryChart.data.datasets[0].backgroundColor = next.bar;
        categoryChart.data.datasets[0].hoverBackgroundColor = next.barHover;
        categoryChart.options.scales.y.ticks.color = next.text;
        categoryChart.options.scales.y.grid.color = next.grid;
        categoryChart.options.scales.x.ticks.color = next.text;
        categoryChart.options.plugins.tooltip.backgroundColor = next.tooltipBg;
        categoryChart.options.plugins.tooltip.borderColor = next.tooltipBorder;
        categoryChart.update();
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
