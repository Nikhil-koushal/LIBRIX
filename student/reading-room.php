<?php
/**
 * LIBRIX - USP 3: Smart Reading Room Seat Reservation Portal
 * Visual interactive floorplan layout, time-slot picker, booking & cancellation
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('student');

$pdo = Database::getConnection();
$userId = (int)Auth::id();
$pageTitle = 'Smart Reading Room — Workstation Reservation';

// Fetch student's upcoming active reservations
$myBookings = $pdo->prepare("
    SELECT sr.*, s.seat_number, s.room_section, s.has_power_socket, s.has_lan
    FROM seat_reservations sr
    JOIN reading_room_seats s ON s.id = sr.seat_id
    WHERE sr.user_id = ? AND sr.status IN ('confirmed', 'checked_in')
    ORDER BY sr.booking_date DESC, sr.time_slot_start ASC
");
$myBookings->execute([$userId]);
$activeReservations = $myBookings->fetchAll();

// Available slots
$slots = [
    ['start' => '08:00:00', 'end' => '10:00:00', 'label' => '08:00 AM - 10:00 AM (Early Bird)'],
    ['start' => '10:00:00', 'end' => '12:00:00', 'label' => '10:00 AM - 12:00 PM (Morning Slot)'],
    ['start' => '12:00:00', 'end' => '14:00:00', 'label' => '12:00 PM - 02:00 PM (Midday Focus)'],
    ['start' => '14:00:00', 'end' => '16:00:00', 'label' => '02:00 PM - 04:00 PM (Afternoon Study)'],
    ['start' => '16:00:00', 'end' => '18:00:00', 'label' => '04:00 PM - 06:00 PM (Evening Research)'],
    ['start' => '18:00:00', 'end' => '21:00:00', 'label' => '06:00 PM - 09:00 PM (Night Owl Session)']
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-2-1" style="gap: 1.5rem; align-items: start;">
    <!-- Left: Seat Map Visual Selection -->
    <div>
        <!-- Filter Controls -->
        <div class="card" style="margin-bottom: 1.5rem;">
            <div class="flex justify-between items-center" style="margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                <div>
                    <h3 style="font-size: 1.15rem;">Choose Date &amp; Time</h3>
                    <p style="font-size: 0.8125rem;">Seat availability updates automatically when you change the slot</p>
                </div>
                <div class="flex gap-2" style="flex-wrap: wrap;">
                    <span class="badge badge-available"><i data-lucide="circle" style="width: 10px; height: 10px; fill: currentColor;"></i> Open</span>
                    <span class="badge badge-overdue"><i data-lucide="circle" style="width: 10px; height: 10px; fill: currentColor;"></i> Booked</span>
                    <span class="badge badge-issued"><i data-lucide="circle" style="width: 10px; height: 10px; fill: currentColor;"></i> Selected</span>
                </div>
            </div>

            <div class="grid-seat-filter">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="booking-date">Date</label>
                    <input type="date" id="booking-date" class="form-control" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" onchange="loadSeatMap()">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="time-slot">Time Slot</label>
                    <select id="time-slot" class="form-select" onchange="loadSeatMap()">
                        <?php foreach ($slots as $idx => $slot): ?>
                            <option value="<?= $slot['start'] ?>|<?= $slot['end'] ?>" <?= $idx === 1 ? 'selected' : '' ?>>
                                <?= $slot['label'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="button" class="btn btn-outline" onclick="loadSeatMap()">
                        <i data-lucide="refresh-cw"></i> Refresh
                    </button>
                </div>
            </div>
        </div>

        <!-- Visual Floorplan Grid -->
        <div class="card">
            <h3 style="font-size: 1.15rem; margin-bottom: 0.25rem;">Seat Map</h3>
            <p style="font-size: 0.8125rem; color: var(--text-muted); margin-bottom: 1.25rem;">Tap or click an open seat to select it</p>

            <div id="seat-grid-container" style="display: flex; flex-direction: column; gap: 1.75rem;">
                <!-- Populated dynamically via JS -->
                <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
                    Loading available seats...
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Selection Confirmation & Active Passes -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Booking Confirmation Widget -->
        <div class="card" id="booking-confirm-card" style="border: 2px solid var(--accent);">
            <h4 style="font-size: 1.05rem; margin-bottom: 0.5rem;">Selected Seat</h4>
            <div id="selected-seat-details" style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                Select any open seat from the map on the left to review details.
            </div>

            <button type="button" id="confirm-booking-btn" class="btn btn-accent btn-lg" style="width: 100%; display: none;" onclick="submitSeatBooking()">
                <i data-lucide="check"></i> Book This Seat
            </button>
        </div>

        <!-- Active Reserved Passes -->
        <div class="data-table-card">
            <div class="table-header">
                <div>
                    <h4 style="font-size: 1rem;">My Upcoming Bookings</h4>
                    <p style="font-size: 0.78rem; color: var(--text-muted);">Your active reading room passes</p>
                </div>
                <span class="badge badge-info"><?= count($activeReservations) ?> Active</span>
            </div>
            <div style="padding: 1rem;">
                <?php if (empty($activeReservations)): ?>
                    <div class="empty-state" style="padding: 1.5rem 1rem;">
                        <div class="empty-state-icon"><i data-lucide="armchair"></i></div>
                        <h4>No seat booked yet</h4>
                        <p>Choose an open seat on the map to reserve your study spot.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php foreach ($activeReservations as $pass): ?>
                            <div class="card-subtle" style="padding: 1rem; border-left: 4px solid var(--accent);">
                                <div class="flex justify-between items-center">
                                    <strong style="font-size: 1rem; color: var(--text-heading);">Seat <?= e($pass['seat_number']) ?></strong>
                                    <span class="badge badge-success"><?= e(ucfirst(str_replace('_', ' ', $pass['status']))) ?></span>
                                </div>
                                <div style="font-size: 0.78rem; color: var(--text-muted); margin: 0.35rem 0;">
                                    <?= e($pass['room_section']) ?> &bull; <?= format_date($pass['booking_date']) ?>
                                </div>
                                <div style="font-size: 0.8125rem; font-weight: 600; color: var(--accent);">
                                    <?= date('h:i A', strtotime($pass['time_slot_start'])) ?> - <?= date('h:i A', strtotime($pass['time_slot_end'])) ?>
                                </div>
                                <div style="margin-top: 0.75rem; flex-wrap: wrap; gap: 0.5rem;" class="flex justify-between items-center">
                                    <code style="font-size: 0.72rem;"><?= e($pass['reservation_code']) ?></code>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="cancelReservation(<?= $pass['id'] ?>)">
                                        Cancel Booking
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
let selectedSeat = null;
const csrfToken = '<?= csrf_token() ?>';

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, ch => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[ch]);
}

document.addEventListener('DOMContentLoaded', () => {
    loadSeatMap();
});

function loadSeatMap() {
    const date = document.getElementById('booking-date').value;
    const [slotStart, slotEnd] = document.getElementById('time-slot').value.split('|');

    const formData = new FormData();
    formData.append('action', 'get_seat_map');
    formData.append('date', date);
    formData.append('slot_start', slotStart);
    formData.append('slot_end', slotEnd);
    formData.append('csrf_token', csrfToken);

    fetch('/api/seat-booking.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            renderSeats(res.seats);
        } else {
            showToast(res.message, 'error');
        }
    })
    .catch(e => showToast('Failed to load seat availability.', 'error'));
}

function renderSeats(seats) {
    const container = document.getElementById('seat-grid-container');
    container.innerHTML = '';

    // Group by room_section
    const sections = {};
    seats.forEach(s => {
        if (!sections[s.room_section]) sections[s.room_section] = [];
        sections[s.room_section].push(s);
    });

    for (const [sectionName, sectionSeats] of Object.entries(sections)) {
        const secDiv = document.createElement('div');
        secDiv.innerHTML = `
            <div style="font-size: 0.875rem; font-weight: 700; color: var(--text-heading); margin-bottom: 0.75rem;" class="flex items-center gap-2">
                <i data-lucide="layers" style="width: 16px; height: 16px; color: var(--accent);"></i>
                ${escapeHtml(sectionName)} (${sectionSeats.length} Seats)
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(105px, 1fr)); gap: 0.75rem;">
                ${sectionSeats.map(seat => {
                    const isAvail = seat.availability === 'available';
                    const isSelected = selectedSeat && selectedSeat.id === seat.id;
                    const stateClass = isAvail ? 'available' : 'reserved';
                    return `
                        <button type="button"
                                class="seat-desk-box ${stateClass} ${seat.is_mine ? 'mine' : ''} ${isSelected ? 'selected' : ''}"
                                id="seat-btn-${Number(seat.id)}"
                                data-seat-id="${Number(seat.id)}">
                            <span class="seat-desk-code">${escapeHtml(seat.seat_number)}</span>
                            <span class="seat-desk-meta">
                                ${seat.has_power_socket == 1 ? 'Power ' : ''}${seat.has_lan == 1 ? 'LAN' : ''}
                            </span>
                            <span class="seat-desk-status">
                                ${seat.is_mine ? 'Your Pass' : (isAvail ? 'Open' : 'Booked')}
                            </span>
                        </button>
                    `;
                }).join('')}
            </div>
        `;
        container.appendChild(secDiv);

        sectionSeats.forEach(seat => {
            const btn = document.getElementById(`seat-btn-${Number(seat.id)}`);
            if (btn) {
                btn.addEventListener('click', () => handleSeatSelect(seat));
            }
        });
    }
    lucide.createIcons();
}

function handleSeatSelect(seat) {
    if (seat.availability !== 'available') {
        showToast('That seat is already booked for this slot. Please choose another.', 'warning');
        return;
    }

    selectedSeat = seat;

    // Highlight selected visually
    document.querySelectorAll('.seat-desk-box').forEach(el => {
        el.classList.remove('selected');
    });
    const selectedEl = document.getElementById(`seat-btn-${Number(seat.id)}`);
    if (selectedEl) {
        selectedEl.classList.add('selected');
    }

    const date = document.getElementById('booking-date').value;
    const timeSlotLabel = document.getElementById('time-slot').options[document.getElementById('time-slot').selectedIndex].text;

    document.getElementById('selected-seat-details').innerHTML = `
        <div style="font-size: 1.15rem; font-weight: 800; color: var(--text-heading);">Seat ${escapeHtml(seat.seat_number)}</div>
        <div style="font-size: 0.8125rem; color: var(--text-muted); margin-top: 0.25rem;">
            Zone: <strong>${escapeHtml(seat.room_section)}</strong>
        </div>
        <div class="card-subtle" style="margin-top: 0.75rem; padding: 0.75rem;">
            <div>Date: <strong>${escapeHtml(date)}</strong></div>
            <div>Time: <strong>${escapeHtml(timeSlotLabel)}</strong></div>
            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                Features: ${seat.has_power_socket == 1 ? 'Power Outlet &bull; ' : ''}${seat.has_lan == 1 ? 'Wired LAN' : 'Wi-Fi Coverage'}
            </div>
        </div>
    `;

    document.getElementById('confirm-booking-btn').style.display = 'inline-flex';
    lucide.createIcons();
}

function submitSeatBooking() {
    if (!selectedSeat) return;

    const date = document.getElementById('booking-date').value;
    const [slotStart, slotEnd] = document.getElementById('time-slot').value.split('|');

    const formData = new FormData();
    formData.append('action', 'reserve_seat');
    formData.append('seat_id', selectedSeat.id);
    formData.append('date', date);
    formData.append('slot_start', slotStart);
    formData.append('slot_end', slotEnd);
    formData.append('csrf_token', csrfToken);

    fetch('/api/seat-booking.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            showToast(res.message, 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(res.message, 'error');
        }
    })
    .catch(e => showToast('Failed to book workstation.', 'error'));
}

function cancelReservation(resId) {
    if (!confirm('Are you sure you want to cancel this seat reservation?')) return;

    const formData = new FormData();
    formData.append('action', 'cancel_reservation');
    formData.append('reservation_id', resId);
    formData.append('csrf_token', csrfToken);

    fetch('/api/seat-booking.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            showToast(res.message, 'success');
            setTimeout(() => location.reload(), 600);
        } else {
            showToast(res.message, 'error');
        }
    })
    .catch(e => showToast('Failed to cancel pass.', 'error'));
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
