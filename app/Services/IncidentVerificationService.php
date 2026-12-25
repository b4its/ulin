<?php

namespace App\Services;

use App\Enums\IncidentReportStatus;
use App\Enums\TicketStatus;
use App\Enums\TicketSubStatus;
use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\TicketLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IncidentVerificationService
{
    public static function nextReportCode(): string
    {
        $year = now()->format('Y');
        $count = IncidentReport::query()->count() + 1;

        do {
            $code = sprintf('RPT-%s-%04d', $year, $count);
            $exists = IncidentReport::query()->where('report_code', $code)->exists();
            $count++;
        } while ($exists);

        return $code;
    }

    /**
     * Create an unverified IncidentReport (does NOT activate an Incident).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $actor
     */
    public static function createReport(array $data, array $actor): IncidentReport
    {
        $title = trim((string) $data['title']);
        $incidentType = trim((string) ($data['incident_type'] ?? 'Darurat Operasional'));
        $description = trim((string) ($data['description'] ?? $title));
        $affectedLocation = trim((string) ($data['affected_location'] ?? 'Kota Samarinda'));
        $attachmentPath = $data['supporting_attachment'] ?? null;
        $attachmentName = $data['supporting_original_name'] ?? null;

        $aiContext = [
            'incident_title' => $title,
            'incident_type' => $incidentType,
            'title' => $title,
            'category_or_type' => $incidentType,
            'location' => $affectedLocation,
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'description' => $description,
            'attachment_path' => $attachmentPath,
            'original_name' => $attachmentName,
        ];
        $aiReview = AiDocumentReviewService::reviewSubmission($aiContext, allowDeferred: true);

        $report = IncidentReport::query()->create([
            'report_code' => self::nextReportCode(),
            'reporter_id' => (int) $actor['id'],
            'title' => $title,
            'incident_type' => $incidentType,
            'occurred_at' => ! empty($data['occurred_at']) ? $data['occurred_at'] : now(),
            'description' => $description,
            'affected_location' => $affectedLocation,
            'impact_scope' => $data['impact_scope'] ?? null,
            'estimated_affected_count' => isset($data['estimated_affected_count']) && $data['estimated_affected_count'] !== '' ? (int) $data['estimated_affected_count'] : null,
            'supporting_attachment' => $attachmentPath,
            'supporting_original_name' => $attachmentName,
            'lat' => isset($data['lat']) && $data['lat'] !== '' ? (float) $data['lat'] : null,
            'lng' => isset($data['lng']) && $data['lng'] !== '' ? (float) $data['lng'] : null,
            'status' => IncidentReportStatus::PendingVerification->value,
            'needs_consideration' => $aiReview['needs_consideration'],
            'ai_suggested_severity' => $aiReview['suggested_urgency'],
            'ai_suggestion_status' => 'PENDING',
            'ai_content_valid' => (bool) ($aiReview['content_valid'] ?? true),
            'ai_review_status' => $aiReview['ai_review_status'],
            'ai_review_note' => $aiReview['ai_review_note'],
            'ai_review_meta' => $aiReview['ai_review_meta'] ?? null,
            'ai_reviewed_at' => $aiReview['ai_reviewed_at'],
        ]);

        AuditService::record(
            $report->report_code,
            'Laporan Kejadian Dikirim',
            "Laporan kejadian \"{$report->title}\" dikirim oleh {$actor['name']} dan menunggu verifikasi Posko. {$aiReview['ai_review_note']}",
            'verifikasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role'],
            'incident_report',
            $report->id,
            null,
            ['status' => $report->status, 'needs_consideration' => $report->needs_consideration, 'ai_review_status' => $report->ai_review_status]
        );

        NotificationService::sendToRole(
            'verifikator',
            'REPORT_PENDING_VERIFICATION',
            "Laporan Kejadian Baru: {$report->report_code}",
            "{$report->title} di {$report->affected_location} menunggu verifikasi awal Operator Posko.",
            null,
            null,
            null,
            'HIGH',
            route('panel.verifikasi-triase', ['tab' => 'laporan', 'report' => $report->report_code]),
            "report-pending-{$report->id}"
        );

        if (! empty($aiReview['needs_deferred_ai'])) {
            AiDocumentReviewService::scheduleModelReview(IncidentReport::class, $report->id, $aiContext);
        }

        return $report;
    }

    /**
     * Detect potentially duplicate active incidents or pending reports by type, location overlap, and time proximity.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function findPotentialDuplicates(IncidentReport $report): Collection
    {
        $candidates = collect();
        $windowStart = ($report->occurred_at ?? $report->created_at ?? now())->copy()->subHours(72);

        $incidents = Incident::query()
            ->whereIn('status', ['ACTIVE', 'MONITORING'])
            ->where('type', $report->incident_type)
            ->where('created_at', '>=', $windowStart)
            ->get();

        foreach ($incidents as $inc) {
            $locMatch = self::similarityScore($report->affected_location, (string) ($inc->affected_area ?: $inc->title));
            $candidates->push([
                'kind' => 'INCIDENT',
                'id' => $inc->id,
                'code' => $inc->code ?: "INC-{$inc->id}",
                'title' => $inc->title,
                'type' => $inc->type,
                'status' => $inc->status,
                'score' => $locMatch,
            ]);
        }

        $otherReports = IncidentReport::query()
            ->where('id', '!=', $report->id)
            ->whereIn('status', ['PENDING_VERIFICATION', 'NEEDS_INFORMATION', 'VERIFIED', 'LINKED'])
            ->where('incident_type', $report->incident_type)
            ->where('created_at', '>=', $windowStart)
            ->get();

        foreach ($otherReports as $other) {
            $locMatch = self::similarityScore($report->affected_location, $other->affected_location);
            if ($locMatch > 0 || strtolower($other->title) === strtolower($report->title)) {
                $candidates->push([
                    'kind' => 'REPORT',
                    'id' => $other->id,
                    'code' => $other->report_code,
                    'title' => $other->title,
                    'type' => $other->incident_type,
                    'status' => $other->status,
                    'score' => $locMatch,
                ]);
            }
        }

        return $candidates->sortByDesc('score')->values();
    }

    private static function similarityScore(string $a, string $b): int
    {
        $wordsA = array_filter(explode(' ', strtolower(preg_replace('/[^a-zA-Z0-9\s]/', ' ', $a))));
        $wordsB = array_filter(explode(' ', strtolower(preg_replace('/[^a-zA-Z0-9\s]/', ' ', $b))));
        if ($wordsA === [] || $wordsB === []) {
            return 0;
        }

        return count(array_intersect($wordsA, $wordsB));
    }

    /**
     * Operator Posko verifies a report using one of 4 decisions:
     * VALIDATE_NEW_INCIDENT, LINK_EXISTING_INCIDENT, REQUEST_INFO, MARK_INVALID.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $actor
     */
    public static function verifyReport(IncidentReport $report, string $decision, array $data, array $actor): IncidentReport
    {
        $decision = strtoupper(trim($decision));

        return DB::transaction(function () use ($report, $decision, $data, $actor): IncidentReport {
            $lockedReport = IncidentReport::query()->lockForUpdate()->findOrFail($report->id);
            $oldStatus = $lockedReport->status;
            $method = trim((string) ($data['verification_method'] ?? 'Pemeriksaan Posko'));
            $notes = trim((string) ($data['verification_notes'] ?? ''));
            $evidencePath = $data['verification_evidence_path'] ?? $lockedReport->verification_evidence_path;

            $sariDecision = strtoupper(trim((string) ($data['sari_decision'] ?? '')));

            if ($decision === 'VALIDATE_NEW_INCIDENT') {
                $incidentTitle = trim((string) ($data['incident_title'] ?? $lockedReport->title));
                $severity = ($sariDecision === 'ACCEPT' && $lockedReport->ai_suggested_severity)
                    ? strtoupper((string) $lockedReport->ai_suggested_severity)
                    : strtoupper((string) ($data['severity_level'] ?? $lockedReport->ai_suggested_severity ?? 'HIGH'));

                $incident = Incident::query()->create([
                    'code' => IncidentService::nextIncidentCode(),
                    'title' => $incidentTitle,
                    'type' => $lockedReport->incident_type,
                    'severity_level' => $severity,
                    'status' => 'ACTIVE',
                    'description' => trim((string) ($data['incident_description'] ?? $lockedReport->description)),
                    'affected_area' => $lockedReport->affected_location,
                    'pic_user_id' => (int) $actor['id'],
                    'started_at' => $lockedReport->occurred_at ?? now(),
                    'created_by' => (int) $actor['id'],
                ]);

                $repUpdate = [
                    'incident_id' => $incident->id,
                    'status' => IncidentReportStatus::Verified->value,
                    'verified_by' => (int) $actor['id'],
                    'verified_at' => now(),
                    'verification_method' => $method,
                    'verification_result' => 'VALID_NEW_INCIDENT',
                    'verification_notes' => $notes ?: "Kejadian dinyatakan valid dan ditetapkan sebagai insiden {$incident->code}.",
                    'verification_evidence_path' => $evidencePath,
                    'info_request_note' => null,
                ];
                if ($sariDecision === 'ACCEPT') {
                    $repUpdate['ai_suggestion_status'] = 'ACCEPTED';
                    $repUpdate['needs_consideration'] = false;
                } elseif ($sariDecision === 'REJECT') {
                    $repUpdate['ai_suggestion_status'] = 'REJECTED';
                }
                $lockedReport->update($repUpdate);

                self::attachLinkedTicketsToIncident($lockedReport, $incident, $actor, 'VERIFIED_NEW_INCIDENT', $notes);

                if (! empty($data['broadcast_incident'])) {
                    NotificationService::broadcastIncident($incident);
                }

                if ($lockedReport->reporter_id) {
                    NotificationService::sendPersonal(
                        $lockedReport->reporter_id,
                        'STATUS_CHANGED',
                        "Insiden Valid & Aktif: {$incident->code}",
                        "Laporan kejadian \"{$incident->title}\" telah dinyatakan valid dan sekarang aktif untuk pengajuan bantuan oleh pemohon.",
                        null,
                        $incident->id,
                        $incident->severity_level ?? 'HIGH',
                        route('panel.pengajuan', [], false),
                        "report-verified-{$lockedReport->id}"
                    );
                }

                AuditService::record(
                    $lockedReport->report_code,
                    'Verifikasi Laporan & Penetapan Insiden Baru',
                    "Laporan {$lockedReport->report_code} divalidasi menjadi insiden aktif {$incident->code} ({$incident->title}).",
                    'verifikasi',
                    (int) $actor['id'],
                    $actor['name'],
                    $actor['role'],
                    'incident_report',
                    $lockedReport->id,
                    ['status' => $oldStatus],
                    ['status' => $lockedReport->status, 'incident_code' => $incident->code],
                    $notes ?: null
                );

                return $lockedReport->fresh();
            }

            if ($decision === 'LINK_EXISTING_INCIDENT') {
                $targetIncident = Incident::query()->findOrFail((int) ($data['existing_incident_id'] ?? 0));
                if (! in_array($targetIncident->status, ['ACTIVE', 'MONITORING'], true)) {
                    throw ValidationException::withMessages([
                        'existing_incident_id' => 'Laporan hanya dapat dihubungkan ke insiden ACTIVE atau MONITORING.',
                    ]);
                }

                if ($targetIncident->status === 'MONITORING') {
                    $targetIncident->update(['status' => 'ACTIVE']);
                }

                $lockedReport->update([
                    'incident_id' => $targetIncident->id,
                    'status' => IncidentReportStatus::Linked->value,
                    'verified_by' => (int) $actor['id'],
                    'verified_at' => now(),
                    'verification_method' => $method,
                    'verification_result' => 'LINKED_TO_EXISTING',
                    'verification_notes' => $notes ?: "Dihubungkan ke insiden aktif {$targetIncident->code}.",
                    'verification_evidence_path' => $evidencePath,
                    'info_request_note' => null,
                ]);

                self::attachLinkedTicketsToIncident($lockedReport, $targetIncident, $actor, 'LINKED_EXISTING_INCIDENT', $notes);

                AuditService::record(
                    $lockedReport->report_code,
                    'Laporan Dihubungkan ke Insiden Aktif',
                    "Laporan {$lockedReport->report_code} dihubungkan ke insiden {$targetIncident->title} tanpa membuat insiden ganda.",
                    'verifikasi',
                    (int) $actor['id'],
                    $actor['name'],
                    $actor['role'],
                    'incident_report',
                    $lockedReport->id,
                    ['status' => $oldStatus],
                    ['status' => $lockedReport->status, 'incident_id' => $targetIncident->id],
                    $notes ?: null
                );

                return $lockedReport->fresh();
            }

            if ($decision === 'REQUEST_INFO') {
                if ($notes === '') {
                    throw ValidationException::withMessages([
                        'verification_notes' => 'Catatan kelengkapan informasi wajib diisi agar pemohon mengetahui data yang perlu dilengkapi.',
                    ]);
                }

                $lockedReport->update([
                    'status' => IncidentReportStatus::NeedsInformation->value,
                    'verified_by' => (int) $actor['id'],
                    'verified_at' => now(),
                    'verification_method' => $method,
                    'verification_result' => 'NEEDS_INFORMATION',
                    'verification_notes' => $notes,
                    'info_request_note' => $notes,
                ]);

                foreach ($lockedReport->tickets()->lockForUpdate()->get() as $ticket) {
                    $ticket->update([
                        'sub_status' => TicketSubStatus::WaitingAdditionalInfo->value,
                        'needs_revision' => true,
                        'revision_note' => $notes,
                    ]);
                    TicketLog::query()->create([
                        'ticket_id' => $ticket->id,
                        'actor_id' => (int) $actor['id'],
                        'actor_role' => $actor['role'],
                        'from_status' => $ticket->status,
                        'to_status' => $ticket->status,
                        'action' => 'REQUEST_ADDITIONAL_INFO',
                        'note' => $notes,
                        'reason' => $notes,
                    ]);
                    NotificationService::sendPersonal(
                        $ticket->requester_id,
                        'NEEDS_INFORMATION',
                        "Kelengkapan Informasi Diminta: {$ticket->ticket_code}",
                        $notes,
                        $ticket->id,
                        $ticket->incident_id,
                        'HIGH',
                        route('panel.pengajuan', ['edit' => $ticket->ticket_code]),
                        "req-info-{$ticket->id}-".now()->timestamp
                    );
                }

                AuditService::record(
                    $lockedReport->report_code,
                    'Minta Kelengkapan Informasi',
                    "Operator Posko meminta kelengkapan informasi untuk laporan {$lockedReport->report_code}.",
                    'verifikasi',
                    (int) $actor['id'],
                    $actor['name'],
                    $actor['role'],
                    'incident_report',
                    $lockedReport->id,
                    ['status' => $oldStatus],
                    ['status' => $lockedReport->status],
                    $notes
                );

                return $lockedReport->fresh();
            }

            if ($decision === 'MARK_INVALID') {
                if ($notes === '') {
                    throw ValidationException::withMessages([
                        'verification_notes' => 'Alasan penolakan / ketidaksesuaian laporan wajib diisi.',
                    ]);
                }

                $lockedReport->update([
                    'status' => IncidentReportStatus::Invalid->value,
                    'verified_by' => (int) $actor['id'],
                    'verified_at' => now(),
                    'verification_method' => $method,
                    'verification_result' => 'INVALID',
                    'verification_notes' => $notes,
                    'invalid_reason' => $notes,
                ]);

                foreach ($lockedReport->tickets()->lockForUpdate()->get() as $ticket) {
                    $from = $ticket->status;
                    $ticket->update([
                        'status' => TicketStatus::Rejected->value,
                        'sub_status' => null,
                        'needs_revision' => false,
                    ]);
                    TicketLog::query()->create([
                        'ticket_id' => $ticket->id,
                        'actor_id' => (int) $actor['id'],
                        'actor_role' => $actor['role'],
                        'from_status' => $from,
                        'to_status' => TicketStatus::Rejected->value,
                        'action' => 'REPORT_INVALID',
                        'note' => "Laporan kejadian dinyatakan tidak valid: {$notes}",
                        'reason' => $notes,
                    ]);
                    NotificationService::sendPersonal(
                        $ticket->requester_id,
                        'STATUS_CHANGED',
                        "Laporan {$ticket->ticket_code} Dinyatakan Tidak Valid",
                        $notes,
                        $ticket->id,
                        null,
                        'HIGH',
                        route('panel.pelacakan.detail', $ticket->ticket_code),
                        "report-invalid-{$ticket->id}"
                    );
                }

                AuditService::record(
                    $lockedReport->report_code,
                    'Laporan Dinyatakan Tidak Valid',
                    "Laporan {$lockedReport->report_code} dinyatakan tidak valid oleh {$actor['name']}.",
                    'verifikasi',
                    (int) $actor['id'],
                    $actor['name'],
                    $actor['role'],
                    'incident_report',
                    $lockedReport->id,
                    ['status' => $oldStatus],
                    ['status' => $lockedReport->status],
                    $notes
                );

                return $lockedReport->fresh();
            }

            throw ValidationException::withMessages([
                'decision' => 'Keputusan verifikasi tidak dikenali.',
            ]);
        });
    }

    /**
     * Attach all pending tickets from an IncidentReport to the verified Incident and set them ready for Triage.
     *
     * @param  array<string, mixed>  $actor
     */
    private static function attachLinkedTicketsToIncident(
        IncidentReport $report,
        Incident $incident,
        array $actor,
        string $action,
        string $notes
    ): void {
        foreach ($report->tickets()->lockForUpdate()->get() as $ticket) {
            if (in_array($ticket->status, ['CLOSED', 'REJECTED', 'CANCELLED'], true)) {
                continue;
            }

            $ticket->update([
                'incident_id' => $incident->id,
                'needs_revision' => false,
                'revision_note' => null,
                'sub_status' => $ticket->status === 'OPEN' ? TicketSubStatus::WaitingTriage->value : $ticket->sub_status,
            ]);

            TicketLog::query()->create([
                'ticket_id' => $ticket->id,
                'actor_id' => (int) $actor['id'],
                'actor_role' => $actor['role'],
                'from_status' => $ticket->status,
                'to_status' => $ticket->status,
                'action' => $action,
                'note' => trim("Kejadian terverifikasi & dikaitkan ke insiden {$incident->title}. {$notes}"),
            ]);

            NotificationService::sendPersonal(
                $ticket->requester_id,
                'VERIFICATION_PASSED',
                "Kejadian {$ticket->ticket_code} Terverifikasi",
                "Laporan Anda telah terverifikasi pada insiden \"{$incident->title}\" dan diteruskan ke tahap triase.",
                $ticket->id,
                $incident->id,
                'MEDIUM',
                route('panel.pelacakan.detail', $ticket->ticket_code),
                "verified-{$ticket->id}-{$incident->id}"
            );
        }
    }
}
