-- ========================================================================
-- LIBRIX - Realistic Academic Seed Data
-- Database: Library
-- ========================================================================

USE `Library`;

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------------------
-- 1. Library Policies / Settings
-- ------------------------------------------------------------------------
INSERT INTO `library_settings` (`setting_key`, `setting_value`, `setting_group`, `description`) VALUES
('library_name', 'LIBRIX Central Academic Library', 'general', 'Official name of the academic institution library'),
('institution_name', 'Institute of Engineering & Technology', 'general', 'Parent college or university'),
('academic_year', '2026-2027', 'general', 'Current operating academic year'),
('max_borrow_limit_student', '4', 'circulation', 'Maximum concurrent books borrowed per student'),
('default_loan_days', '14', 'circulation', 'Standard loan duration in days'),
('daily_fine_rate', '2.00', 'fines', 'Overdue fine charge per day (currency units)'),
('max_renewals_allowed', '2', 'circulation', 'Maximum times a non-reserved book can be renewed'),
('reservation_expiry_hours', '48', 'reservations', 'Hours a reserved copy is held before notifying next in queue'),
('reading_room_open_time', '08:00', 'reading_room', 'Reading room daily opening time'),
('reading_room_close_time', '22:00', 'reading_room', 'Reading room daily closing time');

-- ------------------------------------------------------------------------
-- 2. Users (Admin, Librarian, Students)
-- Passwords:
-- Admin: Admin@123
-- Librarian: Librarian@123
-- Students: Student@123
-- ------------------------------------------------------------------------
INSERT INTO `users` (`id`, `user_code`, `name`, `email`, `password_hash`, `role`, `avatar`, `phone`, `status`) VALUES
(1, 'ADM-001', 'Dr. Alistair Vance', 'admin@librix.edu', '$2y$10$Ia2AwHiGvvcyNB99HzT89uBLszxDtcKmmQSiNLUrHEugT2KnH0dL2', 'admin', 'avatar-admin.png', '+1 (555) 019-2831', 'active'),
(2, 'LIB-001', 'Eleanor Bennett', 'librarian@librix.edu', '$2y$10$MqhaniAnat8n8wmOml99neWlTo.VVoriOujwNfuzM2CL.4zqAdWsu', 'librarian', 'avatar-lib.png', '+1 (555) 019-2832', 'active'),
(3, 'LIB-002', 'Marcus Wright', 'marcus.lib@librix.edu', '$2y$10$MqhaniAnat8n8wmOml99neWlTo.VVoriOujwNfuzM2CL.4zqAdWsu', 'librarian', 'avatar-lib2.png', '+1 (555) 019-2833', 'active'),
(4, 'STU-2026-001', 'Alex Rivera', 'student1@librix.edu', '$2y$10$oqs7BzEPNEwJhQw546fFw.5taUofeynvVhUb1houQFE4RAebNZ7JK', 'student', 'avatar-stu1.png', '+1 (555) 019-4411', 'active'),
(5, 'STU-2026-002', 'Sophia Chen', 'student2@librix.edu', '$2y$10$oqs7BzEPNEwJhQw546fFw.5taUofeynvVhUb1houQFE4RAebNZ7JK', 'student', 'avatar-stu2.png', '+1 (555) 019-4422', 'active'),
(6, 'STU-2026-003', 'Rohan Sharma', 'student3@librix.edu', '$2y$10$oqs7BzEPNEwJhQw546fFw.5taUofeynvVhUb1houQFE4RAebNZ7JK', 'student', 'avatar-stu3.png', '+1 (555) 019-4433', 'active');

-- ------------------------------------------------------------------------
-- 3. Staff & Student Sub-profiles
-- ------------------------------------------------------------------------
INSERT INTO `librarians` (`id`, `user_id`, `employee_code`, `designation`) VALUES
(1, 2, 'EMP-LIB-01', 'Head Circulation Librarian'),
(2, 3, 'EMP-LIB-02', 'Catalog & Digital Archivist');

