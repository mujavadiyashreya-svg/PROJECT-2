# ARCHITECTURE.md

## Tech Stack & Reasons

| Layer    | Choice              | Reason                                          |
|----------|---------------------|-------------------------------------------------|
| Backend  | PHP 8.x             | Same stack as Assignment 1, runs on XAMPP       |
| Database | MySQL 8.x           | Relational model fits perfectly (codes → customers → redemptions) |
| Frontend | HTML + CSS + JS     | No framework needed; lightweight and fast       |
| Server   | Apache via XAMPP    | Pre-installed, zero configuration               |
| Auth     | PHP Sessions + bcrypt | Secure, stateless, industry standard          |
| QR Codes | api.qrserver.com    | Free API, no library install required           |

**Why not React/Node?**
This project prioritises correctness and security over UI complexity.
PHP with PDO and transactions handles all the critical data integrity
requirements cleanly without additional infrastructure.

**Why PDO over mysqli?**
PDO provides a consistent API, cleaner prepared statement syntax,
and works with multiple database drivers if the system ever migrates.

---

## Data Model

```
customers
─────────────────────────────────────────
id | name | email | password_hash | total_points | created_at

box_codes
─────────────────────────────────────────
id | code | product_name | points_value | is_redeemed | redeemed_by (FK→customers) | redeemed_at | created_at

rewards
─────────────────────────────────────────
id | name | description | points_cost | stock | is_active | created_at

redemptions
─────────────────────────────────────────
id | customer_id (FK→customers) | reward_id (FK→rewards) | points_spent | status | redeemed_at

admin_users
─────────────────────────────────────────
id | username | password_hash | created_at

code_submission_log
─────────────────────────────────────────
id | customer_id (FK→customers) | attempted_at
```

### Relationships
- One **customer** → many **box_codes** (via redeemed_by)
- One **customer** → many **redemptions**
- One **reward**   → many **redemptions**
- One **customer** → many **code_submission_log** entries

---

## System Architecture Diagram

```
┌─────────────────────────────────────────────────────────┐
│                      CUSTOMER BROWSER                    │
│  index.php → register/login → dashboard/scan/rewards     │
└───────────────────────────┬─────────────────────────────┘
                            │ HTTP Request
                            ▼
┌─────────────────────────────────────────────────────────┐
│               APACHE (XAMPP) — PHP Layer                 │
│                                                          │
│  ┌─────────────┐  ┌──────────────┐  ┌───────────────┐   │
│  │  scan.php   │  │  redeem.php  │  │ admin/*.php   │   │
│  │ ─────────── │  │ ──────────── │  │ ───────────── │   │
│  │ Atomic SQL  │  │ Transaction  │  │ Stats/Manage  │   │
│  │ Rate limit  │  │ Row locks    │  │ Code gen      │   │
│  └──────┬──────┘  └──────┬───────┘  └───────┬───────┘   │
│         └────────────────┴──────────────────┘            │
│                          │ PDO                           │
└──────────────────────────┼──────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────┐
│                   MySQL DATABASE                         │
│                                                          │
│   customers ◄──── box_codes                             │
│       │                                                  │
│       └──────────► redemptions ◄──── rewards            │
│       │                                                  │
│       └──────────► code_submission_log                  │
└─────────────────────────────────────────────────────────┘
                           │
                           ▼
┌─────────────────────────────────────────────────────────┐
│               ADMIN BROWSER                              │
│   admin/login → dashboard/generate_qr/customers/rewards  │
└─────────────────────────────────────────────────────────┘
```

---

## Anti-Fraud Design

### Threat Model & Mitigations

| Threat                        | Mitigation                                        |
|-------------------------------|---------------------------------------------------|
| Guessing codes                | 12-char random codes = ~3.5 trillion combinations |
| Reusing a code                | Atomic SQL: `UPDATE WHERE is_redeemed = 0`        |
| Race condition (double claim) | Single atomic UPDATE — no SELECT then UPDATE      |
| Bulk automated submissions    | Rate limit: 5 attempts per 24 hours               |
| Points/redemption mismatch    | Database transaction with rollback on failure     |
| SQL injection                 | PDO prepared statements throughout                |
| Session hijacking             | PHP sessions + bcrypt-hashed passwords            |
| Admin impersonation           | Separate session key for admin vs customer        |

### Critical: Atomic Code Redemption
```sql
UPDATE box_codes
SET    is_redeemed = 1,
       redeemed_by = :customerId,
       redeemed_at = NOW()
WHERE  code        = :code
  AND  is_redeemed = 0
```
If `rowCount() === 0` → code was already claimed or does not exist.
No race condition is possible because the database processes this
as a single indivisible operation.

---

## Security Decisions

1. **bcrypt** — passwords hashed with `password_hash(..., PASSWORD_BCRYPT)`
2. **Prepared statements** — every SQL query uses PDO `prepare()` + `execute()`
3. **`htmlspecialchars()`** — all user-supplied output is escaped to prevent XSS
4. **Same error message** for wrong email and wrong password — prevents
   email enumeration attacks
5. **Admin sessions** use `$_SESSION['admin_id']` separately from
   `$_SESSION['customer_id']` — a customer session cannot access admin pages

---

## Production Improvements (Out of Scope)
- Email verification on registration
- HTTPS / SSL certificate
- Environment variables via `.env` file (not hardcoded in db.php)
- Rate limiting by IP address in addition to by account
- Automated test suite (PHPUnit)
- Password reset flow