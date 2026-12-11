# LIBRIX — Complete Project Analysis & Technical Documentation

> **Document Scope:** Static and runtime inspection of the existing LIBRIX codebase (`e:\library_system`) and local MySQL `Library` database schema. No application source files or database records were altered during this inspection.

---

## Quick Reference

| Attribute | Verified Value |
| :--- | :--- |
| **Project Name** | **LIBRIX** — Smart Library & Learning Platform (*"Beyond Books. Smarter Learning."*, Version `2.0.0`) |
| **Application Purpose** | A role-based academic library management and guided learning platform providing catalog discovery, physical copy circulation (QR/barcode and manual), overdue fine management, reading-room seat reservations, demand intelligence, and structured study roadmaps. |
| **Technology Stack** | Core PHP `8.2+` (no framework), MySQL `8.0` via PHP PDO, HTML5, CSS3, Vanilla JavaScript, Chart.js, Lucide Icons, Google Fonts (`Inter`, `Manrope`), `QRCode.js`, `html5-qrcode` |
| **Available User Roles** | `admin`, `librarian`, `student` (plus unauthenticated Public Portal access) |
| **Login Page URL** | `http://localhost:8000/auth/login.php` (`/auth/login.php`) |
| **Verified Admin Login ID** | `admin@librix.edu` *(Seeded test/demo account in `database/seed.sql`)* |
| **Verified Admin Password** | `Admin@123` *(Seeded test/demo password documented in `database/seed.sql`, `README.md`, and `auth/login.php` quick-fill; no separate production accounts exist)* |
| **Database Name** | `Library` (MySQL `8.0`, configured in `config/database.php`) |
| **Main Application Modules** | Public Landing & Search (`index.php`), Authentication (`auth/`), Admin Suite (`admin/`), Librarian Desk (`librarian/`), Student Learning Portal (`student/`), JSON AJAX APIs (`api/`) |
| **Project Completion Status** | **Core MVP Functional with Partial Modules & Known Bugs** — Authentication, role dashboards, catalog CRUD (create/read), QR & manual circulation, fines settlement, StudyPath progress, seat reservations, and demand analytics are implemented; Digital Library file serving/uploads, book/user editing, reservation auto-fulfillment, reading lists, book reviews, and mobile sidebar toggle are incomplete or buggy (see Section 10). |

---

## 1. Project Overview

### Application Name
**LIBRIX** (`APP_NAME` in `config/app.php`), accompanied by the tagline **"Beyond Books. Smarter Learning."** (`APP_TAGLINE`) and version **`2.0.0`** (`APP_VERSION`).

### Purpose of the Application
LIBRIX digitizes and streamlines college/academic library operations by unifying physical inventory tracking, circulation workflows, student study-space booking, and guided subject reading roadmaps into a multi-role web portal.

### What Problem Does It Solve?
Traditional academic libraries often track only total book counts, rely on manual paper/desktop circulation logs, offer no visibility into reading-room desk availability, and leave students unsure which books to read next for a subject. LIBRIX addresses these gaps by:
1. Tracking **every physical copy** individually (`book_copies` with unique barcodes, QR tokens, rack numbers, and shelf numbers) rather than only aggregate counts.
2. Providing a **two-step QR scan workflow** (`librarian/qr-scanner.php` + `api/qr-circulation.php`) alongside a manual fallback (`librarian/issue-return.php`) to automate issue/return validation, quota enforcement, and overdue fine calculation.
3. Structuring library titles into **Smart StudyPaths** (`student/studypath.php`) ordered from *Beginner* to *Advanced* with real-time shelf locations and progress bars.
4. Offering a **Smart Reading Room** (`student/reading-room.php` + `librarian/seats.php`) to prevent seat double-bookings across time windows.
5. Computing **Book Demand Intelligence** (`admin/demand.php`) from real loan, reservation, and search-log records to guide procurement decisions.

### Target Users
- **Library Administrators (`admin`)**: Institutional heads/managers overseeing staff, policies, categories, reading-room layout, demand analytics, and security audit trails.
- **Librarians (`librarian`)**: Front-desk staff managing bibliographic records, physical copies, QR/manual book checkouts and returns, waiting lists, fine payments, seat check-ins, and circulation reports.
- **Students (`student`)**: Enrolled scholars searching the catalog, borrowing/renewing books, following StudyPaths, generating digital QR ID cards, reserving reading-room seats, and browsing digital courseware.
- **Public Visitors (unauthenticated)**: Prospective or guest users browsing the landing page (`index.php`), searching available titles, and registering as students (`auth/register.php`).

### How the Complete Application Works
1. **Public Entry (`index.php`)**: Displays live database counters (master titles, tracked copies, StudyPaths, registered scholars), searchable book cards, StudyPath previews, and links to Sign In / Register.
2. **Authentication (`auth/login.php`, `auth/register.php`, `includes/auth.php`)**: Users sign in via institutional email and password. Sessions store `user_id`, `user_role`, `user_name`, and `user_email`, and `Auth::requireRole()` routes or restricts access per role.
3. **Role Dashboards**:
   - **Admin (`/admin/index.php`)** renders Chart.js category bar charts, circulation streams, audit logs, and links to governance tools.
   - **Librarian (`/librarian/index.php`)** displays operational counts, today's transactions, waiting queues, and launches the QR scanner or manual circulation desk.
   - **Student (`/student/index.php`)** displays borrowing quota, unpaid fines, StudyPath progress, active loans, catalog recommendations, and in-app alerts.
4. **Database Persistence (`config/database.php`)**: Every page and API communicates with the MySQL `Library` database through a singleton `PDO` connection (`Database::getConnection()`), using prepared statements and `beginTransaction()` / `commit()` / `rollBack()` for multi-step operations.

### What Makes This Application Useful
- **Copy-level physical accountability** (rack/shelf/condition/QR per physical copy).
- **Atomic transactional circulation** (`SELECT ... FOR UPDATE` locks prevent issuing the same physical copy twice or double-booking a reading-room seat).
- **Built-in audit trail (`activity_logs`)** and **in-app notifications (`notifications`)** triggered across circulation, reservations, policies, and StudyPath actions.

---

## 2. Complete Feature List (Module-Wise)

### Module A: Public Portal (`index.php`)
| Feature Name | Purpose | How It Works | Accessible By | Location | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Landing Page & Live Stats Banner** | Showcase library metrics and USP modules | Queries counts from `books`, `book_copies`, `users`, and `study_paths`. | All (Public & Logged-in) | `index.php` | **Fully Implemented** *(Note: Reading-room preview card lines 401–417 displays static sample seat boxes `A-01`..`B-01`)* |
| **Public Catalog Search & Filter** | Search titles, ISBNs, authors by category | `GET` form (`q`, `cat`) runs `LIKE` queries and logs non-empty queries to `catalog_searches`. | All | `index.php` | **Fully Implemented** |

### Module B: Authentication & User Onboarding (`auth/`, `includes/auth.php`)
| Feature Name | Purpose | How It Works | Accessible By | Location | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Email/Password Login** | Authenticate users and start role session | Validates CSRF, verifies bcrypt hash via `password_verify()`, checks `status = 'active'`, regenerates session ID, logs login, redirects by role. | Guests | `auth/login.php`, `includes/auth.php` | **Fully Implemented** |
| **Quick Demo Account Autofill** | Speed up local testing | JavaScript `fillDemo(email, pass)` populates the login inputs for Admin, Librarian, or Student. | Guests | `auth/login.php` | **Fully Implemented** |
| **Student Self-Registration** | Allow students to create accounts | Validates CSRF, email format, password match (`>= 6` chars), uniqueness; inserts into `users` & `students` with generated `user_code`, `admission_no`, `qr_token`; creates welcome notification and audit log. | Guests | `auth/register.php` | **Partially Implemented** *(Hardcodes `max_borrow_limit = 4` instead of reading `library_settings`; random `user_code`/`admission_no` has no collision retry)* |
| **Logout** | End user session safely | Logs logout in `activity_logs`, clears `$_SESSION`, expires session cookie, destroys session, redirects to login. | Authenticated users | `auth/logout.php`, `includes/auth.php` | **Fully Implemented** |

