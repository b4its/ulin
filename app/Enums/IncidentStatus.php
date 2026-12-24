<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case Active = 'ACTIVE';
    case Monitoring = 'MONITORING';
    case Closed = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Monitoring => 'Pemantauan',
            self::Closed => 'Ditutup',
        };
    }
}
