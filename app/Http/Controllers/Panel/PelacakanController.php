<?php

namespace App\Http\Controllers\Panel;

use App\Enums\IncidentReportStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\IncidentReport;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\SlaService;
use App\Services\TicketWorkflowService;
use App\Support\UlinAuthService;
use App\Support\UlinDesignSettings;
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
            ->with(['incident', 'incidentReport', 'serviceCategory', 'assignedUnit', 'requester', 'assignedExecutor', 'logs.actor', 'approvals.approver'])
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
        $ticketReasons = [];
        foreach ($tickets as $t) {
            $ticketReasons[$t->ticket_code] = self::buildTicketStatusReason($t);
        }

        $reportQuery = IncidentReport::query()
            ->with(['incident', 'reporter', 'verifier'])
            ->orderByDesc('id');

        if ($canonical === 'requester') {
            $reportQuery->where('reporter_id', (int) $user['id']);
        } elseif (in_array($canonical, ['approver_l1', 'executor'], true)) {
            $unitId = (int) ($user['unit_id'] ?? 0);
            $reportQuery->where(function ($sub) use ($user, $unitId): void {
                $sub->where('reporter_id', (int) $user['id']);
                if ($unitId > 0) {
                    $sub->orWhereHas('tickets', fn ($t) => $t->where('assigned_unit_id', $unitId));
                }
            });
        }

        if ($q !== '') {
            $reportQuery->where(function ($sub) use ($q): void {
                $sub->where('report_code', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('affected_location', 'like', "%{$q}%")
                    ->orWhere('incident_type', 'like', "%{$q}%");
            });
        }

        if ($statusFilter !== '') {
            $reportQuery->where('status', $statusFilter);
        }

        $reports = $reportQuery->get();
        $reportReasons = [];
        foreach ($reports as $r) {
            $reportReasons[$r->report_code] = self::buildReportStatusReason($r);
        }

        return view('panel.pelacakan', [
            'query' => $q,
            'statusFilter' => $statusFilter,
            'tickets' => $tickets,
            'ticketReasons' => $ticketReasons,
            'reports' => $reports,
            'reportReasons' => $reportReasons,
            'user' => $user,
            'isPimpinan' => UlinAuthService::isAdmin($user),
        ]);
    }

    public function show(string $code): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $canonical = UlinAuthService::canonicalRole($user['role_key']);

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
            ->first();

        if (! $ticket) {
            $report = IncidentReport::query()
                ->with(['incident', 'reporter', 'verifier', 'tickets.assignedUnit', 'tickets.serviceCategory'])
                ->where('report_code', $normalizedCode)
                ->firstOrFail();

            if ($canonical === 'requester' && (int) $report->reporter_id !== (int) $user['id']) {
                abort(403, 'Anda tidak memiliki akses untuk melihat laporan kejadian milik pemohon lain.');
            }

            $auditLogs = AuditLog::query()
                ->where('reference', $report->report_code)
                ->orderByDesc('id')
                ->get();

            return view('panel.pelacakan-report-detail', [
                'report' => $report,
                'statusReason' => self::buildReportStatusReason($report),
                'auditLogs' => $auditLogs,
                'user' => $user,
            ]);
        }

        Gate::authorize('view', $ticket);

        return view('panel.pelacakan-detail', [
            'ticket' => $ticket,
            'sla' => SlaService::evaluate($ticket, true),
            'statusReason' => self::buildTicketStatusReason($ticket),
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

    /**
     * Build transparent status explanation and responsible role reason for a Ticket.
     *
     * @return array<string, mixed>
     */
    public static function buildTicketStatusReason(Ticket $ticket): array
    {
        $tz = UlinDesignSettings::timezone();
        $logs = $ticket->relationLoaded('logs')
            ? $ticket->logs->sortByDesc('id')->values()
            : $ticket->logs()->with('actor')->orderByDesc('id')->get();
        $approvals = $ticket->relationLoaded('approvals')
            ? $ticket->approvals->sortByDesc('id')->values()
            : $ticket->approvals()->with('approver')->orderByDesc('id')->get();

        $decisionLog = $logs->first(function (TicketLog $log): bool {
            return trim((string) ($log->reason ?: $log->note)) !== ''
                && $log->action !== 'COMMUNICATION';
        });

        $rejectLog = $logs->first(fn (TicketLog $l): bool => str_contains((string) $l->action, 'REJECT') || $l->action === 'REPORT_INVALID' || $l->to_status === 'REJECTED');
        $revisionLog = $logs->first(fn (TicketLog $l): bool => str_contains((string) $l->action, 'REVISION') || $l->action === 'REQUEST_ADDITIONAL_INFO' || $l->action === 'REQUEST_REOPEN');
        $latestApproval = $approvals->first(fn ($a): bool => trim((string) ($a->note ?? '')) !== '');

        $actorName = $decisionLog?->actor?->name ?: ($latestApproval?->approver?->name ?: 'Sistem / Posko');
        $actorRole = $decisionLog?->actor_role ?: 'Operasional ULin';
        $timestamp = $decisionLog?->created_at?->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y · H.i').' WIB';

        if (in_array($ticket->status, ['REJECTED', 'CANCELLED'], true)) {
            $reason = trim((string) ($rejectLog?->reason ?: $rejectLog?->note ?: $latestApproval?->note ?: $decisionLog?->reason ?: $decisionLog?->note ?: 'Permohonan tidak memenuhi syarat verifikasi atau kebijakan operasional unit.'));
            $byName = $rejectLog?->actor?->name ?: $actorName;
            $byRole = $rejectLog?->actor_role ?: $actorRole;
            $atTime = $rejectLog?->created_at?->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y · H.i').' WIB';

            return [
                'tone' => 'danger',
                'headline' => ($ticket->status === 'CANCELLED' ? 'Dibatalkan' : 'Ditolak')." oleh {$byRole}",
                'actor_name' => $byName,
                'actor_role' => $byRole,
                'reason' => UlinPrdService::sanitizeInformativeText($reason),
                'timestamp' => $atTime,
            ];
        }

        if ($ticket->needs_revision) {
            $reason = trim((string) ($ticket->revision_note ?: $revisionLog?->reason ?: $revisionLog?->note ?: 'Diminta perbaikan data atau bukti pendukung.'));
            $byName = $revisionLog?->actor?->name ?: $actorName;
            $byRole = $revisionLog?->actor_role ?: $actorRole;
            $atTime = $revisionLog?->created_at?->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y · H.i').' WIB';

            return [
                'tone' => 'warning',
                'headline' => "Perlu Perbaikan dari Pemohon · Catatan {$byRole}",
                'actor_name' => $byName,
                'actor_role' => $byRole,
                'reason' => UlinPrdService::sanitizeInformativeText($reason),
                'timestamp' => $atTime,
            ];
        }

        if ($ticket->is_blocked && trim((string) $ticket->blocked_reason) !== '') {
            return [
                'tone' => 'warning',
                'headline' => "Penanganan Terkendala · Laporan {$actorRole}",
                'actor_name' => $actorName,
                'actor_role' => $actorRole,
                'reason' => UlinPrdService::sanitizeInformativeText((string) $ticket->blocked_reason),
                'timestamp' => $timestamp,
            ];
        }

        $defaultReason = match ($ticket->status) {
            'OPEN' => $ticket->incidentReport && $ticket->incidentReport->status === 'PENDING_VERIFICATION'
                ? 'Menunggu Operator Posko memverifikasi laporan kejadian baru sebelum masuk ke antrean triase.'
                : 'Permohonan telah diterima dan menunggu pemeriksaan awal serta penentuan unit oleh Operator Posko.',
            'IN_APPROVAL' => $ticket->approval_step === 2
                ? 'Telah disetujui di Tahap 1 dan sedang menunggu keputusan persetujuan akhir dari Pimpinan (Tahap 2).'
                : 'Telah ditriase oleh Operator Posko dan menunggu persetujuan Kepala Unit (Tahap 1).',
            'QUEUED' => 'Permohonan telah disetujui dan masuk antrean tugas Petugas Lapangan pada unit terkait.',
            'IN_PROGRESS' => 'Petugas Lapangan sedang menindaklanjuti dan mengerjakan permintaan di lokasi.',
            'VERIFICATION' => 'Petugas Lapangan telah mengunggah bukti penyelesaian. Menunggu konfirmasi Pemohon.',
            'CLOSED' => $ticket->confirmation_type === 'AUTO_CLOSED'
                ? 'Ditutup otomatis oleh sistem karena telah melewati masa tunggu konfirmasi 48 jam.'
                : 'Pemohon telah mengonfirmasi hasil penanganan selesai dengan baik.',
            default => 'Status operasional tercatat oleh sistem.',
        };

        $rawReason = trim((string) ($decisionLog?->reason ?: $decisionLog?->note ?: $defaultReason));

        return [
            'tone' => in_array($ticket->status, ['VERIFICATION', 'CLOSED'], true) ? 'success' : 'info',
            'headline' => UlinPrdService::humanStatus($ticket->status, (int) $ticket->approval_step, (bool) $ticket->needs_revision, $ticket->sub_status)." · {$actorRole}",
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
            'reason' => UlinPrdService::sanitizeInformativeText($rawReason),
            'timestamp' => $timestamp,
        ];
    }

    /**
     * Build transparent status explanation and responsible role reason for an IncidentReport (RPT-*).
     *
     * @return array<string, mixed>
     */
    public static function buildReportStatusReason(IncidentReport $report): array
    {
        $tz = UlinDesignSettings::timezone();
        $roles = UlinAuthService::roleDefinitions();
        $verifierName = $report->verifier?->name ?: 'Operator Posko';
        $verifierRole = $report->verifier?->role_key
            ? ($roles[$report->verifier->role_key]['label'] ?? 'Operator Posko')
            : 'Operator Posko';
        $atTime = ($report->verified_at ?? $report->updated_at)?->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y · H.i').' WIB';

        $statusEnum = IncidentReportStatus::tryFrom((string) $report->status);
        $statusLabel = $statusEnum ? $statusEnum->label() : (string) $report->status;

        if ($report->status === IncidentReportStatus::Invalid->value) {
            $reason = trim((string) ($report->invalid_reason ?: $report->verification_notes ?: 'Laporan kejadian dinyatakan tidak valid setelah pemeriksaan Operator Posko.'));

            return [
                'tone' => 'danger',
                'label' => $statusLabel,
                'headline' => "Ditolak / Tidak Valid oleh {$verifierRole}",
                'actor_name' => $verifierName,
                'actor_role' => $verifierRole,
                'reason' => UlinPrdService::sanitizeInformativeText($reason),
                'timestamp' => $atTime,
            ];
        }

        if ($report->status === IncidentReportStatus::NeedsInformation->value) {
            $reason = trim((string) ($report->info_request_note ?: $report->verification_notes ?: 'Operator Posko meminta kelengkapan informasi tambahan terkait kejadian ini.'));

            return [
                'tone' => 'warning',
                'label' => $statusLabel,
                'headline' => "Butuh Kelengkapan Informasi · Catatan {$verifierRole}",
                'actor_name' => $verifierName,
                'actor_role' => $verifierRole,
                'reason' => UlinPrdService::sanitizeInformativeText($reason),
                'timestamp' => $atTime,
            ];
        }

        if (in_array($report->status, [IncidentReportStatus::Verified->value, IncidentReportStatus::Linked->value], true)) {
            $incCode = $report->incident?->code ? " ({$report->incident->code})" : '';
            $defaultNote = $report->status === IncidentReportStatus::Verified->value
                ? "Laporan dinyatakan valid dan ditetapkan sebagai insiden aktif{$incCode} sehingga dapat digunakan untuk pengajuan bantuan."
                : "Laporan dinyatakan valid dan dihubungkan ke insiden aktif{$incCode}.";
            $reason = trim((string) ($report->verification_notes ?: $defaultNote));

            return [
                'tone' => 'success',
                'label' => $statusLabel,
                'headline' => "{$statusLabel} · Diverifikasi oleh {$verifierRole}",
                'actor_name' => $verifierName,
                'actor_role' => $verifierRole,
                'reason' => UlinPrdService::sanitizeInformativeText($reason),
                'timestamp' => $atTime,
            ];
        }

        return [
            'tone' => 'warning',
            'label' => $statusLabel,
            'headline' => 'Menunggu Verifikasi Operator Posko / Petugas Audit',
            'actor_name' => 'Operator Posko',
            'actor_role' => 'Operator Posko',
            'reason' => $report->needs_consideration
                ? 'Laporan diterima dan ditandai AI Sari Perlu Dipertimbangkan. Menunggu pemeriksaan bukti aktual oleh Operator Posko.'
                : 'Laporan kejadian baru telah diterima dan sedang menunggu verifikasi awal oleh Operator Posko sebelum ditetapkan sebagai insiden aktif.',
            'timestamp' => $report->created_at?->copy()->timezone($tz)->locale('id')->translatedFormat('d M Y · H.i').' WIB',
        ];
    }
}
