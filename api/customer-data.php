<?php
/**
 * api/customer-data.php - Fetch customer points balance, active rewards, and history.
 */
require_once __DIR__ . '/../config.php';

session_start();

if (empty($_SESSION['user_id'])) {
    jsonResponse(false, 'Authentication required.', [], 401);
}

$userId = (int)$_SESSION['user_id'];

try {
    $pdo = getPDO();

    $balStmt = $pdo->prepare('SELECT COALESCE(SUM(points_change), 0) FROM points_ledger WHERE user_id = :uid');
    $balStmt->execute([':uid' => $userId]);
    $balance = (int)$balStmt->fetchColumn();

    $rewStmt = $pdo->query(
        'SELECT reward_id, title, description, points_cost, stock_qty
         FROM rewards
         WHERE is_active = 1
         ORDER BY points_cost ASC, reward_id DESC'
    );
    $rewards = $rewStmt->fetchAll();

    $claimsStmt = $pdo->prepare(
        'SELECT bc.code, b.batch_name, b.points_per_code, cr.redeemed_at
         FROM code_redemptions cr
         JOIN box_codes bc ON cr.code_id = bc.code_id
         JOIN batches b ON bc.batch_id = b.batch_id
         WHERE cr.user_id = :uid
         ORDER BY cr.redeemed_at DESC
         LIMIT 10'
    );
    $claimsStmt->execute([':uid' => $userId]);
    $claims = $claimsStmt->fetchAll();

    $redStmt = $pdo->prepare(
        'SELECT r.title, rd.points_spent, rd.created_at
         FROM redemptions rd
         JOIN rewards r ON rd.reward_id = r.reward_id
         WHERE rd.user_id = :uid
         ORDER BY rd.created_at DESC
         LIMIT 10'
    );
    $redStmt->execute([':uid' => $userId]);
    $redemptions = $redStmt->fetchAll();

    jsonResponse(true, 'Customer data loaded.', [
        'balance'     => $balance,
        'rewards'     => $rewards,
        'claims'      => $claims,
        'redemptions' => $redemptions,
    ]);
} catch (Throwable $e) {
    jsonResponse(false, 'Failed to load account data.', [], 500);
}
