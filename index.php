<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Loyalty Rewards System — BoxRewards</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="index.php" class="brand">
                <span class="brand-mark">BR</span>
                <span>Customer Loyalty Rewards</span>
            </a>

            <nav class="nav-links" id="public-nav-links">
                <a href="#how-it-works" class="nav-link">How It Works</a>
                <a href="#portal-login" class="nav-link">Sign In / Register</a>
            </nav>

            <div class="nav-actions">
                <span id="nav-points-pill" class="points-pill hidden">
                    <span id="nav-points">0</span> pts
                </span>
                <span id="nav-user-name" class="user-chip hidden"></span>
                <button id="logout-btn" class="btn btn-secondary btn-sm hidden" type="button">Sign Out</button>
                <a href="#portal-login" id="nav-signin-cta" class="btn btn-primary btn-sm">Sign In</a>
            </div>
        </div>
    </header>

    <main class="container main-content">
        <!-- Home Landing + Unified Auth View (shown when customer is not signed in) -->
        <div id="auth-view" class="hidden">
            <!-- Hero Section -->
            <section class="hero-section">
                <div>
                    <span class="hero-eyebrow">Official Factory Loyalty Program</span>
                    <h1 class="hero-title">
                        <span>Customer Loyalty</span> Rewards System
                    </h1>
                    <p class="hero-desc">
                        Every factory-sealed product box includes a unique 12-character verification code.
                        Verify your purchase in seconds, collect loyalty points, and redeem exclusive rewards.
                    </p>
                    <div class="hero-cta">
                        <a href="#portal-login" class="btn btn-primary">Claim Your Box Code</a>
                        <a href="#how-it-works" class="btn btn-secondary">See How It Works</a>
                    </div>
                    <div class="hero-stats">
                        <div class="hero-stat">
                            <strong>12-Char Seal</strong>
                            <span>Single-use verified codes</span>
                        </div>
                        <div class="hero-stat">
                            <strong>Instant Points</strong>
                            <span>Real-time AJAX balance</span>
                        </div>
                        <div class="hero-stat">
                            <strong>100% Protected</strong>
                            <span>Anti-fraud &amp; rate-limited</span>
                        </div>
                    </div>
                </div>

                <!-- Custom Crisp SVG Product Box & Reward Illustration -->
                <div class="hero-visual" aria-hidden="true">
                    <svg class="hero-illustration" viewBox="0 0 420 340" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="20" y="24" width="380" height="292" rx="28" fill="#E4F4EC"/>
                        <circle cx="332" cy="82" r="46" fill="#FEF3C7"/>
                        <path d="M332 54L339.5 69.2L356.3 71.6L344.1 83.4L347 100.1L332 92.2L317 100.1L319.9 83.4L307.7 71.6L324.5 69.2L332 54Z" fill="#D97706"/>
                        <!-- 3D Product Box -->
                        <path d="M105 135L205 90L305 135V245L205 290L105 245V135Z" fill="#FFFFFF" stroke="#0F6B47" stroke-width="4" stroke-linejoin="round"/>
                        <path d="M105 135L205 180L305 135" stroke="#0F6B47" stroke-width="4" stroke-linejoin="round"/>
                        <path d="M205 180V290" stroke="#0F6B47" stroke-width="4"/>
                        <path d="M153 113L253 158" stroke="#86EFAC" stroke-width="8" stroke-linecap="round"/>
                        <!-- Box Code Tag -->
                        <rect x="132" y="202" width="146" height="44" rx="10" fill="#0F6B47"/>
                        <text x="205" y="229" text-anchor="middle" fill="#FFFFFF" font-family="monospace" font-size="14" font-weight="700" letter-spacing="1.5">BOX100000001</text>
                        <!-- Verified Pill -->
                        <rect x="52" y="72" width="128" height="38" rx="19" fill="#FFFFFF" stroke="#BFE3D1" stroke-width="2"/>
                        <circle cx="74" cy="91" r="10" fill="#166534"/>
                        <path d="M69.5 91L72.5 94L78.5 88" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <text x="124" y="95" text-anchor="middle" fill="#13201B" font-family="sans-serif" font-size="12" font-weight="700">+25 Points</text>
                    </svg>
                </div>
            </section>

            <!-- How It Works -->
            <section id="how-it-works">
                <div class="section-head">
                    <h2>How It Works</h2>
                    <span class="card-subtitle">Three simple steps from product box to reward</span>
                </div>
                <div class="steps-grid">
                    <article class="step-card">
                        <div class="step-icon" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                                <line x1="12" y1="22.08" x2="12" y2="12"/>
                            </svg>
                        </div>
                        <h3>1. Unbox Your Product</h3>
                        <p>Locate the unique 12-character alphanumeric loyalty code printed on your factory-sealed box insert.</p>
                    </article>

                    <article class="step-card">
                        <div class="step-icon" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                <path d="m9 12 2 2 4-4"/>
                            </svg>
                        </div>
                        <h3>2. Verify &amp; Earn Points</h3>
                        <p>Submit the code in your dashboard. Our system verifies authenticity once and credits points instantly.</p>
                    </article>

                    <article class="step-card">
                        <div class="step-icon" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 12 20 22 4 22 4 12"/>
                                <rect x="2" y="7" width="20" height="5"/>
                                <line x1="12" y1="22" x2="12" y2="7"/>
                                <path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/>
                                <path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>
                            </svg>
                        </div>
                        <h3>3. Redeem Rewards</h3>
                        <p>Exchange your accumulated points for discount vouchers, branded merchandise, or free product boxes.</p>
                    </article>
                </div>
            </section>

            <!-- Unified Portal Sign In / Register Section -->
            <section id="portal-login" class="portal-auth-grid">
                <div class="portal-showcase">
                    <div>
                        <h2>One Unified Portal for Customers &amp; Factory Owners</h2>
                        <p>
                            Sign in as a customer to verify box purchases and redeem rewards, create a new account,
                            or switch to Factory Owner Sign In to manage batches and monitor activity.
                        </p>
                    </div>
                    <ul class="showcase-list">
                        <li><span class="showcase-badge">✓</span> Single-use box code verification with row locking</li>
                        <li><span class="showcase-badge">✓</span> Rate-limited anti-fraud protection (5 tries / min)</li>
                        <li><span class="showcase-badge">✓</span> Instant reward redemptions &amp; immutable points ledger</li>
                        <li><span class="showcase-badge">✓</span> Factory owner batch generation &amp; CSV import</li>
                    </ul>
                </div>

                <div class="card">
                    <div class="card-header" style="margin-bottom: 0.85rem;">
                        <div>
                            <h2 class="card-title" style="font-size: 1.3rem;">Access Your Account</h2>
                            <p class="card-subtitle">Choose Customer Sign In, Create Account, or Factory Owner Sign In.</p>
                        </div>
                    </div>

                    <div class="tabs" role="tablist">
                        <button type="button" class="tab-btn active" data-tab="login">Customer Sign In</button>
                        <button type="button" class="tab-btn" data-tab="register">Create Account</button>
                        <button type="button" class="tab-btn" data-tab="owner">Owner Sign In</button>
                    </div>

                    <!-- Customer Login Form -->
                    <form id="login-form">
                        <div class="form-group">
                            <label for="login-email">Customer Email</label>
                            <input type="email" id="login-email" name="email" placeholder="you@example.com" required>
                        </div>
                        <div class="form-group">
                            <label for="login-password">Password</label>
                            <input type="password" id="login-password" name="password" placeholder="••••••••" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full" id="login-submit">Sign In as Customer</button>
                    </form>

                    <!-- Customer Register Form -->
                    <form id="register-form" class="hidden">
                        <div class="form-group">
                            <label for="reg-name">Full Name</label>
                            <input type="text" id="reg-name" name="full_name" placeholder="Alex Rivera" required>
                        </div>
                        <div class="form-group">
                            <label for="reg-email">Email Address</label>
                            <input type="email" id="reg-email" name="email" placeholder="you@example.com" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="reg-password">Password (min 6 chars)</label>
                                <input type="password" id="reg-password" name="password" minlength="6" placeholder="••••••••" required>
                            </div>
                            <div class="form-group">
                                <label for="reg-password-confirm">Confirm Password</label>
                                <input type="password" id="reg-password-confirm" name="password_confirm" minlength="6" placeholder="••••••••" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full" id="reg-submit">Create Customer Account</button>
                    </form>

                    <!-- Factory Owner Login Form (Unified in the same place!) -->
                    <form id="owner-login-form" class="hidden">
                        <div class="form-group">
                            <label for="owner-email">Factory Owner Email</label>
                            <input type="email" id="owner-email" name="email" placeholder="owner@example.com" required>
                        </div>
                        <div class="form-group">
                            <label for="owner-password">Owner Password</label>
                            <input type="password" id="owner-password" name="password" placeholder="••••••••" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full" id="owner-submit">Sign In to Owner Dashboard</button>
                    </form>

                    <div id="auth-alert" class="alert hidden" role="alert"></div>
                </div>
            </section>
        </div>

        <!-- Customer Dashboard View (shown when logged in) -->
        <section id="dashboard-view" class="hidden">
            <div class="grid-2">
                <!-- Claim Box Code -->
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h1 class="card-title" style="font-size: 1.35rem;">Verify Your Box Purchase</h1>
                            <p class="card-subtitle">Enter the 12-character code printed inside your product box to earn points.</p>
                        </div>
                    </div>

                    <form id="claim-form">
                        <div class="form-group">
                            <label for="box-code">Product Box Code</label>
                            <div class="inline-form">
                                <input
                                    type="text"
                                    id="box-code"
                                    class="code-input"
                                    maxlength="14"
                                    placeholder="BOX100000001"
                                    autocomplete="off"
                                    required
                                >
                                <button type="submit" class="btn btn-primary" id="claim-btn">Claim Points</button>
                            </div>
                        </div>
                    </form>

                    <div id="claim-alert" class="alert hidden" role="alert"></div>
                </div>

                <!-- Points Summary -->
                <div class="card balance-card">
                    <div>
                        <p class="card-subtitle">Available Loyalty Balance</p>
                        <div class="balance-amount"><span id="balance-value">0</span> pts</div>
                    </div>
                    <ul class="balance-tips">
                        <li>• Each verified box code can be claimed only once.</li>
                        <li>• Points can be redeemed anytime for rewards below.</li>
                        <li>• Repeated invalid guesses trigger a 1-minute cooldown.</li>
                    </ul>
                </div>
            </div>

            <!-- Rewards Catalog -->
            <section>
                <div class="section-head">
                    <h2>Available Rewards</h2>
                    <span class="card-subtitle">Redeem your points instantly</span>
                </div>
                <div id="rewards-grid" class="rewards-grid"></div>
            </section>

            <!-- Activity Tables -->
            <div class="grid-equal-2">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Box Claims</h3>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Batch</th>
                                    <th>Points</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody id="claims-tbody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Reward Redemptions</h3>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Reward</th>
                                    <th>Spent</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody id="redemptions-tbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            Customer Loyalty Rewards System &mdash; Built with HTML, CSS, JavaScript, AJAX, PHP &amp; MySQL
        </div>
    </footer>

    <div id="toast-container" class="toast-container" aria-live="polite"></div>

    <script src="assets/js/app.js"></script>
</body>
</html>
