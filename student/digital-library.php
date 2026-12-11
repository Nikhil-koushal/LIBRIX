<?php
/**
 * LIBRIX - Student Digital Library & Academic Repository
 * Access faculty courseware, research guides, and authorized PDF documents
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('student');

$pdo = Database::getConnection();
$userId = (int)Auth::id();
$pageTitle = 'Digital Library & Courseware Repository';

// Handle Resource Download / View Counter
if (isset($_GET['download'])) {
    $resId = (int)$_GET['download'];
    $stmt = $pdo->prepare("SELECT * FROM digital_resources WHERE id = ?");
    $stmt->execute([$resId]);
    $res = $stmt->fetch();

    if ($res) {
        $pdo->prepare("UPDATE digital_resources SET download_count = download_count + 1 WHERE id = ?")->execute([$resId]);
        log_activity($userId, 'Digital Resource Accessed', 'DIGITAL_LIBRARY', "Downloaded '{$res['title']}'");
        set_flash('success', "Opening '{$res['title']}'. Authorized academic access granted.");
    }
    redirect('/student/digital-library.php');
}

// Fetch resources
$resources = $pdo->query("
    SELECT dr.*, bc.name as category_name, u.name as uploader_name
    FROM digital_resources dr
    JOIN book_categories bc ON bc.id = dr.category_id
    JOIN users u ON u.id = dr.uploaded_by
    ORDER BY dr.created_at DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Info Banner -->
<div class="hero-banner-card" style="margin-bottom: 1.75rem;">
    <div class="flex justify-between items-center" style="flex-wrap: wrap; gap: 1rem;">
        <div>
            <span class="badge badge-info">Digital Library</span>
            <h2 style="font-size: 1.45rem; margin-top: 0.4rem;">Study Guides, Handouts &amp; Course Notes</h2>
            <p style="font-size: 0.875rem; margin-top: 0.25rem;">
                Downloadable notes, syllabus references, and quick study sheets curated by faculty.
            </p>
        </div>
        <div style="font-size: 0.85rem; color: #cbd5e1; font-weight: 600;">
            <?= count($resources) ?> Files Available
        </div>
    </div>
</div>

<!-- Resources Grid -->
<div class="grid-auto-cards">
    <?php if (empty($resources)): ?>
        <div class="card empty-state" style="grid-column: 1 / -1;">
            <div class="empty-state-icon"><i data-lucide="file-text"></i></div>
            <h4>No digital files uploaded yet</h4>
            <p>Course notes and PDF handouts will appear here once uploaded.</p>
        </div>
    <?php else: ?>
        <?php foreach ($resources as $res): ?>
            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div class="flex justify-between items-center" style="margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                        <span class="badge badge-neutral" style="font-size: 0.72rem;"><?= e($res['category_name']) ?></span>
                        <span style="font-size: 0.75rem; color: var(--text-muted);"><i data-lucide="file-text" style="width: 12px; height: 12px; vertical-align: middle;"></i> PDF</span>
                    </div>

                    <h3 style="font-size: 1.15rem; margin-bottom: 0.35rem;"><?= e($res['title']) ?></h3>
                    <div style="font-size: 0.8125rem; font-weight: 600; color: var(--accent); margin-bottom: 0.5rem;">
                        Subject: <?= e($res['subject']) ?>
                    </div>
                    <p style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                        <?= e($res['description']) ?>
                    </p>
                </div>

                <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; flex-wrap: wrap; gap: 0.5rem;" class="flex justify-between items-center">
                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                        <?= number_format($res['file_size'] / (1024 * 1024), 2) ?> MB &bull; <?= $res['download_count'] ?> Downloads
                    </div>
                    <a href="/student/digital-library.php?download=<?= $res['id'] ?>" class="btn btn-outline btn-sm">
                        <i data-lucide="download"></i> Download PDF
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
