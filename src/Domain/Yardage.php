<?php

declare(strict_types=1);

namespace BoltLedger\Domain;

use InvalidArgumentException;

final class Yardage
{
    private const array FRACTION_MAP = [
        1 => '1/8',
        2 => '1/4',
        3 => '3/8',
        4 => '1/2',
        5 => '5/8',
        6 => '3/4',
        7 => '7/8',
    ];

    public int $eighths {
        set {
            if ($value < 0) {
                throw new InvalidArgumentException('Yardage in eighths cannot be negative.');
            }
            $this->eighths = $value;
        }
    }

    public function __construct(int $eighths)
    {
        $this->eighths = $eighths;
    }

    public static function fromFractionalYards(int $wholeYards, int $eighthsRemainder = 0): self
    {
        if ($wholeYards < 0 || $eighthsRemainder < 0 || $eighthsRemainder > 7) {
            throw new InvalidArgumentException('Invalid yardage components provided.');
        }

        return new self(($wholeYards * 8) + $eighthsRemainder);
    }

    public function format(): string
    {
        $whole = intdiv($this->eighths, 8);
        $remainder = $this->eighths % 8;

        if ($whole === 0 && $remainder === 0) {
            return '0 yds';
        }

        $fraction = self::FRACTION_MAP[$remainder] ?? '';

        return trim(sprintf('%s %s yds', $whole > 0 ? (string) $whole : '', $fraction));
    }
}

