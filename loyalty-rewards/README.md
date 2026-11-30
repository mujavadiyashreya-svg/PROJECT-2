# 🏭 Customer Loyalty Rewards System

A web-based loyalty rewards platform for a factory owner to increase customer retention.
Customers submit unique codes found inside product boxes to earn points and redeem them for rewards.

---

## 🔗 Deployed Link

> http://localhost/loyalty-rewards *(local XAMPP)*  
> Live deployment: *[add your deployed URL here if hosted]*

---

## ✨ Features

### Customer Side
- Register and login securely (bcrypt passwords)
- Submit box codes to earn points
- Browse and redeem rewards using points
- View full history of code submissions and reward claims

### Admin Side
- Secure admin login (separate from customers)
- Generate batches of unique box codes with QR codes
- View all customers and their individual histories
- Manage the rewards catalogue (add, activate, deactivate)
- Dashboard with live stats, charts, and fraud alerts

### Security & Anti-Fraud
- Codes are random 12-character strings (~3.5 trillion combinations)
- Atomic SQL update prevents race conditions and double-redemption
- Rate limit: max 5 code submissions per customer per 24 hours
- All inputs sanitised with prepared statements (PDO)
- Separate session namespaces for customers and admins

---

## 🛠 Tech Stack

| Layer    | Technology          |
|----------|---------------------|
| Backend  | PHP 8.x             |
| Database | MySQL 8.x           |
| Frontend | HTML5, CSS3, JS     |
| Server   | Apache (XAMPP)      |
| Auth     | Sessions + bcrypt   |

---

## 📁 Project Structure

```
loyalty-rewards/
├── index.php              Landing page
├── register.php           Customer signup
├── login.php              Customer login
├── logout.php             Customer logout
├── dashboard.php          Points + history
├── rewards.php            Browse rewards
├── redeem.php             Redeem points
├── scan.php               Submit box code
├── admin/
│   ├── login.php          Admin login
│   ├── dashboard.php      Stats overview
│   ├── generate_qr.php    Generate codes
│   ├── customers.php      View customers
│   ├── rewards.php        Manage rewards
│   ├── logout.php         Admin logout
│   └── partials/
│       ├── navbar.php
│       └── sidebar.php
├── config/
│   └── db.php
├── assets/
│   ├── css/style.css
│   └── css/admin.css
├── database/
│   └── loyalty_rewards.sql
├── tests/
│   └── test_plan.md
├── .env.example
├── README.md
├── ASSUMPTIONS.md
├── AI_LOG.md
└── ARCHITECTURE.md
```

---

## ⚙️ Setup & Run Instructions

### Prerequisites
- XAMPP installed (Apache + MySQL)
- PHP 8.0 or higher

### Steps

1. **Clone or copy** the project folder into:
   ```
   C:/xampp/htdocs/loyalty-rewards/
   ```

2. **Start XAMPP** — start both Apache and MySQL

3. **Create the database:**
   - Open `http://localhost/phpmyadmin`
   - Click the **SQL** tab
   - Paste and run the contents of `database/loyalty_rewards.sql`

4. **Configure database** (if needed):
   - Open `config/db.php`
   - Update `DB_USER` and `DB_PASS` if your MySQL credentials differ from default

5. **Visit the app:**
   - Customer site: `http://localhost/loyalty-rewards/`
   - Admin panel:   `http://localhost/loyalty-rewards/admin/login.php`

### Default Admin Credentials
| Field    | Value     |
|----------|-----------|
| Username | admin     |
| Password | admin123  |

> ⚠️ Change these after first login in production.

---

## 🧪 Tests

See `tests/test_plan.md` for the full manual test plan with results.