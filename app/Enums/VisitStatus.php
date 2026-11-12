<?php

namespace App\Enums;

enum VisitStatus: string
{
    case InProgress = 'in_progress';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'In progress',
            self::Finished => 'Finished',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::InProgress => 'amber',
            self::Finished => 'green',
        };
    }
}
