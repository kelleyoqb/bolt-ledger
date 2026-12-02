<?php

declare(strict_types=1);

namespace BoltLedger\Domain;

use DomainException;

final class FabricBolt
{
    private const int REMNANT_THRESHOLD_EIGHTHS = 8; // Under 1 yard becomes a remnant

    public private(set) int $remainingEighths {
        set {
            if ($value < 0 || $value > $this->initialEighths) {
                throw new DomainException('Remaining eighths must be between 0 and initial bolt length.');
            }
            $this->remainingEighths = $value;
        }
    }

    public private(set) BoltStatus $status;

    public function __construct(
        public readonly int $boltId,
        public readonly int $skuId,
        public readonly string $boltBarcode,
        public readonly ?string $dyeLot,
        public readonly int $initialEighths,
        int $remainingEighths,
        BoltStatus $status = BoltStatus::Open,
    ) {
        $this->remainingEighths = $remainingEighths;
        $this->status = $status;
    }

    public function canFulfillContinuousCut(Yardage $requested): bool
    {
        if ($this->status !== BoltStatus::Open) {
            return false;
        }

        return $this->remainingEighths >= $requested->eighths;
    }

    public function recordCut(Yardage $cut): void
    {
        if (!$this->canFulfillContinuousCut($cut)) {
            throw new DomainException(sprintf(
                'Bolt %s cannot fulfill continuous cut of %s (remaining: %s).',
                $this->boltBarcode,
                $cut->format(),
                new Yardage($this->remainingEighths)->format()
            ));
        }

        $this->remainingEighths -= $cut->eighths;

        if ($this->remainingEighths === 0) {
            $this->status = BoltStatus::Empty;
        } elseif ($this->remainingEighths < self::REMNANT_THRESHOLD_EIGHTHS) {
            $this->status = BoltStatus::Remnant;
        }
    }
}