### Module C: Administrator Suite (`admin/`)
| Feature Name | Purpose | How It Works | Accessible By | Location | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Executive Overview Dashboard** | View system-wide KPIs and inventory charts | Aggregates counts/sums from `books`, `book_copies`, `users`, `loans`, `payments`, `fines`; renders a Chart.js bar chart of books per category plus recent loans and audit logs. | `admin` | `admin/index.php` | **Fully Implemented** *(Queries `$loanBreakdown` on lines 38–42 but does not render it in the UI)* |
| **User Directory & Staff Creation** | View all accounts, create librarians, suspend/activate users | Lists `users` joined with `students` and `librarians`; `add_staff` inserts into `users` + `librarians`; `toggle_status` flips `active`/`suspended`. | `admin` | `admin/users.php` | **Partially Implemented** *(No edit user, delete user, or password reset UI; no duplicate-email check before insert so DB error shows raw SQL exception message)* |
| **Category Oversight** | View and create book categories | Lists `book_categories` with title/copy sums; `add_category` creates slug and inserts category. | `admin` | `admin/inventory.php` | **Fully Implemented** *(Create & Read only; no edit/delete category)* |
| **USP 4: Book Demand Intelligence** | Identify high-demand or idle inventory for purchasing | Computes `demand_score` from pending reservations (`*3.0`), loans (`*1.5`), search hits (`*0.8`), minus available copies (`*1.2`); generates `critical`/`warning`/`advisory`/`underutilized` action cards and displays search trends. | `admin` | `admin/demand.php` | **Partially Implemented** *(Search hit matching uses `SUBSTRING_INDEX(b.title, ' ', 2)`, which misses keywords later in titles like `"Introduction to Algorithms"`)* |
| **Reading Room Configuration** | Manage study desks and amenities | Lists `reading_room_seats`; `add_seat` inserts seat with zone, power, and LAN flags; `toggle_status` toggles `is_active`. | `admin` | `admin/reading-room.php` | **Fully Implemented** *(Create, list, toggle active; no edit/delete)* |
| **Library Policies & Fine Rules** | Configure system circulation & fine settings | Reads/upserts 5 keys (`max_borrow_limit_student`, `default_loan_days`, `daily_fine_rate`, `max_renewals_allowed`, `reservation_expiry_hours`) into `library_settings`. | `admin` | `admin/policies.php` | **Partially Implemented** *(Only `daily_fine_rate` is actually read by circulation code; loan days, max borrow limit, max renewals, and reservation expiry hours remain hardcoded elsewhere)* |
| **System Audit & Activity Trail** | Inspect security and operational events | Displays up to 50 recent rows from `activity_logs` with module dropdown filter. | `admin` | `admin/audit.php` | **Fully Implemented** |

### Module D: Librarian Operations (`librarian/` & `api/qr-circulation.php`)
| Feature Name | Purpose | How It Works | Accessible By | Location | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Librarian Operations Desk** | Daily circulation summary & quick links | Displays active issues, overdue count, pending holds, copy totals, today's transactions, and top 5 waiting reservations. | `librarian`, `admin` | `librarian/index.php` | **Fully Implemented** *(Line 102 displays raw LaTeX string `$\to$` in plain HTML)* |
| **USP 2: QR Smart Circulation Scanner** | Fast 2-step QR/barcode checkout & check-in | Uses `html5-qrcode` camera or manual input / 1-click demo buttons; calls `api/qr-circulation.php` (`scan_student`, `scan_copy`, `issue_book`, `return_book`) using `FOR UPDATE` row locks. | `librarian`, `admin` | `librarian/qr-scanner.php`, `api/qr-circulation.php` | **Fully Implemented** *(Note: Camera requires browser webcam/HTTPS or localhost permissions; manual input and demo buttons work without camera)* |
| **Manual Circulation Desk** | Fallback issue & return without QR scanner | Dropdown selection of student & available copy for issue (`manual_issue`); active loans table with Check-in button (`manual_return`) calculating overdue fines. | `librarian`, `admin` | `librarian/issue-return.php` | **Fully Implemented** |
| **Books & Physical Copies Manager** | Add titles and individual physical copies | Lists master titles, inspects copies (`?inspect=<id>`), creates book + primary author + N auto-barcoded `book_copies` (`add_book`), or adds a single copy (`add_copy`). | `librarian`, `admin` | `librarian/books.php` | **Partially Implemented** *(No edit book, delete book, edit copy rack/condition/status, or mark lost/damaged UI)* |
| **Reservation Waiting Queues** | Monitor and cancel book holds | Lists `reservations` ordered by status/date with queue position; allows cancelling pending reservations (`cancel_res`). | `librarian`, `admin` | `librarian/reservations.php` | **Partially Implemented** *(No UI button to fulfill/mark `ready_for_pickup`, and book return does not auto-assign returned copies to the queue)* |
| **Overdue Fines & Cashier Desk** | Collect fine payments and issue receipts | Lists `unpaid` fines; `pay_fine` inserts into `payments` (`cash`/`card`/`online`), marks fine `paid`, notifies student, logs activity; lists recent receipts. | `librarian`, `admin` | `librarian/fines.php` | **Fully Implemented** *(Note: `payments.payment_method` ENUM includes `upi`, though UI only offers `cash`, `card`, `online`; no `waive` fine UI)* |
| **Reading Room Live Monitor** | Check in reserved students at workstations | Displays active seat count, today's bookings, checked-in count; `check_in` sets `status = 'checked_in'` and `check_in_time = NOW()`. | `librarian`, `admin` | `librarian/seats.php` | **Partially Implemented** *(No check-out/complete or expire-no-show actions)* |
| **Circulation Reports & Export** | View and print complete loan ledger | Aggregates lifetime loans, active, overdue, and collected fines; renders full `loans` ledger with `window.print()` button. | `librarian`, `admin` | `librarian/reports.php` | **Fully Implemented** *(Print-to-PDF/printer only; no CSV/Excel download)* |

### Module E: Student Learning Portal (`student/` & `api/`)
| Feature Name | Purpose | How It Works | Accessible By | Location | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Student Learning Hub** | Personal overview of loans, StudyPath, fines, alerts | Shows admission/quota summary, active StudyPath progress bar, account standing, active loans table, 3 unborrowed recommendations, and 4 recent notifications. | `student` | `student/index.php` | **Partially Implemented (Buggy StudyPath Query)** *(Cartesian JOIN in lines 40–50 inflates `total_steps` by number of `reading_progress` rows; notifications cannot be marked read)* |
| **Explore Catalog & Waitlist** | Search catalog and reserve unavailable books | Searches title/ISBN/author and filters by category; logs search to `catalog_searches`; shows `Borrow via QR` if available or `Join Waitlist` (`reserve_book`) if all copies are out. | `student` | `student/catalog.php` | **Partially Implemented** *(Links to `?book=<id>` from other pages do not open a detail view; no shelf locations displayed on catalog cards)* |
| **USP 1: Smart StudyPath** | Follow leveled reading roadmaps | Displays published `study_paths`, groups books into `beginner`/`intermediate`/`advanced` with key topics, shelf location, and availability; buttons update `reading_progress` via `api/studypath-api.php`. | `student` | `student/studypath.php`, `api/studypath-api.php` | **Fully Implemented** *(Roadmaps are curated in DB; no admin/librarian UI to create/edit StudyPaths)* |
| **USP 2: Digital QR Library Card** | Present scannable student ID card | Renders student metadata + client-side QR code (`QRCode.js`) encoding `students.qr_token` and provides Print button. | `student` | `student/card.php` | **Fully Implemented** *(Quota query counts only `status = 'active'` and omits `'overdue'` loans)* |
| **USP 3: Smart Reading Room Booking** | Book study desks across zones & time slots | Calls `api/seat-booking.php` (`get_seat_map`) for date + slot; renders color-coded desks; `reserve_seat` books with `FOR UPDATE` conflict checks; `cancel_reservation` cancels pass. | `student` | `student/reading-room.php`, `api/seat-booking.php` | **Fully Implemented** *(Confirmed bookings do not auto-expire if abandoned)* |
| **My Loans & Borrowing History** | Manage active loans, renew books, view history/fines | Lists active/overdue loans with `Renew (+14 Days)` (`renew_loan`, checks `renew_count < max_renews` and `queue_count == 0`), past returned loans, and fines. | `student` | `student/my-books.php` | **Fully Implemented** |
| **Digital Library** | Access digital academic PDFs | Lists `digital_resources`; clicking `Read / Download` increments `download_count`, logs activity, and shows a flash toast. | `student` | `student/digital-library.php` | **Partially Implemented / Not Working for Actual Files** *(No physical PDF files exist in `assets/` and no file download stream is sent; only increments counter and redirects back)* |

