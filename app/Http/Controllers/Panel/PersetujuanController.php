<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\Unit;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersetujuanController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $role = $user['role_key'];

        $query = Ticket::query()->with(['incident', 'serviceCategory', 'assignedUnit', 'requester', 'approvals']);

        if ($role === 'verifikator') {
            $query->whereIn('status', ['SUBMITTED', 'TRIAGE', 'PENDING_APPROVAL_L1']);
        } elseif ($role === 'kepala_unit') {
            $query->where('status', 'PENDING_APPROVAL_L1');
            if (! empty($user['unit_id'])) {
                $unitTickets = (clone $query)->where('assigned_unit_id', (int) $user['unit_id'])->get();
                if ($unitTickets->isNotEmpty()) {
                    $query->where('assigned_unit_id', (int) $user['unit_id']);
                }
            }
        } elseif ($role === 'pimpinan') {
            $query->whereIn('status', ['PENDING_APPROVAL_L2', 'PENDING_APPROVAL_L1', 'TRIAGE', 'SUBMITTED']);
        } else {
            $query->whereIn('status', ['PENDING_APPROVAL_L1', 'PENDING_APPROVAL_L2']);
        }

        $queue = UlinPrdService::sortPriorityQueue($query->get());
        $selectedCode = strtoupper(trim((string) $request->query('kode', '')));
        $selected = $selectedCode !== ''
            ? ($queue->firstWhere('ticket_code', $selectedCode) ?? Ticket::query()->with(['incident', 'serviceCategory', 'assignedUnit', 'requester', 'approvals', 'logs.actor'])->where('ticket_code', $selectedCode)->first())
            : $queue->first();

        return view('panel.persetujuan', [
            'queue' => $queue,
            'selected' => $selected,
            'units' => Unit::query()->orderBy('id')->get(),
            'user' => $user,
        ]);
    }

    public function triage(Request $request): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'urgency_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'assigned_unit_id' => ['required', 'exists:units,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();
        $updated = UlinPrdService::triageTicket(
            $ticket,
            $validated['urgency_level'],
            (int) $validated['assigned_unit_id'],
            $validated['note'] ?? null,
            $user
        );

        return redirect()->route('panel.persetujuan', ['kode' => $updated->ticket_code])
            ->with('status', "Triase {$updated->ticket_code} diperbarui (Urgensi: {$updated->urgency_level}, Unit: {$updated->assignedUnit?->name}).");
    }

    public function decide(Request $request): RedirectResponse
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
        $normalizedAction = $actionMap[$rawAction] ?? $rawAction;
        $request->merge(['action' => $normalizedAction]);

        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'action' => ['required', 'in:APPROVE,REQUEST_REVISION,REJECT'],
            'note' => ['nullable', 'string', 'max:800'],
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();
        $updated = UlinPrdService::decideApproval(
            $ticket,
            $validated['action'],
            $validated['note'] ?? null,
            $user
        );

        return redirect()->route('panel.pelacakan.detail', $updated->ticket_code)
            ->with('status', "Keputusan {$updated->ticket_code} dicatat: ".UlinPrdService::statusLabel($updated->status));
    }
}
