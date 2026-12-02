<?php

declare(strict_types=1);

namespace BoltLedger\Domain;

enum BoltStatus: string
{
    case Open = 'open';
    case ReservedForKits = 'reserved_for_kits';
    case Remnant = 'remnant';
    case Empty = 'empty';
}