### Database-Only / Unimplemented Features (Present in `database/schema.sql`, Missing in PHP)
- **Personal Reading Lists** (`reading_lists`, `reading_list_items`): No PHP screens or endpoints exist.
- **Book Reviews & Ratings** (`book_reviews`): No PHP screens or endpoints exist.
- **Admin/Librarian Digital Resource Upload**: No upload form or file handler exists.
- **Email Notifications**: No mailer / SMTP integration exists; only in-app `notifications` rows are created.

---

## 3. User Roles and Permissions

Only **three** authenticated roles exist in the database `users.role` ENUM (`'admin'`, `'librarian'`, `'student'`) and in `includes/auth.php` / `includes/sidebar.php`, plus unauthenticated **Public / Guest** access. (Roles such as *Super Admin*, *Manager*, *Employee*, *Customer*, or *Viewer* do **not** exist in this project.)

### 1. Administrator (`admin`)
- **Access**: All `/admin/*` pages, all `/librarian/*` pages (since every librarian page calls `Auth::requireRole(['librarian', 'admin'])`), `/api/qr-circulation.php`, `/api/seat-booking.php`, and `/index.php`.
- **Operations**: View system analytics, create librarian accounts, suspend/activate non-self users, create book categories, inspect demand intelligence, add/toggle reading-room seats, update `library_settings` policies, filter/view `activity_logs`, plus all librarian circulation and book inventory operations.
- **Data View**: All users (`users`, `students`, `librarians`), all catalog/copy/loan/reservation/fine/payment/seat/search/audit records.
- **Create / Update / Delete**:
  - *Create*: Librarian accounts, book categories, reading-room seats, books, physical copies, loans, payments.
  - *Update*: User active/suspended status, seat active status, library policy settings, loan return status, fine payment status, seat reservation status.
  - *Delete*: **No hard-delete UI exists** in any screen (only status updates/cancellations).
- **Restrictions**: Blocked from `/student/*` pages and `/api/studypath-api.php` (`Auth::requireRole('student')` redirects admins back to `/admin/index.php`). Cannot suspend or activate their own account (`admin/users.php` line 53).

### 2. Librarian (`librarian`)
- **Access**: All `/librarian/*` pages, `/api/qr-circulation.php`, `/api/seat-booking.php`, and `/index.php`.
- **Operations**: Issue and return books (via QR scanner or manual desk), add books and physical copies, inspect copy barcodes/QR tokens, cancel book reservations, settle unpaid fines (recording `payments`), check students into reading-room seats, and print circulation reports.
- **Data View**: Active students, books, physical copies, loans, reservations, unpaid/paid fines, today's seat reservations.
- **Create / Update / Delete**:
  - *Create*: Books, primary authors, physical copies, loans, fines (automatically on overdue return), payment receipts, notifications, audit logs.
  - *Update*: Copy status (`available`/`issued`), book `available_copies`/`total_copies`, loan status (`returned`), fine status (`paid`), seat reservation status (`checked_in`/`cancelled`), reservation status (`cancelled`).
  - *Delete*: **None**.
- **Restrictions**: Blocked from all `/admin/*` pages (`Auth::requireRole('admin')` redirects librarians to `/librarian/index.php`) and all `/student/*` pages and `/api/studypath-api.php`.

### 3. Student (`student`)
- **Access**: All `/student/*` pages, `/api/seat-booking.php`, `/api/studypath-api.php`, and `/index.php`.
- **Operations**: Search catalog, place book waitlist reservations, view/print digital QR library card, update StudyPath reading progress (`reading`/`completed`), reserve/cancel reading-room seats, renew eligible active loans (+14 days), and trigger digital resource read/download counter.
- **Data View**: Own profile/QR token, own loans, own fines, own StudyPath progress, own in-app notifications, own active seat bookings, public catalog, StudyPaths, active reading-room seat availability (anonymized as Open/Booked/Your Pass), and digital resource metadata.
- **Create / Update / Delete**:
  - *Create*: Self-registration account (`auth/register.php`), book waitlist reservations, `reading_progress` records, `seat_reservations`, `catalog_searches`, `notifications`, `activity_logs`.
  - *Update*: Own `loans` (`due_date`, `renew_count`, `status`), own `reading_progress`, own `seat_reservations` (`cancelled`), `digital_resources.download_count`.
  - *Delete*: **None**.
- **Restrictions**: Blocked from all `/admin/*`, `/librarian/*`, and `/api/qr-circulation.php`. In `api/seat-booking.php` line 156, students can only cancel reservations where `user_id === Auth::id()`. In `student/my-books.php` line 30, loan renewal is scoped to `WHERE l.id = ? AND l.user_id = ?`.

### 4. Public / Guest (Unauthenticated)
- **Access**: `/index.php`, `/auth/login.php`, `/auth/register.php`.
- **Restrictions**: Redirected to `/auth/login.php` by `Auth::requireAuth()` / `Auth::requireRole()` on all `/admin/*`, `/librarian/*`, `/student/*`, and `/api/*` endpoints.

### Role-Permission Comparison Table

| Capability / Module | Public Guest | Student (`student`) | Librarian (`librarian`) | Admin (`admin`) |
| :--- | :---: | :---: | :---: | :---: |
| View Public Catalog & Search (`index.php`) | Yes | Yes | Yes | Yes |
| Register New Student Account (`auth/register.php`) | Yes | Redirects to hub | Redirects to hub | Redirects to hub |
| Student Hub, Catalog Waitlist, Loan Renewal, QR Card, StudyPath, Seat Booking, Digital Library (`/student/*`) | No | Yes | No | No |
| StudyPath Progress API (`/api/studypath-api.php`) | No | Yes | No | No |
| Reading Room Seat API (`/api/seat-booking.php`) | No | Yes (own cancel only) | Yes (any cancel) | Yes (any cancel) |
| QR Circulation Desk, Manual Issue/Return, Books/Copies CRUD, Fines Cashier, Waitlist, Seat Check-in, Reports (`/librarian/*`) | No | No | Yes | Yes |
| QR Circulation API (`/api/qr-circulation.php`) | No | No | Yes | Yes |
| Admin Dashboard, Users/Staff Management, Category Oversight, Demand Intelligence, Seat Config, Policy Settings, Audit Logs (`/admin/*`) | No | No | No | Yes |

---

## 4. Admin Account and Login Credentials

### Login URL & Mechanism
- **Admin Login Page URL**: `http://localhost:8000/auth/login.php` (`/auth/login.php` — unified login portal for all roles).
- **Admin Login ID**: `admin@librix.edu` (Email address is the sole login identifier).
- **Default Admin Password (Seeded Test/Demo Account)**: `Admin@123`
  - **Source verification**: Explicitly documented in `database/seed.sql` (lines 27–33), `README.md` (line 24), and `auth/login.php` (line 151 quick-demo button `fillDemo('admin@librix.edu', 'Admin@123')`).
  - **Environment distinction**: **All seeded accounts in `database/seed.sql` are test/demo accounts.** No separate production accounts exist in the project or database.

### How the Admin Account Is Created & Stored
- **Creation**: Created via SQL `INSERT` in `database/seed.sql` (line 33). There is **no** web registration or admin creation UI for the `admin` role (`auth/register.php` only inserts `'student'`, and `admin/users.php` only inserts `'librarian'`).
- **Hardcoded vs. Database**: Authentication checks the MySQL database (`users` table), **not** hardcoded credentials in PHP auth logic. However, `auth/login.php` (lines 151–159) contains hardcoded client-side JavaScript quick-fill buttons for the 3 demo accounts (`admin@librix.edu`, `librarian@librix.edu`, `student1@librix.edu`).
- **Storage Location**: Stored in MySQL database `Library`, table `users` (`id = 1`, `user_code = 'ADM-001'`, `name = 'Dr. Alistair Vance'`, `email = 'admin@librix.edu'`, `role = 'admin'`, `status = 'active'`).
- **Password Hashing**: Passwords are stored as 60-character Bcrypt hashes (`$2y$10$...`) in `users.password_hash`, generated via PHP `password_hash(..., PASSWORD_BCRYPT)` and verified via `password_verify()` (`includes/auth.php` line 99).
- **Multiple Admin Accounts**: Currently, **only one** admin account exists in `Library.users` (`id = 1`, `admin@librix.edu`).