INSERT INTO `students` (`id`, `user_id`, `admission_no`, `department`, `semester`, `max_borrow_limit`, `qr_token`) VALUES
(1, 4, 'ADM/CS/2026/041', 'Computer Science & Engineering', 6, 4, 'QR-STU-4-ALEXRIVERA-7A8B9C'),
(2, 5, 'ADM/IT/2026/112', 'Information Technology', 4, 4, 'QR-STU-5-SOPHIACHEN-1D2E3F'),
(3, 6, 'ADM/AI/2026/088', 'Artificial Intelligence & Data Science', 2, 4, 'QR-STU-6-ROHANSHAR-4G5H6J');

-- ------------------------------------------------------------------------
-- 4. Book Categories
-- ------------------------------------------------------------------------
INSERT INTO `book_categories` (`id`, `name`, `slug`, `description`, `icon`) VALUES
(1, 'Software Engineering & Architecture', 'software-engineering', 'Clean architecture, design patterns, testing, and agile methodologies.', 'cpu'),
(2, 'Computer Science Fundamentals', 'computer-science', 'Core discrete structures, OS, databases, and network architectures.', 'binary'),
(3, 'Algorithms & Data Structures', 'algorithms', 'Complexity analysis, sorting, graph algorithms, and competitive problem solving.', 'git-merge'),
(4, 'Programming Languages', 'programming-languages', 'In-depth mastery of Java, Python, C++, Go, and modern systems programming.', 'code'),
(5, 'Data Science & Machine Learning', 'data-science-ai', 'Machine learning foundations, deep learning, statistical modeling, and data pipelines.', 'sparkles'),
(6, 'System Design & Distributed Systems', 'distributed-systems', 'Cloud infrastructure, high scalability, microservices, and distributed persistence.', 'server');

-- ------------------------------------------------------------------------
-- 5. Master Books
-- ------------------------------------------------------------------------
INSERT INTO `books` (`id`, `isbn`, `title`, `subtitle`, `category_id`, `publisher`, `publication_year`, `edition`, `language`, `pages`, `description`, `cover_image`, `total_copies`, `available_copies`) VALUES
(1, '9780132350884', 'Clean Code', 'A Handbook of Agile Software Craftsmanship', 1, 'Prentice Hall', 2008, '1st Edition', 'English', 464, 'Even bad code can function. But if code isn''t clean, it can bring a development organization to its knees. Every year, countless hours and significant resources are lost because of poorly written code. Clean Code teaches meaningful naming, function design, unit tests, and refactoring.', 'clean-code.jpg', 4, 3),
(2, '9780262033848', 'Introduction to Algorithms', 'A Comprehensive Contemporary Introduction (CLRS)', 3, 'MIT Press', 2009, '3rd Edition', 'English', 1312, 'The standard textbook for algorithm courses worldwide. Covers divide-and-conquer, dynamic programming, greedy algorithms, advanced graph traversal, and NP-completeness with mathematical rigor.', 'clrs.jpg', 3, 1),
(3, '9781449373320', 'Designing Data-Intensive Applications', 'The Big Ideas Behind Reliable, Scalable, and Maintainable Systems', 6, 'O''Reilly Media', 2017, '1st Edition', 'English', 616, 'Data is at the center of many challenges in system design today. Difficult issues need to be figured out, such as scalability, consistency, reliability, efficiency, and maintainability. Martin Kleppmann helps navigate this diverse and fast-changing landscape of technologies for processing and storing data.', 'ddia.jpg', 4, 2),
(4, '9780596009205', 'Head First Java', 'A Brain-Friendly Guide to Object-Oriented Programming', 4, 'O''Reilly Media', 2022, '3rd Edition', 'English', 752, 'A complete object-oriented (OO) programmer’s journey with Java. Head First Java combines puzzles, strong visuals, mysteries, and soul-searching interviews with famous Java objects to engage your mind.', 'head-first-java.jpg', 4, 3),
(5, '9780134685991', 'Effective Java', 'Best Practices for the Java Platform', 4, 'Addison-Wesley', 2018, '3rd Edition', 'English', 412, 'The definitive guide to Java platform best practices by Joshua Bloch. Covers lambdas, streams, generics, enums, concurrency utilities, and serialization with 90 indispensable rules of thumb.', 'effective-java.jpg', 3, 2),
(6, '9780984782857', 'Cracking the Coding Interview', '189 Programming Questions and Solutions', 3, 'CareerCup', 2015, '6th Edition', 'English', 687, '189 programming questions and solutions: from basic algorithms to tricky brain teasers. Learn how to uncover hints, solve big-O complexities, and ace top-tier software engineering interviews.', 'cracking-coding.jpg', 3, 2),
(7, '9780136042594', 'Artificial Intelligence: A Modern Approach', 'The Definitive Contemporary AI Reference', 5, 'Pearson', 2020, '4th Edition', 'English', 1136, 'The most comprehensive, up-to-date introduction to the theory and practice of artificial intelligence. Used in over 1,400 universities across 128 countries.', 'aima.jpg', 2, 1),
(8, '9781593279288', 'Python Crash Course', 'A Hands-On, Project-Based Introduction to Programming', 4, 'No Starch Press', 2019, '2nd Edition', 'English', 544, 'A fast-paced, thorough introduction to Python that will have you writing programs, solving problems, and making things that work in no time. Perfect launchpad for data science and web development.', 'python-crash.jpg', 4, 4),
(9, '9780133594140', 'Computer Networking: A Top-Down Approach', 'Focusing on the Internet and Essential Principles', 2, 'Pearson', 2021, '8th Edition', 'English', 864, 'Motivates students with its unique top-down approach, beginning with application-layer paradigms and working down toward the physical layer, emphasizing real-world Internet protocols.', 'networking.jpg', 3, 3),
(10, '9780135957059', 'The Pragmatic Programmer', 'Your Journey to Mastery', 1, 'Addison-Wesley', 2019, '20th Anniversary Edition', 'English', 352, 'One of the most significant books on modern software engineering. Teaches pragmatic approaches to career management, technical debt, orthogonal design, and continuous refactoring.', 'pragmatic-programmer.jpg', 3, 2);

