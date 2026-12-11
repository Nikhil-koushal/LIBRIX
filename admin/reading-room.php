<?php
/**
 * LIBRIX - Admin Reading Room Setup & Governance
 * Manage seat layout, zone classifications, power sockets, LAN connectivity
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('admin');

$pdo = Database::getConnection();
$pageTitle = 'Reading Room Configuration';

// Add new seat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_seat') {
    if (validate_csrf()) {
        $seatNumber = trim($_POST['seat_number'] ?? '');
        $section = trim($_POST['room_section'] ?? 'Quiet Zone');
        $hasPower = isset($_POST['has_power_socket']) ? 1 : 0;
        $hasLan = isset($_POST['has_lan']) ? 1 : 0;

        try {
            $stmt = $pdo->prepare("
                INSERT INTO reading_room_seats (seat_number, room_section, has_power_socket, has_lan, is_active)
                VALUES (?, ?, ?, ?, 1)
            ");
            $stmt->execute([$seatNumber, $section, $hasPower, $hasLan]);
            log_activity((int)Auth::id(), 'Seat Created', 'READING_ROOM', "Created desk $seatNumber in $section");
            set_flash('success', "Workstation $seatNumber created successfully.");
        } catch (Exception $e) {
            set_flash('error', 'Failed to create seat: ' . $e->getMessage());
        }
    }
    redirect('/admin/reading-room.php');
}

// Toggle seat active state
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    if (validate_csrf()) {
        $seatId = (int)($_POST['seat_id'] ?? 0);
        $pdo->prepare("UPDATE reading_room_seats SET is_active = NOT is_active WHERE id = ?")->execute([$seatId]);
        set_flash('info', 'Seat active status toggled.');
    }
    redirect('/admin/reading-room.php');
}

$seats = $pdo->query("SELECT * FROM reading_room_seats ORDER BY room_section, seat_number ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-1-2" style="gap: 1.5rem; align-items: start;">
    <!-- Add Seat Form -->
    <div class="card">
        <h3 style="font-size: 1.15rem; margin-bottom: 0.4rem;">Add Study Seat</h3>
        <p style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 1.25rem;">Add a new desk to the reading room floorplan.</p>

        <form method="POST" action="/admin/reading-room.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_seat">

            <div class="form-group">
                <label class="form-label" for="seat_number">Seat Code <span class="required-mark">*</span></label>
                <input type="text" name="seat_number" id="seat_number" class="form-control" placeholder="e.g. A-09, B-10" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="room_section">Room Zone <span class="required-mark">*</span></label>
                <select name="room_section" id="room_section" class="form-select">
                    <option value="Quiet Zone">Quiet Zone</option>
                    <option value="Collaborative Zone">Collaborative Zone</option>
                    <option value="Research Hub">Research Hub</option>
                    <option value="Digital Lab">Digital Lab</option>
                </select>
            </div>

            <div class="form-group" style="display: flex; flex-wrap: wrap; gap: 1.25rem; margin-top: 1rem;">
                <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                    <input type="checkbox" name="has_power_socket" value="1" checked> Power Outlet
                </label>
                <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                    <input type="checkbox" name="has_lan" value="1"> Wired LAN
                </label>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                <i data-lucide="plus"></i> Add Seat
            </button>
        </form>
    </div>

    <!-- Seats Directory -->
    <div class="data-table-card">
        <div class="table-header">
            <div>
                <h3 style="font-size: 1.1rem;">Reading Room Seats (<?= count($seats) ?> Total)</h3>
                <p style="font-size: 0.78rem; color: var(--text-muted);">Manage seat availability and amenities</p>
            </div>
            <a href="/student/reading-room.php" class="btn btn-outline btn-sm">Preview Student View</a>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Seat</th>
                        <th>Zone</th>
                        <th>Amenities</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($seats)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-state-icon"><i data-lucide="armchair"></i></div>
                                    <h4>No seats configured</h4>
                                    <p>Add desks using the form on the left to build the floorplan.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($seats as $s): ?>
                            <tr>
                                <td><strong><?= e($s['seat_number']) ?></strong></td>
                                <td><?= e($s['room_section']) ?></td>
                                <td>
                                    <?= $s['has_power_socket'] ? '<span class="badge badge-available">Power</span>' : '' ?>
                                    <?= $s['has_lan'] ? '<span class="badge badge-info">LAN</span>' : '' ?>
                                    <?php if (!$s['has_power_socket'] && !$s['has_lan']): ?>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">Standard</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $s['is_active'] ? 'badge-available' : 'badge-neutral' ?>">
                                        <?= $s['is_active'] ? 'Active' : 'Maintenance' ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="/admin/reading-room.php" style="display: inline;" onsubmit="return confirm('Change status for seat <?= e($s['seat_number']) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="seat_id" value="<?= $s['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            <?= $s['is_active'] ? 'Set Maintenance' : 'Activate' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
