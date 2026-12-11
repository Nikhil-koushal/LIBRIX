<?php
/**
 * LIBRIX - Admin System Audit & Security Activity Trail
 * Comprehensive logs of user actions, circulation transactions, and system modifications
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('admin');

$pdo = Database::getConnection();
$pageTitle = 'System Audit & Activity Trail';

// Filter by module
$module = trim($_GET['module'] ?? '');
$sql = "
    SELECT a.*, u.name as user_name, u.role as user_role, u.user_code
    FROM activity_logs a
    LEFT JOIN users u ON u.id = a.user_id
    WHERE 1=1
";
$params = [];
if (!empty($module)) {
    $sql .= " AND a.module = ?";
    $params[] = $module;
}
$sql .= " ORDER BY a.created_at DESC LIMIT 50";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Modules list for filtering
$modules = $pdo->query("SELECT DISTINCT module FROM activity_logs ORDER BY module ASC")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="margin-bottom: 1.5rem;">
    <form method="GET" action="/admin/audit.php" class="flex items-center gap-4" style="flex-wrap: wrap;">
        <label class="form-label" for="audit-module-filter" style="margin-bottom: 0;">Filter by Area:</label>
        <select id="audit-module-filter" name="module" class="form-select" style="max-width: 240px;" onchange="this.form.submit()">
            <option value="">All Modules</option>
            <?php foreach ($modules as $m): ?>
                <option value="<?= e($m) ?>" <?= $module === $m ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($module)): ?>
            <a href="/admin/audit.php" class="btn btn-outline btn-sm">Clear Filter</a>
        <?php endif; ?>
    </form>
</div>

<div class="data-table-card">
    <div class="table-header">
        <div>
            <h3 style="font-size: 1.1rem;">Activity History</h3>
            <p style="font-size: 0.78rem; color: var(--text-muted);">Latest 50 recorded system and user events</p>
        </div>
        <span class="badge badge-info"><?= count($logs) ?> Events</span>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Area</th>
                    <th>Details</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i data-lucide="activity"></i></div>
                                <h4>No activity records found</h4>
                                <p>Try clearing the filter or check back after library activity occurs.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td style="font-size: 0.75rem; color: var(--text-muted); white-space: nowrap;">
                                <?= format_date($log['created_at'], true) ?>
                            </td>
                            <td>
                                <strong><?= e($log['user_name'] ?? 'System Core') ?></strong>
                                <?php if (!empty($log['user_role'])): ?>
                                    <div style="font-size: 0.7rem; color: var(--text-muted);"><?= e($log['user_code']) ?> (<?= e($log['user_role']) ?>)</div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e($log['action']) ?></strong></td>
                            <td><span class="badge badge-neutral"><?= e($log['module']) ?></span></td>
                            <td style="font-size: 0.8125rem; max-width: 320px; word-break: break-word;">
                                <?= e($log['details'] ?? 'Standard activity') ?>
                            </td>
                            <td><code style="font-size: 0.75rem;"><?= e($log['ip_address'] ?? '127.0.0.1') ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
