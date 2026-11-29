<?php
/**
 * api/auth.php - Customer authentication (register, login, logout, session check)
 */
require_once __DIR__ . '/../config.php';

session_start();

try {
    $pdo = getPDO();
} catch (Throwable $e) {
    jsonResponse(false, 'Database connection failed. Check your configuration.', [], 500);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (empty($_SESSION['user_id'])) {
        jsonResponse(true, 'Not authenticated', ['authenticated' => false, 'user' => null]);
    }
    $stmt = $pdo->prepare('SELECT user_id, full_name, email, created_at FROM users WHERE user_id = :uid');
    $stmt->execute([':uid' => (int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        jsonResponse(true, 'Not authenticated', ['authenticated' => false, 'user' => null]);
    }
    jsonResponse(true, 'Authenticated', ['authenticated' => true, 'user' => $user]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$action = $input['action'] ?? '';

if ($action === 'logout') {
    unset($_SESSION['user_id']);
    jsonResponse(true, 'Logged out successfully.');
}

if ($action === 'register') {
    $fullName = trim($input['full_name'] ?? '');
    $email    = strtolower(trim($input['email'] ?? ''));
    $pass     = $input['password'] ?? '';
    $passConf = $input['password_confirm'] ?? '';

    if ($fullName === '' || strlen($fullName) < 2) {
        jsonResponse(false, 'Please enter your full name (at least 2 characters).', [], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(false, 'Please enter a valid email address.', [], 422);
    }
    if (strlen($pass) < 6) {
        jsonResponse(false, 'Password must be at least 6 characters.', [], 422);
    }
    if ($pass !== $passConf) {
        jsonResponse(false, 'Passwords do not match.', [], 422);
    }

    $chk = $pdo->prepare('SELECT 1 FROM users WHERE email = :email');
    $chk->execute([':email' => $email]);
    if ($chk->fetch()) {
        jsonResponse(false, 'An account with this email already exists.', [], 409);
    }

    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $ins = $pdo->prepare('INSERT INTO users (full_name, email, password_hash) VALUES (:name, :email, :hash)');
    $ins->execute([
        ':name'  => $fullName,
        ':email' => $email,
        ':hash'  => $hash,
    ]);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$pdo->lastInsertId();

    jsonResponse(true, 'Account created! Welcome to BoxRewards.', [
        'user' => [
            'user_id'   => $_SESSION['user_id'],
            'full_name' => $fullName,
            'email'     => $email,
        ],
    ], 201);
}

if ($action === 'login') {
    $email = strtolower(trim($input['email'] ?? ''));
    $pass  = $input['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        jsonResponse(false, 'Email and password are required.', [], 422);
    }

    $stmt = $pdo->prepare('SELECT user_id, full_name, email, password_hash FROM users WHERE email = :email');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($pass, $user['password_hash'])) {
        jsonResponse(false, 'Invalid email or password.', [], 401);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['user_id'];

    jsonResponse(true, 'Signed in successfully.', [
        'user' => [
            'user_id'   => (int)$user['user_id'],
            'full_name' => $user['full_name'],
            'email'     => $user['email'],
        ],
    ]);
}

jsonResponse(false, 'Unknown auth action.', [], 400);
