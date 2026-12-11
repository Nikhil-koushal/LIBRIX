<?php
/**
 * LIBRIX — Public Catalog & Academic Portal
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = Database::getConnection();

// Fetch live metrics from database
$totalBooks = (int)$pdo->query("SELECT count(*) FROM books")->fetchColumn();
$totalCopies = (int)$pdo->query("SELECT count(*) FROM book_copies")->fetchColumn();
$activeStudents = (int)$pdo->query("SELECT count(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalStudyPaths = (int)$pdo->query("SELECT count(*) FROM study_paths WHERE is_published = 1")->fetchColumn();

// Fetch Categories for search filter
$categories = $pdo->query("SELECT * FROM book_categories ORDER BY name ASC")->fetchAll();

// Handle search query if present
$searchQuery = trim($_GET['q'] ?? '');
$selectedCategory = (int)($_GET['cat'] ?? 0);

$sql = "
    SELECT b.*, c.name as category_name, 
           GROUP_CONCAT(ba.author_name ORDER BY ba.is_primary DESC SEPARATOR ', ') as authors
    FROM books b
    JOIN book_categories c ON c.id = b.category_id
    LEFT JOIN book_authors ba ON ba.book_id = b.id
    WHERE 1=1
";
$params = [];

if (!empty($searchQuery)) {
    $sql .= " AND (b.title LIKE ? OR b.isbn LIKE ? OR ba.author_name LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;

    // Log query in catalog_searches for Demand Intelligence
    try {
        $logStmt = $pdo->prepare("INSERT INTO catalog_searches (user_id, search_query) VALUES (?, ?)");
        $logStmt->execute([Auth::id(), $searchQuery]);
    } catch (Exception $e) {}
}

if ($selectedCategory > 0) {
    $sql .= " AND b.category_id = ?";
    $params[] = $selectedCategory;
}

$sql .= " GROUP BY b.id ORDER BY b.title ASC LIMIT 12";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Fetch StudyPaths for showcase
$studyPaths = $pdo->query("
    SELECT sp.*, count(spb.book_id) as book_count
    FROM study_paths sp
    LEFT JOIN study_path_books spb ON spb.study_path_id = sp.id
    WHERE sp.is_published = 1
    GROUP BY sp.id
    LIMIT 3
")->fetchAll();

$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> — <?= APP_TAGLINE ?></title>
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
        .hero-section {
            background: var(--bg-hero);
            color: #ffffff;
            padding: 4.5rem 0 5rem;
            border-bottom: 1px solid rgba(148, 163, 184, 0.16);
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.35rem 0.9rem;
            background: rgba(20, 184, 166, 0.16);
            border: 1px solid rgba(45, 212, 191, 0.38);
            border-radius: var(--radius-full);
            color: #5eead4;
            font-size: 0.8125rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
        }
        .hero-title {
            font-size: clamp(2.1rem, 4.2vw, 3.25rem);
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -0.03em;
            color: #ffffff;
            margin-bottom: 1.15rem;
        }
        .hero-subtitle {
            font-size: 1.08rem;
            color: #cbd5e1;
            max-width: 640px;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        .search-bar-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 0.6rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            max-width: 780px;
        }
        .search-bar-input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 0.95rem;
            background: transparent;
            color: var(--text-main);
        }
        .search-bar-input::placeholder {
            color: var(--text-subtle);
        }
        .search-bar-select {
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 0.55rem 0.75rem;
            font-size: 0.875rem;
            outline: none;
            background: var(--bg-surface);
            color: var(--text-main);
            max-width: 240px;
        }
        .stat-banner {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 1.75rem 2rem;
            margin-top: -2.75rem;
            position: relative;
            z-index: 10;
            box-shadow: var(--shadow-lg);
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1.5rem;
            text-align: center;
        }
        .stat-banner-val {
            font-size: 1.95rem;
            font-weight: 800;
            font-family: var(--font-display);
        }
        .stat-banner-lbl {
            font-size: 0.78rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
            margin-top: 0.2rem;
        }
        .book-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
        }
        .book-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--accent-border);
        }
        .book-cover-header {
            min-height: 150px;
            background: var(--bg-hero);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 1.15rem 1.25rem;
            color: #ffffff;
        }
        .book-content {
            padding: 1.25rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 1rem;
        }
        .reading-preview-card {
            background: var(--bg-hero);
            color: #ffffff;
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: var(--radius-lg);
            padding: 2rem;
        }
        .seat-chip {
            border-radius: var(--radius-sm);
            padding: 0.7rem 0.5rem;
            text-align: center;
        }
        .seat-chip-open {
            background: rgba(20, 184, 166, 0.16);
            border: 1px solid #2dd4bf;
            color: #99f6e4;
        }
        .seat-chip-booked {
            background: rgba(59, 130, 246, 0.18);
            border: 1px solid #60a5fa;
            color: #bfdbfe;
        }
        .public-footer {
            background: var(--bg-sidebar);
            color: #94a3b8;
            padding: 3rem 0 2rem;
            border-top: 1px solid var(--border-color);
            margin-top: auto;
        }
        @media (max-width: 768px) {
            .stat-banner { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .search-bar-card { flex-direction: column; align-items: stretch; }
            .search-bar-select { max-width: 100%; }
        }
    </style>
</head>
<body>

<?= render_flashes() ?>

<!-- Navigation -->
<nav class="public-nav">
    <div class="container nav-container">
        <a href="/index.php" class="brand-logo">
            <i data-lucide="book-open" style="color: var(--accent); width: 26px; height: 26px;"></i>
            <span>LIBRIX</span>
            <span class="brand-badge">2.0</span>
        </a>

        <ul class="nav-links">
            <li><a href="#catalog" class="nav-link">Browse Books</a></li>
            <li><a href="#studypath" class="nav-link">Learning Paths</a></li>
            <li><a href="#reading-room" class="nav-link">Reading Room</a></li>
            <li><a href="#features" class="nav-link">Features</a></li>
        </ul>

        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" class="theme-toggle-btn" data-theme-toggle>
                <i data-lucide="sun" data-theme-icon></i>
                <span data-theme-text>Light Mode</span>
            </button>
            <?php if (Auth::check()): ?>
                <a href="/<?= e($user['role']) ?>/index.php" class="btn btn-primary btn-sm">
                    <i data-lucide="layout-dashboard"></i> My Dashboard
                </a>
                <a href="/auth/logout.php" class="btn btn-outline btn-sm">Sign Out</a>
            <?php else: ?>
                <a href="/auth/login.php" class="btn btn-outline btn-sm">Sign In</a>
                <a href="/auth/register.php" class="btn btn-accent btn-sm">Student Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<header class="hero-section">
    <div class="container">
        <div class="hero-badge">
            <i data-lucide="sparkles" style="width: 14px; height: 14px;"></i>
            <span>Smart Academic Library Platform</span>
        </div>
        <h1 class="hero-title">Beyond Books.<br><span style="color: #2dd4bf;">Smarter Learning.</span></h1>
        <p class="hero-subtitle">
            Search library books in seconds, follow step-by-step subject roadmaps, check out copies with QR codes, and reserve quiet reading-room seats.
        </p>

        <!-- Search Form -->
        <form method="GET" action="#catalog" class="search-bar-card">
            <div style="flex: 1; display: flex; align-items: center; gap: 0.6rem; padding: 0.35rem 0.65rem;">
                <i data-lucide="search" style="color: var(--text-muted); width: 18px; height: 18px; flex-shrink: 0;"></i>
                <input type="text" name="q" class="search-bar-input" placeholder="Search by book title, author name, or ISBN..." value="<?= e($searchQuery) ?>">
            </div>
            <select name="cat" class="search-bar-select" aria-label="Filter by category">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $selectedCategory === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-accent">
                Search Books
            </button>
        </form>
    </div>
</header>

<main class="container">
    <!-- Stat Banner -->
    <section class="stat-banner" aria-label="Library statistics">
        <div>
            <div class="stat-banner-val" style="color: var(--primary);"><?= $totalBooks ?></div>
            <div class="stat-banner-lbl">Book Titles</div>
        </div>
        <div>
            <div class="stat-banner-val" style="color: var(--accent);"><?= $totalCopies ?></div>
            <div class="stat-banner-lbl">Physical Copies</div>
        </div>
        <div>
            <div class="stat-banner-val" style="color: var(--warning);"><?= $totalStudyPaths ?></div>
            <div class="stat-banner-lbl">Learning Paths</div>
        </div>
        <div>
            <div class="stat-banner-val" style="color: var(--secondary);"><?= $activeStudents ?></div>
            <div class="stat-banner-lbl">Registered Students</div>
        </div>
    </section>

    <!-- Catalog Section -->
    <section id="catalog" style="padding: 4.25rem 0 3rem;">
        <div class="flex justify-between items-center flex-wrap gap-3" style="margin-bottom: 1.75rem;">
            <div>
                <span style="font-size: 0.78rem; font-weight: 700; color: var(--accent); text-transform: uppercase; letter-spacing: 0.06em;">Library Catalog</span>
                <h2 style="font-size: 1.75rem; margin-top: 0.25rem;">Available Books &amp; Copies</h2>
            </div>
            <?php if (!empty($searchQuery) || $selectedCategory > 0): ?>
                <a href="/index.php#catalog" class="btn btn-outline btn-sm">Clear Filter</a>
            <?php endif; ?>
        </div>

        <?php if (empty($books)): ?>
            <div class="card empty-state">
                <div class="empty-state-icon"><i data-lucide="book-x"></i></div>
                <h4>No books match your search</h4>
                <p>Try a different keyword or select "All Categories" to view the full catalog.</p>
                <a href="/index.php#catalog" class="btn btn-outline btn-sm">Show All Books</a>
            </div>
        <?php else: ?>
            <div class="grid-auto-cards">
                <?php foreach ($books as $bk): ?>
                    <div class="book-card">
                        <div class="book-cover-header">
                            <div class="flex justify-between items-center gap-2">
                                <span class="badge badge-teal"><?= e($bk['category_name']) ?></span>
                            </div>
                            <div style="margin-top: 1rem;">
                                <div style="font-size: 0.72rem; color: #94a3b8; font-weight: 600;">ISBN: <?= e($bk['isbn']) ?></div>
                                <h3 style="color: #ffffff; font-size: 1.1rem; margin-top: 0.25rem; line-height: 1.3;"><?= e($bk['title']) ?></h3>
                            </div>
                        </div>
                        <div class="book-content">
                            <div>
                                <p style="font-size: 0.84rem; font-weight: 600; color: var(--text-heading); margin-bottom: 0.45rem;">
                                    By <?= e($bk['authors'] ?: 'Academic Faculty') ?>
                                </p>
                                <p style="font-size: 0.82rem; color: var(--text-muted); line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?= e($bk['description'] ?? 'Academic textbook and reference guide.') ?>
                                </p>
                            </div>

                            <div style="border-top: 1px solid var(--border-color); padding-top: 0.85rem;" class="flex justify-between items-center gap-2">
                                <div>
                                    <?php if ($bk['available_copies'] > 0): ?>
                                        <span class="badge badge-available">
                                            <i data-lucide="check" style="width: 12px; height: 12px;"></i> <?= $bk['available_copies'] ?> / <?= $bk['total_copies'] ?> Available
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-overdue">
                                            <i data-lucide="clock" style="width: 12px; height: 12px;"></i> All Checked Out
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <a href="<?= Auth::check() ? '/student/catalog.php?book=' . $bk['id'] : '/auth/login.php' ?>" class="btn btn-outline btn-sm">
                                    <?= Auth::check() ? 'Open' : 'Sign In' ?>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Smart StudyPath Showcase -->
    <section id="studypath" style="padding: 3.5rem 0; border-top: 1px solid var(--border-color);">
        <div style="max-width: 650px; margin-bottom: 2rem;">
            <span style="font-size: 0.78rem; font-weight: 700; color: var(--accent); text-transform: uppercase; letter-spacing: 0.06em;">Guided Reading</span>
            <h2 style="font-size: 1.85rem; margin-top: 0.25rem;">Smart StudyPath Roadmaps</h2>
            <p style="margin-top: 0.5rem;">
                Follow curated book lists organized from Beginner to Advanced, complete with shelf locations and reading progress tracking.
            </p>
        </div>

        <div class="grid-auto-cards">
            <?php foreach ($studyPaths as $path): ?>
                <div class="card" style="border-top: 3px solid var(--accent); display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap" style="margin-bottom: 0.75rem;">
                            <span class="badge badge-info"><?= e($path['domain']) ?></span>
                            <span class="badge badge-neutral"><?= $path['book_count'] ?> Books</span>
                        </div>
                        <h3 style="font-size: 1.2rem; margin-bottom: 0.5rem;"><?= e($path['title']) ?></h3>
                        <p style="font-size: 0.875rem; margin-bottom: 1.25rem;"><?= e($path['description']) ?></p>
                    </div>
                    <a href="<?= Auth::check() ? '/student/studypath.php' : '/auth/login.php' ?>" class="btn btn-outline btn-sm" style="width: 100%;">
                        View Learning Path &rarr;
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Smart Reading Room Highlight -->
    <section id="reading-room" style="padding: 3.5rem 0; border-top: 1px solid var(--border-color);">
        <div class="grid-2" style="align-items: center;">
            <div>
                <span style="font-size: 0.78rem; font-weight: 700; color: var(--accent); text-transform: uppercase; letter-spacing: 0.06em;">Study Spaces</span>
                <h2 style="font-size: 1.85rem; margin-top: 0.25rem;">Book a Reading Room Seat</h2>
                <p style="margin: 0.9rem 0 1.4rem; line-height: 1.6;">
                    Check open seats across Quiet, Collaborative, and Research zones and reserve your study time slot without double-booking conflicts.
                </p>
                <ul style="list-style: none; display: flex; flex-direction: column; gap: 0.65rem; margin-bottom: 1.75rem;">
                    <li class="flex items-center gap-2" style="font-size: 0.92rem;">
                        <i data-lucide="check-circle" style="color: var(--success); width: 18px; height: 18px;"></i> Live seat availability by date and time slot
                    </li>
                    <li class="flex items-center gap-2" style="font-size: 0.92rem;">
                        <i data-lucide="check-circle" style="color: var(--success); width: 18px; height: 18px;"></i> Automatic conflict prevention
                    </li>
                    <li class="flex items-center gap-2" style="font-size: 0.92rem;">
                        <i data-lucide="check-circle" style="color: var(--success); width: 18px; height: 18px;"></i> Quiet, Collaborative, and Research workstations
                    </li>
                </ul>
                <a href="<?= Auth::check() ? '/student/reading-room.php' : '/auth/login.php' ?>" class="btn btn-primary">
                    Reserve a Study Seat
                </a>
            </div>
            <div class="reading-preview-card">
                <h4 style="color: #ffffff; font-size: 1.15rem; margin-bottom: 1rem;">Reading Room Zones</h4>
                <div class="grid-4" style="gap: 0.75rem; margin-bottom: 1.25rem;">
                    <div class="seat-chip seat-chip-booked">
                        <div style="font-weight: 700;">A-01</div>
                        <span style="font-size: 0.7rem;">Reserved</span>
                    </div>
                    <div class="seat-chip seat-chip-open">
                        <div style="font-weight: 700;">A-02</div>
                        <span style="font-size: 0.7rem;">Open</span>
                    </div>
                    <div class="seat-chip seat-chip-open">
                        <div style="font-weight: 700;">A-03</div>
                        <span style="font-size: 0.7rem;">Open</span>
                    </div>
                    <div class="seat-chip seat-chip-open">
                        <div style="font-weight: 700;">B-01</div>
                        <span style="font-size: 0.7rem;">Open</span>
                    </div>
                </div>
                <p style="font-size: 0.82rem; color: #cbd5e1;">
                    Includes Quiet Zone, Collaborative Zone, and Research Hub desks with power outlets and wired LAN options.
                </p>
            </div>
        </div>
    </section>

    <!-- Platform Highlights -->
    <section id="features" style="padding: 3.5rem 0 5rem; border-top: 1px solid var(--border-color);">
        <div style="text-align: center; max-width: 620px; margin: 0 auto 2.5rem;">
            <span style="font-size: 0.78rem; font-weight: 700; color: var(--accent); text-transform: uppercase; letter-spacing: 0.06em;">Platform Tools</span>
            <h2 style="font-size: 1.85rem; margin-top: 0.25rem;">Built for Students, Librarians &amp; Admins</h2>
        </div>

        <div class="grid-3" style="gap: 1.5rem;">
            <div class="card">
                <div class="stat-icon stat-icon-teal" style="margin-bottom: 1rem;"><i data-lucide="qr-code"></i></div>
                <h3 style="font-size: 1.1rem; margin-bottom: 0.45rem;">QR Issue &amp; Return</h3>
                <p style="font-size: 0.875rem;">Scan student QR cards and physical copy barcodes for fast, error-free checkout and check-in.</p>
            </div>
            <div class="card">
                <div class="stat-icon stat-icon-indigo" style="margin-bottom: 1rem;"><i data-lucide="trending-up"></i></div>
                <h3 style="font-size: 1.1rem; margin-bottom: 0.45rem;">Popular Books &amp; Demand</h3>
                <p style="font-size: 0.875rem;">Track borrowing demand, waitlists, and search queries to guide new book purchases.</p>
            </div>
            <div class="card">
                <div class="stat-icon stat-icon-primary" style="margin-bottom: 1rem;"><i data-lucide="shield-check"></i></div>
                <h3 style="font-size: 1.1rem; margin-bottom: 0.45rem;">Role-Based Portals</h3>
                <p style="font-size: 0.875rem;">Dedicated dashboards and permissions for Administrators, Librarians, and Students.</p>
            </div>
        </div>
    </section>
</main>

<footer class="public-footer">
    <div class="container flex justify-between items-center flex-wrap gap-4">
        <div>
            <div class="brand-logo" style="color: #ffffff; margin-bottom: 0.35rem;">
                <i data-lucide="book-open" style="color: #2dd4bf;"></i>
                <span>LIBRIX</span>
            </div>
            <p style="font-size: 0.85rem; color: #94a3b8;"><?= APP_TAGLINE ?></p>
        </div>
        <div style="font-size: 0.8125rem; color: #94a3b8;">
            &copy; <?= date('Y') ?> <?= APP_NAME ?> Platform &bull; PHP 8.2 &amp; MySQL 8.0
        </div>
    </div>
</footer>

<script src="/assets/js/app.js"></script>
<script>lucide.createIcons();</script>
</body>
</html>
