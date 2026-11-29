<?php
/**
 * admin/api/upload_codes.php - Bulk CSV import of 12-character box codes into a batch
 */
require_once __DIR__ . '/../../config.php';

session_start();
if (empty($_SESSION['admin_id'])) {
    jsonResponse(false, 'Owner authentication required.', [], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

$batchId = (int)($_POST['batch_id'] ?? 0);
if ($batchId <= 0 || empty($_FILES['csv']['tmp_name'])) {
    jsonResponse(false, 'Select a batch and a valid CSV file.', [], 422);
}

if (!is_uploaded_file($_FILES['csv']['tmp_name'])) {
    jsonResponse(false, 'File upload failed.', [], 400);
}

try {
    $pdo = getPDO();
    $chk = $pdo->prepare('SELECT batch_name FROM batches WHERE batch_id = :bid');
    $chk->execute([':bid' => $batchId]);
    $batch = $chk->fetch();
    if (!$batch) {
        jsonResponse(false, 'Selected batch does not exist.', [], 404);
    }

    $codes = [];
    $skipped = 0;
    $handle = fopen($_FILES['csv']['tmp_name'], 'r');
    while (($line = fgets($handle)) !== false) {
        $cell = strtoupper(preg_replace('/[\s,-]+/', '', trim(explode(',', $line)[0])));
        if ($cell === '' || $cell === 'CODE') {
            continue;
        }
        if (preg_match('/^[A-Z0-9]{12}$/', $cell)) {
            $codes[$cell] = true;
        } else {
            $skipped++;
        }
    }
    fclose($handle);

    if (empty($codes)) {
        jsonResponse(false, 'No valid 12-character alphanumeric codes found in file.', [], 422);
    }

    $pdo->beginTransaction();
    $ins = $pdo->prepare('INSERT INTO box_codes (batch_id, code, is_active) VALUES (:bid, :code, 1)');
    $inserted = 0;
    foreach (array_keys($codes) as $code) {
        $ins->execute([':bid' => $batchId, ':code' => $code]);
        $inserted++;
    }
    $pdo->commit();

    jsonResponse(true, sprintf('Imported %d codes into "%s" (%d invalid lines skipped).', $inserted, $batch['batch_name'], $skipped), [
        'inserted' => $inserted,
        'skipped'  => $skipped,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Import rolled back: duplicate or invalid code detected.', [], 409);
}