-- ------------------------------------------------------------------------
-- 6. Book Authors
-- ------------------------------------------------------------------------
INSERT INTO `book_authors` (`book_id`, `author_name`, `is_primary`) VALUES
(1, 'Robert C. Martin ("Uncle Bob")', 1),
(2, 'Thomas H. Cormen', 1),
(2, 'Charles E. Leiserson', 0),
(2, 'Ronald L. Rivest', 0),
(2, 'Clifford Stein', 0),
(3, 'Martin Kleppmann', 1),
(4, 'Kathy Sierra', 1),
(4, 'Bert Bates', 0),
(4, 'Trisha Gee', 0),
(5, 'Joshua Bloch', 1),
(6, 'Gayle Laakmann McDowell', 1),
(7, 'Stuart Russell', 1),
(7, 'Peter Norvig', 0),
(8, 'Eric Matthes', 1),
(9, 'James F. Kurose', 1),
(9, 'Keith W. Ross', 0),
(10, 'David Thomas', 1),
(10, 'Andrew Hunt', 0);

-- ------------------------------------------------------------------------
-- 7. Physical Book Copies (Tracked individually with rack, shelf & QR)
-- ------------------------------------------------------------------------
INSERT INTO `book_copies` (`book_id`, `barcode_copy_id`, `rack_no`, `shelf_no`, `condition_status`, `status`, `qr_token`) VALUES
-- Clean Code (Book 1)
(1, 'CP-9780132350884-01', 'R-01', 'S-1', 'good', 'available', 'QR-BK-001-CP01-8A1B'),
(1, 'CP-9780132350884-02', 'R-01', 'S-1', 'good', 'available', 'QR-BK-001-CP02-8A2C'),
(1, 'CP-9780132350884-03', 'R-01', 'S-1', 'fair', 'issued',    'QR-BK-001-CP03-8A3D'),
(1, 'CP-9780132350884-04', 'R-01', 'S-1', 'good', 'available', 'QR-BK-001-CP04-8A4E'),

