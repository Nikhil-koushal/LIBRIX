<?php
/**
 * LIBRIX — Unified Sign In Portal
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (Auth::check()) {
    $role = Auth::role();
    $target = match ($role) {
        'admin' => '/admin/index.php',
        'librarian' => '/librarian/index.php',
        'student' => '/student/index.php',
        default => '/index.php'
    };
    redirect($target);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } else {
            $result = Auth::attempt($email, $password);
            if ($result['success']) {
                $role = $result['user']['role'];
                set_flash('success', 'Welcome back, ' . $result['user']['name'] . '!');
                $redirectPath = match ($role) {
                    'admin' => '/admin/index.php',
                    'librarian' => '/librarian/index.php',
                    'student' => '/student/index.php',
                    default => '/index.php'
                };
                redirect($redirectPath);
            } else {
                $error = $result['message'];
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
    <title>Sign In — <?= APP_NAME ?></title>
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
            display: flex;
            gap: 0.5rem;
        }
        .auth-card {
            width: 100%;
            max-width: 440px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xl);
            padding: 2.25rem 2rem;
        }
        .auth-header {
            text-align: center;
            margin-bottom: 1.75rem;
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
        .demo-pill {
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.42rem 0.7rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 0.78rem;
            font-weight: 600;
            background: var(--bg-surface);
            color: var(--text-main);
            transition: var(--transition);
        }
        .demo-pill:hover {
            background: var(--accent-subtle);
            border-color: var(--accent);
            color: var(--accent);
        }
    </style>
</head>
<body class="auth-page">

<?= render_flashes() ?>

<div class="auth-topbar">
    <button type="button" class="theme-toggle-btn" data-theme-toggle>
        <i data-lucide="sun" data-theme-icon></i>
        <span data-theme-text>Light Mode</span>
    </button>
</div>

<div class="auth-card">
    <div class="auth-header">
        <a href="/index.php" class="auth-brand">
            <i data-lucide="book-open" style="color: var(--accent);"></i>
            <span>LIBRIX</span>
        </a>
        <p style="font-size: 0.875rem;">Sign in to access your library dashboard</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="inline-alert inline-alert-danger" role="alert">
            <i data-lucide="alert-circle" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="/auth/login.php" id="login-form">
        <?= csrf_field() ?>
        
        <div class="form-group">
            <label class="form-label" for="email">Email Address <span class="required-mark">*</span></label>
            <input type="email" name="email" id="email" class="form-control" placeholder="e.g. name@librix.edu" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Password <span class="required-mark">*</span></label>
            <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem; padding: 0.78rem;">
            <i data-lucide="log-in"></i> Sign In
        </button>
    </form>

    <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-color);">
        <p style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 0.65rem;">
            Quick Demo Login (Click to fill):
        </p>
        <div class="flex gap-2 flex-wrap">
            <button type="button" class="demo-pill" onclick="fillDemo('admin@librix.edu', 'Admin@123')">
                <i data-lucide="shield" style="width: 13px; height: 13px;"></i> Admin
            </button>
            <button type="button" class="demo-pill" onclick="fillDemo('librarian@librix.edu', 'Librarian@123')">
                <i data-lucide="user-check" style="width: 13px; height: 13px;"></i> Librarian
            </button>
            <button type="button" class="demo-pill" onclick="fillDemo('student1@librix.edu', 'Student@123')">
                <i data-lucide="graduation-cap" style="width: 13px; height: 13px;"></i> Student
            </button>
        </div>
    </div>

    <div style="text-align: center; margin-top: 1.35rem; font-size: 0.875rem;">
        <span style="color: var(--text-muted);">New student?</span> <a href="/auth/register.php" style="font-weight: 600;">Create an account</a>
        <div style="margin-top: 0.5rem;">
            <a href="/index.php" style="color: var(--text-muted); font-size: 0.8125rem;">&larr; Back to Public Catalog</a>
        </div>
    </div>
</div>

<script src="/assets/js/app.js"></script>
<script>
    function fillDemo(email, pass) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = pass;
    }
</script>
</body>
</html>
