<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Received = 'received';
    case Dispensed = 'dispensed';
    case Damaged = 'damaged';
    case Expired = 'expired';
    case Adjustment = 'adjustment';
}
