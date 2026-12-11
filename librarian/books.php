<?php
/**
 * LIBRIX - Book & Physical Copy Inventory Manager
 * Complete CRUD for titles and physical inventory copies
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole(['librarian', 'admin']);

$pdo = Database::getConnection();
$pageTitle = 'Master Catalog & Physical Copies';

// Handle Add Book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_book') {
    if (validate_csrf()) {
        $isbn = trim($_POST['isbn'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 1);
        $author = trim($_POST['author'] ?? '');
        $publisher = trim($_POST['publisher'] ?? '');
        $pubYear = (int)($_POST['publication_year'] ?? date('Y'));
        $edition = trim($_POST['edition'] ?? '1st Edition');
        $desc = trim($_POST['description'] ?? '');
        $rackNo = trim($_POST['rack_no'] ?? 'R-01');
        $shelfNo = trim($_POST['shelf_no'] ?? 'S-1');
        $initialCopies = max(1, (int)($_POST['initial_copies'] ?? 1));

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO books (isbn, title, category_id, publisher, publication_year, edition, description, total_copies, available_copies)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$isbn, $title, $categoryId, $publisher, $pubYear, $edition, $desc, $initialCopies, $initialCopies]);
            $bookId = (int)$pdo->lastInsertId();

            // Insert Primary Author
            $pdo->prepare("INSERT INTO book_authors (book_id, author_name, is_primary) VALUES (?, ?, 1)")
                ->execute([$bookId, $author]);

            // Automatically generate physical copy records with distinct barcodes and QR tokens
            for ($i = 1; $i <= $initialCopies; $i++) {
                $copyBarcode = 'CP-' . preg_replace('/[^0-9]/', '', $isbn) . '-' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
                $qrToken = 'QR-BK-' . str_pad((string)$bookId, 3, '0', STR_PAD_LEFT) . '-CP' . str_pad((string)$i, 2, '0', STR_PAD_LEFT) . '-' . strtoupper(bin2hex(random_bytes(2)));

                $pdo->prepare("
                    INSERT INTO book_copies (book_id, barcode_copy_id, rack_no, shelf_no, condition_status, status, qr_token)
                    VALUES (?, ?, ?, ?, 'good', 'available', ?)
                ")->execute([$bookId, $copyBarcode, $rackNo, $shelfNo, $qrToken]);
            }

            log_activity((int)Auth::id(), 'Book Added', 'CATALOG', "Added '$title' ($isbn) with $initialCopies physical copies");

            $pdo->commit();
            set_flash('success', "Book '$title' created with $initialCopies physical copies on Rack $rackNo, Shelf $shelfNo!");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', 'Failed to add book: ' . $e->getMessage());
        }
    }
    redirect('/librarian/books.php');
}

// Handle Add Physical Copy to Existing Book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_copy') {
    if (validate_csrf()) {
        $bookId = (int)($_POST['book_id'] ?? 0);
        $rackNo = trim($_POST['rack_no'] ?? 'R-01');
        $shelfNo = trim($_POST['shelf_no'] ?? 'S-1');

        try {
            $pdo->beginTransaction();

            $book = $pdo->prepare("SELECT isbn, total_copies FROM books WHERE id = ? FOR UPDATE");
            $book->execute([$bookId]);
            $b = $book->fetch();

            if (!$b) throw new Exception('Book not found.');

            $nextNum = $b['total_copies'] + 1;
            $copyBarcode = 'CP-' . preg_replace('/[^0-9]/', '', $b['isbn']) . '-' . str_pad((string)$nextNum, 2, '0', STR_PAD_LEFT);
            $qrToken = 'QR-BK-' . str_pad((string)$bookId, 3, '0', STR_PAD_LEFT) . '-CP' . str_pad((string)$nextNum, 2, '0', STR_PAD_LEFT) . '-' . strtoupper(bin2hex(random_bytes(2)));

            $pdo->prepare("
                INSERT INTO book_copies (book_id, barcode_copy_id, rack_no, shelf_no, condition_status, status, qr_token)
                VALUES (?, ?, ?, ?, 'new', 'available', ?)
            ")->execute([$bookId, $copyBarcode, $rackNo, $shelfNo, $qrToken]);

            $pdo->prepare("UPDATE books SET total_copies = total_copies + 1, available_copies = available_copies + 1 WHERE id = ?")
                ->execute([$bookId]);

            log_activity((int)Auth::id(), 'Physical Copy Added', 'INVENTORY', "Added copy $copyBarcode to book $bookId");

            $pdo->commit();
            set_flash('success', "New copy $copyBarcode added successfully!");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', $e->getMessage());
        }
    }
    redirect('/librarian/books.php');
}

// Fetch Master Books
$books = $pdo->query("
    SELECT b.*, c.name as category_name,
           GROUP_CONCAT(DISTINCT ba.author_name SEPARATOR ', ') as authors
    FROM books b
    JOIN book_categories c ON c.id = b.category_id
    LEFT JOIN book_authors ba ON ba.book_id = b.id
    GROUP BY b.id
    ORDER BY b.id DESC
")->fetchAll();

$categories = $pdo->query("SELECT * FROM book_categories ORDER BY name ASC")->fetchAll();

// Selected book physical copies if inspecting
$inspectBookId = (int)($_GET['inspect'] ?? 0);
$copies = [];
$inspectBook = null;
if ($inspectBookId > 0) {
    $cStmt = $pdo->prepare("SELECT * FROM book_copies WHERE book_id = ? ORDER BY id ASC");
    $cStmt->execute([$inspectBookId]);
    $copies = $cStmt->fetchAll();

    $bStmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $bStmt->execute([$inspectBookId]);
    $inspectBook = $bStmt->fetch();
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Actions -->
<div class="flex justify-between items-center" style="margin-bottom: 2rem;">
    <div>
        <h2 style="font-size: 1.45rem;">Books &amp; Shelf Copies</h2>
        <p style="font-size: 0.85rem; color: var(--text-muted);">Add new titles, manage barcodes, and assign rack and shelf locations</p>
    </div>
    <button type="button" class="btn btn-primary" onclick="document.getElementById('add-book-card').scrollIntoView({behavior: 'smooth'})">
        <i data-lucide="plus"></i> Add New Book
    </button>
</div>

<!-- If Inspecting Book Copies -->
<?php if ($inspectBook): ?>
    <div class="card" style="margin-bottom: 1.75rem; border: 2px solid var(--accent);">
        <div class="flex justify-between items-center" style="margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <span class="badge badge-info">Physical Copies</span>
                <h3 style="font-size: 1.25rem; margin-top: 0.35rem;"><?= e($inspectBook['title']) ?></h3>
                <p style="font-size: 0.8125rem; color: var(--text-muted);">ISBN: <?= e($inspectBook['isbn']) ?> &bull; <?= count($copies) ?> copies tracked</p>
            </div>
            <div class="flex gap-2" style="flex-wrap: wrap;">
                <form method="POST" action="/librarian/books.php" style="display: inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_copy">
                    <input type="hidden" name="book_id" value="<?= $inspectBook['id'] ?>">
                    <button type="submit" class="btn btn-accent btn-sm">
                        <i data-lucide="plus"></i> Add Copy
                    </button>
                </form>
                <a href="/librarian/books.php" class="btn btn-outline btn-sm">Close</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Copy Barcode</th>
                        <th>Location</th>
                        <th>Condition</th>
                        <th>Status</th>
                        <th>QR Code ID</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($copies)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state" style="padding: 1.5rem 1rem;">
                                    <div class="empty-state-icon"><i data-lucide="layers"></i></div>
                                    <h4>No physical copies yet</h4>
                                    <p>Click "Add Copy" above to generate a barcode and rack location.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($copies as $cp): ?>
                            <tr>
                                <td><code><?= e($cp['barcode_copy_id']) ?></code></td>
                                <td><strong>Rack <?= e($cp['rack_no']) ?>, Shelf <?= e($cp['shelf_no']) ?></strong></td>
                                <td><?= ucfirst($cp['condition_status']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $cp['status'] === 'available' ? 'available' : ($cp['status'] === 'issued' ? 'issued' : 'neutral') ?>">
                                        <?= e(ucfirst($cp['status'])) ?>
                                    </span>
                                </td>
                                <td><code style="font-size: 0.72rem;"><?= e($cp['qr_token']) ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Master Titles List -->
<div class="data-table-card">
    <div class="table-header">
        <div>
            <h3 style="font-size: 1.1rem;">All Book Titles</h3>
            <p style="font-size: 0.78rem; color: var(--text-muted);"><?= count($books) ?> cataloged titles</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Title &amp; Category</th>
                    <th>Authors</th>
                    <th>ISBN</th>
                    <th>Copies (Available / Total)</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($books)): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i data-lucide="book-open"></i></div>
                                <h4>No books in the catalog</h4>
                                <p>Use the form below to add your first book title.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($books as $b): ?>
                        <tr>
                            <td>
                                <strong><?= e($b['title']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($b['category_name']) ?></div>
                            </td>
                            <td><?= e($b['authors'] ?: 'Faculty') ?></td>
                            <td><code><?= e($b['isbn']) ?></code></td>
                            <td>
                                <strong style="color: <?= $b['available_copies'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                                    <?= $b['available_copies'] ?>
                                </strong> / <?= $b['total_copies'] ?>
                            </td>
                            <td>
                                <a href="/librarian/books.php?inspect=<?= $b['id'] ?>" class="btn btn-outline btn-sm">
                                    <i data-lucide="layers"></i> View Copies (<?= $b['total_copies'] ?>)
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Book Form -->
<div class="card" id="add-book-card" style="margin-top: 1.75rem;">
    <h3 style="font-size: 1.2rem; margin-bottom: 0.4rem;">Add New Book</h3>
    <p style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 1.25rem;">
        Enter book information below. Physical copies and QR barcodes are generated automatically.
    </p>

    <form method="POST" action="/librarian/books.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_book">

        <div class="grid-2-1" style="gap: 1rem;">
            <div class="form-group">
                <label class="form-label" for="title">Book Title <span class="required-mark">*</span></label>
                <input type="text" name="title" id="title" class="form-control" placeholder="e.g. Modern Operating Systems" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="isbn">ISBN <span class="required-mark">*</span></label>
                <input type="text" name="isbn" id="isbn" class="form-control" placeholder="e.g. 9780133591620" required>
            </div>
        </div>

        <div class="grid-3" style="gap: 1rem;">
            <div class="form-group">
                <label class="form-label" for="author">Author <span class="required-mark">*</span></label>
                <input type="text" name="author" id="author" class="form-control" placeholder="e.g. Andrew S. Tanenbaum" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="category_id">Category <span class="required-mark">*</span></label>
                <select name="category_id" id="category_id" class="form-select">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="publisher">Publisher</label>
                <input type="text" name="publisher" id="publisher" class="form-control" placeholder="e.g. Pearson">
            </div>
        </div>

        <div class="grid-4" style="gap: 1rem;">
            <div class="form-group">
                <label class="form-label" for="publication_year">Year</label>
                <input type="number" name="publication_year" id="publication_year" class="form-control" value="<?= date('Y') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="rack_no">Rack <span class="required-mark">*</span></label>
                <input type="text" name="rack_no" id="rack_no" class="form-control" value="R-01" placeholder="e.g. R-01" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="shelf_no">Shelf <span class="required-mark">*</span></label>
                <input type="text" name="shelf_no" id="shelf_no" class="form-control" value="S-1" placeholder="e.g. S-1" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="initial_copies">Copies <span class="required-mark">*</span></label>
                <input type="number" name="initial_copies" id="initial_copies" class="form-control" value="3" min="1" max="50" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Description</label>
            <textarea name="description" id="description" class="form-control" rows="3" placeholder="Short summary of the book and key subjects..."></textarea>
        </div>

        <button type="submit" class="btn btn-primary" style="padding: 0.7rem 1.5rem;">
            <i data-lucide="save"></i> Save Book &amp; Generate Copies
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
