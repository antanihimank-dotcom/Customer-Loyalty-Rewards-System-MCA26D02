// assets/js/admin.js - Factory Owner Dashboard Logic
document.addEventListener('DOMContentLoaded', () => {
    const mUsers = document.getElementById('m-users');
    const mCodes = document.getElementById('m-codes');
    const mClaimed = document.getElementById('m-claimed');
    const mPoints = document.getElementById('m-points');
    const mRedemptions = document.getElementById('m-redemptions');
    const mFailed = document.getElementById('m-failed');

    const createBatchForm = document.getElementById('create-batch-form');
    const batchesTbody = document.getElementById('batches-tbody');
    const csvBatchSelect = document.getElementById('csv-batch-select');
    const csvUploadForm = document.getElementById('csv-upload-form');

    const createRewardForm = document.getElementById('create-reward-form');
    const rewardsTbody = document.getElementById('rewards-tbody');

    const attemptsTbody = document.getElementById('attempts-tbody');
    const redemptionsTbody = document.getElementById('admin-redemptions-tbody');

    const codesModal = document.getElementById('codes-modal');
    const modalBatchTitle = document.getElementById('modal-batch-title');
    const modalCodesTbody = document.getElementById('modal-codes-tbody');
    const closeModalBtn = document.getElementById('close-modal-btn');
    const toastContainer = document.getElementById('toast-container');

    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    };

    const showToast = (msg, type = 'success') => {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = msg;
        toastContainer.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    };

    const handleUnauthorized = (res) => {
        if (res.status === 401) {
            window.location.href = 'login.php';
            return true;
        }
        return false;
    };

    const loadMetrics = async () => {
        const res = await fetch('api/metrics.php', { credentials: 'include' });
        if (handleUnauthorized(res)) return;
        const data = await res.json();
        if (!data.success) return;
        const m = data.metrics;
        mUsers.textContent = m.users;
        mCodes.textContent = m.codes;
        mClaimed.textContent = m.claimed;
        mPoints.textContent = m.points;
        mRedemptions.textContent = m.redemptions;
        mFailed.textContent = m.failed;
    };

    const loadBatches = async () => {
        const res = await fetch('api/batches.php', { credentials: 'include' });
        if (handleUnauthorized(res)) return;
        const data = await res.json();
        if (!data.success) return;

        const batches = data.batches || [];
        csvBatchSelect.innerHTML = '<option value="">Select a batch...</option>' +
            batches.map((b) => `<option value="${b.batch_id}">${escapeHtml(b.batch_name)} (${b.points_per_code} pts)</option>`).join('');

        if (!batches.length) {
            batchesTbody.innerHTML = '<tr><td colspan="6" class="empty-state">No product batches created yet.</td></tr>';
            return;
        }

        batchesTbody.innerHTML = batches.map((b) => {
            const active = Number(b.is_active) === 1;
            const statusPill = active
                ? '<span class="pill pill-success">Active</span>'
                : '<span class="pill pill-danger">Inactive</span>';
            const expText = b.expires_at ? new Date(b.expires_at).toLocaleDateString() : 'Never';

            return `
                <tr>
                    <td><strong>${escapeHtml(b.batch_name)}</strong></td>
                    <td>${b.points_per_code} pts</td>
                    <td>${b.total_codes} / ${b.claimed_codes} claimed</td>
                    <td>${expText}</td>
                    <td>${statusPill}</td>
                    <td style="white-space: nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm batch-action" data-action="view" data-id="${b.batch_id}" data-name="${escapeHtml(b.batch_name)}">Codes</button>
                        <button type="button" class="btn btn-secondary btn-sm batch-action" data-action="generate" data-id="${b.batch_id}">+10 Codes</button>
                        <button type="button" class="btn btn-secondary btn-sm batch-action" data-action="toggle" data-id="${b.batch_id}">${active ? 'Pause' : 'Activate'}</button>
                    </td>
                </tr>
            `;
        }).join('');
    };

    const loadRewards = async () => {
        const res = await fetch('api/rewards.php', { credentials: 'include' });
        if (handleUnauthorized(res)) return;
        const data = await res.json();
        if (!data.success) return;

        const rewards = data.rewards || [];
        if (!rewards.length) {
            rewardsTbody.innerHTML = '<tr><td colspan="6" class="empty-state">No rewards configured yet.</td></tr>';
            return;
        }

        rewardsTbody.innerHTML = rewards.map((r) => {
            const active = Number(r.is_active) === 1;
            const statusPill = active
                ? '<span class="pill pill-success">Active</span>'
                : '<span class="pill pill-danger">Inactive</span>';
            const stockText = r.stock_qty === null ? 'Unlimited' : `${r.stock_qty} left`;

            return `
                <tr>
                    <td>
                        <strong>${escapeHtml(r.title)}</strong>
                        <div class="card-subtitle" style="margin-top:0;">${escapeHtml(r.description || '')}</div>
                    </td>
                    <td>${r.points_cost} pts</td>
                    <td>${stockText}</td>
                    <td>${r.redeemed_count}</td>
                    <td>${statusPill}</td>
                    <td style="white-space: nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm reward-action" data-action="toggle" data-id="${r.reward_id}">${active ? 'Deactivate' : 'Activate'}</button>
                        <button type="button" class="btn btn-danger btn-sm reward-action" data-action="delete" data-id="${r.reward_id}">Delete</button>
                    </td>
                </tr>
            `;
        }).join('');
    };

    const loadMonitoring = async () => {
        const res = await fetch('api/attempts.php', { credentials: 'include' });
        if (handleUnauthorized(res)) return;
        const data = await res.json();
        if (!data.success) return;

        const attempts = data.attempts || [];
        if (!attempts.length) {
            attemptsTbody.innerHTML = '<tr><td colspan="4" class="empty-state">No failed or flagged attempts recorded.</td></tr>';
        } else {
            attemptsTbody.innerHTML = attempts.map((a) => {
                const pillClass = a.attempt_status === 'rate_limited' ? 'pill-danger' : 'pill-warning';
                return `
                    <tr>
                        <td><span class="pill ${pillClass}">${escapeHtml(a.attempt_status)}</span></td>
                        <td class="mono">${escapeHtml(a.code_attempted)}</td>
                        <td class="mono">${escapeHtml(a.ip_address)}</td>
                        <td>${new Date(a.attempt_at).toLocaleString()}</td>
                    </tr>
                `;
            }).join('');
        }

        const redemptions = data.redemptions || [];
        if (!redemptions.length) {
            redemptionsTbody.innerHTML = '<tr><td colspan="4" class="empty-state">No reward redemptions yet.</td></tr>';
        } else {
            redemptionsTbody.innerHTML = redemptions.map((rd) => `
                <tr>
                    <td>${escapeHtml(rd.email)}</td>
                    <td>${escapeHtml(rd.title)}</td>
                    <td>-${rd.points_spent} pts</td>
                    <td>${new Date(rd.created_at).toLocaleString()}</td>
                </tr>
            `).join('');
        }
    };

    const refreshAll = () => {
        loadMetrics();
        loadBatches();
        loadRewards();
        loadMonitoring();
    };

    // Create Batch
    createBatchForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('create-batch-btn');
        btn.disabled = true;

        try {
            const payload = {
                action: 'create',
                batch_name: document.getElementById('batch-name').value.trim(),
                points_per_code: Number(document.getElementById('batch-points').value),
                code_count: Number(document.getElementById('batch-count').value || 0),
                expires_at: document.getElementById('batch-expires').value,
            };
            const res = await fetch('api/batches.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (data.success) {
                showToast(data.message, 'success');
                createBatchForm.reset();
                document.getElementById('batch-points').value = 25;
                document.getElementById('batch-count').value = 10;
                refreshAll();
            } else {
                showToast(data.message || 'Failed to create batch.', 'error');
            }
        } catch (err) {
            showToast('Network error creating batch.', 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // Batch Row Actions
    batchesTbody.addEventListener('click', async (e) => {
        const btn = e.target.closest('.batch-action');
        if (!btn) return;
        const action = btn.dataset.action;
        const batchId = Number(btn.dataset.id);

        if (action === 'view') {
            modalBatchTitle.textContent = `Box Codes — ${btn.dataset.name}`;
            modalCodesTbody.innerHTML = '<tr><td colspan="3" class="empty-state">Loading...</td></tr>';
            codesModal.classList.remove('hidden');

            const res = await fetch(`api/batches.php?batch_id=${batchId}`, { credentials: 'include' });
            const data = await res.json();
            const codes = data.codes || [];
            if (!codes.length) {
                modalCodesTbody.innerHTML = '<tr><td colspan="3" class="empty-state">No codes in this batch yet.</td></tr>';
            } else {
                modalCodesTbody.innerHTML = codes.map((c) => {
                    const claimed = Boolean(c.claimed_by);
                    const statusPill = claimed
                        ? '<span class="pill pill-neutral">Claimed</span>'
                        : '<span class="pill pill-success">Available</span>';
                    return `
                        <tr>
                            <td class="mono">${escapeHtml(c.code)}</td>
                            <td>${statusPill}</td>
                            <td>${escapeHtml(c.claimed_by || '—')}</td>
                        </tr>
                    `;
                }).join('');
            }
            return;
        }

        const payload = action === 'generate'
            ? { action: 'generate', batch_id: batchId, count: 10 }
            : { action: 'toggle', batch_id: batchId };

        const res = await fetch('api/batches.php', {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        showToast(data.message, data.success ? 'success' : 'error');
        if (data.success) refreshAll();
    });

    closeModalBtn.addEventListener('click', () => codesModal.classList.add('hidden'));
    codesModal.addEventListener('click', (e) => {
        if (e.target === codesModal) codesModal.classList.add('hidden');
    });

    // CSV Upload
    csvUploadForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('csv-upload-btn');
        const batchId = csvBatchSelect.value;
        const file = document.getElementById('csv-file').files[0];
        if (!batchId || !file) {
            showToast('Select a batch and CSV file.', 'error');
            return;
        }
        btn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('batch_id', batchId);
            fd.append('csv', file);
            const res = await fetch('api/upload_codes.php', {
                method: 'POST',
                credentials: 'include',
                body: fd,
            });
            const data = await res.json();
            showToast(data.message, data.success ? 'success' : 'error');
            if (data.success) {
                csvUploadForm.reset();
                refreshAll();
            }
        } catch (err) {
            showToast('Network error during CSV upload.', 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // Create Reward
    createRewardForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('create-reward-btn');
        btn.disabled = true;
        try {
            const stockVal = document.getElementById('reward-stock').value;
            const payload = {
                action: 'create',
                title: document.getElementById('reward-title').value.trim(),
                description: document.getElementById('reward-desc').value.trim(),
                points_cost: Number(document.getElementById('reward-cost').value),
                stock_qty: stockVal === '' ? null : Number(stockVal),
            };
            const res = await fetch('api/rewards.php', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            showToast(data.message, data.success ? 'success' : 'error');
            if (data.success) {
                createRewardForm.reset();
                document.getElementById('reward-cost').value = 50;
                refreshAll();
            }
        } catch (err) {
            showToast('Network error adding reward.', 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // Reward Row Actions
    rewardsTbody.addEventListener('click', async (e) => {
        const btn = e.target.closest('.reward-action');
        if (!btn) return;
        const action = btn.dataset.action;
        const rewardId = Number(btn.dataset.id);

        if (action === 'delete' && !confirm('Permanently delete this reward?')) {
            return;
        }

        const res = await fetch('api/rewards.php', {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action, reward_id: rewardId }),
        });
        const data = await res.json();
        showToast(data.message, data.success ? 'success' : 'error');
        if (data.success) refreshAll();
    });

    refreshAll();
});
