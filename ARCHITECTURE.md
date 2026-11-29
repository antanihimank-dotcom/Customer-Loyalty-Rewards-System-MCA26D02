# System Architecture (`ARCHITECTURE.md`)

## 1. Tech Stack Justification

- **HTML5:** Semantic structure (`<header>`, `<main>`, `<section>`, `<article>`, `role="alert"`, `role="dialog"`) for accessibility and clean DOM hooks.
- **Modular CSS3 (`assets/css/style.css`):** Uses `:root` design tokens (`--primary`, `--surface`, `--border`, `--radius`, `--shadow-sm`), Flexbox/CSS Grid, status pills, toast alerts, and responsive breakpoints (`900px` tablet, `640px` mobile) with zero external CSS libraries.
- **Vanilla JavaScript + Fetch API (`app.js`, `admin.js`):** Keeps client-side code concise and readable with native `async/await`, JSON payloads, and inline loading spinners.
- **PHP 8.2+ (PDO):** Enforces prepared statements (`ATTR_EMULATE_PREPARES => false`) against SQL injection and uses explicit transactions (`beginTransaction()`, `commit()`, `rollBack()`) for atomic writes.
- **MySQL / MariaDB (InnoDB):** Provides ACID compliance, foreign-key referential integrity, unique constraints, and row-level locking (`SELECT ... FOR UPDATE`).

---

## 2. Normalized MySQL Data Model (`sql/schema.sql`)

| Table | Purpose | Key Columns & Constraints |
| --- | --- | --- |
| `users` | Customer accounts | `PK(user_id)`, `full_name`, `UNIQUE(email)`, `password_hash` |
| `admins` | Factory owner accounts | `PK(admin_id)`, `full_name`, `UNIQUE(email)`, `password_hash` |
| `batches` | Product box runs & point rules | `PK(batch_id)`, `points_per_code`, `is_active`, `expires_at`, `FK(created_by -> admins)` |
| `box_codes` | Unique 12-char box codes | `PK(code_id)`, `UNIQUE(code)`, `is_active`, `FK(batch_id -> batches)` |
| `code_redemptions` | 1:1 record of claimed codes | `PK(code_id)`, `FK(code_id -> box_codes)`, `FK(user_id -> users)` |
| `rewards` | Redeemable rewards catalog | `PK(reward_id)`, `points_cost`, `stock_qty` (`NULL` = unlimited), `is_active` |
| `redemptions` | Customer reward claims | `PK(redemption_id)`, `points_spent`, `ip_address`, `FK(user_id)`, `FK(reward_id)` |
| `points_ledger` | Immutable `+` / `-` points log | `PK(ledger_id)`, `points_change`, `reason`, `reference_id`, `FK(user_id)` |
| `code_attempts` | Fraud & rate-limit audit log | `PK(attempt_id)`, `code_attempted`, `attempt_status`, `ip_address`, `INDEX(ip_address, attempt_at)` |

---

## 3. UI & Layout Structure

### Customer Portal (`index.php`)
- **Sticky Navbar:** Brand mark, live points pill (`#nav-points`), customer name, Sign Out button, and Owner Portal link.
- **Logged-Out State (`#auth-view`):** Centered card with **Sign In** and **Create Account** tabs.
- **Logged-In State (`#dashboard-view`):**
  - Top 2-column grid: **Verify Your Box Purchase** form + **Available Loyalty Balance** gradient card.
  - **Available Rewards** responsive grid with cost badges, stock pills, and Redeem buttons.
  - Bottom 2-column grid: **Recent Box Claims** and **Reward Redemptions** tables inside `.table-wrap`.

### Factory Owner Portal (`admin/dashboard.php`)
- **KPI Strip (`metrics-grid`):** 6 metric cards (Customers, Issued Codes, Claimed Boxes, Points Issued, Redemptions, Flagged Attempts).
- **Batches & Box Codes Card:** Create batch + auto-generate codes form, batch table with **Codes** modal viewer / **+10 Codes** / **Pause/Activate**, and CSV bulk importer.
- **Rewards Catalog Card:** Add reward form and table with **Activate/Deactivate** and **Delete** (blocked if redemptions exist).
- **Monitoring Grid:** **Flagged & Failed Claim Attempts** table + **Recent Reward Redemptions** table.

---

## 4. System Flow Diagram

```mermaid
flowchart TD
    subgraph Customer_Flow["Customer Flow (index.php)"]
        C[Customer Browser] -->|POST /api/auth.php| AUTH[Register / Sign In]
        C -->|POST /api/redeem-code.php| RC[Validate & Lock Code]
        RC -->|>= 5 fails in 60s| RL[429 Rate Limited]
        RC -->|Valid & Unclaimed| TX1[Transaction: code_redemptions + points_ledger]
        C -->|POST /api/redeem-reward.php| RR[Lock User & Reward]
        RR -->|Balance >= Cost & In Stock| TX2[Transaction: points_ledger + redemptions + stock]
    end

    subgraph Owner_Flow["Factory Owner Flow (admin/dashboard.php)"]
        O[Owner Browser] -->|POST /admin/login.php| OAUTH[Owner Session]
        O -->|admin/api/batches.php & upload_codes.php| BATCH[Create / Generate / CSV / Toggle]
        O -->|admin/api/rewards.php| REW[Manage Rewards]
        O -->|admin/api/metrics.php & attempts.php| MON[Monitor KPIs & Fraud Logs]
    end

    TX1 --> DB[(MySQL: loyalty)]
    TX2 --> DB
    RL --> DB
    BATCH --> DB
    REW --> DB
    MON --> DB
```
