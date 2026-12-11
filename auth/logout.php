<?php
/**
 * LIBRIX - Logout Handler
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::logout();
set_flash('info', 'You have been signed out successfully.');
redirect('/auth/login.php');
