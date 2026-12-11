<?php
/**
 * LIBRIX - QR Smart Circulation API Endpoint
 * Handles:
 * 1. Action: scan_student (Resolve student identity, borrowing quota, active loans, unpaid fines)
 * 2. Action: scan_copy (Resolve book copy details, rack/shelf, availability status, active borrower)
 * 3. Action: issue_book (Create loan, mark copy issued, update book available count, transaction safe)
 * 4. Action: return_book (Close loan, mark copy available, calculate overdue fines, update counts)
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole(['librarian', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

if (!validate_csrf()) {
    json_response(['success' => false, 'message' => 'Security token expired.'], 403);
}

$action = trim($_POST['action'] ?? '');
$pdo = Database::getConnection();
$librarianId = (int)Auth::id();

switch ($action) {
    case 'scan_student':
        $studentToken = trim($_POST['student_token'] ?? '');
        if (empty($studentToken)) {
            json_response(['success' => false, 'message' => 'Student QR token or code required.'], 400);
        }

        $stmt = $pdo->prepare("
            SELECT u.id, u.user_code, u.name, u.email, u.status,
                   s.admission_no, s.department, s.semester, s.max_borrow_limit, s.qr_token
            FROM users u
            JOIN students s ON s.user_id = u.id
            WHERE s.qr_token = ? OR u.user_code = ? OR s.admission_no = ?
            LIMIT 1
        ");
        $stmt->execute([$studentToken, $studentToken, $studentToken]);
        $student = $stmt->fetch();

        if (!$student) {
            json_response(['success' => false, 'message' => 'Student not found in institutional registry.'], 404);
        }

        if ($student['status'] !== 'active') {
            json_response(['success' => false, 'message' => 'Student account is currently ' . $student['status'] . '.'], 400);
        }

        // Check active loans count
        $loanStmt = $pdo->prepare("
            SELECT l.*, b.title as book_title, bc.barcode_copy_id, bc.rack_no, bc.shelf_no
            FROM loans l
            JOIN books b ON b.id = l.book_id
            JOIN book_copies bc ON bc.id = l.copy_id
            WHERE l.user_id = ? AND l.status IN ('active', 'overdue')
        ");
        $loanStmt->execute([$student['id']]);
        $activeLoans = $loanStmt->fetchAll();

        // Check unpaid fines
        $fineStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE user_id = ? AND status = 'unpaid'");
        $fineStmt->execute([$student['id']]);
        $unpaidFines = (float)$fineStmt->fetchColumn();

        json_response([
            'success' => true,
            'student' => $student,
            'active_loans_count' => count($activeLoans),
            'active_loans' => $activeLoans,
            'unpaid_fines' => $unpaidFines,
            'can_borrow' => (count($activeLoans) < (int)$student['max_borrow_limit'])
        ]);
        break;

    case 'scan_copy':
        $copyToken = trim($_POST['copy_token'] ?? '');
        if (empty($copyToken)) {
            json_response(['success' => false, 'message' => 'Copy barcode or QR token required.'], 400);
        }

        $stmt = $pdo->prepare("
            SELECT bc.*, b.id as book_id, b.title as book_title, b.isbn, b.available_copies, b.total_copies,
                   c.name as category_name
            FROM book_copies bc
            JOIN books b ON b.id = bc.book_id
            JOIN book_categories c ON c.id = b.category_id
            WHERE bc.qr_token = ? OR bc.barcode_copy_id = ?
            LIMIT 1
        ");
        $stmt->execute([$copyToken, $copyToken]);
        $copy = $stmt->fetch();

        if (!$copy) {
            json_response(['success' => false, 'message' => 'Physical copy not recognized.'], 404);
        }

        // If currently issued, fetch loan info
        $currentLoan = null;
        if ($copy['status'] === 'issued') {
            $loanStmt = $pdo->prepare("
                SELECT l.*, u.name as borrower_name, u.user_code, s.admission_no
                FROM loans l
                JOIN users u ON u.id = l.user_id
                JOIN students s ON s.user_id = u.id
                WHERE l.copy_id = ? AND l.status IN ('active', 'overdue')
                LIMIT 1
            ");
            $loanStmt->execute([$copy['id']]);
            $currentLoan = $loanStmt->fetch();
        }

        json_response([
            'success' => true,
            'copy' => $copy,
            'current_loan' => $currentLoan
        ]);
        break;

    case 'issue_book':
        $studentId = (int)($_POST['student_id'] ?? 0);
        $copyId = (int)($_POST['copy_id'] ?? 0);
        $loanDays = (int)($_POST['loan_days'] ?? DEFAULT_LOAN_DAYS);

        if ($studentId <= 0 || $copyId <= 0) {
            json_response(['success' => false, 'message' => 'Valid student and copy are required.'], 400);
        }

        try {
            $pdo->beginTransaction();

            // 1. Lock copy record for update
            $copyStmt = $pdo->prepare("SELECT * FROM book_copies WHERE id = ? FOR UPDATE");
            $copyStmt->execute([$copyId]);
            $copy = $copyStmt->fetch();

            if (!$copy) {
                throw new Exception('Book copy not found.');
            }
            if ($copy['status'] !== 'available') {
                throw new Exception('This physical copy is not available (Status: ' . $copy['status'] . ').');
            }

            // 2. Lock student borrowing quota
            $stuStmt = $pdo->prepare("
                SELECT s.max_borrow_limit, 
                       (SELECT count(*) FROM loans WHERE user_id = ? AND status IN ('active', 'overdue')) as active_count
                FROM students s
                WHERE s.user_id = ?
                FOR UPDATE
            ");
            $stuStmt->execute([$studentId, $studentId]);
            $stuInfo = $stuStmt->fetch();

            if (!$stuInfo) {
                throw new Exception('Student profile not found.');
            }
            if ($stuInfo['active_count'] >= $stuInfo['max_borrow_limit']) {
                throw new Exception('Borrowing quota exceeded (Max allowed: ' . $stuInfo['max_borrow_limit'] . ').');
            }

            // 3. Create Loan Record
            $loanCode = 'LN-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $dueDate = date('Y-m-d H:i:s', strtotime("+$loanDays days"));

            $insertLoan = $pdo->prepare("
                INSERT INTO loans (loan_code, copy_id, book_id, user_id, issued_by, issue_date, due_date, status)
                VALUES (?, ?, ?, ?, ?, NOW(), ?, 'active')
            ");
            $insertLoan->execute([$loanCode, $copyId, $copy['book_id'], $studentId, $librarianId, $dueDate]);

            // 4. Update Copy Status
            $updateCopy = $pdo->prepare("UPDATE book_copies SET status = 'issued' WHERE id = ?");
            $updateCopy->execute([$copyId]);

            // 5. Update Book Available Copies
            $updateBook = $pdo->prepare("UPDATE books SET available_copies = GREATEST(0, available_copies - 1) WHERE id = ?");
            $updateBook->execute([$copy['book_id']]);

            // 6. Send Notification to Student
            create_notification(
                $studentId,
                'Book Issued Successfully',
                'Copy ' . $copy['barcode_copy_id'] . ' has been issued to you. Due date: ' . date('M d, Y', strtotime($dueDate)),
                'due_reminder',
                '/student/my-books.php'
            );

            log_activity($librarianId, 'Book Issued', 'CIRCULATION', "Issued copy $copyId (Code: $loanCode) to user $studentId");

            $pdo->commit();

            json_response([
                'success' => true,
                'message' => 'Book successfully issued to student!',
                'loan_code' => $loanCode,
                'due_date' => date('M d, Y', strtotime($dueDate))
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            json_response(['success' => false, 'message' => $e->getMessage()], 400);
        }
        break;

    case 'return_book':
        $copyId = (int)($_POST['copy_id'] ?? 0);
        if ($copyId <= 0) {
            json_response(['success' => false, 'message' => 'Valid copy ID required.'], 400);
        }

        try {
            $pdo->beginTransaction();

            // Find active loan
            $loanStmt = $pdo->prepare("
                SELECT l.*, b.title as book_title
                FROM loans l
                JOIN books b ON b.id = l.book_id
                WHERE l.copy_id = ? AND l.status IN ('active', 'overdue')
                FOR UPDATE
            ");
            $loanStmt->execute([$copyId]);
            $loan = $loanStmt->fetch();

            if (!$loan) {
                throw new Exception('No active loan found for this physical copy.');
            }

            // Mark loan as returned
            $returnDate = date('Y-m-d H:i:s');
            $updateLoan = $pdo->prepare("
                UPDATE loans 
                SET status = 'returned', return_date = ?, returned_to = ?
                WHERE id = ?
            ");
            $updateLoan->execute([$returnDate, $librarianId, $loan['id']]);

            // Mark copy as available
            $updateCopy = $pdo->prepare("UPDATE book_copies SET status = 'available' WHERE id = ?");
            $updateCopy->execute([$copyId]);

            // Update Master Book available_copies
            $updateBook = $pdo->prepare("UPDATE books SET available_copies = LEAST(total_copies, available_copies + 1) WHERE id = ?");
            $updateBook->execute([$loan['book_id']]);

            // Calculate overdue fines if any
            $overdueDays = calculate_overdue_days($loan['due_date'], $returnDate);
            $fineAmount = 0.0;
            if ($overdueDays > 0) {
                $dailyRate = (float)get_library_setting('daily_fine_rate', DEFAULT_DAILY_FINE);
                $fineAmount = round($overdueDays * $dailyRate, 2);

                $fineStmt = $pdo->prepare("
                    INSERT INTO fines (loan_id, user_id, days_overdue, amount, status)
                    VALUES (?, ?, ?, ?, 'unpaid')
                    ON DUPLICATE KEY UPDATE days_overdue = VALUES(days_overdue), amount = VALUES(amount)
                ");
                $fineStmt->execute([$loan['id'], $loan['user_id'], $overdueDays, $fineAmount]);

                create_notification(
                    $loan['user_id'],
                    'Overdue Fine Assessed',
                    "Returned '{$loan['book_title']}' $overdueDays days late. Fine assessed: $" . number_format($fineAmount, 2),
                    'overdue',
                    '/student/my-books.php'
                );
            }

            log_activity($librarianId, 'Book Returned', 'CIRCULATION', "Returned copy $copyId for loan {$loan['loan_code']}. Overdue days: $overdueDays");

            $pdo->commit();

            json_response([
                'success' => true,
                'message' => 'Book returned and checked back into inventory!',
                'overdue_days' => $overdueDays,
                'fine_amount' => $fineAmount
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            json_response(['success' => false, 'message' => $e->getMessage()], 400);
        }
        break;

    default:
        json_response(['success' => false, 'message' => 'Invalid action.'], 400);
}
