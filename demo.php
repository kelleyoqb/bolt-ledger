<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use BoltLedger\Domain\Yardage;
use BoltLedger\Repository\BoltRepository;
use BoltLedger\Repository\KitRepository;
use BoltLedger\Service\KitAllocationService;

$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=bolt_ledger;charset=utf8mb4',
    'app_user',
    'local_password',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$service = new KitAllocationService(
    $pdo,
    new BoltRepository($pdo),
    new KitRepository($pdo),
);

echo "--- Step 1: Allocate 2 Ohio Star Kits ---\n";
$deductions = $service->allocateKits(kitId: 1, kitQuantity: 2, batchReference: 'BATCH-2026-01');

foreach ($deductions as $barcode => $eighths) {
    echo sprintf("Deducted %s from %s\n", new Yardage($eighths)->format(), $barcode);
}

echo "\n--- Step 2: Attempt 1 More Kit (Expect Rollback) ---\n";
try {
    $service->allocateKits(kitId: 1, kitQuantity: 1, batchReference: 'BATCH-2026-02');
} catch (Throwable $e) {
    echo "Rolled back cleanly: " . $e->getMessage() . "\n";
}

