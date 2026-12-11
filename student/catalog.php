<?php
/**
 * LIBRIX - Student Catalog Discovery Engine
 * Search, filter, personalized recommendations, reserve books
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('student');

$pdo = Database::getConnection();
$userId = (int)Auth::id();
$pageTitle = 'Explore Academic Catalog';

// Handle Book Reservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reserve_book') {
    if (validate_csrf()) {
        $bookId = (int)($_POST['book_id'] ?? 0);

        try {
            $pdo->beginTransaction();

            // Check if already reserved or borrowed
            $check = $pdo->prepare("SELECT id FROM reservations WHERE user_id = ? AND book_id = ? AND status = 'pending'");
            $check->execute([$userId, $bookId]);
            if ($check->fetch()) {
                throw new Exception('You already have an active hold on this book.');
            }

            // Check queue position
            $queueStmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = 'pending'");
            $queueStmt->execute([$bookId]);
            $queuePos = (int)$queueStmt->fetchColumn() + 1;

            $stmt = $pdo->prepare("
                INSERT INTO reservations (book_id, user_id, queue_position, status)
                VALUES (?, ?, ?, 'pending')
            ");
            $stmt->execute([$bookId, $userId, $queuePos]);

            create_notification(
                $userId,
                'Reservation Placed',
                "You are at queue position #$queuePos for this book. We will alert you as soon as a copy is returned.",
                'reservation',
                '/student/my-books.php'
            );

            log_activity($userId, 'Book Reserved', 'CIRCULATION', "Reserved book $bookId (Queue #$queuePos)");

            $pdo->commit();
            set_flash('success', "Reservation placed! Your queue position is #$queuePos.");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', $e->getMessage());
        }
    }
    redirect('/student/catalog.php');
}

// Search & Filter
$query = trim($_GET['q'] ?? '');
$catId = (int)($_GET['category'] ?? 0);

$sql = "
    SELECT b.*, c.name as category_name,
           GROUP_CONCAT(DISTINCT ba.author_name SEPARATOR ', ') as authors,
           (SELECT COUNT(*) FROM reservations WHERE book_id = b.id AND status = 'pending') as hold_count
    FROM books b
    JOIN book_categories c ON c.id = b.category_id
    LEFT JOIN book_authors ba ON ba.book_id = b.id
    WHERE 1=1
";
$params = [];

if (!empty($query)) {
    $sql .= " AND (b.title LIKE ? OR b.isbn LIKE ? OR ba.author_name LIKE ?)";
    $like = '%' . $query . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;

    // Log query in searches
    try {
        $pdo->prepare("INSERT INTO catalog_searches (user_id, search_query) VALUES (?, ?)")->execute([$userId, $query]);
    } catch (Exception $e) {}
}

if ($catId > 0) {
    $sql .= " AND b.category_id = ?";
    $params[] = $catId;
}

$sql .= " GROUP BY b.id ORDER BY b.title ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM book_categories ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Search & Discovery Controls -->
<div class="card" style="margin-bottom: 1.75rem;">
    <form method="GET" action="/student/catalog.php" class="grid-filter-bar">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label" for="q">Find Books</label>
            <input type="text" name="q" id="q" class="form-control" placeholder="Search by title, author name, or ISBN..." value="<?= e($query) ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label" for="category">Category</label>
            <select name="category" id="category" class="form-select">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $catId === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i data-lucide="search"></i> Search
            </button>
            <?php if (!empty($query) || $catId > 0): ?>
                <a href="/student/catalog.php" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Catalog Results -->
<div class="grid-auto-cards">
    <?php if (empty($books)): ?>
        <div class="card empty-state" style="grid-column: 1 / -1;">
            <div class="empty-state-icon"><i data-lucide="book-open"></i></div>
            <h4>No matching books found</h4>
            <p>Try a different keyword or select another category.</p>
        </div>
    <?php else: ?>
        <?php foreach ($books as $bk): ?>
            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div class="flex justify-between items-center" style="margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                        <span class="badge badge-neutral" style="font-size: 0.72rem;"><?= e($bk['category_name']) ?></span>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">ISBN: <?= e($bk['isbn']) ?></span>
                    </div>

                    <h3 style="font-size: 1.15rem; margin-bottom: 0.25rem;"><?= e($bk['title']) ?></h3>
                    <p style="font-size: 0.8125rem; font-weight: 600; color: var(--text-main); margin-bottom: 0.75rem;">
                        By <?= e($bk['authors'] ?: 'Faculty Authors') ?>
                    </p>
                    <p style="font-size: 0.8125rem; color: var(--text-muted); line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; margin-bottom: 1.25rem;">
                        <?= e($bk['description'] ?? 'Reference textbook and study guide available in the library.') ?>
                    </p>
                </div>

                <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; flex-wrap: wrap; gap: 0.75rem;" class="flex justify-between items-center">
                    <div>
                        <?php if ($bk['available_copies'] > 0): ?>
                            <span class="badge badge-available">
                                <i data-lucide="check" style="width: 12px; height: 12px;"></i> <?= $bk['available_copies'] ?> / <?= $bk['total_copies'] ?> Available
                            </span>
                        <?php else: ?>
                            <span class="badge badge-overdue">
                                <i data-lucide="clock" style="width: 12px; height: 12px;"></i> All <?= $bk['total_copies'] ?> Checked Out
                            </span>
                            <?php if ($bk['hold_count'] > 0): ?>
                                <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">
                                    <?= $bk['hold_count'] ?> waiting
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <div>
                        <?php if ($bk['available_copies'] > 0): ?>
                            <a href="/student/card.php" class="btn btn-outline btn-sm" title="Show your QR card at the desk to borrow">
                                Borrow with QR
                            </a>
                        <?php else: ?>
                            <form method="POST" action="/student/catalog.php" style="display: inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reserve_book">
                                <input type="hidden" name="book_id" value="<?= $bk['id'] ?>">
                                <button type="submit" class="btn btn-accent btn-sm">
                                    <i data-lucide="clock"></i> Reserve Book
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
