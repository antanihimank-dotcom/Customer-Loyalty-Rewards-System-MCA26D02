<?php
/**
 * api/redeem-reward.php - Redeems a loyalty reward inside an atomic transaction.
 */
require_once __DIR__ . '/../config.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

if (empty($_SESSION['user_id'])) {
    jsonResponse(false, 'Please sign in to redeem a reward.', [], 401);
}

$userId = (int)$_SESSION['user_id'];
$input  = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$rewardId = (int)($input['reward_id'] ?? 0);
if ($rewardId <= 0) {
    jsonResponse(false, 'Invalid reward selected.', [], 422);
}

$ip = getClientIp();
$ua = getUserAgent();

try {
    $pdo = getPDO();
    $pdo->beginTransaction();

    // Lock user row to serialize concurrent redemptions by the same customer
    $uLock = $pdo->prepare('SELECT user_id FROM users WHERE user_id = :uid FOR UPDATE');
    $uLock->execute([':uid' => $userId]);
    if (!$uLock->fetch()) {
        $pdo->rollBack();
        jsonResponse(false, 'Account not found.', [], 404);
    }

    // Lock reward row
    $rStmt = $pdo->prepare(
        'SELECT reward_id, title, points_cost, stock_qty, is_active
         FROM rewards
         WHERE reward_id = :rid
         FOR UPDATE'
    );
    $rStmt->execute([':rid' => $rewardId]);
    $reward = $rStmt->fetch();

    if (!$reward || !(int)$reward['is_active']) {
        $pdo->rollBack();
        jsonResponse(false, 'This reward is no longer available.', [], 404);
    }

    if ($reward['stock_qty'] !== null && (int)$reward['stock_qty'] <= 0) {
        $pdo->rollBack();
        jsonResponse(false, 'Sorry, this reward is out of stock.', [], 409);
    }

    $balStmt = $pdo->prepare('SELECT COALESCE(SUM(points_change), 0) FROM points_ledger WHERE user_id = :uid');
    $balStmt->execute([':uid' => $userId]);
    $balance = (int)$balStmt->fetchColumn();

    $cost = (int)$reward['points_cost'];
    if ($balance < $cost) {
        $pdo->rollBack();
        jsonResponse(false, sprintf('You need %d more points to redeem "%s".', $cost - $balance, $reward['title']), [], 400);
    }

    $insLedger = $pdo->prepare(
        "INSERT INTO points_ledger (user_id, points_change, reason, reference_id, ip_address, user_agent)
         VALUES (:uid, :pts, 'redemption', :ref, :ip, :ua)"
    );
    $insLedger->execute([
        ':uid' => $userId,
        ':pts' => -$cost,
        ':ref' => $rewardId,
        ':ip'  => $ip,
        ':ua'  => $ua,
    ]);

    $insRed = $pdo->prepare(
        'INSERT INTO redemptions (user_id, reward_id, points_spent, ip_address, user_agent)
         VALUES (:uid, :rid, :cost, :ip, :ua)'
    );
    $insRed->execute([
        ':uid'  => $userId,
        ':rid'  => $rewardId,
        ':cost' => $cost,
        ':ip'   => $ip,
        ':ua'   => $ua,
    ]);

    if ($reward['stock_qty'] !== null) {
        $updStock = $pdo->prepare('UPDATE rewards SET stock_qty = stock_qty - 1 WHERE reward_id = :rid');
        $updStock->execute([':rid' => $rewardId]);
    }

    $pdo->commit();

    $newBalance = $balance - $cost;
    jsonResponse(true, sprintf('Redeemed "%s" for %d points!', $reward['title'], $cost), [
        'balance' => $newBalance,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Unable to redeem reward right now.', [], 500);
}
