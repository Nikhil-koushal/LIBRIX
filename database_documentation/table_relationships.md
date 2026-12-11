# LIBRIX — Complete Table Relationships Reference

This document catalogs every foreign-key-enforced relationship (**35 FKs**: 3 One-to-One, 32 One-to-Many), logical Many-to-Many junction relationships, and application-logic (inferred) relationships in the live MySQL `Library` database.

## 1. Foreign Key Relationships (35 Verified Database FKs)

| # | Parent Table (PK) | Child Table (FK) | Constraint Name | Cardinality | Participation (Parent : Child) | Update / Delete Rules | Business Purpose |
| :---: | :--- | :--- | :--- | :---: | :--- | :--- | :--- |
| 1 | `users` (`id`) | `activity_logs` (`user_id`) | `fk_log_user` | **1:N** | Optional (0..1) : Optional (0..N) | `NO ACTION` / `SET NULL` | Identifies the actor who triggered an audited action (NULL if system/deleted user). |
| 2 | `books` (`id`) | `book_authors` (`book_id`) | `fk_author_book` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Stores one or more authors for each book title. |
| 3 | `books` (`id`) | `book_copies` (`book_id`) | `fk_copy_book` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Tracks individual physical copies belonging to a master book title. |
| 4 | `books` (`id`) | `book_reviews` (`book_id`) | `fk_rev_book` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Attaches student reviews to a master book title. |
| 5 | `users` (`id`) | `book_reviews` (`user_id`) | `fk_rev_user` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Identifies the user who authored the review. |
| 6 | `book_categories` (`id`) | `books` (`category_id`) | `fk_book_category` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Assigns each master book title to a primary discipline/category. |
| 7 | `users` (`id`) | `catalog_searches` (`user_id`) | `fk_search_user` | **1:N** | Optional (0..1) : Optional (0..N) | `NO ACTION` / `SET NULL` | Identifies the logged-in user who searched (NULL for guest searches). |
| 8 | `book_categories` (`id`) | `digital_resources` (`category_id`) | `fk_dr_category` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Categorizes each digital PDF resource by subject discipline. |
| 9 | `users` (`id`) | `digital_resources` (`uploaded_by`) | `fk_dr_uploader` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the staff user who uploaded the digital resource. |
| 10 | `loans` (`id`) | `fines` (`loan_id`) | `fk_fine_loan` | **1:1** | Mandatory (1) : Optional (0..1) | `NO ACTION` / `NO ACTION` | Links an overdue fine assessment 1:1 to the loan that triggered it. |
| 11 | `users` (`id`) | `fines` (`user_id`) | `fk_fine_user` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the student user who owes the overdue fine. |
| 12 | `users` (`id`) | `librarians` (`user_id`) | `fk_librarian_user` | **1:1** | Mandatory (1) : Optional (0..1) | `NO ACTION` / `CASCADE` | Links each librarian staff profile 1:1 to a central user account. |
| 13 | `books` (`id`) | `loans` (`book_id`) | `fk_loan_book` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Denormalized reference to the master book title for fast reporting/analytics. |
| 14 | `book_copies` (`id`) | `loans` (`copy_id`) | `fk_loan_copy` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the exact physical book copy checked out in a loan. |
| 15 | `users` (`id`) | `loans` (`issued_by`) | `fk_loan_issuer` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the librarian/admin who issued the copy. |
| 16 | `users` (`id`) | `loans` (`returned_to`) | `fk_loan_receiver` | **1:N** | Optional (0..1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the librarian/admin who processed the return (NULL while active). |
| 17 | `users` (`id`) | `loans` (`user_id`) | `fk_loan_user` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the borrowing student user. |
| 18 | `users` (`id`) | `notifications` (`user_id`) | `fk_notif_user` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Delivers in-app alerts to a specific user. |
| 19 | `users` (`id`) | `payments` (`collected_by`) | `fk_pay_collector` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the librarian/admin who collected the payment. |
| 20 | `fines` (`id`) | `payments` (`fine_id`) | `fk_pay_fine` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Links a cashier payment receipt to the settled fine record. |
| 21 | `users` (`id`) | `payments` (`user_id`) | `fk_pay_user` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the student user making the payment. |
| 22 | `books` (`id`) | `reading_list_items` (`book_id`) | `fk_item_book` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | References the book saved inside a reading list. |
| 23 | `reading_lists` (`id`) | `reading_list_items` (`list_id`) | `fk_item_list` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Connects items to a parent personal reading list. |
| 24 | `users` (`id`) | `reading_lists` (`user_id`) | `fk_list_user` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Associates custom reading lists with their student owner. |
| 25 | `books` (`id`) | `reading_progress` (`book_id`) | `fk_rp_book` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the StudyPath book whose status is tracked. |
| 26 | `study_paths` (`id`) | `reading_progress` (`study_path_id`) | `fk_rp_path` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Identifies the StudyPath being pursued. |
| 27 | `users` (`id`) | `reading_progress` (`user_id`) | `fk_rp_user` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Tracks which student owns the roadmap progress record. |
| 28 | `books` (`id`) | `reservations` (`book_id`) | `fk_res_book` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the book title requested on the waiting list. |
| 29 | `book_copies` (`id`) | `reservations` (`reserved_copy_id`) | `fk_res_copy` | **1:N** | Optional (0..1) : Optional (0..N) | `NO ACTION` / `SET NULL` | Optional specific physical copy held for pickup once returned. |
| 30 | `users` (`id`) | `reservations` (`user_id`) | `fk_res_user` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the student user holding a place in the waiting queue. |
| 31 | `reading_room_seats` (`id`) | `seat_reservations` (`seat_id`) | `fk_seat_res` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the reading room workstation reserved. |
| 32 | `users` (`id`) | `seat_reservations` (`user_id`) | `fk_seat_user` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | Identifies the user who booked the reading room seat. |
| 33 | `users` (`id`) | `students` (`user_id`) | `fk_student_user` | **1:1** | Mandatory (1) : Optional (0..1) | `NO ACTION` / `CASCADE` | Links each student academic profile 1:1 to a central user account. |
| 34 | `books` (`id`) | `study_path_books` (`book_id`) | `fk_spb_book` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `NO ACTION` | References the book recommended at that StudyPath step. |
| 35 | `study_paths` (`id`) | `study_path_books` (`study_path_id`) | `fk_spb_path` | **1:N** | Mandatory (1) : Optional (0..N) | `NO ACTION` / `CASCADE` | Maps ordered steps to a parent StudyPath roadmap. |

## 2. Logical Many-to-Many (M:N) Relationships via Junction / Associative Tables

MySQL implements M:N relationships through associative bridge tables:

1. **`study_paths` (M) ↔ (N) `books` via `study_path_books`**: A StudyPath contains many ordered books (`beginner`/`intermediate`/`advanced`), and a book (e.g., *Designing Data-Intensive Applications*) appears in multiple StudyPaths. Enforced by `uk_sp_book(study_path_id, book_id)`.
2. **`reading_lists` (M) ↔ (N) `books` via `reading_list_items`**: A personal list holds multiple books, and a book can belong to multiple lists. Enforced by `uk_list_book(list_id, book_id)`.
3. **`users` (M) ↔ (N) `study_paths` ↔ (P) `books` via `reading_progress`**: Tracks per-student completion across StudyPath books (`uk_user_path_book(user_id, study_path_id, book_id)`).
4. **`users` (M) ↔ (N) `reading_room_seats` via `seat_reservations`**: Users book multiple seats over time, and each seat serves many users across different dates/slots.
5. **`users` (M) ↔ (N) `books` via `loans`, `reservations`, and `book_reviews`**: Users borrow, reserve, and review many books over time.

## 3. Inferred Relationships Implemented in Application Logic (No Database FK)

| # | Source Entity / Field | Target Entity / Field | Where Implemented | Mechanism & Purpose |
| :---: | :--- | :--- | :--- | :--- |
| 1 | `library_settings.setting_value` (`daily_fine_rate`) | `fines.amount` | `config/app.php`, `api/qr-circulation.php`, `librarian/issue-return.php` | `get_library_setting('daily_fine_rate')` multiplies overdue days to compute `fines.amount` on book return. |
| 2 | `catalog_searches.search_query` | `books.title` | `admin/demand.php` (lines 24, 30) | Correlates search terms using `LOWER(search_query) LIKE CONCAT('%', LOWER(SUBSTRING_INDEX(b.title, ' ', 2)), '%')` to compute `demand_score`. |
| 3 | `reading_progress.(study_path_id, book_id)` | `study_path_books.(study_path_id, book_id)` | `student/studypath.php`, `student/index.php` | Joins progress to roadmap steps on `(study_path_id, book_id)` without a composite FK to `study_path_books`. |
| 4 | `users.role` (`'student'` / `'librarian'`) | `students` / `librarians` | `includes/auth.php`, `admin/users.php`, `auth/register.php` | Application enforces subtype creation/lookup by `users.role` (`Auth::user()` `LEFT JOIN`s both tables). |
| 5 | `loans.user_id` / `reservations.user_id` / `fines.user_id` / `seat_reservations.user_id` | `students.user_id` | `librarian/issue-return.php`, `librarian/reservations.php`, `librarian/fines.php`, `librarian/seats.php`, `api/qr-circulation.php` | FKs reference `users.id`, while PHP queries `INNER JOIN students ON students.user_id = users.id`, implicitly assuming borrowers/seat-holders have a `students` record. |
| 6 | `notifications.link` | Application PHP Routes | `student/index.php`, `api/qr-circulation.php`, `api/seat-booking.php` | Stores relative URL strings (e.g., `/student/my-books.php`, `/student/card.php`). |
| 7 | `loans.(copy_id, book_id)` | `book_copies.(id, book_id)` | `api/qr-circulation.php`, `librarian/issue-return.php` | PHP copies `book_copies.book_id` into `loans.book_id` inside transactions without a composite FK enforcing consistency. |

## 4. Self-Referencing Relationships

- **None (`0`)**: No table in `Library` contains a self-referencing foreign key.
