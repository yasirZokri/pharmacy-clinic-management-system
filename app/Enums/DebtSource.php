<?php

namespace App\Enums;

enum DebtSource: string
{
    case Visit = 'visit';
    case Sale = 'sale';

    public function label(): string
    {
        return match ($this) {
            self::Visit => 'Visit',
            self::Sale => 'Medicine',
        };
    }
}
