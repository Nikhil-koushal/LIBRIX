<?php
/**
 * LIBRIX - Admin Inventory & Category Oversight
 * Manage book categories and catalog metrics
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('admin');

$pdo = Database::getConnection();
$pageTitle = 'Inventory & Category Oversight';

// Add new category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_category') {
    if (validate_csrf()) {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

        try {
            $pdo->prepare("INSERT INTO book_categories (name, slug, description) VALUES (?, ?, ?)")
                ->execute([$name, $slug, $desc]);
            log_activity((int)Auth::id(), 'Category Added', 'CATALOG', "Added category '$name'");
            set_flash('success', "Discipline category '$name' created successfully.");
        } catch (Exception $e) {
            set_flash('error', 'Failed to create category: ' . $e->getMessage());
        }
    }
    redirect('/admin/inventory.php');
}

$categories = $pdo->query("
    SELECT c.*, count(b.id) as total_titles, COALESCE(SUM(b.total_copies), 0) as total_copies
    FROM book_categories c
    LEFT JOIN books b ON b.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-2-1" style="gap: 1.5rem; align-items: start;">
    <!-- Categories List -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.1rem;">Book Categories</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);"><?= count($categories) ?> active subject categories</p>
            </div>
            <a href="/librarian/books.php" class="btn btn-outline btn-sm">Manage Books</a>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Titles</th>
                        <th>Copies</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <div class="empty-state-icon"><i data-lucide="layers"></i></div>
                                    <h4>No categories added yet</h4>
                                    <p>Use the form on the right to add your first subject category.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <strong><?= e($cat['name']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">Slug: <code><?= e($cat['slug']) ?></code></div>
                                </td>
                                <td style="font-size: 0.8125rem; color: var(--text-muted);"><?= e($cat['description'] ?? 'General subject category') ?></td>
                                <td><span class="badge badge-neutral"><?= $cat['total_titles'] ?> Titles</span></td>
                                <td><strong><?= $cat['total_copies'] ?></strong> Copies</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Category Form -->
    <div class="card">
        <h3 style="font-size: 1.15rem; margin-bottom: 0.4rem;">Add Book Category</h3>
        <p style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 1.25rem;">
            Create a new subject category to organize the catalog.
        </p>

        <form method="POST" action="/admin/inventory.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_category">

            <div class="form-group">
                <label class="form-label" for="name">Category Name <span class="required-mark">*</span></label>
                <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Quantum Computing" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Description</label>
                <textarea name="description" id="description" class="form-control" rows="3" placeholder="Brief summary of topics covered in this category..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <i data-lucide="plus"></i> Create Category
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
