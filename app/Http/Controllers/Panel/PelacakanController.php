<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PelacakanController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        UlinPrdService::autoCloseStaleResolved();
        $user = UlinAuthService::activeUser();
        $q = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Ticket::query()
            ->with(['incident', 'serviceCategory', 'assignedUnit', 'requester', 'assignedExecutor'])
            ->orderByDesc('id');

        if ($user['role_key'] === 'pemohon') {
            $query->where('requester_id', (int) $user['id']);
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
            'isPimpinan' => UlinAuthService::isPimpinan($user),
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

        if ($user['role_key'] === 'pemohon' && (int) $ticket->requester_id !== (int) $user['id']) {
            abort(403, 'Anda tidak memiliki akses untuk melihat tiket milik pemohon lain.');
        }

        return view('panel.pelacakan-detail', [
            'ticket' => $ticket,
            'sla' => UlinPrdService::slaMeta($ticket),
            'user' => $user,
        ]);
    }

    public function confirmOrReopen(Request $request, string $code): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();

        $validated = $request->validate([
            'action' => ['required', 'in:CONFIRM_CLOSE,REQUEST_REOPEN'],
            'note' => ['nullable', 'string', 'max:800'],
        ]);

        $updated = UlinPrdService::requesterConfirmOrReopen(
            $ticket,
            $validated['action'],
            $validated['note'] ?? null,
            $user
        );

        return redirect()->route('panel.pelacakan.detail', $updated->ticket_code)
            ->with('status', $updated->status === 'CLOSED'
                ? "Tiket {$updated->ticket_code} telah dikonfirmasi selesai (CLOSED)."
                : "Tiket {$updated->ticket_code} dibuka kembali dan dikembalikan ke Executor.");
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        abort_unless(UlinAuthService::isPimpinan(), 403, 'Hanya Pimpinan yang dapat mengubah data tiket secara langsung.');
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'location' => ['required', 'string', 'max:200'],
            'urgency_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
        ]);

        $ticket->update($validated);

        return redirect()->route('panel.pelacakan')
            ->with('status', "Tiket {$ticket->ticket_code} berhasil diperbarui.");
    }

    public function destroy(string $code): RedirectResponse
    {
        abort_unless(UlinAuthService::isPimpinan(), 403, 'Hanya Pimpinan yang dapat menghapus tiket.');
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();
        $ticketCode = $ticket->ticket_code;
        $ticket->delete();

        return redirect()->route('panel.pelacakan')
            ->with('status', "Tiket {$ticketCode} berhasil dihapus.");
    }
}
