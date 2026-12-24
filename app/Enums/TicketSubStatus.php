<?php

namespace App\Enums;

enum TicketSubStatus: string
{
    case WaitingIncidentVerification = 'WAITING_INCIDENT_VERIFICATION';
    case WaitingAdditionalInfo = 'WAITING_ADDITIONAL_INFO';
    case WaitingTriage = 'WAITING_TRIAGE';
    case WaitingL1Approval = 'WAITING_L1_APPROVAL';
    case WaitingL2Approval = 'WAITING_L2_APPROVAL';
    case NeedsRevision = 'NEEDS_REVISION';
    case WaitingAssignment = 'WAITING_ASSIGNMENT';
    case InExecution = 'IN_EXECUTION';
    case WaitingConfirmation = 'WAITING_CONFIRMATION';
    case ReturnedForFix = 'RETURNED_FOR_FIX';
    case EmergencyEscalated = 'EMERGENCY_ESCALATED';

    public function label(): string
    {
        return match ($this) {
            self::WaitingIncidentVerification => 'Menunggu Verifikasi Kejadian',
            self::WaitingAdditionalInfo => 'Menunggu Kelengkapan Informasi',
            self::WaitingTriage => 'Menunggu Triase Posko',
            self::WaitingL1Approval => 'Menunggu Persetujuan Kepala Unit',
            self::WaitingL2Approval => 'Menunggu Persetujuan Pimpinan',
            self::NeedsRevision => 'Memerlukan Revisi Pemohon',
            self::WaitingAssignment => 'Menunggu Penugasan Petugas',
            self::InExecution => 'Sedang Dikerjakan',
            self::WaitingConfirmation => 'Menunggu Konfirmasi Hasil',
            self::ReturnedForFix => 'Dikembalikan untuk Perbaikan',
            self::EmergencyEscalated => 'Eskalasi Darurat',
        };
    }
}
