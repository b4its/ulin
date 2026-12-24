<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketDraft;
use App\Services\FileStorageService;
use App\Services\TicketWorkflowService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\JsonResponse;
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
            ->where('status', 'ACTIVE')
            ->orderByDesc('id')
            ->get();

        $categories = ServiceCategory::query()->with('defaultUnit')->where('is_active', true)->orderBy('id')->get();

        $revisions = Ticket::query()
            ->with(['incident', 'incidentReport', 'serviceCategory', 'assignedUnit'])
            ->where('requester_id', (int) $user['id'])
            ->where('needs_revision', true)
            ->orderByDesc('updated_at')
            ->get();

        $editTicket = null;
        if ($editCode = $request->query('edit')) {
            $editTicket = Ticket::query()
                ->with(['incidentReport', 'incident'])
                ->where('ticket_code', strtoupper(trim((string) $editCode)))
                ->where('requester_id', (int) $user['id'])
                ->where('needs_revision', true)
                ->first();
        }

        $draft = TicketDraft::query()
            ->where('user_id', (int) $user['id'])
            ->latest('updated_at')
            ->first();

        return view('panel.pengajuan', [
            'activeIncidents' => $activeIncidents,
            'categories' => $categories,
            'revisions' => $revisions,
            'editTicket' => $editTicket,
            'draft' => $draft,
        ]);
    }

    public function saveDraft(Request $request): JsonResponse
    {
        $user = UlinAuthService::activeUser();
        $validated = $request->validate([
            'step' => ['required', 'integer', 'min:1', 'max:3'],
            'payload' => ['required', 'array'],
        ]);

        $draft = TicketDraft::query()->updateOrCreate(
            ['user_id' => (int) $user['id']],
            [
                'step' => (int) $validated['step'],
                'payload' => $validated['payload'],
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Draf pengajuan tersimpan otomatis.',
            'updated_at' => $draft->updated_at?->format('H:i:s'),
        ]);
    }

    public function clearDraft(): RedirectResponse
    {
        $user = UlinAuthService::activeUser();
        TicketDraft::query()->where('user_id', (int) $user['id'])->delete();

        return redirect()->route('panel.pengajuan')
            ->with('status', 'Draf pengajuan berhasil dibersihkan.');
    }

    public function store(Request $request): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $defaultIncident = Incident::query()->where('status', 'ACTIVE')->first();
        $defaultCategory = ServiceCategory::query()->where('is_active', true)->first();

        $isNewReport = $request->input('incident_mode') === 'new' || $request->filled('new_incident_title');

        if (! $isNewReport && ! $request->filled('incident_id') && $defaultIncident) {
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

        $rules = [
            'incident_mode' => ['nullable', 'in:existing,new'],
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'urgency_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'title' => ['required', 'string', 'max:200'],
            'location' => ['required', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'quantity' => ['nullable', 'string', 'max:64'],
            'unit_measure' => ['nullable', 'string', 'max:64'],
            'needed_at' => ['nullable', 'date'],
            'dynamic_fields' => ['nullable', 'array'],
            'supporting_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'report_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'needs_triage' => ['nullable', 'boolean'],
            'location_confirmed' => ['nullable', 'boolean'],
        ];

        if ($isNewReport) {
            $rules['new_incident_title'] = ['required', 'string', 'max:200'];
            $rules['new_incident_type'] = ['nullable', 'string', 'max:64'];
            $rules['new_incident_occurred_at'] = ['nullable', 'date'];
            $rules['new_incident_description'] = ['nullable', 'string', 'max:1500'];
            $rules['new_incident_location'] = ['nullable', 'string', 'max:255'];
            $rules['impact_scope'] = ['nullable', 'string', 'max:120'];
            $rules['estimated_affected_count'] = ['nullable', 'integer', 'min:1', 'max:100000'];
        } else {
            $rules['incident_id'] = ['required', 'exists:incidents,id'];
        }

        $validated = $request->validate($rules, [
            'supporting_attachment.mimes' => 'Format file yang diperbolehkan hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
            'report_attachment.mimes' => 'Format bukti kejadian hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
        ]);

        if ($request->hasFile('supporting_attachment')) {
            $stored = FileStorageService::storePrivate($request->file('supporting_attachment'), 'attachments');
            $validated['supporting_attachment'] = $stored['path'];
            $validated['supporting_original_name'] = $stored['original_name'];
        }

        if ($request->hasFile('report_attachment')) {
            $storedReport = FileStorageService::storePrivate($request->file('report_attachment'), 'reports');
            $validated['report_attachment'] = $storedReport['path'];
            $validated['report_attachment_name'] = $storedReport['original_name'];
        }

        if ($isNewReport) {
            $validated['incident_mode'] = 'new';
        }

        $ticket = TicketWorkflowService::createTicket($validated, $user);

        $flashMsg = $isNewReport
            ? "Permohonan {$ticket->ticket_code} dan laporan kejadian baru berhasil dikirim untuk verifikasi Operator Posko."
            : "Permohonan {$ticket->ticket_code} berhasil dikirim & di-route ke {$ticket->assignedUnit?->name}.";

        return redirect()->route('panel.pelacakan.detail', $ticket->ticket_code)
            ->with('status', $flashMsg)
            ->with('submitted_ticket_code', $ticket->ticket_code);
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();

        if ((int) $ticket->requester_id !== (int) $user['id']) {
            abort(403, 'Anda tidak berhak mengubah tiket milik pemohon lain.');
        }

        $validated = $request->validate([
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'urgency_level' => ['required', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'title' => ['required', 'string', 'max:200'],
            'location' => ['required', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'quantity' => ['nullable', 'string', 'max:64'],
            'unit_measure' => ['nullable', 'string', 'max:64'],
            'needed_at' => ['nullable', 'date'],
            'dynamic_fields' => ['nullable', 'array'],
            'supporting_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'supporting_attachment.mimes' => 'Format file yang diperbolehkan hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
        ]);

        if ($request->hasFile('supporting_attachment')) {
            $stored = FileStorageService::storePrivate($request->file('supporting_attachment'), 'attachments');
            $validated['supporting_attachment'] = $stored['path'];
            $validated['supporting_original_name'] = $stored['original_name'];
        }

        $updated = TicketWorkflowService::resubmitRevision($ticket, $validated, $user);

        return redirect()->route('panel.pelacakan.detail', $updated->ticket_code)
            ->with('status', "Perbaikan {$updated->ticket_code} berhasil dikirim ulang pada Tahap L{$updated->approval_step}.");
    }
}
