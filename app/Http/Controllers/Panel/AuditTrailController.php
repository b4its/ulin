<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\TicketLog;
use App\Services\AuditService;
use App\Support\UlinAuthService;
use App\Support\UlinDesignSettings;
use App\Support\UlinPrdService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();
        $canonical = UlinAuthService::canonicalRole($user['role_key']);

        $query = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', '');
        $roles = UlinAuthService::roleDefinitions();
        $tz = UlinDesignSettings::timezone();

        $visibleCodes = AuditService::visibleTicketCodesForUser($user);
        $visibleReportCodes = AuditService::visibleReportCodesForUser($user);

        $ticketLogsQuery = TicketLog::query()
            ->with(['ticket.assignedUnit', 'ticket.incident', 'actor'])
            ->orderByDesc('id');

        if ($visibleCodes !== null) {
            $ticketLogsQuery->whereHas('ticket', fn ($q) => $q->whereIn('ticket_code', $visibleCodes));
        }

        $ticketLogs = $ticketLogsQuery->get()->map(function (TicketLog $log) use ($roles, $tz): array {
            $cat = match (true) {
                str_contains($log->action, 'APPROVE') || str_contains($log->action, 'REJECT') || str_contains($log->action, 'REVISION') => 'keputusan',
                $log->action === 'RESOLVE' => 'bukti',
                default => 'pengajuan',
            };

            $dt = $log->created_at?->copy()->timezone($tz)->locale('id');
            $actorRole = $log->actor_role ?: ($log->actor?->role_key ? ($roles[$log->actor->role_key]['label'] ?? $log->actor->role_key) : 'Sistem Otomatis');
            $unitName = $log->ticket?->assignedUnit?->name ?? 'Pusat Kendali';

            return [
                'sort_ts' => $dt ? $dt->timestamp : 0,
                'date' => $dt ? $dt->translatedFormat('d M Y') : now($tz)->locale('id')->translatedFormat('d M Y'),
                'clock' => $dt ? $dt->format('H.i').' WIB' : now($tz)->format('H.i').' WIB',
                'reference' => $log->ticket?->ticket_code ?? '-',
                'ticket_title' => $log->ticket?->title ?? 'Aktivitas Operasional',
                'incident_id' => $log->ticket?->incident_id,
                'incident_title' => $log->ticket?->incident?->title ?? 'Operasional Umum',
                'source' => "Riwayat Permohonan · {$unitName}",
                'activity' => UlinPrdService::sanitizeInformativeText(UlinPrdService::humanAction($log->action)),
                'from_label' => $log->from_status ? UlinPrdService::statusLabel($log->from_status) : 'Baru',
                'to_label' => UlinPrdService::statusLabel($log->to_status),
                'actor' => $log->actor?->name ?? 'Sistem',
                'actor_role' => UlinPrdService::sanitizeInformativeText($actorRole),
                'note' => UlinPrdService::sanitizeInformativeText($log->note ?? '-'),
                'reason' => $log->reason ? UlinPrdService::sanitizeInformativeText($log->reason) : null,
                'category' => $cat,
            ];
        })->all();

        $auditQuery = AuditLog::query()->orderByDesc('id');
        if ($visibleCodes !== null) {
            $visibleRefs = $visibleCodes->merge($visibleReportCodes ?? collect())->unique()->values();
            $auditQuery->where(function ($q) use ($visibleRefs, $user): void {
                $q->whereIn('reference', $visibleRefs)
                    ->orWhere('actor_id', (int) $user['id']);
            });
        }

        $systemAudits = $auditQuery->get()->map(function (AuditLog $row) use ($tz): array {
            $dt = ($row->occurred_at ?? $row->created_at)?->copy()->timezone($tz)->locale('id');

            return [
                'sort_ts' => $dt ? $dt->timestamp : 0,
                'date' => $dt ? $dt->translatedFormat('d M Y') : now($tz)->locale('id')->translatedFormat('d M Y'),
                'clock' => $row->logged_time ? $row->logged_time.' WIB' : ($dt ? $dt->format('H.i').' WIB' : '-'),
                'reference' => $row->reference ?: '-',
                'ticket_title' => $row->object_type ? strtoupper($row->object_type) : 'Catatan Operasional Sistem',
                'incident_id' => null,
                'incident_title' => 'Operasional ULin',
                'source' => 'Audit Sistem',
                'activity' => $row->activity ? UlinPrdService::sanitizeInformativeText($row->activity) : '-',
                'from_label' => '',
                'to_label' => '',
                'actor' => $row->actor ? UlinPrdService::sanitizeInformativeText($row->actor) : 'Sistem',
                'actor_role' => $row->actor_role ? UlinPrdService::sanitizeInformativeText($row->actor_role) : 'Operasional',
                'note' => $row->note ? UlinPrdService::sanitizeInformativeText($row->note) : '-',
                'reason' => $row->reason ? UlinPrdService::sanitizeInformativeText($row->reason) : null,
                'category' => $row->category ?: 'pengajuan',
            ];
        })->all();

        $logs = array_merge($ticketLogs, $systemAudits);
        usort($logs, static fn (array $a, array $b): int => ($b['sort_ts'] ?? 0) <=> ($a['sort_ts'] ?? 0));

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
            'isScoped' => ! in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true),
        ]);
    }
}