-- CLRS (Book 2)
(2, 'CP-9780262033848-01', 'R-02', 'S-3', 'good', 'available', 'QR-BK-002-CP01-9B1A'),
(2, 'CP-9780262033848-02', 'R-02', 'S-3', 'good', 'issued',    'QR-BK-002-CP02-9B2B'),
(2, 'CP-9780262033848-03', 'R-02', 'S-3', 'fair', 'issued',    'QR-BK-002-CP03-9B3C'),

-- DDIA (Book 3)
(3, 'CP-9781449373320-01', 'R-03', 'S-2', 'good', 'available', 'QR-BK-003-CP01-1C1D'),
(3, 'CP-9781449373320-02', 'R-03', 'S-2', 'good', 'available', 'QR-BK-003-CP02-1C2E'),
(3, 'CP-9781449373320-03', 'R-03', 'S-2', 'good', 'issued',    'QR-BK-003-CP03-1C3F'),
(3, 'CP-9781449373320-04', 'R-03', 'S-2', 'fair', 'issued',    'QR-BK-003-CP04-1C4G'),

-- Head First Java (Book 4)
(4, 'CP-9780596009205-01', 'R-01', 'S-4', 'good', 'available', 'QR-BK-004-CP01-2D1A'),
(4, 'CP-9780596009205-02', 'R-01', 'S-4', 'good', 'available', 'QR-BK-004-CP02-2D2B'),
(4, 'CP-9780596009205-03', 'R-01', 'S-4', 'good', 'available', 'QR-BK-004-CP03-2D3C'),
(4, 'CP-9780596009205-04', 'R-01', 'S-4', 'fair', 'issued',    'QR-BK-004-CP04-2D4D'),

-- Effective Java (Book 5)
(5, 'CP-9780134685991-01', 'R-01', 'S-4', 'good', 'available', 'QR-BK-005-CP01-3E1A'),
(5, 'CP-9780134685991-02', 'R-01', 'S-4', 'good', 'available', 'QR-BK-005-CP02-3E2B'),
(5, 'CP-9780134685991-03', 'R-01', 'S-4', 'good', 'issued',    'QR-BK-005-CP03-3E3C'),

-- Cracking the Coding Interview (Book 6)
(6, 'CP-9780984782857-01', 'R-02', 'S-1', 'good', 'available', 'QR-BK-006-CP01-4F1A'),
(6, 'CP-9780984782857-02', 'R-02', 'S-1', 'good', 'available', 'QR-BK-006-CP02-4F2B'),
(6, 'CP-9780984782857-03', 'R-02', 'S-1', 'fair', 'issued',    'QR-BK-006-CP03-4F3C'),

-- AI: A Modern Approach (Book 7)
(7, 'CP-9780136042594-01', 'R-04', 'S-2', 'good', 'available', 'QR-BK-007-CP01-5G1A'),
(7, 'CP-9780136042594-02', 'R-04', 'S-2', 'good', 'issued',    'QR-BK-007-CP02-5G2B'),

-- Python Crash Course (Book 8)
(8, 'CP-9781593279288-01', 'R-01', 'S-2', 'good', 'available', 'QR-BK-008-CP01-6H1A'),
(8, 'CP-9781593279288-02', 'R-01', 'S-2', 'good', 'available', 'QR-BK-008-CP02-6H2B'),
(8, 'CP-9781593279288-03', 'R-01', 'S-2', 'good', 'available', 'QR-BK-008-CP03-6H3C'),
(8, 'CP-9781593279288-04', 'R-01', 'S-2', 'good', 'available', 'QR-BK-008-CP04-6H4D'),

-- Networking (Book 9)
(9, 'CP-9780133594140-01', 'R-05', 'S-1', 'good', 'available', 'QR-BK-009-CP01-7J1A'),
(9, 'CP-9780133594140-02', 'R-05', 'S-1', 'good', 'available', 'QR-BK-009-CP02-7J2B'),
(9, 'CP-9780133594140-03', 'R-05', 'S-1', 'good', 'available', 'QR-BK-009-CP03-7J3C'),

