<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\Ticket;
use App\Models\Unit;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        UlinPrdService::autoCloseStaleResolved();
        $user = UlinAuthService::activeUser();
        $incidents = Incident::query()->orderByDesc('id')->get();
        $incidentId = $request->query('incident_id');

        $ticketQuery = Ticket::query()->with(['incident', 'assignedUnit', 'serviceCategory', 'requester']);
        if ($incidentId) {
            $ticketQuery->where('incident_id', (int) $incidentId);
        }
        if (UlinAuthService::canonicalRole($user['role_key']) === 'requester') {
            $ticketQuery->where('requester_id', (int) $user['id']);
        }

        $tickets = $ticketQuery->orderByDesc('id')->get();
        foreach ($tickets as $t) {
            UlinPrdService::slaMeta($t);
        }

        $total = $tickets->count();
        $criticalActive = $tickets->where('urgency_level', 'CRITICAL')->whereNotIn('status', ['VERIFICATION', 'CLOSED', 'REJECTED'])->count();
        $inProgressCount = $tickets->whereIn('status', ['OPEN', 'IN_APPROVAL', 'QUEUED', 'IN_PROGRESS'])->count();
        $completedCount = $tickets->whereIn('status', ['VERIFICATION', 'CLOSED'])->count();

        $slaCompliant = $tickets->whereIn('status', ['VERIFICATION', 'CLOSED'])->where('is_sla_breached', false)->count();
        $slaComplianceRate = $completedCount > 0 ? round(($slaCompliant / $completedCount) * 100) : 100;

        $resolvedWithTimes = $tickets->filter(fn (Ticket $t): bool => $t->resolved_at !== null && $t->created_at !== null);
        $avgResolutionHours = $resolvedWithTimes->isNotEmpty()
            ? round($resolvedWithTimes->avg(fn (Ticket $t): float => max(0, $t->created_at->diffInMinutes($t->resolved_at, false)) / 60), 1)
            : 0.0;

        $statusBreakdown = $tickets->groupBy('status')->map->count()->all();
        $unitWorkload = Unit::query()->orderBy('id')->get()->map(function (Unit $unit) use ($tickets): array {
            $unitTickets = $tickets->where('assigned_unit_id', $unit->id);
            $active = $unitTickets->whereNotIn('status', ['VERIFICATION', 'CLOSED', 'REJECTED'])->count();
            $breached = $unitTickets->where('is_sla_breached', true)->count();

            return [
                'name' => $unit->name,
                'code' => $unit->code,
                'total' => $unitTickets->count(),
                'active' => $active,
                'breached' => $breached,
            ];
        })->all();

        $priorityQueue = UlinPrdService::sortPriorityQueue($tickets->whereNotIn('status', ['CLOSED', 'REJECTED']))->take(8);

        return view('panel.dashboard', [
            'incidents' => $incidents,
            'selectedIncidentId' => $incidentId,
            'total' => $total,
            'criticalActive' => $criticalActive,
            'inProgressCount' => $inProgressCount,
            'completedCount' => $completedCount,
            'slaComplianceRate' => $slaComplianceRate,
            'avgResolutionHours' => $avgResolutionHours,
            'statusBreakdown' => $statusBreakdown,
            'unitWorkload' => $unitWorkload,
            'priorityQueue' => $priorityQueue,
            'tickets' => $tickets,
            'user' => $user,
        ]);
    }

    public function exportCsv(Request $request): Response
    {
        UlinPrdService::ensureSeeded();
        $incidentId = $request->query('incident_id');

        $query = Ticket::query()->with(['incident', 'assignedUnit', 'serviceCategory', 'requester']);
        if ($incidentId) {
            $query->where('incident_id', (int) $incidentId);
        }
        $tickets = $query->orderBy('id')->get();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Kode Tiket', 'Insiden', 'Judul', 'Kategori', 'Unit Tujuan', 'Urgensi', 'Status', 'Lokasi', 'Pemohon', 'Tenggat SLA', 'Breached']);
        foreach ($tickets as $t) {
            fputcsv($handle, [
                $t->ticket_code,
                $t->incident?->title ?? '-',
                $t->title,
                $t->serviceCategory?->name ?? '-',
                $t->assignedUnit?->name ?? '-',
                $t->urgency_level,
                $t->status,
                $t->location,
                $t->requester?->name ?? '-',
                $t->sla_due_at?->format('Y-m-d H:i') ?? '-',
                $t->is_sla_breached ? 'YA' : 'TIDAK',
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-insiden-ulin.csv"',
        ]);
    }

    public function map(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $priority = strtoupper(trim((string) $request->query('prioritas', 'SEMUA')));
        $allTickets = Ticket::query()->with(['assignedUnit', 'incident', 'assignedExecutor', 'requester'])->orderByDesc('id')->get();

        $filtered = $priority === 'SEMUA'
            ? $allTickets
            : $allTickets->where('urgency_level', $priority)->values();

        $mapPoints = $filtered->map(function (Ticket $t): array {
            $sla = UlinPrdService::slaMeta($t);

            return [
                'code' => $t->ticket_code,
                'title' => $t->title,
                'location' => $t->location,
                'incident' => $t->incident?->title ?? '-',
                'priority' => UlinPrdService::URGENCY_LABELS[$t->urgency_level] ?? $t->urgency_level,
                'urgency_level' => $t->urgency_level,
                'status' => UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision),
                'remaining' => $sla['label'],
                'unit' => $t->assignedUnit?->name ?? '-',
                'current_handler' => $t->assignedExecutor?->name ?? ($t->assignedUnit?->name ?? '-'),
                'lat' => (float) ($t->lat ?? -6.8915),
                'lng' => (float) ($t->lng ?? 107.6107),
                'detail_url' => route('panel.pelacakan.detail', $t->ticket_code),
            ];
        })->all();

        return view('panel.peta-respons', [
            'tickets' => $filtered,
            'mapPoints' => $mapPoints,
            'selectedPriority' => $priority,
        ]);
    }
}
