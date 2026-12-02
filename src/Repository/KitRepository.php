<?php

declare(strict_types=1);

namespace BoltLedger\Repository;

use PDO;
use RuntimeException;

final readonly class KitRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @return list<array{sku_id: int, vendor_sku: string, required_eighths_per_kit: int}>
     */
    public function getKitBomComponents(int $kitId): array
    {
        $kitCheck = $this->pdo->prepare('SELECT kit_id FROM quilt_kits WHERE kit_id = :kit_id');
        $kitCheck->execute(['kit_id' => $kitId]);

        if ($kitCheck->fetchColumn() === false) {
            throw new RuntimeException(sprintf('Quilt kit ID %d does not exist.', $kitId));
        }

        $stmt = $this->pdo->prepare(
            'SELECT bom.sku_id, sku.vendor_sku, bom.required_eighths_per_kit
             FROM kit_bom_components AS bom
             INNER JOIN fabric_skus AS sku ON sku.sku_id = bom.sku_id
             WHERE bom.kit_id = :kit_id
             ORDER BY bom.sku_id ASC'
        );

        $stmt->execute(['kit_id' => $kitId]);

        $components = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $components[] = [
                'sku_id' => (int) $row['sku_id'],
                'vendor_sku' => (string) $row['vendor_sku'],
                'required_eighths_per_kit' => (int) $row['required_eighths_per_kit'],
            ];
        }

        if ($components === []) {
            throw new RuntimeException(sprintf('Quilt kit ID %d has no BOM fabric components.', $kitId));
        }

        return $components;
    }

    public function incrementAssembledCount(int $kitId, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE quilt_kits
             SET kits_assembled = kits_assembled + :quantity
             WHERE kit_id = :kit_id'
        );

        $stmt->execute([
            'quantity' => $quantity,
            'kit_id' => $kitId,
        ]);
    }
}

