<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\SlaService;
use App\Services\TicketWorkflowService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PelacakanController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $canonical = UlinAuthService::canonicalRole($user['role_key']);

        $q = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Ticket::query()
            ->with(['incident', 'incidentReport', 'serviceCategory', 'assignedUnit', 'requester', 'assignedExecutor'])
            ->orderByDesc('id');

        if ($canonical === 'requester') {
            $query->where('requester_id', (int) $user['id']);
        } elseif (in_array($canonical, ['approver_l1', 'executor'], true)) {
            $unitId = (int) ($user['unit_id'] ?? 0);
            $query->where(function ($sub) use ($user, $unitId): void {
                $sub->where('requester_id', (int) $user['id']);
                if ($unitId > 0) {
                    $sub->orWhere('assigned_unit_id', $unitId);
                }
            });
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('ticket_code', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%");
            });
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $tickets = $query->get();

        return view('panel.pelacakan', [
            'query' => $q,
            'statusFilter' => $statusFilter,
            'tickets' => $tickets,
            'user' => $user,
            'isPimpinan' => UlinAuthService::isAdmin($user),
        ]);
    }

    public function show(string $code): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $normalizedCode = strtoupper(trim($code));
        $aliasMap = [
            'UL-0151' => 'ULIN-2026-0001',
            'RG-0151' => 'ULIN-2026-0001',
            'UL-0150' => 'ULIN-2026-0002',
            'UL-0149' => 'ULIN-2026-0003',
        ];
        $normalizedCode = $aliasMap[$normalizedCode] ?? $normalizedCode;

        $ticket = Ticket::query()
            ->with([
                'incident',
                'incidentReport.verifier',
                'serviceCategory',
                'assignedUnit',
                'requester',
                'assignedExecutor',
                'approvals.approver',
                'evidences.uploader',
                'logs.actor',
            ])
            ->where('ticket_code', $normalizedCode)
            ->firstOrFail();

        Gate::authorize('view', $ticket);

        return view('panel.pelacakan-detail', [
            'ticket' => $ticket,
            'sla' => SlaService::evaluate($ticket, true),
            'user' => $user,
        ]);
    }

    public function confirmOrReopen(Request $request, string $code): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();

        $validated = $request->validate([
            'action' => ['required', 'in:CONFIRM_CLOSE,REQUEST_REOPEN,REOPEN_CLOSED'],
            'note' => ['required_if:action,REQUEST_REOPEN,REOPEN_CLOSED', 'nullable', 'string', 'max:800'],
        ], [
            'action.required' => 'Pilih tindakan konfirmasi terlebih dahulu.',
            'note.required_if' => 'Alasan wajib diisi saat menyatakan hasil belum sesuai atau membuka kembali tiket.',
        ]);

        if ($validated['action'] === 'REOPEN_CLOSED') {
            $updated = TicketWorkflowService::reopenClosedTicket($ticket, (string) ($validated['note'] ?? ''), $user);

            return redirect()->route('panel.pelacakan.detail', $updated->ticket_code)
                ->with('status', "Tiket {$updated->ticket_code} dibuka kembali dengan alasan tercatat.");
        }

        $updated = TicketWorkflowService::requesterConfirmOrReopen(
            $ticket,
            $validated['action'],
            $validated['note'] ?? null,
            $user
        );

        return redirect()->route('panel.pelacakan.detail', $updated->ticket_code)
            ->with('status', $updated->status === 'CLOSED'
                ? "Tiket {$updated->ticket_code} telah dikonfirmasi selesai."
                : "Tiket {$updated->ticket_code} dikembalikan ke petugas untuk perbaikan.");
    }

    public function comment(Request $request, string $code): RedirectResponse
    {
        $user = UlinAuthService::activeUser();
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();
        Gate::authorize('view', $ticket);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:800'],
        ], [
            'message.required' => 'Pesan komunikasi wajib diisi sebelum dikirim.',
        ]);

        TicketLog::query()->create([
            'ticket_id' => $ticket->id,
            'actor_id' => (int) $user['id'],
            'actor_role' => $user['role'],
            'from_status' => $ticket->status,
            'to_status' => $ticket->status,
            'action' => 'COMMUNICATION',
            'note' => trim($validated['message']),
        ]);

        AuditService::record(
            $ticket->ticket_code,
            'Pesan Komunikasi',
            trim($validated['message']),
            'komunikasi',
            (int) $user['id'],
            $user['name'],
            $user['role'],
            'ticket',
            $ticket->id
        );

        if ((int) $ticket->requester_id !== (int) $user['id']) {
            NotificationService::sendPersonal(
                $ticket->requester_id,
                'COMMUNICATION',
                "Pesan Baru pada {$ticket->ticket_code}",
                "{$user['name']}: ".trim($validated['message']),
                $ticket->id,
                $ticket->incident_id,
                'MEDIUM',
                route('panel.pelacakan.detail', $ticket->ticket_code)
            );
        }

        return redirect()->route('panel.pelacakan.detail', $ticket->ticket_code)
            ->with('status', 'Pesan komunikasi telah dicatat pada tiket.');
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat mengubah data tiket secara langsung.');
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();
        $user = UlinAuthService::activeUser();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'location' => ['required', 'string', 'max:200'],
            'urgency_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
        ], [
            'title.required' => 'Judul tiket wajib diisi.',
            'location.required' => 'Lokasi kejadian wajib diisi.',
            'urgency_level.required' => 'Tingkat urgensi wajib dipilih.',
        ]);

        $before = $ticket->only(['title', 'location', 'urgency_level']);
        $ticket->update($validated);

        AuditService::record(
            $ticket->ticket_code,
            'Pembaruan Data Tiket (Admin)',
            "Admin memperbarui data tiket {$ticket->ticket_code}.",
            'administrasi',
            (int) $user['id'],
            $user['name'],
            $user['role'],
            'ticket',
            $ticket->id,
            $before,
            $validated
        );

        return redirect()->route('panel.pelacakan')
            ->with('status', "Tiket {$ticket->ticket_code} berhasil diperbarui.");
    }

    public function destroy(string $code): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat menghapus tiket.');
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();
        $user = UlinAuthService::activeUser();
        $ticketCode = $ticket->ticket_code;

        AuditService::record(
            $ticketCode,
            'Penghapusan Tiket (Admin)',
            "Tiket {$ticketCode} ({$ticket->title}) dihapus oleh Admin Sistem.",
            'administrasi',
            (int) $user['id'],
            $user['name'],
            $user['role'],
            'ticket',
            $ticket->id
        );

        $ticket->delete();

        return redirect()->route('panel.pelacakan')
            ->with('status', "Tiket {$ticketCode} berhasil dihapus.");
    }
}
