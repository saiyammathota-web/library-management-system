# Library Management System (PHP + MySQL)

A database-focused Library Management System website built with **PHP (PDO), MySQL, and Bootstrap 5**.  
Supports **Admin, Librarian, and Member** logins with role-based access, transaction-safe issue/return, overdue fines, reservations, reminder logs, and CSV/print reports.

Built for both a **college project** and a **personal portfolio / GitHub repository**.

## Features
- **Role-based authentication** (PHP sessions, bcrypt `password_hash`, CSRF-protected forms)
- **Admin**: staff users, categories, books, members, circulation, reservations, fines, reminders/settings, reports
- **Librarian**: categories, books, members, circulation, reservations, fines, reminders, reports
- **Member**: personal dashboard, browse/search books, reserve out-of-stock books, view own loans/reservations/fines, profile
- **Circulation**: issue/return with MySQL transactions and stock consistency
- **Overdue & fines**: automatic status update and late-fine computation on return
- **Reports**: summary dashboard, overdue/most-borrowed reports, CSV exports, print-friendly views
- **Reminders**: due-soon/overdue candidate lists and `reminder_logs` audit trail (SMTP-ready config)

## Tech Stack
- Frontend: HTML, CSS, Bootstrap 5 (CDN), Bootstrap Icons
- Backend: PHP 8+ (PDO prepared statements)
- Database: MySQL 5.7+/8.x
- Local server: XAMPP (Apache + MySQL)

## Project Structure
```text
library-management-system/
├── actions/                 # Issue, return, reserve POST handlers
├── assets/css/style.css
├── config/
│   ├── db.example.php       # Copy to db.php (git-ignored)
│   └── mail.example.php     # Optional SMTP config
├── database/
│   ├── schema.sql           # 9 tables, FKs, indexes, constraints
│   └── seed.sql             # Demo accounts, books, loans, fines
├── docs/
│   ├── erd.md               # Mermaid ERD + table summary
│   └── screenshots/         # Add your own screenshots
├── exports/                 # CSV downloads (books, loans, overdue, fines)
├── includes/                # Bootstrap, auth helpers, header/footer
├── *.php                    # Application pages
├── .gitignore
├── LICENSE
└── README.md
```

## Setup (XAMPP + MySQL)
1. Copy the folder into XAMPP `htdocs`, e.g. `C:\xampp\htdocs\library-management-system`
2. Copy `config/db.example.php` to `config/db.php` and adjust credentials if needed (XAMPP defaults: `127.0.0.1`, `lms_db`, `root`, empty password)
3. Import SQL files (schema first, then seed):
   - phpMyAdmin: `http://localhost/phpmyadmin` → Import `database/schema.sql`, then `database/seed.sql`
   - or CLI: `mysql -u root < database/schema.sql` then `mysql -u root < database/seed.sql`
4. Start Apache and MySQL in XAMPP
5. Open `http://localhost/library-management-system/`

## Demo Accounts (from `seed.sql`)
All demo accounts use password: **`password`**

| Role | Email |
|---|---|
| Admin | `admin@library.com` |
| Librarian | `librarian@library.com` |
| Member | `member@library.com` |
| Member | `rahul@library.com` |

> Change these passwords before using the project anywhere public.

## Database Highlights
- 9 normalized tables: `users`, `members`, `categories`, `books`, `loans`, `reservations`, `fines`, `reminder_logs`, `settings`
- Foreign keys, unique constraints, `CHECK` on copy counts, and query indexes
- Transaction-safe issue/return with `SELECT ... FOR UPDATE` row locking
- See `docs/erd.md` for the ERD diagram

## Email Reminders
Reminders are generated and stored in `reminder_logs` out of the box (no SMTP needed). To send real emails later, copy `config/mail.example.php` to `config/mail.php`, enable it, and integrate PHPMailer/SMTP in `reminders.php`.

## Screenshots
Add PNGs to `docs/screenshots/` (login, dashboard, books, issue/return, fines/reports) and embed them here for your portfolio.

## Resume-ready bullets
- Built a role-based **Library Management System** web application in **PHP (PDO), MySQL, and Bootstrap** with Admin, Librarian, and Member portals.
- Designed a normalized **MySQL** schema (9 tables) with foreign keys, constraints, indexes, and an ERD; implemented CSRF-protected forms and bcrypt authentication.
- Developed transaction-safe book issue/return workflows with row locking, overdue detection, automated fine calculation, reservations, reminder logs, and CSV/print reports.

## Future Improvements
- Real SMTP email delivery (PHPMailer)
- Pagination and advanced search filters
- Automated scheduled reminder cron
- Deployment guide and production hardening
