<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\Unit;
use App\Support\UlinAuthService;
use App\Support\UlinDesignSettings;
use App\Support\UlinPrdService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $canonical = UlinAuthService::canonicalRole($user['role_key']);

        $filters = [
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
            'incident_id' => (string) $request->query('incident_id', ''),
            'unit_id' => (string) $request->query('unit_id', ''),
            'category_id' => (string) $request->query('category_id', ''),
            'status' => (string) $request->query('status', ''),
            'urgency' => (string) $request->query('urgency', ''),
            'sla' => (string) $request->query('sla', ''),
        ];

        $tickets = $this->filteredQuery($user, $filters)->orderByDesc('id')->get();

        $total = $tickets->count();
        $evaluableSla = $tickets->whereIn('status', ['VERIFICATION', 'CLOSED']);
        $slaCompliant = $evaluableSla->where('is_sla_breached', false)->count();
        $slaRate = $evaluableSla->count() > 0 ? (int) round(($slaCompliant / $evaluableSla->count()) * 100) : null;

        $responseSamples = $tickets->filter(fn (Ticket $t): bool => $t->started_at !== null && $t->created_at !== null);
        $avgResponseHours = $responseSamples->isNotEmpty()
            ? round($responseSamples->avg(fn (Ticket $t): float => max(0, $t->created_at->diffInMinutes($t->started_at, false)) / 60), 1)
            : null;

        $resolutionSamples = $tickets->filter(fn (Ticket $t): bool => $t->resolved_at !== null && $t->created_at !== null);
        $avgResolutionHours = $resolutionSamples->isNotEmpty()
            ? round($resolutionSamples->avg(fn (Ticket $t): float => max(0, $t->created_at->diffInMinutes($t->resolved_at, false)) / 60), 1)
            : null;

        $reopenCount = (int) $tickets->sum('reopened_count');
        $breachedCount = $tickets->where('is_sla_breached', true)->count();

        // Measurable SDG alignment indicators from actual DB records
        $sdgMetrics = [
            'sdg4_dispensations' => $tickets->filter(fn (Ticket $t): bool => str_contains(strtolower($t->serviceCategory?->name ?? ''), 'dispensasi'))->count(),
            'sdg11_safe_facilities' => $tickets->filter(fn (Ticket $t): bool => str_contains(strtolower($t->serviceCategory?->name ?? ''), 'fasilitas'))->count(),
            'sdg13_climate_health' => $tickets->filter(fn (Ticket $t): bool => str_contains(strtolower($t->serviceCategory?->name ?? ''), 'logistik'))->count(),
            'sdg16_sla_compliance' => $slaRate,
        ];

        return view('panel.laporan', [
            'tickets' => $tickets,
            'filters' => $filters,
            'incidents' => Incident::query()->orderByDesc('id')->get(),
            'units' => in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)
                ? Unit::query()->orderBy('id')->get()
                : Unit::query()->where('id', (int) ($user['unit_id'] ?? 0))->get(),
            'categories' => ServiceCategory::query()->orderBy('id')->get(),
            'metrics' => [
                'total' => $total,
                'sla_rate' => $slaRate,
                'avg_response_hours' => $avgResponseHours,
                'avg_resolution_hours' => $avgResolutionHours,
                'reopen_count' => $reopenCount,
                'breached_count' => $breachedCount,
            ],
            'sdgMetrics' => $sdgMetrics,
        ]);
    }

    public function exportCsv(Request $request): Response
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $filters = [
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
            'incident_id' => (string) $request->query('incident_id', ''),
            'unit_id' => (string) $request->query('unit_id', ''),
            'category_id' => (string) $request->query('category_id', ''),
            'status' => (string) $request->query('status', ''),
            'urgency' => (string) $request->query('urgency', ''),
            'sla' => (string) $request->query('sla', ''),
        ];

        $tickets = $this->filteredQuery($user, $filters)->orderBy('id')->get();
        $tz = UlinDesignSettings::timezone();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'Kode Tiket',
            'Insiden',
            'Judul',
            'Kategori',
            'Unit',
            'Urgensi',
            'Status',
            'Batas Waktu Terlewati',
            'Jumlah Sanggahan',
            'Waktu Pengajuan',
            'Waktu Selesai',
        ]);

        foreach ($tickets as $t) {
            fputcsv($handle, [
                DashboardController::sanitizeCsvCell($t->ticket_code),
                DashboardController::sanitizeCsvCell($t->incident?->title ?? '-'),
                DashboardController::sanitizeCsvCell($t->title),
                DashboardController::sanitizeCsvCell($t->serviceCategory?->name ?? '-'),
                DashboardController::sanitizeCsvCell($t->assignedUnit?->name ?? '-'),
                DashboardController::sanitizeCsvCell($t->urgency_level),
                DashboardController::sanitizeCsvCell(UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision, $t->sub_status)),
                $t->is_sla_breached ? 'YA' : 'TIDAK',
                (string) $t->reopened_count,
                $t->created_at?->copy()->timezone($tz)->format('Y-m-d H:i') ?? '-',
                $t->closed_at?->copy()->timezone($tz)->format('Y-m-d H:i') ?? '-',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-evaluasi-ulin.csv"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function filteredQuery(array $user, array $filters): Builder
    {
        $canonical = UlinAuthService::canonicalRole($user['role_key']);
        $query = Ticket::query()->with(['incident', 'serviceCategory', 'assignedUnit', 'requester']);

        if ($canonical === 'requester') {
            $query->where('requester_id', (int) $user['id']);
        } elseif (in_array($canonical, ['approver_l1', 'executor'], true)) {
            $query->where('assigned_unit_id', (int) ($user['unit_id'] ?? 0));
        }

        if ($filters['from'] !== '') {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if ($filters['to'] !== '') {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
        if ($filters['incident_id'] !== '') {
            $query->where('incident_id', (int) $filters['incident_id']);
        }
        if ($filters['unit_id'] !== '' && in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)) {
            $query->where('assigned_unit_id', (int) $filters['unit_id']);
        }
        if ($filters['category_id'] !== '') {
            $query->where('service_category_id', (int) $filters['category_id']);
        }
        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }
        if ($filters['urgency'] !== '') {
            $query->where('urgency_level', $filters['urgency']);
        }
        if ($filters['sla'] === 'breached') {
            $query->where('is_sla_breached', true);
        } elseif ($filters['sla'] === 'compliant') {
            $query->where('is_sla_breached', false);
        }

        return $query;
    }
}
