<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\Ticket;
use App\Models\Unit;
use App\Services\FileStorageService;
use App\Services\IncidentVerificationService;
use App\Services\SlaService;
use App\Services\TicketWorkflowService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TindakLanjutController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $canonical = UlinAuthService::canonicalRole($user['role_key']);

        $query = Ticket::query()
            ->with(['incident', 'serviceCategory', 'assignedUnit', 'requester', 'assignedExecutor', 'evidences.uploader'])
            ->whereIn('status', ['QUEUED', 'IN_PROGRESS', 'VERIFICATION']);

        if ($canonical === 'executor') {
            // Strict unit isolation per unit PIC; coordinator fallback for unassigned units without a dedicated executor
            $unitIds = UlinAuthService::accessibleUnitIds($user, 'petugas');
            $query->whereIn('assigned_unit_id', $unitIds !== [] ? $unitIds : [0]);
        }

        $queue = UlinPrdService::sortPriorityQueue($query->get());
        foreach ($queue as $t) {
            SlaService::evaluate($t, true);
        }

        $waitingAssignment = $queue->where('status', 'QUEUED')->whereNull('assigned_executor_id')->values();
        $readyToWork = $queue->where('status', 'QUEUED')->whereNotNull('assigned_executor_id')->values();
        $inProgressNormal = $queue->where('status', 'IN_PROGRESS')->where('reopened_count', 0)->values();
        $verificationTickets = $queue->where('status', 'VERIFICATION')->values();
        $needsFixTickets = $queue->where('status', 'IN_PROGRESS')->where('reopened_count', '>', 0)->values();

        $selectedCode = strtoupper(trim((string) ($request->query('kode') ?: $request->query('selected') ?: '')));
        $selected = $selectedCode !== ''
            ? ($queue->firstWhere('ticket_code', $selectedCode) ?? $queue->where('status', 'IN_PROGRESS')->first() ?? $queue->first())
            : ($queue->where('status', 'IN_PROGRESS')->first() ?? $queue->first());

        $tab = (string) $request->query('tab', 'tugas');

        $incidentReports = IncidentReport::query()
            ->with(['reporter', 'incident', 'verifier'])
            ->orderByRaw("CASE status WHEN 'PENDING_VERIFICATION' THEN 1 WHEN 'NEEDS_INFORMATION' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->get();

        $activeIncidents = Incident::query()
            ->whereIn('status', ['ACTIVE', 'MONITORING'])
            ->orderByRaw("CASE status WHEN 'ACTIVE' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get();

        $pendingReportsCount = $incidentReports->whereIn('status', ['PENDING_VERIFICATION', 'NEEDS_INFORMATION'])->count();

        return view('panel.tindak-lanjut', [
            'tab' => $tab,
            'queue' => $queue,
            'waitingAssignment' => $waitingAssignment,
            'readyToWork' => $readyToWork,
            'queuedTickets' => $queue->where('status', 'QUEUED')->values(),
            'inProgressTickets' => $inProgressNormal,
            'verificationTickets' => $verificationTickets,
            'needsFixTickets' => $needsFixTickets,
            'units' => Unit::query()->where('is_active', true)->orderBy('id')->get(),
            'selected' => $selected,
            'incidentReports' => $incidentReports,
            'activeIncidents' => $activeIncidents,
            'pendingReportsCount' => $pendingReportsCount,
            'user' => $user,
        ]);
    }

    public function start(Request $request): RedirectResponse|JsonResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();
        $updated = TicketWorkflowService::startExecution($ticket, $validated['note'] ?? null, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Tiket {$updated->ticket_code} diambil & mulai dikerjakan.",
                'ticket_code' => $updated->ticket_code,
                'status' => $updated->status,
            ]);
        }

        return redirect()->route('panel.tindak-lanjut', ['kode' => $updated->ticket_code])
            ->with('status', "Permohonan {$updated->ticket_code} sedang Anda kerjakan.");
    }

    public function progress(Request $request): RedirectResponse
    {
        $user = UlinAuthService::activeUser();
        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'mode' => ['required', 'in:PROGRESS,BLOCKER'],
            'note' => ['required', 'string', 'max:800'],
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();
        $updated = TicketWorkflowService::updateExecutionProgress($ticket, $validated['mode'], $validated['note'], $user);

        return redirect()->route('panel.tindak-lanjut', ['kode' => $updated->ticket_code])
            ->with('status', $validated['mode'] === 'BLOCKER'
                ? "Kendala pelaksanaan pada {$updated->ticket_code} telah dilaporkan."
                : "Progres pelaksanaan {$updated->ticket_code} diperbarui.");
    }

    public function requestReassignment(Request $request): RedirectResponse
    {
        $user = UlinAuthService::activeUser();
        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'target_unit_id' => ['required', 'exists:units,id'],
            'reason' => ['required', 'string', 'max:600'],
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();
        $updated = TicketWorkflowService::requestReassignment($ticket, (int) $validated['target_unit_id'], $validated['reason'], $user);

        return redirect()->route('panel.tindak-lanjut', ['kode' => $updated->ticket_code])
            ->with('status', "Permintaan pengalihan unit untuk {$updated->ticket_code} telah dikirim ke Operator Posko.");
    }

    public function complete(Request $request): RedirectResponse|JsonResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $rules = [
            'ticket_code' => ['required', 'string'],
            'proof_file' => ['required_without:proof_files', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'proof_files' => ['required_without:proof_file', 'array', 'min:1', 'max:5'],
            'proof_files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'notes' => ['required', 'string', 'max:1000'],
            'realization_at' => ['nullable', 'date'],
        ];

        $validated = $request->validate($rules, [
            'proof_file.required_without' => 'Bukti penyelesaian (Gambar JPG/PNG/WEBP atau Dokumen PDF) wajib diunggah sebelum mengirim ke tahap konfirmasi.',
            'proof_file.mimes' => 'Format file yang diperbolehkan hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
            'proof_files.*.mimes' => 'Format file yang diperbolehkan hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
            'notes.required' => 'Catatan realisasi pelaksanaan wajib diisi.',
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();

        $uploadedFiles = [];
        if ($request->hasFile('proof_files')) {
            foreach ($request->file('proof_files') as $f) {
                $uploadedFiles[] = FileStorageService::storePrivate($f, 'evidences');
            }
        } elseif ($request->hasFile('proof_file')) {
            $uploadedFiles[] = FileStorageService::storePrivate($request->file('proof_file'), 'evidences');
        }

        $updated = TicketWorkflowService::resolveWithEvidences(
            $ticket,
            $uploadedFiles,
            $validated['notes'],
            $user,
            $validated['realization_at'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Bukti tersimpan. Permohonan {$updated->ticket_code} menunggu konfirmasi pemohon.",
                'ticket_code' => $updated->ticket_code,
                'status' => $updated->status,
            ]);
        }

        return redirect()->route('panel.tindak-lanjut', ['kode' => $updated->ticket_code])
            ->with('status', "Bukti penyelesaian tersimpan. Permohonan {$updated->ticket_code} menunggu konfirmasi pemohon.");
    }

    public function auditIncident(Request $request, string $reportCode): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $report = IncidentReport::query()->where('report_code', strtoupper(trim($reportCode)))->firstOrFail();

        $validated = $request->validate([
            'decision' => ['required', 'in:VALIDATE_NEW_INCIDENT,LINK_EXISTING_INCIDENT,REQUEST_INFO,MARK_INVALID'],
            'existing_incident_id' => ['required_if:decision,LINK_EXISTING_INCIDENT', 'nullable', 'exists:incidents,id'],
            'incident_title' => ['required_if:decision,VALIDATE_NEW_INCIDENT', 'nullable', 'string', 'max:200'],
            'severity_level' => ['nullable', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'incident_description' => ['nullable', 'string', 'max:1500'],
            'verification_method' => ['required', 'string', 'max:64'],
            'verification_notes' => ['required_if:decision,REQUEST_INFO,MARK_INVALID', 'nullable', 'string', 'max:1000'],
            'broadcast_incident' => ['nullable', 'boolean'],
            'verification_evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'decision.required' => 'Keputusan audit wajib dipilih.',
            'existing_incident_id.required_if' => 'Pilih insiden aktif tujuan saat menggabungkan laporan.',
            'incident_title.required_if' => 'Judul insiden resmi wajib diisi saat mengaktifkan insiden baru.',
            'verification_method.required' => 'Metode audit / pemeriksaan wajib dipilih.',
            'verification_notes.required_if' => 'Catatan atau alasan audit wajib diisi untuk keputusan ini.',
        ]);

        if ($request->hasFile('verification_evidence')) {
            $stored = FileStorageService::storePrivate($request->file('verification_evidence'), 'verifications');
            $validated['verification_evidence_path'] = $stored['path'];
        }

        $updated = IncidentVerificationService::verifyReport($report, $validated['decision'], $validated, $user);

        $msg = match ($validated['decision']) {
            'VALIDATE_NEW_INCIDENT' => "Kejadian {$updated->report_code} dinyatakan valid & aktif sebagai insiden resmi sehingga dapat dipilih pemohon untuk pengajuan bantuan.",
            'LINK_EXISTING_INCIDENT' => "Kejadian {$updated->report_code} ditautkan ke insiden aktif.",
            'REQUEST_INFO' => "Permintaan kelengkapan informasi untuk {$updated->report_code} telah dikirim ke pemohon.",
            default => "Laporan {$updated->report_code} ditandai tidak valid.",
        };

        return redirect()->route('panel.tindak-lanjut', ['tab' => 'audit_insiden'])
            ->with('status', $msg);
    }
}
