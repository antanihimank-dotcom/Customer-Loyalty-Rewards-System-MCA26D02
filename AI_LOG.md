# AI Collaboration & Debugging Log (`AI_LOG.md`)

This log records the exact structured prompts given to the AI during development, the outputs produced, and the cases where the AI made mistakes—how they were caught and how they were fixed.

---

## Prompt 1 — Architecture, Normalized MySQL Schema & UI Direction

**Prompt Given:**
> **ROLE:** Senior full-stack PHP, MySQL, and UI/UX engineer designing a Customer Loyalty Rewards System for a factory producing boxed physical products.  
> **CONSTRAINT:** Use HTML, CSS, JavaScript, AJAX (Fetch API or jQuery AJAX), PHP (PDO or MySQLi with prepared statements), and MySQL only—no heavy external frameworks or over-engineering. Design a clean, modern, responsive CSS layout with clear visual hierarchy, consistent spacing/colors, subtle depth/cards, and accessible contrast. Highlight requirement gaps for `ASSUMPTIONS.md`.  
> **TASK:** Design the architecture, normalized MySQL database schema, core workflows, and UI/CSS structure where customers verify purchases using unique box codes, earn/redeem points via AJAX flows, and the factory owner manages batches/codes/rewards and monitors activity.  
> **OUTPUT:** Stack justification + UI/CSS direction, normalized MySQL `CREATE TABLE` schema, step-by-step workflows, and a Mermaid diagram for `ARCHITECTURE.md`.

**AI Output & Decision:**  
Designed the 9-table InnoDB schema (`users`, `admins`, `batches`, `box_codes`, `code_redemptions`, `rewards`, `redemptions`, `points_ledger`, `code_attempts`), CSS design tokens, and Fetch-based AJAX architecture.

---

## Prompt 2 — SQL Database Creation & Import Error *(AI Mistake #1)*

**Prompt Given:**
> *"put the project files in the desk folder"*  
> Follow-up: *"database ki sql file me konsa database karna hai add nhai kiya tumne"*  
> Follow-up: *"Static analysis: 6 errors were found during analysis... #1064 - You have an error in your SQL syntax ... near 'Loyalty Rewards System – MySQL Schema' at line 14"*

**What the AI Got Wrong:**  
1. The initial `sql/schema.sql` omitted `CREATE DATABASE IF NOT EXISTS loyalty; USE loyalty;`.
2. When adding it, the AI left unclosed/duplicated `/* ... */` comment text outside a valid SQL comment block.

**How It Was Spotted:**  
Importing `sql/schema.sql` into phpMyAdmin immediately failed with MariaDB syntax error `#1064`.

