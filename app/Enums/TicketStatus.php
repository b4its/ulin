<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'OPEN';
    case InApproval = 'IN_APPROVAL';
    case Queued = 'QUEUED';
    case InProgress = 'IN_PROGRESS';
    case Verification = 'VERIFICATION';
    case Closed = 'CLOSED';
    case Rejected = 'REJECTED';
    case Cancelled = 'CANCELLED';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Closed, self::Rejected, self::Cancelled], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Menunggu Verifikasi / Triase',
            self::InApproval => 'Dalam Persetujuan',
            self::Queued => 'Siap Dikerjakan Unit',
            self::InProgress => 'Sedang Dikerjakan',
            self::Verification => 'Menunggu Konfirmasi',
            self::Closed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
