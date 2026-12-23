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

        $activeIncidents = Incident::query()->where('status', 'ACTIVE')->orderByDesc('id')->get();
        $categories = ServiceCategory::query()->with('defaultUnit')->where('is_active', true)->orderBy('id')->get();
        $drafts = Ticket::query()
            ->with(['incident', 'serviceCategory', 'assignedUnit'])
            ->where('requester_id', (int) $user['id'])
            ->whereIn('status', ['DRAFT', 'NEEDS_REVISION'])
            ->orderByDesc('updated_at')
            ->get();

        $editTicket = null;
        if ($editCode = $request->query('edit')) {
            $editTicket = Ticket::query()
                ->where('ticket_code', strtoupper(trim((string) $editCode)))
                ->where('requester_id', (int) $user['id'])
                ->whereIn('status', ['DRAFT', 'NEEDS_REVISION'])
                ->first();
        }

        return view('panel.pengajuan', [
            'mode' => $request->query('mode', 'form'),
            'activeIncidents' => $activeIncidents,
            'categories' => $categories,
            'drafts' => $drafts,
            'editTicket' => $editTicket,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $isDraft = $request->input('action') === 'draft';

        $defaultIncident = Incident::query()->where('status', 'ACTIVE')->first();
        $defaultCategory = ServiceCategory::query()->where('is_active', true)->first();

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
            'location' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1500'],
            'supporting_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'needs_triage' => ['nullable', 'boolean'],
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

        $ticket = UlinPrdService::createTicket($validated, $user, $isDraft);

        if ($isDraft) {
            return redirect()->route('panel.pengajuan', ['edit' => $ticket->ticket_code])
                ->with('status', "Draf {$ticket->ticket_code} berhasil disimpan.");
        }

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
            'location' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1500'],
            'supporting_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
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

        $resubmit = $request->input('action') !== 'draft';
        $updated = UlinPrdService::updateDraftOrRevisionTicket($ticket, $validated, $user, $resubmit);

        return redirect()->route('panel.pelacakan.detail', $updated->ticket_code)
            ->with('status', $resubmit
                ? "Tiket {$updated->ticket_code} diperbarui dan dikirim ulang ke antrean persetujuan."
                : "Draf {$updated->ticket_code} berhasil diperbarui.");
    }
}