-- Pragmatic Programmer (Book 10)
(10, 'CP-9780135957059-01', 'R-01', 'S-3', 'good', 'available', 'QR-BK-010-CP01-8K1A'),
(10, 'CP-9780135957059-02', 'R-01', 'S-3', 'good', 'available', 'QR-BK-010-CP02-8K2B'),
(10, 'CP-9780135957059-03', 'R-01', 'S-3', 'good', 'issued',    'QR-BK-010-CP03-8K3C');

-- ------------------------------------------------------------------------
-- 8. Circulation Loans (Active, Returned & Overdue)
-- ------------------------------------------------------------------------
INSERT INTO `loans` (`id`, `loan_code`, `copy_id`, `book_id`, `user_id`, `issued_by`, `issue_date`, `due_date`, `return_date`, `returned_to`, `status`, `renew_count`) VALUES
-- Active loan for Alex Rivera (Book 1, Copy 3)
(1, 'LN-2026-0001', 3, 1, 4, 2, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 9 DAY), NULL, NULL, 'active', 0),
-- Active loan for Alex Rivera (Book 3, Copy 3)
(2, 'LN-2026-0002', 10, 3, 4, 2, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_ADD(NOW(), INTERVAL 11 DAY), NULL, NULL, 'active', 0),
-- Active Overdue loan for Sophia Chen (Book 2, Copy 2) - overdue by 4 days
(3, 'LN-2026-0003', 6, 2, 5, 2, DATE_SUB(NOW(), INTERVAL 18 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY), NULL, NULL, 'overdue', 0),
-- Active loan for Sophia Chen (Book 5, Copy 3)
(4, 'LN-2026-0004', 19, 5, 5, 2, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 12 DAY), NULL, NULL, 'active', 0),
-- Active loan for Rohan Sharma (Book 7, Copy 2)
(5, 'LN-2026-0005', 24, 7, 6, 3, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 13 DAY), NULL, NULL, 'active', 0),
-- Active loan for Rohan Sharma (Book 10, Copy 3)
(6, 'LN-2026-0006', 32, 10, 6, 3, DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_ADD(NOW(), INTERVAL 8 DAY), NULL, NULL, 'active', 0),
-- Returned loan (Historical) for Alex Rivera
(7, 'LN-2026-0007', 25, 8, 4, 2, DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(NOW(), INTERVAL 21 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY), 2, 'returned', 0);

-- ------------------------------------------------------------------------
-- 9. Fines (Automated calculation link)
-- ------------------------------------------------------------------------
INSERT INTO `fines` (`id`, `loan_id`, `user_id`, `days_overdue`, `amount`, `status`) VALUES
(1, 3, 5, 4, 8.00, 'unpaid');

-- ------------------------------------------------------------------------
-- 10. Reservations & Waiting Queue
-- ------------------------------------------------------------------------
INSERT INTO `reservations` (`id`, `book_id`, `user_id`, `reserved_copy_id`, `reservation_date`, `queue_position`, `status`) VALUES
(1, 2, 4, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY), 1, 'pending'),
(2, 3, 6, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), 1, 'pending');

-- ------------------------------------------------------------------------
-- 11. USP 1: Smart StudyPaths
-- ------------------------------------------------------------------------
INSERT INTO `study_paths` (`id`, `title`, `slug`, `domain`, `description`, `icon`, `badge_name`, `is_published`) VALUES
(1, 'Full-Stack Software Engineering', 'software-engineering', 'Software Architecture & Scalability', 'From foundational clean code principles to high-performance distributed systems architecture.', 'layers', 'Master Architect', 1),
(2, 'Competitive Programming & Algorithms', 'competitive-programming', 'Algorithms & Technical Interviews', 'Master foundational complexity analysis, advanced dynamic programming, graph theory, and algorithmic problem-solving.', 'award', 'Algorithm Master', 1),
(3, 'Java Enterprise Architecture', 'java-enterprise', 'Enterprise Systems & High Concurrency', 'Master modern Java from object-oriented basics to JVM concurrency, effective patterns, and distributed persistence.', 'coffee', 'Java Specialist', 1);

