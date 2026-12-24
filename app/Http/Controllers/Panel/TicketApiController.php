<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\JsonResponse;

class TicketApiController extends Controller
{
    public function show(string $code): JsonResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $ticket = Ticket::query()
            ->with([
                'incident',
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

        $canonical = UlinAuthService::canonicalRole($user['role_key']);
        if ($canonical === 'requester' && (int) $ticket->requester_id !== (int) $user['id']) {
            abort(403, 'Anda tidak memiliki akses untuk melihat tiket milik pemohon lain.');
        }

        $sla = UlinPrdService::slaMeta($ticket);

        return response()->json([
            'ticket' => [
                'ticket_code' => $ticket->ticket_code,
                'title' => $ticket->title,
                'description' => $ticket->description,
                'location' => $ticket->location,
                'urgency_level' => $ticket->urgency_level,
                'urgency_label' => UlinPrdService::humanUrgency($ticket->urgency_level),
                'status' => $ticket->status,
                'status_label' => UlinPrdService::humanStatus($ticket->status, (int) $ticket->approval_step, (bool) $ticket->needs_revision),
                'approval_step' => $ticket->approval_step,
                'needs_revision' => (bool) $ticket->needs_revision,
                'revision_note' => $ticket->revision_note,
                'is_escalated' => (bool) $ticket->is_escalated,
                'incident' => $ticket->incident?->title,
                'category' => $ticket->serviceCategory?->name,
                'unit_id' => $ticket->assigned_unit_id,
                'unit_name' => $ticket->assignedUnit?->name,
                'requester_name' => $ticket->requester?->name,
                'executor_name' => $ticket->assignedExecutor?->name,
                'supporting_attachment' => $ticket->supporting_attachment ? asset($ticket->supporting_attachment) : null,
                'sla' => $sla,
                'sla_due_at' => $ticket->sla_due_at?->format('d M Y H:i'),
                'evidences' => $ticket->evidences->map(function ($e): array {
                    $path = $e->file_path === 'uploads/evidences/sample-hepa-lab.pdf'
                        ? 'samples/sample-hepa-lab.pdf'
                        : $e->file_path;

                    return [
                        'id' => $e->id,
                        'file_name' => basename($path),
                        'file_url' => asset($path),
                        'file_type' => $e->file_type,
                        'notes' => $e->notes,
                        'uploader' => $e->uploader?->name,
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
