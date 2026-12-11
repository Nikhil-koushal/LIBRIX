<?php
/**
 * LIBRIX - Smart Library & Learning Platform
 * Core Helper Functions & System Utilities
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

/**
 * Sanitize text input for safe HTML output
 */
function e(?string $string): string
{
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate CSRF Token and store in session
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF token input field
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate CSRF token from POST request
 */
function validate_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Set flash alert message (type: success, error, warning, info)
 */
function set_flash(string $type, string $message): void
{
    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Retrieve and clear flash alert messages
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/**
 * Render flash messages as SaaS toast alerts
 */
function render_flashes(): string
{
    $flashes = get_flashes();
    if (empty($flashes)) {
        return '';
    }

    $html = '<div class="toast-container" id="toast-container">';
    foreach ($flashes as $flash) {
        $type = e($flash['type']);
        $msg = e($flash['message']);
        $icon = match ($type) {
            'success' => 'check-circle-2',
            'error'   => 'alert-circle',
            'warning' => 'alert-triangle',
            default   => 'info',
        };
        $html .= sprintf(
            '<div class="toast-alert toast-%s" role="alert">
                <i data-lucide="%s" class="toast-icon"></i>
                <div class="toast-body">%s</div>
                <button type="button" class="toast-close" onclick="this.parentElement.remove()">&times;</button>
             </div>',
            $type,
            $icon,
            $msg
        );
    }
    $html .= '</div>';
    return $html;
}

/**
 * Record action in System Activity & Audit Logs
 */
function log_activity(?int $userId, string $action, string $module, ?string $details = null): void
{
    try {
        $pdo = Database::getConnection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, module, details, ip_address)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $action, $module, $details, $ip]);
    } catch (Exception $e) {
        error_log('Failed to write activity log: ' . $e->getMessage());
    }
}

/**
 * Add in-app notification to a user
 */
function create_notification(int $userId, string $title, string $message, string $type = 'general', ?string $link = null): bool
{
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type, link)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$userId, $title, $message, $type, $link]);
    } catch (Exception $e) {
        error_log('Failed to create notification: ' . $e->getMessage());
        return false;
    }
}

/**
 * Format currency
 */
function format_currency(float|int|string $amount): string
{
    return '$' . number_format((float)$amount, 2);
}

/**
 * Format date readable
 */
function format_date(?string $dateTimeStr, bool $includeTime = false): string
{
    if (!$dateTimeStr) {
        return 'N/A';
    }
    $time = strtotime($dateTimeStr);
    return date($includeTime ? 'M d, Y h:i A' : 'M d, Y', $time);
}

/**
 * Calculate overdue days between due date and current or return date
 */
function calculate_overdue_days(string $dueDate, ?string $returnDate = null): int
{
    $due = new DateTime($dueDate);
    $end = $returnDate ? new DateTime($returnDate) : new DateTime();
    if ($end <= $due) {
        return 0;
    }
    return (int)$due->diff($end)->format('%a');
}

/**
 * Redirect safely
 */
function redirect(string $path): void
{
    header("Location: " . $path);
    exit;
}

/**
 * Return JSON response
 */
function json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
