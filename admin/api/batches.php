<?php
/**
 * admin/api/batches.php - List batches, view batch codes, create batch + generate codes, toggle active
 */
require_once __DIR__ . '/../../config.php';

session_start();
if (empty($_SESSION['admin_id'])) {
    jsonResponse(false, 'Owner authentication required.', [], 401);
}

$adminId = (int)$_SESSION['admin_id'];

function generateRandomCode(int $length = 12): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max   = strlen($chars) - 1;
    $out   = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, $max)];
    }
    return $out;
}

try {
    $pdo = getPDO();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['batch_id'])) {
            $batchId = (int)$_GET['batch_id'];
            $stmt = $pdo->prepare(
                'SELECT bc.code, bc.is_active, u.email AS claimed_by, cr.redeemed_at
                 FROM box_codes bc
                 LEFT JOIN code_redemptions cr ON bc.code_id = cr.code_id
                 LEFT JOIN users u ON cr.user_id = u.user_id
                 WHERE bc.batch_id = :bid
                 ORDER BY bc.code_id DESC
                 LIMIT 200'
            );
            $stmt->execute([':bid' => $batchId]);
            jsonResponse(true, 'Codes loaded.', ['codes' => $stmt->fetchAll()]);
        }

        $sql = 'SELECT b.batch_id, b.batch_name, b.points_per_code, b.is_active, b.expires_at, b.created_at,
                       COUNT(bc.code_id) AS total_codes,
                       COUNT(cr.code_id) AS claimed_codes
                FROM batches b
                LEFT JOIN box_codes bc ON b.batch_id = bc.batch_id
                LEFT JOIN code_redemptions cr ON bc.code_id = cr.code_id
                GROUP BY b.batch_id
                ORDER BY b.created_at DESC';
        $batches = $pdo->query($sql)->fetchAll();
        jsonResponse(true, 'Batches loaded.', ['batches' => $batches]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed.', [], 405);
    }

    $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $input['action'] ?? 'create';

    if ($action === 'toggle') {
        $batchId = (int)($input['batch_id'] ?? 0);
        if ($batchId <= 0) {
            jsonResponse(false, 'Invalid batch ID.', [], 422);
        }
        $upd = $pdo->prepare('UPDATE batches SET is_active = NOT is_active WHERE batch_id = :bid');
        $upd->execute([':bid' => $batchId]);
        jsonResponse(true, 'Batch status updated.');
    }

    if ($action === 'generate') {
        $batchId = (int)($input['batch_id'] ?? 0);
        $count   = min(500, max(1, (int)($input['count'] ?? 10)));
        $chk     = $pdo->prepare('SELECT 1 FROM batches WHERE batch_id = :bid');
        $chk->execute([':bid' => $batchId]);
        if (!$chk->fetch()) {
            jsonResponse(false, 'Batch not found.', [], 404);
        }

        $pdo->beginTransaction();
        $ins = $pdo->prepare('INSERT IGNORE INTO box_codes (batch_id, code, is_active) VALUES (:bid, :code, 1)');
        $inserted = 0;
        $attempts = 0;
        while ($inserted < $count && $attempts < $count * 5) {
            $attempts++;
            $ins->execute([':bid' => $batchId, ':code' => generateRandomCode()]);
            $inserted += $ins->rowCount();
        }
        $pdo->commit();
        jsonResponse(true, sprintf('Generated %d new box codes.', $inserted), ['inserted' => $inserted]);
    }

    if ($action === 'create') {
        $name   = trim($input['batch_name'] ?? '');
        $points = (int)($input['points_per_code'] ?? 0);
        $count  = min(500, max(0, (int)($input['code_count'] ?? 0)));
        $expRaw = trim($input['expires_at'] ?? '');
        $expiresAt = $expRaw !== '' ? date('Y-m-d H:i:s', strtotime($expRaw)) : null;

        if ($name === '') {
            jsonResponse(false, 'Batch name is required.', [], 422);
        }
        if ($points <= 0) {
            jsonResponse(false, 'Points per code must be at least 1.', [], 422);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO batches (batch_name, points_per_code, is_active, expires_at, created_by)
             VALUES (:name, :pts, 1, :exp, :admin)'
        );
        $stmt->execute([
            ':name'  => $name,
            ':pts'   => $points,
            ':exp'   => $expiresAt,
            ':admin' => $adminId,
        ]);
        $batchId = (int)$pdo->lastInsertId();

        $inserted = 0;
        if ($count > 0) {
            $ins = $pdo->prepare('INSERT IGNORE INTO box_codes (batch_id, code, is_active) VALUES (:bid, :code, 1)');
            $attempts = 0;
            while ($inserted < $count && $attempts < $count * 5) {
                $attempts++;
                $ins->execute([':bid' => $batchId, ':code' => generateRandomCode()]);
                $inserted += $ins->rowCount();
            }
        }
        $pdo->commit();

        jsonResponse(true, sprintf('Batch "%s" created (%d codes generated).', $name, $inserted), [
            'batch_id' => $batchId,
            'inserted' => $inserted,
        ], 201);
    }

    jsonResponse(false, 'Unknown batch action.', [], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Batch operation failed.', [], 500);
}
