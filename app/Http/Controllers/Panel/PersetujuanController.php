<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\SlaService;
use App\Services\TicketWorkflowService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersetujuanController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $canonical = UlinAuthService::canonicalRole($user['role_key']);

        $query = Ticket::query()->with(['incident', 'serviceCategory', 'assignedUnit', 'requester', 'approvals', 'assignedExecutor']);

        if ($canonical === 'dispatcher') {
            $query->whereIn('status', ['OPEN', 'IN_APPROVAL']);
        } elseif ($canonical === 'approver_l1') {
            // Strict unit isolation per unit PIC; coordinator fallback for unassigned units without a dedicated Kepala Unit
            $unitIds = UlinAuthService::accessibleUnitIds($user, 'kepala_unit');
            $query->whereIn('assigned_unit_id', $unitIds !== [] ? $unitIds : [0])
                ->where(function ($sub): void {
                    $sub->where(function ($q): void {
                        $q->where('status', 'IN_APPROVAL')->where('approval_step', 1);
                    })->orWhere('status', 'QUEUED');
                });
        } elseif (in_array($canonical, ['approver_l2', 'super_admin'], true)) {
            $query->where(function ($sub): void {
                $sub->where(function ($q): void {
                    $q->where('status', 'IN_APPROVAL')->where('approval_step', 2);
                })->orWhere('is_escalated', true)->orWhereIn('status', ['OPEN', 'IN_APPROVAL']);
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        $all = $query->get();
        foreach ($all as $t) {
            SlaService::evaluate($t, true);
        }

        $queue = UlinPrdService::sortPriorityQueue($all->fresh(['incident', 'serviceCategory', 'assignedUnit', 'requester', 'approvals', 'assignedExecutor']));
        $selectedCode = strtoupper(trim((string) $request->query('kode', '')));
        $selected = $selectedCode !== ''
            ? ($queue->firstWhere('ticket_code', $selectedCode) ?? $queue->first())
            : $queue->first();

        $unitExecutors = User::query()
            ->where('role_key', 'petugas')
            ->where('is_active', true)
            ->when($canonical === 'approver_l1', function ($q) use ($user): void {
                $unitIds = UlinAuthService::accessibleUnitIds($user, 'petugas');
                $q->whereIn('unit_id', $unitIds !== [] ? $unitIds : [0]);
            })
            ->orderBy('name')
            ->get();

        return view('panel.persetujuan', [
            'queue' => $queue,
            'selected' => $selected,
            'units' => Unit::query()->where('is_active', true)->orderBy('id')->get(),
            'unitExecutors' => $unitExecutors,
            'user' => $user,
            'canonicalRole' => $canonical,
        ]);
    }

    public function triage(Request $request): RedirectResponse|JsonResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'triage_action' => ['nullable', 'in:APPROVE_TRIAGE,REQUEST_REVISION,ACCEPT_SARI,REJECT_SARI'],
            'sari_decision' => ['nullable', 'in:ACCEPT,REJECT'],
            'urgency_level' => ['nullable', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'assigned_unit_id' => ['required', 'exists:units,id'],
            'note' => ['required_if:triage_action,REQUEST_REVISION', 'nullable', 'string', 'max:500'],
        ], [
            'ticket_code.required' => 'Kode tiket wajib ditentukan.',
            'assigned_unit_id.required' => 'Unit kerja tujuan wajib dipilih.',
            'note.required_if' => 'Catatan revisi wajib diisi saat mengembalikan permohonan.',
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();

        if (($validated['triage_action'] ?? 'APPROVE_TRIAGE') === 'REQUEST_REVISION') {
            $updated = TicketWorkflowService::decideApproval($ticket, 'REQUEST_REVISION', $validated['note'] ?? '', $user);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "Tiket {$updated->ticket_code} dikembalikan ke Pemohon untuk revisi.",
                    'ticket_code' => $updated->ticket_code,
                    'status' => $updated->status,
                ]);
            }

            return redirect()->route('panel.persetujuan', ['kode' => $updated->ticket_code])
                ->with('status', "Tiket {$updated->ticket_code} dikembalikan ke Pemohon untuk revisi.");
        }

        $triageAction = (string) ($validated['triage_action'] ?? 'APPROVE_TRIAGE');
        $sariDecision = $validated['sari_decision'] ?? match ($triageAction) {
            'ACCEPT_SARI' => 'ACCEPT',
            'REJECT_SARI' => 'REJECT',
            default => null,
        };

        $updated = TicketWorkflowService::triageTicket(
            $ticket,
            $validated['urgency_level'] ?? null,
            (int) $validated['assigned_unit_id'],
            $validated['note'] ?? null,
            $user,
            $sariDecision
        );

        $actionNote = match ($sariDecision) {
            'ACCEPT' => ' Saran AI Sari disetujui dan diterapkan otomatis.',
            'REJECT' => ' Saran AI Sari ditolak; penetapan manual Posko diterapkan.',
            default => '',
        };

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Triase {$updated->ticket_code} berhasil diteruskan ke Persetujuan Tahap 1.{$actionNote}",
                'ticket_code' => $updated->ticket_code,
                'status' => $updated->status,
                'urgency_level' => $updated->urgency_level,
                'ai_suggestion_status' => $updated->ai_suggestion_status,
            ]);
        }

        $urgencyLabel = UlinPrdService::humanUrgency((string) $updated->urgency_level);

        return redirect()->route('panel.persetujuan', ['kode' => $updated->ticket_code])
            ->with('status', "Triase {$updated->ticket_code} diperbarui (Urgensi: {$urgencyLabel}, Unit: {$updated->assignedUnit?->name}).{$actionNote}");
    }

    public function decide(Request $request): RedirectResponse|JsonResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $rawAction = strtoupper((string) $request->input('action', $request->input('decision', '')));
        $actionMap = [
            'SETUJUI' => 'APPROVE',
            'TINGKAT1' => 'APPROVE',
            'REVISI' => 'REQUEST_REVISION',
            'TOLAK' => 'REJECT',
        ];
        $request->merge(['action' => $actionMap[$rawAction] ?? $rawAction]);

        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'action' => ['required', 'in:APPROVE,REQUEST_REVISION,REJECT,ESCALATION_OVERRIDE'],
            'note' => ['required_if:action,REQUEST_REVISION,REJECT,ESCALATION_OVERRIDE', 'nullable', 'string', 'max:800'],
        ], [
            'note.required_if' => 'Catatan atau alasan wajib diisi untuk aksi permintaan revisi, penolakan, atau eskalasi.',
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();
        $updated = TicketWorkflowService::decideApproval(
            $ticket,
            $validated['action'],
            $validated['note'] ?? null,
            $user
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Keputusan {$updated->ticket_code}: ".UlinPrdService::humanStatus($updated->status, (int) $updated->approval_step, (bool) $updated->needs_revision, $updated->sub_status),
                'ticket_code' => $updated->ticket_code,
                'status' => $updated->status,
            ]);
        }

        return redirect()->route('panel.pelacakan.detail', $updated->ticket_code)
            ->with('status', "Keputusan {$updated->ticket_code} dicatat: ".UlinPrdService::humanStatus($updated->status, (int) $updated->approval_step, (bool) $updated->needs_revision, $updated->sub_status));
    }

    public function assign(Request $request): RedirectResponse
    {
        $user = UlinAuthService::activeUser();
        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'executor_id' => ['required', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:400'],
        ], [
            'executor_id.required' => 'Petugas lapangan wajib dipilih sebelum menugaskan.',
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();
        $updated = TicketWorkflowService::assignExecutor($ticket, (int) $validated['executor_id'], $validated['note'] ?? null, $user);

        return redirect()->route('panel.persetujuan', ['kode' => $updated->ticket_code])
            ->with('status', "Petugas {$updated->assignedExecutor?->name} ditugaskan untuk {$updated->ticket_code}.");
    }
}
