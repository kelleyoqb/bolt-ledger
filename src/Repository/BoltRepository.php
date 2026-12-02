<?php

declare(strict_types=1);

namespace BoltLedger\Repository;

use BoltLedger\Domain\BoltStatus;
use BoltLedger\Domain\FabricBolt;
use BoltLedger\Domain\LedgerReason;
use PDO;

final readonly class BoltRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return list<FabricBolt>
     */
    public function findOpenBoltsBySku(int $skuId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT bolt_id, sku_id, bolt_barcode, dye_lot, initial_eighths, remaining_eighths, status
             FROM fabric_bolts
             WHERE sku_id = :sku_id
               AND status = :status
               AND remaining_eighths > 0
             ORDER BY remaining_eighths ASC, bolt_id ASC'
        );

        $stmt->execute([
            'sku_id' => $skuId,
            'status' => BoltStatus::Open->value,
        ]);

        $bolts = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $bolts[] = new FabricBolt(
                boltId: (int) $row['bolt_id'],
                skuId: (int) $row['sku_id'],
                boltBarcode: (string) $row['bolt_barcode'],
                dyeLot: $row['dye_lot'] !== null ? (string) $row['dye_lot'] : null,
                initialEighths: (int) $row['initial_eighths'],
                remainingEighths: (int) $row['remaining_eighths'],
                status: BoltStatus::from((string) $row['status']),
            );
        }

        return $bolts;
    }

    public function updateBoltState(FabricBolt $bolt): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE fabric_bolts
             SET remaining_eighths = :remaining_eighths,
                 status = :status
             WHERE bolt_id = :bolt_id'
        );

        $stmt->execute([
            'remaining_eighths' => $bolt->remainingEighths,
            'status' => $bolt->status->value,
            'bolt_id' => $bolt->boltId,
        ]);
    }

    public function appendLedgerEntry(
        int $boltId,
        int $changeEighths,
        LedgerReason $reason,
        ?string $referenceCode = null
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO inventory_ledger (bolt_id, change_eighths, reason, reference_code)
             VALUES (:bolt_id, :change_eighths, :reason, :reference_code)'
        );

        $stmt->execute([
            'bolt_id' => $boltId,
            'change_eighths' => $changeEighths,
            'reason' => $reason->value,
            'reference_code' => $referenceCode,
        ]);
    }
}

