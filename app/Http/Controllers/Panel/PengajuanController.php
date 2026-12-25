<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketDraft;
use App\Services\AiDocumentReviewService;
use App\Services\FileStorageService;
use App\Services\IncidentVerificationService;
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
            ->with(['creator', 'reports.reporter'])
            ->where('status', 'ACTIVE')
            ->orderByDesc('id')
            ->get();

        $myIncidentReports = IncidentReport::query()
            ->with(['incident', 'verifier'])
            ->where('reporter_id', (int) $user['id'])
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

        $canViewConsideration = AiDocumentReviewService::canAccessConsiderationTab($user);
        $considerationData = $canViewConsideration
            ? AiDocumentReviewService::considerationQueueForUser($user)
            : ['items' => collect(), 'stats' => ['tickets' => 0, 'reports' => 0, 'total' => 0]];

        return view('panel.pengajuan', [
            'activeIncidents' => $activeIncidents,
            'myIncidentReports' => $myIncidentReports,
            'categories' => $categories,
            'revisions' => $revisions,
            'editTicket' => $editTicket,
            'draft' => $draft,
            'canViewConsideration' => $canViewConsideration,
            'considerationItems' => $considerationData['items'],
            'considerationStats' => $considerationData['stats'],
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

        $p = $validated['payload'];
        $catName = ! empty($p['service_category_id'])
            ? (string) (ServiceCategory::query()->whereKey((int) $p['service_category_id'])->value('name') ?? '')
            : (string) ($p['new_incident_type'] ?? 'Layanan Darurat');

        $incObj = ! empty($p['incident_id']) ? Incident::query()->find((int) $p['incident_id']) : null;

        $assessment = AiDocumentReviewService::assessTemporaryUpload([
            'incident_title' => $incObj?->title ?? (string) ($p['new_incident_title'] ?? ''),
            'incident_type' => $incObj?->type ?? (string) ($p['new_incident_type'] ?? ''),
            'title' => (string) ($p['title'] ?? ($p['new_incident_title'] ?? '')),
            'category_or_type' => $catName,
            'location' => (string) ($p['location'] ?? ($p['new_incident_location'] ?? 'Kota Samarinda')),
            'lat' => $p['lat'] ?? ($p['new_incident_lat'] ?? null),
            'lng' => $p['lng'] ?? ($p['new_incident_lng'] ?? null),
            'reason' => (string) ($p['reason'] ?? ''),
            'description' => (string) ($p['description'] ?? ($p['new_incident_description'] ?? '')),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Catatan pengajuan tersimpan sementara dan sudah diperiksa oleh Sari.',
            'updated_at' => $draft->updated_at?->format('H:i:s'),
            'sari_assessment' => [
                'has_attachment' => false,
                'content_valid' => (bool) $assessment['content_valid'],
                'needs_consideration' => (bool) $assessment['needs_consideration'],
                'suggested_urgency' => (string) $assessment['suggested_urgency'],
                'suggested_urgency_label' => (string) $assessment['suggested_urgency_label'],
                'review_note' => (string) $assessment['ai_review_note'],
                'audit_preview' => $assessment['ai_review_meta'] ?? null,
            ],
        ]);
    }

    public function clearDraft(): RedirectResponse
    {
        $user = UlinAuthService::activeUser();
        TicketDraft::query()->where('user_id', (int) $user['id'])->delete();

        return redirect()->route('panel.pengajuan')
            ->with('status', 'Catatan sementara pengajuan berhasil dihapus.');
    }

    public function store(Request $request): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $defaultIncident = Incident::query()->where('status', 'ACTIVE')->first();
        $defaultCategory = ServiceCategory::query()->where('is_active', true)->first();

        $isNewReport = $request->input('incident_mode') === 'new' || $request->filled('new_incident_title');

        // Focused "Laporkan Kejadian Baru" flow (incident-only report without service ticket fields)
        if ($isNewReport && ! $request->filled('title')) {
            $repData = $request->validate([
                'new_incident_title' => ['required', 'string', 'max:200'],
                'new_incident_type' => ['required', 'string', 'max:64'],
                'new_incident_type_custom' => ['nullable', 'string', 'max:80'],
                'new_incident_occurred_at' => ['nullable', 'date'],
                'new_incident_location' => ['required', 'string', 'max:255'],
                'new_incident_lat' => ['nullable', 'numeric', 'between:-90,90'],
                'new_incident_lng' => ['nullable', 'numeric', 'between:-180,180'],
                'impact_scope' => ['nullable', 'string', 'max:120'],
                'estimated_affected_count' => ['nullable', 'integer', 'min:1', 'max:100000'],
                'new_incident_description' => ['required', 'string', 'max:1500'],
                'report_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            ], [
                'new_incident_title.required' => 'Nama kejadian baru wajib diisi.',
                'new_incident_type.required' => 'Jenis kejadian wajib dipilih.',
                'new_incident_location.required' => 'Daerah yang terdampak / lokasi peta kejadian wajib dipilih.',
                'new_incident_description.required' => 'Deskripsi atau kronologi kejadian wajib diisi.',
                'report_attachment.mimes' => 'Format bukti kejadian hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
            ]);

            $attachmentPath = null;
            $attachmentName = null;
            if ($request->hasFile('report_attachment')) {
                $storedReport = FileStorageService::storePrivate($request->file('report_attachment'), 'reports');
                $attachmentPath = $storedReport['path'];
                $attachmentName = $storedReport['original_name'];
            }

            $report = IncidentVerificationService::createReport([
                'title' => $repData['new_incident_title'],
                'incident_type' => UlinPrdService::resolveIncidentType($repData['new_incident_type'], $repData['new_incident_type_custom'] ?? null),
                'occurred_at' => $repData['new_incident_occurred_at'] ?? now(),
                'affected_location' => $repData['new_incident_location'],
                'lat' => $repData['new_incident_lat'] ?? null,
                'lng' => $repData['new_incident_lng'] ?? null,
                'impact_scope' => $repData['impact_scope'] ?? null,
                'estimated_affected_count' => $repData['estimated_affected_count'] ?? null,
                'description' => $repData['new_incident_description'],
                'supporting_attachment' => $attachmentPath,
                'supporting_original_name' => $attachmentName,
            ], $user);

            TicketDraft::query()->where('user_id', (int) $user['id'])->delete();

            $aiSummary = $report->needs_consideration
                ? "Status AI Sari: Perlu Dipertimbangkan ({$report->ai_review_note})"
                : 'Status AI Sari: Dokumen sesuai dan siap diverifikasi Posko.';

            return redirect()->route('panel.pengajuan')
                ->with('status', "Laporan kejadian baru ({$report->report_code}) berhasil dikirim. {$aiSummary}");
        }

        if (! $isNewReport && ! $request->exists('incident_id') && $defaultIncident) {
            $request->merge(['incident_id' => $defaultIncident->id]);
        }
        if (! $request->exists('service_category_id') && $defaultCategory) {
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
            'urgency_level' => ['nullable', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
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
            $rules['new_incident_type_custom'] = ['nullable', 'string', 'max:80'];
            $rules['new_incident_occurred_at'] = ['nullable', 'date'];
            $rules['new_incident_description'] = ['nullable', 'string', 'max:1500'];
            $rules['new_incident_location'] = ['nullable', 'string', 'max:255'];
            $rules['impact_scope'] = ['nullable', 'string', 'max:120'];
            $rules['estimated_affected_count'] = ['nullable', 'integer', 'min:1', 'max:100000'];
        } else {
            $rules['incident_id'] = ['required', 'exists:incidents,id'];
        }

        $validated = $request->validate($rules, [
            'incident_id.required' => 'Insiden yang sedang terjadi wajib dipilih.',
            'incident_id.exists' => 'Insiden yang dipilih tidak valid atau sudah tidak aktif.',
            'service_category_id.required' => 'Kategori layanan wajib dipilih.',
            'service_category_id.exists' => 'Kategori layanan yang dipilih tidak ditemukan.',
            'urgency_level.required' => 'Tingkat urgensi wajib dipilih.',
            'title.required' => 'Judul / ringkasan kebutuhan wajib diisi.',
            'location.required' => 'Daerah terdampak / titik lokasi peta wajib dipilih.',
            'description.required' => 'Deskripsi kebutuhan / kronologi wajib diisi.',
            'new_incident_title.required' => 'Nama kejadian baru wajib diisi.',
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
            $validated['new_incident_type'] = UlinPrdService::resolveIncidentType(
                $validated['new_incident_type'] ?? 'Lainnya',
                $validated['new_incident_type_custom'] ?? null
            );
        }

        if (! $request->filled('urgency_level') && ! $request->exists('needs_triage')) {
            $validated['needs_triage'] = true;
        }

        $ticket = TicketWorkflowService::createTicket($validated, $user);

        $sariUrgLabel = UlinPrdService::humanUrgency((string) ($ticket->ai_suggested_urgency ?: $ticket->urgency_level));
        $aiSummary = $ticket->needs_consideration
            ? "Ditandai \"Perlu Dipertimbangkan\" oleh AI Sari (saran urgensi awal: {$sariUrgLabel})."
            : "Dinilai sesuai oleh AI Sari (saran urgensi awal: {$sariUrgLabel}) untuk ditetapkan oleh Operator Posko.";

        $flashMsg = $isNewReport
            ? "Permohonan {$ticket->ticket_code} dan laporan kejadian baru berhasil dikirim. {$aiSummary}"
            : "Permohonan {$ticket->ticket_code} berhasil dikirim. {$aiSummary}";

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
            'urgency_level' => ['nullable', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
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
            ->with('status', "Perbaikan {$updated->ticket_code} berhasil dikirim ulang untuk Tahap {$updated->approval_step}.");
    }
}
