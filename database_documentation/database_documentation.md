# LIBRIX — Complete MySQL Database Documentation

## 1. Database Overview

- **DBMS:** MySQL `8.0.46` (Community Server)
- **Database Name:** `Library`
- **Storage Engine & Charset:** `InnoDB` across all tables; `utf8mb4` character set with `utf8mb4_unicode_ci` collation
- **Connection Driver:** PHP `PDO` (`mysqlnd`) configured in `config/database.php` (`PDO::ATTR_EMULATE_PREPARES => false`, `PDO::ERRMODE_EXCEPTION`)
- **Object Totals (Verified Against Live `information_schema`):**
  - **Base Tables:** `24`
  - **Total Columns:** `191`
  - **Primary Keys:** `24`
  - **Foreign Keys:** `35` (3 enforcing 1:1 relationships, 32 enforcing 1:N relationships)
  - **Unique Constraints (excluding PK):** `23` named `UNIQUE` indexes/constraints
  - **Check Constraints:** `1` (`book_reviews_chk_1`: `rating BETWEEN 1 AND 5`)
  - **Views / Triggers / Stored Routines:** `0` views, `0` triggers, `0` stored procedures or functions (all business rules run in application PHP)

## 2. Complete List of Entities

| # | Table Name | Logical Module | Columns | Live Rows | Purpose |
| :---: | :--- | :--- | :---: | :---: | :--- |
| 1 | `activity_logs` | Identity & Governance | 7 | 10 | Immutable security and operational audit trail recording user actions, modules, and client IPs. |
| 2 | `book_authors` | Catalog & Discovery | 4 | 18 | Normalized multi-author records linked to each master book title. |
| 3 | `book_categories` | Catalog & Discovery | 6 | 6 | Subject/discipline classifications organizing physical books and digital resources. |
| 4 | `book_copies` | Catalog & Discovery | 9 | 33 | Individual physical book copy inventory tracked by barcode, rack, shelf, condition, and QR token. |
| 5 | `book_reviews` | Catalog & Discovery | 6 | 0 | Student book ratings (1–5) and text reviews (schema-defined; currently unused in PHP UI). |
| 6 | `books` | Catalog & Discovery | 16 | 10 | Master bibliographic metadata records with denormalized total and available copy counters. |
| 7 | `catalog_searches` | Catalog & Discovery | 5 | 8 | Search query telemetry used by Book Demand Intelligence to gauge student topic interest. |
| 8 | `digital_resources` | Catalog & Discovery | 11 | 3 | Metadata and download counters for digital courseware and academic PDF documents. |
| 9 | `fines` | Circulation, Holds & Fines | 8 | 0 | Overdue penalty assessments linked 1:1 to loans. |
| 10 | `librarians` | Identity & Governance | 4 | 2 | Extended staff profile and employee code for librarian users (1:1 with users). |
| 11 | `library_settings` | Identity & Governance | 6 | 10 | Key-value administrative policy configuration store (loan days, fine rates, limits, hours). |
| 12 | `loans` | Circulation, Holds & Fines | 15 | 7 | Physical copy checkout and return transaction ledger with due dates and renewal tracking. |
| 13 | `notifications` | Identity & Governance | 8 | 4 | In-app alert queue for due reminders, overdue notices, reservations, and general announcements. |
| 14 | `payments` | Circulation, Holds & Fines | 8 | 0 | Cashier settlement receipts for paid overdue fines. |
| 15 | `reading_list_items` | StudyPath & Reading Lists | 4 | 0 | Junction table linking books into personal reading lists (schema-defined; currently unused in PHP UI). |
| 16 | `reading_lists` | StudyPath & Reading Lists | 6 | 0 | Personal curated student reading lists (schema-defined; currently unused in PHP UI). |
| 17 | `reading_progress` | StudyPath & Reading Lists | 8 | 3 | Per-student milestone tracking across StudyPath books (enrolled, reading, completed). |
| 18 | `reading_room_seats` | Smart Reading Room | 6 | 24 | Physical study workstations across room zones with power socket and wired LAN attributes. |
| 19 | `reservations` | Circulation, Holds & Fines | 10 | 2 | Student waitlist/hold requests on unavailable titles with queue position and pickup tracking. |
| 20 | `seat_reservations` | Smart Reading Room | 10 | 2 | Time-slot workstation bookings and check-in statuses for USP 3 (Smart Reading Room). |
| 21 | `students` | Identity & Governance | 7 | 3 | Extended academic profile, borrowing quota, and QR pass token for student users (1:1 with users). |
| 22 | `study_path_books` | StudyPath & Reading Lists | 7 | 9 | Ordered junction table mapping books to StudyPaths across beginner/intermediate/advanced levels. |
| 23 | `study_paths` | StudyPath & Reading Lists | 9 | 3 | Curated multi-level learning roadmaps for USP 1 (Smart StudyPath). |
| 24 | `users` | Identity & Governance | 11 | 6 | Central registry of all authenticated users across admin, librarian, and student roles. |

## 3. Table-Wise Column Descriptions

### `activity_logs` (Identity & Governance)

*Immutable security and operational audit trail recording user actions, modules, and client IPs.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `user_id` | `int` | FK → `users.id` | YES | `NULL` | — | Foreign key referencing users.id. |
| 3 | `action` | `varchar(100)` | — | NO | — | — | Attribute `action` of `activity_logs`. |
| 4 | `module` | `varchar(50)` | — | NO | — | — | Attribute `module` of `activity_logs`. |
| 5 | `details` | `text` | — | YES | `NULL` | — | Attribute `details` of `activity_logs`. |
| 6 | `ip_address` | `varchar(45)` | — | YES | `NULL` | — | Attribute `ip_address` of `activity_logs`. |
| 7 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |

### `book_authors` (Catalog & Discovery)

*Normalized multi-author records linked to each master book title.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `book_id` | `int` | FK → `books.id` | NO | — | — | Foreign key referencing books.id. |
| 3 | `author_name` | `varchar(150)` | — | NO | — | — | Attribute `author_name` of `book_authors`. |
| 4 | `is_primary` | `tinyint(1)` | — | YES | `1` | — | Attribute `is_primary` of `book_authors`. |

