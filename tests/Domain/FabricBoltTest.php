<?php

declare(strict_types=1);

namespace BoltLedger\Tests\Domain;

use BoltLedger\Domain\BoltStatus;
use BoltLedger\Domain\FabricBolt;
use BoltLedger\Domain\Yardage;
use DomainException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FabricBoltTest extends TestCase
{
    #[Test]
    public function it_transitions_to_remnant_and_empty_at_exact_thresholds(): void
    {
        $bolt = new FabricBolt(
            boltId: 1,
            skuId: 1,
            boltBarcode: 'BOLT-TEST-01',
            dyeLot: 'DL-01',
            initialEighths: 40,
            remainingEighths: 16, // 2 yards
        );

        // Cut 1 1/4 yards (10 eighths) -> leaves 6 eighths (3/4 yard) -> becomes Remnant
        $bolt->recordCut(Yardage::fromFractionalYards(1, 2));

        $this->assertSame(6, $bolt->remainingEighths);
        $this->assertSame(BoltStatus::Remnant, $bolt->status);
        $this->assertFalse($bolt->canFulfillContinuousCut(new Yardage(2)));
    }

    #[Test]
    public function it_marks_bolt_empty_when_exact_remaining_yardage_is_cut(): void
    {
        $bolt = new FabricBolt(
            boltId: 2,
            skuId: 1,
            boltBarcode: 'BOLT-TEST-02',
            dyeLot: null,
            initialEighths: 40,
            remainingEighths: 8, // 1 yard
        );

        $bolt->recordCut(new Yardage(8));

        $this->assertSame(0, $bolt->remainingEighths);
        $this->assertSame(BoltStatus::Empty, $bolt->status);
    }

    #[Test]
    public function it_prevents_cuts_exceeding_remaining_continuous_yardage(): void
    {
        $bolt = new FabricBolt(
            boltId: 3,
            skuId: 1,
            boltBarcode: 'BOLT-TEST-03',
            dyeLot: null,
            initialEighths: 120,
            remainingEighths: 24, // 3 yards
        );

        $this->expectException(DomainException::class);

        // Request 4 continuous yards (32 eighths)
        $bolt->recordCut(new Yardage(32));
    }
}

