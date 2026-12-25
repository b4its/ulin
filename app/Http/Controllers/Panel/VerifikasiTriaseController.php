<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\FileStorageService;
use App\Services\IncidentVerificationService;
use App\Services\SlaService;
use App\Services\TicketWorkflowService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifikasiTriaseController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $tab = (string) $request->query('tab', 'semua');

        $reportsQuery = IncidentReport::query()
            ->with(['reporter', 'incident', 'verifier', 'tickets.serviceCategory', 'tickets.assignedUnit'])
            ->orderByRaw("CASE status WHEN 'PENDING_VERIFICATION' THEN 1 WHEN 'NEEDS_INFORMATION' THEN 2 ELSE 3 END")
            ->orderByDesc('id');

        if ($tab === 'laporan') {
            $reportsQuery->where('status', 'PENDING_VERIFICATION');
        } elseif ($tab === 'butuh_info') {
            $reportsQuery->where('status', 'NEEDS_INFORMATION');
        }

        $reports = $reportsQuery->get();

        $duplicateMatches = [];
        foreach ($reports as $rep) {
            $duplicateMatches[$rep->id] = IncidentVerificationService::findPotentialDuplicates($rep);
        }

        $openTickets = Ticket::query()
            ->with(['incident', 'incidentReport', 'requester', 'serviceCategory', 'assignedUnit', 'reassignmentTargetUnit'])
            ->where(function ($q): void {
                $q->where('status', 'OPEN')
                    ->orWhere('reassignment_status', 'PENDING');
            })
            ->get();

        foreach ($openTickets as $t) {
            SlaService::evaluate($t, true);
        }

        $openTickets = UlinPrdService::sortPriorityQueue($openTickets->fresh());

        $activeIncidents = Incident::query()
            ->whereIn('status', ['ACTIVE', 'MONITORING'])
            ->orderByRaw("CASE status WHEN 'ACTIVE' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get();

        $selectedReportCode = strtoupper(trim((string) $request->query('report', '')));
        $selectedReport = $selectedReportCode !== ''
            ? $reports->firstWhere('report_code', $selectedReportCode)
            : $reports->whereIn('status', ['PENDING_VERIFICATION', 'NEEDS_INFORMATION'])->first();

        $selectedTicketCode = strtoupper(trim((string) $request->query('kode', '')));
        $selectedTicket = $selectedTicketCode !== ''
            ? $openTickets->firstWhere('ticket_code', $selectedTicketCode)
            : $openTickets->first();

        $pendingCount = IncidentReport::query()->where('status', 'PENDING_VERIFICATION')->count();
        $needsInfoCount = IncidentReport::query()->where('status', 'NEEDS_INFORMATION')->count();
        $triageCount = Ticket::query()->where('status', 'OPEN')->count();
        $reassignmentCount = Ticket::query()->where('reassignment_status', 'PENDING')->count();

        return view('panel.verifikasi-triase', [
            'tab' => $tab,
            'reports' => $reports,
            'duplicateMatches' => $duplicateMatches,
            'openTickets' => $openTickets,
            'activeIncidents' => $activeIncidents,
            'units' => Unit::query()->where('is_active', true)->orderBy('id')->get(),
            'categories' => ServiceCategory::query()->where('is_active', true)->orderBy('id')->get(),
            'selectedReport' => $selectedReport,
            'selectedTicket' => $selectedTicket,
            'counts' => [
                'pending_reports' => $pendingCount,
                'needs_info' => $needsInfoCount,
                'triage_queue' => $triageCount,
                'reassignments' => $reassignmentCount,
            ],
            'user' => $user,
        ]);
    }

    public function verifyReport(Request $request, string $reportCode): RedirectResponse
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
            'auto_create_ticket' => ['nullable', 'boolean'],
            'service_category_id' => ['nullable', 'exists:service_categories,id'],
            'verification_evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'decision.required' => 'Keputusan verifikasi wajib dipilih.',
            'existing_incident_id.required_if' => 'Pilih insiden aktif tujuan saat menghubungkan laporan.',
            'incident_title.required_if' => 'Nama insiden resmi wajib diisi saat memvalidasi insiden baru.',
            'verification_method.required' => 'Metode pemeriksaan wajib dipilih.',
            'verification_notes.required_if' => 'Catatan atau alasan pemeriksaan wajib diisi untuk keputusan ini.',
        ]);

        if ($request->hasFile('verification_evidence')) {
            $stored = FileStorageService::storePrivate($request->file('verification_evidence'), 'verifications');
            $validated['verification_evidence_path'] = $stored['path'];
        }

        $updated = IncidentVerificationService::verifyReport($report, $validated['decision'], $validated, $user);

        $extraMsg = '';
        if ($request->boolean('auto_create_ticket')
            && in_array($validated['decision'], ['VALIDATE_NEW_INCIDENT', 'LINK_EXISTING_INCIDENT'], true)
            && $updated->incident_id
            && $updated->tickets()->count() === 0) {
            $cat = ServiceCategory::query()->find((int) ($validated['service_category_id'] ?? 0))
                ?? ServiceCategory::query()->where('is_active', true)->orderBy('id')->first();
            $reporterUser = $updated->reporter ?? User::query()->find($updated->reporter_id);
            if ($cat && $reporterUser) {
                $reporterArr = UlinAuthService::formatUser($reporterUser);
                $createdTicket = TicketWorkflowService::createTicket([
                    'incident_mode' => 'existing',
                    'incident_id' => $updated->incident_id,
                    'service_category_id' => $cat->id,
                    'urgency_level' => $updated->incident?->severity_level ?? ($validated['severity_level'] ?? 'HIGH'),
                    'title' => $updated->title,
                    'location' => $updated->affected_location ?: 'Kota Samarinda',
                    'lat' => $updated->lat,
                    'lng' => $updated->lng,
                    'description' => $updated->description ?: $updated->title,
                    'supporting_attachment' => $updated->supporting_attachment,
                    'supporting_original_name' => $updated->supporting_original_name,
                ], $reporterArr);
                $createdTicket->update(['incident_report_id' => $updated->id]);
                $extraMsg = " Permohonan tindak lanjut {$createdTicket->ticket_code} langsung diteruskan ke Persetujuan Tahap 1.";
            }
        }

        return redirect()->route('panel.verifikasi-triase', ['report' => $updated->report_code])
            ->with('status', "Keputusan verifikasi laporan {$updated->report_code} berhasil disimpan.{$extraMsg}");
    }

    public function decideReassignment(Request $request, string $code): RedirectResponse
    {
        $user = UlinAuthService::activeUser();
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();

        $validated = $request->validate([
            'approve' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = TicketWorkflowService::decideReassignment(
            $ticket,
            (bool) $validated['approve'],
            $validated['note'] ?? null,
            $user
        );

        return redirect()->route('panel.verifikasi-triase')
            ->with('status', "Pengalihan unit untuk {$updated->ticket_code} telah diproses.");
    }
}
