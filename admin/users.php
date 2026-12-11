<?php
/**
 * LIBRIX - Admin User & Staff Directory
 * Manage librarians, student profiles, account statuses and credentials
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('admin');

$pdo = Database::getConnection();
$pageTitle = 'Institutional User Directory';

// Add new Librarian staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_staff') {
    if (validate_csrf()) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? 'Librarian@123';
        $designation = trim($_POST['designation'] ?? 'Librarian');

        try {
            $pdo->beginTransaction();

            $userCode = 'LIB-' . str_pad((string)mt_rand(10, 999), 3, '0', STR_PAD_LEFT);
            $hash = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare("INSERT INTO users (user_code, name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'librarian', 'active')");
            $stmt->execute([$userCode, $name, $email, $hash]);
            $uId = (int)$pdo->lastInsertId();

            $empCode = 'EMP-LIB-' . str_pad((string)$uId, 2, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO librarians (user_id, employee_code, designation) VALUES (?, ?, ?)")->execute([$uId, $empCode, $designation]);

            log_activity((int)Auth::id(), 'Staff Created', 'USERS', "Created librarian account for $name ($email)");

            $pdo->commit();
            set_flash('success', "Staff account for $name created successfully! Code: $empCode");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('error', 'Failed to create user: ' . $e->getMessage());
        }
    }
    redirect('/admin/users.php');
}

// Toggle user status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    if (validate_csrf()) {
        $targetId = (int)($_POST['target_id'] ?? 0);
        if ($targetId === (int)Auth::id()) {
            set_flash('error', 'You cannot alter your own admin status.');
        } else {
            $pdo->prepare("UPDATE users SET status = IF(status='active', 'suspended', 'active') WHERE id = ?")->execute([$targetId]);
            log_activity((int)Auth::id(), 'User Status Toggled', 'USERS', "Toggled status of user $targetId");
            set_flash('info', 'User status successfully updated.');
        }
    }
    redirect('/admin/users.php');
}

// Fetch all users with sub-profiles
$users = $pdo->query("
    SELECT u.*, 
           s.admission_no, s.department, s.semester,
           l.employee_code, l.designation
    FROM users u
    LEFT JOIN students s ON s.user_id = u.id
    LEFT JOIN librarians l ON l.user_id = u.id
    ORDER BY u.role ASC, u.id ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-2-1" style="gap: 1.5rem; align-items: start;">
    <!-- Users Directory Table -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.1rem;">Users &amp; Staff Accounts</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);"><?= count($users) ?> registered members and staff</p>
            </div>
            <span class="badge badge-info"><?= count($users) ?> Total</span>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Name &amp; Email</th>
                        <th>Role &amp; ID</th>
                        <th>Department / Role Info</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-state-icon"><i data-lucide="users"></i></div>
                                    <h4>No users found</h4>
                                    <p>Staff and student accounts will appear here once created.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <strong><?= e($u['name']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($u['email']) ?></div>
                                </td>
                                <td>
                                    <span class="role-pill role-pill-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                                        <code><?= e($u['user_code']) ?></code>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($u['role'] === 'student'): ?>
                                        <div style="font-size: 0.8125rem; font-weight: 600;"><?= e($u['admission_no'] ?? '') ?></div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($u['department'] ?? '') ?></div>
                                    <?php elseif ($u['role'] === 'librarian'): ?>
                                        <div style="font-size: 0.8125rem; font-weight: 600;"><?= e($u['employee_code'] ?? '') ?></div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($u['designation'] ?? '') ?></div>
                                    <?php else: ?>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">System Administrator</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $u['status'] === 'active' ? 'available' : 'overdue' ?>">
                                        <?= ucfirst($u['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['id'] !== (int)Auth::id()): ?>
                                        <?php $isSuspending = $u['status'] === 'active'; ?>
                                        <form method="POST" action="/admin/users.php" style="display: inline;" onsubmit="return confirm('<?= $isSuspending ? 'Suspend this account? They will not be able to sign in.' : 'Activate this account?' ?>');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="target_id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm">
                                                <?= $isSuspending ? 'Suspend' : 'Activate' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">Current Account</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Staff Form -->
    <div class="card">
        <h3 style="font-size: 1.15rem; margin-bottom: 0.4rem;">Add Librarian</h3>
        <p style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 1.25rem;">
            Create a staff account to manage books, loans, fines, and reading seats.
        </p>

        <form method="POST" action="/admin/users.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_staff">

            <div class="form-group">
                <label class="form-label" for="name">Full Name <span class="required-mark">*</span></label>
                <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Sarah Connor" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Work Email <span class="required-mark">*</span></label>
                <input type="email" name="email" id="email" class="form-control" placeholder="sarah.lib@librix.edu" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="designation">Job Title <span class="required-mark">*</span></label>
                <input type="text" name="designation" id="designation" class="form-control" value="Assistant Librarian" placeholder="e.g. Assistant Librarian" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Temporary Password <span class="required-mark">*</span></label>
                <input type="text" name="password" id="password" class="form-control" value="Librarian@123" placeholder="Enter initial password" required>
                <small class="form-hint">Share this securely with the new librarian after creation.</small>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                <i data-lucide="user-plus"></i> Create Librarian Account
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
