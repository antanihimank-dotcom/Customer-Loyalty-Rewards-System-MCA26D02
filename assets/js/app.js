// assets/js/app.js - Customer Home, Unified Auth & Rewards Portal Logic
document.addEventListener('DOMContentLoaded', () => {
    const authView = document.getElementById('auth-view');
    const dashboardView = document.getElementById('dashboard-view');
    const publicNavLinks = document.getElementById('public-nav-links');
    const navSigninCta = document.getElementById('nav-signin-cta');
    const navPointsPill = document.getElementById('nav-points-pill');
    const navPoints = document.getElementById('nav-points');
    const navUserName = document.getElementById('nav-user-name');
    const logoutBtn = document.getElementById('logout-btn');

    const tabBtns = document.querySelectorAll('.tab-btn');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const ownerLoginForm = document.getElementById('owner-login-form');
    const authAlert = document.getElementById('auth-alert');

    const claimForm = document.getElementById('claim-form');
    const boxCodeInput = document.getElementById('box-code');
    const claimBtn = document.getElementById('claim-btn');
    const claimAlert = document.getElementById('claim-alert');

    const balanceValue = document.getElementById('balance-value');
    const rewardsGrid = document.getElementById('rewards-grid');
    const claimsTbody = document.getElementById('claims-tbody');
    const redemptionsTbody = document.getElementById('redemptions-tbody');
    const toastContainer = document.getElementById('toast-container');

    let currentBalance = 0;

    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    };

    const showAlert = (el, message, type = 'success') => {
        el.textContent = message;
        el.className = `alert ${type}`;
    };

    const hideAlert = (el) => {
        el.className = 'alert hidden';
        el.textContent = '';
    };

    const showToast = (message, type = 'success') => {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        toastContainer.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    };

    const setButtonLoading = (btn, loading, defaultText) => {
        if (loading) {
            btn.disabled = true;
            btn.dataset.origText = btn.textContent;
            btn.innerHTML = '<span class="spinner"></span> Please wait...';
        } else {
            btn.disabled = false;
            btn.textContent = defaultText || btn.dataset.origText || 'Submit';
        }
    };

    const updateBalanceUI = (pts) => {
        currentBalance = Number(pts) || 0;
        balanceValue.textContent = currentBalance;
        navPoints.textContent = currentBalance;
    };

    const setAuthenticatedUI = (user) => {
        if (user) {
            authView.classList.add('hidden');
            publicNavLinks.classList.add('hidden');
            navSigninCta.classList.add('hidden');
            dashboardView.classList.remove('hidden');
            navPointsPill.classList.remove('hidden');
            navUserName.classList.remove('hidden');
            logoutBtn.classList.remove('hidden');
            navUserName.textContent = user.full_name;
            loadCustomerData();
        } else {
            dashboardView.classList.add('hidden');
            navPointsPill.classList.add('hidden');
            navUserName.classList.add('hidden');
            logoutBtn.classList.add('hidden');
            authView.classList.remove('hidden');
            publicNavLinks.classList.remove('hidden');
            navSigninCta.classList.remove('hidden');
        }
    };

    // Unified Auth Tabs (Customer Sign In | Create Account | Owner Sign In)
    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            tabBtns.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            hideAlert(authAlert);

            loginForm.classList.add('hidden');
            registerForm.classList.add('hidden');
            ownerLoginForm.classList.add('hidden');

            if (btn.dataset.tab === 'login') {
                loginForm.classList.remove('hidden');
            } else if (btn.dataset.tab === 'register') {
                registerForm.classList.remove('hidden');
            } else if (btn.dataset.tab === 'owner') {
                ownerLoginForm.classList.remove('hidden');
            }
        });
    });

    // Check Customer Session
    const checkSession = async () => {
        try {
            const res = await fetch('api/auth.php', { credentials: 'include' });
            const data = await res.json();
            if (data.success && data.authenticated) {
                setAuthenticatedUI(data.user);
            } else {
                setAuthenticatedUI(null);
            }
        } catch (err) {
            setAuthenticatedUI(null);
        }
    };

    // Customer Login
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideAlert(authAlert);
        const submitBtn = document.getElementById('login-submit');
        setButtonLoading(submitBtn, true);

        try {
            const payload = {
                action: 'login',
                email: loginForm.email.value.trim(),
                password: loginForm.password.value,
            };
            const res = await fetch('api/auth.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (data.success) {
                loginForm.reset();
                showToast('Signed in successfully!', 'success');
                setAuthenticatedUI(data.user);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                showAlert(authAlert, data.message || 'Sign in failed.', 'error');
            }
        } catch (err) {
            showAlert(authAlert, 'Network error while signing in.', 'error');
        } finally {
            setButtonLoading(submitBtn, false, 'Sign In as Customer');
        }
    });

    // Customer Register
    registerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideAlert(authAlert);
        const submitBtn = document.getElementById('reg-submit');
        setButtonLoading(submitBtn, true);

        try {
            const payload = {
                action: 'register',
                full_name: registerForm.full_name.value.trim(),
                email: registerForm.email.value.trim(),
                password: registerForm.password.value,
                password_confirm: registerForm.password_confirm.value,
            };
            const res = await fetch('api/auth.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (data.success) {
                registerForm.reset();
                showToast('Account created! Welcome to BoxRewards.', 'success');
                setAuthenticatedUI(data.user);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                showAlert(authAlert, data.message || 'Registration failed.', 'error');
            }
        } catch (err) {
            showAlert(authAlert, 'Network error during registration.', 'error');
        } finally {
            setButtonLoading(submitBtn, false, 'Create Customer Account');
        }
    });

    // Factory Owner Login (Unified right inside index.php)
    ownerLoginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideAlert(authAlert);
        const submitBtn = document.getElementById('owner-submit');
        setButtonLoading(submitBtn, true);

        try {
            const res = await fetch('admin/login.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    email: ownerLoginForm.email.value.trim(),
                    password: ownerLoginForm.password.value,
                }),
            });
            const data = await res.json();
            if (data.success) {
                window.location.href = 'admin/dashboard.php';
            } else {
                showAlert(authAlert, data.message || 'Invalid owner credentials.', 'error');
            }
        } catch (err) {
            showAlert(authAlert, 'Network error during owner sign in.', 'error');
        } finally {
            setButtonLoading(submitBtn, false, 'Sign In to Owner Dashboard');
        }
    });

    // Customer Logout
    logoutBtn.addEventListener('click', async () => {
        try {
            await fetch('api/auth.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'logout' }),
            });
        } finally {
            setAuthenticatedUI(null);
            showToast('Signed out.', 'success');
        }
    });

    // Load Dashboard Data
    const loadCustomerData = async () => {
        try {
            const res = await fetch('api/customer-data.php', { credentials: 'include' });
            const data = await res.json();
            if (!data.success) {
                if (res.status === 401) setAuthenticatedUI(null);
                return;
            }
            updateBalanceUI(data.balance);
            renderRewards(data.rewards || []);
            renderClaims(data.claims || []);
            renderRedemptions(data.redemptions || []);
        } catch (err) {
            showToast('Failed to load rewards data.', 'error');
        }
    };

    const renderRewards = (rewards) => {
        if (!rewards.length) {
            rewardsGrid.innerHTML = '<div class="card empty-state">No rewards available right now.</div>';
            return;
        }
        rewardsGrid.innerHTML = rewards.map((rw) => {
            const cost = Number(rw.points_cost);
            const stock = rw.stock_qty === null ? null : Number(rw.stock_qty);
            const outOfStock = stock !== null && stock <= 0;
            const cantAfford = currentBalance < cost;
            const disabled = outOfStock || cantAfford;

            let stockPill = '<span class="pill pill-success">Unlimited</span>';
            if (outOfStock) {
                stockPill = '<span class="pill pill-danger">Out of stock</span>';
            } else if (stock !== null) {
                stockPill = `<span class="pill pill-neutral">${stock} left</span>`;
            }

            let btnLabel = `Redeem (${cost} pts)`;
            if (outOfStock) btnLabel = 'Out of Stock';
            else if (cantAfford) btnLabel = `Need ${cost - currentBalance} more pts`;

            return `
                <article class="card reward-card">
                    <div>
                        <div class="reward-art" aria-hidden="true">
                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 12 20 22 4 22 4 12"/>
                                <rect x="2" y="7" width="20" height="5"/>
                                <line x1="12" y1="22" x2="12" y2="7"/>
                                <path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/>
                                <path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>
                            </svg>
                        </div>
                        <div class="reward-meta">
                            <span class="cost-badge">${cost} pts</span>
                            ${stockPill}
                        </div>
                        <h3 class="card-title">${escapeHtml(rw.title)}</h3>
                        <p class="card-subtitle">${escapeHtml(rw.description || 'Factory loyalty reward.')}</p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-primary btn-full redeem-reward-btn"
                        data-id="${rw.reward_id}"
                        ${disabled ? 'disabled' : ''}
                    >${escapeHtml(btnLabel)}</button>
                </article>
            `;
        }).join('');
    };

    const renderClaims = (claims) => {
        if (!claims.length) {
            claimsTbody.innerHTML = '<tr><td colspan="4" class="empty-state">No box codes claimed yet.</td></tr>';
            return;
        }
        claimsTbody.innerHTML = claims.map((c) => `
            <tr>
                <td class="mono">${escapeHtml(c.code)}</td>
                <td>${escapeHtml(c.batch_name)}</td>
                <td><span class="pill pill-success">+${c.points_per_code}</span></td>
                <td>${new Date(c.redeemed_at).toLocaleDateString()}</td>
            </tr>
        `).join('');
    };

    const renderRedemptions = (redemptions) => {
        if (!redemptions.length) {
            redemptionsTbody.innerHTML = '<tr><td colspan="3" class="empty-state">No rewards redeemed yet.</td></tr>';
            return;
        }
        redemptionsTbody.innerHTML = redemptions.map((r) => `
            <tr>
                <td>${escapeHtml(r.title)}</td>
                <td><span class="pill pill-warning">-${r.points_spent} pts</span></td>
                <td>${new Date(r.created_at).toLocaleDateString()}</td>
            </tr>
        `).join('');
    };

    // Claim Box Code
    claimForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideAlert(claimAlert);
        const code = boxCodeInput.value.trim();
        if (!code) {
            showAlert(claimAlert, 'Please enter your 12-character box code.', 'error');
            return;
        }
        setButtonLoading(claimBtn, true);

        try {
            const res = await fetch('api/redeem-code.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ code }),
            });
            const data = await res.json();
            if (data.success) {
                showAlert(claimAlert, data.message, 'success');
                showToast(`+${data.earned} points earned!`, 'success');
                boxCodeInput.value = '';
                await loadCustomerData();
            } else {
                showAlert(claimAlert, data.message || 'Could not verify code.', 'error');
            }
        } catch (err) {
            showAlert(claimAlert, 'Network error. Please try again.', 'error');
        } finally {
            setButtonLoading(claimBtn, false, 'Claim Points');
        }
    });

    // Redeem Reward
    rewardsGrid.addEventListener('click', async (e) => {
        const btn = e.target.closest('.redeem-reward-btn');
        if (!btn || btn.disabled) return;
        const rewardId = Number(btn.dataset.id);
        setButtonLoading(btn, true);

        try {
            const res = await fetch('api/redeem-reward.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ reward_id: rewardId }),
            });
            const data = await res.json();
            if (data.success) {
                showToast(data.message, 'success');
                await loadCustomerData();
            } else {
                showToast(data.message || 'Redemption failed.', 'error');
                await loadCustomerData();
            }
        } catch (err) {
            showToast('Network error during redemption.', 'error');
        }
    });

    checkSession();
});
