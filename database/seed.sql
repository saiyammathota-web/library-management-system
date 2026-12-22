-- ============================================================
-- Demo data for Library Management System
-- Password for all demo accounts: password
-- Hash verified with PHP password_verify('password', $2y$10$...)
-- ============================================================
USE lms_db;

INSERT INTO users (user_id, name, email, password_hash, role, status) VALUES
(1, 'System Admin', 'admin@library.com', '$2y$10$hq.FOxr8PRhx3Dc7OmMqI.TTI3shwt9V3cOYLVuHzFI2W9fjqn1M2', 'admin', 'active'),
(2, 'Libby Librarian', 'librarian@library.com', '$2y$10$hq.FOxr8PRhx3Dc7OmMqI.TTI3shwt9V3cOYLVuHzFI2W9fjqn1M2', 'librarian', 'active'),
(3, 'Mina Member', 'member@library.com', '$2y$10$hq.FOxr8PRhx3Dc7OmMqI.TTI3shwt9V3cOYLVuHzFI2W9fjqn1M2', 'member', 'active'),
(4, 'Rahul Member', 'rahul@library.com', '$2y$10$hq.FOxr8PRhx3Dc7OmMqI.TTI3shwt9V3cOYLVuHzFI2W9fjqn1M2', 'member', 'active');

INSERT INTO members (member_id, user_id, member_code, phone, address) VALUES
(1, 3, 'MEM-0001', '9876543210', '12 College Road, City'),
(2, 4, 'MEM-0002', '9123456780', '45 Hostel Lane, City');

INSERT INTO categories (category_id, name) VALUES
(1, 'Computer Science'),
(2, 'Mathematics'),
(3, 'Literature'),
(4, 'History'),
(5, 'Science');

INSERT INTO books (book_id, category_id, title, author, isbn, publisher, publish_year, total_copies, available_copies) VALUES
(1, 1, 'Database System Concepts', 'Abraham Silberschatz', '9780073523323', 'McGraw-Hill', 2019, 5, 4),
(2, 1, 'Clean Code', 'Robert C. Martin', '9780132350884', 'Prentice Hall', 2008, 3, 2),
(3, 2, 'Discrete Mathematics and Its Applications', 'Kenneth H. Rosen', '9780073383095', 'McGraw-Hill', 2012, 4, 4),
(4, 3, 'The Great Gatsby', 'F. Scott Fitzgerald', '9780743273565', 'Scribner', 2004, 2, 2),
(5, 4, 'A People''s History of the United States', 'Howard Zinn', '9780062397348', 'Harper', 2015, 2, 2),
(6, 5, 'A Brief History of Time', 'Stephen Hawking', '9780553380163', 'Bantam', 1998, 3, 3);

-- Loan 1: active (book 1: 5 total -> 4 available)
-- Loan 2: overdue (book 2: 3 total -> 2 available)
-- Loan 3: returned on time (book 4 available copies remain 2)
INSERT INTO loans (loan_id, book_id, member_id, issued_by_user_id, issue_date, due_date, return_date, status, fine_amount, notes) VALUES
(1, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), NULL, 'issued', 0.00, 'Sample active loan'),
(2, 2, 2, 2, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL, 'overdue', 0.00, 'Sample overdue loan'),
(3, 4, 1, 1, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'returned', 0.00, 'Returned on time');

INSERT INTO reservations (reservation_id, book_id, member_id, status, notes) VALUES
(1, 4, 2, 'pending', 'Member hold request');

INSERT INTO fines (fine_id, loan_id, member_id, amount, paid_status, paid_at) VALUES
(1, 2, 2, 60.00, 'unpaid', NULL);

INSERT INTO reminder_logs (loan_id, member_id, reminder_type, channel, recipient_email, message, sent_by_user_id) VALUES
(2, 2, 'overdue', 'system', 'rahul@library.com', 'Your borrowed book "Clean Code" is overdue. Please return it to the library.', 2);