### How Admin Authentication Works
1. Admin submits `POST /auth/login.php` with `email`, `password`, and `csrf_token`.
2. `validate_csrf()` compares `$_POST['csrf_token']` against `$_SESSION['csrf_token']` with `hash_equals()`.
3. `Auth::attempt($email, $password)` queries `SELECT * FROM users WHERE email = ? LIMIT 1`.
4. Checks `status` (`suspended` or `inactive` are rejected).
5. Verifies password with `password_verify($password, $user['password_hash'])`.
6. Calls `session_regenerate_id(true)`, sets `$_SESSION['user_id']`, `$_SESSION['user_role']`, `$_SESSION['user_name']`, `$_SESSION['user_email']`, writes a `User Login` entry to `activity_logs`, and redirects to `/admin/index.php`.

### How to Reset or Change the Admin Password
There is **no self-service "Forgot Password" or "Change Password" page** in the codebase. To change the admin password, generate a Bcrypt hash with PHP and update the `Library.users` table via MySQL:
1. Generate a Bcrypt hash in PowerShell using PHP CLI:
   ```powershell
   & "C:\Users\ASUS\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe" -r "echo password_hash('NEW_STRONG_PASSWORD', PASSWORD_BCRYPT);"
   ```
2. Update the record in MySQL (`Library.users`):
   ```sql
   UPDATE Library.users SET password_hash = '<GENERATED_BCRYPT_HASH>' WHERE email = 'admin@librix.edu';
   ```

### Other Seeded Test/Demo Accounts (from `database/seed.sql` & `Library.users`)
| User ID | Role | Full Name | Login Email | Institutional Code | Default Password (Test/Demo) | Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- |
| `1` | `admin` | Dr. Alistair Vance | `admin@librix.edu` | `ADM-001` | `Admin@123` | `active` |
| `2` | `librarian` | Eleanor Bennett | `librarian@librix.edu` | `LIB-001` / `EMP-LIB-01` | `Librarian@123` | `active` |
| `3` | `librarian` | Marcus Wright | `marcus.lib@librix.edu` | `LIB-002` / `EMP-LIB-02` | `Librarian@123` | `active` |
| `4` | `student` | Alex Rivera | `student1@librix.edu` | `STU-2026-001` / `ADM/CS/2026/041` | `Student@123` | `active` |
| `5` | `student` | Sophia Chen | `student2@librix.edu` | `STU-2026-002` / `ADM/IT/2026/112` | `Student@123` | `active` |
| `6` | `student` | Rohan Sharma | `student3@librix.edu` | `STU-2026-003` / `ADM/AI/2026/088` | `Student@123` | `active` |

---

## 5. Database Analysis

### Database Engine & Identity
- **Technology**: MySQL `8.0` (`InnoDB` engine, `utf8mb4` charset, `utf8mb4_unicode_ci` collation) accessed via PHP PDO (`mysqlnd` driver).
- **Database Name**: `Library` (configured in `config/database.php` and `database/schema.sql`; note: `database/schema.sql` uses `Library`, while some initial design docs referenced `librix_db`).
- **Views, Triggers, Stored Procedures/Functions**: Verified directly against `information_schema` and `SHOW FULL TABLES` / `SHOW TRIGGERS`: **0 Views, 0 Triggers, 0 Stored Procedures/Functions**. All business logic runs in PHP.

### Complete Table Inventory (24 Base Tables)

1. **`users`** — Central authentication & identity registry (6 seeded rows)
   - Columns: `id` `INT AI PK`, `user_code` `VARCHAR(50) UNIQUE NOT NULL`, `name` `VARCHAR(120) NOT NULL`, `email` `VARCHAR(120) UNIQUE NOT NULL`, `password_hash` `VARCHAR(255) NOT NULL`, `role` `ENUM('admin','librarian','student') NOT NULL DEFAULT 'student'`, `avatar` `VARCHAR(255)`, `phone` `VARCHAR(25)`, `status` `ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active'`, `created_at` `TIMESTAMP`, `updated_at` `TIMESTAMP`.
   - Indexes: `idx_user_role(role)`, `idx_user_email(email)`.

2. **`students`** — Student academic profile & QR token (3 seeded rows)
   - Columns: `id` `INT AI PK`, `user_id` `INT UNIQUE NOT NULL`, `admission_no` `VARCHAR(50) UNIQUE NOT NULL`, `department` `VARCHAR(100) NOT NULL`, `semester` `INT NOT NULL DEFAULT 1`, `max_borrow_limit` `INT NOT NULL DEFAULT 4`, `qr_token` `VARCHAR(64) UNIQUE NOT NULL`.
   - FK: `fk_student_user` -> `users(id) ON DELETE CASCADE`.

3. **`librarians`** — Staff profile (2 seeded rows)
   - Columns: `id` `INT AI PK`, `user_id` `INT UNIQUE NOT NULL`, `employee_code` `VARCHAR(50) UNIQUE NOT NULL`, `designation` `VARCHAR(100) NOT NULL DEFAULT 'Librarian'`.
   - FK: `fk_librarian_user` -> `users(id) ON DELETE CASCADE`.

4. **`book_categories`** — Book disciplines (6 seeded rows)
   - Columns: `id` `INT AI PK`, `name` `VARCHAR(100) UNIQUE NOT NULL`, `slug` `VARCHAR(100) UNIQUE NOT NULL`, `description` `TEXT`, `icon` `VARCHAR(50) DEFAULT 'book'`, `created_at` `TIMESTAMP`.

5. **`books`** — Master bibliographic titles (10 seeded rows)
   - Columns: `id` `INT AI PK`, `isbn` `VARCHAR(25) UNIQUE NOT NULL`, `title` `VARCHAR(255) NOT NULL`, `subtitle` `VARCHAR(255)`, `category_id` `INT NOT NULL`, `publisher` `VARCHAR(150)`, `publication_year` `INT`, `edition` `VARCHAR(50)`, `language` `VARCHAR(50) DEFAULT 'English'`, `pages` `INT`, `description` `TEXT`, `cover_image` `VARCHAR(255)`, `total_copies` `INT NOT NULL DEFAULT 0`, `available_copies` `INT NOT NULL DEFAULT 0`, `created_at` `TIMESTAMP`, `updated_at` `TIMESTAMP`.
   - FK: `fk_book_category` -> `book_categories(id)`. Indexes: `idx_book_title(title)`, `idx_book_isbn(isbn)`.

6. **`book_authors`** — Multi-author mapping per book (18 seeded rows)
   - Columns: `id` `INT AI PK`, `book_id` `INT NOT NULL`, `author_name` `VARCHAR(150) NOT NULL`, `is_primary` `TINYINT(1) DEFAULT 1`.
   - FK: `fk_author_book` -> `books(id) ON DELETE CASCADE`. Index: `idx_author_name(author_name)`.

7. **`book_copies`** — Individual physical inventory items (33 seeded rows)
   - Columns: `id` `INT AI PK`, `book_id` `INT NOT NULL`, `barcode_copy_id` `VARCHAR(50) UNIQUE NOT NULL`, `rack_no` `VARCHAR(30) NOT NULL`, `shelf_no` `VARCHAR(30) NOT NULL`, `condition_status` `ENUM('new','good','fair','damaged','lost') DEFAULT 'good'`, `status` `ENUM('available','issued','reserved','maintenance','lost') NOT NULL DEFAULT 'available'`, `qr_token` `VARCHAR(64) UNIQUE NOT NULL`, `added_at` `TIMESTAMP`.
   - FK: `fk_copy_book` -> `books(id) ON DELETE CASCADE`. Indexes: `idx_copy_status(status)`, `idx_copy_barcode(barcode_copy_id)`.

