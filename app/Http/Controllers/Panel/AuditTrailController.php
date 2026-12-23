<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\TicketLog;
use App\Support\UlinPrdService;
use App\Support\UlinWorkflowStore;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $query = trim((string) $request->query('q', ''));
        $filter = $request->query('filter', '');

        $ticketLogs = TicketLog::query()
            ->with(['ticket', 'actor'])
            ->orderByDesc('id')
            ->get()
            ->map(function (TicketLog $log): array {
                $cat = match (true) {
                    str_contains($log->action, 'APPROVE') || str_contains($log->action, 'REJECT') || str_contains($log->action, 'REVISION') => 'keputusan',
                    $log->action === 'RESOLVE' => 'bukti',
                    default => 'pengajuan',
                };

                return [
                    'time' => $log->created_at?->timezone('Asia/Jakarta')->format('d/m H.i') ?? '-',
                    'reference' => $log->ticket?->ticket_code ?? '-',
                    'activity' => UlinPrdService::humanAction($log->action),
                    'from_label' => $log->from_status ? UlinPrdService::statusLabel($log->from_status) : 'Baru',
                    'to_label' => UlinPrdService::statusLabel($log->to_status),
                    'actor' => $log->actor?->name ?? 'Sistem',
                    'note' => $log->note ?? '-',
                    'category' => $cat,
                ];
            })
            ->all();

        $legacyAudits = UlinWorkflowStore::allAudits();
        $logs = array_merge($ticketLogs, $legacyAudits);

        if ($query !== '') {
            $normalized = strtoupper($query);
            $logs = array_values(array_filter($logs, function (array $row) use ($normalized, $query): bool {
                return str_contains(strtoupper($row['reference']), $normalized)
                    || str_contains(strtolower($row['activity']), strtolower($query))
                    || str_contains(strtolower($row['actor']), strtolower($query))
                    || str_contains(strtolower($row['note']), strtolower($query));
            }));
        }

        if ($filter === 'keputusan_bukti') {
            $logs = array_values(array_filter($logs, function (array $row): bool {
                return in_array($row['category'], ['keputusan', 'bukti'], true);
            }));
        }

        return view('panel.audit-trail', [
            'logs' => $logs,
            'query' => $query,
            'filter' => $filter,
        ]);
    }
}