**Fix Applied:**  
Rewrote [schema.sql](file:///C:/xampp/htdocs/Desk/sql/schema.sql) cleanly using `--` comments, added `CREATE DATABASE IF NOT EXISTS loyalty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; USE loyalty;` at the top, and verified all foreign keys and indexes.

---

## Prompt 3 — Redemption Validation, Anti-Fraud & Transaction Locking

**Prompt Given:**
> **ROLE:** Backend PHP/MySQL security engineer and frontend UI developer implementing redemption validation, anti-fraud controls, and clean feedback UI for a boxed-product loyalty system.  
> **CONSTRAINT:** Use PHP prepared statements and MySQL transactions (`START TRANSACTION` / `FOR UPDATE` / `COMMIT` / `ROLLBACK`) to prevent race conditions, duplicate claims, and reused codes. Protect against invalid/unissued codes, inactive/expired batches, and brute-force code guessing (attempt tracking / rate limiting). Return clear JSON responses and style validation alerts, loading states, point badges, and form states with clean, responsive CSS.  
> **TASK:** Build the PHP endpoint(s), MySQL transaction logic, and AJAX + CSS frontend submission/feedback handling for validating a customer's box redemption code, crediting loyalty points, and logging/blocking suspicious or duplicate attempts.  
> **OUTPUT:** Validation rules & JSON status/error cases, PHP transaction code, JS/AJAX handler, polished CSS, and edge cases to test.

**AI Output & Decision:**  
Implemented [redeem-code.php](file:///C:/xampp/htdocs/Desk/api/redeem-code.php) with `SELECT ... FOR UPDATE` row locking, batch active/expiry checks, 1:1 `code_redemptions` check, and IP rate limiting (max 5 failed attempts per 60 seconds in `code_attempts`).

---

## Prompt 4 — Reward Stock Logic Bug *(AI Mistake #2)*

**Prompt Given:**  
Review and implement reward redemption (`api/redeem-reward.php`) alongside limited and unlimited stock rewards.

**What the AI Got Wrong:**  
In the initial `rewards` schema and redemption logic, the AI used `stock_qty = 0` to represent *unlimited* stock.

**How It Was Spotted:**  
During code review of `UPDATE rewards SET stock_qty = stock_qty - 1`, it was caught that when a limited reward with `1` item remaining is redeemed, `stock_qty` becomes `0`—causing the app to treat an out-of-stock reward as *unlimited*.

**Fix Applied:**  
Updated `rewards.stock_qty` to `INT UNSIGNED NULL DEFAULT NULL` where `NULL` = unlimited and `0` = out of stock across [schema.sql](file:///C:/xampp/htdocs/Desk/sql/schema.sql), [redeem-reward.php](file:///C:/xampp/htdocs/Desk/api/redeem-reward.php), [rewards.php](file:///C:/xampp/htdocs/Desk/admin/api/rewards.php), [app.js](file:///C:/xampp/htdocs/Desk/assets/js/app.js), and [admin.js](file:///C:/xampp/htdocs/Desk/assets/js/admin.js).

---

## Prompt 5 — Factory Owner Management & Monitoring Panel *(AI Mistake #3)*

**Prompt Given:**
> **ROLE:** Full-stack PHP developer and UI designer building a clean, modern factory owner management and monitoring panel for a loyalty rewards application.  
> **CONSTRAINT:** Use HTML, CSS, JavaScript, AJAX, PHP, and MySQL with minimal, well-structured code. Enforce role/session checks on owner endpoints and keep owner actions separate from customer redemption routes. Build a polished, responsive CSS dashboard with metric cards, clean data tables, status pills, and smooth AJAX actions.  
> **TASK:** Create the factory owner features to generate or add product box codes/batches, manage rewards/point rules, view redemption and point metrics, and inspect flagged or failed claim attempts.  
> **OUTPUT:** Key dashboard cards/tables/actions, PHP handlers, AJAX interactions, responsive HTML/CSS/JS views, and verification checklist.

**What the AI Got Wrong:**  
The initial `admin/api/upload_codes.php` inserted CSV rows in a `foreach` loop without a MySQL transaction, leaving partial codes inserted if a duplicate code caused a `UNIQUE` error mid-import. Also, `admin/login.php` initially returned JSON only without a styled HTML login form.

**How It Was Spotted:**  
Testing duplicate CSV imports caused partial inserts, and navigating to `admin/login.php` in a browser showed raw JSON instead of a login page.

**Fix Applied:**  
Wrapped [upload_codes.php](file:///C:/xampp/htdocs/Desk/admin/api/upload_codes.php) in `beginTransaction()` / `commit()` / `rollBack()`, and built a full styled login page in [login.php](file:///C:/xampp/htdocs/Desk/admin/login.php) plus one-click code generation and a modal viewer in [dashboard.php](file:///C:/xampp/htdocs/Desk/admin/dashboard.php).

---

## Prompt 6 — Customer Register/Login & Complete CSS Rebuild *(AI Mistake #4)*

**Prompt Given:**
> *"What you craeted no register login based on assignment not css perfect intractive all requirements chcek and update all"*  
> Follow-up: *"remove all the work craete a ll the new work your work very bad what system you bulot you may know and css mist be best i also said"* / *"perfrom all prompts best css and add into the desk folder"*

**What the AI Got Wrong:**  
Earlier drafts lacked customer registration/login on `index.html`, had duplicate `.card` CSS blocks, and mismatched `.alert` visibility rules.

**How It Was Spotted:**  
Testing the customer portal directly showed no sign-up/sign-in UI on the main page and inconsistent alert/card styling.

**Fix Applied:**  
Cleaned `c:\xampp\htdocs\Desk` and rebuilt the entire project from scratch: unified [index.php](file:///C:/xampp/htdocs/Desk/index.php) with tabbed **Sign In / Create Account** forms, created a single modular design-token stylesheet in [style.css](file:///C:/xampp/htdocs/Desk/assets/css/style.css), and verified all 15 PHP files with `php -l` (0 syntax errors).

---

## Prompt 7 — GitHub Documentation & Verification

**Prompt Given:**
> **ROLE:** Technical documentation writer creating clear GitHub repository docs for an HTML, CSS, JavaScript, AJAX, PHP, and MySQL project.  
> **CONSTRAINT:** Document only the actual features, CSS/UI approach, database tables, setup steps, and choices used in the project. Keep `.env.example` strictly to placeholder values.  
> **TASK:** Draft `README.md`, `ASSUMPTIONS.md`, and `ARCHITECTURE.md` (plus QA `TESTS.md` and `AI_LOG.md`) for the Customer Loyalty Rewards System.

**AI Output & Verification:**  
Finalized [README.md](file:///C:/xampp/htdocs/Desk/README.md), [ASSUMPTIONS.md](file:///C:/xampp/htdocs/Desk/ASSUMPTIONS.md), [ARCHITECTURE.md](file:///C:/xampp/htdocs/Desk/ARCHITECTURE.md), [TESTS.md](file:///C:/xampp/htdocs/Desk/TESTS.md), and [AI_LOG.md](file:///C:/xampp/htdocs/Desk/AI_LOG.md) matching every implemented file and verified requirement.
