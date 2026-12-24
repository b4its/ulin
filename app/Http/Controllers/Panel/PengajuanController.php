<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $activeIncidents = Incident::query()
            ->whereIn('status', ['ACTIVE', 'MONITORING'])
            ->orderByRaw("CASE status WHEN 'ACTIVE' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get();
        $categories = ServiceCategory::query()->with('defaultUnit')->where('is_active', true)->orderBy('id')->get();
        $revisions = Ticket::query()
            ->with(['incident', 'serviceCategory', 'assignedUnit'])
            ->where('requester_id', (int) $user['id'])
            ->where('needs_revision', true)
            ->orderByDesc('updated_at')
            ->get();

        $editTicket = null;
        if ($editCode = $request->query('edit')) {
            $editTicket = Ticket::query()
                ->where('ticket_code', strtoupper(trim((string) $editCode)))
                ->where('requester_id', (int) $user['id'])
                ->where('needs_revision', true)
                ->first();
        }

        return view('panel.pengajuan', [
            'activeIncidents' => $activeIncidents,
            'categories' => $categories,
            'revisions' => $revisions,
            'editTicket' => $editTicket,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $defaultIncident = Incident::query()->where('status', 'ACTIVE')->first();
        $defaultCategory = ServiceCategory::query()->where('is_active', true)->first();

        if ($request->input('incident_mode') === 'new' || $request->filled('new_incident_title')) {
            $request->validate([
                'new_incident_title' => ['required', 'string', 'max:200'],
                'new_incident_type' => ['nullable', 'string', 'max:64'],
            ]);

            $createdIncident = Incident::query()->create([
                'title' => trim((string) $request->input('new_incident_title')),
                'type' => trim((string) ($request->input('new_incident_type') ?: 'Darurat Operasional')),
                'severity_level' => strtoupper((string) ($request->input('urgency_level') ?: 'HIGH')),
                'status' => 'MONITORING',
                'description' => (string) $request->input('description', 'Dilaporkan oleh pemohon.'),
                'started_at' => now(),
                'created_by' => (int) $user['id'],
            ]);

            $request->merge([
                'incident_id' => $createdIncident->id,
                'needs_triage' => '1',
            ]);
        }

        if (! $request->filled('incident_id') && $defaultIncident) {
            $request->merge(['incident_id' => $defaultIncident->id]);
        }
        if (! $request->filled('service_category_id') && $defaultCategory) {
            $request->merge(['service_category_id' => $defaultCategory->id]);
        }
        if (! $request->filled('urgency_level') && $request->filled('priority')) {
            $p = strtoupper((string) $request->input('priority'));
            $mapped = str_contains($p, 'KRITIS') ? 'CRITICAL' : (str_contains($p, 'TINGGI') ? 'HIGH' : (str_contains($p, 'RENDAH') ? 'LOW' : 'MEDIUM'));
            $request->merge(['urgency_level' => $mapped]);
        }

        $validated = $request->validate([
            'incident_id' => ['required', 'exists:incidents,id'],
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'urgency_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'title' => ['required', 'string', 'max:200'],
            'location' => ['required', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:1500'],
            'supporting_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'needs_triage' => ['nullable', 'boolean'],
        ], [
            'supporting_attachment.mimes' => 'Format file yang diperbolehkan hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
        ]);

        if ($request->hasFile('supporting_attachment')) {
            $file = $request->file('supporting_attachment');
            $filename = 'support-'.time().'-'.preg_replace('/[^A-Za-z0-9.\-_]/', '_', $file->getClientOriginalName());
            $dest = public_path('uploads/attachments');
            if (! is_dir($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $filename);
            $validated['supporting_attachment'] = 'uploads/attachments/'.$filename;
        }

        $ticket = UlinPrdService::createTicket($validated, $user);

        return redirect()->route('panel.pelacakan.detail', $ticket->ticket_code)
            ->with('status', "Permohonan {$ticket->ticket_code} berhasil dikirim & di-route ke {$ticket->assignedUnit?->name}.");
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();

        $validated = $request->validate([
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'urgency_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'title' => ['required', 'string', 'max:200'],
            'location' => ['required', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:1500'],
            'supporting_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'supporting_attachment.mimes' => 'Format file yang diperbolehkan hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
        ]);

        if ($request->hasFile('supporting_attachment')) {
            $file = $request->file('supporting_attachment');
            $filename = 'support-'.time().'-'.preg_replace('/[^A-Za-z0-9.\-_]/', '_', $file->getClientOriginalName());
            $dest = public_path('uploads/attachments');
            if (! is_dir($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $filename);
            $validated['supporting_attachment'] = 'uploads/attachments/'.$filename;
        }

        $updated = UlinPrdService::resubmitRevision($ticket, $validated, $user);

        return redirect()->route('panel.pelacakan.detail', $updated->ticket_code)
            ->with('status', "Revisi {$updated->ticket_code} dikirim ulang pada Step L{$updated->approval_step}.");
    }
}
