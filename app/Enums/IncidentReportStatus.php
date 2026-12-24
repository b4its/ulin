<?php

namespace App\Enums;

enum IncidentReportStatus: string
{
    case PendingVerification = 'PENDING_VERIFICATION';
    case NeedsInformation = 'NEEDS_INFORMATION';
    case Verified = 'VERIFIED';
    case Linked = 'LINKED';
    case Invalid = 'INVALID';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Menunggu Verifikasi Posko',
            self::NeedsInformation => 'Butuh Kelengkapan Informasi',
            self::Verified => 'Terverifikasi (Insiden Baru)',
            self::Linked => 'Terhubung ke Insiden Aktif',
            self::Invalid => 'Dinyatakan Tidak Valid',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PendingVerification => 'border border-amber-300/70 bg-amber-500/15 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200',
            self::NeedsInformation => 'border border-orange-300/70 bg-orange-500/15 text-orange-800 dark:border-orange-500/30 dark:bg-orange-500/20 dark:text-orange-200',
            self::Verified => 'border border-emerald-300/70 bg-emerald-500/15 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/20 dark:text-emerald-200',
            self::Linked => 'border border-sky-300/70 bg-sky-500/15 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/20 dark:text-sky-200',
            self::Invalid => 'border border-rose-300/70 bg-rose-500/15 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-200',
        };
    }
}
