<?php
/**
 * LIBRIX - Smart Library & Learning Platform
 * Authentication & Role-Based Access Control (RBAC)
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

class Auth
{
    /**
     * Check if a user is currently logged in
     */
    public static function check(): bool
    {
        return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
    }

    /**
     * Get currently authenticated user array or null
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        static $cachedUser = null;
        if ($cachedUser !== null && $cachedUser['id'] === $_SESSION['user_id']) {
            return $cachedUser;
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                SELECT u.*, 
                       s.admission_no, s.department, s.semester, s.max_borrow_limit, s.qr_token as student_qr_token,
                       l.employee_code, l.designation
                FROM users u
                LEFT JOIN students s ON s.user_id = u.id
                LEFT JOIN librarians l ON l.user_id = u.id
                WHERE u.id = ? AND u.status = 'active'
                LIMIT 1
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            if (!$user) {
                self::logout();
                return null;
            }
            $cachedUser = $user;
            return $user;
        } catch (Exception $e) {
            error_log('Auth user retrieval error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get user ID
     */
    public static function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Get user role ('admin', 'librarian', 'student')
     */
    public static function role(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    /**
     * Attempt login with email and plaintext password
     */
    public static function attempt(string $email, string $password): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => 'Invalid email address or password.'];
        }

        if ($user['status'] === 'suspended') {
            return ['success' => false, 'message' => 'Your account has been suspended. Please contact the administrator.'];
        }

        if ($user['status'] === 'inactive') {
            return ['success' => false, 'message' => 'Your account is inactive. Please reach out to library administration.'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid email address or password.'];
        }

        // Regenerate session ID to prevent session fixation attacks
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];

        log_activity((int)$user['id'], 'User Login', 'AUTH', 'Signed in successfully as ' . $user['role']);

        return ['success' => true, 'user' => $user];
    }

    /**
     * Require authentication; redirect to login if guest
     */
    public static function requireAuth(): void
    {
        if (!self::check()) {
            set_flash('warning', 'Please sign in to access that page.');
            redirect('/auth/login.php');
        }
    }

    /**
     * Require a specific role or redirect with 403 Forbidden
     */
    public static function requireRole(string|array $roles): void
    {
        self::requireAuth();
        $roles = (array)$roles;
        $currentRole = self::role();

        if (!in_array($currentRole, $roles, true)) {
            set_flash('error', 'Access denied: You do not have permission to view that section.');
            // Route to appropriate home based on current role
            $redirectPath = match ($currentRole) {
                'admin'     => '/admin/index.php',
                'librarian' => '/librarian/index.php',
                'student'   => '/student/index.php',
                default     => '/index.php',
            };
            redirect($redirectPath);
        }
    }

    /**
     * Logout and destroy session
     */
    public static function logout(): void
    {
        $userId = self::id();
        if ($userId) {
            log_activity($userId, 'User Logout', 'AUTH', 'User signed out');
        }

        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
    }
}
