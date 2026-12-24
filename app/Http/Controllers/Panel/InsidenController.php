<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\User;
use App\Services\AuditService;
use App\Services\IncidentService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InsidenController extends Controller
{
    public function index(): View
    {
        UlinPrdService::ensureSeeded();

        $incidents = Incident::query()
            ->with(['pic', 'creator'])
            ->withCount([
                'tickets',
                'tickets as active_tickets_count' => fn ($q) => $q->whereNotIn('status', ['CLOSED', 'REJECTED', 'CANCELLED']),
                'tickets as critical_tickets_count' => fn ($q) => $q->where('urgency_level', 'CRITICAL')->whereNotIn('status', ['CLOSED', 'REJECTED', 'CANCELLED']),
                'tickets as closed_tickets_count' => fn ($q) => $q->where('status', 'CLOSED'),
                'reports',
            ])
            ->orderByRaw("CASE status WHEN 'ACTIVE' THEN 1 WHEN 'MONITORING' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->get();

        $pics = User::query()
            ->where('is_active', true)
            ->whereIn('role_key', ['verifikator', 'pimpinan', 'kepala_unit', 'super_admin'])
            ->orderBy('name')
            ->get();

        return view('panel.insiden', [
            'incidents' => $incidents,
            'pics' => $pics,
            'isPimpinan' => UlinAuthService::isAdmin(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'string', 'max:64'],
            'severity_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'status' => ['required', 'in:ACTIVE,MONITORING,CLOSED'],
            'description' => ['required', 'string', 'max:1000'],
            'affected_area' => ['nullable', 'string', 'max:255'],
            'pic_user_id' => ['nullable', 'exists:users,id'],
            'broadcast' => ['nullable', 'boolean'],
        ]);

        $actor = UlinAuthService::activeUser();
        $incident = IncidentService::createOfficial($validated, $actor);

        return redirect()->route('panel.insiden')
            ->with('status', "Insiden \"{$incident->title}\" berhasil dibuat ({$incident->status}).");
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $incident = Incident::query()->findOrFail($id);
        $actor = UlinAuthService::activeUser();

        $validated = $request->validate([
            'status' => ['required', 'in:ACTIVE,MONITORING,CLOSED'],
            'broadcast' => ['nullable', 'boolean'],
            'closing_reason' => ['nullable', 'string', 'max:1000'],
            'evaluation_summary' => ['nullable', 'string', 'max:1500'],
            'open_tickets_decision' => ['nullable', 'in:KEEP_RUNNING,TRANSFER_TO_MONITORING'],
        ]);

        $updated = IncidentService::updateStatus($incident, $validated['status'], $actor, $validated);

        return redirect()->route('panel.insiden')
            ->with('status', "Status insiden \"{$updated->title}\" diperbarui menjadi {$updated->status}.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang berhak mengubah data insiden.');
        UlinPrdService::ensureSeeded();
        $incident = Incident::query()->findOrFail($id);
        $actor = UlinAuthService::activeUser();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'string', 'max:64'],
            'severity_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'status' => ['required', 'in:ACTIVE,MONITORING,CLOSED'],
            'description' => ['required', 'string', 'max:1000'],
            'affected_area' => ['nullable', 'string', 'max:255'],
        ]);

        $before = $incident->only(['title', 'type', 'severity_level', 'status', 'description']);
        $incident->update([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'severity_level' => $validated['severity_level'],
            'status' => $validated['status'],
            'description' => $validated['description'],
            'affected_area' => $validated['affected_area'] ?? $incident->affected_area,
            'ended_at' => $validated['status'] === 'CLOSED' ? ($incident->ended_at ?? now()) : null,
        ]);

        AuditService::record(
            $incident->code ?: "INC-{$incident->id}",
            'Data Insiden Diperbarui',
            "Admin Sistem memperbarui data insiden \"{$incident->title}\".",
            'insiden',
            (int) $actor['id'],
            $actor['name'],
            $actor['role'],
            'incident',
            $incident->id,
            $before,
            $validated
        );

        return redirect()->route('panel.insiden')
            ->with('status', "Insiden \"{$incident->title}\" berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang berhak menghapus insiden.');
        $incident = Incident::query()->withCount('tickets')->findOrFail($id);
        if ($incident->tickets_count > 0) {
            return redirect()->route('panel.insiden')
                ->with('status', 'Insiden yang sudah memiliki tiket layanan tidak dapat dihapus.');
        }
        $title = $incident->title;
        $incident->delete();

        return redirect()->route('panel.insiden')
            ->with('status', "Insiden \"{$title}\" berhasil dihapus.");
    }
}
