<?php
/**
 * LIBRIX - Smart Reading Room Seat Reservation API
 * Handles real-time seat status, conflict-free booking, cancellations
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

if (!validate_csrf()) {
    json_response(['success' => false, 'message' => 'Security token expired.'], 403);
}

$action = trim($_POST['action'] ?? '');
$pdo = Database::getConnection();
$userId = (int)Auth::id();

switch ($action) {
    case 'get_seat_map':
        $date = trim($_POST['date'] ?? date('Y-m-d'));
        $timeSlotStart = trim($_POST['slot_start'] ?? '10:00:00');
        $timeSlotEnd = trim($_POST['slot_end'] ?? '12:00:00');

        // Fetch all active seats
        $seats = $pdo->query("SELECT * FROM reading_room_seats WHERE is_active = 1 ORDER BY room_section, seat_number ASC")->fetchAll();

        // Fetch conflicting reservations for this specific date and overlapping time
        $resStmt = $pdo->prepare("
            SELECT seat_id, user_id, status 
            FROM seat_reservations 
            WHERE booking_date = ? 
              AND status IN ('confirmed', 'checked_in')
              AND ((time_slot_start < ? AND time_slot_end > ?) OR (time_slot_start >= ? AND time_slot_start < ?))
        ");
        $resStmt->execute([$date, $timeSlotEnd, $timeSlotStart, $timeSlotStart, $timeSlotEnd]);
        $bookedSeats = [];
        while ($row = $resStmt->fetch()) {
            $bookedSeats[(int)$row['seat_id']] = [
                'is_my_booking' => ((int)$row['user_id'] === $userId),
                'status' => $row['status']
            ];
        }

        // Augment seat records with live status
        foreach ($seats as &$seat) {
            $sId = (int)$seat['id'];
            if (isset($bookedSeats[$sId])) {
                $seat['availability'] = 'reserved';
                $seat['is_mine'] = $bookedSeats[$sId]['is_my_booking'];
            } else {
                $seat['availability'] = 'available';
                $seat['is_mine'] = false;
            }
        }

        json_response([
            'success' => true,
            'date' => $date,
            'slot' => "$timeSlotStart - $timeSlotEnd",
            'seats' => $seats
        ]);
        break;

    case 'reserve_seat':
        $seatId = (int)($_POST['seat_id'] ?? 0);
        $date = trim($_POST['date'] ?? date('Y-m-d'));
        $timeSlotStart = trim($_POST['slot_start'] ?? '10:00:00');
        $timeSlotEnd = trim($_POST['slot_end'] ?? '12:00:00');

        if ($seatId <= 0 || empty($date)) {
            json_response(['success' => false, 'message' => 'Please select a valid seat and date.'], 400);
        }

        if (strtotime($date) < strtotime(date('Y-m-d'))) {
            json_response(['success' => false, 'message' => 'Cannot book seats in the past.'], 400);
        }

        try {
            $pdo->beginTransaction();

            // Check if student already has a booking for this date & slot
            $existing = $pdo->prepare("
                SELECT id FROM seat_reservations
                WHERE user_id = ? AND booking_date = ? AND status IN ('confirmed', 'checked_in')
                  AND ((time_slot_start < ? AND time_slot_end > ?) OR (time_slot_start >= ? AND time_slot_start < ?))
                FOR UPDATE
            ");
            $existing->execute([$userId, $date, $timeSlotEnd, $timeSlotStart, $timeSlotStart, $timeSlotEnd]);
            if ($existing->fetch()) {
                throw new Exception('You already have a reserved seat during this time window.');
            }

            // Conflict check for the target seat
            $conflict = $pdo->prepare("
                SELECT id FROM seat_reservations
                WHERE seat_id = ? AND booking_date = ? AND status IN ('confirmed', 'checked_in')
                  AND ((time_slot_start < ? AND time_slot_end > ?) OR (time_slot_start >= ? AND time_slot_start < ?))
                FOR UPDATE
            ");
            $conflict->execute([$seatId, $date, $timeSlotEnd, $timeSlotStart, $timeSlotStart, $timeSlotEnd]);
            if ($conflict->fetch()) {
                throw new Exception('Sorry! This workstation was just reserved by another student.');
            }

            $resCode = 'SEAT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $insert = $pdo->prepare("
                INSERT INTO seat_reservations (reservation_code, seat_id, user_id, booking_date, time_slot_start, time_slot_end, status)
                VALUES (?, ?, ?, ?, ?, ?, 'confirmed')
            ");
            $insert->execute([$resCode, $seatId, $userId, $date, $timeSlotStart, $timeSlotEnd]);

            create_notification(
                $userId,
                'Reading Room Seat Confirmed',
                "Workstation booked ($resCode) on $date ($timeSlotStart - $timeSlotEnd). Please check in on time.",
                'reservation',
                '/student/reading-room.php'
            );

            log_activity($userId, 'Seat Reserved', 'READING_ROOM', "Booked seat $seatId for date $date ($timeSlotStart - $timeSlotEnd)");

            $pdo->commit();

            json_response([
                'success' => true,
                'message' => 'Seat workstation reserved successfully!',
                'reservation_code' => $resCode
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            json_response(['success' => false, 'message' => $e->getMessage()], 400);
        }
        break;

    case 'cancel_reservation':
        $resId = (int)($_POST['reservation_id'] ?? 0);
        $userRole = Auth::role();

        $stmt = $pdo->prepare("SELECT * FROM seat_reservations WHERE id = ?");
        $stmt->execute([$resId]);
        $res = $stmt->fetch();

        if (!$res) {
            json_response(['success' => false, 'message' => 'Reservation not found.'], 404);
        }

        // Students can only cancel their own
        if ($userRole === 'student' && (int)$res['user_id'] !== $userId) {
            json_response(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $update = $pdo->prepare("UPDATE seat_reservations SET status = 'cancelled' WHERE id = ?");
        $update->execute([$resId]);

        log_activity($userId, 'Seat Reservation Cancelled', 'READING_ROOM', "Cancelled reservation ID $resId");

        json_response(['success' => true, 'message' => 'Reservation cancelled.']);
        break;

    default:
        json_response(['success' => false, 'message' => 'Invalid action.'], 400);
}
