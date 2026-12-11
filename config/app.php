<?php
/**
 * LIBRIX - Smart Library & Learning Platform
 * Application Core Configuration & Settings
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    // Configure secure session parameters
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// App Constants
define('APP_NAME', 'LIBRIX');
define('APP_TAGLINE', 'Beyond Books. Smarter Learning.');
define('APP_VERSION', '2.0.0');
define('BASE_URL', 'http://localhost:8000');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('MAX_UPLOAD_SIZE', 20 * 1024 * 1024); // 20 MB

// Load dynamically configured library policy settings from database if available
function get_library_setting(string $key, $default = null)
{
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM library_settings");
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            // Table may not yet be initialized
        }
    }
    return $settings[$key] ?? $default;
}

// Default Library Policies (fallbacks)
define('DEFAULT_LOAN_DAYS', 14);
define('DEFAULT_MAX_RENEWS', 2);
define('DEFAULT_DAILY_FINE', 2.00); // 2.00 currency units per day
define('DEFAULT_MAX_BORROW_LIMIT', 4);
define('DEFAULT_COLLECTION_HOURS', 48); // Pickup window for reserved books
