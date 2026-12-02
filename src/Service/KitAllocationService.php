<?php

declare(strict_types=1);

namespace BoltLedger\Service;

use BoltLedger\Domain\LedgerReason;
use BoltLedger\Domain\Yardage;
use BoltLedger\Repository\BoltRepository;
use BoltLedger\Repository\KitRepository;
use DomainException;
use InvalidArgumentException;
use PDO;
use Throwable;

final readonly class KitAllocationService
{
    public function __construct(
        private PDO $pdo,
        private BoltRepository $boltRepository,
        private KitRepository $kitRepository,
    ) {
    }

    /**
     * Allocates continuous per-kit cuts across all required BOM fabrics in one atomic transaction.
     *
     * @return array<string, int> Map of bolt barcode to total eighths deducted
     */
    public function allocateKits(int $kitId, int $kitQuantity, string $batchReference): array
    {
        if ($kitQuantity <= 0) {
            throw new InvalidArgumentException('Kit quantity must be at least 1.');
        }

        $this->pdo->beginTransaction();

        try {
            $components = $this->kitRepository->getKitBomComponents($kitId);
            $deductionsByBarcode = [];

            foreach ($components as $component) {
                $skuId = $component['sku_id'];
                $vendorSku = $component['vendor_sku'];
                $pieceCut = new Yardage($component['required_eighths_per_kit']);
                $openBolts = $this->boltRepository->findOpenBoltsBySku($skuId);

                // Allocate one continuous piece per kit so individual kits are never pieced from scraps
                for ($kitIndex = 0; $kitIndex < $kitQuantity; $kitIndex++) {
                    $allocated = false;

                    foreach ($openBolts as $bolt) {
                        if ($bolt->canFulfillContinuousCut($pieceCut)) {
                            $bolt->recordCut($pieceCut);
                            $deductionsByBarcode[$bolt->boltBarcode] =
                                ($deductionsByBarcode[$bolt->boltBarcode] ?? 0) + $pieceCut->eighths;
                            $allocated = true;
                            break;
                        }
                    }

                    if (!$allocated) {
                        throw new DomainException(sprintf(
                            'Insufficient continuous yardage for SKU %s (needed %d kits of %s).',
                            $vendorSku,
                            $kitQuantity,
                            $pieceCut->format()
                        ));
                    }
                }

                // Persist updated bolt balances and append immutable ledger records
                foreach ($openBolts as $bolt) {
                    $deducted = $deductionsByBarcode[$bolt->boltBarcode] ?? 0;
                    if ($deducted > 0) {
                        $this->boltRepository->updateBoltState($bolt);
                        $this->boltRepository->appendLedgerEntry(
                            boltId: $bolt->boltId,
                            changeEighths: -$deducted,
                            reason: LedgerReason::KitAllocation,
                            referenceCode: $batchReference
                        );
                    }
                }
            }

            $this->kitRepository->incrementAssembledCount($kitId, $kitQuantity);
            $this->pdo->commit();

            return $deductionsByBarcode;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
}

