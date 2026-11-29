<?php
/**
 * admin/api/rewards.php - Owner CRUD for Loyalty Rewards
 */
require_once __DIR__ . '/../../config.php';

session_start();
if (empty($_SESSION['admin_id'])) {
    jsonResponse(false, 'Owner authentication required.', [], 401);
}

try {
    $pdo = getPDO();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $sql = 'SELECT r.reward_id, r.title, r.description, r.points_cost, r.stock_qty, r.is_active,
                       COUNT(rd.redemption_id) AS redeemed_count
                FROM rewards r
                LEFT JOIN redemptions rd ON r.reward_id = rd.reward_id
                GROUP BY r.reward_id
                ORDER BY r.created_at DESC';
        jsonResponse(true, 'Rewards loaded.', ['rewards' => $pdo->query($sql)->fetchAll()]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method not allowed.', [], 405);
    }

    $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $input['action'] ?? 'create';

    if ($action === 'create') {
        $title = trim($input['title'] ?? '');
        $desc  = trim($input['description'] ?? '');
        $cost  = (int)($input['points_cost'] ?? 0);
        $stock = $input['stock_qty'] === '' || $input['stock_qty'] === null ? null : (int)$input['stock_qty'];

        if ($title === '') {
            jsonResponse(false, 'Reward title is required.', [], 422);
        }
        if ($cost <= 0) {
            jsonResponse(false, 'Points cost must be greater than 0.', [], 422);
        }
        if ($stock !== null && $stock < 0) {
            jsonResponse(false, 'Stock quantity cannot be negative.', [], 422);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO rewards (title, description, points_cost, stock_qty, is_active)
             VALUES (:title, :desc, :cost, :stock, 1)'
        );
        $stmt->execute([
            ':title' => $title,
            ':desc'  => $desc,
            ':cost'  => $cost,
            ':stock' => $stock,
        ]);

        jsonResponse(true, sprintf('Reward "%s" added.', $title), ['reward_id' => (int)$pdo->lastInsertId()], 201);
    }

    $rewardId = (int)($input['reward_id'] ?? 0);
    if ($rewardId <= 0) {
        jsonResponse(false, 'Invalid reward ID.', [], 422);
    }

    if ($action === 'toggle') {
        $upd = $pdo->prepare('UPDATE rewards SET is_active = NOT is_active WHERE reward_id = :rid');
        $upd->execute([':rid' => $rewardId]);
        jsonResponse(true, 'Reward status updated.');
    }

    if ($action === 'delete') {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM redemptions WHERE reward_id = :rid');
        $chk->execute([':rid' => $rewardId]);
        if ((int)$chk->fetchColumn() > 0) {
            jsonResponse(false, 'Cannot delete a reward with existing redemptions. Deactivate it instead.', [], 409);
        }
        $del = $pdo->prepare('DELETE FROM rewards WHERE reward_id = :rid');
        $del->execute([':rid' => $rewardId]);
        jsonResponse(true, 'Reward deleted.');
    }

    jsonResponse(false, 'Unknown reward action.', [], 400);
} catch (Throwable $e) {
    jsonResponse(false, 'Reward operation failed.', [], 500);
}
