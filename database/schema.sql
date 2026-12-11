-- ========================================================================
-- LIBRIX - Smart Library & Learning Platform
-- Database Schema for MySQL 8.0+
-- Database: Library
-- ========================================================================

CREATE DATABASE IF NOT EXISTS `Library` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `Library`;

-- Disable Foreign Key checks temporarily for clean initialization
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `catalog_searches`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `book_reviews`;
DROP TABLE IF EXISTS `digital_resources`;
DROP TABLE IF EXISTS `seat_reservations`;
DROP TABLE IF EXISTS `reading_room_seats`;
DROP TABLE IF EXISTS `reading_progress`;
DROP TABLE IF EXISTS `study_path_books`;
DROP TABLE IF EXISTS `study_paths`;
DROP TABLE IF EXISTS `reading_list_items`;
DROP TABLE IF EXISTS `reading_lists`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `fines`;
DROP TABLE IF EXISTS `reservation_queue`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `loans`;
DROP TABLE IF EXISTS `book_copies`;
DROP TABLE IF EXISTS `book_authors`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `book_categories`;
DROP TABLE IF EXISTS `library_settings`;
DROP TABLE IF EXISTS `librarians`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------------------
-- 1. USERS: Central authentication & user registry
-- ------------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'librarian', 'student') NOT NULL DEFAULT 'student',
    `avatar` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(25) DEFAULT NULL,
    `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_user_role` (`role`),
    INDEX `idx_user_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 2. STUDENTS: Student-specific profiles & QR tokens
-- ------------------------------------------------------------------------
CREATE TABLE `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `admission_no` VARCHAR(50) NOT NULL UNIQUE,
    `department` VARCHAR(100) NOT NULL,
    `semester` INT NOT NULL DEFAULT 1,
    `max_borrow_limit` INT NOT NULL DEFAULT 4,
    `qr_token` VARCHAR(64) NOT NULL UNIQUE,
    CONSTRAINT `fk_student_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 3. LIBRARIANS: Staff information
-- ------------------------------------------------------------------------
CREATE TABLE `librarians` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `employee_code` VARCHAR(50) NOT NULL UNIQUE,
    `designation` VARCHAR(100) NOT NULL DEFAULT 'Librarian',
    CONSTRAINT `fk_librarian_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 4. BOOK CATEGORIES: Hierarchical category tree
