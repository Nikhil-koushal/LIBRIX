<?php
/**
 * LIBRIX — Dynamic Role-Based Sidebar Navigation
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$user = Auth::user();
$role = $user['role'] ?? 'guest';
$currentUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

function is_nav_active(string $path, string $currentUri): string {
    return ($path === $currentUri || str_starts_with($currentUri, $path)) ? 'active' : '';
}
?>
<aside class="app-sidebar" aria-label="Main navigation">
    <div class="sidebar-brand">
        <a href="/<?= e($role) ?>/index.php" class="sidebar-brand-link">
            <span class="brand-mark"><i data-lucide="book-open" style="width: 18px; height: 18px;"></i></span>
            <span class="sidebar-brand-text">LIBRIX</span>
        </a>
        <div class="flex items-center gap-2">
            <span class="role-pill role-pill-<?= e($role) ?>"><?= e($role) ?></span>
            <button type="button" id="sidebar-collapse-btn" class="sidebar-collapse-btn" title="Collapse or expand sidebar" aria-label="Collapse or expand sidebar">
                <i data-lucide="panel-left-close"></i>
            </button>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
            <div class="nav-section-title">Management</div>
            <a href="/admin/index.php" class="sidebar-item <?= is_nav_active('/admin/index.php', $currentUri) ?>" title="Overview">
                <i data-lucide="layout-dashboard"></i> <span class="sidebar-label">Overview</span>
            </a>
            <a href="/admin/users.php" class="sidebar-item <?= is_nav_active('/admin/users.php', $currentUri) ?>" title="Users &amp; Staff">
                <i data-lucide="users"></i> <span class="sidebar-label">Users &amp; Staff</span>
            </a>
            <a href="/admin/inventory.php" class="sidebar-item <?= is_nav_active('/admin/inventory.php', $currentUri) ?>" title="Book Categories">
                <i data-lucide="boxes"></i> <span class="sidebar-label">Book Categories</span>
            </a>

            <div class="nav-section-title">Insights &amp; Spaces</div>
            <a href="/admin/demand.php" class="sidebar-item <?= is_nav_active('/admin/demand.php', $currentUri) ?>" title="Popular Books &amp; Demand">
                <i data-lucide="trending-up"></i> <span class="sidebar-label">Popular Books &amp; Demand</span>
            </a>
            <a href="/admin/reading-room.php" class="sidebar-item <?= is_nav_active('/admin/reading-room.php', $currentUri) ?>" title="Reading Room Seats">
                <i data-lucide="armchair"></i> <span class="sidebar-label">Reading Room Seats</span>
            </a>

            <div class="nav-section-title">Rules &amp; Logs</div>
            <a href="/admin/policies.php" class="sidebar-item <?= is_nav_active('/admin/policies.php', $currentUri) ?>" title="Library Rules &amp; Fines">
                <i data-lucide="sliders"></i> <span class="sidebar-label">Library Rules &amp; Fines</span>
            </a>
            <a href="/admin/audit.php" class="sidebar-item <?= is_nav_active('/admin/audit.php', $currentUri) ?>" title="Activity History">
                <i data-lucide="shield-alert"></i> <span class="sidebar-label">Activity History</span>
            </a>

        <?php elseif ($role === 'librarian'): ?>
            <div class="nav-section-title">Issue &amp; Return</div>
            <a href="/librarian/index.php" class="sidebar-item <?= is_nav_active('/librarian/index.php', $currentUri) ?>" title="Desk Overview">
                <i data-lucide="layout-dashboard"></i> <span class="sidebar-label">Desk Overview</span>
            </a>
            <a href="/librarian/qr-scanner.php" class="sidebar-item <?= is_nav_active('/librarian/qr-scanner.php', $currentUri) ?>" title="QR Issue &amp; Return">
                <i data-lucide="qr-code"></i> <span class="sidebar-label">QR Issue &amp; Return</span>
            </a>
            <a href="/librarian/issue-return.php" class="sidebar-item <?= is_nav_active('/librarian/issue-return.php', $currentUri) ?>" title="Issue &amp; Return Books">
                <i data-lucide="arrow-left-right"></i> <span class="sidebar-label">Issue &amp; Return Books</span>
            </a>
            <a href="/librarian/reservations.php" class="sidebar-item <?= is_nav_active('/librarian/reservations.php', $currentUri) ?>" title="Book Hold Queue">
                <i data-lucide="clock"></i> <span class="sidebar-label">Book Hold Queue</span>
            </a>
            <a href="/librarian/fines.php" class="sidebar-item <?= is_nav_active('/librarian/fines.php', $currentUri) ?>" title="Overdue &amp; Fines">
                <i data-lucide="receipt"></i> <span class="sidebar-label">Overdue &amp; Fines</span>
            </a>

            <div class="nav-section-title">Books &amp; Spaces</div>
            <a href="/librarian/books.php" class="sidebar-item <?= is_nav_active('/librarian/books.php', $currentUri) ?>" title="Manage Books &amp; Copies">
                <i data-lucide="book"></i> <span class="sidebar-label">Manage Books &amp; Copies</span>
            </a>
            <a href="/librarian/seats.php" class="sidebar-item <?= is_nav_active('/librarian/seats.php', $currentUri) ?>" title="Reading Room Live">
                <i data-lucide="armchair"></i> <span class="sidebar-label">Reading Room Live</span>
            </a>
            <a href="/librarian/reports.php" class="sidebar-item <?= is_nav_active('/librarian/reports.php', $currentUri) ?>" title="Circulation Reports">
                <i data-lucide="file-spreadsheet"></i> <span class="sidebar-label">Circulation Reports</span>
            </a>

        <?php elseif ($role === 'student'): ?>
            <div class="nav-section-title">My Library</div>
            <a href="/student/index.php" class="sidebar-item <?= is_nav_active('/student/index.php', $currentUri) ?>" title="My Dashboard">
                <i data-lucide="layout-dashboard"></i> <span class="sidebar-label">My Dashboard</span>
            </a>
            <a href="/student/catalog.php" class="sidebar-item <?= is_nav_active('/student/catalog.php', $currentUri) ?>" title="Browse Books">
                <i data-lucide="compass"></i> <span class="sidebar-label">Browse Books</span>
            </a>
            <a href="/student/studypath.php" class="sidebar-item <?= is_nav_active('/student/studypath.php', $currentUri) ?>" title="My Learning Paths">
                <i data-lucide="milestone"></i> <span class="sidebar-label">My Learning Paths</span>
            </a>
            <a href="/student/my-books.php" class="sidebar-item <?= is_nav_active('/student/my-books.php', $currentUri) ?>" title="My Borrowed Books">
                <i data-lucide="book-marked"></i> <span class="sidebar-label">My Borrowed Books</span>
            </a>
            <a href="/student/card.php" class="sidebar-item <?= is_nav_active('/student/card.php', $currentUri) ?>" title="My QR Library Card">
                <i data-lucide="qr-code"></i> <span class="sidebar-label">My QR Library Card</span>
            </a>
            <a href="/student/reading-room.php" class="sidebar-item <?= is_nav_active('/student/reading-room.php', $currentUri) ?>" title="Book a Reading Seat">
                <i data-lucide="armchair"></i> <span class="sidebar-label">Book a Reading Seat</span>
            </a>
            <a href="/student/digital-library.php" class="sidebar-item <?= is_nav_active('/student/digital-library.php', $currentUri) ?>" title="Digital Resources">
                <i data-lucide="file-text"></i> <span class="sidebar-label">Digital Resources</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <button type="button" class="sidebar-theme-btn" data-theme-toggle>
            <span class="flex items-center gap-2">
                <i data-lucide="sun" data-theme-icon></i>
                <span class="theme-label-text" data-theme-text>Light Mode</span>
            </span>
        </button>

        <div class="sidebar-user">
            <div class="user-info-brief">
                <div class="user-avatar-circle">
                    <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                </div>
                <div class="user-names">
                    <div class="user-full-name"><?= e($user['name'] ?? 'User') ?></div>
                    <div class="user-role-label"><?= e($user['user_code'] ?? '') ?></div>
                </div>
            </div>
            <a href="/auth/logout.php" class="sidebar-logout-btn" title="Sign Out" aria-label="Sign Out">
                <i data-lucide="log-out" style="width: 18px; height: 18px;"></i>
            </a>
        </div>
    </div>
</aside>
