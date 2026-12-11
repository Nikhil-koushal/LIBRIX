<?php
/**
 * LIBRIX - USP 1: Smart StudyPath (Personalized Learning Roadmap)
 * Multi-level roadmaps: Beginner -> Intermediate -> Advanced
 * Live copy availability, shelf locations, and progress tracking
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('student');

$pdo = Database::getConnection();
$user = Auth::user();
$userId = (int)$user['id'];
$pageTitle = 'Smart StudyPath — Personalized Roadmap';

// Fetch all published StudyPaths
$studyPaths = $pdo->query("
    SELECT sp.*, count(spb.book_id) as total_books
    FROM study_paths sp
    LEFT JOIN study_path_books spb ON spb.study_path_id = sp.id
    WHERE sp.is_published = 1
    GROUP BY sp.id
    ORDER BY sp.id ASC
")->fetchAll();

// Current selected StudyPath (default to first or from GET)
$selectedPathId = (int)($_GET['path_id'] ?? ($studyPaths[0]['id'] ?? 1));

// Fetch details for the selected StudyPath
$currentPathStmt = $pdo->prepare("SELECT * FROM study_paths WHERE id = ? AND is_published = 1");
$currentPathStmt->execute([$selectedPathId]);
$currentPath = $currentPathStmt->fetch();

if (!$currentPath) {
    set_flash('error', 'The requested StudyPath does not exist.');
    redirect('/student/studypath.php');
}

// Fetch all books for this StudyPath with reading progress and live copy availability
$booksStmt = $pdo->prepare("
    SELECT spb.level, spb.step_number, spb.key_topics, spb.recommended_duration_days,
           b.id as book_id, b.title, b.isbn, b.cover_image, b.total_copies, b.available_copies,
           GROUP_CONCAT(DISTINCT ba.author_name SEPARATOR ', ') as authors,
           (SELECT CONCAT('Rack: ', rack_no, ', Shelf: ', shelf_no) 
            FROM book_copies 
            WHERE book_id = b.id AND status = 'available' 
            LIMIT 1) as available_shelf_location,
           MAX(rp.status) as reading_status, MAX(rp.notes) as notes, MAX(rp.completed_at) as completed_at
    FROM study_path_books spb
    JOIN books b ON b.id = spb.book_id
    LEFT JOIN book_authors ba ON ba.book_id = b.id
    LEFT JOIN reading_progress rp ON rp.study_path_id = spb.study_path_id 
                                  AND rp.book_id = b.id 
                                  AND rp.user_id = ?
    WHERE spb.study_path_id = ?
    GROUP BY spb.id, b.id
    ORDER BY 
        CASE spb.level
            WHEN 'beginner' THEN 1
            WHEN 'intermediate' THEN 2
            WHEN 'advanced' THEN 3
            ELSE 4
        END,
        spb.step_number ASC
");
$booksStmt->execute([$userId, $selectedPathId]);
$pathBooks = $booksStmt->fetchAll();

// Group books by level
$levels = [
    'beginner' => ['title' => 'Level 1: Foundations (Beginner)', 'badge' => 'badge-available', 'books' => []],
    'intermediate' => ['title' => 'Level 2: Deep Dive (Intermediate)', 'badge' => 'badge-issued', 'books' => []],
    'advanced' => ['title' => 'Level 3: Mastery & Scale (Advanced)', 'badge' => 'badge-overdue', 'books' => []]
];

$totalSteps = count($pathBooks);
$completedSteps = 0;
foreach ($pathBooks as $bk) {
    if (isset($levels[$bk['level']])) {
        $levels[$bk['level']]['books'][] = $bk;
    }
    if ($bk['reading_status'] === 'completed') {
        $completedSteps++;
    }
}
$completionRate = $totalSteps > 0 ? (int)round(($completedSteps / $totalSteps) * 100) : 0;

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Info Banner -->
<div class="hero-banner-card" style="margin-bottom: 1.75rem;">
    <div class="flex justify-between items-center" style="flex-wrap: wrap; gap: 1.5rem;">
        <div style="max-width: 680px;">
            <div class="flex items-center gap-2" style="margin-bottom: 0.5rem; flex-wrap: wrap;">
                <span class="badge badge-info"><?= e($currentPath['domain']) ?></span>
                <span class="badge" style="background: rgba(255,255,255,0.16); color: #ffffff;">
                    <i data-lucide="award" style="width: 12px; height: 12px;"></i> <?= e($currentPath['badge_name']) ?>
                </span>
            </div>
            <h2 style="font-size: 1.65rem;"><?= e($currentPath['title']) ?></h2>
            <p style="font-size: 0.9rem; margin-top: 0.5rem; line-height: 1.55;">
                <?= e($currentPath['description']) ?>
            </p>
        </div>

        <!-- Progress Overview -->
        <div style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.16); border-radius: var(--radius-lg); padding: 1.25rem 1.75rem; text-align: center; min-width: 220px;">
            <div style="font-size: 0.78rem; color: #cbd5e1; text-transform: uppercase; font-weight: 700;">Your Progress</div>
            <div style="font-size: 2.25rem; font-weight: 800; color: #60a5fa; margin: 0.25rem 0;">
                <?= $completionRate ?>%
            </div>
            <div class="progress-bar-wrap" style="background: rgba(255,255,255,0.14); height: 6px;">
                <div class="progress-bar-fill" style="width: <?= $completionRate ?>%; background: #60a5fa;"></div>
            </div>
            <div style="font-size: 0.75rem; color: #cbd5e1; margin-top: 0.5rem;">
                <?= $completedSteps ?> of <?= $totalSteps ?> Books Completed
            </div>
        </div>
    </div>
</div>

<!-- Switch Roadmaps Tabs -->
<div class="flex gap-2" style="margin-bottom: 1.75rem; overflow-x: auto; padding-bottom: 0.5rem;">
    <?php foreach ($studyPaths as $sp): ?>
        <a href="/student/studypath.php?path_id=<?= $sp['id'] ?>" 
           class="btn <?= $sp['id'] === $selectedPathId ? 'btn-primary' : 'btn-outline' ?>" 
           style="border-radius: var(--radius-full); white-space: nowrap;">
            <i data-lucide="<?= e($sp['icon'] ?? 'compass') ?>" style="width: 16px; height: 16px;"></i>
            <?= e($sp['title']) ?> (<?= $sp['total_books'] ?>)
        </a>
    <?php endforeach; ?>
</div>

<!-- Structured Progression Levels -->
<div style="display: flex; flex-direction: column; gap: 2.25rem;">
    <?php foreach ($levels as $lvlKey => $lvlData): ?>
        <?php if (!empty($lvlData['books'])): ?>
            <div>
                <div class="flex items-center gap-3" style="margin-bottom: 1.15rem; flex-wrap: wrap;">
                    <span class="badge <?= $lvlData['badge'] ?>" style="font-size: 0.8125rem; padding: 0.35rem 0.75rem;">
                        <?= e($lvlData['title']) ?>
                    </span>
                    <span style="font-size: 0.8125rem; color: var(--text-muted);">
                        Suggested reading order &amp; shelf locations
                    </span>
                </div>

                <div class="grid-auto-cards">
                    <?php foreach ($lvlData['books'] as $step): ?>
                        <?php
                        $st = $step['reading_status'] ?? 'not_started';
                        $statusClass = match ($st) {
                            'completed' => 'border-left: 4px solid var(--success);',
                            'reading'   => 'border-left: 4px solid var(--warning);',
                            default     => 'border-left: 4px solid var(--border-color);'
                        };
                        ?>
                        <div class="card" style="<?= $statusClass ?> display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <div class="flex justify-between items-center" style="margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                                    <span style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                        Step #<?= $step['step_number'] ?> &bull; ~<?= $step['recommended_duration_days'] ?> Days
                                    </span>
                                    <span class="badge badge-<?= $st === 'completed' ? 'success' : ($st === 'reading' ? 'warning' : 'neutral') ?>">
                                        <?= ucfirst(str_replace('_', ' ', $st)) ?>
                                    </span>
                                </div>

                                <h3 style="font-size: 1.15rem; margin-bottom: 0.25rem;"><?= e($step['title']) ?></h3>
                                <p style="font-size: 0.8125rem; font-weight: 500; color: var(--text-main); margin-bottom: 0.75rem;">
                                    By <?= e($step['authors'] ?? 'Faculty Authors') ?>
                                </p>

                                <div class="card-subtle" style="padding: 0.75rem; margin-bottom: 1rem;">
                                    <div style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">What You Will Learn:</div>
                                    <div style="font-size: 0.8125rem; color: var(--text-main); margin-top: 0.25rem;">
                                        <?= e($step['key_topics']) ?>
                                    </div>
                                </div>

                                <!-- Shelf Location & Live Availability -->
                                <div class="flex items-center justify-between" style="font-size: 0.8125rem; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 0.5rem;">
                                    <div>
                                        <i data-lucide="map-pin" style="width: 14px; height: 14px; color: var(--accent); vertical-align: middle;"></i>
                                        <strong><?= e($step['available_shelf_location'] ?? 'Ask Desk for Shelf') ?></strong>
                                    </div>
                                    <div>
                                        <?php if ($step['available_copies'] > 0): ?>
                                            <span style="color: var(--success); font-weight: 600;">
                                                <?= $step['available_copies'] ?> / <?= $step['total_copies'] ?> Available
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--danger); font-weight: 600;">Checked out</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Progress Interactive Action -->
                            <div class="flex items-center justify-between gap-2" style="flex-wrap: wrap;">
                                <a href="/student/catalog.php?book=<?= $step['book_id'] ?>" class="btn btn-outline btn-sm">
                                    View Book
                                </a>
                                <div class="flex gap-1">
                                    <button type="button" 
                                            class="btn btn-sm <?= $st === 'reading' ? 'btn-accent' : 'btn-outline' ?>"
                                            onclick="updateProgress(<?= $selectedPathId ?>, <?= $step['book_id'] ?>, 'reading')">
                                        Reading
                                    </button>
                                    <button type="button" 
                                            class="btn btn-sm <?= $st === 'completed' ? 'btn-primary' : 'btn-outline' ?>"
                                            onclick="updateProgress(<?= $selectedPathId ?>, <?= $step['book_id'] ?>, 'completed')">
                                        Done
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<script>
function updateProgress(pathId, bookId, status) {
    const formData = new FormData();
    formData.append('path_id', pathId);
    formData.append('book_id', bookId);
    formData.append('status', status);
    formData.append('csrf_token', '<?= csrf_token() ?>');

    fetch('/api/studypath-api.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 600);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(err => {
        showToast('Failed to update progress.', 'error');
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
