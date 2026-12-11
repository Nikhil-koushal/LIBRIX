<?php
/**
 * LIBRIX - Admin Library Policies & Fine Configuration
 * Adjust borrowing limits, loan durations, daily fine penalties, pickup windows
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('admin');

$pdo = Database::getConnection();
$pageTitle = 'Library Policies & Fine Rules';

// Handle Policy Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_policies') {
    if (validate_csrf()) {
        $settings = [
            'max_borrow_limit_student' => (int)($_POST['max_borrow_limit_student'] ?? 4),
            'default_loan_days' => (int)($_POST['default_loan_days'] ?? 14),
            'daily_fine_rate' => number_format((float)($_POST['daily_fine_rate'] ?? 2.00), 2, '.', ''),
            'max_renewals_allowed' => (int)($_POST['max_renewals_allowed'] ?? 2),
            'reservation_expiry_hours' => (int)($_POST['reservation_expiry_hours'] ?? 48)
        ];

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO library_settings (setting_key, setting_value, setting_group)
                VALUES (?, ?, 'circulation')
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
            ");

            foreach ($settings as $key => $val) {
                $stmt->execute([$key, (string)$val]);
            }

            log_activity((int)Auth::id(), 'Policies Updated', 'SETTINGS', 'Standard circulation rules updated');

            $pdo->commit();
            set_flash('success', 'Library policies updated successfully.');
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', 'Failed to update policies: ' . $e->getMessage());
        }
    }
    redirect('/admin/policies.php');
}

// Fetch current policies
$currentSettings = [];
$rows = $pdo->query("SELECT setting_key, setting_value FROM library_settings")->fetchAll();
foreach ($rows as $r) {
    $currentSettings[$r['setting_key']] = $r['setting_value'];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 760px; margin: 0 auto;">
    <div style="margin-bottom: 1.75rem;">
        <h3 style="font-size: 1.2rem;">Borrowing Rules &amp; Late Fees</h3>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
            Configure default loan periods, overdue fine rates, and student borrowing limits.
        </p>
    </div>

    <form method="POST" action="/admin/policies.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_policies">

        <div class="grid-2" style="gap: 1.25rem;">
            <div class="form-group">
                <label class="form-label" for="default_loan_days">Loan Period (Days) <span class="required-mark">*</span></label>
                <input type="number" name="default_loan_days" id="default_loan_days" class="form-control" 
                       value="<?= e($currentSettings['default_loan_days'] ?? '14') ?>" min="1" max="90" required>
                <small class="form-hint">Number of days a student can keep a borrowed book before it becomes overdue.</small>
            </div>

            <div class="form-group">
                <label class="form-label" for="daily_fine_rate">Late Fine Per Day ($) <span class="required-mark">*</span></label>
                <input type="number" step="0.50" name="daily_fine_rate" id="daily_fine_rate" class="form-control" 
                       value="<?= e($currentSettings['daily_fine_rate'] ?? '2.00') ?>" min="0" max="50" required>
                <small class="form-hint">Amount charged per day for each overdue book copy.</small>
            </div>
        </div>

        <div class="grid-2" style="gap: 1.25rem;">
            <div class="form-group">
                <label class="form-label" for="max_borrow_limit_student">Max Books Per Student <span class="required-mark">*</span></label>
                <input type="number" name="max_borrow_limit_student" id="max_borrow_limit_student" class="form-control" 
                       value="<?= e($currentSettings['max_borrow_limit_student'] ?? '4') ?>" min="1" max="15" required>
                <small class="form-hint">Maximum number of books a student can borrow at the same time.</small>
            </div>

            <div class="form-group">
                <label class="form-label" for="max_renewals_allowed">Max Loan Renewals <span class="required-mark">*</span></label>
                <input type="number" name="max_renewals_allowed" id="max_renewals_allowed" class="form-control" 
                       value="<?= e($currentSettings['max_renewals_allowed'] ?? '2') ?>" min="0" max="5" required>
                <small class="form-hint">How many times a student can extend a loan if no one else is waiting.</small>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="reservation_expiry_hours">Reservation Pickup Window (Hours) <span class="required-mark">*</span></label>
            <input type="number" name="reservation_expiry_hours" id="reservation_expiry_hours" class="form-control" 
                   value="<?= e($currentSettings['reservation_expiry_hours'] ?? '48') ?>" min="12" max="168" required>
            <small class="form-hint">How long a reserved book is held before passing to the next student in the queue.</small>
        </div>

        <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end;">
            <button type="submit" class="btn btn-primary" style="padding: 0.7rem 1.75rem;">
                <i data-lucide="check"></i> Save Rules
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
