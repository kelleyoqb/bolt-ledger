<?php

declare(strict_types=1);

namespace BoltLedger\Tests\Service;

use BoltLedger\Repository\BoltRepository;
use BoltLedger\Repository\KitRepository;
use BoltLedger\Service\KitAllocationService;
use DomainException;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class KitAllocationServiceTest extends TestCase
{
    private PDO $pdo;
    private KitAllocationService $service;

    protected function setUp(): void
    {
        $this->pdo = new PDO(
            'mysql:host=127.0.0.1;dbname=bolt_ledger;charset=utf8mb4',
            'app_user',
            'local_password',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        // Reset tables to a clean deterministic state before each test
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $this->pdo->exec('TRUNCATE TABLE kit_bom_components');
        $this->pdo->exec('TRUNCATE TABLE quilt_kits');
        $this->pdo->exec('TRUNCATE TABLE inventory_ledger');
        $this->pdo->exec('TRUNCATE TABLE fabric_bolts');
        $this->pdo->exec('TRUNCATE TABLE fabric_skus');
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

        $this->pdo->exec("
            INSERT INTO fabric_skus (sku_id, vendor_sku, collection_name, colorway, price_per_yard_cents) VALUES
            (1, 'MODA-WHITE', 'Bella Solids', 'White', 1299),
            (2, 'MODA-RED',   'Bella Solids', 'Red',   1299);

            INSERT INTO fabric_bolts (bolt_id, sku_id, bolt_barcode, initial_eighths, remaining_eighths, status) VALUES
            (1, 1, 'BOLT-WHITE', 120, 80, 'open'),
            (2, 2, 'BOLT-RED',   120, 10, 'open'); -- Only 10 eighths available

            INSERT INTO quilt_kits (kit_id, kit_sku, kit_name, retail_price_cents, kits_assembled) VALUES
            (1, 'KIT-STAR', 'Star Throw Kit', 7999, 0);

            INSERT INTO kit_bom_components (kit_id, sku_id, required_eighths_per_kit) VALUES
            (1, 1, 8), -- 1 yard White per kit
            (1, 2, 6); -- 3/4 yard Red per kit
        ");

        $this->service = new KitAllocationService(
            $this->pdo,
            new BoltRepository($this->pdo),
            new KitRepository($this->pdo),
        );
    }

    #[Test]
    public function it_allocates_multiple_fabrics_and_writes_ledger_entries_atomically(): void
    {
        $deductions = $this->service->allocateKits(kitId: 1, kitQuantity: 1, batchReference: 'TEST-OK');

        $this->assertSame(['BOLT-WHITE' => 8, 'BOLT-RED' => 6], $deductions);

        // BOLT-RED drops from 10 to 4 eighths (< 8), so status becomes 'remnant'
        $redBolt = $this->pdo->query('SELECT remaining_eighths, status FROM fabric_bolts WHERE bolt_id = 2')->fetch();
        $this->assertSame(4, (int) $redBolt['remaining_eighths']);
        $this->assertSame('remnant', $redBolt['status']);

        $ledgerCount = (int) $this->pdo->query('SELECT COUNT(*) FROM inventory_ledger')->fetchColumn();
        $this->assertSame(2, $ledgerCount);
    }

    #[Test]
    public function it_rolls_back_all_deductions_when_second_fabric_runs_short(): void
    {
        // Requesting 2 kits needs 16 eighths of White (available) and 12 eighths of Red (only 10 available)
        try {
            $this->service->allocateKits(kitId: 1, kitQuantity: 2, batchReference: 'TEST-FAIL');
            $this->fail('Expected DomainException due to insufficient Red fabric.');
        } catch (DomainException) {
            // Expected exception
        }

        // Verify BOLT-WHITE was NOT deducted despite being processed first in the BOM
        $whiteRemaining = (int) $this->pdo->query('SELECT remaining_eighths FROM fabric_bolts WHERE bolt_id = 1')->fetchColumn();
        $this->assertSame(80, $whiteRemaining);

        // Verify zero ledger entries and zero kits assembled
        $ledgerCount = (int) $this->pdo->query('SELECT COUNT(*) FROM inventory_ledger')->fetchColumn();
        $kitsAssembled = (int) $this->pdo->query('SELECT kits_assembled FROM quilt_kits WHERE kit_id = 1')->fetchColumn();

        $this->assertSame(0, $ledgerCount);
        $this->assertSame(0, $kitsAssembled);
    }
}