INSERT INTO `study_path_books` (`study_path_id`, `book_id`, `level`, `step_number`, `key_topics`, `recommended_duration_days`) VALUES
-- Path 1: Software Engineering
(1, 1, 'beginner', 1, 'Clean code guidelines, meaningful naming, writing focused functions, unit testing', 14),
(1, 10, 'intermediate', 2, 'Pragmatic mindset, orthogonal design, refactoring, defensive coding', 14),
(1, 3, 'advanced', 3, 'Distributed systems, partitioning, replication, consensus, stream processing', 21),

-- Path 2: Algorithms
(2, 8, 'beginner', 1, 'Python basics, list comprehensions, control flow, functional concepts', 10),
(2, 2, 'intermediate', 2, 'Sorting, divide & conquer, dynamic programming, graph traversal', 28),
(2, 6, 'advanced', 3, 'Technical interview patterns, tree traversals, bit manipulation, DP optimization', 21),

-- Path 3: Java Enterprise
(3, 4, 'beginner', 1, 'Java syntax, classes, inheritance, polymorphism, exceptions, collections', 14),
(3, 5, 'intermediate', 2, 'Generics, lambdas, streams, defensive copying, concurrency utilities', 21),
(3, 3, 'advanced', 3, 'Data-intensive persistence, caching, transactions, fault tolerance', 21);

-- Student 4 enrolled in Path 1
INSERT INTO `reading_progress` (`user_id`, `study_path_id`, `book_id`, `status`, `notes`, `completed_at`) VALUES
(4, 1, 1, 'reading', 'Focusing on chapter 3: Functions and chapter 5: Formatting.', NULL),
(4, 1, 10, 'enrolled', NULL, NULL),
(4, 1, 3, 'enrolled', NULL, NULL);

-- ------------------------------------------------------------------------
-- 12. USP 3: Smart Reading Room Seats (24 modern workstations)
-- ------------------------------------------------------------------------
INSERT INTO `reading_room_seats` (`id`, `seat_number`, `room_section`, `has_power_socket`, `has_lan`, `is_active`) VALUES
-- Quiet Zone (A-01 to A-08)
(1, 'A-01', 'Quiet Zone', 1, 1, 1),
(2, 'A-02', 'Quiet Zone', 1, 1, 1),
(3, 'A-03', 'Quiet Zone', 1, 0, 1),
(4, 'A-04', 'Quiet Zone', 1, 0, 1),
(5, 'A-05', 'Quiet Zone', 0, 0, 1),
(6, 'A-06', 'Quiet Zone', 0, 0, 1),
(7, 'A-07', 'Quiet Zone', 1, 1, 1),
(8, 'A-08', 'Quiet Zone', 1, 1, 1),

-- Collaborative Zone (B-01 to B-08)
(9,  'B-01', 'Collaborative Zone', 1, 1, 1),
(10, 'B-02', 'Collaborative Zone', 1, 1, 1),
(11, 'B-03', 'Collaborative Zone', 1, 0, 1),
(12, 'B-04', 'Collaborative Zone', 1, 0, 1),
(13, 'B-05', 'Collaborative Zone', 1, 0, 1),
(14, 'B-06', 'Collaborative Zone', 1, 0, 1),
(15, 'B-07', 'Collaborative Zone', 1, 1, 1),
(16, 'B-08', 'Collaborative Zone', 1, 1, 1),

-- Research Hub (C-01 to C-08)
(17, 'C-01', 'Research Hub', 1, 1, 1),
(18, 'C-02', 'Research Hub', 1, 1, 1),
(19, 'C-03', 'Research Hub', 1, 1, 1),
(20, 'C-04', 'Research Hub', 1, 1, 1),
(21, 'C-05', 'Research Hub', 1, 1, 1),
(22, 'C-06', 'Research Hub', 1, 1, 1),
(23, 'C-07', 'Research Hub', 1, 1, 1),
(24, 'C-08', 'Research Hub', 1, 1, 1);

