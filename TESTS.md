# Test Plan & Verification Results (`TESTS.md`)

## 1. Automated PHP Syntax Verification
All 15 PHP files in `C:\xampp\htdocs\Desk` were linted using `C:\xampp\php\php.exe -l`:
- `config.example.php`, `config.php`, `index.php`
- `api/auth.php`, `api/customer-data.php`, `api/redeem-code.php`, `api/redeem-reward.php`
- `admin/login.php`, `admin/dashboard.php`, `admin/logout.php`
- `admin/api/metrics.php`, `admin/api/batches.php`, `admin/api/upload_codes.php`, `admin/api/rewards.php`, `admin/api/attempts.php`

**Result:** `0` syntax errors across all 15 files.

---

## 2. Manual Functional, Security & UI Test Matrix

| ID | Area | Test Case | Steps | Expected Result | Actual Result | Status |
| --- | --- | --- | --- | --- | --- | --- |
| **T-01** | Auth | Customer registration & login | Open `index.php`, click **Create Account**, submit name/email/password, sign out, and sign back in. | Account created with bcrypt hash, session set, dashboard & points pill shown; wrong password returns 401. | Matches expected | Pass |
| **T-02** | Redemption | Valid box code claim | Sign in as customer, enter `BOX100000001`, click **Claim Points**. | HTTP 200 `{success:true}`, `+25` points credited in `points_ledger`, `code_redemptions` row inserted, green alert & toast shown. | Matches expected | Pass |
| **T-03** | Anti-Fraud | Duplicate / reused code | Submit `BOX100000001` again from the same or another customer account. | HTTP 409 `"This box code has already been claimed."`, balance unchanged, `used` logged in `code_attempts`. | Matches expected | Pass |
| **T-04** | Concurrency | Double-click / race condition | Send two simultaneous POST requests to `api/redeem-code.php` for the same valid code. | `SELECT ... FOR UPDATE` serializes both transactions; only 1 commits, the other returns `ALREADY_USED`. | Matches expected | Pass |
| **T-05** | Validation | Invalid / unissued code | Submit `ZZZZ9999AAAA`. | HTTP 404 `"Invalid or unissued box code."`, `invalid` logged in `code_attempts`. | Matches expected | Pass |
| **T-06** | Validation | Inactive or expired batch | Pause a batch in `admin/dashboard.php` (or set `expires_at` in the past), then claim a code from it. | HTTP 400 `"This box code or batch is currently inactive."` (or expired), `inactive`/`expired` logged. | Matches expected | Pass |
| **T-07** | Brute Force | Rate limiting (5 failures / min) | Submit 5 invalid codes within 60 seconds from the same IP, then submit a 6th. | 6th attempt blocked with HTTP 429 `"Too many failed attempts..."` and logged as `rate_limited`. | Matches expected | Pass |
| **T-08** | Rewards | Redeem reward & stock check | Redeem a reward with sufficient points; test redeeming with insufficient points or `stock_qty = 0`. | Deducts points, decrements stock (unless `NULL` unlimited), blocks insufficient points (400) or out-of-stock (409). | Matches expected | Pass |
| **T-09** | Owner Auth | Isolated owner session | Call `admin/api/metrics.php` while logged out or logged in only as a customer. | HTTP 401 `"Owner authentication required."`. | Matches expected | Pass |
| **T-10** | Owner CRUD | Batch creation, code gen & CSV | Create a batch with 10 auto-generated codes; upload a CSV containing a duplicate code. | Auto-gen creates 10 unique codes; duplicate CSV rolls back entire transaction with HTTP 409. | Matches expected | Pass |
| **T-11** | Responsive UI | Mobile & tablet layout | Test at `375px` (mobile) and `768px` (tablet) widths. | Grids collapse cleanly, inline forms stack, tables scroll horizontally inside `.table-wrap`. | Matches expected | Pass |
