<?php
/**
 * LIBRIX - StudyPath Async API Endpoint
 * Handles roadmap enrollment & reading milestone updates
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

if (!validate_csrf()) {
    json_response(['success' => false, 'message' => 'Invalid security token.'], 403);
}

$userId = Auth::id();
$pathId = (int)($_POST['path_id'] ?? 0);
$bookId = (int)($_POST['book_id'] ?? 0);
$status = trim($_POST['status'] ?? 'enrolled');

if (!in_array($status, ['enrolled', 'reading', 'completed'], true)) {
    json_response(['success' => false, 'message' => 'Invalid status specified.'], 400);
}

$pdo = Database::getConnection();

try {
    $completedAt = ($status === 'completed') ? date('Y-m-d H:i:s') : null;

    $stmt = $pdo->prepare("
        INSERT INTO reading_progress (user_id, study_path_id, book_id, status, completed_at)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            status = VALUES(status),
            completed_at = VALUES(completed_at),
            updated_at = NOW()
    ");
    $stmt->execute([$userId, $pathId, $bookId, $status, $completedAt]);

    log_activity($userId, 'StudyPath Updated', 'STUDYPATH', "Book ID $bookId marked as $status in path $pathId");

    json_response([
        'success' => true,
        'message' => 'Roadmap progress successfully updated to ' . ucfirst($status) . '!'
    ]);
} catch (Exception $e) {
    json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
