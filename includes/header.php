<?php
/**
 * LIBRIX — Shared Top Header Component
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/auth.php';

$currentUser = Auth::user();
$pageTitle = $pageTitle ?? 'Dashboard';
$role = $currentUser['role'] ?? 'guest';
$roleLabel = match ($role) {
    'admin'     => 'Administrator',
    'librarian' => 'Librarian',
    'student'   => 'Student',
    default     => 'Guest',
};
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= APP_NAME ?></title>
    <script>
        (function () {
            var t = localStorage.getItem('librix_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Stylesheets -->
    <link rel="stylesheet" href="/assets/css/main.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
<?= render_flashes() ?>

<?php if (Auth::check()): ?>
<div class="app-wrapper" id="app-wrapper">
    <div class="sidebar-backdrop" id="sidebar-backdrop"></div>
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <div class="app-main">
        <header class="app-topbar">
            <div class="flex items-center gap-3" style="min-width: 0; flex: 1;">
                <button type="button" id="sidebar-toggle-btn" class="btn btn-outline btn-sm sidebar-toggle-btn" aria-label="Open navigation menu">
                    <i data-lucide="menu"></i>
                </button>
                <div class="topbar-title-wrap" style="min-width: 0;">
                    <h1><?= e($pageTitle) ?></h1>
                    <div class="topbar-subtitle"><?= APP_NAME ?> &bull; <?= e($roleLabel) ?> Portal</div>
                </div>
            </div>
            <div class="topbar-actions">
                <button type="button" class="theme-toggle-btn" data-theme-toggle>
                    <i data-lucide="sun" data-theme-icon></i>
                    <span data-theme-text>Light Mode</span>
                </button>
                <a href="/index.php" class="btn btn-outline btn-sm topbar-catalog-link" title="View Public Library Catalog">
                    <i data-lucide="globe"></i> <span class="topbar-link-label">Public Catalog</span>
                </a>
                <div class="user-pill-chip">
                    <div class="user-avatar-circle" style="width: 28px; height: 28px; font-size: 0.75rem;">
                        <?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 1)) ?>
                    </div>
                    <span><?= e($currentUser['name'] ?? 'User') ?></span>
                </div>
            </div>
        </header>
        <main class="dashboard-content">
<?php endif; ?>
