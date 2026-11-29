# BoxRewards — Customer Loyalty Rewards System

A lightweight, full-stack loyalty rewards platform built for a factory producing boxed physical products. Customers create an account, verify purchases using unique 12-character box codes, earn loyalty points, and redeem rewards via responsive AJAX flows. Factory owners manage product batches, generate or import box codes, configure rewards, and monitor flagged claim attempts from a dedicated admin dashboard.

---

## Tech Stack & UI Highlights

| Layer | Technology | Why It Was Chosen |
| --- | --- | --- |
| **Markup** | Semantic HTML5 | Accessible forms, tables, modals, and `role="alert"` / `aria-live` feedback |
| **Styling** | Modular CSS3 ([style.css](file:///C:/xampp/htdocs/Desk/assets/css/style.css)) | CSS custom properties, Flexbox & CSS Grid, sticky navbar, gradient balance card, status pills, toast notifications, and mobile breakpoints (`900px`, `640px`) |
| **Frontend** | Vanilla JS (ES2022) + Fetch API | Zero-dependency async requests ([app.js](file:///C:/xampp/htdocs/Desk/assets/js/app.js), [admin.js](file:///C:/xampp/htdocs/Desk/assets/js/admin.js)) with button loading spinners |
| **Backend** | PHP 8.2+ (PDO) | Prepared statements, `SELECT ... FOR UPDATE` row locking, and ACID transactions |
| **Database** | MySQL 8+ / MariaDB (InnoDB) | Normalized 9-table schema ([schema.sql](file:///C:/xampp/htdocs/Desk/sql/schema.sql)) with foreign keys and unique constraints |

---

## Key Features

### Customer Portal ([index.php](file:///C:/xampp/htdocs/Desk/index.php))
- **Registration & Sign In ([api/auth.php](file:///C:/xampp/htdocs/Desk/api/auth.php)):** Tabbed Sign In / Create Account flow using `password_hash(..., PASSWORD_BCRYPT)` and `session_regenerate_id(true)`.
- **Proof of Purchase ([api/redeem-code.php](file:///C:/xampp/htdocs/Desk/api/redeem-code.php)):** Validates 12-character box codes, checks batch active/expiry status, prevents duplicate claims, and credits points atomically.
- **Anti-Fraud & Rate Limiting:** Logs all attempts in `code_attempts` and blocks an IP for 60 seconds after 5 failed guesses.
- **Rewards & Activity ([api/redeem-reward.php](file:///C:/xampp/htdocs/Desk/api/redeem-reward.php), [api/customer-data.php](file:///C:/xampp/htdocs/Desk/api/customer-data.php)):** Redeem rewards with real-time balance and stock updates, plus view recent box claims and reward redemptions.

### Factory Owner Portal ([admin/login.php](file:///C:/xampp/htdocs/Desk/admin/login.php), [admin/dashboard.php](file:///C:/xampp/htdocs/Desk/admin/dashboard.php))
- **Isolated Owner Authentication:** Separate `admins` table and `$_SESSION['admin_id']` session check on every `admin/api/*` route.
- **Live KPI Metrics ([admin/api/metrics.php](file:///C:/xampp/htdocs/Desk/admin/api/metrics.php)):** Customers, issued codes, claimed boxes, points issued, redemptions, and flagged attempts.
- **Batch & Box Code Management ([admin/api/batches.php](file:///C:/xampp/htdocs/Desk/admin/api/batches.php), [admin/api/upload_codes.php](file:///C:/xampp/htdocs/Desk/admin/api/upload_codes.php)):** Create batches with custom point values and optional expiry dates, auto-generate unique 12-character codes, import CSV files, pause/activate batches, and inspect codes in a modal.
- **Rewards Catalog CRUD ([admin/api/rewards.php](file:///C:/xampp/htdocs/Desk/admin/api/rewards.php)):** Add rewards (`NULL` stock = unlimited), toggle active/inactive, and delete unused rewards.
- **Fraud & Activity Monitoring ([admin/api/attempts.php](file:///C:/xampp/htdocs/Desk/admin/api/attempts.php)):** Inspect failed/rate-limited attempts (status pill, code tried, IP, timestamp) and recent redemptions.

---

## Project Structure

```text
Desk/
├── .env.example              # Placeholder DB environment variables
├── .gitignore                # Ignores .env and config.php
├── config.example.php        # Placeholder PHP PDO config
├── config.php                # Loads .env (or local XAMPP defaults) & JSON helpers
├── index.php                 # Customer Portal (Auth + Dashboard)
├── admin/
│   ├── login.php             # Owner Sign In page
│   ├── dashboard.php         # Owner Management & Monitoring Dashboard
│   ├── logout.php            # Owner Sign Out
│   └── api/
│       ├── metrics.php       # Dashboard KPIs
│       ├── batches.php       # Batch CRUD, code generator & modal viewer
│       ├── upload_codes.php  # Transactional CSV bulk import
│       ├── rewards.php       # Rewards CRUD
│       └── attempts.php      # Flagged attempts & recent redemptions
├── api/
│   ├── auth.php              # Customer register/login/logout/session check
│   ├── customer-data.php     # Balance, rewards, claims & redemption history
│   ├── redeem-code.php       # Box code verification + anti-fraud transaction
│   └── redeem-reward.php     # Atomic reward redemption
├── assets/
│   ├── css/style.css         # Modular responsive stylesheet
│   └── js/
│       ├── app.js            # Customer AJAX logic
│       └── admin.js          # Owner AJAX logic
├── sql/
│   ├── schema.sql            # Database & 9-table schema
│   └── seed.sql              # Optional demo data
├── README.md
├── ASSUMPTIONS.md
├── ARCHITECTURE.md
├── AI_LOG.md
└── TESTS.md
```

---

## Local Setup & Run Instructions (XAMPP)

1. **Start Services:** Open XAMPP Control Panel and start **Apache** and **MySQL**.
2. **Import Schema:** Open `http://localhost/phpmyadmin` (or MySQL CLI) and import [sql/schema.sql](file:///C:/xampp/htdocs/Desk/sql/schema.sql):
   ```bash
   mysql -u root -p < C:\xampp\htdocs\Desk\sql\schema.sql
   ```
3. **Import Demo Data (Optional):** Import [sql/seed.sql](file:///C:/xampp/htdocs/Desk/sql/seed.sql) for ready-to-test sample data:
   ```bash
   mysql -u root -p < C:\xampp\htdocs\Desk\sql\seed.sql
   ```
   - **Demo Owner Login:** `owner@example.com` / `password`
   - **Sample Box Codes:** `BOX100000001` through `BOX100000005` (25 pts each)
4. **Environment Config:** Copy `.env.example` to `.env` (or `config.example.php` to `config.php`) and set your database credentials. Never commit `.env` or `config.php` with real secrets.
5. **Run in Browser:**
   - **Customer Portal:** `http://localhost/Desk/index.php`
   - **Factory Owner Portal:** `http://localhost/Desk/admin/login.php`

---

## Deployed Link

- **Live Demo URL:** `https://your-deployed-domain.example.com/` *(placeholder — replace with deployed URL if hosted)*
