<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\User;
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
            ->withCount('tickets')
            ->orderByRaw("CASE status WHEN 'ACTIVE' THEN 1 WHEN 'MONITORING' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->get();

        return view('panel.insiden', [
            'incidents' => $incidents,
            'isPimpinan' => UlinAuthService::isPimpinan(),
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
            'broadcast' => ['nullable', 'boolean'],
        ]);

        $actor = UlinAuthService::activeUser();
        $incident = Incident::query()->create([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'severity_level' => $validated['severity_level'],
            'status' => $validated['status'],
            'description' => $validated['description'],
            'started_at' => now(),
            'ended_at' => $validated['status'] === 'CLOSED' ? now() : null,
            'created_by' => (int) $actor['id'],
        ]);

        if ($incident->status === 'ACTIVE' && ($validated['broadcast'] ?? true)) {
            UlinPrdService::broadcastIncident($incident, User::query()->find((int) $actor['id']));
        }

        return redirect()->route('panel.insiden')
            ->with('status', "Insiden \"{$incident->title}\" berhasil dibuat ({$incident->status}).");
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $incident = Incident::query()->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'in:ACTIVE,MONITORING,CLOSED'],
            'broadcast' => ['nullable', 'boolean'],
        ]);

        $incident->update([
            'status' => $validated['status'],
            'ended_at' => $validated['status'] === 'CLOSED' ? now() : null,
        ]);

        if ($validated['status'] === 'ACTIVE' && ($validated['broadcast'] ?? false)) {
            UlinPrdService::broadcastIncident($incident);
        }

        return redirect()->route('panel.insiden')
            ->with('status', "Status insiden \"{$incident->title}\" diperbarui menjadi {$validated['status']}.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isPimpinan(), 403, 'Hanya Pimpinan yang berhak mengubah data insiden.');
        UlinPrdService::ensureSeeded();
        $incident = Incident::query()->findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'string', 'max:64'],
            'severity_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'status' => ['required', 'in:ACTIVE,MONITORING,CLOSED'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $incident->update([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'severity_level' => $validated['severity_level'],
            'status' => $validated['status'],
            'description' => $validated['description'],
            'ended_at' => $validated['status'] === 'CLOSED' ? ($incident->ended_at ?? now()) : null,
        ]);

        return redirect()->route('panel.insiden')
            ->with('status', "Insiden \"{$incident->title}\" berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isPimpinan(), 403, 'Hanya Pimpinan yang berhak menghapus insiden.');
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
