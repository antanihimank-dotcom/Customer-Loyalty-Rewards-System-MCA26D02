<?php
/**
 * api/redeem-code.php - Validates a box code, prevents reuse/race conditions/brute force,
 * and credits loyalty points inside an atomic MySQL transaction.
 */
require_once __DIR__ . '/../config.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

if (empty($_SESSION['user_id'])) {
    jsonResponse(false, 'Please sign in to claim a box code.', ['code' => 'UNAUTHENTICATED'], 401);
}

$userId = (int)$_SESSION['user_id'];
$input  = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$rawCode = trim((string)($input['code'] ?? ''));
$code    = strtoupper(preg_replace('/[\s-]+/', '', $rawCode));

if (!preg_match('/^[A-Z0-9]{12}$/', $code)) {
    jsonResponse(false, 'Box code must be 12 alphanumeric characters (e.g. BOX100000001).', ['code' => 'INVALID_FORMAT'], 422);
}

$ip = getClientIp();
$ua = getUserAgent();

try {
    $pdo = getPDO();

    $logAttempt = function (?int $uid, string $attemptedCode, string $status) use ($pdo, $ip, $ua): void {
        $stmt = $pdo->prepare(
            'INSERT INTO code_attempts (user_id, code_attempted, attempt_status, ip_address, user_agent)
             VALUES (:uid, :code, :status, :ip, :ua)'
        );
        $stmt->execute([
            ':uid'    => $uid,
            ':code'   => substr($attemptedCode, 0, 32),
            ':status' => $status,
            ':ip'     => $ip,
            ':ua'     => $ua,
        ]);
    };

    // Rate-limit check: max 5 failed attempts per IP in the last 60 seconds
    $rateStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM code_attempts
         WHERE ip_address = :ip
           AND attempt_status != 'success'
           AND attempt_at > (NOW() - INTERVAL 1 MINUTE)"
    );
    $rateStmt->execute([':ip' => $ip]);
    if ((int)$rateStmt->fetchColumn() >= 5) {
        $logAttempt($userId, $code, 'rate_limited');
        jsonResponse(false, 'Too many failed attempts. Please wait 1 minute and try again.', ['code' => 'RATE_LIMITED'], 429);
    }

    $pdo->beginTransaction();

    // Lock the box code row and join its batch
    $codeStmt = $pdo->prepare(
        'SELECT bc.code_id, bc.is_active AS code_active,
                b.batch_id, b.batch_name, b.points_per_code, b.is_active AS batch_active, b.expires_at
         FROM box_codes bc
         JOIN batches b ON bc.batch_id = b.batch_id
         WHERE bc.code = :code
         FOR UPDATE'
    );
    $codeStmt->execute([':code' => $code]);
    $row = $codeStmt->fetch();

    if (!$row) {
        $pdo->rollBack();
        $logAttempt($userId, $code, 'invalid');
        jsonResponse(false, 'Invalid or unissued box code.', ['code' => 'INVALID_CODE'], 404);
    }

    if (!(int)$row['code_active'] || !(int)$row['batch_active']) {
        $pdo->rollBack();
        $logAttempt($userId, $code, 'inactive');
        jsonResponse(false, 'This box code or batch is currently inactive.', ['code' => 'INACTIVE_CODE'], 400);
    }

    if ($row['expires_at'] !== null && strtotime($row['expires_at']) < time()) {
        $pdo->rollBack();
        $logAttempt($userId, $code, 'expired');
        jsonResponse(false, 'This product batch has expired.', ['code' => 'EXPIRED_BATCH'], 400);
    }

    // Lock / check one-to-one redemption record
    $usedStmt = $pdo->prepare('SELECT user_id FROM code_redemptions WHERE code_id = :cid FOR UPDATE');
    $usedStmt->execute([':cid' => (int)$row['code_id']]);
    if ($usedStmt->fetch()) {
        $pdo->rollBack();
        $logAttempt($userId, $code, 'used');
        jsonResponse(false, 'This box code has already been claimed.', ['code' => 'ALREADY_USED'], 409);
    }

    $pointsEarned = (int)$row['points_per_code'];

    $insRedeem = $pdo->prepare(
        'INSERT INTO code_redemptions (code_id, user_id) VALUES (:cid, :uid)'
    );
    $insRedeem->execute([
        ':cid' => (int)$row['code_id'],
        ':uid' => $userId,
    ]);

    $insLedger = $pdo->prepare(
        "INSERT INTO points_ledger (user_id, points_change, reason, reference_id, ip_address, user_agent)
         VALUES (:uid, :pts, 'purchase', :ref, :ip, :ua)"
    );
    $insLedger->execute([
        ':uid' => $userId,
        ':pts' => $pointsEarned,
        ':ref' => (int)$row['code_id'],
        ':ip'  => $ip,
        ':ua'  => $ua,
    ]);

    $logAttempt($userId, $code, 'success');

    $pdo->commit();

    $balStmt = $pdo->prepare('SELECT COALESCE(SUM(points_change), 0) FROM points_ledger WHERE user_id = :uid');
    $balStmt->execute([':uid' => $userId]);
    $balance = (int)$balStmt->fetchColumn();

    jsonResponse(true, sprintf('Verified! +%d points added from %s.', $pointsEarned, $row['batch_name']), [
        'code'       => 'CLAIMED',
        'earned'     => $pointsEarned,
        'balance'    => $balance,
        'batch_name' => $row['batch_name'],
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Unable to process claim right now. Please try again.', ['code' => 'SERVER_ERROR'], 500);
}
