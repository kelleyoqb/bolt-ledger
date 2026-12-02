<?php

declare(strict_types=1);

namespace BoltLedger\Domain;

enum LedgerReason: string
{
    case CuttingCounterSale = 'cutting_counter_sale';
    case OnlineOrder = 'online_order';
    case KitAllocation = 'kit_allocation';
    case RemnantConversion = 'remnant_conversion';
    case InventoryAudit = 'inventory_audit';
}

