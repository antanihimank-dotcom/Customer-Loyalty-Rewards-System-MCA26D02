<?php
/**
 * admin/dashboard.php - Factory Owner Management & Monitoring Panel
 */
session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
$adminName = htmlspecialchars($_SESSION['admin_name'] ?? 'Factory Owner', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard — BoxRewards</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="dashboard.php" class="brand">
                <span class="brand-mark">BR</span>
                <span>BoxRewards <span class="pill pill-neutral" style="margin-left: 0.35rem;">Owner</span></span>
            </a>
            <div class="nav-actions">
                <span class="user-chip"><?= $adminName ?></span>
                <a href="../index.php" class="btn btn-secondary btn-sm">Customer View</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Sign Out</a>
            </div>
        </div>
    </header>

    <main class="container main-content stack-gap">
        <!-- KPI Metric Cards -->
        <section class="metrics-grid" aria-label="Key metrics">
            <div class="metric-card">
                <span class="metric-label">Customers</span>
                <span class="metric-value" id="m-users">0</span>
            </div>
            <div class="metric-card accent">
                <span class="metric-label">Issued Codes</span>
                <span class="metric-value" id="m-codes">0</span>
            </div>
            <div class="metric-card accent">
                <span class="metric-label">Claimed Boxes</span>
                <span class="metric-value" id="m-claimed">0</span>
            </div>
            <div class="metric-card">
                <span class="metric-label">Points Issued</span>
                <span class="metric-value" id="m-points">0</span>
            </div>
            <div class="metric-card">
                <span class="metric-label">Redemptions</span>
                <span class="metric-value" id="m-redemptions">0</span>
            </div>
            <div class="metric-card danger">
                <span class="metric-label">Flagged Attempts</span>
                <span class="metric-value" id="m-failed">0</span>
            </div>
        </section>

        <!-- Batches & Box Codes -->
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Product Batches &amp; Box Codes</h2>
                    <p class="card-subtitle">Create production batches, auto-generate unique 12-character codes, or import CSV lists.</p>
                </div>
            </div>

            <form id="create-batch-form" class="form-row" style="margin-bottom: 1.25rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="batch-name">Batch Name</label>
                    <input type="text" id="batch-name" placeholder="e.g. Summer Box Run #2" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="batch-points">Points per Code</label>
                    <input type="number" id="batch-points" min="1" value="25" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="batch-count">Auto-Generate Codes</label>
                    <input type="number" id="batch-count" min="0" max="500" value="10">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="batch-expires">Expires At (Optional)</label>
                    <input type="datetime-local" id="batch-expires">
                </div>
                <div class="form-group" style="margin-bottom: 0; justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary" id="create-batch-btn">Create Batch</button>
                </div>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Batch</th>
                            <th>Points</th>
                            <th>Total / Claimed</th>
                            <th>Expires</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="batches-tbody"></tbody>
                </table>
            </div>

            <!-- CSV Upload for Selected Batch -->
            <form id="csv-upload-form" class="inline-form" style="margin-top: 1rem; align-items: flex-end; flex-wrap: wrap;">
                <div class="form-group" style="margin-bottom: 0; min-width: 200px; flex: 1;">
                    <label for="csv-batch-select">Import CSV into Batch</label>
                    <select id="csv-batch-select" required>
                        <option value="">Select a batch...</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0; min-width: 220px; flex: 1;">
                    <label for="csv-file">CSV File (one 12-char code per line)</label>
                    <input type="file" id="csv-file" accept=".csv,.txt" required>
                </div>
                <button type="submit" class="btn btn-secondary" id="csv-upload-btn">Upload CSV Codes</button>
            </form>
        </section>

        <!-- Rewards Management -->
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Rewards Catalog</h2>
                    <p class="card-subtitle">Define redeemable rewards, point costs, and stock limits.</p>
                </div>
            </div>

            <form id="create-reward-form" class="form-row" style="margin-bottom: 1.25rem;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="reward-title">Reward Title</label>
                    <input type="text" id="reward-title" placeholder="e.g. Free Shipping Voucher" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="reward-desc">Description</label>
                    <input type="text" id="reward-desc" placeholder="Short reward details">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="reward-cost">Points Cost</label>
                    <input type="number" id="reward-cost" min="1" value="50" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="reward-stock">Stock (blank = unlimited)</label>
                    <input type="number" id="reward-stock" min="0" placeholder="Unlimited">
                </div>
                <div class="form-group" style="margin-bottom: 0; justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary" id="create-reward-btn">Add Reward</button>
                </div>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Cost</th>
                            <th>Stock</th>
                            <th>Redeemed</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="rewards-tbody"></tbody>
                </table>
            </div>
        </section>

        <!-- Monitoring: Flagged Attempts & Recent Redemptions -->
        <div class="grid-equal-2" style="margin-top: 0;">
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Flagged &amp; Failed Claim Attempts</h2>
                        <p class="card-subtitle">Audited invalid, duplicate, expired, and rate-limited attempts.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Code Tried</th>
                                <th>IP Address</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody id="attempts-tbody"></tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Recent Reward Redemptions</h2>
                        <p class="card-subtitle">Latest customer reward claims.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Reward</th>
                                <th>Points</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody id="admin-redemptions-tbody"></tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <!-- Batch Codes Modal -->
    <div id="codes-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="modal-batch-title">
        <div class="modal-card">
            <div class="card-header">
                <div>
                    <h3 class="card-title" id="modal-batch-title">Batch Codes</h3>
                    <p class="card-subtitle">Copy any unclaimed 12-character code below to test customer redemption.</p>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" id="close-modal-btn">Close</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Box Code</th>
                            <th>Status</th>
                            <th>Claimed By</th>
                        </tr>
                    </thead>
                    <tbody id="modal-codes-tbody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="toast-container" class="toast-container" aria-live="polite"></div>

    <script src="../assets/js/admin.js"></script>
</body>
</html>