### `book_categories` (Catalog & Discovery)

*Subject/discipline classifications organizing physical books and digital resources.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `name` | `varchar(100)` | UK | NO | — | — | Attribute `name` of `book_categories`. |
| 3 | `slug` | `varchar(100)` | UK | NO | — | — | Attribute `slug` of `book_categories`. |
| 4 | `description` | `text` | — | YES | `NULL` | — | Attribute `description` of `book_categories`. |
| 5 | `icon` | `varchar(50)` | — | YES | `book` | — | Attribute `icon` of `book_categories`. |
| 6 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |

### `book_copies` (Catalog & Discovery)

*Individual physical book copy inventory tracked by barcode, rack, shelf, condition, and QR token.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `book_id` | `int` | FK → `books.id` | NO | — | — | Foreign key referencing books.id. |
| 3 | `barcode_copy_id` | `varchar(50)` | UK | NO | — | — | Attribute `barcode_copy_id` of `book_copies`. |
| 4 | `rack_no` | `varchar(30)` | — | NO | — | — | Attribute `rack_no` of `book_copies`. |
| 5 | `shelf_no` | `varchar(30)` | — | NO | — | — | Attribute `shelf_no` of `book_copies`. |
| 6 | `condition_status` | `enum('new','good','fair','damaged','lost')` | — | YES | `good` | — | Attribute `condition_status` of `book_copies`. |
| 7 | `status` | `enum('available','issued','reserved','maintenance','lost')` | — | NO | `available` | — | Attribute `status` of `book_copies`. |
| 8 | `qr_token` | `varchar(64)` | UK | NO | — | — | Attribute `qr_token` of `book_copies`. |
| 9 | `added_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Attribute `added_at` of `book_copies`. |

### `book_reviews` (Catalog & Discovery)

*Student book ratings (1–5) and text reviews (schema-defined; currently unused in PHP UI).*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `book_id` | `int` | FK → `books.id` | NO | — | — | Foreign key referencing books.id. |
| 3 | `user_id` | `int` | FK → `users.id` | NO | — | — | Foreign key referencing users.id. |
| 4 | `rating` | `int` | — | NO | — | — | Attribute `rating` of `book_reviews`. |
| 5 | `review_text` | `text` | — | YES | `NULL` | — | Attribute `review_text` of `book_reviews`. |
| 6 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |

### `books` (Catalog & Discovery)

*Master bibliographic metadata records with denormalized total and available copy counters.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `isbn` | `varchar(25)` | UK | NO | — | — | Attribute `isbn` of `books`. |
| 3 | `title` | `varchar(255)` | — | NO | — | — | Attribute `title` of `books`. |
| 4 | `subtitle` | `varchar(255)` | — | YES | `NULL` | — | Attribute `subtitle` of `books`. |
| 5 | `category_id` | `int` | FK → `book_categories.id` | NO | — | — | Foreign key referencing book_categories.id. |
| 6 | `publisher` | `varchar(150)` | — | YES | `NULL` | — | Attribute `publisher` of `books`. |
| 7 | `publication_year` | `int` | — | YES | `NULL` | — | Attribute `publication_year` of `books`. |
| 8 | `edition` | `varchar(50)` | — | YES | `NULL` | — | Attribute `edition` of `books`. |
| 9 | `language` | `varchar(50)` | — | YES | `English` | — | Attribute `language` of `books`. |
| 10 | `pages` | `int` | — | YES | `NULL` | — | Attribute `pages` of `books`. |
| 11 | `description` | `text` | — | YES | `NULL` | — | Attribute `description` of `books`. |
| 12 | `cover_image` | `varchar(255)` | — | YES | `NULL` | — | Attribute `cover_image` of `books`. |
| 13 | `total_copies` | `int` | — | NO | `0` | — | Attribute `total_copies` of `books`. |
| 14 | `available_copies` | `int` | — | NO | `0` | — | Attribute `available_copies` of `books`. |
| 15 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |
| 16 | `updated_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED on update CURRENT_TIMESTAMP` | Timestamp automatically updated on row modification. |

### `catalog_searches` (Catalog & Discovery)

*Search query telemetry used by Book Demand Intelligence to gauge student topic interest.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `user_id` | `int` | FK → `users.id` | YES | `NULL` | — | Foreign key referencing users.id. |
| 3 | `search_query` | `varchar(255)` | — | NO | — | — | Attribute `search_query` of `catalog_searches`. |
| 4 | `result_count` | `int` | — | NO | `0` | — | Attribute `result_count` of `catalog_searches`. |
| 5 | `searched_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Attribute `searched_at` of `catalog_searches`. |

### `digital_resources` (Catalog & Discovery)

*Metadata and download counters for digital courseware and academic PDF documents.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `title` | `varchar(200)` | — | NO | — | — | Attribute `title` of `digital_resources`. |
| 3 | `category_id` | `int` | FK → `book_categories.id` | NO | — | — | Foreign key referencing book_categories.id. |
| 4 | `subject` | `varchar(100)` | — | NO | — | — | Attribute `subject` of `digital_resources`. |
| 5 | `description` | `text` | — | YES | `NULL` | — | Attribute `description` of `digital_resources`. |
| 6 | `file_path` | `varchar(255)` | — | NO | — | — | Attribute `file_path` of `digital_resources`. |
| 7 | `file_size` | `int` | — | NO | `0` | — | Attribute `file_size` of `digital_resources`. |
| 8 | `file_type` | `varchar(50)` | — | NO | `application/pdf` | — | Attribute `file_type` of `digital_resources`. |
| 9 | `uploaded_by` | `int` | FK → `users.id` | NO | — | — | Attribute `uploaded_by` of `digital_resources`. |
| 10 | `download_count` | `int` | — | NO | `0` | — | Attribute `download_count` of `digital_resources`. |
| 11 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |

### `fines` (Circulation, Holds & Fines)