8. **`loans`** — Circulation checkout/return ledger (7 seeded rows)
   - Columns: `id` `INT AI PK`, `loan_code` `VARCHAR(50) UNIQUE NOT NULL`, `copy_id` `INT NOT NULL`, `book_id` `INT NOT NULL`, `user_id` `INT NOT NULL`, `issued_by` `INT NOT NULL`, `issue_date` `DATETIME NOT NULL`, `due_date` `DATETIME NOT NULL`, `return_date` `DATETIME`, `returned_to` `INT`, `status` `ENUM('active','returned','overdue','lost') NOT NULL DEFAULT 'active'`, `renew_count` `INT NOT NULL DEFAULT 0`, `max_renews` `INT NOT NULL DEFAULT 2`, `created_at` `TIMESTAMP`, `updated_at` `TIMESTAMP`.
   - FKs: `copy_id -> book_copies(id)`, `book_id -> books(id)`, `user_id -> users(id)`, `issued_by -> users(id)`, `returned_to -> users(id)`. Indexes: `idx_loan_status(status)`, `idx_loan_due(due_date)`.

9. **`reservations`** — Book waitlist requests (2 seeded rows)
   - Columns: `id` `INT AI PK`, `book_id` `INT NOT NULL`, `user_id` `INT NOT NULL`, `reserved_copy_id` `INT`, `reservation_date` `DATETIME NOT NULL`, `queue_position` `INT NOT NULL DEFAULT 1`, `status` `ENUM('pending','ready_for_pickup','fulfilled','cancelled','expired') NOT NULL DEFAULT 'pending'`, `notified_at` `DATETIME`, `pickup_deadline` `DATETIME`, `created_at` `TIMESTAMP`.
   - FKs: `book_id -> books(id)`, `user_id -> users(id)`, `reserved_copy_id -> book_copies(id) ON DELETE SET NULL`. Index: `idx_res_status(status)`.

10. **`fines`** — Overdue penalties (1 row in `seed.sql`, currently 0 or updated in live DB)
    - Columns: `id` `INT AI PK`, `loan_id` `INT UNIQUE NOT NULL`, `user_id` `INT NOT NULL`, `days_overdue` `INT NOT NULL DEFAULT 0`, `amount` `DECIMAL(10,2) NOT NULL DEFAULT 0.00`, `status` `ENUM('unpaid','paid','waived') NOT NULL DEFAULT 'unpaid'`, `created_at` `TIMESTAMP`, `updated_at` `TIMESTAMP`.
    - FKs: `loan_id -> loans(id)`, `user_id -> users(id)`. Index: `idx_fine_status(status)`.

11. **`payments`** — Fine payment receipts (0 rows initially)
    - Columns: `id` `INT AI PK`, `receipt_no` `VARCHAR(50) UNIQUE NOT NULL`, `fine_id` `INT NOT NULL`, `user_id` `INT NOT NULL`, `amount_paid` `DECIMAL(10,2) NOT NULL`, `payment_method` `ENUM('cash','card','online','upi') NOT NULL DEFAULT 'cash'`, `collected_by` `INT NOT NULL`, `payment_date` `DATETIME NOT NULL`.
    - FKs: `fine_id -> fines(id)`, `user_id -> users(id)`, `collected_by -> users(id)`.

12. **`notifications`** — In-app user alert messages (4 seeded rows)
    - Columns: `id` `INT AI PK`, `user_id` `INT NOT NULL`, `title` `VARCHAR(200) NOT NULL`, `message` `TEXT NOT NULL`, `type` `ENUM('due_reminder','overdue','reservation','approval','announcement','general') NOT NULL DEFAULT 'general'`, `is_read` `TINYINT(1) NOT NULL DEFAULT 0`, `link` `VARCHAR(255)`, `created_at` `TIMESTAMP`.
    - FK: `user_id -> users(id) ON DELETE CASCADE`. Index: `idx_notif_unread(user_id, is_read)`.

13. **`reading_lists`** & **`reading_list_items`** — Schema-only custom student lists (0 rows; unused in PHP)
    - `reading_lists`: `id` `PK`, `user_id` `FK -> users(id) ON DELETE CASCADE`, `title` `VARCHAR(150)`, `description` `VARCHAR(255)`, `is_public` `TINYINT(1)`, `created_at`.
    - `reading_list_items`: `id` `PK`, `list_id` `FK -> reading_lists(id) ON DELETE CASCADE`, `book_id` `FK -> books(id) ON DELETE CASCADE`, `added_at`, `UNIQUE uk_list_book(list_id, book_id)`.

14. **`study_paths`**, **`study_path_books`**, **`reading_progress`** — USP 1 Smart StudyPath (3 paths, 9 book steps, 3 progress rows)
    - `study_paths`: `id` `PK`, `title`, `slug` `UNIQUE`, `domain`, `description`, `icon`, `badge_name`, `is_published`, `created_at`.
    - `study_path_books`: `id` `PK`, `study_path_id` `FK -> study_paths(id) ON DELETE CASCADE`, `book_id` `FK -> books(id)`, `level` `ENUM('beginner','intermediate','advanced')`, `step_number`, `key_topics`, `recommended_duration_days`, `UNIQUE uk_sp_book(study_path_id, book_id)`, `INDEX idx_sp_order`.
    - `reading_progress`: `id` `PK`, `user_id` `FK -> users(id) ON DELETE CASCADE`, `study_path_id` `FK -> study_paths(id) ON DELETE CASCADE`, `book_id` `FK -> books(id)`, `status` `ENUM('enrolled','reading','completed')`, `notes`, `completed_at`, `updated_at`, `UNIQUE uk_user_path_book(user_id, study_path_id, book_id)`.

15. **`reading_room_seats`** & **`seat_reservations`** — USP 3 Smart Reading Room (24 seats, 2 seeded bookings)
    - `reading_room_seats`: `id` `PK`, `seat_number` `UNIQUE`, `room_section` `ENUM('Quiet Zone','Collaborative Zone','Research Hub','Digital Lab')`, `has_power_socket`, `has_lan`, `is_active`.
    - `seat_reservations`: `id` `PK`, `reservation_code` `UNIQUE`, `seat_id` `FK -> reading_room_seats(id)`, `user_id` `FK -> users(id)`, `booking_date` `DATE`, `time_slot_start` `TIME`, `time_slot_end` `TIME`, `status` `ENUM('confirmed','checked_in','completed','cancelled','expired')`, `check_in_time` `DATETIME`, `created_at`, `INDEX idx_seat_slot`.

16. **`digital_resources`** — Digital e-library metadata (3 seeded rows)
    - Columns: `id` `PK`, `title`, `category_id` `FK -> book_categories(id)`, `subject`, `description`, `file_path`, `file_size`, `file_type`, `uploaded_by` `FK -> users(id)`, `download_count`, `created_at`.

17. **`book_reviews`** — Schema-only reviews (0 rows; unused in PHP)
    - Columns: `id` `PK`, `book_id` `FK -> books(id) ON DELETE CASCADE`, `user_id` `FK -> users(id) ON DELETE CASCADE`, `rating` `INT CHECK (rating BETWEEN 1 AND 5)`, `review_text` `TEXT`, `created_at`.

18. **`activity_logs`** — Immutable security & operation audit trail (10 live rows)
    - Columns: `id` `PK`, `user_id` `FK -> users(id) ON DELETE SET NULL`, `action`, `module`, `details`, `ip_address`, `created_at`. Indexes: `idx_log_module`, `idx_log_created`.

19. **`catalog_searches`** — Student/public search tracking for Demand Intelligence (8 seeded rows)
    - Columns: `id` `PK`, `user_id` `FK -> users(id) ON DELETE SET NULL`, `search_query`, `result_count`, `searched_at`. Index: `idx_search_query`.

20. **`library_settings`** — Administrative key-value policies (10 seeded rows)
    - Columns: `id` `PK`, `setting_key` `UNIQUE`, `setting_value`, `setting_group`, `description`, `updated_at`.

*(Note: Line 27 of `database/schema.sql` runs `DROP TABLE IF EXISTS reservation_queue;`, though no `reservation_queue` table is created; queueing uses `reservations.queue_position`.)*

---

## 6. Application Screens and Navigation

