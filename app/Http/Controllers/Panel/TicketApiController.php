<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\AiDocumentReviewService;
use App\Services\FileStorageService;
use App\Services\SlaService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TicketApiController extends Controller
{
    public function show(string $code): JsonResponse
    {
        UlinPrdService::ensureSeeded();

        $ticket = Ticket::query()
            ->with([
                'incident',
                'incidentReport',
                'serviceCategory',
                'assignedUnit',
                'requester',
                'assignedExecutor',
                'approvals.approver',
                'evidences.uploader',
                'logs.actor',
            ])
            ->where('ticket_code', strtoupper(trim($code)))
            ->firstOrFail();

        Gate::authorize('view', $ticket);

        $sla = SlaService::evaluate($ticket, true);

        return response()->json([
            'ticket' => [
                'ticket_code' => $ticket->ticket_code,
                'title' => $ticket->title,
                'description' => $ticket->description,
                'location' => $ticket->location,
                'urgency_level' => $ticket->urgency_level,
                'urgency_label' => UlinPrdService::humanUrgency($ticket->urgency_level),
                'status' => $ticket->status,
                'sub_status' => $ticket->sub_status,
                'status_label' => UlinPrdService::humanStatus($ticket->status, (int) $ticket->approval_step, (bool) $ticket->needs_revision, $ticket->sub_status),
                'approval_step' => $ticket->approval_step,
                'needs_revision' => (bool) $ticket->needs_revision,
                'revision_note' => $ticket->revision_note,
                'needs_consideration' => (bool) $ticket->needs_consideration,
                'ai_review_status' => $ticket->ai_review_status,
                'ai_review_note' => $ticket->ai_review_note,
                'ai_suggested_urgency' => $ticket->ai_suggested_urgency ?: $ticket->urgency_level,
                'ai_suggested_urgency_label' => UlinPrdService::humanUrgency((string) ($ticket->ai_suggested_urgency ?: $ticket->urgency_level)),
                'ai_suggestion_status' => $ticket->ai_suggestion_status ?: 'PENDING',
                'sari_audit' => AiDocumentReviewService::auditPayloadForTicket(
                    $ticket,
                    AiDocumentReviewService::canAccessConsiderationTab(UlinAuthService::activeUser() ?? [])
                ),
                'is_escalated' => (bool) $ticket->is_escalated,
                'incident' => $ticket->incident?->title ?? ($ticket->incidentReport ? "Laporan {$ticket->incidentReport->report_code} (Menunggu Verifikasi)" : '-'),
                'incident_audit' => [
                    'code' => $ticket->incident?->code ?? ($ticket->incidentReport?->report_code ?? '-'),
                    'title' => $ticket->incident?->title ?? ($ticket->incidentReport?->title ?? '-'),
                    'type' => $ticket->incident?->type ?? ($ticket->incidentReport?->incident_type ?? '-'),
                    'status' => $ticket->incident?->status ?? ($ticket->incidentReport?->status ?? '-'),
                    'area' => $ticket->incident?->affected_area ?? ($ticket->incidentReport?->affected_location ?? '-'),
                    'verified_by' => $ticket->incidentReport?->verifier?->name ?? ($ticket->incident?->pic?->name ?? 'Operator Posko'),
                    'verified_at' => $ticket->incidentReport?->verified_at?->format('d M Y H:i') ?? ($ticket->incident?->started_at?->format('d M Y H:i') ?? '-'),
                    'notes' => $ticket->incidentReport?->verification_notes ?? ($ticket->incident?->description ?? '-'),
                ],
                'category' => $ticket->serviceCategory?->name,
                'unit_id' => $ticket->assigned_unit_id,
                'unit_name' => $ticket->assignedUnit?->name,
                'requester_name' => $ticket->requester?->name,
                'executor_name' => $ticket->assignedExecutor?->name,
                'supporting_attachment' => FileStorageService::attachmentUrl($ticket),
                'supporting_attachment_name' => $ticket->supporting_original_name ?: ($ticket->supporting_attachment ? basename($ticket->supporting_attachment) : null),
                'sla' => $sla,
                'sla_due_at' => $sla['due_formatted'] ?? '-',
                'evidences' => $ticket->evidences->map(function ($e) use ($ticket): array {
                    return [
                        'id' => $e->id,
                        'file_name' => $e->original_name ?: basename($e->file_path),
                        'file_url' => FileStorageService::evidenceUrl($e, $ticket),
                        'file_type' => $e->file_type,
                        'version' => (int) ($e->version ?? 1),
                        'notes' => $e->notes,
                        'uploader' => $e->uploader?->name ?? 'Petugas',
                        'created_at' => $e->created_at?->format('d M Y H:i'),
                    ];
                })->values()->all(),
                'logs' => $ticket->logs->map(fn ($l): array => [
                    'id' => $l->id,
                    'action' => UlinPrdService::humanAction($l->action),
                    'from_status' => $l->from_status ? UlinPrdService::statusLabel($l->from_status) : 'Baru',
                    'to_status' => UlinPrdService::statusLabel($l->to_status),
                    'from_status_raw' => $l->from_status,
                    'to_status_raw' => $l->to_status,
                    'note' => $l->note,
                    'actor' => $l->actor?->name ?? 'Sistem',
                    'created_at' => $l->created_at?->format('d M Y H:i'),
                ])->values()->all(),
            ],
        ]);
    }
}
