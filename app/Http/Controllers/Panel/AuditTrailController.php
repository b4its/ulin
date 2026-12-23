<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\TicketLog;
use App\Support\UlinAuthService;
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
        $roles = UlinAuthService::roleDefinitions();

        $ticketLogs = TicketLog::query()
            ->with(['ticket.assignedUnit', 'ticket.incident', 'actor'])
            ->orderByDesc('id')
            ->get()
            ->map(function (TicketLog $log) use ($roles): array {
                $cat = match (true) {
                    str_contains($log->action, 'APPROVE') || str_contains($log->action, 'REJECT') || str_contains($log->action, 'REVISION') => 'keputusan',
                    $log->action === 'RESOLVE' => 'bukti',
                    default => 'pengajuan',
                };

                $dt = $log->created_at?->timezone('Asia/Jakarta')->locale('id');
                $actorRole = $log->actor?->role_key ? ($roles[$log->actor->role_key]['label'] ?? $log->actor->role_key) : 'Sistem Otomatis';
                $unitName = $log->ticket?->assignedUnit?->name ?? 'Pusat Kendali';

                return [
                    'date' => $dt ? $dt->translatedFormat('d M Y') : now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y'),
                    'clock' => $dt ? $dt->format('H.i').' WIB' : now('Asia/Jakarta')->format('H.i').' WIB',
                    'reference' => $log->ticket?->ticket_code ?? '-',
                    'ticket_title' => $log->ticket?->title ?? 'Aktivitas Operasional',
                    'incident_id' => $log->ticket?->incident_id,
                    'incident_title' => $log->ticket?->incident?->title ?? 'Operasional Umum',
                    'source' => "Riwayat Permohonan · {$unitName}",
                    'activity' => UlinPrdService::humanAction($log->action),
                    'from_label' => $log->from_status ? UlinPrdService::statusLabel($log->from_status) : 'Baru',
                    'to_label' => UlinPrdService::statusLabel($log->to_status),
                    'actor' => $log->actor?->name ?? 'Sistem',
                    'actor_role' => $actorRole,
                    'note' => $log->note ?? '-',
                    'category' => $cat,
                ];
            })
            ->all();

        $legacyAudits = array_map(function (array $row): array {
            return [
                'date' => now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y'),
                'clock' => ($row['time'] ?? '08.00').' WIB',
                'reference' => $row['reference'] ?? '-',
                'ticket_title' => 'Catatan Operasional Sistem',
                'incident_id' => null,
                'incident_title' => 'Operasional Umum',
                'source' => 'Log Sistem ULin',
                'activity' => $row['activity'] ?? '-',
                'from_label' => '',
                'to_label' => '',
                'actor' => $row['actor'] ?? 'Sistem',
                'actor_role' => 'Operasional',
                'note' => $row['note'] ?? '-',
                'category' => $row['category'] ?? 'pengajuan',
            ];
        }, UlinWorkflowStore::allAudits());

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