*Overdue penalty assessments linked 1:1 to loans.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `loan_id` | `int` | FK → `loans.id`, UK | NO | — | — | Attribute `loan_id` of `fines`. |
| 3 | `user_id` | `int` | FK → `users.id` | NO | — | — | Foreign key referencing users.id. |
| 4 | `days_overdue` | `int` | — | NO | `0` | — | Attribute `days_overdue` of `fines`. |
| 5 | `amount` | `decimal(10,2)` | — | NO | `0.00` | — | Attribute `amount` of `fines`. |
| 6 | `status` | `enum('unpaid','paid','waived')` | — | NO | `unpaid` | — | Attribute `status` of `fines`. |
| 7 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |
| 8 | `updated_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED on update CURRENT_TIMESTAMP` | Timestamp automatically updated on row modification. |

### `librarians` (Identity & Governance)

*Extended staff profile and employee code for librarian users (1:1 with users).*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `user_id` | `int` | FK → `users.id`, UK | NO | — | — | Unique FK linking 1:1 to users.id. |
| 3 | `employee_code` | `varchar(50)` | UK | NO | — | — | Unique HR/staff identifier (e.g., EMP-LIB-01). |
| 4 | `designation` | `varchar(100)` | — | NO | `Librarian` | — | Job title/role description (e.g., Head Circulation Librarian). |

### `library_settings` (Identity & Governance)

*Key-value administrative policy configuration store (loan days, fine rates, limits, hours).*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `setting_key` | `varchar(100)` | UK | NO | — | — | Attribute `setting_key` of `library_settings`. |
| 3 | `setting_value` | `text` | — | NO | — | — | Attribute `setting_value` of `library_settings`. |
| 4 | `setting_group` | `varchar(50)` | — | NO | `general` | — | Attribute `setting_group` of `library_settings`. |
| 5 | `description` | `varchar(255)` | — | YES | `NULL` | — | Attribute `description` of `library_settings`. |
| 6 | `updated_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED on update CURRENT_TIMESTAMP` | Timestamp automatically updated on row modification. |

### `loans` (Circulation, Holds & Fines)

*Physical copy checkout and return transaction ledger with due dates and renewal tracking.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `loan_code` | `varchar(50)` | UK | NO | — | — | Attribute `loan_code` of `loans`. |
| 3 | `copy_id` | `int` | FK → `book_copies.id` | NO | — | — | Attribute `copy_id` of `loans`. |
| 4 | `book_id` | `int` | FK → `books.id` | NO | — | — | Foreign key referencing books.id. |
| 5 | `user_id` | `int` | FK → `users.id` | NO | — | — | Foreign key referencing users.id. |
| 6 | `issued_by` | `int` | FK → `users.id` | NO | — | — | Attribute `issued_by` of `loans`. |
| 7 | `issue_date` | `datetime` | — | NO | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Attribute `issue_date` of `loans`. |
| 8 | `due_date` | `datetime` | — | NO | — | — | Attribute `due_date` of `loans`. |
| 9 | `return_date` | `datetime` | — | YES | `NULL` | — | Attribute `return_date` of `loans`. |
| 10 | `returned_to` | `int` | FK → `users.id` | YES | `NULL` | — | Attribute `returned_to` of `loans`. |
| 11 | `status` | `enum('active','returned','overdue','lost')` | — | NO | `active` | — | Attribute `status` of `loans`. |
| 12 | `renew_count` | `int` | — | NO | `0` | — | Attribute `renew_count` of `loans`. |
| 13 | `max_renews` | `int` | — | NO | `2` | — | Attribute `max_renews` of `loans`. |
| 14 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |
| 15 | `updated_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED on update CURRENT_TIMESTAMP` | Timestamp automatically updated on row modification. |

### `notifications` (Identity & Governance)

*In-app alert queue for due reminders, overdue notices, reservations, and general announcements.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `user_id` | `int` | FK → `users.id` | NO | — | — | Foreign key referencing users.id. |
| 3 | `title` | `varchar(200)` | — | NO | — | — | Attribute `title` of `notifications`. |
| 4 | `message` | `text` | — | NO | — | — | Attribute `message` of `notifications`. |
| 5 | `type` | `enum('due_reminder','overdue','reservation','approval','announcement','general')` | — | NO | `general` | — | Attribute `type` of `notifications`. |
| 6 | `is_read` | `tinyint(1)` | — | NO | `0` | — | Attribute `is_read` of `notifications`. |
| 7 | `link` | `varchar(255)` | — | YES | `NULL` | — | Attribute `link` of `notifications`. |
| 8 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |

### `payments` (Circulation, Holds & Fines)

*Cashier settlement receipts for paid overdue fines.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `receipt_no` | `varchar(50)` | UK | NO | — | — | Attribute `receipt_no` of `payments`. |
| 3 | `fine_id` | `int` | FK → `fines.id` | NO | — | — | Attribute `fine_id` of `payments`. |
| 4 | `user_id` | `int` | FK → `users.id` | NO | — | — | Foreign key referencing users.id. |
| 5 | `amount_paid` | `decimal(10,2)` | — | NO | — | — | Attribute `amount_paid` of `payments`. |
| 6 | `payment_method` | `enum('cash','card','online','upi')` | — | NO | `cash` | — | Attribute `payment_method` of `payments`. |
| 7 | `collected_by` | `int` | FK → `users.id` | NO | — | — | Attribute `collected_by` of `payments`. |
| 8 | `payment_date` | `datetime` | — | NO | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Attribute `payment_date` of `payments`. |

### `reading_list_items` (StudyPath & Reading Lists)

