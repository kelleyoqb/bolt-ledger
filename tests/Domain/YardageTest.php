<?php

declare(strict_types=1);

namespace BoltLedger\Tests\Domain;

use BoltLedger\Domain\Yardage;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class YardageTest extends TestCase
{
    #[Test]
    public function it_converts_and_formats_fractional_yards(): void
    {
        $zero = new Yardage(0);
        $half = Yardage::fromFractionalYards(0, 4);
        $oneAndThreeQuarters = Yardage::fromFractionalYards(1, 6);

        $this->assertSame('0 yds', $zero->format());
        $this->assertSame('1/2 yds', $half->format());
        $this->assertSame(14, $oneAndThreeQuarters->eighths);
        $this->assertSame('1 3/4 yds', $oneAndThreeQuarters->format());
    }

    #[Test]
    public function it_rejects_negative_eighths_via_property_hook(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Yardage(-1);
    }
}

