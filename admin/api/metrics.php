<?php
/**
 * admin/api/metrics.php - KPI metrics for the Factory Owner dashboard
 */
require_once __DIR__ . '/../../config.php';

session_start();
if (empty($_SESSION['admin_id'])) {
    jsonResponse(false, 'Owner authentication required.', [], 401);
}

try {
    $pdo = getPDO();

    $users       = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $codes       = (int)$pdo->query('SELECT COUNT(*) FROM box_codes')->fetchColumn();
    $claimed     = (int)$pdo->query('SELECT COUNT(*) FROM code_redemptions')->fetchColumn();
    $points      = (int)$pdo->query("SELECT COALESCE(SUM(points_change), 0) FROM points_ledger WHERE points_change > 0")->fetchColumn();
    $redemptions = (int)$pdo->query('SELECT COUNT(*) FROM redemptions')->fetchColumn();
    $failed      = (int)$pdo->query("SELECT COUNT(*) FROM code_attempts WHERE attempt_status != 'success'")->fetchColumn();

    jsonResponse(true, 'Metrics loaded.', [
        'metrics' => [
            'users'       => $users,
            'codes'       => $codes,
            'claimed'     => $claimed,
            'points'      => $points,
            'redemptions' => $redemptions,
            'failed'      => $failed,
        ],
    ]);
} catch (Throwable $e) {
    jsonResponse(false, 'Failed to load metrics.', [], 500);
}
