<?php
/**
 * LIBRIX — Student Self-Registration
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

if (Auth::check()) {
    redirect('/student/index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $error = 'Security token expired. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $department = trim($_POST['department'] ?? 'Computer Science & Engineering');
        $semester = (int)($_POST['semester'] ?? 1);

        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Please fill out all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid institutional email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            $pdo = Database::getConnection();
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'An account with this email address already exists.';
            } else {
                try {
                    $pdo->beginTransaction();

                    $userCode = 'STU-' . date('Y') . '-' . str_pad((string)mt_rand(100, 9999), 4, '0', STR_PAD_LEFT);
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

                    // Insert into users
                    $stmtUser = $pdo->prepare("
                        INSERT INTO users (user_code, name, email, password_hash, role, status)
                        VALUES (?, ?, ?, ?, 'student', 'active')
                    ");
                    $stmtUser->execute([$userCode, $name, $email, $passwordHash]);
                    $userId = (int)$pdo->lastInsertId();

                    // Insert student sub-profile
                    $admissionNo = 'ADM/' . strtoupper(substr($department, 0, 2)) . '/' . date('Y') . '/' . mt_rand(100, 999);
                    $qrToken = 'QR-STU-' . $userId . '-' . strtoupper(bin2hex(random_bytes(6)));

                    $stmtStudent = $pdo->prepare("
                        INSERT INTO students (user_id, admission_no, department, semester, max_borrow_limit, qr_token)
                        VALUES (?, ?, ?, ?, 4, ?)
                    ");
                    $stmtStudent->execute([$userId, $admissionNo, $department, $semester, $qrToken]);

                    // Send welcome notification
                    create_notification(
                        $userId,
                        'Welcome to LIBRIX!',
                        'Your digital student card has been generated. Explore our catalog and personalized StudyPaths.',
                        'general',
                        '/student/card.php'
                    );

                    log_activity($userId, 'Student Registered', 'AUTH', "New student registered: $name ($admissionNo)");

                    $pdo->commit();

                    set_flash('success', 'Registration successful! You can now log in.');
                    redirect('/auth/login.php');
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Sign Up — <?= APP_NAME ?></title>
    <script>
        (function () {
            var t = localStorage.getItem('librix_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="/assets/css/main.css">
    <style>
        .auth-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: var(--bg-main);
            padding: 1.5rem;
            position: relative;
        }
        .auth-topbar {
            position: absolute;
            top: 1.25rem;
            right: 1.25rem;
        }
        .auth-card {
            width: 100%;
            max-width: 510px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: 2.25rem 2rem;
        }
        .auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-heading);
            margin-bottom: 0.45rem;
        }
    </style>
</head>
<body class="auth-page">

<div class="auth-topbar">
    <button type="button" class="theme-toggle-btn" data-theme-toggle>
        <i data-lucide="sun" data-theme-icon></i>
        <span data-theme-text>Light Mode</span>
    </button>
</div>

<div class="auth-card">
    <div style="text-align: center; margin-bottom: 1.5rem;">
        <a href="/index.php" class="auth-brand">
            <i data-lucide="book-open" style="color: var(--accent);"></i>
            <span>LIBRIX</span>
        </a>
        <p style="font-size: 0.875rem;">Create your student library account</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="inline-alert inline-alert-danger" role="alert">
            <i data-lucide="alert-circle" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="/auth/register.php">
        <?= csrf_field() ?>

        <div class="form-group">
            <label class="form-label" for="name">Full Name <span class="required-mark">*</span></label>
            <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Alex Rivera" required value="<?= e($_POST['name'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Email Address <span class="required-mark">*</span></label>
            <input type="email" name="email" id="email" class="form-control" placeholder="e.g. student@librix.edu" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>

        <div class="grid-2-1" style="gap: 1rem;">
            <div class="form-group">
                <label class="form-label" for="department">Department</label>
                <select name="department" id="department" class="form-select">
                    <option value="Computer Science & Engineering">Computer Science &amp; Eng</option>
                    <option value="Information Technology">Information Technology</option>
                    <option value="Artificial Intelligence & Data Science">AI &amp; Data Science</option>
                    <option value="Electronics & Communication">Electronics &amp; Comm</option>
                    <option value="Electrical Engineering">Electrical Engineering</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="semester">Semester</label>
                <select name="semester" id="semester" class="form-select">
                    <?php for ($i = 1; $i <= 8; $i++): ?>
                        <option value="<?= $i ?>">Semester <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div class="grid-2" style="gap: 1rem;">
            <div class="form-group">
                <label class="form-label" for="password">Password <span class="required-mark">*</span></label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Min. 6 characters" minlength="6" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="confirm_password">Confirm Password <span class="required-mark">*</span></label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter password" minlength="6" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.4rem; padding: 0.78rem;">
            <i data-lucide="user-plus"></i> Create Student Account
        </button>
    </form>

    <div style="text-align: center; margin-top: 1.35rem; font-size: 0.875rem;">
        <span style="color: var(--text-muted);">Already have an account?</span> <a href="/auth/login.php" style="font-weight: 600;">Sign in</a>
        <div style="margin-top: 0.5rem;">
            <a href="/index.php" style="color: var(--text-muted); font-size: 0.8125rem;">&larr; Back to Public Catalog</a>
        </div>
    </div>
</div>

<script src="/assets/js/app.js"></script>
</body>
</html>