*Junction table linking books into personal reading lists (schema-defined; currently unused in PHP UI).*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `list_id` | `int` | FK → `reading_lists.id`, UK | NO | — | — | Attribute `list_id` of `reading_list_items`. |
| 3 | `book_id` | `int` | FK → `books.id`, UK | NO | — | — | Foreign key referencing books.id. |
| 4 | `added_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Attribute `added_at` of `reading_list_items`. |

### `reading_lists` (StudyPath & Reading Lists)

*Personal curated student reading lists (schema-defined; currently unused in PHP UI).*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `user_id` | `int` | FK → `users.id` | NO | — | — | Foreign key referencing users.id. |
| 3 | `title` | `varchar(150)` | — | NO | — | — | Attribute `title` of `reading_lists`. |
| 4 | `description` | `varchar(255)` | — | YES | `NULL` | — | Attribute `description` of `reading_lists`. |
| 5 | `is_public` | `tinyint(1)` | — | NO | `0` | — | Attribute `is_public` of `reading_lists`. |
| 6 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |

### `reading_progress` (StudyPath & Reading Lists)

*Per-student milestone tracking across StudyPath books (enrolled, reading, completed).*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `user_id` | `int` | FK → `users.id`, UK | NO | — | — | Foreign key referencing users.id. |
| 3 | `study_path_id` | `int` | FK → `study_paths.id`, UK | NO | — | — | Foreign key referencing study_paths.id. |
| 4 | `book_id` | `int` | FK → `books.id`, UK | NO | — | — | Foreign key referencing books.id. |
| 5 | `status` | `enum('enrolled','reading','completed')` | — | NO | `enrolled` | — | Attribute `status` of `reading_progress`. |
| 6 | `notes` | `text` | — | YES | `NULL` | — | Attribute `notes` of `reading_progress`. |
| 7 | `completed_at` | `datetime` | — | YES | `NULL` | — | Attribute `completed_at` of `reading_progress`. |
| 8 | `updated_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED on update CURRENT_TIMESTAMP` | Timestamp automatically updated on row modification. |

### `reading_room_seats` (Smart Reading Room)

*Physical study workstations across room zones with power socket and wired LAN attributes.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `seat_number` | `varchar(20)` | UK | NO | — | — | Attribute `seat_number` of `reading_room_seats`. |
| 3 | `room_section` | `enum('Quiet Zone','Collaborative Zone','Research Hub','Digital Lab')` | — | NO | `Quiet Zone` | — | Attribute `room_section` of `reading_room_seats`. |
| 4 | `has_power_socket` | `tinyint(1)` | — | NO | `1` | — | Attribute `has_power_socket` of `reading_room_seats`. |
| 5 | `has_lan` | `tinyint(1)` | — | NO | `0` | — | Attribute `has_lan` of `reading_room_seats`. |
| 6 | `is_active` | `tinyint(1)` | — | NO | `1` | — | Attribute `is_active` of `reading_room_seats`. |

### `reservations` (Circulation, Holds & Fines)

*Student waitlist/hold requests on unavailable titles with queue position and pickup tracking.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `book_id` | `int` | FK → `books.id` | NO | — | — | Foreign key referencing books.id. |
| 3 | `user_id` | `int` | FK → `users.id` | NO | — | — | Foreign key referencing users.id. |
| 4 | `reserved_copy_id` | `int` | FK → `book_copies.id` | YES | `NULL` | — | Attribute `reserved_copy_id` of `reservations`. |
| 5 | `reservation_date` | `datetime` | — | NO | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Attribute `reservation_date` of `reservations`. |
| 6 | `queue_position` | `int` | — | NO | `1` | — | Attribute `queue_position` of `reservations`. |
| 7 | `status` | `enum('pending','ready_for_pickup','fulfilled','cancelled','expired')` | — | NO | `pending` | — | Attribute `status` of `reservations`. |
| 8 | `notified_at` | `datetime` | — | YES | `NULL` | — | Attribute `notified_at` of `reservations`. |
| 9 | `pickup_deadline` | `datetime` | — | YES | `NULL` | — | Attribute `pickup_deadline` of `reservations`. |
| 10 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |

### `seat_reservations` (Smart Reading Room)

*Time-slot workstation bookings and check-in statuses for USP 3 (Smart Reading Room).*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `reservation_code` | `varchar(50)` | UK | NO | — | — | Attribute `reservation_code` of `seat_reservations`. |
| 3 | `seat_id` | `int` | FK → `reading_room_seats.id` | NO | — | — | Attribute `seat_id` of `seat_reservations`. |
| 4 | `user_id` | `int` | FK → `users.id` | NO | — | — | Foreign key referencing users.id. |
| 5 | `booking_date` | `date` | — | NO | — | — | Attribute `booking_date` of `seat_reservations`. |
| 6 | `time_slot_start` | `time` | — | NO | — | — | Attribute `time_slot_start` of `seat_reservations`. |
| 7 | `time_slot_end` | `time` | — | NO | — | — | Attribute `time_slot_end` of `seat_reservations`. |
| 8 | `status` | `enum('confirmed','checked_in','completed','cancelled','expired')` | — | NO | `confirmed` | — | Attribute `status` of `seat_reservations`. |
| 9 | `check_in_time` | `datetime` | — | YES | `NULL` | — | Attribute `check_in_time` of `seat_reservations`. |
| 10 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |

### `students` (Identity & Governance)

*Extended academic profile, borrowing quota, and QR pass token for student users (1:1 with users).*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `user_id` | `int` | FK → `users.id`, UK | NO | — | — | Unique FK linking 1:1 to users.id. |
| 3 | `admission_no` | `varchar(50)` | UK | NO | — | — | Unique college admission number (e.g., ADM/CS/2026/041). |
| 4 | `department` | `varchar(100)` | — | NO | — | — | Academic department name. |
| 5 | `semester` | `int` | — | NO | `1` | — | Current semester number (1–8). |
| 6 | `max_borrow_limit` | `int` | — | NO | `4` | — | Maximum concurrent active/overdue loans allowed for this student. |
| 7 | `qr_token` | `varchar(64)` | UK | NO | — | — | Unique cryptographic/alphanumeric token encoded on the student's digital QR card. |

### `study_path_books` (StudyPath & Reading Lists)

*Ordered junction table mapping books to StudyPaths across beginner/intermediate/advanced levels.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `study_path_id` | `int` | FK → `study_paths.id`, UK | NO | — | — | Foreign key referencing study_paths.id. |
| 3 | `book_id` | `int` | FK → `books.id`, UK | NO | — | — | Foreign key referencing books.id. |
| 4 | `level` | `enum('beginner','intermediate','advanced')` | — | NO | — | — | Attribute `level` of `study_path_books`. |
| 5 | `step_number` | `int` | — | NO | — | — | Attribute `step_number` of `study_path_books`. |
| 6 | `key_topics` | `varchar(255)` | — | NO | — | — | Attribute `key_topics` of `study_path_books`. |
| 7 | `recommended_duration_days` | `int` | — | NO | `14` | — | Attribute `recommended_duration_days` of `study_path_books`. |

### `study_paths` (StudyPath & Reading Lists)

*Curated multi-level learning roadmaps for USP 1 (Smart StudyPath).*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `title` | `varchar(150)` | — | NO | — | — | Attribute `title` of `study_paths`. |
| 3 | `slug` | `varchar(150)` | UK | NO | — | — | Attribute `slug` of `study_paths`. |
| 4 | `domain` | `varchar(100)` | — | NO | — | — | Attribute `domain` of `study_paths`. |
| 5 | `description` | `text` | — | NO | — | — | Attribute `description` of `study_paths`. |
| 6 | `icon` | `varchar(50)` | — | YES | `compass` | — | Attribute `icon` of `study_paths`. |
| 7 | `badge_name` | `varchar(100)` | — | YES | `Pathfinder` | — | Attribute `badge_name` of `study_paths`. |
| 8 | `is_published` | `tinyint(1)` | — | NO | `1` | — | Attribute `is_published` of `study_paths`. |
| 9 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Timestamp when the record was created. |

### `users` (Identity & Governance)

*Central registry of all authenticated users across admin, librarian, and student roles.*

| # | Column | Data Type | Keys | Null | Default | Extra | Description |
| :---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- |
| 1 | `id` | `int` | PK | NO | — | `auto_increment` | Surrogate primary key. |
| 2 | `user_code` | `varchar(50)` | UK | NO | — | — | Unique institutional code (e.g., ADM-001, LIB-001, STU-2026-001). |
| 3 | `name` | `varchar(120)` | — | NO | — | — | Full display name of the user. |
| 4 | `email` | `varchar(120)` | UK | NO | — | — | Unique institutional email address used as the login ID. |
| 5 | `password_hash` | `varchar(255)` | — | NO | — | — | 60-character Bcrypt password hash generated via password_hash(). |
| 6 | `role` | `enum('admin','librarian','student')` | — | NO | `student` | — | RBAC role discriminator: admin, librarian, or student. |
| 7 | `avatar` | `varchar(255)` | — | YES | `NULL` | — | Optional avatar filename/path. |
| 8 | `phone` | `varchar(25)` | — | YES | `NULL` | — | Optional contact phone number. |
| 9 | `status` | `enum('active','inactive','suspended')` | — | NO | `active` | — | Account lifecycle status (active, inactive, suspended). |
| 10 | `created_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED` | Record creation timestamp. |
| 11 | `updated_at` | `timestamp` | — | YES | `CURRENT_TIMESTAMP` | `DEFAULT_GENERATED on update CURRENT_TIMESTAMP` | Last modification timestamp (auto-updated). |

## 4. Primary Key and Foreign Key Details

### Primary Keys (24)

Every table in `Library` uses a single-column surrogate key `id INT NOT NULL AUTO_INCREMENT PRIMARY KEY`.

### Foreign Keys (35)

| # | Child Table | Constraint Name | FK Column | Parent Table | Parent Column | ON UPDATE | ON DELETE |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `activity_logs` | `fk_log_user` | `user_id` | `users` | `id` | `NO ACTION` | `SET NULL` |
| 2 | `book_authors` | `fk_author_book` | `book_id` | `books` | `id` | `NO ACTION` | `CASCADE` |
| 3 | `book_copies` | `fk_copy_book` | `book_id` | `books` | `id` | `NO ACTION` | `CASCADE` |
| 4 | `book_reviews` | `fk_rev_book` | `book_id` | `books` | `id` | `NO ACTION` | `CASCADE` |
| 5 | `book_reviews` | `fk_rev_user` | `user_id` | `users` | `id` | `NO ACTION` | `CASCADE` |
| 6 | `books` | `fk_book_category` | `category_id` | `book_categories` | `id` | `NO ACTION` | `NO ACTION` |
| 7 | `catalog_searches` | `fk_search_user` | `user_id` | `users` | `id` | `NO ACTION` | `SET NULL` |
| 8 | `digital_resources` | `fk_dr_category` | `category_id` | `book_categories` | `id` | `NO ACTION` | `NO ACTION` |
| 9 | `digital_resources` | `fk_dr_uploader` | `uploaded_by` | `users` | `id` | `NO ACTION` | `NO ACTION` |
| 10 | `fines` | `fk_fine_loan` | `loan_id` | `loans` | `id` | `NO ACTION` | `NO ACTION` |
| 11 | `fines` | `fk_fine_user` | `user_id` | `users` | `id` | `NO ACTION` | `NO ACTION` |
| 12 | `librarians` | `fk_librarian_user` | `user_id` | `users` | `id` | `NO ACTION` | `CASCADE` |
| 13 | `loans` | `fk_loan_book` | `book_id` | `books` | `id` | `NO ACTION` | `NO ACTION` |
| 14 | `loans` | `fk_loan_copy` | `copy_id` | `book_copies` | `id` | `NO ACTION` | `NO ACTION` |
| 15 | `loans` | `fk_loan_issuer` | `issued_by` | `users` | `id` | `NO ACTION` | `NO ACTION` |
| 16 | `loans` | `fk_loan_receiver` | `returned_to` | `users` | `id` | `NO ACTION` | `NO ACTION` |
| 17 | `loans` | `fk_loan_user` | `user_id` | `users` | `id` | `NO ACTION` | `NO ACTION` |
| 18 | `notifications` | `fk_notif_user` | `user_id` | `users` | `id` | `NO ACTION` | `CASCADE` |
| 19 | `payments` | `fk_pay_collector` | `collected_by` | `users` | `id` | `NO ACTION` | `NO ACTION` |
| 20 | `payments` | `fk_pay_fine` | `fine_id` | `fines` | `id` | `NO ACTION` | `NO ACTION` |
| 21 | `payments` | `fk_pay_user` | `user_id` | `users` | `id` | `NO ACTION` | `NO ACTION` |
| 22 | `reading_list_items` | `fk_item_book` | `book_id` | `books` | `id` | `NO ACTION` | `CASCADE` |
| 23 | `reading_list_items` | `fk_item_list` | `list_id` | `reading_lists` | `id` | `NO ACTION` | `CASCADE` |
| 24 | `reading_lists` | `fk_list_user` | `user_id` | `users` | `id` | `NO ACTION` | `CASCADE` |
| 25 | `reading_progress` | `fk_rp_book` | `book_id` | `books` | `id` | `NO ACTION` | `NO ACTION` |
| 26 | `reading_progress` | `fk_rp_path` | `study_path_id` | `study_paths` | `id` | `NO ACTION` | `CASCADE` |
| 27 | `reading_progress` | `fk_rp_user` | `user_id` | `users` | `id` | `NO ACTION` | `CASCADE` |
| 28 | `reservations` | `fk_res_book` | `book_id` | `books` | `id` | `NO ACTION` | `NO ACTION` |
| 29 | `reservations` | `fk_res_copy` | `reserved_copy_id` | `book_copies` | `id` | `NO ACTION` | `SET NULL` |
| 30 | `reservations` | `fk_res_user` | `user_id` | `users` | `id` | `NO ACTION` | `NO ACTION` |
| 31 | `seat_reservations` | `fk_seat_res` | `seat_id` | `reading_room_seats` | `id` | `NO ACTION` | `NO ACTION` |
| 32 | `seat_reservations` | `fk_seat_user` | `user_id` | `users` | `id` | `NO ACTION` | `NO ACTION` |
| 33 | `students` | `fk_student_user` | `user_id` | `users` | `id` | `NO ACTION` | `CASCADE` |
| 34 | `study_path_books` | `fk_spb_book` | `book_id` | `books` | `id` | `NO ACTION` | `NO ACTION` |
| 35 | `study_path_books` | `fk_spb_path` | `study_path_id` | `study_paths` | `id` | `NO ACTION` | `CASCADE` |

## 5. Relationship Explanations & 6. Cardinality Explanations

1. **One-to-One (1:1) — 3 Foreign-Key Enforced Relationships:**
   - `users` (1) ↔ `students` (0..1) via `students.user_id` (`UNIQUE`): A user with `role='student'` has one student academic profile; admin/librarian users have none.
   - `users` (1) ↔ `librarians` (0..1) via `librarians.user_id` (`UNIQUE`): A user with `role='librarian'` has one staff profile.
   - `loans` (1) ↔ `fines` (0..1) via `fines.loan_id` (`UNIQUE`): At most one fine assessment row is created per overdue loan.
2. **One-to-Many (1:N) — 32 Foreign-Key Enforced Relationships:**
   - `users` acts as the central identity parent for `notifications`, `activity_logs` (optional `0..1`), `catalog_searches` (optional `0..1`), `loans` (`user_id`, `issued_by`, optional `returned_to`), `reservations`, `fines`, `payments` (`user_id`, `collected_by`), `digital_resources` (`uploaded_by`), `reading_lists`, `reading_progress`, `book_reviews`, and `seat_reservations`.
   - `books` acts as the central bibliographic parent for `book_authors`, `book_copies`, `loans`, `reservations`, `study_path_books`, `reading_progress`, `reading_list_items`, and `book_reviews`.
   - `book_categories` classifies `books` and `digital_resources`.
   - `book_copies` tracks physical items checked out in `loans` and optionally assigned in `reservations.reserved_copy_id`.
   - `fines` links to `payments` (`1:N` allowing installment/settlement records at the DB level).
   - `reading_room_seats` links to `seat_reservations` (`1:N` across dates and time slots).

*Detailed analysis of every single relationship is provided in [table_relationships.md](file:///e:/library_system/database_documentation/table_relationships.md).*

## 7. Junction & Associative Table Explanations

| Table | Connects | Unique Business Key | Extra Attributes & Purpose |
| :--- | :--- | :--- | :--- |
| `study_path_books` | `study_paths` ↔ `books` | `uk_sp_book(study_path_id, book_id)` | Resolves M:N roadmap membership; adds `level`, `step_number`, `key_topics`, `recommended_duration_days`. |
| `reading_list_items` | `reading_lists` ↔ `books` | `uk_list_book(list_id, book_id)` | Resolves M:N personal shelf membership; adds `added_at`. |
| `reading_progress` | `users` ↔ `study_paths` ↔ `books` | `uk_user_path_book(user_id, study_path_id, book_id)` | Ternary associative tracker storing `status`, `notes`, `completed_at`, `updated_at`. |
| `loans` | `users` ↔ `book_copies` ↔ `books` | `loan_code` (unique) | Transactional circulation event tying borrower, issuer, receiver, copy, and title with dates/status. |
| `reservations` | `users` ↔ `books` (opt. `book_copies`) | None (queue tracked via `queue_position`) | Associative waitlist hold request linking student to requested title and optional held copy. |
| `seat_reservations` | `users` ↔ `reading_room_seats` | `reservation_code` (unique) | Associative time-slot booking tying student to physical workstation per date/window. |
| `book_reviews` | `users` ↔ `books` | None | Associative feedback table with `CHECK (rating BETWEEN 1 AND 5)`. |

## 8. Database Constraints and Indexes

| Table | Index / Constraint Name | Type | Unique? | Columns |
| :--- | :--- | :--- | :---: | :--- |
| `activity_logs` | `PRIMARY` | `BTREE` | Yes | `id` |
| `activity_logs` | `fk_log_user` | `BTREE` | No | `user_id` |
| `activity_logs` | `idx_log_created` | `BTREE` | No | `created_at` |
| `activity_logs` | `idx_log_module` | `BTREE` | No | `module` |
| `book_authors` | `PRIMARY` | `BTREE` | Yes | `id` |
| `book_authors` | `fk_author_book` | `BTREE` | No | `book_id` |
| `book_authors` | `idx_author_name` | `BTREE` | No | `author_name` |
| `book_categories` | `PRIMARY` | `BTREE` | Yes | `id` |
| `book_categories` | `name` | `BTREE` | Yes | `name` |
| `book_categories` | `slug` | `BTREE` | Yes | `slug` |
| `book_copies` | `PRIMARY` | `BTREE` | Yes | `id` |
| `book_copies` | `barcode_copy_id` | `BTREE` | Yes | `barcode_copy_id` |
| `book_copies` | `fk_copy_book` | `BTREE` | No | `book_id` |
| `book_copies` | `idx_copy_barcode` | `BTREE` | No | `barcode_copy_id` |
| `book_copies` | `idx_copy_status` | `BTREE` | No | `status` |
| `book_copies` | `qr_token` | `BTREE` | Yes | `qr_token` |
| `book_reviews` | `PRIMARY` | `BTREE` | Yes | `id` |
| `book_reviews` | `fk_rev_book` | `BTREE` | No | `book_id` |
| `book_reviews` | `fk_rev_user` | `BTREE` | No | `user_id` |
| `book_reviews` | `book_reviews_chk_1` | `CHECK` | — | `(`rating` between 1 and 5)` |
| `books` | `PRIMARY` | `BTREE` | Yes | `id` |
| `books` | `fk_book_category` | `BTREE` | No | `category_id` |
| `books` | `idx_book_isbn` | `BTREE` | No | `isbn` |
| `books` | `idx_book_title` | `BTREE` | No | `title` |
| `books` | `isbn` | `BTREE` | Yes | `isbn` |
| `catalog_searches` | `PRIMARY` | `BTREE` | Yes | `id` |
| `catalog_searches` | `fk_search_user` | `BTREE` | No | `user_id` |
| `catalog_searches` | `idx_search_query` | `BTREE` | No | `search_query` |
| `digital_resources` | `PRIMARY` | `BTREE` | Yes | `id` |
| `digital_resources` | `fk_dr_category` | `BTREE` | No | `category_id` |
| `digital_resources` | `fk_dr_uploader` | `BTREE` | No | `uploaded_by` |
| `fines` | `PRIMARY` | `BTREE` | Yes | `id` |
| `fines` | `fk_fine_user` | `BTREE` | No | `user_id` |
| `fines` | `idx_fine_status` | `BTREE` | No | `status` |
| `fines` | `loan_id` | `BTREE` | Yes | `loan_id` |
| `librarians` | `PRIMARY` | `BTREE` | Yes | `id` |
| `librarians` | `employee_code` | `BTREE` | Yes | `employee_code` |
| `librarians` | `user_id` | `BTREE` | Yes | `user_id` |
| `library_settings` | `PRIMARY` | `BTREE` | Yes | `id` |
| `library_settings` | `setting_key` | `BTREE` | Yes | `setting_key` |
| `loans` | `PRIMARY` | `BTREE` | Yes | `id` |
| `loans` | `fk_loan_book` | `BTREE` | No | `book_id` |
| `loans` | `fk_loan_copy` | `BTREE` | No | `copy_id` |
| `loans` | `fk_loan_issuer` | `BTREE` | No | `issued_by` |
| `loans` | `fk_loan_receiver` | `BTREE` | No | `returned_to` |
| `loans` | `fk_loan_user` | `BTREE` | No | `user_id` |
| `loans` | `idx_loan_due` | `BTREE` | No | `due_date` |
| `loans` | `idx_loan_status` | `BTREE` | No | `status` |
| `loans` | `loan_code` | `BTREE` | Yes | `loan_code` |
| `notifications` | `PRIMARY` | `BTREE` | Yes | `id` |
| `notifications` | `idx_notif_unread` | `BTREE` | No | `user_id`, `is_read` |
| `payments` | `PRIMARY` | `BTREE` | Yes | `id` |
| `payments` | `fk_pay_collector` | `BTREE` | No | `collected_by` |
| `payments` | `fk_pay_fine` | `BTREE` | No | `fine_id` |
| `payments` | `fk_pay_user` | `BTREE` | No | `user_id` |
| `payments` | `receipt_no` | `BTREE` | Yes | `receipt_no` |
| `reading_list_items` | `PRIMARY` | `BTREE` | Yes | `id` |
| `reading_list_items` | `fk_item_book` | `BTREE` | No | `book_id` |
| `reading_list_items` | `uk_list_book` | `BTREE` | Yes | `list_id`, `book_id` |
| `reading_lists` | `PRIMARY` | `BTREE` | Yes | `id` |
| `reading_lists` | `fk_list_user` | `BTREE` | No | `user_id` |
| `reading_progress` | `PRIMARY` | `BTREE` | Yes | `id` |
| `reading_progress` | `fk_rp_book` | `BTREE` | No | `book_id` |
| `reading_progress` | `fk_rp_path` | `BTREE` | No | `study_path_id` |
| `reading_progress` | `uk_user_path_book` | `BTREE` | Yes | `user_id`, `study_path_id`, `book_id` |
| `reading_room_seats` | `PRIMARY` | `BTREE` | Yes | `id` |
| `reading_room_seats` | `seat_number` | `BTREE` | Yes | `seat_number` |
| `reservations` | `PRIMARY` | `BTREE` | Yes | `id` |
| `reservations` | `fk_res_book` | `BTREE` | No | `book_id` |
| `reservations` | `fk_res_copy` | `BTREE` | No | `reserved_copy_id` |
| `reservations` | `fk_res_user` | `BTREE` | No | `user_id` |
| `reservations` | `idx_res_status` | `BTREE` | No | `status` |
| `seat_reservations` | `PRIMARY` | `BTREE` | Yes | `id` |
| `seat_reservations` | `fk_seat_user` | `BTREE` | No | `user_id` |
| `seat_reservations` | `idx_seat_slot` | `BTREE` | No | `seat_id`, `booking_date`, `time_slot_start`, `time_slot_end`, `status` |
| `seat_reservations` | `reservation_code` | `BTREE` | Yes | `reservation_code` |
| `students` | `PRIMARY` | `BTREE` | Yes | `id` |
| `students` | `admission_no` | `BTREE` | Yes | `admission_no` |
| `students` | `qr_token` | `BTREE` | Yes | `qr_token` |
| `students` | `user_id` | `BTREE` | Yes | `user_id` |
| `study_path_books` | `PRIMARY` | `BTREE` | Yes | `id` |
| `study_path_books` | `fk_spb_book` | `BTREE` | No | `book_id` |
| `study_path_books` | `idx_sp_order` | `BTREE` | No | `study_path_id`, `step_number` |
| `study_path_books` | `uk_sp_book` | `BTREE` | Yes | `study_path_id`, `book_id` |
| `study_paths` | `PRIMARY` | `BTREE` | Yes | `id` |
| `study_paths` | `slug` | `BTREE` | Yes | `slug` |
| `users` | `PRIMARY` | `BTREE` | Yes | `id` |
| `users` | `email` | `BTREE` | Yes | `email` |
| `users` | `idx_user_email` | `BTREE` | No | `email` |
| `users` | `idx_user_role` | `BTREE` | No | `role` |
| `users` | `user_code` | `BTREE` | Yes | `user_code` |

## 9. Important Business Rules Implemented in the Database & Application

1. **Physical Copy Granularity:** `books` stores metadata and counters (`total_copies`, `available_copies`), while `book_copies` tracks every physical copy (`barcode_copy_id`, `qr_token`, `rack_no`, `shelf_no`, `status`).
2. **Row-Level Locking During Circulation (`api/qr-circulation.php`, `librarian/issue-return.php`):** Uses `BEGIN` / `SELECT ... FOR UPDATE` on `book_copies` and `students` so a copy with `status != 'available'` cannot be issued twice concurrently and student borrowing quotas (`max_borrow_limit`) are strictly respected.
3. **Single Fine Per Loan:** `fines.loan_id` has a `UNIQUE` index (`ON DUPLICATE KEY UPDATE` in `api/qr-circulation.php`), ensuring at most one fine row per loan.
4. **Rating Bounds (`book_reviews`):** Database-level `CHECK (rating BETWEEN 1 AND 5)` prevents out-of-range ratings.
5. **Anti-Conflict Seat Reservations (`api/seat-booking.php`):** Transactional `FOR UPDATE` overlap queries on `(seat_id, booking_date, time_slot_start, time_slot_end, status)` and `(user_id, booking_date, ...)` prevent double-booking a desk or holding two seats at once.
6. **Cascading vs. Restrictive Deletes:** Child profile/personal tables (`students`, `librarians`, `notifications`, `reading_lists`, `reading_list_items`, `reading_progress`, `book_authors`, `book_copies`, `book_reviews`, `study_path_books`) cascade deletes, audit/search logs (`activity_logs`, `catalog_searches`) and `reservations.reserved_copy_id` set `NULL`, and financial/circulation records (`loans`, `fines`, `payments`, `seat_reservations`) block parent deletion (`NO ACTION`).

## 10. Important Relationships Implemented Through Application Logic (Inferred — No DB Foreign Key)

1. **`library_settings` → `fines` / `loans` / `students`:** `get_library_setting('daily_fine_rate')` in `config/app.php` drives `fines.amount` calculation during book return (`api/qr-circulation.php`, `librarian/issue-return.php`).
2. **`catalog_searches.search_query` ~> `books.title`:** `admin/demand.php` correlates search telemetry against books via `LOWER(search_query) LIKE CONCAT('%', LOWER(SUBSTRING_INDEX(b.title, ' ', 2)), '%')`.
3. **`reading_progress.(study_path_id, book_id)` ~> `study_path_books.(study_path_id, book_id)`:** `student/studypath.php` and `student/index.php` join these on `(study_path_id, book_id)`, though the DB enforces separate FKs to `study_paths.id` and `books.id` rather than a composite FK to `study_path_books`.
4. **`users.role` Specialization:** Application code links `role='student'` to `students` and `role='librarian'` to `librarians`, and joins `students` onto `loans.user_id`, `reservations.user_id`, `fines.user_id`, and `seat_reservations.user_id`.
5. **`notifications.link`:** Stores application route strings (e.g., `/student/my-books.php`) with no relational reference.

## 11. Missing Foreign Keys & Potential Database Design Issues

1. **Redundant `loans.book_id` Without Composite FK to `book_copies`:** `loans` references both `copy_id -> book_copies.id` and `book_id -> books.id`. Without a composite FK `(copy_id, book_id) -> book_copies(id, book_id)`, a bug could theoretically record a `book_id` that differs from the referenced copy's `book_id`.
2. **Denormalized `books.total_copies` and `books.available_copies` Without DB Triggers:** Counters are updated solely in PHP code; manual SQL edits or partial bugs can cause drift from `COUNT(*) FROM book_copies`.
3. **Missing Composite FK on `reading_progress` → `study_path_books`:** Allows inserting progress for a book that is not actually part of that StudyPath.
4. **Duplicate Indexes on Unique Columns:** Several tables define both an implicit `UNIQUE` index and an explicit secondary non-unique `INDEX` on the exact same column (`users.email` + `idx_user_email`, `books.isbn` + `idx_book_isbn`, `book_copies.barcode_copy_id` + `idx_copy_barcode`), adding unnecessary write overhead.
5. **No Database-Level Overlap/Uniqueness Guard on `seat_reservations` or `reservations`:** Double-booking prevention relies entirely on PHP `FOR UPDATE` transactions (`api/seat-booking.php`), and duplicate active holds on the same book by the same student are prevented only in PHP (`student/catalog.php`).
6. **Mixed `TIMESTAMP` vs `DATETIME` Columns:** `created_at`/`updated_at` use `TIMESTAMP` (2038 limit) while `issue_date`/`due_date`/`return_date`/`payment_date` use `DATETIME`.
7. **Unused Tables & Orphan Drop:** `reading_lists`, `reading_list_items`, and `book_reviews` have no PHP implementation; `database/schema.sql` drops `reservation_queue` (`DROP TABLE IF EXISTS reservation_queue`) without creating it.
