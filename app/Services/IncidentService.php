<?php

namespace App\Services;

use App\Models\Incident;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IncidentService
{
    public static function nextIncidentCode(): string
    {
        $year = now()->format('Y');
        $count = Incident::query()->count() + 1;

        do {
            $code = sprintf('INC-%s-%04d', $year, $count);
            $exists = Incident::query()->where('code', $code)->exists();
            $count++;
        } while ($exists);

        return $code;
    }

    /**
     * Create an official incident directly by Operator Posko / Pimpinan / Admin Sistem.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $actor
     */
    public static function createOfficial(array $data, array $actor): Incident
    {
        return DB::transaction(function () use ($data, $actor): Incident {
            $status = strtoupper((string) ($data['status'] ?? 'ACTIVE'));
            $incident = Incident::query()->create([
                'code' => self::nextIncidentCode(),
                'title' => trim((string) $data['title']),
                'type' => trim((string) $data['type']),
                'severity_level' => strtoupper((string) $data['severity_level']),
                'status' => $status,
                'description' => trim((string) $data['description']),
                'affected_area' => $data['affected_area'] ?? null,
                'pic_user_id' => ! empty($data['pic_user_id']) ? (int) $data['pic_user_id'] : (int) $actor['id'],
                'started_at' => now(),
                'ended_at' => $status === 'CLOSED' ? now() : null,
                'created_by' => (int) $actor['id'],
            ]);

            AuditService::record(
                $incident->code,
                'Insiden Resmi Dibuat',
                "Insiden \"{$incident->title}\" dibuat dengan status {$incident->status}.",
                'insiden',
                (int) $actor['id'],
                $actor['name'],
                $actor['role'],
                'incident',
                $incident->id,
                null,
                ['status' => $incident->status, 'severity_level' => $incident->severity_level]
            );

            if ($incident->status === 'ACTIVE' && ($data['broadcast'] ?? true)) {
                NotificationService::broadcastIncident($incident);
            }

            return $incident;
        });
    }

    /**
     * Check active tickets before closing an incident, requiring explicit decision if unresolved tickets remain.
     *
     * @param  array<string, mixed>  $actor
     */
    public static function updateStatus(Incident $incident, string $newStatus, array $actor, array $options = []): Incident
    {
        $newStatus = strtoupper($newStatus);
        $oldStatus = $incident->status;

        if ($newStatus === 'CLOSED') {
            $incompleteCount = $incident->tickets()
                ->whereNotIn('status', ['CLOSED', 'REJECTED', 'CANCELLED'])
                ->count();

            $closingReason = trim((string) ($options['closing_reason'] ?? ''));
            $openDecision = (string) ($options['open_tickets_decision'] ?? '');

            if ($incompleteCount > 0 && ! in_array($openDecision, ['KEEP_RUNNING', 'TRANSFER_TO_MONITORING'], true)) {
                throw ValidationException::withMessages([
                    'open_tickets_decision' => "Masih terdapat {$incompleteCount} tiket aktif pada insiden ini. Pilih keputusan penanganan tiket aktif sebelum menutup insiden.",
                ]);
            }

            if ($closingReason === '' && $incompleteCount > 0) {
                throw ValidationException::withMessages([
                    'closing_reason' => 'Alasan penutupan insiden wajib diisi apabila masih terdapat tiket aktif atau evaluasi penutupan.',
                ]);
            }

            $closedTickets = $incident->tickets()->where('status', 'CLOSED')->count();
            $totalTickets = $incident->tickets()->count();
            $summary = trim((string) ($options['evaluation_summary'] ?? ''));
            if ($summary === '') {
                $summary = "Total {$totalTickets} permohonan terkait ({$closedTickets} selesai, {$incompleteCount} masih berjalan pada saat penutupan).";
            }

            $incident->update([
                'status' => 'CLOSED',
                'ended_at' => now(),
                'closing_reason' => $closingReason ?: 'Penanganan insiden telah selesai.',
                'evaluation_summary' => $summary,
            ]);

            AuditService::record(
                $incident->code ?: "INC-{$incident->id}",
                'Insiden Ditutup',
                "Status insiden \"{$incident->title}\" diubah dari {$oldStatus} ke CLOSED. {$summary}",
                'insiden',
                (int) $actor['id'],
                $actor['name'],
                $actor['role'],
                'incident',
                $incident->id,
                ['status' => $oldStatus],
                ['status' => 'CLOSED', 'open_tickets_decision' => $openDecision ?: 'NONE'],
                $closingReason ?: null
            );

            return $incident->fresh();
        }

        $incident->update([
            'status' => $newStatus,
            'ended_at' => null,
        ]);

        if ($newStatus === 'ACTIVE' && $oldStatus !== 'ACTIVE' && ($options['broadcast'] ?? false)) {
            NotificationService::broadcastIncident($incident);
        }

        AuditService::record(
            $incident->code ?: "INC-{$incident->id}",
            'Status Insiden Diperbarui',
            "Status insiden \"{$incident->title}\" diperbarui dari {$oldStatus} menjadi {$newStatus}.",
            'insiden',
            (int) $actor['id'],
            $actor['name'],
            $actor['role'],
            'incident',
            $incident->id,
            ['status' => $oldStatus],
            ['status' => $newStatus]
        );

        return $incident->fresh();
    }
}
