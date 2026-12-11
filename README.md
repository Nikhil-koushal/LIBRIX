# LIBRIX — Smart Library & Learning Platform
> **Tagline:** Beyond Books. Smarter Learning.

LIBRIX transforms traditional college libraries into modern, intelligent digital learning ecosystems. Designed as a high-performance, polished SaaS application, it combines role-based administrative governance with signature student learning accelerators.

---

## 1. Technology Stack

- **Backend:** Core PHP 8.2+ (Modular architecture, zero framework overhead)
- **Database:** MySQL 8.0 (`Library`), accessed exclusively via **PHP PDO** with strict prepared statements and ACID transactions
- **Frontend:** Semantic HTML5, CSS3 (Modern SaaS design system, CSS custom properties, responsive flexbox & grid), Vanilla JavaScript
- **Visuals & Charts:** Chart.js, Lucide Icons, Google Fonts (Inter / Manrope)
- **Circulation & Scanner:** HTML5-QRCode, QRCode.js

---

## 2. Default Seed Accounts & Credentials

The database comes pre-loaded with realistic academic records and testing accounts:

| Role | Name | Email | Password | Academic / Staff Reference |
| :--- | :--- | :--- | :--- | :--- |
| **Administrator** | Dr. Alistair Vance | `admin@librix.edu` | `Admin@123` | `ADM-001` (Executive) |
| **Librarian** | Eleanor Bennett | `librarian@librix.edu` | `Librarian@123` | `EMP-LIB-01` (Circulation Head) |
| **Librarian** | Marcus Wright | `marcus.lib@librix.edu` | `Librarian@123` | `EMP-LIB-02` (Digital Archivist) |
| **Student** | Alex Rivera | `student1@librix.edu` | `Student@123` | `ADM/CS/2026/041` (Sem 6) |
| **Student** | Sophia Chen | `student2@librix.edu` | `Student@123` | `ADM/IT/2026/112` (Sem 4) |
| **Student** | Rohan Sharma | `student3@librix.edu` | `Student@123` | `ADM/AI/2026/088` (Sem 2) |

*(Note: The login screen also features 1-click test simulation buttons for quick testing!)*

---

## 3. Signature USP Modules

### 🗺️ USP 1: Smart StudyPath (Personalized Learning Roadmap)
- Faculty-curated learning roadmaps (e.g., *Full-Stack Software Engineering*, *Competitive Programming & Algorithms*, *Java Enterprise Architecture*).
- Step-by-step ordered progression: **Beginner $\to$ Intermediate $\to$ Advanced**.
- Real-time library shelf location (Rack & Shelf) and live copy availability.
- Interactive student progress bar tracking completed, reading, and pending milestone books.

### 📱 USP 2: QR Smart Library
- Every student has a unique cryptographic **Digital QR Library Card** (`/student/card.php`).
- Every individual physical book copy carries a distinct barcode and QR token tracking its physical shelf.
- Dual-workflow Librarian QR Scanner (`/librarian/qr-scanner.php`):
  1. Scan Student QR Code $\to$ Automatically verifies student quota and standing.
  2. Scan Book Copy QR/Barcode $\to$ Verifies copy status.
  3. 1-Click atomic transaction issue (checkout) or return (check-in) with automatic overdue fine assessment.
- Manual issue/return desk fallback (`/librarian/issue-return.php`) included.

### 🪑 USP 3: Smart Reading Room (Seat Booking System)
- Visual interactive floorplan layout representing 24 workstations across 3 zones:
  - **Quiet Zone** (Focused study desks)
  - **Collaborative Zone** (Discussion pods)
  - **Research Hub** (Monitors, LAN, and dedicated AC power sockets)
- Color-coded availability indicators (Green: Open, Red: Booked, Blue: Selected).
- Anti-conflict scheduling with time-slot reservation passes and 1-click cancellation.
- Librarian live monitoring desk (`/librarian/seats.php`) for student check-ins.

### 📈 USP 4: Book Demand Intelligence
- Data-driven inventory recommendation module (`/admin/demand.php`).
- Computes real-time Demand Scores:
  $$\text{Demand Score} = (\text{Reservations} \times 3) + (\text{Borrows} \times 1.5) + (\text{Search Hits} \times 0.8) - (\text{Available Copies} \times 1.2)$$