### Public & Auth Screens
1. **Landing Page** (`/index.php`)
   - *Access*: Public / Authenticated.
   - *Actions*: Search input + Category filter (`Search Catalog`), `Clear Search Filter`, `Details` (routes to `/student/catalog.php?book=<id>` if logged in or `/auth/login.php`), StudyPath `View Learning Path ->`, Reading Room `Reserve a Study Seat`, navbar `Sign In` / `Join as Student` (or `Open Dashboard` / `Sign Out` when logged in).
2. **Sign In Portal** (`/auth/login.php`)
   - *Access*: Guests (logged-in users redirect to their role dashboard).
   - *Actions*: Email/password submit (`Sign In to Account`), 3 quick demo autofill pills (`Admin`, `Librarian`, `Student`), `Register here`, `Back to Public Catalog`.
3. **Student Registration** (`/auth/register.php`)
   - *Access*: Guests (logged-in users redirect to `/student/index.php`).
   - *Actions*: Full Name, Email, Department, Semester, Password, Confirm Password -> `Create Student Account` (creates `users` + `students` + QR token, flashes success, redirects to `/auth/login.php`), `Sign in` link.
4. **Logout Handler** (`/auth/logout.php`)
   - *Access*: Any user (via `GET`). Clears session, sets flash, redirects to `/auth/login.php`.

### Administrator Screens (`/admin/*` — Role: `admin`)
1. **Executive Overview** (`/admin/index.php`) — Metrics cards, Chart.js category bar chart, quick links to Demand/Users/Reading Room/Policies, recent circulation table, recent audit log table.
2. **User Directory** (`/admin/users.php`) — Table of all accounts with `Suspend` / `Activate` toggle button (disabled for self); right-hand `Add Librarian Staff` form (`Create Librarian Account`).
3. **Inventory & Category Oversight** (`/admin/inventory.php`) — Categories table with title/copy counts, link to `/librarian/books.php`, and `Add Discipline Category` form.
4. **Book Demand Intelligence** (`/admin/demand.php`) — `Export Advisory Report` (`window.print()`), automated procurement recommendations list, demand score table, and student search trends card.
5. **Reading Room Configuration** (`/admin/reading-room.php`) — `Add Workstation` form (`seat_number`, `room_section`, power/LAN checkboxes) and seat table with `Set Maintenance` / `Activate` toggle.
6. **Library Policies & Fine Rules** (`/admin/policies.php`) — 5-input policy form (`Save & Apply Policy Rules`).
7. **System Audit & Activity Trail** (`/admin/audit.php`) — Module dropdown filter (auto-submits on change), `Clear Filter`, and 50-row audit event table.

### Librarian Screens (`/librarian/*` — Roles: `librarian`, `admin`)
1. **Desk Overview** (`/librarian/index.php`) — 4 operational stat cards, hero toolbar with `Launch QR Circulation Scanner` and `Manual Issue/Return Desk`, today's circulation stream, and priority waiting queue.
2. **QR Smart Circulation Scanner** (`/librarian/qr-scanner.php`) — Camera QR viewfinder (`html5-qrcode`), manual barcode/token input (`Submit`), 1-click demo buttons (`Load Student`, `Load Copy`), verification cards, `Complete Issue (Checkout)`, `Complete Return (Check-in)`, and `Reset Session`.
3. **Manual Circulation Desk** (`/librarian/issue-return.php`) — `Manual Issue Form` (student dropdown, available copy dropdown, loan days -> `Confirm Issue`) and `Active Loans (Return Desk)` table with `Check-in` action.
4. **Master Catalog & Physical Copies** (`/librarian/books.php`) — `Add New Book Title` smooth-scroll button, master titles list with `Physical Copies (N)` link (`?inspect=<id>`), conditional physical copy inspection panel with `Add Another Copy` button, and bottom `Add New Academic Book Title` form.
5. **Reservation & Waiting Queues** (`/librarian/reservations.php`) — Reservations table with `Cancel` button for `pending` holds.
6. **Fines & Payment Cashier Desk** (`/librarian/fines.php`) — `Unsettled Overdue Fines` table with payment method dropdown (`cash`/`card`/`online`) + `Settle` button; `Settled Receipts` summary panel.
7. **Reading Room Live Monitor** (`/librarian/seats.php`) — 3 workstation KPI cards, `Preview Student View` link, today's bookings table with `Mark Check-in` action for `confirmed` bookings.
8. **Circulation Reports & Export** (`/librarian/reports.php`) — `Print / Export Report` (`window.print()`), 4 summary cards, and full loan ledger table.

### Student Screens (`/student/*` — Role: `student`)
1. **Student Learning Hub** (`/student/index.php`) — Welcome banner (`Digital Library Card`, `Search Catalog`), active StudyPath progress widget, Account Standing card, active loans table, 3 recommended books, and 4 library alerts.
2. **Explore Academic Catalog** (`/student/catalog.php`) — Keyword/category search form, catalog cards showing availability and either `Borrow via QR` (links to `/student/card.php`) or `Join Waitlist` (POSTs `reserve_book`).
3. **Smart StudyPath** (`/student/studypath.php`) — Progress header, roadmap switcher pill tabs (`?path_id=<id>`), grouped `beginner`/`intermediate`/`advanced` cards with `Catalog Details`, `Reading`, and `Completed` buttons (AJAX POST to `/api/studypath-api.php`).
4. **My Loans & Borrowing History** (`/student/my-books.php`) — Active loans with `Renew (+14 Days)` button (`renew_loan`), Borrowing History table, and Fines & Penalties table.
5. **Digital QR Library Card** (`/student/card.php`) — Academic ID card rendering QR code via `QRCode.js` and `Print Card` (`window.print()`).
6. **Smart Reading Room** (`/student/reading-room.php`) — Date picker + time slot dropdown + `Refresh` (AJAX `get_seat_map`), clickable workstation grid, Checkout card with `Confirm Reservation` (AJAX `reserve_seat`), and active passes list with `Cancel Pass` (AJAX `cancel_reservation`).
7. **Digital Library** (`/student/digital-library.php`) — Resource cards with `Read / Download` links (`?download=<id>`).

### Complete Navigation Flow per Role
- **Admin**: `/index.php` -> `/auth/login.php` -> `/admin/index.php` -> Sidebar switches across `users.php`, `inventory.php`, `demand.php`, `reading-room.php`, `policies.php`, `audit.php` (plus direct URL access to `/librarian/*`) -> Topbar `Public Portal` or Sidebar `Sign Out` (`/auth/logout.php`) -> `/auth/login.php`.
- **Librarian**: `/index.php` -> `/auth/login.php` -> `/librarian/index.php` -> Sidebar switches across `qr-scanner.php`, `issue-return.php`, `reservations.php`, `fines.php`, `books.php`, `seats.php`, `reports.php` -> Sidebar `Sign Out` (`/auth/logout.php`) -> `/auth/login.php`.
- **Student**: `/index.php` -> `/auth/register.php` (optional) -> `/auth/login.php` -> `/student/index.php` -> Sidebar switches across `catalog.php`, `studypath.php`, `my-books.php`, `card.php`, `reading-room.php`, `digital-library.php` -> Sidebar `Sign Out` (`/auth/logout.php`) -> `/auth/login.php`.

---

## 7. Backend and API Analysis

### Architecture
- **Backend Language & Style**: Procedural/modular **Core PHP 8.2+** with `declare(strict_types=1);` and no external framework. Pages handle their own `POST`/`GET` requests at the top of each `.php` file, while dynamic UI widgets call JSON endpoints in `/api/`.
- **Database Layer**: Singleton `Database::getConnection()` in `config/database.php` using PDO with `ATTR_ERRMODE => ERRMODE_EXCEPTION` and `ATTR_EMULATE_PREPARES => false`.

### Dedicated JSON API Endpoints (`/api/*`)

