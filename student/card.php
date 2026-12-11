<?php
/**
 * LIBRIX - Student Digital Smart QR Library Card
 * Generates official academic identity card with unique cryptographic QR token
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole('student');

$pdo = Database::getConnection();
$user = Auth::user();
$userId = (int)$user['id'];
$pageTitle = 'Digital QR Library Card';

// Fetch active loans count
$loanCount = (int)$pdo->query("SELECT count(*) FROM loans WHERE user_id = $userId AND status = 'active'")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 660px; margin: 1rem auto; padding: 0; overflow: hidden; box-shadow: var(--shadow-lg); border: 1px solid var(--border-color); border-radius: var(--radius-lg);">
    <!-- Card Top Header -->
    <div style="background: linear-gradient(135deg, #0b1329 0%, #172554 55%, #1e293b 100%); color: #ffffff; padding: 1.5rem 1.75rem; border-bottom: 3px solid var(--accent);">
        <div class="flex justify-between items-center" style="flex-wrap: wrap; gap: 0.75rem;">
            <div class="flex items-center gap-3">
                <div style="width: 44px; height: 44px; background: var(--accent); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.15rem; color: #ffffff; flex-shrink: 0;">
                    LX
                </div>
                <div>
                    <h2 style="font-size: 1.2rem; color: #ffffff; letter-spacing: -0.02em;">LIBRIX LIBRARY CARD</h2>
                    <p style="font-size: 0.75rem; color: #cbd5e1; text-transform: uppercase; letter-spacing: 0.05em;">Student Borrowing Pass &bull; 2026-2027</p>
                </div>
            </div>
            <span class="badge badge-success">Active Member</span>
        </div>
    </div>

    <!-- Card Body -->
    <div class="grid-2-1" style="padding: 1.75rem; background: var(--bg-card); align-items: center;">
        <div>
            <div style="margin-bottom: 1.25rem;">
                <span style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; font-weight: 700;">Student Name</span>
                <h3 style="font-size: 1.35rem; color: var(--text-heading); font-weight: 800; margin-top: 0.15rem;"><?= e($user['name']) ?></h3>
            </div>

            <div class="grid-2" style="gap: 1rem; margin-bottom: 1.15rem;">
                <div>
                    <span style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Student ID</span>
                    <div style="font-weight: 700; font-family: monospace; font-size: 0.95rem; color: var(--text-main); margin-top: 0.15rem;">
                        <?= e($user['admission_no'] ?? 'N/A') ?>
                    </div>
                </div>
                <div>
                    <span style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Library Code</span>
                    <div style="font-weight: 700; font-family: monospace; font-size: 0.95rem; color: var(--text-main); margin-top: 0.15rem;">
                        <?= e($user['user_code']) ?>
                    </div>
                </div>
            </div>

            <div class="grid-2" style="gap: 1rem;">
                <div>
                    <span style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Department</span>
                    <div style="font-size: 0.85rem; font-weight: 600; color: var(--text-main); margin-top: 0.15rem;">
                        <?= e($user['department'] ?? 'General') ?>
                    </div>
                </div>
                <div>
                    <span style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Books Borrowed</span>
                    <div style="font-size: 0.85rem; font-weight: 600; color: var(--text-main); margin-top: 0.15rem;">
                        <?= $loanCount ?> / <?= $user['max_borrow_limit'] ?? 4 ?> Books
                    </div>
                </div>
            </div>
        </div>

        <!-- Dynamic QR Code Container (white backing kept for reliable barcode/QR scanning) -->
        <div style="text-align: center;">
            <div id="student-qrcode" style="padding: 10px; background: #ffffff; border: 2px solid var(--border-color); border-radius: var(--radius-md); display: inline-block;">
                <!-- QR Code rendered via QRCode.js -->
            </div>
            <div style="font-size: 0.6875rem; font-family: monospace; color: var(--text-muted); margin-top: 0.5rem; word-break: break-all;">
                <?= e($user['student_qr_token'] ?? $user['user_code']) ?>
            </div>
        </div>
    </div>

    <!-- Card Footer -->
    <div style="padding: 1rem 1.75rem; background: var(--bg-surface); border-top: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <span style="font-size: 0.78rem; color: var(--text-muted);">Show this QR code at the library desk to borrow or return books</span>
        <button type="button" class="btn btn-outline btn-sm no-print" onclick="window.print()">
            <i data-lucide="printer"></i> Print Card
        </button>
    </div>
</div>

<!-- QR Code Generator Library -->
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const qrContainer = document.getElementById('student-qrcode');
    const qrToken = <?= json_encode($user['student_qr_token'] ?? $user['user_code']) ?>;
    
    new QRCode(qrContainer, {
        text: qrToken,
        width: 124,
        height: 124,
        colorDark: "#0f172a",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
