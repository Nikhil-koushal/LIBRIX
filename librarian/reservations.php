<?php
/**
 * LIBRIX - Librarian Reservation & Waiting Queue Desk
 * Review hold queues, prioritize FIFO, fulfill reservations when copies returned
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole(['librarian', 'admin']);

$pdo = Database::getConnection();
$pageTitle = 'Reservation & Waiting Queues';

// Cancel reservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_res') {
    if (validate_csrf()) {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?")->execute([$resId]);
        set_flash('info', 'Reservation cancelled.');
    }
    redirect('/librarian/reservations.php');
}

// Fetch all reservations
$reservations = $pdo->query("
    SELECT r.*, b.title as book_title, b.isbn, b.available_copies,
           u.name as student_name, u.email as student_email, s.admission_no
    FROM reservations r
    JOIN books b ON b.id = r.book_id
    JOIN users u ON u.id = r.user_id
    JOIN students s ON s.user_id = u.id
    ORDER BY r.status ASC, r.reservation_date ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="data-table-card">
    <div class="table-header">
        <div>
            <h3 style="font-size: 1.1rem;">Book Reservations</h3>
            <p style="font-size: 0.78rem; color: var(--text-muted);">Waiting list for books currently borrowed by others</p>
        </div>
        <span class="badge badge-info"><?= count($reservations) ?> Records</span>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Student</th>
                    <th>Requested On</th>
                    <th>Queue</th>
                    <th>Available Copies</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reservations)): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i data-lucide="bookmark-check"></i></div>
                                <h4>No reservations right now</h4>
                                <p>Student holds will appear here when popular books are checked out.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reservations as $res): ?>
                        <tr>
                            <td>
                                <strong><?= e($res['book_title']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">ISBN: <?= e($res['isbn']) ?></div>
                            </td>
                            <td>
                                <div><strong><?= e($res['student_name']) ?></strong></div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($res['admission_no']) ?></div>
                            </td>
                            <td><?= format_date($res['reservation_date']) ?></td>
                            <td><span class="badge badge-info">#<?= $res['queue_position'] ?></span></td>
                            <td>
                                <strong style="color: <?= $res['available_copies'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                                    <?= $res['available_copies'] ?> Available
                                </strong>
                            </td>
                            <td>
                                <span class="badge badge-<?= $res['status'] === 'pending' ? 'issued' : ($res['status'] === 'fulfilled' ? 'available' : 'neutral') ?>">
                                    <?= ucfirst($res['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($res['status'] === 'pending'): ?>
                                    <form method="POST" action="/librarian/reservations.php" style="display: inline;" onsubmit="return confirm('Cancel this reservation?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel_res">
                                        <input type="hidden" name="reservation_id" value="<?= $res['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