| Endpoint | Auth & Roles | HTTP Method | Request Parameters (`POST` FormData) | Response Format (`application/json`) | Business Logic & Error Handling |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `/api/qr-circulation.php` | `librarian`, `admin` + CSRF | `POST` | `action=scan_student`, `student_token`, `csrf_token` | `{success, student, active_loans_count, active_loans, unpaid_fines, can_borrow}` | Looks up student by `qr_token`, `user_code`, or `admission_no`; verifies `status = 'active'`; returns `400`/`404` on invalid/missing/inactive. |
| `/api/qr-circulation.php` | `librarian`, `admin` + CSRF | `POST` | `action=scan_copy`, `copy_token`, `csrf_token` | `{success, copy, current_loan}` | Looks up `book_copies` by `qr_token` or `barcode_copy_id`; if `issued`, fetches active borrower loan info. |
| `/api/qr-circulation.php` | `librarian`, `admin` + CSRF | `POST` | `action=issue_book`, `student_id`, `copy_id`, `loan_days` (opt), `csrf_token` | `{success, message, loan_code, due_date}` | `beginTransaction()` -> `FOR UPDATE` lock on copy & student -> verifies `status == 'available'` and quota -> creates `loans` row, sets copy `'issued'`, decrements `books.available_copies`, notifies student, logs activity -> `commit()` / `rollBack()` (`400` on error). |
| `/api/qr-circulation.php` | `librarian`, `admin` + CSRF | `POST` | `action=return_book`, `copy_id`, `csrf_token` | `{success, message, overdue_days, fine_amount}` | `beginTransaction()` -> locks active/overdue loan -> sets `returned`, copy `available`, increments `available_copies` -> computes overdue days & fine using `get_library_setting('daily_fine_rate')` -> upserts `fines`, notifies student, logs activity -> `commit()`. |
| `/api/seat-booking.php` | Any logged-in (`requireAuth`) + CSRF | `POST` | `action=get_seat_map`, `date`, `slot_start`, `slot_end`, `csrf_token` | `{success, date, slot, seats}` | Fetches active `reading_room_seats` and marks overlapping `confirmed`/`checked_in` `seat_reservations` as `reserved` with `is_mine` boolean. |
| `/api/seat-booking.php` | Any logged-in (`requireAuth`) + CSRF | `POST` | `action=reserve_seat`, `seat_id`, `date`, `slot_start`, `slot_end`, `csrf_token` | `{success, message, reservation_code}` | Rejects past dates (`400`); `beginTransaction()` -> `FOR UPDATE` checks that neither student nor seat has an overlapping booking -> inserts `seat_reservations`, creates notification & audit log -> `commit()`. |
| `/api/seat-booking.php` | Any logged-in (`requireAuth`) + CSRF | `POST` | `action=cancel_reservation`, `reservation_id`, `csrf_token` | `{success, message}` | Checks ownership if role is `student` (`403` otherwise); updates status to `cancelled`; logs activity. |
| `/api/studypath-api.php` | `student` + CSRF | `POST` | `path_id`, `book_id`, `status` (`enrolled`\|`reading`\|`completed`), `csrf_token` | `{success, message}` | Validates status enum (`400`); upserts `reading_progress` (`ON DUPLICATE KEY UPDATE`), sets `completed_at` if completed, logs activity (`500` on DB error). |

*(All other state-changing operations use standard `POST` form handlers inside `admin/*.php`, `librarian/*.php`, `student/*.php`, and `auth/*.php` with Post-Redirect-Get and session flash messages.)*

---

## 8. Security Analysis

### Implemented Controls
- **Password Hashing**: Uses `password_hash($password, PASSWORD_BCRYPT)` on registration and staff creation, and `password_verify()` on login (`includes/auth.php`, `auth/register.php`, `admin/users.php`).
- **SQL Injection Protection**: Uses PDO prepared statements with emulated prepares disabled (`PDO::ATTR_EMULATE_PREPARES => false` in `config/database.php`) across queries with user input.
- **Role-Based Access Control (RBAC)**: Server-side enforcement via `Auth::requireRole(...)` at the top of every protected page and API endpoint.
- **CSRF Protection**: `csrf_token()` generates 32-byte `random_bytes()` hex tokens stored in `$_SESSION['csrf_token']`, validated via `hash_equals()` on POST requests (`includes/functions.php`).
- **Session Hardening**: `session.cookie_httponly = 1`, `session.use_only_cookies = 1`, `session.cookie_samesite = Lax` (`config/app.php`), and `session_regenerate_id(true)` upon login (`includes/auth.php`).
- **XSS Output Escaping**: PHP templates escape output via `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).

### Discovered Security Weaknesses & Gaps
1. **No Login Rate Limiting**: `auth/login.php` and `Auth::attempt()` have no failed-attempt counter, IP/account throttling, or lockout—allowing brute-force password guessing.
2. **Hardcoded Quick-Demo Credentials in Login UI**: `auth/login.php` (lines 151–159) embeds demo emails and passwords directly in HTML/JS `onclick` attributes. Safe for local demo only; critical risk if deployed publicly.
3. **Database Credentials Committed in Source**: `config/database.php` defines database connection constants directly in PHP rather than environment variables. (Actual credentials are intentionally omitted here.)
4. **GET-Based Logout Without CSRF**: `/auth/logout.php` logs out immediately on any `GET` request without CSRF verification, permitting trivial logout-CSRF via an image/link tag.
5. **Client-Side `innerHTML` XSS Sinks**:
   - `assets/js/app.js` line 57 (`showToast`) injects `message` into `innerHTML` unescaped.
   - `student/reading-room.php` lines 196–215 (`renderSeats`) injects `seat.room_section` and `seat.seat_number` into `innerHTML` without JS HTML escaping (if an admin entered HTML characters in `seat_number`, it would execute in the student browser).
6. **Weak Password Policy & No Password Change/Reset**: `auth/register.php` only requires `strlen($password) >= 6` with no complexity check, and users cannot change their own passwords.
7. **Raw Exception Messages Exposed to Users**: Multiple `catch (Exception $e)` blocks (e.g., `admin/users.php`, `admin/inventory.php`, `librarian/books.php`, `api/studypath-api.php`) return `$e->getMessage()` directly in flash alerts or JSON responses, which can leak SQL schema/constraint names.
8. **Missing `session.cookie_secure` & HTTPS Enforcement**: Expected for `http://localhost:8000`, but cookies lack `Secure` flag for production HTTPS.
9. **External CDN Scripts Without SRI**: Lucide, Chart.js, QRCode.js, and `html5-qrcode` are loaded from `unpkg.com` and `cdn.jsdelivr.net` without `integrity` attributes.
10. **Missing Security Headers**: No `Content-Security-Policy`, `X-Frame-Options`, or `X-Content-Type-Options` headers are sent.

---

## 9. Project Technology Stack

| Layer | Technology / Library | Purpose in LIBRIX |
| :--- | :--- | :--- |
| **Backend Language** | PHP `8.2.36` (Core PHP, strict types) | Server-side rendering, routing, RBAC, session management, JSON APIs |
| **Database** | MySQL `8.0` (`Library`, `InnoDB`, `utf8mb4`) | Relational storage for catalog, copies, loans, fines, StudyPaths, seats, logs |
| **Database Driver** | PHP `PDO` (`pdo_mysql`, `mysqlnd`) | Prepared SQL statements and transactional (`FOR UPDATE`) operations |
| **Frontend Markup & Styles** | HTML5, CSS3 (`assets/css/main.css`, `dashboard.css`) | Responsive SaaS layout, CSS variables, cards, tables, toast alerts |
| **Frontend Scripting** | Vanilla JavaScript (`assets/js/app.js` + inline page JS) | Async `fetch()` calls, toast dismissal, modal/sidebar interactions |
| **Charting** | Chart.js (CDN) | Category book distribution bar chart on `admin/index.php` |
| **Icons & Typography** | Lucide Icons (CDN), Google Fonts (`Inter`, `Manrope`) | UI vector iconography and academic SaaS typography |
| **QR Generation & Scanning** | `QRCode.js` (CDN), `html5-qrcode` (CDN) | Rendering student QR cards (`student/card.php`) and webcam QR scanning (`librarian/qr-scanner.php`) |
| **Authentication** | Custom PHP Session + Bcrypt (`includes/auth.php`) | Credential verification, session lifecycle, role-based access guards |
| **Hosting / Dev Runtime** | PHP Built-in Development Server (`serve.bat`, `localhost:8000`) | Local development server startup on Windows |

---

## 10. Current Project Status

