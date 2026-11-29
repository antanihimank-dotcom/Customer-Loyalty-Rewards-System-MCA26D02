# Assumptions & Design Decisions (`ASSUMPTIONS.md`)

Because real-world client requirements leave implementation details open, every gap was resolved with an explicit, practical decision documented below.

---

### 1. Box Code Format & Generation
- **Decision:** Every physical product box carries a unique **12-character uppercase alphanumeric code** (`A–Z`, `0–9`). Customer input strips spaces/hyphens and normalizes to uppercase. Auto-generated codes in `admin/api/batches.php` exclude ambiguous characters (`0`, `O`, `1`, `I`).
- **Why:** 12 characters are short enough for customers to type manually from a box insert while providing $32^{12}$ combinations against random guessing, and avoiding `0/O` or `1/I` reduces customer typos.

### 2. Customer Identification & Accounts
- **Decision:** Customers must register and sign in with **full name, email, and password** (`users` table, bcrypt-hashed) before claiming codes or redeeming rewards.
- **Why:** Points must persist across multiple box purchases, show personal claim/redemption history, and prevent anonymous spam without adding third-party OAuth dependencies.

### 3. Points Rules & Batch Expiration
- **Decision:** Points are whole integers configured per batch (`batches.points_per_code`). Earned customer points do not expire, while production batches support an optional `expires_at` datetime.
- **Why:** Different product lines or promotional box runs can award different point values without code changes, and expired promotions can be blocked automatically.

### 4. Reward Stock Representation (`NULL` vs `0`)
- **Decision:** `rewards.stock_qty` uses `NULL` for **unlimited** stock and `0` for **out of stock**.
- **Why:** Using `0` to mean "unlimited" causes a bug when a limited reward's stock decrements from `1` to `0` and accidentally becomes unlimited. Using `NULL` avoids this ambiguity cleanly.

### 5. Fraud Prevention & Rate Limiting
- **Decision:**
  - Single-use enforcement via `code_redemptions` having `code_id` as its `PRIMARY KEY`.
  - Concurrency safety via `START TRANSACTION` and `SELECT ... FOR UPDATE` row locking.
  - Brute-force protection via `code_attempts` allowing **5 failed attempts per IP per 60 seconds** before returning HTTP `429`.
- **Why:** Prevents race-condition double claims (e.g., double-clicking Submit or simultaneous requests from two tabs) and stops automated guessing without external CAPTCHA or Redis services.

### 6. Owner vs. Customer Isolation
- **Decision:** Factory owners authenticate against a separate `admins` table and use `$_SESSION['admin_id']`, completely isolated from customer `$_SESSION['user_id']`.
- **Why:** A logged-in customer can never access `admin/dashboard.php` or `admin/api/*` endpoints even by guessing URLs.

### 7. CSV Bulk Import Behavior
- **Decision:** CSV upload (`admin/api/upload_codes.php`) reads the first column of each line, skips an optional `CODE` header and malformed lines, and inserts all valid codes inside one transaction.
- **Why:** Matches standard factory label-printer exports and guarantees all-or-nothing atomicity if a duplicate code is encountered.

### 8. UI / CSS Architecture
- **Decision:** Built a single modular stylesheet (`assets/css/style.css`) with CSS variables, Flexbox/Grid, responsive table wrappers, toast notifications, and button loading spinners—without Bootstrap or Tailwind.
- **Why:** Keeps the project fast, dependency-free, easy to customize in one `:root` block, and simple to explain during a live demo.