-- ------------------------------------------------------------------------
CREATE TABLE `book_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT DEFAULT NULL,
    `icon` VARCHAR(50) DEFAULT 'book',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 5. BOOKS: Master bibliographic records
-- ------------------------------------------------------------------------
CREATE TABLE `books` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `isbn` VARCHAR(25) NOT NULL UNIQUE,
    `title` VARCHAR(255) NOT NULL,
    `subtitle` VARCHAR(255) DEFAULT NULL,
    `category_id` INT NOT NULL,
    `publisher` VARCHAR(150) DEFAULT NULL,
    `publication_year` INT DEFAULT NULL,
    `edition` VARCHAR(50) DEFAULT NULL,
    `language` VARCHAR(50) DEFAULT 'English',
    `pages` INT DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `cover_image` VARCHAR(255) DEFAULT NULL,
    `total_copies` INT NOT NULL DEFAULT 0,
    `available_copies` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_book_category` FOREIGN KEY (`category_id`) REFERENCES `book_categories` (`id`),
    INDEX `idx_book_title` (`title`),
    INDEX `idx_book_isbn` (`isbn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 6. BOOK AUTHORS: Support for multiple authors per book
-- ------------------------------------------------------------------------
CREATE TABLE `book_authors` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `book_id` INT NOT NULL,
    `author_name` VARCHAR(150) NOT NULL,
    `is_primary` TINYINT(1) DEFAULT 1,
    CONSTRAINT `fk_author_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
    INDEX `idx_author_name` (`author_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 7. BOOK COPIES: Physical inventory item tracking (Rack, Shelf, QR Token)
-- ------------------------------------------------------------------------
CREATE TABLE `book_copies` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `book_id` INT NOT NULL,
    `barcode_copy_id` VARCHAR(50) NOT NULL UNIQUE,
    `rack_no` VARCHAR(30) NOT NULL,
    `shelf_no` VARCHAR(30) NOT NULL,
    `condition_status` ENUM('new', 'good', 'fair', 'damaged', 'lost') DEFAULT 'good',
    `status` ENUM('available', 'issued', 'reserved', 'maintenance', 'lost') NOT NULL DEFAULT 'available',
    `qr_token` VARCHAR(64) NOT NULL UNIQUE,
    `added_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_copy_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
    INDEX `idx_copy_status` (`status`),
    INDEX `idx_copy_barcode` (`barcode_copy_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 8. LOANS: Circulation records
-- ------------------------------------------------------------------------
CREATE TABLE `loans` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `loan_code` VARCHAR(50) NOT NULL UNIQUE,
    `copy_id` INT NOT NULL,
    `book_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `issued_by` INT NOT NULL,
    `issue_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `due_date` DATETIME NOT NULL,
    `return_date` DATETIME DEFAULT NULL,
    `returned_to` INT DEFAULT NULL,
    `status` ENUM('active', 'returned', 'overdue', 'lost') NOT NULL DEFAULT 'active',
    `renew_count` INT NOT NULL DEFAULT 0,
    `max_renews` INT NOT NULL DEFAULT 2,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_loan_copy` FOREIGN KEY (`copy_id`) REFERENCES `book_copies` (`id`),
    CONSTRAINT `fk_loan_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
    CONSTRAINT `fk_loan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_loan_issuer` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_loan_receiver` FOREIGN KEY (`returned_to`) REFERENCES `users` (`id`),
    INDEX `idx_loan_status` (`status`),
    INDEX `idx_loan_due` (`due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 9. RESERVATIONS: Book holding & queue requests
-- ------------------------------------------------------------------------
CREATE TABLE `reservations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `book_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `reserved_copy_id` INT DEFAULT NULL,
    `reservation_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `queue_position` INT NOT NULL DEFAULT 1,
    `status` ENUM('pending', 'ready_for_pickup', 'fulfilled', 'cancelled', 'expired') NOT NULL DEFAULT 'pending',
    `notified_at` DATETIME DEFAULT NULL,
    `pickup_deadline` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_res_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
    CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_res_copy` FOREIGN KEY (`reserved_copy_id`) REFERENCES `book_copies` (`id`) ON DELETE SET NULL,
    INDEX `idx_res_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 10. FINES: Automated overdue fee assessments
-- ------------------------------------------------------------------------
CREATE TABLE `fines` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `loan_id` INT NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `days_overdue` INT NOT NULL DEFAULT 0,
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('unpaid', 'paid', 'waived') NOT NULL DEFAULT 'unpaid',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_fine_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`),
    CONSTRAINT `fk_fine_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    INDEX `idx_fine_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 11. PAYMENTS: Settlement records & cashier logs
-- ------------------------------------------------------------------------
CREATE TABLE `payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `receipt_no` VARCHAR(50) NOT NULL UNIQUE,
    `fine_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `amount_paid` DECIMAL(10,2) NOT NULL,
    `payment_method` ENUM('cash', 'card', 'online', 'upi') NOT NULL DEFAULT 'cash',
    `collected_by` INT NOT NULL,
    `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pay_fine` FOREIGN KEY (`fine_id`) REFERENCES `fines` (`id`),
    CONSTRAINT `fk_pay_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_pay_collector` FOREIGN KEY (`collected_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 12. NOTIFICATIONS: In-app student & staff notifications
-- ------------------------------------------------------------------------
CREATE TABLE `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('due_reminder', 'overdue', 'reservation', 'approval', 'announcement', 'general') NOT NULL DEFAULT 'general',
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `link` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_notif_unread` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 13. READING LISTS: Custom student collections & favorites
-- ------------------------------------------------------------------------
CREATE TABLE `reading_lists` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `is_public` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_list_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reading_list_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `list_id` INT NOT NULL,
    `book_id` INT NOT NULL,
    `added_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_item_list` FOREIGN KEY (`list_id`) REFERENCES `reading_lists` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_item_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_list_book` (`list_id`, `book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 14. SMART STUDYPATH: USP 1 Personalized Learning Roadmaps
-- ------------------------------------------------------------------------
CREATE TABLE `study_paths` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `domain` VARCHAR(100) NOT NULL,
    `description` TEXT NOT NULL,
    `icon` VARCHAR(50) DEFAULT 'compass',
    `badge_name` VARCHAR(100) DEFAULT 'Pathfinder',
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `study_path_books` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `study_path_id` INT NOT NULL,
    `book_id` INT NOT NULL,
    `level` ENUM('beginner', 'intermediate', 'advanced') NOT NULL,
    `step_number` INT NOT NULL,
    `key_topics` VARCHAR(255) NOT NULL,
    `recommended_duration_days` INT NOT NULL DEFAULT 14,
    CONSTRAINT `fk_spb_path` FOREIGN KEY (`study_path_id`) REFERENCES `study_paths` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_spb_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
    UNIQUE KEY `uk_sp_book` (`study_path_id`, `book_id`),
    INDEX `idx_sp_order` (`study_path_id`, `step_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reading_progress` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `study_path_id` INT NOT NULL,
    `book_id` INT NOT NULL,
    `status` ENUM('enrolled', 'reading', 'completed') NOT NULL DEFAULT 'enrolled',
    `notes` TEXT DEFAULT NULL,
    `completed_at` DATETIME DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rp_path` FOREIGN KEY (`study_path_id`) REFERENCES `study_paths` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rp_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
    UNIQUE KEY `uk_user_path_book` (`user_id`, `study_path_id`, `book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 15. SMART READING ROOM: USP 3 Seat Booking System
-- ------------------------------------------------------------------------
CREATE TABLE `reading_room_seats` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `seat_number` VARCHAR(20) NOT NULL UNIQUE,
    `room_section` ENUM('Quiet Zone', 'Collaborative Zone', 'Research Hub', 'Digital Lab') NOT NULL DEFAULT 'Quiet Zone',
    `has_power_socket` TINYINT(1) NOT NULL DEFAULT 1,
    `has_lan` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seat_reservations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `reservation_code` VARCHAR(50) NOT NULL UNIQUE,
    `seat_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `booking_date` DATE NOT NULL,
    `time_slot_start` TIME NOT NULL,
    `time_slot_end` TIME NOT NULL,
    `status` ENUM('confirmed', 'checked_in', 'completed', 'cancelled', 'expired') NOT NULL DEFAULT 'confirmed',
    `check_in_time` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_seat_res` FOREIGN KEY (`seat_id`) REFERENCES `reading_room_seats` (`id`),
    CONSTRAINT `fk_seat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
    INDEX `idx_seat_slot` (`seat_id`, `booking_date`, `time_slot_start`, `time_slot_end`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 16. DIGITAL RESOURCES: E-Library & Courseware PDFs
-- ------------------------------------------------------------------------
CREATE TABLE `digital_resources` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(200) NOT NULL,
    `category_id` INT NOT NULL,
    `subject` VARCHAR(100) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_size` INT NOT NULL DEFAULT 0,
    `file_type` VARCHAR(50) NOT NULL DEFAULT 'application/pdf',
    `uploaded_by` INT NOT NULL,
    `download_count` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_dr_category` FOREIGN KEY (`category_id`) REFERENCES `book_categories` (`id`),
    CONSTRAINT `fk_dr_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 17. REVIEWS & RATINGS: Student feedback
-- ------------------------------------------------------------------------
CREATE TABLE `book_reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `book_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `rating` INT NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
    `review_text` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rev_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 18. AUDIT & ACTIVITY LOGS: Security and system audit trail
-- ------------------------------------------------------------------------
CREATE TABLE `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `module` VARCHAR(50) NOT NULL,
    `details` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_log_module` (`module`),
    INDEX `idx_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 19. CATALOG SEARCH INTELLIGENCE: Tracking demand and query stats
-- ------------------------------------------------------------------------
CREATE TABLE `catalog_searches` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `search_query` VARCHAR(255) NOT NULL,
    `result_count` INT NOT NULL DEFAULT 0,
    `searched_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_search_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_search_query` (`search_query`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------
-- 20. LIBRARY SETTINGS: Dynamic administrative policies
-- ------------------------------------------------------------------------
CREATE TABLE `library_settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT NOT NULL,
    `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
    `description` VARCHAR(255) DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