### 1. Fully Implemented and Working (Verified by Code Inspection)
- Unified email/password login and logout (`auth/login.php`, `auth/logout.php`, `includes/auth.php`).
- Public landing page catalog search and live database KPIs (`index.php`).
- Admin dashboard KPIs and Chart.js discipline bar chart (`admin/index.php`).
- Admin category creation (`admin/inventory.php`), seat creation/toggling (`admin/reading-room.php`), policy persistence (`admin/policies.php`), and module-filtered audit logs (`admin/audit.php`).
- Manual book issue and return with transaction locks and overdue fine creation (`librarian/issue-return.php`).
- Book creation with automatic physical copy generation and single-copy addition (`librarian/books.php`).
- Fine settlement and receipt generation (`librarian/fines.php`), reservation listing/cancellation (`librarian/reservations.php`), reading-room seat check-in (`librarian/seats.php`), and printable loan ledger (`librarian/reports.php`).
- Student catalog search & waitlist joining (`student/catalog.php`), loan renewal & history (`student/my-books.php`), digital QR card generation (`student/card.php`), StudyPath progression (`student/studypath.php`, `api/studypath-api.php`), and reading-room seat booking & cancellation (`student/reading-room.php`, `api/seat-booking.php`).

### 2. Implemented but Needs End-to-End Runtime / Browser Testing
- **QR Webcam Circulation Workflow** (`librarian/qr-scanner.php` + `api/qr-circulation.php`): Code logic and PDO transactions are complete, and `invoke` HTTP 200 was verified on `/` and `/auth/login.php`, while live webcam decoding via `html5-qrcode` and interactive POST cycles across every browser/mobile width have not been exercised end-to-end.
- **Book Demand Intelligence** (`admin/demand.php`): Query and scoring logic are implemented, but accuracy of search-hit correlation across diverse book titles requires real usage testing.

### 3. Partially Implemented
- **Student Registration (`auth/register.php`)**: Works, but ignores dynamic `max_borrow_limit_student` from `library_settings`.
- **Admin User Management (`admin/users.php`)**: Supports listing, suspending/activating, and creating librarians, but lacks editing, password resetting, student creation by admin, and pre-insert duplicate email handling.
- **Library Policies (`admin/policies.php`)**: Persists 5 settings, but only `daily_fine_rate` is consumed dynamically; `default_loan_days`, `max_borrow_limit_student`, `max_renewals_allowed`, and `reservation_expiry_hours` are ignored in circulation/registration code.
- **Catalog Book CRUD (`librarian/books.php`)**: Create and Read work; Update (edit metadata/rack/shelf/condition/status) and Delete are missing.
- **Reservations Queue (`librarian/reservations.php` & return handlers)**: Students can join and librarians can cancel, but returning a book does **not** hold the copy for the first waiting student, set `pickup_deadline`, or send availability alerts.
- **Reading Room Monitoring (`librarian/seats.php`)**: Supports check-in only; lacks check-out/completed transition and automated expiry of abandoned reservations.
- **Student Catalog (`student/catalog.php`)**: Search and waitlist work, but `?book=<id>` detail view and physical shelf display on catalog cards are missing.

### 4. Not Implemented (Despite Schema/Specification Presence)
- **Actual Digital Library File Upload & PDF Delivery** (`student/digital-library.php` only increments a counter and flashes a message; no upload UI or downloadable PDF files exist on disk).
- **Personal Reading Lists** (`reading_lists` and `reading_list_items` tables exist with zero PHP integration).
- **Book Reviews & Ratings** (`book_reviews` table exists with zero PHP integration).
- **Self-Service Password Change / Reset** for any role.
- **In-App Notification "Mark as Read" & Email Notifications** (`notifications.is_read` is never updated to `1`; no SMTP/email code exists).
- **Admin/Librarian StudyPath Builder UI** (StudyPaths can only be managed directly in SQL).

### 5. Known Bugs or Errors Found During Inspection
1. **Cartesian Join Bug in `student/index.php` (Lines 40–50)**: Joining `reading_progress` with `study_path_books` on `study_path_id` multiplies `total_steps` and `completed_steps` by the number of progress rows the student has in that path (e.g., for Student 4 in Path 1, `3` books * `3` progress rows reports `9` total steps instead of `3`).
2. **Broken Mobile Sidebar Toggle in `includes/header.php` (Line 41)**: `#sidebar-toggle-btn` has inline `style="display: none;"` and no CSS media query overrides it on screens `<= 992px`, leaving mobile users unable to open the off-canvas sidebar.
3. **Raw LaTeX Text Displayed in HTML (`librarian/index.php` Line 102)**: Renders literal `$\to$` text in the subtitle because KaTeX/MathJax is not loaded on dashboard pages.
4. **Dead `?book=<id>` Links (`index.php`, `student/index.php`, `student/studypath.php`)**: All link to `/student/catalog.php?book=<id>`, which `student/catalog.php` ignores.
5. **Quota Count Mismatch (`student/card.php` Line 19)**: Counts only `status = 'active'` loans instead of `IN ('active', 'overdue')` as enforced during checkout in `api/qr-circulation.php`.
6. **Flawed Search-Hit Matching (`admin/demand.php` Lines 24 & 30)**: `SUBSTRING_INDEX(b.title, ' ', 2)` matches `"introduction to"` for *Introduction to Algorithms*, preventing relevant search queries like `"algorithms cormen"` from matching the book's demand score.
7. **Sequential Copy Barcode Collision Risk (`librarian/books.php` Line 85)**: `add_copy` uses `$b['total_copies'] + 1` to generate `barcode_copy_id`, which will collide if any copy is ever removed or custom-numbered.

---

## 11. Future Improvements

*(Clearly separated from existing functionality — none of the items below currently exist in the codebase.)*

### Missing Important Features
- Implement real file uploads (`assets/uploads/` outside public root or served via authenticated PHP download proxy) for `digital_resources`.
- Connect `reading_lists`, `reading_list_items`, and `book_reviews` tables to student catalog detail pages.
- Implement automated reservation queue fulfillment on book return (`ready_for_pickup`, `pickup_deadline`, notification) and scheduled/lazy expiration of unclaimed book holds and no-show seat bookings.
- Add full Edit/Delete workflows for books, physical copies (condition/lost/damaged), categories, StudyPaths, and users, plus a password change/reset flow.
- Implement notification center with "Mark as Read" / unread badge count and optional SMTP email dispatch.

### UI / UX Improvements
- Fix `#sidebar-toggle-btn` visibility at `@media (max-width: 992px)` in `assets/css/dashboard.css` so mobile navigation works cleanly.
- Replace raw `$\to$` in `librarian/index.php` with `→` (`&rarr;`).
- Build a dedicated book detail view/modal for `/student/catalog.php?book=<id>` showing physical copy shelf locations and reviews.
- Add client-side confirmation/HTML-escaped toast rendering in `assets/js/app.js` and `student/reading-room.php`.

### Security Improvements
- Add login rate limiting (e.g., track failed attempts by IP/email and enforce temporary cooldown).
- Remove quick-demo credential buttons from `auth/login.php` before any non-local deployment.
- Move database credentials out of `config/database.php` into `.env` / environment variables excluded from version control.
- Convert `/auth/logout.php` to a `POST` action with CSRF protection, enable `session.cookie_secure` under HTTPS, add security HTTP headers (CSP, `X-Frame-Options`, `X-Content-Type-Options`), and replace raw exception messages with generic user-facing errors.
- Strengthen password requirements (minimum 8+ characters) and add SRI hashes or local bundles for CDN libraries.

### Performance & Database Optimization
- Fix the Cartesian join in `student/index.php` by using subqueries or `COUNT(DISTINCT spb.book_id)` and `COUNT(DISTINCT CASE WHEN rp.status = 'completed' THEN rp.book_id END)`.
- Replace correlated subqueries in `admin/demand.php` and `student/catalog.php` with pre-aggregated `LEFT JOIN` subqueries and `FULLTEXT` indexes on `books(title, description)` and `book_authors(author_name)`.
- Unify `library_settings` consumption across `config/app.php`, `auth/register.php`, `api/qr-circulation.php`, `librarian/issue-return.php`, and `student/my-books.php`.
- Add pagination (`LIMIT`/`OFFSET`) to catalog, books, reports, and audit log tables as data grows.

