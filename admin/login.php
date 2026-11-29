<?php
/**
 * admin/login.php - Factory Owner Authentication Portal
 */
require_once __DIR__ . '/../config.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $email = strtolower(trim($input['email'] ?? ''));
    $pass  = $input['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        jsonResponse(false, 'Email and password are required.', [], 422);
    }

    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT admin_id, full_name, email, password_hash FROM admins WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($pass, $admin['password_hash'])) {
            jsonResponse(false, 'Invalid owner credentials.', [], 401);
        }

        session_regenerate_id(true);
        $_SESSION['admin_id']   = (int)$admin['admin_id'];
        $_SESSION['admin_name'] = $admin['full_name'];

        jsonResponse(true, 'Owner signed in.', ['redirect' => 'dashboard.php']);
    } catch (Throwable $e) {
        jsonResponse(false, 'Database connection error.', [], 500);
    }
}

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Sign In — BoxRewards</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="../index.php" class="brand">
                <span class="brand-mark">BR</span>
                <span>BoxRewards</span>
            </a>
            <div class="nav-actions">
                <a href="../index.php" class="btn btn-secondary btn-sm">Customer Portal</a>
            </div>
        </div>
    </header>

    <main class="container main-content">
        <section class="auth-wrapper">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h1 class="card-title" style="font-size: 1.35rem;">Factory Owner Portal</h1>
                        <p class="card-subtitle">Sign in to manage box code batches, rewards, and fraud alerts.</p>
                    </div>
                </div>

                <form id="admin-login-form">
                    <div class="form-group">
                        <label for="admin-email">Owner Email</label>
                        <input type="email" id="admin-email" name="email" placeholder="owner@example.com" required>
                    </div>
                    <div class="form-group">
                        <label for="admin-password">Password</label>
                        <input type="password" id="admin-password" name="password" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full" id="admin-login-btn">Sign In to Dashboard</button>
                </form>

                <div id="admin-login-alert" class="alert hidden" role="alert"></div>
            </div>
        </section>
    </main>

    <script>
        document.getElementById('admin-login-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const alertEl = document.getElementById('admin-login-alert');
            const btn = document.getElementById('admin-login-btn');
            alertEl.className = 'alert hidden';
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Signing in...';

            try {
                const res = await fetch('login.php', {
                    method: 'POST',
                    credentials: 'include',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        email: document.getElementById('admin-email').value.trim(),
                        password: document.getElementById('admin-password').value,
                    }),
                });
                const data = await res.json();
                if (data.success) {
                    window.location.href = data.redirect || 'dashboard.php';
                } else {
                    alertEl.textContent = data.message || 'Sign in failed.';
                    alertEl.className = 'alert error';
                }
            } catch (err) {
                alertEl.textContent = 'Network error. Please try again.';
                alertEl.className = 'alert error';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Sign In to Dashboard';
            }
        });
    </script>
</body>
</html>
