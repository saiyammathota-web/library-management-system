# Database ERD (MySQL)

```mermaid
erDiagram
    USERS ||--o| MEMBERS : "has profile"
    USERS ||--o{ LOANS : "issues"
    USERS ||--o{ REMINDER_LOGS : "sends"
    CATEGORIES ||--o{ BOOKS : "classifies"
    BOOKS ||--o{ LOANS : "borrowed in"
    BOOKS ||--o{ RESERVATIONS : "reserved in"
    MEMBERS ||--o{ LOANS : "borrows"
    MEMBERS ||--o{ RESERVATIONS : "requests"
    MEMBERS ||--o{ FINES : "owes"
    LOANS ||--o| FINES : "generates"
    LOANS ||--o{ REMINDER_LOGS : "reminded for"

    USERS {
        int user_id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role
        enum status
        timestamp created_at
    }
    MEMBERS {
        int member_id PK
        int user_id FK_UK
        varchar member_code UK
        varchar phone
        text address
    }
    CATEGORIES {
        int category_id PK
        varchar name UK
    }
    BOOKS {
        int book_id PK
        int category_id FK
        varchar title
        varchar author
        varchar isbn UK
        int total_copies
        int available_copies
    }
    LOANS {
        int loan_id PK
        int book_id FK
        int member_id FK
        int issued_by_user_id FK
        date issue_date
        date due_date
        date return_date
        enum status
        decimal fine_amount
    }
    RESERVATIONS {
        int reservation_id PK
        int book_id FK
        int member_id FK
        datetime reserved_at
        enum status
    }
    FINES {
        int fine_id PK
        int loan_id FK_UK
        int member_id FK
        decimal amount
        enum paid_status
        datetime paid_at
    }
    REMINDER_LOGS {
        int reminder_id PK
        int loan_id FK
        int member_id FK
        enum reminder_type
        enum channel
        text message
        datetime sent_at
    }
    SETTINGS {
        varchar setting_key PK
        varchar setting_value
    }
```

## Table summary
| Table | Purpose | Key constraints |
|---|---|---|
| `users` | Login accounts for all roles | `email` UNIQUE, `role` ENUM |
| `members` | Member profile details linked to a user | `user_id` UNIQUE FK, `member_code` UNIQUE |
| `categories` | Book categorization | `name` UNIQUE |
| `books` | Book catalog and copy counts | `isbn` UNIQUE, `CHECK (available_copies <= total_copies)` |
| `loans` | Borrowing and return records | FKs to books/members/users, `(status, due_date)` index |
| `reservations` | Hold/request queue | FKs to books/members, `(status, book_id)` index |
| `fines` | Overdue penalties | `loan_id` UNIQUE FK, `(member_id, paid_status)` index |
| `reminder_logs` | Audit trail of due/overdue reminders | FKs to loans/members/users |
| `settings` | Configurable circulation rules | key-value PK |

## Transaction guarantees
- **Issue**: lock member + book (`FOR UPDATE`), verify active member and `available_copies > 0`, insert loan, decrement `available_copies`, optionally fulfill pending reservation — all inside one transaction.
- **Return**: lock loan, set `return_date`, increment `available_copies`, compute late days and create/update fine if overdue — all inside one transaction.
