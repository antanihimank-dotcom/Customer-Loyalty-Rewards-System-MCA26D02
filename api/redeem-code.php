<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_SESSION['customer_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Please log in to claim box points.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$rawCode = strtoupper(trim($input['code'] ?? $_POST['code'] ?? ''));
// Normalize format: remove spaces/dashes to validate 12-char alphanumeric code
$cleanCode = preg_replace('/[^A-Z0-9]/', '', $rawCode);
$customerId = (int)$_SESSION['customer_id'];
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

if (strlen($cleanCode) < 8 || strlen($cleanCode) > 16) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid box code format. Check the label inside your box.']);
    exit;
}

try {
    // 1. Fraud Check: Rate-limit failed attempts per customer/IP in last 15 mins
    $rateStmt = $pdo->prepare("
        SELECT COUNT(*) FROM redemption_attempts 
        WHERE (customer_id = ? OR ip_address = ?) 
          AND is_success = 0 
          AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)
    ");
    $rateStmt->execute([$customerId, $ipAddress]);
    if ((int)$rateStmt->fetchColumn() >= 5) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => 'Too many invalid attempts. Locked for 15 minutes for security.']);
        exit;
    }

    // 2. Atomic Transaction with Row Lock to prevent race-condition reuse
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, code, points, status, batch_id FROM product_codes WHERE REPLACE(code, '-', '') = ? FOR UPDATE");
    $stmt->execute([$cleanCode]);
    $boxCode = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$boxCode) {
        $logStmt = $pdo->prepare("INSERT INTO redemption_attempts (customer_id, entered_code, is_success, failure_reason, ip_address) VALUES (?, ?, 0, 'INVALID_CODE', ?)");
        $logStmt->execute([$customerId, $rawCode, $ipAddress]);
        $pdo->commit();
        echo json_encode(['status' => 'error', 'message' => 'Code not recognized. Please verify the printed factory code.']);
        exit;
    }

    if ($boxCode['status'] === 'redeemed') {
        $logStmt = $pdo->prepare("INSERT INTO redemption_attempts (customer_id, entered_code, is_success, failure_reason, ip_address) VALUES (?, ?, 0, 'ALREADY_REDEEMED', ?)");
        $logStmt->execute([$customerId, $rawCode, $ipAddress]);
        $pdo->commit();
        echo json_encode(['status' => 'error', 'message' => 'Fraud Alert: This box code has already been redeemed!']);
        exit;
    }

    // 3. Mark code redeemed & credit points
    $updateCode = $pdo->prepare("UPDATE product_codes SET status = 'redeemed', redeemed_by = ?, redeemed_at = NOW() WHERE id = ?");
    $updateCode->execute([$customerId, $boxCode['id']]);

    $points = (int)$boxCode['points'];
    $updateUser = $pdo->prepare("UPDATE customers SET points_balance = points_balance + ? WHERE id = ?");
    $updateUser->execute([$points, $customerId]);

    $logSuccess = $pdo->prepare("INSERT INTO redemption_attempts (customer_id, entered_code, is_success, failure_reason, ip_address) VALUES (?, ?, 1, NULL, ?)");
    $logSuccess->execute([$customerId, $rawCode, $ipAddress]);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => "Verified! +{$points} loyalty points added to your account.",
        'points_added' => $points
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server error verifying code.']);
}