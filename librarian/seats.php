<?php
/**
 * LIBRIX - Librarian Reading Room Live Console
 * Check-in students, monitor occupied workstations, manage seats
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole(['librarian', 'admin']);

$pdo = Database::getConnection();
$pageTitle = 'Reading Room Live Monitor';

// Handle Check-in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'check_in') {
    if (validate_csrf()) {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        $pdo->prepare("UPDATE seat_reservations SET status = 'checked_in', check_in_time = NOW() WHERE id = ?")->execute([$resId]);
        log_activity((int)Auth::id(), 'Seat Check-in', 'READING_ROOM', "Checked in reservation $resId");
        set_flash('success', 'Student checked in to workstation.');
    }
    redirect('/librarian/seats.php');
}

// Fetch Today's Reservations
$todayBookings = $pdo->query("
    SELECT sr.*, s.seat_number, s.room_section, u.name as student_name, u.email as student_email, st.admission_no
    FROM seat_reservations sr
    JOIN reading_room_seats s ON s.id = sr.seat_id
    JOIN users u ON u.id = sr.user_id
    JOIN students st ON st.user_id = u.id
    WHERE sr.booking_date = CURRENT_DATE()
    ORDER BY sr.time_slot_start ASC, s.seat_number ASC
")->fetchAll();

// Total Seats Breakdown
$totalSeats = (int)$pdo->query("SELECT count(*) FROM reading_room_seats WHERE is_active = 1")->fetchColumn();
$occupiedNow = count(array_filter($todayBookings, fn($b) => $b['status'] === 'checked_in'));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="metrics-grid">
    <div class="stat-card">
        <div class="stat-info">
            <p>Active Seats</p>
            <h2><?= $totalSeats ?></h2>
            <small class="stat-sub" style="color: var(--text-muted);">Available study desks</small>
        </div>
        <div class="stat-icon stat-icon-teal">
            <i data-lucide="armchair"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Bookings Today</p>
            <h2><?= count($todayBookings) ?></h2>
            <small class="stat-sub" style="color: var(--success);">Scheduled for today</small>
        </div>
        <div class="stat-icon stat-icon-success">
            <i data-lucide="calendar"></i>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-info">
            <p>Checked In Now</p>
            <h2><?= $occupiedNow ?></h2>
            <small class="stat-sub" style="color: var(--text-muted);">Students seated now</small>
        </div>
        <div class="stat-icon stat-icon-warning">
            <i data-lucide="user-check"></i>
        </div>
    </div>
</div>

<div class="data-table-card">
    <div class="table-header">
        <div>
            <h3 style="font-size: 1.1rem;">Today's Reading Room Bookings</h3>
            <p style="font-size: 0.78rem; color: var(--text-muted);">Verify passes and check students into their seats</p>
        </div>
        <a href="/student/reading-room.php" class="btn btn-outline btn-sm">Preview Student View</a>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Seat &amp; Pass Code</th>
                    <th>Zone</th>
                    <th>Student</th>
                    <th>Time Slot</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($todayBookings)): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i data-lucide="armchair"></i></div>
                                <h4>No seat bookings today</h4>
                                <p>Bookings made by students for today will appear here.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($todayBookings as $b): ?>
                        <tr>
                            <td>
                                <strong>Seat <?= e($b['seat_number']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--text-muted);"><code><?= e($b['reservation_code']) ?></code></div>
                            </td>
                            <td><?= e($b['room_section']) ?></td>
                            <td>
                                <div><strong><?= e($b['student_name']) ?></strong></div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($b['admission_no']) ?></div>
                            </td>
                            <td>
                                <strong><?= date('h:i A', strtotime($b['time_slot_start'])) ?> - <?= date('h:i A', strtotime($b['time_slot_end'])) ?></strong>
                            </td>
                            <td>
                                <?php
                                $badge = match ($b['status']) {
                                    'confirmed' => 'badge-issued',
                                    'checked_in' => 'badge-available',
                                    'cancelled' => 'badge-neutral',
                                    default => 'badge-overdue'
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= ucfirst(str_replace('_', ' ', $b['status'])) ?></span>
                            </td>
                            <td>
                                <?php if ($b['status'] === 'confirmed'): ?>
                                    <form method="POST" action="/librarian/seats.php" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="check_in">
                                        <input type="hidden" name="reservation_id" value="<?= $b['id'] ?>">
                                        <button type="submit" class="btn btn-accent btn-sm">
                                            <i data-lucide="check"></i> Check In
                                        </button>
                                    </form>
                                <?php elseif ($b['status'] === 'checked_in'): ?>
                                    <span style="font-size: 0.8125rem; color: var(--success); font-weight: 600;">Checked In</span>
                                <?php else: ?>
                                    <span style="font-size: 0.8125rem; color: var(--text-muted);">&mdash;</span>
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