- Generates actionable procurement suggestions (e.g., *"Clean Code has 3 reservation requests and 0 available copies. Procure 4 additional copies immediately"*).
- Distinguishes measured data from suggested actions.

### 🔍 USP 5: Catalog Discovery Engine & Digital Library
- Fast catalog search across titles, authors, and ISBNs with query demand logging.
- Digital Library repository (`/student/digital-library.php`) for academic PDFs and course handouts.

---

## 4. How to Run the Platform

### Option A: Using the Included Launcher (Recommended)
Simply double-click or run:
```bat
serve.bat
```
This automatically starts the PHP built-in web server at:
**`http://localhost:8000`**

### Option B: Using Command Line
```powershell
php -S localhost:8000
```
Open your browser and navigate to `http://localhost:8000`.

---

## 5. Database Configuration & Migrations

The database connection is defined in `config/database.php`:
```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'Library');
define('DB_USER', 'root');
define('DB_PASS', 'root');
```

To re-run migrations from scratch:
```powershell
mysql -u root -proot Library < database/schema.sql
mysql -u root -proot Library < database/seed.sql
```

---

## 6. Directory Structure

```text
e:\library_system/
├── config/
│   ├── database.php          # PDO connection to MySQL `Library`
│   └── app.php               # System settings, policies & session config
├── includes/
│   ├── auth.php              # RBAC guards & session management
│   ├── functions.php         # Utilities, CSRF, flash toasts, audit logger
│   ├── header.php            # Shared responsive SaaS header
│   ├── sidebar.php           # Role-based dynamic sidebar navigation
│   └── footer.php            # Scripts & global footer
├── auth/
│   ├── login.php             # Unified login with 1-click demo accounts
│   ├── register.php          # Student registration with auto QR generation
│   └── logout.php            # Session destroy & audit log
├── admin/                    # Administrator Suite
│   ├── index.php             # Executive dashboard with Chart.js analytics
│   ├── users.php             # Manage librarians & students
│   ├── inventory.php         # Disciplines & category oversight
│   ├── demand.php            # USP 4: Book Demand Intelligence & Procurement
│   ├── reading-room.php      # Setup reading room workstations
│   ├── policies.php          # Standard loan days, fines & limits
│   └── audit.php             # Complete security & activity audit trail
├── librarian/                # Librarian Operations
│   ├── index.php             # Circulation desk overview
│   ├── qr-scanner.php        # USP 2: QR Smart Circulation Scanner
│   ├── issue-return.php      # Manual circulation desk fallback
│   ├── books.php             # Master books & physical copies CRUD
│   ├── reservations.php      # Priority waiting queues
│   ├── fines.php             # Cashier desk & payment receipts
│   ├── seats.php             # Reading room live monitor & check-in
│   └── reports.php           # Printable circulation & inventory report
├── student/                  # Student Learning Portal
│   ├── index.php             # Learning hub & upcoming due dates
│   ├── catalog.php           # Discovery engine & waitlist reservation
│   ├── studypath.php         # USP 1: Smart StudyPath Roadmap
│   ├── card.php              # USP 2: Digital QR Library Card
│   ├── reading-room.php      # USP 3: Visual seat reservation
│   ├── my-books.php          # Active loans, 1-click renewals & history
│   └── digital-library.php   # Courseware PDFs & digital resources
├── api/                      # Async REST API Endpoints
│   ├── qr-circulation.php    # QR issue/return controller (ACID transactions)
│   ├── seat-booking.php      # Reading room seat booking & status
│   └── studypath-api.php     # StudyPath progress updates
├── assets/
│   ├── css/                  # Modern SaaS CSS design system
│   └── js/                   # Vanilla JS interactions & toasts
├── database/
│   ├── schema.sql            # Normalized MySQL DDL schema (24+ tables)
│   └── seed.sql              # Realistic academic seed data
├── index.php                 # Public Landing Page
├── serve.bat                 # Standalone PHP development server runner
└── README.md
```
