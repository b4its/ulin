<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\RoleNotification;
use App\Models\UlinNotification;
use App\Models\User;
use App\Support\UlinAuthService;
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

        $notif = UlinNotification::query()->create([
            'user_id' => $userId,
            'ticket_id' => $ticketId,
            'incident_id' => $incidentId,
            'type' => $type,
            'scope' => 'PERSONAL',
            'priority' => strtoupper($priority),
            'title' => $title,
            'message' => $message,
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

        $users = $query->get();
        $scope = ($unitId !== null && in_array($roleKey, ['kepala_unit', 'petugas'], true)) ? 'UNIT' : 'ROLE';
        $sent = 0;

        foreach ($users as $user) {
            if ($dedupKey && UlinNotification::query()->where('user_id', $user->id)->where('dedup_key', $dedupKey)->exists()) {
                continue;
            }
            UlinNotification::query()->create([
                'user_id' => $user->id,
                'ticket_id' => $ticketId,
                'incident_id' => $incidentId,
                'type' => $type,
                'scope' => $scope,
                'priority' => strtoupper($priority),
                'role_key' => $roleKey,
                'unit_id' => $unitId,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
                'dedup_key' => $dedupKey,
            ]);
            $sent++;
        }

        RoleNotification::query()->create([
            'role_key' => $roleKey,
            'title' => $title,
            'detail' => $message,
        ]);

        return $sent;
    }

    /**
     * Broadcast an active verified incident alert to all active users.
     */
    public static function broadcastIncident(Incident $incident): void
    {
        $dedup = "incident-broadcast-{$incident->id}-{$incident->status}";
        $title = "Siaga Insiden {$incident->severity_level}: {$incident->title}";
        $message = "{$incident->type} — {$incident->description}";
        $url = route('panel.pengajuan');

        foreach (User::query()->where('is_active', true)->get() as $user) {
            if (UlinNotification::query()->where('user_id', $user->id)->where('dedup_key', $dedup)->exists()) {
                continue;
            }
            UlinNotification::query()->create([
                'user_id' => $user->id,
                'incident_id' => $incident->id,
                'type' => 'INCIDENT_BROADCAST',
                'scope' => 'BROADCAST',
                'priority' => strtoupper($incident->severity_level),
                'title' => $title,
                'message' => $message,
                'action_url' => $url,
                'dedup_key' => $dedup,
            ]);
        }

        foreach (array_keys(UlinAuthService::roleDefinitions()) as $roleKey) {
            RoleNotification::query()->create([
                'role_key' => $roleKey,
                'title' => $title,
                'detail' => $message,
            ]);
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
                    'title' => $n->title,
                    'detail' => $n->message,
                    'type' => $n->type,
                    'scope' => $n->scope ?? 'PERSONAL',
                    'priority' => $n->priority ?? 'MEDIUM',
                    'is_read' => $n->read_at !== null,
                    'action_url' => $url,
                    'timestamp' => $ts,
                    'time' => self::formatRelativeTimeId($ts, $nowTs),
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

        return $query->paginate(12)->withQueryString();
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
}
