<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Waiting = 'waiting';
    case InProgress = 'in_progress';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting',
            self::InProgress => 'In progress',
            self::Finished => 'Finished',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Waiting => 'amber',
            self::InProgress => 'blue',
            self::Finished => 'green',
        };
    }
}
