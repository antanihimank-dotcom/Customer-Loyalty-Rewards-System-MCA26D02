<?php
/**
 * admin/api/attempts.php - Monitoring endpoint for failed/flagged attempts & recent redemptions
 */
require_once __DIR__ . '/../../config.php';

session_start();
if (empty($_SESSION['admin_id'])) {
    jsonResponse(false, 'Owner authentication required.', [], 401);
}

try {
    $pdo = getPDO();

    $attempts = $pdo->query(
        "SELECT attempt_status, code_attempted, ip_address, user_agent, attempt_at
         FROM code_attempts
         WHERE attempt_status != 'success'
         ORDER BY attempt_at DESC
         LIMIT 30"
    )->fetchAll();

    $redemptions = $pdo->query(
        'SELECT u.email, r.title, rd.points_spent, rd.created_at
         FROM redemptions rd
         JOIN users u ON rd.user_id = u.user_id
         JOIN rewards r ON rd.reward_id = r.reward_id
         ORDER BY rd.created_at DESC
         LIMIT 30'
    )->fetchAll();

    jsonResponse(true, 'Monitoring logs loaded.', [
        'attempts'    => $attempts,
        'redemptions' => $redemptions,
    ]);
} catch (Throwable $e) {
    jsonResponse(false, 'Failed to load monitoring logs.', [], 500);
}
