<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Enums\TicketSubStatus;
use App\Models\ApprovalMatrix;
use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\TicketDraft;
use App\Models\TicketEvidence;
use App\Models\TicketLog;
use App\Models\Unit;
use App\Models\User;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class TicketWorkflowService
{
    public static function nextTicketCodeLocked(): string
    {
        $year = now()->format('Y');
        $prefix = "ULIN-{$year}-";
        $latest = Ticket::query()
            ->where('ticket_code', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('ticket_code');

        $seq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest, $m)) {
            $seq = ((int) $m[1]) + 1;
        } else {
            $seq = Ticket::query()->count() + 1;
        }

        do {
            $code = sprintf('%s%04d', $prefix, $seq);
            $exists = Ticket::query()->where('ticket_code', $code)->exists();
            $seq++;
        } while ($exists);

        return $code;
    }

    /**
     * Create a new ticket from either a verified active Incident OR an unverified IncidentReport.
     * Enforces atomic DB transaction so no orphaned Incident or duplicate ticket code can be created.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $actor
     */
    public static function createTicket(array $data, array $actor): Ticket
    {
        return DB::transaction(function () use ($data, $actor): Ticket {
            $incident = null;
            $report = null;

            if (($data['incident_mode'] ?? 'existing') === 'new' || ! empty($data['new_incident_title'])) {
                $report = IncidentVerificationService::createReport([
                    'title' => $data['new_incident_title'],
                    'incident_type' => $data['new_incident_type'] ?? 'Darurat Operasional',
                    'occurred_at' => $data['new_incident_occurred_at'] ?? now(),
                    'description' => $data['new_incident_description'] ?? $data['description'],
                    'affected_location' => $data['new_incident_location'] ?? $data['location'],
                    'impact_scope' => $data['impact_scope'] ?? null,
                    'estimated_affected_count' => $data['estimated_affected_count'] ?? null,
                    'supporting_attachment' => $data['report_attachment'] ?? null,
                    'supporting_original_name' => $data['report_attachment_name'] ?? null,
                    'lat' => $data['lat'] ?? null,
                    'lng' => $data['lng'] ?? null,
                ], $actor);
            } else {
                $incident = Incident::query()->findOrFail((int) $data['incident_id']);
                if (! in_array($incident->status, ['ACTIVE', 'MONITORING'], true)) {
                    throw ValidationException::withMessages([
                        'incident_id' => 'Pengajuan baru tidak dapat dikirim pada insiden yang sudah ditutup (CLOSED).',
                    ]);
                }
            }

            $category = ServiceCategory::query()->findOrFail((int) $data['service_category_id']);
            $rawProvidedUrgency = strtoupper(trim((string) ($data['urgency_level'] ?? '')));
            $hasExplicitUrgency = in_array($rawProvidedUrgency, ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'], true);

            $aiContext = [
                'incident_title' => $incident?->title ?? ($report?->title ?? ''),
                'incident_type' => $incident?->type ?? ($report?->incident_type ?? ''),
                'title' => trim((string) $data['title']),
                'category_or_type' => $category->name,
                'location' => trim((string) $data['location']),
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
                'description' => trim((string) $data['description']),
                'reason' => isset($data['reason']) ? trim((string) $data['reason']) : '',
                'attachment_path' => $data['supporting_attachment'] ?? null,
                'original_name' => $data['supporting_original_name'] ?? null,
            ];
            $aiReview = AiDocumentReviewService::reviewSubmission($aiContext, allowDeferred: true);

            // Asisten Sari sets initial provisional urgency when Pemohon did not specify status/urgency
            $aiSuggestedUrgency = (string) ($aiReview['suggested_urgency'] ?? 'MEDIUM');
            $proposedUrgency = $hasExplicitUrgency ? $rawProvidedUrgency : $aiSuggestedUrgency;
            $matrix = SlaService::resolveMatrix($category->id, $proposedUrgency, $category->default_unit_id);

            $responseHours = $matrix?->sla_response_hours ?? 12;
            $resolutionHours = $matrix?->sla_resolution_hours ?? 48;

            // Hold for Posko triage if AI Sari explicitly reviewed a submitted document and found it unsuitable,
            // or whenever urgency is provisional and must be confirmed by Operator Posko.
            $documentRejectedByAi = $aiReview['checked_by_ai'] && $aiReview['needs_consideration'];

            $requiresPoskoVerification = $report !== null
                || ! $hasExplicitUrgency
                || ! empty($data['needs_triage'])
                || $documentRejectedByAi
                || ($incident && $incident->status === 'MONITORING');

            $initialSubStatus = $report !== null
                ? TicketSubStatus::WaitingIncidentVerification->value
                : ($requiresPoskoVerification ? TicketSubStatus::WaitingTriage->value : TicketSubStatus::WaitingL1Approval->value);

            $ticket = Ticket::query()->create([
                'ticket_code' => self::nextTicketCodeLocked(),
                'incident_id' => $incident?->id,
                'incident_report_id' => $report?->id,
                'requester_id' => (int) $actor['id'],
                'service_category_id' => $category->id,
                'assigned_unit_id' => $category->default_unit_id,
                'title' => trim((string) $data['title']),
                'description' => trim((string) $data['description']),
                'reason' => isset($data['reason']) ? trim((string) $data['reason']) : null,
                'quantity' => $data['quantity'] ?? null,
                'unit_measure' => $data['unit_measure'] ?? null,
                'needed_at' => ! empty($data['needed_at']) ? $data['needed_at'] : null,
                'dynamic_fields' => $data['dynamic_fields'] ?? null,
                'location' => trim((string) $data['location']),
                'urgency_level' => $proposedUrgency,
                'proposed_urgency' => $proposedUrgency,
                'ai_suggested_urgency' => $aiSuggestedUrgency,
                'ai_suggestion_status' => 'PENDING',
                'ai_content_valid' => (bool) ($aiReview['content_valid'] ?? true),
                'status' => TicketStatus::Open->value,
                'sub_status' => $initialSubStatus,
                'approval_step' => 1,
                'needs_revision' => false,
                'needs_consideration' => $aiReview['needs_consideration'],
                'ai_review_status' => $aiReview['ai_review_status'],
                'ai_review_note' => $aiReview['ai_review_note'],
                'ai_review_meta' => $aiReview['ai_review_meta'] ?? null,
                'ai_reviewed_at' => $aiReview['ai_reviewed_at'],
                'supporting_attachment' => $data['supporting_attachment'] ?? null,
                'supporting_original_name' => $data['supporting_original_name'] ?? null,
                'sla_response_due_at' => now()->addHours($responseHours),
                'sla_due_at' => now()->addHours($resolutionHours),
                'lat' => isset($data['lat']) && $data['lat'] !== '' ? (float) $data['lat'] : null,
                'lng' => isset($data['lng']) && $data['lng'] !== '' ? (float) $data['lng'] : null,
                'location_confirmed' => (bool) ($data['location_confirmed'] ?? true),
            ]);

            self::logTicket(
                $ticket,
                (int) $actor['id'],
                $actor['role'],
                null,
                TicketStatus::Open->value,
                'SUBMIT',
                ($report
                    ? "Tiket diajukan bersama laporan kejadian baru {$report->report_code}. Menunggu verifikasi Operator Posko."
                    : "Tiket diajukan ke {$category->defaultUnit?->name} ({$proposedUrgency}).")." [{$aiReview['ai_review_note']}]"
            );

            AuditService::record(
                $ticket->ticket_code,
                'Permohonan Layanan Dibuat',
                "Permohonan \"{$ticket->title}\" diajukan oleh {$actor['name']}. {$aiReview['ai_review_note']}",
                'pengajuan',
                (int) $actor['id'],
                $actor['name'],
                $actor['role'],
                'ticket',
                $ticket->id,
                null,
                [
                    'status' => $ticket->status,
                    'sub_status' => $ticket->sub_status,
                    'urgency_level' => $proposedUrgency,
                    'needs_consideration' => $aiReview['needs_consideration'],
                    'ai_review_status' => $aiReview['ai_review_status'],
                ]
            );

            if (! $requiresPoskoVerification) {
                $ticket->update([
                    'status' => TicketStatus::InApproval->value,
                    'sub_status' => TicketSubStatus::WaitingL1Approval->value,
                ]);

                self::logTicket(
                    $ticket,
                    (int) $actor['id'],
                    $actor['role'],
                    TicketStatus::Open->value,
                    TicketStatus::InApproval->value,
                    'AUTO_ROUTE',
                    "Diteruskan otomatis ke {$category->defaultUnit?->name}. Target penyelesaian {$resolutionHours} jam."
                );

                self::initializeApprovalRecords($ticket, $matrix, 1);

                NotificationService::sendToRole(
                    'kepala_unit',
                    'APPROVAL_QUEUE',
                    "Permohonan {$ticket->ticket_code} menunggu Persetujuan Tahap 1",
                    "{$ticket->title} ({$proposedUrgency}) perlu ditinjau.",
                    $ticket->id,
                    $incident?->id,
                    $ticket->assigned_unit_id,
                    $proposedUrgency,
                    route('panel.persetujuan', ['kode' => $ticket->ticket_code]),
                    "l1-queue-{$ticket->id}-r1"
                );
            } else {
                NotificationService::sendToRole(
                    'verifikator',
                    'TRIAGE_QUEUE',
                    "Tiket {$ticket->ticket_code} menunggu Verifikasi & Triase",
                    "{$ticket->title} menunggu pemeriksaan Operator Posko.",
                    $ticket->id,
                    $incident?->id,
                    null,
                    $proposedUrgency,
                    route('panel.verifikasi-triase', ['kode' => $ticket->ticket_code]),
                    "triage-queue-{$ticket->id}"
                );
            }

            NotificationService::sendPersonal(
                (int) $actor['id'],
                'STATUS_CHANGED',
                "Pengajuan {$ticket->ticket_code} diterima",
                'Status saat ini: '.UlinPrdService::humanStatus($ticket->status, (int) $ticket->approval_step, false, $ticket->sub_status),
                $ticket->id,
                $incident?->id,
                'MEDIUM',
                route('panel.pelacakan.detail', $ticket->ticket_code),
                "submitted-{$ticket->id}"
            );

            // Clear user's saved draft once successfully submitted
            TicketDraft::query()->where('user_id', (int) $actor['id'])->delete();

            if (! empty($aiReview['needs_deferred_ai'])) {
                AiDocumentReviewService::scheduleModelReview(Ticket::class, $ticket->id, $aiContext);
            }

            return $ticket->fresh();
        });
    }

    /**
     * Operator Posko triage: validate/link incident if needed, set final urgency & target unit,
     * recalculate approval matrix & SLA, and route to IN_APPROVAL.
     *
     * @param  array<string, mixed>  $actor
     */
    public static function triageTicket(Ticket $ticket, ?string $urgencyLevel, int $unitId, ?string $note, array $actor, ?string $sariDecision = null): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if (! in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Hanya Operator Posko atau Pimpinan yang dapat melakukan triase.');
        }

        return DB::transaction(function () use ($ticket, $urgencyLevel, $unitId, $note, $actor, $sariDecision): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if (in_array($locked->status, ['CLOSED', 'REJECTED', 'CANCELLED'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Tiket yang sudah selesai atau ditolak tidak dapat ditriase kembali.',
                ]);
            }

            if ($locked->incidentReport && in_array($locked->incidentReport->status, ['PENDING_VERIFICATION', 'NEEDS_INFORMATION'], true)) {
                throw ValidationException::withMessages([
                    'incident_report_id' => 'Verifikasi laporan kejadian terlebih dahulu sebelum meneruskan tiket ke tahap persetujuan.',
                ]);
            }

            $decisionUpper = strtoupper(trim((string) $sariDecision));
            if ($decisionUpper === 'ACCEPT' && $locked->ai_suggested_urgency) {
                $urgency = strtoupper((string) $locked->ai_suggested_urgency);
            } else {
                $rawUrgency = strtoupper(trim((string) $urgencyLevel));
                $urgency = in_array($rawUrgency, ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'], true)
                    ? $rawUrgency
                    : strtoupper((string) ($locked->ai_suggested_urgency ?: $locked->urgency_level ?: 'MEDIUM'));
            }
            $matrix = SlaService::resolveMatrix($locked->service_category_id, $urgency, $unitId);

            $fromStatus = $locked->status;
            $fromUrgency = $locked->urgency_level;
            $fromUnit = $locked->assigned_unit_id;

            if ($locked->incident && $locked->incident->status === 'MONITORING') {
                $locked->incident->update(['status' => 'ACTIVE']);
                NotificationService::broadcastIncident($locked->incident);
            }

            $requireL1 = $matrix ? $matrix->require_l1 : true;
            $requireL2 = $matrix ? $matrix->require_l2 : false;

            $toStatus = TicketStatus::InApproval->value;
            $step = $requireL1 ? 1 : ($requireL2 ? 2 : 1);
            $subStatus = $step === 2 ? TicketSubStatus::WaitingL2Approval->value : TicketSubStatus::WaitingL1Approval->value;

            if (! $requireL1 && ! $requireL2) {
                $toStatus = TicketStatus::Queued->value;
                $subStatus = TicketSubStatus::WaitingAssignment->value;
            }

            $baseTime = $locked->created_at ?? now();
            $triageUpdate = [
                'urgency_level' => $urgency,
                'assigned_unit_id' => $unitId,
                'sla_response_due_at' => $baseTime->copy()->addHours($matrix?->sla_response_hours ?? 4),
                'sla_due_at' => $baseTime->copy()->addHours($matrix?->sla_resolution_hours ?? 24),
                'status' => $toStatus,
                'sub_status' => $subStatus,
                'approval_step' => $step,
                'needs_revision' => false,
            ];
            if ($decisionUpper === 'ACCEPT') {
                $triageUpdate['ai_suggestion_status'] = 'ACCEPTED';
                $triageUpdate['needs_consideration'] = false;
            } elseif ($decisionUpper === 'REJECT') {
                $triageUpdate['ai_suggestion_status'] = 'REJECTED';
            }
            $locked->update($triageUpdate);

            $unitName = Unit::query()->find($unitId)?->name ?? '-';
            $urgencyHuman = UlinPrdService::humanUrgency($urgency);
            $sariLogPrefix = match ($decisionUpper) {
                'ACCEPT' => 'Saran AI Sari disetujui & diterapkan · ',
                'REJECT' => 'Saran AI Sari ditolak (penetapan manual Posko) · ',
                default => '',
            };
            self::logTicket(
                $locked,
                (int) $actor['id'],
                $actor['role'],
                $fromStatus,
                $toStatus,
                $decisionUpper === 'ACCEPT' ? 'ACCEPT_AI_SARI' : 'TRIAGE_OVERRIDE',
                trim(($note ? $note.' · ' : '')."{$sariLogPrefix}Urgensi final: {$urgencyHuman}, Unit tujuan: {$unitName}."),
                ['urgency_level' => $fromUrgency, 'assigned_unit_id' => $fromUnit, 'status' => $fromStatus],
                ['urgency_level' => $urgency, 'assigned_unit_id' => $unitId, 'status' => $toStatus, 'ai_suggestion_status' => $triageUpdate['ai_suggestion_status'] ?? $locked->ai_suggestion_status],
                $note
            );

            AuditService::record(
                $locked->ticket_code,
                $decisionUpper === 'ACCEPT' ? 'Triase Mengikuti Saran AI Sari' : 'Triase & Penentuan Prioritas Posko',
                trim("{$sariLogPrefix}Triase {$locked->ticket_code}: Urgensi {$urgencyHuman}, Unit {$unitName}."),
                'triase',
                (int) $actor['id'],
                $actor['name'],
                $actor['role'],
                'ticket',
                $locked->id,
                ['urgency_level' => $fromUrgency, 'assigned_unit_id' => $fromUnit],
                ['urgency_level' => $urgency, 'assigned_unit_id' => $unitId, 'ai_suggestion_status' => $triageUpdate['ai_suggestion_status'] ?? $locked->ai_suggestion_status],
                $note
            );

            $urgencyLabel = UlinPrdService::humanUrgency($urgency);

            if ($toStatus === TicketStatus::InApproval->value) {
                $currentRound = (int) ($locked->approvals()->max('round') ?? 0) + 1;
                self::initializeApprovalRecords($locked, $matrix, $currentRound);

                NotificationService::sendToRole(
                    $step === 2 ? 'pimpinan' : 'kepala_unit',
                    'APPROVAL_QUEUE',
                    "Tiket {$locked->ticket_code} menunggu Persetujuan Tahap {$step}",
                    "{$locked->title} ({$urgencyLabel}) diteruskan dari Posko.",
                    $locked->id,
                    $locked->incident_id,
                    $step === 1 ? $unitId : null,
                    $urgency,
                    route('panel.persetujuan', ['kode' => $locked->ticket_code])
                );
            }

            NotificationService::sendPersonal(
                $locked->requester_id,
                'STATUS_CHANGED',
                "Pemeriksaan awal Posko selesai untuk {$locked->ticket_code}",
                "Dialihkan ke {$unitName} dengan prioritas {$urgencyLabel}.",
                $locked->id,
                $locked->incident_id,
                'MEDIUM',
                route('panel.pelacakan.detail', $locked->ticket_code)
            );

            return $locked->fresh();
        });
    }

    /**
     * In-place revision or additional-info resubmission by Requester without creating duplicate tickets.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $actor
     */
    public static function resubmitRevision(Ticket $ticket, array $data, array $actor): Ticket
    {
        if ((int) $ticket->requester_id !== (int) $actor['id']) {
            throw new AccessDeniedHttpException('Anda tidak berhak mengubah tiket milik pemohon lain.');
        }

        return DB::transaction(function () use ($ticket, $data, $actor): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if (! $locked->needs_revision) {
                throw ValidationException::withMessages([
                    'status' => 'Tiket ini tidak sedang dalam status revisi atau permintaan kelengkapan informasi.',
                ]);
            }

            $category = ServiceCategory::query()->findOrFail((int) $data['service_category_id']);
            $urgency = strtoupper((string) ($data['urgency_level'] ?? $locked->urgency_level));

            $criticalChanged = (int) $locked->service_category_id !== (int) $category->id
                || $locked->urgency_level !== $urgency;

            $newStep = $locked->approval_step;
            $newSubStatus = $locked->status === 'OPEN'
                ? TicketSubStatus::WaitingIncidentVerification->value
                : ($newStep === 2 ? TicketSubStatus::WaitingL2Approval->value : TicketSubStatus::WaitingL1Approval->value);

            $updatePayload = [
                'service_category_id' => $category->id,
                'assigned_unit_id' => $category->default_unit_id,
                'title' => $data['title'],
                'description' => $data['description'],
                'reason' => $data['reason'] ?? $locked->reason,
                'quantity' => $data['quantity'] ?? $locked->quantity,
                'unit_measure' => $data['unit_measure'] ?? $locked->unit_measure,
                'needed_at' => $data['needed_at'] ?? $locked->needed_at,
                'dynamic_fields' => $data['dynamic_fields'] ?? $locked->dynamic_fields,
                'location' => $data['location'],
                'lat' => isset($data['lat']) ? (float) $data['lat'] : $locked->lat,
                'lng' => isset($data['lng']) ? (float) $data['lng'] : $locked->lng,
                'urgency_level' => $urgency,
                'needs_revision' => false,
                'revision_note' => null,
                'sub_status' => $newSubStatus,
                'supporting_attachment' => $data['supporting_attachment'] ?? $locked->supporting_attachment,
                'supporting_original_name' => $data['supporting_original_name'] ?? $locked->supporting_original_name,
            ];

            $deferredResubmitAiContext = [
                'incident_title' => $locked->incident?->title ?? ($locked->incidentReport?->title ?? ''),
                'incident_type' => $locked->incident?->type ?? ($locked->incidentReport?->incident_type ?? ''),
                'title' => trim((string) $data['title']),
                'category_or_type' => $category->name,
                'location' => trim((string) $data['location']),
                'lat' => $data['lat'] ?? $locked->lat,
                'lng' => $data['lng'] ?? $locked->lng,
                'description' => trim((string) $data['description']),
                'reason' => isset($data['reason']) ? trim((string) $data['reason']) : (string) ($locked->reason ?? ''),
                'attachment_path' => $updatePayload['supporting_attachment'],
                'original_name' => $updatePayload['supporting_original_name'],
            ];
            $aiReview = AiDocumentReviewService::reviewSubmission($deferredResubmitAiContext, allowDeferred: true);
            $updatePayload['needs_consideration'] = $aiReview['needs_consideration'];
            $updatePayload['ai_review_status'] = $aiReview['ai_review_status'];
            $updatePayload['ai_review_note'] = $aiReview['ai_review_note'];
            $updatePayload['ai_review_meta'] = $aiReview['ai_review_meta'] ?? null;
            $updatePayload['ai_reviewed_at'] = $aiReview['ai_reviewed_at'];
            $updatePayload['ai_suggested_urgency'] = $aiReview['suggested_urgency'];
            $updatePayload['ai_suggestion_status'] = 'PENDING';
            $updatePayload['ai_content_valid'] = (bool) ($aiReview['content_valid'] ?? true);
            if (empty($aiReview['needs_deferred_ai'])) {
                $deferredResubmitAiContext = null;
            }

            // Re-evaluate SLA if critical attributes changed
            if ($criticalChanged) {
                $matrix = SlaService::resolveMatrix($category->id, $urgency, $category->default_unit_id);
                $base = now();
                $updatePayload['sla_response_due_at'] = $base->copy()->addHours($matrix?->sla_response_hours ?? 4);
                $updatePayload['sla_due_at'] = $base->copy()->addHours($matrix?->sla_resolution_hours ?? 24);
            }

            $locked->update($updatePayload);

            // If ticket was awaiting additional info on its IncidentReport, revert report to PENDING_VERIFICATION
            if ($locked->incidentReport && $locked->incidentReport->status === 'NEEDS_INFORMATION') {
                $locked->incidentReport->update([
                    'status' => 'PENDING_VERIFICATION',
                    'affected_location' => $data['location'],
                    'description' => $data['description'],
                    'info_request_note' => null,
                ]);
                NotificationService::sendToRole(
                    'verifikator',
                    'REPORT_RESUBMITTED',
                    "Kelengkapan Informasi Dikirim: {$locked->incidentReport->report_code}",
                    "{$locked->title} telah dilengkapi oleh pemohon.",
                    $locked->id,
                    null,
                    null,
                    $urgency,
                    route('panel.verifikasi-triase', ['tab' => 'laporan', 'report' => $locked->incidentReport->report_code])
                );
            } else {
                $targetRole = $locked->approval_step === 2 ? 'pimpinan' : 'kepala_unit';
                NotificationService::sendToRole(
                    $targetRole,
                    'APPROVAL_QUEUE',
                    "Revisi selesai: {$locked->ticket_code}",
                    "{$locked->title} dikirim ulang oleh pemohon.",
                    $locked->id,
                    $locked->incident_id,
                    $locked->assigned_unit_id,
                    $urgency,
                    route('panel.persetujuan', ['kode' => $locked->ticket_code])
                );
            }

            self::logTicket(
                $locked,
                (int) $actor['id'],
                $actor['role'],
                $locked->status,
                $locked->status,
                'RESUBMIT_REVISION',
                "Perbaikan dikirim ulang oleh pemohon (Tahap {$locked->approval_step})."
            );

            AuditService::record(
                $locked->ticket_code,
                'Revisi Dikirim Ulang',
                "Pemohon mengirim ulang revisi tiket {$locked->ticket_code}.",
                'pengajuan',
                (int) $actor['id'],
                $actor['name'],
                $actor['role'],
                'ticket',
                $locked->id
            );

            if ($deferredResubmitAiContext !== null) {
                AiDocumentReviewService::scheduleModelReview(Ticket::class, $locked->id, $deferredResubmitAiContext);
            }

            return $locked->fresh();
        });
    }

    /**
     * L1 / L2 Approval decision with concurrency locking, self-approval block, revision guard, and preserved decision history.
     *
     * @param  array<string, mixed>  $actor
     */
    public static function decideApproval(Ticket $ticket, string $action, ?string $note, array $actor): Ticket
    {
        $action = strtoupper(trim($action));
        $cleanNote = trim((string) $note);
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);

        if (in_array($action, ['REJECT', 'REQUEST_REVISION', 'ESCALATION_OVERRIDE'], true) && $cleanNote === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan atau alasan wajib diisi untuk aksi penolakan, permintaan revisi, atau eskalasi darurat.',
            ]);
        }

        return DB::transaction(function () use ($ticket, $action, $cleanNote, $actor, $canonical): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if ($locked->status !== 'IN_APPROVAL') {
                throw ValidationException::withMessages([
                    'status' => "Tiket {$locked->ticket_code} tidak berada pada tahap persetujuan.",
                ]);
            }

            // Prevent self-approval
            if ((int) $locked->requester_id === (int) $actor['id'] && $action === 'APPROVE') {
                throw new AccessDeniedHttpException('Pemohon tidak diperbolehkan menyetujui permohonannya sendiri.');
            }

            // Prevent approving a ticket waiting for revision
            if ($locked->needs_revision && $action === 'APPROVE') {
                throw ValidationException::withMessages([
                    'status' => 'Tiket yang sedang menunggu revisi pemohon tidak boleh disetujui sebelum revisi dikirim ulang.',
                ]);
            }

            if ($action === 'ESCALATION_OVERRIDE') {
                if (! in_array($canonical, ['approver_l2', 'super_admin'], true)) {
                    throw new AccessDeniedHttpException('Hanya Pimpinan atau Admin Sistem yang dapat melakukan Escalation Override.');
                }
                if (! $locked->is_escalated) {
                    throw ValidationException::withMessages([
                        'status' => 'Tiket ini belum berstatus Eskalasi Darurat.',
                    ]);
                }

                $locked->update([
                    'status' => TicketStatus::Queued->value,
                    'sub_status' => TicketSubStatus::WaitingAssignment->value,
                    'needs_revision' => false,
                    'approval_step' => 2,
                ]);

                $round = max(1, (int) ($locked->approvals()->max('round') ?? 1));
                TicketApproval::query()->create([
                    'ticket_id' => $locked->id,
                    'level' => 2,
                    'round' => $round,
                    'approver_id' => (int) $actor['id'],
                    'unit_id' => $locked->assigned_unit_id,
                    'decision' => 'APPROVED',
                    'note' => "Persetujuan Eskalasi Darurat: {$cleanNote}",
                    'escalation_reason' => $cleanNote,
                    'decided_at' => now(),
                ]);

                self::logTicket($locked, (int) $actor['id'], $actor['role'], 'IN_APPROVAL', 'QUEUED', 'ESCALATION_OVERRIDE', $cleanNote, null, null, $cleanNote);
                AuditService::record($locked->ticket_code, 'Persetujuan Eskalasi Darurat', $cleanNote, 'keputusan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['status' => 'IN_APPROVAL'], ['status' => 'QUEUED'], $cleanNote);

                NotificationService::sendToRole('petugas', 'EXECUTOR_QUEUE', "{$locked->ticket_code} siap dikerjakan (Eskalasi Darurat Pimpinan)", $cleanNote, $locked->id, $locked->incident_id, $locked->assigned_unit_id, $locked->urgency_level, route('panel.tindak-lanjut', ['kode' => $locked->ticket_code]));
                NotificationService::sendPersonal($locked->requester_id, 'STATUS_CHANGED', "{$locked->ticket_code} disetujui melalui Eskalasi Darurat Pimpinan", $cleanNote, $locked->id, $locked->incident_id, 'HIGH', route('panel.pelacakan.detail', $locked->ticket_code));

                return $locked->fresh();
            }

            $level = (int) $locked->approval_step;
            if ($level === 1) {
                if (! in_array($canonical, ['approver_l1', 'approver_l2', 'super_admin'], true)) {
                    throw new AccessDeniedHttpException('Hanya Kepala Unit yang berwenang memproses persetujuan Tahap 1.');
                }
                if ($canonical === 'approver_l1' && ! UlinAuthService::canAccessTicketUnit($actor, $locked->assigned_unit_id ? (int) $locked->assigned_unit_id : null, 'kepala_unit')) {
                    throw new AccessDeniedHttpException('Kepala Unit hanya berwenang menyetujui permohonan untuk unit kerjanya sendiri.');
                }
            } elseif ($level === 2) {
                if (! in_array($canonical, ['approver_l2', 'super_admin'], true)) {
                    throw new AccessDeniedHttpException('Kepala Unit tidak berwenang menyetujui persetujuan Tahap 2 (Pimpinan).');
                }
            }

            $matrix = SlaService::resolveMatrix($locked->service_category_id, $locked->urgency_level, $locked->assigned_unit_id);
            $currentRound = max(1, (int) ($locked->approvals()->max('round') ?? 1));

            if ($action === 'APPROVE') {
                // Update existing PENDING row for current round+level, or insert a new decision row preserving history
                $pendingRow = TicketApproval::query()
                    ->where('ticket_id', $locked->id)
                    ->where('level', $level)
                    ->where('round', $currentRound)
                    ->where('decision', 'PENDING')
                    ->first();

                if ($pendingRow) {
                    $pendingRow->update([
                        'approver_id' => (int) $actor['id'],
                        'unit_id' => $locked->assigned_unit_id,
                        'decision' => 'APPROVED',
                        'note' => $cleanNote ?: "Disetujui level {$level} oleh {$actor['name']}.",
                        'decided_at' => now(),
                    ]);
                } else {
                    TicketApproval::query()->create([
                        'ticket_id' => $locked->id,
                        'level' => $level,
                        'round' => $currentRound,
                        'approver_id' => (int) $actor['id'],
                        'unit_id' => $locked->assigned_unit_id,
                        'decision' => 'APPROVED',
                        'note' => $cleanNote ?: "Disetujui level {$level} oleh {$actor['name']}.",
                        'decided_at' => now(),
                    ]);
                }

                if ($level === 1 && ($matrix?->require_l2 ?? false)) {
                    $locked->update([
                        'status' => TicketStatus::InApproval->value,
                        'sub_status' => TicketSubStatus::WaitingL2Approval->value,
                        'approval_step' => 2,
                        'needs_revision' => false,
                    ]);
                    TicketApproval::query()->firstOrCreate(
                        ['ticket_id' => $locked->id, 'level' => 2, 'round' => $currentRound],
                        ['decision' => 'PENDING', 'unit_id' => $locked->assigned_unit_id]
                    );
                    self::logTicket($locked, (int) $actor['id'], $actor['role'], 'IN_APPROVAL', 'IN_APPROVAL', 'APPROVE_L1', $cleanNote ?: "Disetujui Kepala Unit ({$actor['name']}), diteruskan ke Persetujuan Tahap 2.");
                    AuditService::record($locked->ticket_code, 'Persetujuan Tahap 1', $cleanNote ?: "Disetujui Kepala Unit {$actor['name']}.", 'keputusan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['approval_step' => 1], ['approval_step' => 2]);

                    $urgencyLabel = UlinPrdService::humanUrgency((string) $locked->urgency_level);
                    NotificationService::sendToRole('pimpinan', 'APPROVAL_QUEUE', "{$locked->ticket_code} menunggu Persetujuan Tahap 2", "{$locked->title} ({$urgencyLabel}).", $locked->id, $locked->incident_id, null, $locked->urgency_level, route('panel.persetujuan', ['kode' => $locked->ticket_code]));
                    NotificationService::sendPersonal($locked->requester_id, 'STATUS_CHANGED', "{$locked->ticket_code} disetujui Kepala Unit", 'Diteruskan ke Pimpinan untuk persetujuan Tahap 2.', $locked->id, $locked->incident_id, 'MEDIUM', route('panel.pelacakan.detail', $locked->ticket_code));
                } else {
                    $locked->update([
                        'status' => TicketStatus::Queued->value,
                        'sub_status' => TicketSubStatus::WaitingAssignment->value,
                        'needs_revision' => false,
                    ]);
                    self::logTicket($locked, (int) $actor['id'], $actor['role'], 'IN_APPROVAL', 'QUEUED', "APPROVE_L{$level}", $cleanNote ?: "Disetujui penuh oleh {$actor['name']}, masuk antrean unit.");
                    AuditService::record($locked->ticket_code, "Persetujuan Tahap {$level} (Final)", $cleanNote ?: "Disetujui penuh oleh {$actor['name']}.", 'keputusan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['status' => 'IN_APPROVAL'], ['status' => 'QUEUED']);

                    NotificationService::sendToRole('petugas', 'EXECUTOR_QUEUE', "{$locked->ticket_code} masuk antrean unit", "{$locked->title} siap diambil oleh Petugas Lapangan.", $locked->id, $locked->incident_id, $locked->assigned_unit_id, $locked->urgency_level, route('panel.tindak-lanjut', ['kode' => $locked->ticket_code]));
                    NotificationService::sendPersonal($locked->requester_id, 'STATUS_CHANGED', "{$locked->ticket_code} disetujui penuh", 'Tiket masuk antrean unit pelaksana.', $locked->id, $locked->incident_id, 'MEDIUM', route('panel.pelacakan.detail', $locked->ticket_code));
                }
            } elseif ($action === 'REQUEST_REVISION') {
                // Record historical decision without erasing previous rounds
                TicketApproval::query()->create([
                    'ticket_id' => $locked->id,
                    'level' => $level,
                    'round' => $currentRound,
                    'approver_id' => (int) $actor['id'],
                    'unit_id' => $locked->assigned_unit_id,
                    'decision' => 'REVISION',
                    'note' => $cleanNote,
                    'decided_at' => now(),
                ]);
                $locked->update([
                    'needs_revision' => true,
                    'revision_note' => $cleanNote,
                    'sub_status' => TicketSubStatus::NeedsRevision->value,
                ]);
                self::logTicket($locked, (int) $actor['id'], $actor['role'], 'IN_APPROVAL', 'IN_APPROVAL', 'REQUEST_REVISION', $cleanNote, null, null, $cleanNote);
                AuditService::record($locked->ticket_code, 'Permintaan Revisi', $cleanNote, 'keputusan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['needs_revision' => false], ['needs_revision' => true], $cleanNote);

                NotificationService::sendPersonal($locked->requester_id, 'REVISION_REQUESTED', "{$locked->ticket_code} memerlukan revisi (Tahap {$level})", $cleanNote, $locked->id, $locked->incident_id, 'HIGH', route('panel.pengajuan', ['edit' => $locked->ticket_code]));
            } elseif ($action === 'REJECT') {
                TicketApproval::query()->create([
                    'ticket_id' => $locked->id,
                    'level' => $level,
                    'round' => $currentRound,
                    'approver_id' => (int) $actor['id'],
                    'unit_id' => $locked->assigned_unit_id,
                    'decision' => 'REJECTED',
                    'note' => $cleanNote,
                    'decided_at' => now(),
                ]);
                $locked->update([
                    'status' => TicketStatus::Rejected->value,
                    'sub_status' => null,
                    'needs_revision' => false,
                ]);
                self::logTicket($locked, (int) $actor['id'], $actor['role'], 'IN_APPROVAL', 'REJECTED', 'REJECT', $cleanNote, null, null, $cleanNote);
                AuditService::record($locked->ticket_code, 'Permohonan Ditolak', $cleanNote, 'keputusan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['status' => 'IN_APPROVAL'], ['status' => 'REJECTED'], $cleanNote);

                NotificationService::sendPersonal($locked->requester_id, 'STATUS_CHANGED', "{$locked->ticket_code} ditolak", $cleanNote, $locked->id, $locked->incident_id, 'HIGH', route('panel.pelacakan.detail', $locked->ticket_code));
            } else {
                throw ValidationException::withMessages(['action' => 'Aksi persetujuan tidak valid.']);
            }

            return $locked->fresh();
        });
    }

    /**
     * Kepala Unit / Pimpinan assigns a specific Petugas Lapangan to a QUEUED ticket.
     *
     * @param  array<string, mixed>  $actor
     */
    public static function assignExecutor(Ticket $ticket, int $executorId, ?string $note, array $actor): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if (! in_array($canonical, ['approver_l1', 'approver_l2', 'dispatcher', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Anda tidak berwenang menugaskan petugas.');
        }

        $executor = User::query()->where('is_active', true)->findOrFail($executorId);

        return DB::transaction(function () use ($ticket, $executor, $note, $actor): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            if (! in_array($locked->status, ['QUEUED', 'IN_PROGRESS'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Penugasan petugas hanya berlaku untuk tiket berstatus Antrean Unit atau Sedang Dikerjakan.',
                ]);
            }

            $oldExec = $locked->assigned_executor_id;
            $locked->update([
                'assigned_executor_id' => $executor->id,
            ]);

            self::logTicket(
                $locked,
                (int) $actor['id'],
                $actor['role'],
                $locked->status,
                $locked->status,
                'ASSIGN_EXECUTOR',
                trim(($note ? $note.' · ' : '')."Petugas ditugaskan: {$executor->name}."),
                ['assigned_executor_id' => $oldExec],
                ['assigned_executor_id' => $executor->id],
                $note
            );

            AuditService::record($locked->ticket_code, 'Penugasan Petugas', "Petugas {$executor->name} ditugaskan pada {$locked->ticket_code}.", 'penugasan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id);

            NotificationService::sendPersonal(
                $executor->id,
                'TASK_ASSIGNED',
                "Tugas Baru: {$locked->ticket_code}",
                "Anda ditugaskan menangani {$locked->title} di {$locked->location}.",
                $locked->id,
                $locked->incident_id,
                $locked->urgency_level,
                route('panel.tindak-lanjut', ['kode' => $locked->ticket_code])
            );

            return $locked->fresh();
        });
    }

    /**
     * Executor atomically claims & starts a QUEUED ticket (prevents two executors claiming simultaneously).
     *
     * @param  array<string, mixed>  $actor
     */
    public static function startExecution(Ticket $ticket, ?string $note, array $actor): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if (! in_array($canonical, ['executor', 'approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Hanya Petugas Lapangan yang dapat mengklaim dan memulai tugas.');
        }

        if ($canonical === 'executor' && ! UlinAuthService::canAccessTicketUnit($actor, $ticket->assigned_unit_id ? (int) $ticket->assigned_unit_id : null, 'petugas')) {
            throw new AccessDeniedHttpException('Petugas hanya dapat mengambil tugas milik unit kerjanya.');
        }

        return DB::transaction(function () use ($ticket, $note, $actor): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if ($locked->status !== 'QUEUED') {
                throw ValidationException::withMessages([
                    'status' => 'Tiket harus berstatus Siap Dikerjakan (QUEUED) sebelum dapat diklaim.',
                ]);
            }

            if ($locked->assigned_executor_id !== null && (int) $locked->assigned_executor_id !== (int) $actor['id']) {
                $assigneeName = $locked->assignedExecutor?->name ?? 'petugas lain';
                throw ValidationException::withMessages([
                    'status' => "Tiket ini sudah ditugaskan atau diambil oleh {$assigneeName}.",
                ]);
            }

            $locked->update([
                'status' => TicketStatus::InProgress->value,
                'sub_status' => TicketSubStatus::InExecution->value,
                'assigned_executor_id' => (int) $actor['id'],
                'started_at' => $locked->started_at ?? now(),
            ]);

            $cleanNote = trim((string) $note) ?: "Diambil dan mulai dikerjakan oleh {$actor['name']}.";
            self::logTicket($locked, (int) $actor['id'], $actor['role'], 'QUEUED', 'IN_PROGRESS', 'START_EXECUTION', $cleanNote);
            AuditService::record($locked->ticket_code, 'Mulai Pelaksanaan', $cleanNote, 'pelaksanaan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['status' => 'QUEUED'], ['status' => 'IN_PROGRESS']);

            NotificationService::sendPersonal(
                $locked->requester_id,
                'STATUS_CHANGED',
                "{$locked->ticket_code} sedang dikerjakan",
                "Petugas {$actor['name']} telah memulai pelaksanaan permohonan Anda.",
                $locked->id,
                $locked->incident_id,
                'MEDIUM',
                route('panel.pelacakan.detail', $locked->ticket_code)
            );

            return $locked->fresh();
        });
    }

    /**
     * Executor posts progress update or reports a blocker during execution.
     *
     * @param  array<string, mixed>  $actor
     */
    public static function updateExecutionProgress(Ticket $ticket, string $mode, string $note, array $actor): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if (! in_array($canonical, ['executor', 'approver_l1', 'approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Anda tidak berwenang memperbarui progres pelaksanaan.');
        }

        $cleanNote = trim($note);
        if ($cleanNote === '') {
            throw ValidationException::withMessages(['note' => 'Catatan progres atau hambatan wajib diisi.']);
        }

        return DB::transaction(function () use ($ticket, $mode, $cleanNote, $actor): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            if ($locked->status !== 'IN_PROGRESS') {
                throw ValidationException::withMessages(['status' => 'Progres hanya dapat ditambahkan saat tiket sedang dikerjakan.']);
            }

            $isBlocker = $mode === 'BLOCKER';
            $locked->update([
                'is_blocked' => $isBlocker,
                'blocked_reason' => $isBlocker ? $cleanNote : $locked->blocked_reason,
                'execution_progress' => $isBlocker ? $locked->execution_progress : $cleanNote,
            ]);

            $action = $isBlocker ? 'REPORT_BLOCKER' : 'PROGRESS_UPDATE';
            self::logTicket($locked, (int) $actor['id'], $actor['role'], 'IN_PROGRESS', 'IN_PROGRESS', $action, $cleanNote);
            AuditService::record($locked->ticket_code, $isBlocker ? 'Laporan Hambatan' : 'Pembaruan Progres', $cleanNote, 'pelaksanaan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id);

            if ($isBlocker) {
                NotificationService::sendToRole('kepala_unit', 'EXECUTION_BLOCKER', "Kendala Pelaksanaan: {$locked->ticket_code}", $cleanNote, $locked->id, $locked->incident_id, $locked->assigned_unit_id, 'HIGH', route('panel.tindak-lanjut', ['kode' => $locked->ticket_code]));
            }

            return $locked->fresh();
        });
    }

    /**
     * Request unit reassignment (must be approved by Kepala Unit / Operator Posko).
     *
     * @param  array<string, mixed>  $actor
     */
    public static function requestReassignment(Ticket $ticket, int $targetUnitId, string $reason, array $actor): Ticket
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pengalihan tugas wajib diisi.']);
        }

        return DB::transaction(function () use ($ticket, $targetUnitId, $cleanReason, $actor): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            if (! in_array($locked->status, ['QUEUED', 'IN_PROGRESS'], true)) {
                throw ValidationException::withMessages(['status' => 'Pengalihan hanya dapat diajukan pada tiket aktif unit.']);
            }

            $targetUnit = Unit::query()->findOrFail($targetUnitId);
            $locked->update([
                'reassignment_requested_to_unit_id' => $targetUnit->id,
                'reassignment_reason' => $cleanReason,
                'reassignment_status' => 'PENDING',
            ]);

            self::logTicket($locked, (int) $actor['id'], $actor['role'], $locked->status, $locked->status, 'REQUEST_REASSIGNMENT', "Mengajukan pengalihan ke {$targetUnit->name}: {$cleanReason}", null, null, $cleanReason);
            AuditService::record($locked->ticket_code, 'Permintaan Pengalihan Unit', "Diajukan pengalihan ke {$targetUnit->name}: {$cleanReason}", 'penugasan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id);

            NotificationService::sendToRole('verifikator', 'REASSIGNMENT_REQUEST', "Pengajuan Pengalihan Unit: {$locked->ticket_code}", "Dari {$locked->assignedUnit?->name} ke {$targetUnit->name}: {$cleanReason}", $locked->id, $locked->incident_id, null, 'HIGH', route('panel.verifikasi-triase', ['kode' => $locked->ticket_code]));

            return $locked->fresh();
        });
    }

    /**
     * Operator Posko / Kepala Unit / Pimpinan approves or rejects unit reassignment request.
     *
     * @param  array<string, mixed>  $actor
     */
    public static function decideReassignment(Ticket $ticket, bool $approve, ?string $note, array $actor): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if (! in_array($canonical, ['dispatcher', 'approver_l1', 'approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Anda tidak berwenang menyetujui pengalihan tugas.');
        }

        return DB::transaction(function () use ($ticket, $approve, $note, $actor): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            if ($locked->reassignment_status !== 'PENDING' || ! $locked->reassignment_requested_to_unit_id) {
                throw ValidationException::withMessages(['status' => 'Tidak ada pengajuan pengalihan unit yang menunggu persetujuan.']);
            }

            $oldUnit = $locked->assigned_unit_id;
            $targetUnitId = $locked->reassignment_requested_to_unit_id;
            $targetUnitName = Unit::query()->find($targetUnitId)?->name ?? '-';

            if ($approve) {
                $locked->update([
                    'assigned_unit_id' => $targetUnitId,
                    'assigned_executor_id' => null,
                    'status' => TicketStatus::Queued->value,
                    'sub_status' => TicketSubStatus::WaitingAssignment->value,
                    'reassignment_status' => 'APPROVED',
                    'is_blocked' => false,
                ]);
                $msg = "Pengalihan ke {$targetUnitName} disetujui. ".($note ?: '');
            } else {
                $locked->update([
                    'reassignment_status' => 'REJECTED',
                ]);
                $msg = "Pengalihan ke {$targetUnitName} ditolak. ".($note ?: '');
            }

            self::logTicket($locked, (int) $actor['id'], $actor['role'], $locked->status, $locked->status, $approve ? 'APPROVE_REASSIGNMENT' : 'REJECT_REASSIGNMENT', trim($msg), ['assigned_unit_id' => $oldUnit], ['assigned_unit_id' => $locked->assigned_unit_id], $note);
            AuditService::record($locked->ticket_code, $approve ? 'Pengalihan Unit Disetujui' : 'Pengalihan Unit Ditolak', trim($msg), 'penugasan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id);

            return $locked->fresh();
        });
    }

    /**
     * Executor submits completion proof(s) -> VERIFICATION.
     * Enforces: must start execution (IN_PROGRESS) first, and proof + realization notes are mandatory!
     *
     * @param  array<int, array{path: string, original_name: ?string, file_type: string}>  $files
     * @param  array<string, mixed>  $actor
     */
    public static function resolveWithEvidences(Ticket $ticket, array $files, ?string $notes, array $actor, ?string $realizationAt = null): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if (! in_array($canonical, ['executor', 'approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Hanya Petugas Lapangan yang dapat mengirim hasil penyelesaian.');
        }

        $cleanNotes = trim((string) $notes);
        if ($files === [] || $cleanNotes === '') {
            throw ValidationException::withMessages([
                'proof_file' => 'Bukti penyelesaian (JPG/PNG/WEBP/PDF) dan catatan realisasi wajib dilampirkan sebelum mengirim ke tahap konfirmasi.',
            ]);
        }

        return DB::transaction(function () use ($ticket, $files, $cleanNotes, $actor, $realizationAt): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if ($locked->status !== 'IN_PROGRESS') {
                throw ValidationException::withMessages([
                    'status' => 'Petugas wajib memulai pekerjaan (Sedang Dikerjakan) sebelum mengunggah bukti hasil.',
                ]);
            }

            $nextVersion = ((int) ($locked->evidences()->max('version') ?? 0)) + 1;
            $realizedTime = $realizationAt ? Carbon::parse($realizationAt) : now();

            foreach ($files as $f) {
                TicketEvidence::query()->create([
                    'ticket_id' => $locked->id,
                    'uploaded_by' => (int) $actor['id'],
                    'file_path' => $f['path'],
                    'original_name' => $f['original_name'] ?? basename($f['path']),
                    'file_type' => $f['file_type'] ?: 'file',
                    'version' => $nextVersion,
                    'notes' => $cleanNotes,
                    'realization_at' => $realizedTime,
                ]);
            }

            $now = now();
            $isBreached = $locked->sla_due_at ? $now->greaterThan($locked->sla_due_at) : false;

            $locked->update([
                'status' => TicketStatus::Verification->value,
                'sub_status' => TicketSubStatus::WaitingConfirmation->value,
                'assigned_executor_id' => $locked->assigned_executor_id ?: (int) $actor['id'],
                'resolved_at' => $now,
                'is_sla_breached' => $isBreached,
                'is_blocked' => false,
                'reminder_before_autoclose_sent_at' => null,
            ]);

            self::logTicket($locked, (int) $actor['id'], $actor['role'], 'IN_PROGRESS', 'VERIFICATION', 'RESOLVE', "Bukti v{$nextVersion} diunggah: {$cleanNotes}");
            AuditService::record($locked->ticket_code, 'Bukti Penyelesaian Diunggah', "Bukti v{$nextVersion} diunggah oleh {$actor['name']}: {$cleanNotes}", 'bukti', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['status' => 'IN_PROGRESS'], ['status' => 'VERIFICATION']);

            NotificationService::sendPersonal(
                $locked->requester_id,
                'PROOF_UPLOADED',
                "{$locked->ticket_code} menunggu konfirmasi Anda",
                'Bukti penyelesaian telah diunggah. Silakan Konfirmasi Selesai atau ajukan Belum Sesuai.',
                $locked->id,
                $locked->incident_id,
                'HIGH',
                route('panel.pelacakan.detail', $locked->ticket_code)
            );

            return $locked->fresh();
        });
    }

    /**
     * Requester confirms completion (CLOSED) or disputes back to IN_PROGRESS (mandatory reason).
     *
     * @param  array<string, mixed>  $actor
     */
    public static function requesterConfirmOrReopen(Ticket $ticket, string $action, ?string $note, array $actor): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if ((int) $ticket->requester_id !== (int) $actor['id'] && ! in_array($canonical, ['approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Hanya pemohon pemilik tiket yang dapat mengonfirmasi atau menyanggah hasil.');
        }

        $action = strtoupper(trim($action));
        $cleanNote = trim((string) $note);

        return DB::transaction(function () use ($ticket, $action, $cleanNote, $actor): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if ($locked->status !== 'VERIFICATION') {
                throw ValidationException::withMessages([
                    'status' => 'Konfirmasi atau sanggahan hanya dapat dilakukan pada tiket berstatus Menunggu Konfirmasi.',
                ]);
            }

            if ($action === 'CONFIRM_CLOSE') {
                $locked->update([
                    'status' => TicketStatus::Closed->value,
                    'sub_status' => null,
                    'closed_at' => now(),
                    'confirmation_type' => 'USER_CONFIRMED',
                ]);
                $msg = $cleanNote ?: 'Pemohon mengonfirmasi penyelesaian sudah sesuai.';
                self::logTicket($locked, (int) $actor['id'], $actor['role'], 'VERIFICATION', 'CLOSED', 'CONFIRM_CLOSE', $msg);
                AuditService::record($locked->ticket_code, 'Konfirmasi Selesai oleh Pemohon', $msg, 'konfirmasi', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['status' => 'VERIFICATION'], ['status' => 'CLOSED', 'confirmation_type' => 'USER_CONFIRMED']);

                if ($locked->assigned_executor_id) {
                    NotificationService::sendPersonal($locked->assigned_executor_id, 'STATUS_CHANGED', "{$locked->ticket_code} Dikonfirmasi Selesai", $msg, $locked->id, $locked->incident_id, 'MEDIUM', route('panel.pelacakan.detail', $locked->ticket_code));
                }

                return $locked->fresh();
            }

            if ($action === 'REQUEST_REOPEN') {
                if ($cleanNote === '') {
                    throw ValidationException::withMessages([
                        'note' => 'Alasan sanggahan wajib diisi saat mengembalikan tiket untuk perbaikan.',
                    ]);
                }

                $locked->update([
                    'status' => TicketStatus::InProgress->value,
                    'sub_status' => TicketSubStatus::ReturnedForFix->value,
                    'reopened_count' => ((int) $locked->reopened_count) + 1,
                    'closed_at' => null,
                    'confirmation_type' => null,
                    'reminder_before_autoclose_sent_at' => null,
                ]);
                self::logTicket($locked, (int) $actor['id'], $actor['role'], 'VERIFICATION', 'IN_PROGRESS', 'REOPEN', $cleanNote, null, null, $cleanNote);
                AuditService::record($locked->ticket_code, 'Sanggahan & Pengembalian Hasil', $cleanNote, 'sanggahan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['status' => 'VERIFICATION'], ['status' => 'IN_PROGRESS'], $cleanNote);

                NotificationService::sendToRole('petugas', 'EXECUTOR_QUEUE', "{$locked->ticket_code} disanggah pemohon (Perlu Perbaikan)", $cleanNote, $locked->id, $locked->incident_id, $locked->assigned_unit_id, 'HIGH', route('panel.tindak-lanjut', ['kode' => $locked->ticket_code]));

                return $locked->fresh();
            }

            throw ValidationException::withMessages(['action' => 'Aksi tidak dikenali.']);
        });
    }

    /**
     * Reopen a CLOSED ticket (requires explicit reason & authorized role).
     *
     * @param  array<string, mixed>  $actor
     */
    public static function reopenClosedTicket(Ticket $ticket, string $reason, array $actor): Ticket
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages(['note' => 'Alasan pembukaan kembali tiket wajib diisi.']);
        }

        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if ((int) $ticket->requester_id !== (int) $actor['id'] && ! in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Anda tidak berhak membuka kembali tiket ini.');
        }

        return DB::transaction(function () use ($ticket, $cleanReason, $actor): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            if ($locked->status !== 'CLOSED') {
                throw ValidationException::withMessages(['status' => 'Hanya tiket berstatus Selesai yang dapat dibuka kembali.']);
            }

            $locked->update([
                'status' => TicketStatus::InProgress->value,
                'sub_status' => TicketSubStatus::ReturnedForFix->value,
                'reopened_count' => ((int) $locked->reopened_count) + 1,
                'closed_at' => null,
                'confirmation_type' => null,
            ]);

            self::logTicket($locked, (int) $actor['id'], $actor['role'], 'CLOSED', 'IN_PROGRESS', 'REOPEN_CLOSED', $cleanReason, null, null, $cleanReason);
            AuditService::record($locked->ticket_code, 'Tiket Dibuka Kembali', $cleanReason, 'sanggahan', (int) $actor['id'], $actor['name'], $actor['role'], 'ticket', $locked->id, ['status' => 'CLOSED'], ['status' => 'IN_PROGRESS'], $cleanReason);

            NotificationService::sendToRole('petugas', 'EXECUTOR_QUEUE', "{$locked->ticket_code} dibuka kembali", $cleanReason, $locked->id, $locked->incident_id, $locked->assigned_unit_id, 'HIGH', route('panel.tindak-lanjut', ['kode' => $locked->ticket_code]));

            return $locked->fresh();
        });
    }

    private static function initializeApprovalRecords(Ticket $ticket, ?ApprovalMatrix $matrix, int $round): void
    {
        $requireL1 = $matrix ? $matrix->require_l1 : true;
        $requireL2 = $matrix ? $matrix->require_l2 : false;

        if ($requireL1) {
            TicketApproval::query()->firstOrCreate(
                ['ticket_id' => $ticket->id, 'level' => 1, 'round' => $round],
                ['decision' => 'PENDING', 'unit_id' => $ticket->assigned_unit_id]
            );
        }

        if ($requireL2) {
            TicketApproval::query()->firstOrCreate(
                ['ticket_id' => $ticket->id, 'level' => 2, 'round' => $round],
                ['decision' => 'PENDING', 'unit_id' => $ticket->assigned_unit_id]
            );
        }
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function logTicket(
        Ticket $ticket,
        ?int $actorId,
        ?string $actorRole,
        ?string $fromStatus,
        string $toStatus,
        string $action,
        ?string $note,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
    ): void {
        TicketLog::query()->create([
            'ticket_id' => $ticket->id,
            'actor_id' => $actorId,
            'actor_role' => $actorRole,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'action' => $action,
            'note' => $note,
            'before_values' => $before,
            'after_values' => $after,
            'reason' => $reason,
        ]);
    }
}
