<?php

namespace App\Services;

use App\Enums\TicketSubStatus;
use App\Models\ApprovalMatrix;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Support\UlinDesignSettings;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SlaService
{
    public static function resolveMatrix(int $categoryId, string $urgencyLevel, ?int $unitId = null): ?ApprovalMatrix
    {
        $urgency = strtoupper($urgencyLevel);

        if ($unitId !== null) {
            $unitSpecific = ApprovalMatrix::query()
                ->where('service_category_id', $categoryId)
                ->where('unit_id', $unitId)
                ->where('urgency_level', $urgency)
                ->first();
            if ($unitSpecific) {
                return $unitSpecific;
            }
        }

        return ApprovalMatrix::query()
            ->where('service_category_id', $categoryId)
            ->whereNull('unit_id')
            ->where('urgency_level', $urgency)
            ->first()
            ?? ApprovalMatrix::query()
                ->where('service_category_id', $categoryId)
                ->where('urgency_level', $urgency)
                ->first();
    }

    /**
     * Evaluate SLA (warning >= 75% elapsed, breach) AND auto-escalation for CRITICAL tickets > 50% response SLA without L1 decision.
     *
     * @return array<string, mixed>
     */
    public static function evaluate(Ticket $ticket, bool $persistSideEffects = true): array
    {
        if (! $ticket->sla_due_at || ! $ticket->created_at) {
            return [
                'percent' => 0,
                'warning' => false,
                'breached' => false,
                'escalated' => (bool) $ticket->is_escalated,
                'label' => 'Terjadwal',
                'due_formatted' => '-',
            ];
        }

        $tz = UlinDesignSettings::timezone();
        $isTerminal = in_array($ticket->status, ['VERIFICATION', 'CLOSED', 'REJECTED', 'CANCELLED'], true);
        $now = now();
        $totalSeconds = max(1, $ticket->created_at->diffInSeconds($ticket->sla_due_at, false));
        $elapsedSeconds = max(0, $ticket->created_at->diffInSeconds($now, false));
        $percent = (int) min(100, round(($elapsedSeconds / $totalSeconds) * 100));
        $breached = $ticket->is_sla_breached || (! $isTerminal && $now->greaterThan($ticket->sla_due_at));
        $warning = ! $breached && ! $isTerminal && $percent >= 75;

        if ($persistSideEffects && ! $isTerminal) {
            self::applySideEffects($ticket, $now, $breached, $warning);
        }

        $remainingLabel = $breached
            ? 'Melewati Batas Waktu'
            : ($isTerminal ? 'Selesai Tepat Waktu' : 'Sisa '.self::formatRemainingShort($now, $ticket->sla_due_at));

        return [
            'percent' => $percent,
            'warning' => $warning,
            'breached' => $breached,
            'escalated' => (bool) $ticket->is_escalated,
            'label' => $remainingLabel,
            'due_formatted' => $ticket->sla_due_at->copy()->timezone($tz)->format('d M Y H:i'),
        ];
    }

    private static function applySideEffects(Ticket $ticket, Carbon $now, bool $breached, bool $warning): void
    {
        if ($breached && ! $ticket->is_sla_breached) {
            $ticket->update(['is_sla_breached' => true]);
            NotificationService::sendToRole(
                'verifikator',
                'SLA_BREACHED',
                "Batas Waktu Terlewati: {$ticket->ticket_code}",
                "{$ticket->title} telah melewati batas waktu penanganan.",
                $ticket->id,
                $ticket->incident_id,
                null,
                'CRITICAL',
                route('panel.pelacakan.detail', $ticket->ticket_code),
                "sla-breach-{$ticket->id}"
            );
            NotificationService::sendToRole(
                'pimpinan',
                'SLA_BREACHED',
                "Batas Waktu Terlewati: {$ticket->ticket_code}",
                "{$ticket->title} melewati tenggat layanan.",
                $ticket->id,
                $ticket->incident_id,
                null,
                'CRITICAL',
                route('panel.pelacakan.detail', $ticket->ticket_code),
                "sla-breach-l2-{$ticket->id}"
            );
            AuditService::record(
                $ticket->ticket_code,
                'Batas Waktu Penanganan Terlewati',
                "Permohonan {$ticket->ticket_code} melewati batas waktu penyelesaian layanan.",
                'sla',
                null,
                'Pemantauan Batas Waktu',
                'Sistem',
                'ticket',
                $ticket->id,
                ['is_sla_breached' => false],
                ['is_sla_breached' => true],
            );
        }

        // Emergency Escalation: CRITICAL & IN_APPROVAL step 1 & > 50% response SLA elapsed
        if (
            $ticket->urgency_level === 'CRITICAL'
            && $ticket->status === 'IN_APPROVAL'
            && (int) $ticket->approval_step === 1
            && ! $ticket->is_escalated
            && $ticket->sla_response_due_at
        ) {
            $respTotal = max(1, $ticket->created_at->diffInSeconds($ticket->sla_response_due_at, false));
            $respElapsed = max(0, $ticket->created_at->diffInSeconds($now, false));
            if ($respElapsed >= ($respTotal * 0.5)) {
                $ticket->update([
                    'is_escalated' => true,
                    'escalated_at' => $now,
                    'sub_status' => TicketSubStatus::EmergencyEscalated->value,
                ]);
                TicketLog::query()->create([
                    'ticket_id' => $ticket->id,
                    'actor_id' => null,
                    'actor_role' => 'Pemantauan Batas Waktu',
                    'from_status' => 'IN_APPROVAL',
                    'to_status' => 'IN_APPROVAL',
                    'action' => 'AUTO_ESCALATED',
                    'note' => 'Permohonan darurat kritis belum mendapat keputusan Kepala Unit hingga mendekati batas waktu respon, sehingga otomatis ditingkatkan ke Pimpinan untuk percepatan penanganan.',
                ]);
                NotificationService::sendToRole(
                    'pimpinan',
                    'ESCALATED',
                    "ESKALASI DARURAT: {$ticket->ticket_code}",
                    'Permohonan darurat kritis memerlukan percepatan keputusan langsung oleh Pimpinan.',
                    $ticket->id,
                    $ticket->incident_id,
                    null,
                    'CRITICAL',
                    route('panel.persetujuan', ['kode' => $ticket->ticket_code]),
                    "auto-escalated-{$ticket->id}"
                );
                AuditService::record(
                    $ticket->ticket_code,
                    'Eskalasi Darurat Otomatis',
                    'Permohonan darurat kritis belum ditindaklanjuti Kepala Unit hingga batas waktu respon, sehingga ditingkatkan ke Pimpinan.',
                    'eskalasi',
                    null,
                    'Pemantauan Batas Waktu',
                    'Sistem',
                    'ticket',
                    $ticket->id,
                    ['is_escalated' => false],
                    ['is_escalated' => true],
                );
            }
        }

        if ($warning && ! $ticket->sla_warning_sent) {
            $ticket->update(['sla_warning_sent' => true]);
            NotificationService::sendToRole(
                'verifikator',
                'SLA_WARNING',
                "Pengingat Batas Waktu: {$ticket->ticket_code}",
                "{$ticket->title} mendekati batas waktu penanganan.",
                $ticket->id,
                $ticket->incident_id,
                null,
                'HIGH',
                route('panel.pelacakan.detail', $ticket->ticket_code),
                "sla-warning-{$ticket->id}"
            );
            if ($ticket->assigned_unit_id) {
                NotificationService::sendToRole(
                    'kepala_unit',
                    'SLA_WARNING',
                    "Pengingat Batas Waktu: {$ticket->ticket_code}",
                    "{$ticket->title} mendekati batas waktu penanganan unit.",
                    $ticket->id,
                    $ticket->incident_id,
                    $ticket->assigned_unit_id,
                    'HIGH',
                    route('panel.pelacakan.detail', $ticket->ticket_code),
                    "sla-warning-unit-{$ticket->id}"
                );
            }
        }
    }

    /**
     * Scheduled idempotent SLA sweep: warnings, escalations, breach detection, confirmation reminders, and auto-close.
     *
     * @return array{evaluated: int, reminders: int, auto_closed: int}
     */
    public static function processScheduledSweep(): array
    {
        $activeTickets = Ticket::query()
            ->whereNotIn('status', ['CLOSED', 'REJECTED', 'CANCELLED'])
            ->get();

        $evaluated = 0;
        foreach ($activeTickets as $ticket) {
            self::evaluate($ticket, true);
            $evaluated++;
        }

        $reminders = self::sendConfirmationReminders();
        $autoClosed = self::autoCloseStaleResolved();

        return [
            'evaluated' => $evaluated,
            'reminders' => $reminders,
            'auto_closed' => $autoClosed,
        ];
    }

    public static function sendConfirmationReminders(): int
    {
        if (! UlinDesignSettings::autoCloseEnabled()) {
            return 0;
        }

        $hours = UlinDesignSettings::autoCloseHours();
        $reminderAfter = max(1, (int) floor($hours * 0.75));
        $cutoff = now()->subHours($reminderAfter);

        $candidates = Ticket::query()
            ->where('status', 'VERIFICATION')
            ->whereNotNull('resolved_at')
            ->whereNull('reminder_before_autoclose_sent_at')
            ->get()
            ->filter(fn (Ticket $t): bool => $t->resolved_at !== null && $t->resolved_at->lessThanOrEqualTo($cutoff));

        $count = 0;
        foreach ($candidates as $ticket) {
            DB::transaction(function () use ($ticket, $hours, &$count): void {
                $locked = Ticket::query()->lockForUpdate()->find($ticket->id);
                if (! $locked || $locked->status !== 'VERIFICATION' || $locked->reminder_before_autoclose_sent_at !== null) {
                    return;
                }
                $locked->update(['reminder_before_autoclose_sent_at' => now()]);
                NotificationService::sendPersonal(
                    $locked->requester_id,
                    'CONFIRMATION_REMINDER',
                    "Pengingat Konfirmasi {$locked->ticket_code}",
                    "Layanan telah selesai dikerjakan. Mohon konfirmasi hasil sebelum penutupan otomatis ({$hours} jam).",
                    $locked->id,
                    $locked->incident_id,
                    'HIGH',
                    route('panel.pelacakan.detail', $locked->ticket_code),
                    "autoclose-reminder-{$locked->id}-r{$locked->reopened_count}"
                );
                $count++;
            });
        }

        return $count;
    }

    public static function autoCloseStaleResolved(): int
    {
        if (! UlinDesignSettings::autoCloseEnabled()) {
            return 0;
        }

        $hours = UlinDesignSettings::autoCloseHours();
        $cutoff = now()->subHours($hours);

        $stale = Ticket::query()
            ->where('status', 'VERIFICATION')
            ->whereNotNull('resolved_at')
            ->get()
            ->filter(fn (Ticket $t): bool => $t->resolved_at !== null && $t->resolved_at->lessThanOrEqualTo($cutoff));

        $closedCount = 0;
        foreach ($stale as $ticket) {
            DB::transaction(function () use ($ticket, $hours, &$closedCount): void {
                $locked = Ticket::query()->lockForUpdate()->find($ticket->id);
                if (! $locked || $locked->status !== 'VERIFICATION') {
                    return;
                }

                $locked->update([
                    'status' => 'CLOSED',
                    'sub_status' => null,
                    'closed_at' => now(),
                    'confirmation_type' => 'AUTO_CLOSED',
                ]);

                TicketLog::query()->create([
                    'ticket_id' => $locked->id,
                    'actor_id' => null,
                    'actor_role' => 'Pemantauan Batas Waktu',
                    'from_status' => 'VERIFICATION',
                    'to_status' => 'CLOSED',
                    'action' => 'AUTO_CLOSE_48H',
                    'note' => "Tiket ditutup otomatis oleh sistem setelah {$hours} jam berstatus Menunggu Konfirmasi tanpa sanggahan.",
                ]);

                NotificationService::sendPersonal(
                    $locked->requester_id,
                    'STATUS_CHANGED',
                    "{$locked->ticket_code} ditutup otomatis",
                    "Tiket ditutup otomatis oleh sistem setelah {$hours} jam tanpa sanggahan.",
                    $locked->id,
                    $locked->incident_id,
                    'MEDIUM',
                    route('panel.pelacakan.detail', $locked->ticket_code),
                    "autoclose-{$locked->id}-r{$locked->reopened_count}"
                );

                AuditService::record(
                    $locked->ticket_code,
                    'Ditutup Otomatis Sistem',
                    "Tiket ditutup otomatis setelah {$hours} jam tanpa sanggahan.",
                    'sla',
                    null,
                    'Pemantauan Batas Waktu',
                    'Sistem',
                    'ticket',
                    $locked->id,
                    ['status' => 'VERIFICATION'],
                    ['status' => 'CLOSED', 'confirmation_type' => 'AUTO_CLOSED']
                );

                $closedCount++;
            });
        }

        return $closedCount;
    }

    public static function formatRemainingShort(Carbon $from, Carbon $to): string
    {
        $minutes = max(1, (int) $from->diffInMinutes($to));
        if ($minutes < 60) {
            return "{$minutes} menit";
        }
        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return "{$hours} jam";
        }
        $days = intdiv($hours, 24);

        return "{$days} hari";
    }
}
