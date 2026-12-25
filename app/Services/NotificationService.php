<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\RoleNotification;
use App\Models\Ticket;
use App\Models\UlinNotification;
use App\Models\User;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotificationService
{
    /**
     * Send a personal notification to a specific user (deduplicated).
     */
    public static function sendPersonal(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?int $ticketId = null,
        ?int $incidentId = null,
        string $priority = 'MEDIUM',
        ?string $actionUrl = null,
        ?string $dedupKey = null,
    ): ?UlinNotification {
        if ($dedupKey && UlinNotification::query()->where('user_id', $userId)->where('dedup_key', $dedupKey)->exists()) {
            return null;
        }

        $cleanTitle = UlinPrdService::sanitizeInformativeText($title);
        $cleanMessage = UlinPrdService::sanitizeInformativeText($message);

        $notif = UlinNotification::query()->create([
            'user_id' => $userId,
            'ticket_id' => $ticketId,
            'incident_id' => $incidentId,
            'type' => $type,
            'scope' => 'PERSONAL',
            'priority' => strtoupper($priority),
            'title' => $cleanTitle,
            'message' => $cleanMessage,
            'action_url' => $actionUrl,
            'dedup_key' => $dedupKey,
        ]);

        return $notif;
    }

    /**
     * Send notification to all active users of a specific role (strictly unit-scoped when unitId is provided for unit roles).
     */
    public static function sendToRole(
        string $roleKey,
        string $type,
        string $title,
        string $message,
        ?int $ticketId = null,
        ?int $incidentId = null,
        ?int $unitId = null,
        string $priority = 'MEDIUM',
        ?string $actionUrl = null,
        ?string $dedupKey = null,
    ): int {
        $query = User::query()->where('role_key', $roleKey)->where('is_active', true);
        if ($unitId !== null && in_array($roleKey, ['kepala_unit', 'petugas'], true)) {
            $query->where('unit_id', $unitId);
        }

        $userIds = $query->pluck('id')->all();
        $scope = ($unitId !== null && in_array($roleKey, ['kepala_unit', 'petugas'], true)) ? 'UNIT' : 'ROLE';
        $sent = 0;
        $cleanTitle = UlinPrdService::sanitizeInformativeText($title);
        $cleanMessage = UlinPrdService::sanitizeInformativeText($message);

        if ($userIds !== []) {
            $alreadySentIds = $dedupKey
                ? UlinNotification::query()
                    ->whereIn('user_id', $userIds)
                    ->where('dedup_key', $dedupKey)
                    ->pluck('user_id')
                    ->flip()
                    ->all()
                : [];

            $now = now();
            $upperPriority = strtoupper($priority);
            $rows = [];
            foreach ($userIds as $uid) {
                if (isset($alreadySentIds[$uid])) {
                    continue;
                }
                $rows[] = [
                    'user_id' => $uid,
                    'ticket_id' => $ticketId,
                    'incident_id' => $incidentId,
                    'type' => $type,
                    'scope' => $scope,
                    'priority' => $upperPriority,
                    'role_key' => $roleKey,
                    'unit_id' => $unitId,
                    'title' => $cleanTitle,
                    'message' => $cleanMessage,
                    'action_url' => $actionUrl,
                    'dedup_key' => $dedupKey,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                UlinNotification::query()->insert($rows);
                $sent = count($rows);
            }
        }

        RoleNotification::query()->create([
            'role_key' => $roleKey,
            'title' => $cleanTitle,
            'detail' => $cleanMessage,
        ]);

        return $sent;
    }

    /**
     * Broadcast an active verified incident alert to all active users.
     */
    public static function broadcastIncident(Incident $incident): void
    {
        $dedup = "incident-broadcast-{$incident->id}-{$incident->status}";
        $severityLabel = UlinPrdService::humanUrgency((string) $incident->severity_level);
        $title = "Siaga Insiden {$severityLabel}: {$incident->title}";
        $message = "{$incident->type} — {$incident->description}";
        $url = route('panel.pengajuan');

        $userIds = User::query()->where('is_active', true)->pluck('id')->all();
        $now = now();
        if ($userIds !== []) {
            $alreadySentIds = UlinNotification::query()
                ->whereIn('user_id', $userIds)
                ->where('dedup_key', $dedup)
                ->pluck('user_id')
                ->flip()
                ->all();

            $rows = [];
            $upperSev = strtoupper($incident->severity_level);
            foreach ($userIds as $uid) {
                if (isset($alreadySentIds[$uid])) {
                    continue;
                }
                $rows[] = [
                    'user_id' => $uid,
                    'incident_id' => $incident->id,
                    'type' => 'INCIDENT_BROADCAST',
                    'scope' => 'BROADCAST',
                    'priority' => $upperSev,
                    'title' => $title,
                    'message' => $message,
                    'action_url' => $url,
                    'dedup_key' => $dedup,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($rows !== []) {
                UlinNotification::query()->insert($rows);
            }
        }

        $roleRows = [];
        foreach (array_keys(UlinAuthService::roleDefinitions()) as $roleKey) {
            $roleRows[] = [
                'role_key' => $roleKey,
                'title' => $title,
                'detail' => $message,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if ($roleRows !== []) {
            RoleNotification::query()->insert($roleRows);
        }
    }

    /**
     * Latest notifications for the dropdown (max 5 within 14 days, strictly personal to user_id).
     *
     * @return array{unread_count: int, items: array<int, array<string, mixed>>}
     */
    public static function dropdownForUser(int $userId): array
    {
        $twoWeeksAgo = now()->subDays(14);
        $nowTs = time();

        $baseQuery = UlinNotification::query()
            ->where('user_id', $userId)
            ->where('created_at', '>=', $twoWeeksAgo);

        $unreadCount = (clone $baseQuery)->whereNull('read_at')->count();

        $items = (clone $baseQuery)
            ->with('ticket')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (UlinNotification $n) use ($nowTs): array {
                $ts = $n->created_at?->timestamp ?? $nowTs;
                $url = $n->action_url ?: ($n->ticket ? route('panel.pelacakan.detail', $n->ticket->ticket_code) : route('panel.notifikasi.riwayat'));

                return [
                    'id' => $n->id,
                    'title' => UlinPrdService::sanitizeInformativeText($n->title),
                    'detail' => UlinPrdService::sanitizeInformativeText($n->message),
                    'type' => $n->type,
                    'scope' => $n->scope ?? 'PERSONAL',
                    'priority' => $n->priority ?? 'MEDIUM',
                    'is_read' => $n->read_at !== null,
                    'action_url' => $url,
                    'timestamp' => $ts,
                    'time' => self::formatRelativeTimeId($ts, $nowTs),
                    'date_label' => $n->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') ?? '-',
                    'time_label' => $n->created_at?->timezone('Asia/Jakarta')->format('H:i').' WIB',
                ];
            })
            ->all();

        return [
            'unread_count' => $unreadCount,
            'items' => $items,
        ];
    }

    public static function paginateHistoryForUser(int $userId, ?string $category = null, ?string $readState = null): LengthAwarePaginator
    {
        $query = UlinNotification::query()
            ->with(['ticket', 'incident'])
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($category && $category !== 'ALL') {
            $query->where('type', $category);
        }

        if ($readState === 'unread') {
            $query->whereNull('read_at');
        } elseif ($readState === 'read') {
            $query->whereNotNull('read_at');
        }

        return $query->paginate(4)->withQueryString();
    }

    public static function markRead(int $notificationId, int $userId): bool
    {
        $notif = UlinNotification::query()
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->first();

        if (! $notif) {
            return false;
        }

        if ($notif->read_at === null) {
            $notif->update(['read_at' => now()]);
        }

        return true;
    }

    public static function markAllRead(int $userId): int
    {
        return UlinNotification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public static function formatRelativeTimeId(int $timestamp, ?int $now = null): string
    {
        $diff = max(1, ($now ?? time()) - $timestamp);

        if ($diff < 60) {
            return "{$diff} detik yang lalu";
        }
        if ($diff < 3600) {
            $minutes = intdiv($diff, 60);

            return "{$minutes} menit yang lalu";
        }
        if ($diff < 86400) {
            $hours = intdiv($diff, 3600);

            return "{$hours} jam yang lalu";
        }

        $days = min(14, intdiv($diff, 86400));

        return "{$days} hari yang lalu";
    }

    /**
     * Generate structured, audit-aligned notifications from existing workflow records
     * with timestamps matching actual incident, report, and ticket milestones.
     */
    public static function syncFromExistingWorkflowData(): int
    {
        $created = 0;
        $usersByRole = User::query()
            ->where('is_active', true)
            ->get()
            ->groupBy('role_key');

        $upsert = static function (array $payload) use (&$created, $usersByRole): void {
            $roleKey = $payload['role_key'];
            $targetUserId = $payload['user_id'] ?? $usersByRole->get($roleKey)?->first()?->id;
            if (! $targetUserId) {
                return;
            }

            $ts = $payload['occurred_at'] ?? now();
            $existing = UlinNotification::query()
                ->where('user_id', $targetUserId)
                ->where('dedup_key', $payload['dedup_key'])
                ->first();

            if ($existing) {
                $existing->timestamps = false;
                $existing->update([
                    'role_key' => $roleKey,
                    'ticket_id' => $payload['ticket_id'] ?? $existing->ticket_id,
                    'incident_id' => $payload['incident_id'] ?? $existing->incident_id,
                    'type' => $payload['type'],
                    'scope' => $payload['scope'] ?? 'ROLE',
                    'priority' => $payload['priority'] ?? 'MEDIUM',
                    'title' => $payload['title'],
                    'message' => $payload['message'],
                    'action_url' => $payload['action_url'] ?? $existing->action_url,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);

                return;
            }

            $notif = new UlinNotification([
                'user_id' => $targetUserId,
                'role_key' => $roleKey,
                'ticket_id' => $payload['ticket_id'] ?? null,
                'incident_id' => $payload['incident_id'] ?? null,
                'type' => $payload['type'],
                'scope' => $payload['scope'] ?? 'ROLE',
                'priority' => $payload['priority'] ?? 'MEDIUM',
                'title' => $payload['title'],
                'message' => $payload['message'],
                'action_url' => $payload['action_url'] ?? null,
                'dedup_key' => $payload['dedup_key'],
                'read_at' => $payload['read_at'] ?? null,
            ]);
            $notif->timestamps = false;
            $notif->created_at = $ts;
            $notif->updated_at = $ts;
            $notif->save();
            $created++;
        };

        foreach (Incident::query()->orderByDesc('started_at')->limit(6)->get() as $inc) {
            $incTime = $inc->started_at ?? $inc->created_at ?? now();
            $statusLabel = UlinPrdService::incidentStatusLabel($inc->status);
            $code = $inc->code ?: "INC-{$inc->id}";

            $upsert([
                'dedup_key' => "audit-sync-inc-admin-{$inc->id}",
                'role_key' => 'super_admin',
                'incident_id' => $inc->id,
                'type' => 'INCIDENT_BROADCAST',
                'scope' => 'ROLE',
                'priority' => $inc->severity_level ?? 'HIGH',
                'title' => "Audit Insiden {$code}: {$inc->title}",
                'message' => "Status {$statusLabel} · Wilayah: {$inc->affected_area}. Pantau kepatuhan batas waktu layanan & distribusi unit.",
                'action_url' => route('panel.dashboard', ['incident_id' => $inc->id], false),
                'occurred_at' => $incTime,
            ]);
        }

        foreach (IncidentReport::query()->where('status', 'PENDING_VERIFICATION')->orderByDesc('created_at')->limit(5)->get() as $rep) {
            $upsert([
                'dedup_key' => "audit-sync-rep-{$rep->id}",
                'role_key' => 'verifikator',
                'type' => 'TRIAGE_REQUIRED',
                'scope' => 'ROLE',
                'priority' => $rep->severity_level ?? 'HIGH',
                'title' => "Verifikasi Kejadian Baru: {$rep->report_code}",
                'message' => "{$rep->title} di {$rep->location_text} menunggu verifikasi & routing Operator Posko.",
                'action_url' => route('panel.verifikasi-triase', ['report_id' => $rep->id], false),
                'occurred_at' => $rep->created_at ?? now(),
            ]);
        }

        $tickets = Ticket::query()->with(['assignedUnit', 'incident', 'requester'])->orderByDesc('updated_at')->limit(15)->get();
        foreach ($tickets as $t) {
            $unitName = $t->assignedUnit?->name ?? 'Unit Terkait';
            $detailUrl = route('panel.pelacakan.detail', $t->ticket_code, false);

            if ($t->status === 'OPEN') {
                $upsert([
                    'dedup_key' => "audit-sync-tkt-open-{$t->id}",
                    'role_key' => 'verifikator',
                    'ticket_id' => $t->id,
                    'incident_id' => $t->incident_id,
                    'type' => 'TRIAGE_REQUIRED',
                    'scope' => 'ROLE',
                    'priority' => $t->urgency_level,
                    'title' => "Triase Permohonan: {$t->ticket_code}",
                    'message' => "{$t->title} ({$unitName}) menunggu validasi urgensi & penerusan ke Kepala Unit.",
                    'action_url' => route('panel.verifikasi-triase', [], false),
                    'occurred_at' => $t->created_at ?? now(),
                ]);
            } elseif ($t->status === 'IN_APPROVAL') {
                $targetRole = $t->approval_step === 2 ? 'pimpinan' : 'kepala_unit';
                $stageLabel = $t->approval_step === 2 ? 'Persetujuan Pimpinan (Tahap 2)' : 'Persetujuan Kepala Unit (Tahap 1)';
                $upsert([
                    'dedup_key' => "audit-sync-tkt-app-{$t->id}-s{$t->approval_step}",
                    'role_key' => $targetRole,
                    'ticket_id' => $t->id,
                    'incident_id' => $t->incident_id,
                    'type' => $t->escalated_at ? 'ESCALATED' : 'APPROVAL_QUEUE',
                    'scope' => 'ROLE',
                    'priority' => $t->urgency_level,
                    'title' => ($t->escalated_at ? 'Eskalasi Darurat: ' : "{$stageLabel}: ").$t->ticket_code,
                    'message' => "{$t->title} ({$unitName}) menunggu keputusan persetujuan.",
                    'action_url' => route('panel.persetujuan', [], false),
                    'occurred_at' => $t->escalated_at ?? $t->updated_at ?? $t->created_at ?? now(),
                ]);
            } elseif (in_array($t->status, ['QUEUED', 'IN_PROGRESS'], true)) {
                $upsert([
                    'dedup_key' => "audit-sync-tkt-exec-{$t->id}",
                    'role_key' => 'petugas',
                    'ticket_id' => $t->id,
                    'incident_id' => $t->incident_id,
                    'type' => 'EXECUTOR_QUEUE',
                    'scope' => 'ROLE',
                    'priority' => $t->urgency_level,
                    'title' => ($t->status === 'QUEUED' ? 'Antrean Unit Siap Dikerjakan: ' : 'Sedang Dikerjakan: ').$t->ticket_code,
                    'message' => "{$t->title} di {$t->location} ({$unitName}).",
                    'action_url' => route('panel.tindak-lanjut', [], false),
                    'occurred_at' => $t->claimed_at ?? $t->updated_at ?? $t->created_at ?? now(),
                ]);
            } elseif ($t->status === 'VERIFICATION') {
                $upsert([
                    'dedup_key' => "audit-sync-tkt-verif-{$t->id}",
                    'role_key' => 'pemohon',
                    'user_id' => $t->requester_id,
                    'ticket_id' => $t->id,
                    'incident_id' => $t->incident_id,
                    'type' => 'STATUS_CHANGED',
                    'scope' => 'PERSONAL',
                    'priority' => $t->urgency_level,
                    'title' => "Bukti Penyelesaian Siap Dikonfirmasi: {$t->ticket_code}",
                    'message' => "Petugas telah mengunggah bukti realisasi untuk {$t->title}. Mohon periksa dan konfirmasi.",
                    'action_url' => $detailUrl,
                    'occurred_at' => $t->resolved_at ?? $t->updated_at ?? now(),
                ]);
            } elseif ($t->status === 'CLOSED') {
                $upsert([
                    'dedup_key' => "audit-sync-tkt-closed-{$t->id}",
                    'role_key' => 'super_admin',
                    'ticket_id' => $t->id,
                    'incident_id' => $t->incident_id,
                    'type' => 'STATUS_CHANGED',
                    'scope' => 'ROLE',
                    'priority' => $t->urgency_level,
                    'title' => "Audit Selesai: {$t->ticket_code}",
                    'message' => "{$t->title} ({$unitName}) telah selesai dan terkonfirmasi dalam jejak audit.",
                    'action_url' => $detailUrl,
                    'occurred_at' => $t->closed_at ?? $t->updated_at ?? now(),
                    'read_at' => $t->closed_at ?? $t->updated_at ?? now(),
                ]);
            }

            if ($t->requester_id && in_array($t->status, ['IN_APPROVAL', 'QUEUED', 'IN_PROGRESS'], true)) {
                $upsert([
                    'dedup_key' => "audit-sync-tkt-pemohon-{$t->id}-{$t->status}",
                    'role_key' => 'pemohon',
                    'user_id' => $t->requester_id,
                    'ticket_id' => $t->id,
                    'incident_id' => $t->incident_id,
                    'type' => 'STATUS_CHANGED',
                    'scope' => 'PERSONAL',
                    'priority' => $t->urgency_level,
                    'title' => "Pembaruan Progres: {$t->ticket_code}",
                    'message' => "{$t->title} saat ini berstatus ".UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision, $t->sub_status).'.',
                    'action_url' => $detailUrl,
                    'occurred_at' => $t->updated_at ?? $t->created_at ?? now(),
                ]);
            }
        }

        return $created;
    }
}