-- Sample Seat Reservation for Today
INSERT INTO `seat_reservations` (`id`, `reservation_code`, `seat_id`, `user_id`, `booking_date`, `time_slot_start`, `time_slot_end`, `status`) VALUES
(1, 'SEAT-RES-2026-001', 1, 4, CURRENT_DATE(), '14:00:00', '16:00:00', 'confirmed'),
(2, 'SEAT-RES-2026-002', 17, 5, CURRENT_DATE(), '10:00:00', '12:00:00', 'completed');

-- ------------------------------------------------------------------------
-- 13. Digital Resources (Courseware & Study Guides)
-- ------------------------------------------------------------------------
INSERT INTO `digital_resources` (`id`, `title`, `category_id`, `subject`, `description`, `file_path`, `file_size`, `file_type`, `uploaded_by`, `download_count`) VALUES
(1, 'Distributed Consensus Algorithms Quick Reference', 6, 'Distributed Systems', 'Comparative analysis of Paxos, Raft, and Zab consensus protocols.', 'resources/consensus-ref-2026.pdf', 2458900, 'application/pdf', 2, 42),
(2, 'Algorithmic Complexity & Big-O Cheat Sheet', 3, 'Data Structures', 'Summary tables of space and time complexities for standard data structures and sorting algorithms.', 'resources/big-o-summary.pdf', 1145200, 'application/pdf', 2, 118),
(3, 'Clean Architecture in Practice Guidebook', 1, 'Software Engineering', 'Step-by-step decoupling techniques for enterprise applications.', 'resources/clean-arch-guide.pdf', 3891000, 'application/pdf', 3, 67);

-- ------------------------------------------------------------------------
-- 14. Notifications
-- ------------------------------------------------------------------------
INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `is_read`, `link`) VALUES
(4, 'Welcome to LIBRIX!', 'Your digital smart library card has been generated. Explore the catalog and enroll in your first StudyPath.', 'general', 0, '/student/card.php'),
(4, 'Upcoming Due Date Reminder', 'Clean Code (Copy CP-9780132350884-03) is due in 9 days. You can renew online anytime if there are no waiting reservations.', 'due_reminder', 0, '/student/my-books.php'),
(5, 'Overdue Alert', 'Introduction to Algorithms (CLRS) is 4 days overdue. Please return to avoid increasing fine penalties.', 'overdue', 0, '/student/my-books.php'),
(6, 'StudyPath Recommended', 'Based on your interest in Artificial Intelligence, check out the AI & Machine Learning learning roadmap.', 'general', 0, '/student/studypath.php');

-- ------------------------------------------------------------------------
-- 15. Demand Intelligence Catalog Searches
-- ------------------------------------------------------------------------
INSERT INTO `catalog_searches` (`user_id`, `search_query`, `result_count`) VALUES
(4, 'clean architecture', 3),
(4, 'algorithms cormen', 1),
(5, 'machine learning deep', 2),
(5, 'system design interview', 4),
(6, 'operating systems concepts', 0),
(6, 'rust programming', 0),
(4, 'distributed systems', 2),
(5, 'data structures java', 3);

-- ------------------------------------------------------------------------
-- 16. Activity & Audit Logs
-- ------------------------------------------------------------------------
INSERT INTO `activity_logs` (`user_id`, `action`, `module`, `details`, `ip_address`) VALUES
(1, 'System Initialization', 'SYSTEM', 'LIBRIX system database initialized and seed loaded.', '127.0.0.1'),
(2, 'Issue Book Copy', 'CIRCULATION', 'Issued CP-9780132350884-03 to student Alex Rivera (STU-2026-001)', '127.0.0.1'),
(2, 'Issue Book Copy', 'CIRCULATION', 'Issued CP-9780262033848-02 to student Sophia Chen (STU-2026-002)', '127.0.0.1');

SET FOREIGN_KEY_CHECKS = 1;
