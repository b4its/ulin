<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ApprovalMatrix;
use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\SlaService;
use App\Support\UlinAuthService;
use App\Support\UlinDesignSettings;
use App\Support\UlinPrdService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $canonical = UlinAuthService::canonicalRole($user['role_key']);

        $incidents = Incident::query()->orderByDesc('id')->get();
        $incidentId = $request->query('incident_id');

        $ticketQuery = $this->scopedTicketsQuery($user);
        if ($incidentId) {
            $ticketQuery->where('incident_id', (int) $incidentId);
        }

        $tickets = $ticketQuery->orderByDesc('id')->get();
        foreach ($tickets as $t) {
            SlaService::evaluate($t, true);
        }
        $tickets = $tickets->fresh(['incident', 'assignedUnit', 'serviceCategory', 'requester', 'assignedExecutor']);

        $total = $tickets->count();
        $criticalActive = $tickets->where('urgency_level', 'CRITICAL')->whereNotIn('status', ['VERIFICATION', 'CLOSED', 'REJECTED', 'CANCELLED'])->count();
        $inProgressCount = $tickets->whereIn('status', ['OPEN', 'IN_APPROVAL', 'QUEUED', 'IN_PROGRESS'])->count();

        // Separated completion & closure metrics (never conflate!)
        $resolvedWaitingConfirm = $tickets->where('status', 'VERIFICATION')->count();
        $closedUserConfirmed = $tickets->where('status', 'CLOSED')->where('confirmation_type', 'USER_CONFIRMED')->count();
        $closedAuto = $tickets->where('status', 'CLOSED')->where('confirmation_type', 'AUTO_CLOSED')->count();
        $closedLegacy = $tickets->where('status', 'CLOSED')->whereNull('confirmation_type')->count();
        $closedTotal = $tickets->where('status', 'CLOSED')->count();
        $rejectedCount = $tickets->where('status', 'REJECTED')->count();
        $reopenedTotal = $tickets->where('reopened_count', '>', 0)->count();

        // SLA Compliance: NULL when no completed/verifiable tickets exist (never fake 100%)
        $slaEvaluable = $tickets->whereIn('status', ['VERIFICATION', 'CLOSED']);
        $slaEvaluableCount = $slaEvaluable->count();
        $slaCompliant = $slaEvaluable->where('is_sla_breached', false)->count();
        $slaComplianceRate = $slaEvaluableCount > 0 ? (int) round(($slaCompliant / $slaEvaluableCount) * 100) : null;

        $resolvedWithTimes = $tickets->filter(fn (Ticket $t): bool => $t->resolved_at !== null && $t->created_at !== null);
        $avgResolutionHours = $resolvedWithTimes->isNotEmpty()
            ? round($resolvedWithTimes->avg(fn (Ticket $t): float => max(0, $t->created_at->diffInMinutes($t->resolved_at, false)) / 60), 1)
            : null;

        $unitWorkload = Unit::query()->where('is_active', true)->orderBy('id')->get()->map(function (Unit $unit) use ($tickets): array {
            $unitTickets = $tickets->where('assigned_unit_id', $unit->id);
            $active = $unitTickets->whereNotIn('status', ['VERIFICATION', 'CLOSED', 'REJECTED', 'CANCELLED'])->count();
            $breached = $unitTickets->where('is_sla_breached', true)->count();
            $blocked = $unitTickets->where('is_blocked', true)->count();

            return [
                'id' => $unit->id,
                'name' => $unit->name,
                'code' => $unit->code,
                'total' => $unitTickets->count(),
                'active' => $active,
                'breached' => $breached,
                'blocked' => $blocked,
            ];
        })->all();

        $priorityQueue = UlinPrdService::sortPriorityQueue($tickets->whereNotIn('status', ['CLOSED', 'REJECTED', 'CANCELLED']))->take(24);

        // Role-specific metrics
        $roleData = $this->buildRoleSpecificData($user, $canonical, $tickets, $unitWorkload, $slaComplianceRate);

        return view('panel.dashboard', [
            'incidents' => $incidents,
            'activeIncidents' => $incidents->where('status', 'ACTIVE')->values(),
            'selectedIncidentId' => $incidentId,
            'total' => $total,
            'criticalActive' => $criticalActive,
            'inProgressCount' => $inProgressCount,
            'completedCount' => $resolvedWaitingConfirm + $closedTotal,
            'resolvedWaitingConfirm' => $resolvedWaitingConfirm,
            'closedUserConfirmed' => $closedUserConfirmed + $closedLegacy,
            'closedAuto' => $closedAuto,
            'closedTotal' => $closedTotal,
            'rejectedCount' => $rejectedCount,
            'reopenedTotal' => $reopenedTotal,
            'slaComplianceRate' => $slaComplianceRate,
            'avgResolutionHours' => $avgResolutionHours,
            'unitWorkload' => $unitWorkload,
            'priorityQueue' => $priorityQueue,
            'tickets' => $tickets,
            'user' => $user,
            'canonicalRole' => $canonical,
            'roleData' => $roleData,
        ]);
    }

    public function exportCsv(Request $request): Response
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $incidentId = $request->query('incident_id');

        $query = $this->scopedTicketsQuery($user);
        if ($incidentId) {
            $query->where('incident_id', (int) $incidentId);
        }
        $tickets = $query->orderBy('id')->get();
        $tz = UlinDesignSettings::timezone();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'Kode Tiket',
            'Insiden',
            'Judul',
            'Kategori',
            'Unit Tujuan',
            'Urgensi',
            'Status',
            'Lokasi',
            'Pemohon',
            'Tenggat Waktu Layanan',
            'Batas Waktu Terlewati',
        ]);

        foreach ($tickets as $t) {
            fputcsv($handle, [
                self::sanitizeCsvCell($t->ticket_code),
                self::sanitizeCsvCell($t->incident?->title ?? '-'),
                self::sanitizeCsvCell($t->title),
                self::sanitizeCsvCell($t->serviceCategory?->name ?? '-'),
                self::sanitizeCsvCell($t->assignedUnit?->name ?? '-'),
                self::sanitizeCsvCell($t->urgency_level),
                self::sanitizeCsvCell(UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision, $t->sub_status)),
                self::sanitizeCsvCell($t->location),
                self::sanitizeCsvCell($t->requester?->name ?? '-'),
                self::sanitizeCsvCell($t->sla_due_at?->copy()->timezone($tz)->format('Y-m-d H:i') ?? '-'),
                $t->is_sla_breached ? 'YA' : 'TIDAK',
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-insiden-ulin.csv"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function map(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $canonical = UlinAuthService::canonicalRole($user['role_key']);
        $canSeeSensitiveDetails = in_array($canonical, ['dispatcher', 'approver_l1', 'approver_l2', 'executor', 'super_admin'], true);

        $priority = strtoupper(trim((string) $request->query('prioritas', 'SEMUA')));
        $incidentFilter = $request->query('incident_id');
        $statusFilter = strtoupper(trim((string) $request->query('status', '')));
        $unitFilter = $request->query('unit_id');

        $query = $this->scopedTicketsQuery($user);
        if ($incidentFilter) {
            $query->where('incident_id', (int) $incidentFilter);
        }
        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }
        if ($unitFilter && in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)) {
            $query->where('assigned_unit_id', (int) $unitFilter);
        }

        $allTickets = $query->orderByDesc('id')->get();
        $filtered = $priority === 'SEMUA'
            ? $allTickets
            : $allTickets->where('urgency_level', $priority)->values();

        $mapPoints = $filtered->filter(fn (Ticket $t): bool => $t->lat !== null && $t->lng !== null)->map(function (Ticket $t) use ($canSeeSensitiveDetails, $user): array {
            $sla = SlaService::evaluate($t, false);
            $isOwn = (int) $t->requester_id === (int) $user['id'];

            return [
                'kind' => 'REQUEST',
                'code' => $t->ticket_code,
                'title' => $t->title,
                'location' => ($canSeeSensitiveDetails || $isOwn) ? $t->location : 'Area Layanan Terkait',
                'incident' => $t->incident?->title ?? 'Menunggu Verifikasi Kejadian',
                'priority' => UlinPrdService::URGENCY_LABELS[$t->urgency_level] ?? $t->urgency_level,
                'urgency_level' => $t->urgency_level,
                'status' => UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision, $t->sub_status),
                'remaining' => $sla['label'],
                'unit' => $t->assignedUnit?->name ?? '-',
                'current_handler' => $t->assignedExecutor?->name ?? ($t->assignedUnit?->name ?? '-'),
                'lat' => (float) $t->lat,
                'lng' => (float) $t->lng,
                'detail_url' => route('panel.pelacakan.detail', $t->ticket_code),
            ];
        })->values()->all();

        $incidents = Incident::query()->whereIn('status', ['ACTIVE', 'MONITORING'])->orderByDesc('id')->get();
        $units = in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)
            ? Unit::query()->where('is_active', true)->orderBy('id')->get()
            : collect();

        return view('panel.peta-respons', [
            'tickets' => $filtered,
            'mapPoints' => $mapPoints,
            'selectedPriority' => $priority,
            'selectedIncidentId' => $incidentFilter,
            'selectedStatus' => $statusFilter,
            'selectedUnitId' => $unitFilter,
            'incidents' => $incidents,
            'units' => $units,
            'canFilterUnit' => in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true),
        ]);
    }

    /**
     * Enforce consistent least-privilege data scoping across dashboard, CSV export, and map.
     */
    private function scopedTicketsQuery(array $user): Builder
    {
        $canonical = UlinAuthService::canonicalRole($user['role_key']);
        $query = Ticket::query()->with(['incident', 'assignedUnit', 'serviceCategory', 'requester', 'assignedExecutor']);

        if ($canonical === 'requester') {
            return $query->where('requester_id', (int) $user['id']);
        }

        if (in_array($canonical, ['approver_l1', 'executor'], true)) {
            $unitId = (int) ($user['unit_id'] ?? 0);

            return $query->where(function (Builder $q) use ($user, $unitId): void {
                $q->where('requester_id', (int) $user['id']);
                if ($unitId > 0) {
                    $q->orWhere('assigned_unit_id', $unitId);
                }
            });
        }

        return $query;
    }

    /**
     * Neutralize spreadsheet formula injection characters (=, +, -, @, tab, CR).
     */
    public static function sanitizeCsvCell(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Build role-specific KPI cards and operational insights from real DB.
     *
     * @param  Collection<int, Ticket>  $tickets
     * @param  array<int, array<string, mixed>>  $unitWorkload
     * @return array<string, mixed>
     */
    private function buildRoleSpecificData(array $user, string $canonical, $tickets, array $unitWorkload, ?int $slaComplianceRate): array
    {
        if ($canonical === 'requester') {
            return [
                'waiting_verification' => $tickets->where('status', 'OPEN')->count(),
                'needs_revision' => $tickets->where('needs_revision', true)->count(),
                'in_process' => $tickets->whereIn('status', ['IN_APPROVAL', 'QUEUED', 'IN_PROGRESS'])->count(),
                'waiting_confirm' => $tickets->where('status', 'VERIFICATION')->count(),
                'completed' => $tickets->where('status', 'CLOSED')->count(),
                'recent_tickets' => $tickets->take(20),
            ];
        }

        if ($canonical === 'dispatcher') {
            return [
                'pending_reports' => IncidentReport::query()->where('status', 'PENDING_VERIFICATION')->count(),
                'needs_info_reports' => IncidentReport::query()->where('status', 'NEEDS_INFORMATION')->count(),
                'triage_queue' => $tickets->where('status', 'OPEN')->count(),
                'active_incidents' => Incident::query()->where('status', 'ACTIVE')->count(),
                'escalated_count' => $tickets->where('is_escalated', true)->whereNotIn('status', ['CLOSED', 'REJECTED'])->count(),
                'reassignment_requests' => Ticket::query()->where('reassignment_status', 'PENDING')->count(),
            ];
        }

        if ($canonical === 'approver_l1') {
            $unitId = (int) ($user['unit_id'] ?? 0);
            $unitTickets = $unitId > 0 ? $tickets->where('assigned_unit_id', $unitId) : collect();

            return [
                'waiting_my_approval' => $unitTickets->where('status', 'IN_APPROVAL')->where('approval_step', 1)->where('needs_revision', false)->count(),
                'unit_queue' => $unitTickets->whereIn('status', ['QUEUED', 'IN_PROGRESS'])->count(),
                'blocked_count' => $unitTickets->where('is_blocked', true)->count(),
                'active_executors' => $unitId > 0 ? User::query()->where('role_key', 'petugas')->where('unit_id', $unitId)->where('is_active', true)->count() : 0,
            ];
        }

        if ($canonical === 'approver_l2') {
            $trendDays = collect(range(6, 0))->map(function (int $daysAgo) use ($tickets): array {
                $day = now()->subDays($daysAgo)->format('Y-m-d');
                $label = now()->subDays($daysAgo)->format('d M');

                return [
                    'label' => $label,
                    'incoming' => $tickets->filter(fn (Ticket $t): bool => $t->created_at?->format('Y-m-d') === $day)->count(),
                    'closed' => $tickets->filter(fn (Ticket $t): bool => $t->closed_at?->format('Y-m-d') === $day)->count(),
                ];
            })->all();

            $bottleneck = collect($unitWorkload)->sortByDesc(fn (array $u): int => ($u['breached'] * 10) + $u['blocked'] + $u['active'])->first();
            $waitingL2 = $tickets->where('status', 'IN_APPROVAL')->where('approval_step', 2)->where('needs_revision', false)->count();
            $escalated = $tickets->where('is_escalated', true)->whereNotIn('status', ['CLOSED', 'REJECTED'])->count();
            $breached = $tickets->where('is_sla_breached', true)->whereNotIn('status', ['CLOSED', 'REJECTED'])->count();

            $recommendations = [];
            if ($escalated > 0) {
                $recommendations[] = "{$escalated} tiket darurat mengalami eskalasi dan memerlukan keputusan cepat Pimpinan.";
            }
            if ($waitingL2 > 0) {
                $recommendations[] = "{$waitingL2} permohonan menunggu persetujuan Tahap 2 Anda.";
            }
            if ($breached > 0) {
                $recommendations[] = "{$breached} permohonan aktif melewati batas waktu layanan; tinjau kapasitas unit terkait.";
            }
            if ($bottleneck && $bottleneck['active'] > 0) {
                $recommendations[] = "Unit dengan beban tertinggi saat ini: {$bottleneck['name']} ({$bottleneck['active']} aktif).";
            }

            return [
                'waiting_l2' => $waitingL2,
                'escalated' => $escalated,
                'breached' => $breached,
                'trend' => $trendDays,
                'bottleneck' => $bottleneck,
                'recommendations' => $recommendations,
            ];
        }

        if ($canonical === 'executor') {
            $unitId = (int) ($user['unit_id'] ?? 0);
            $unitTickets = $unitId > 0 ? $tickets->where('assigned_unit_id', $unitId) : collect();

            return [
                'my_tasks' => $unitTickets->where('assigned_executor_id', (int) $user['id'])->where('status', 'IN_PROGRESS')->count(),
                'available_tasks' => $unitTickets->where('status', 'QUEUED')->count(),
                'urgent_tasks' => $unitTickets->whereIn('status', ['QUEUED', 'IN_PROGRESS'])->whereIn('urgency_level', ['CRITICAL', 'HIGH'])->count(),
                'returned_for_fix' => $unitTickets->where('status', 'IN_PROGRESS')->where('reopened_count', '>', 0)->count(),
            ];
        }

        // Admin Sistem
        return [
            'active_users' => User::query()->where('is_active', true)->count(),
            'active_units' => Unit::query()->where('is_active', true)->count(),
            'service_categories' => ServiceCategory::query()->where('is_active', true)->count(),
            'approval_rules' => ApprovalMatrix::query()->count(),
            'scheduler_command' => 'Aktif · Evaluasi Otomatis (Setiap 5 Menit)',
        ];
    }
}
