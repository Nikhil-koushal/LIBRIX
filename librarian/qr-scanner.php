<?php
/**
 * LIBRIX - USP 2: QR Smart Library Circulation Terminal
 * High-speed 2-step scanning: Scan Student -> Scan Book Copy -> Instant Atomic Loan Creation
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireRole(['librarian', 'admin']);

$pdo = Database::getConnection();
$pageTitle = 'QR Smart Circulation Scanner';

// Fetch sample active student & available copy for 1-click test simulation
$sampleStudent = $pdo->query("
    SELECT u.name, s.qr_token, s.admission_no 
    FROM students s 
    JOIN users u ON u.id = s.user_id 
    LIMIT 1
")->fetch();

$sampleCopy = $pdo->query("
    SELECT bc.barcode_copy_id, bc.qr_token, b.title 
    FROM book_copies bc 
    JOIN books b ON b.id = bc.book_id 
    WHERE bc.status = 'available' 
    LIMIT 1
")->fetch();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Scanner Hub Container -->
<div class="grid-2" style="gap: 1.5rem; align-items: start;">
    <!-- Left: QR Camera Scanner & Input -->
    <div class="card">
        <div class="flex justify-between items-center" style="margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.5rem;">
            <div>
                <h3 style="font-size: 1.15rem;">QR &amp; Barcode Scanner</h3>
                <p style="font-size: 0.8125rem;">Use your webcam or a USB barcode scanner</p>
            </div>
            <span class="badge badge-info" id="current-step-badge">Step 1: Scan Student</span>
        </div>

        <!-- Camera Viewfinder -->
        <div id="reader" style="width: 100%; border-radius: var(--radius-md); overflow: hidden; background: var(--bg-sidebar); border: 1px solid var(--border-color); min-height: 250px; display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 0.875rem;">
            <span>Camera preview will appear here once permission is granted.</span>
        </div>

        <div style="margin-top: 1.25rem;">
            <label class="form-label" for="manual-token-input">Manual Code Entry</label>
            <div class="flex gap-2">
                <input type="text" id="manual-token-input" class="form-control" placeholder="Scan or paste student QR or book barcode..." autofocus>
                <button type="button" class="btn btn-primary" onclick="processInputToken()">Scan</button>
            </div>
            <small class="form-hint">Press Enter after scanning with a handheld USB scanner.</small>
        </div>

        <!-- Quick 1-Click Test Simulation Shortcuts -->
        <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-color);">
            <div style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem;">
                Quick Test Buttons:
            </div>
            <div class="flex gap-2" style="flex-wrap: wrap;">
                <?php if ($sampleStudent): ?>
                    <button type="button" class="btn btn-outline btn-sm" onclick="simulateScan('student', '<?= e($sampleStudent['qr_token']) ?>')">
                        <i data-lucide="user"></i> Sample Student: <?= e($sampleStudent['name']) ?>
                    </button>
                <?php endif; ?>
                <?php if ($sampleCopy): ?>
                    <button type="button" class="btn btn-outline btn-sm" onclick="simulateScan('copy', '<?= e($sampleCopy['barcode_copy_id']) ?>')">
                        <i data-lucide="book"></i> Sample Copy: <?= e($sampleCopy['barcode_copy_id']) ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right: Circulation Stage & Live Verification -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Step 1: Student Verification Card -->
        <div class="card" id="student-verify-card" style="border: 1px dashed var(--border-color);">
            <div class="flex justify-between items-center" style="margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                <h4 style="font-size: 1rem;">1. Student Details</h4>
                <span id="student-status-badge" class="badge badge-neutral">Waiting for Scan</span>
            </div>
            <div id="student-details" style="color: var(--text-muted); font-size: 0.875rem;">
                Scan the student's QR library card to begin.
            </div>
        </div>

        <!-- Step 2: Book Copy Verification Card -->
        <div class="card" id="copy-verify-card" style="border: 1px dashed var(--border-color);">
            <div class="flex justify-between items-center" style="margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                <h4 style="font-size: 1rem;">2. Book Copy Details</h4>
                <span id="copy-status-badge" class="badge badge-neutral">Waiting for Scan</span>
            </div>
            <div id="copy-details" style="color: var(--text-muted); font-size: 0.875rem;">
                Scan the physical book copy barcode or QR sticker.
            </div>
        </div>

        <!-- Action Execution Card -->
        <div class="card-subtle" style="text-align: center; padding: 1.5rem;">
            <div id="action-prompt" style="font-size: 0.9rem; font-weight: 600; margin-bottom: 1rem; color: var(--text-muted);">
                Scan a student and a book copy to issue or return a book.
            </div>
            <div class="flex justify-center gap-3" style="flex-wrap: wrap;">
                <button type="button" id="btn-issue" class="btn btn-accent btn-lg" style="display: none;" onclick="executeIssue()">
                    <i data-lucide="check-circle"></i> Issue Book
                </button>
                <button type="button" id="btn-return" class="btn btn-primary btn-lg" style="display: none;" onclick="executeReturn()">
                    <i data-lucide="arrow-down-left"></i> Return Book
                </button>
                <button type="button" class="btn btn-outline btn-sm" onclick="resetScanner()">Reset</button>
            </div>
        </div>
    </div>
</div>

<!-- HTML5-QRCode Scanner Library -->
<script src="https://unpkg.com/html5-qrcode"></script>

<script>
let currentStudent = null;
let currentCopy = null;
let currentStep = 'student'; // 'student' or 'copy'
const csrfToken = '<?= csrf_token() ?>';

// Initialize HTML5 QR Scanner
document.addEventListener('DOMContentLoaded', () => {
    try {
        const html5QrCode = new Html5Qrcode("reader");
        html5QrCode.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: { width: 250, height: 250 } },
            (decodedText) => {
                handleScannedCode(decodedText);
            },
            (errorMessage) => {}
        ).catch(err => {
            document.getElementById('reader').innerHTML = `
                <div style="padding: 2rem; text-align: center;">
                    <i data-lucide="camera-off" style="width: 32px; height: 32px; margin-bottom: 0.5rem;"></i>
                    <p>Camera inactive or unsupported. Use the barcode / token input field or test shortcuts.</p>
                </div>
            `;
            lucide.createIcons();
        });
    } catch (e) {
        console.log('Camera init skipped');
    }

    // Enter key submits token
    document.getElementById('manual-token-input').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            processInputToken();
        }
    });
});

function processInputToken() {
    const input = document.getElementById('manual-token-input');
    const token = input.value.trim();
    if (token) {
        handleScannedCode(token);
        input.value = '';
    }
}

function handleScannedCode(token) {
    if (currentStep === 'student') {
        fetchStudent(token);
    } else {
        fetchCopy(token);
    }
}

function simulateScan(type, token) {
    if (type === 'student') {
        fetchStudent(token);
    } else {
        fetchCopy(token);
    }
}

function fetchStudent(token) {
    const formData = new FormData();
    formData.append('action', 'scan_student');
    formData.append('student_token', token);
    formData.append('csrf_token', csrfToken);

    fetch('/api/qr-circulation.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            currentStudent = res.student;
            document.getElementById('student-verify-card').style.border = '2px solid var(--success)';
            document.getElementById('student-status-badge').className = 'badge badge-success';
            document.getElementById('student-status-badge').innerText = 'Verified';

            document.getElementById('student-details').innerHTML = `
                <div style="font-size: 1.1rem; font-weight: 700; color: var(--text-heading);">${res.student.name}</div>
                <div style="margin-top: 0.25rem;">ID: <code>${res.student.admission_no}</code> &bull; ${res.student.department}</div>
                <div style="margin-top: 0.5rem; flex-wrap: wrap;" class="flex gap-4">
                    <span>Borrowed: <strong>${res.active_loans_count} / ${res.student.max_borrow_limit}</strong></span>
                    <span>Unpaid Fines: <strong style="color: ${res.unpaid_fines > 0 ? 'var(--danger)' : 'var(--success)'};">$${parseFloat(res.unpaid_fines).toFixed(2)}</strong></span>
                </div>
            `;

            if (!res.can_borrow) {
                showToast('Notice: Student has reached maximum borrowing limit.', 'warning');
            }

            // Move to Step 2
            currentStep = 'copy';
            document.getElementById('current-step-badge').innerText = 'Step 2: Scan Book Copy';
            document.getElementById('current-step-badge').className = 'badge badge-warning';
            showToast('Student identified. Now scan physical book copy.', 'info');
        } else {
            showToast(res.message, 'error');
        }
    })
    .catch(e => showToast('Error resolving student QR.', 'error'));
}

function fetchCopy(token) {
    const formData = new FormData();
    formData.append('action', 'scan_copy');
    formData.append('copy_token', token);
    formData.append('csrf_token', csrfToken);

    fetch('/api/qr-circulation.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            currentCopy = res.copy;
            document.getElementById('copy-verify-card').style.border = '2px solid var(--accent)';
            document.getElementById('copy-status-badge').className = `badge badge-${res.copy.status === 'available' ? 'available' : 'issued'}`;
            document.getElementById('copy-status-badge').innerText = res.copy.status.toUpperCase();

            document.getElementById('copy-details').innerHTML = `
                <div style="font-size: 1.1rem; font-weight: 700; color: var(--text-heading);">${res.copy.book_title}</div>
                <div style="margin-top: 0.25rem;">Barcode: <code>${res.copy.barcode_copy_id}</code> &bull; Location: <strong>Rack ${res.copy.rack_no}, Shelf ${res.copy.shelf_no}</strong></div>
                <div style="margin-top: 0.25rem;">Condition: <strong>${res.copy.condition_status}</strong> &bull; Available: <strong>${res.copy.available_copies} / ${res.copy.total_copies}</strong></div>
            `;

            // Determine Action
            if (res.copy.status === 'available') {
                if (!currentStudent) {
                    showToast('Please scan student first before issuing.', 'warning');
                    return;
                }
                document.getElementById('btn-issue').style.display = 'inline-flex';
                document.getElementById('btn-return').style.display = 'none';
                document.getElementById('action-prompt').innerText = `Ready to issue "${res.copy.book_title}" to ${currentStudent.name}.`;
            } else if (res.copy.status === 'issued') {
                document.getElementById('btn-return').style.display = 'inline-flex';
                document.getElementById('btn-issue').style.display = 'none';
                document.getElementById('action-prompt').innerText = `Copy is currently issued. Ready to check back in.`;
            }
            lucide.createIcons();
        } else {
            showToast(res.message, 'error');
        }
    })
    .catch(e => showToast('Error resolving copy barcode.', 'error'));
}

function executeIssue() {
    if (!currentStudent || !currentCopy) return;

    const formData = new FormData();
    formData.append('action', 'issue_book');
    formData.append('student_id', currentStudent.id);
    formData.append('copy_id', currentCopy.id);
    formData.append('csrf_token', csrfToken);

    fetch('/api/qr-circulation.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            showToast(res.message + ' Due: ' + res.due_date, 'success');
            setTimeout(() => resetScanner(), 1500);
        } else {
            showToast(res.message, 'error');
        }
    })
    .catch(e => showToast('Failed to complete loan.', 'error'));
}

function executeReturn() {
    if (!currentCopy) return;

    const formData = new FormData();
    formData.append('action', 'return_book');
    formData.append('copy_id', currentCopy.id);
    formData.append('csrf_token', csrfToken);

    fetch('/api/qr-circulation.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            let msg = res.message;
            if (res.overdue_days > 0) {
                msg += ` Overdue by ${res.overdue_days} days. Fine assessed: $${res.fine_amount}`;
            }
            showToast(msg, 'success');
            setTimeout(() => resetScanner(), 1500);
        } else {
            showToast(res.message, 'error');
        }
    })
    .catch(e => showToast('Failed to return book.', 'error'));
}

function resetScanner() {
    currentStudent = null;
    currentCopy = null;
    currentStep = 'student';
    document.getElementById('current-step-badge').innerText = 'Step 1: Scan Student';
    document.getElementById('current-step-badge').className = 'badge badge-info';
    document.getElementById('student-verify-card').style.border = '1px dashed var(--border-color)';
    document.getElementById('student-status-badge').className = 'badge badge-neutral';
    document.getElementById('student-status-badge').innerText = 'Awaiting Student Scan';
    document.getElementById('student-details').innerText = 'Scan the student\'s digital QR library card to begin.';
    
    document.getElementById('copy-verify-card').style.border = '1px dashed var(--border-color)';
    document.getElementById('copy-status-badge').className = 'badge badge-neutral';
    document.getElementById('copy-status-badge').innerText = 'Awaiting Book Scan';
    document.getElementById('copy-details').innerText = 'Scan the physical book copy barcode label.';

    document.getElementById('btn-issue').style.display = 'none';
    document.getElementById('btn-return').style.display = 'none';
    document.getElementById('action-prompt').innerText = 'Scan student and physical book copy to enable checkout or check-in.';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
