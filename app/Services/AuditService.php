<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\IncidentReport;
use App\Models\Ticket;
use App\Models\User;
use App\Support\UlinAuthService;
use App\Support\UlinDesignSettings;
use Illuminate\Support\Collection;

class AuditService
{
    /**
     * Record an immutable audit trail entry without ever persisting passwords, tokens, or secrets.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(
        string $reference,
        string $activity,
        string $note,
        string $category = 'operasional',
        ?int $actorId = null,
        ?string $actorName = null,
        ?string $actorRole = null,
        ?string $objectType = null,
        ?int $objectId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
    ): AuditLog {
        $tz = UlinDesignSettings::timezone();
        $now = now($tz);

        $actorLabel = $actorName;
        $roleLabel = $actorRole;

        if ($actorId && (! $actorLabel || ! $roleLabel)) {
            $u = User::withTrashed()->find($actorId);
            if ($u) {
                $actorLabel = $actorLabel ?: $u->name;
                $roleLabel = $roleLabel ?: (UlinAuthService::roleDefinitions()[$u->role_key]['label'] ?? $u->role_key);
            }
        }

        return AuditLog::query()->create([
            'actor_id' => $actorId,
            'reference' => $reference,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'activity' => $activity,
            'actor' => $actorLabel ?: 'Sistem Otomatis',
            'actor_role' => $roleLabel ?: 'Sistem',
            'note' => $note,
            'before_values' => self::redactSensitive($before),
            'after_values' => self::redactSensitive($after),
            'reason' => $reason,
            'category' => $category,
            'logged_time' => $now->format('H.i'),
            'occurred_at' => $now,
        ]);
    }

    /**
     * Strip sensitive keys if passed in snapshots.
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private static function redactSensitive(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $blocked = ['password', 'remember_token', 'token', 'secret', 'api_key', '_token'];
        $clean = [];
        foreach ($values as $key => $val) {
            if (in_array(strtolower((string) $key), $blocked, true)) {
                continue;
            }
            $clean[$key] = $val;
        }

        return $clean;
    }

    /**
     * Scope Ticket queries for audit trail visibility by role & unit.
     *
     * @param  array<string, string>  $user
     * @return Collection<int, string>
     */
    public static function visibleTicketCodesForUser(array $user): ?Collection
    {
        $canonical = UlinAuthService::canonicalRole($user['role_key']);

        if (in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)) {
            return null; // Unrestricted operational view
        }

        if ($canonical === 'requester') {
            return Ticket::query()
                ->where('requester_id', (int) $user['id'])
                ->pluck('ticket_code');
        }

        // approver_l1 and executor: unit-scoped + own requests
        $unitId = (int) ($user['unit_id'] ?? 0);

        return Ticket::query()
            ->where(function ($q) use ($user, $unitId): void {
                $q->where('requester_id', (int) $user['id']);
                if ($unitId > 0) {
                    $q->orWhere('assigned_unit_id', $unitId);
                }
            })
            ->pluck('ticket_code');
    }

    /**
     * Scope IncidentReport codes for audit trail visibility by role & unit.
     *
     * @param  array<string, string>  $user
     * @return Collection<int, string>|null
     */
    public static function visibleReportCodesForUser(array $user): ?Collection
    {
        $canonical = UlinAuthService::canonicalRole($user['role_key']);

        if (in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)) {
            return null;
        }

        if ($canonical === 'requester') {
            return IncidentReport::query()
                ->where('reporter_id', (int) $user['id'])
                ->pluck('report_code');
        }

        $unitId = (int) ($user['unit_id'] ?? 0);

        return IncidentReport::query()
            ->where(function ($q) use ($user, $unitId): void {
                $q->where('reporter_id', (int) $user['id']);
                if ($unitId > 0) {
                    $q->orWhereHas('tickets', fn ($t) => $t->where('assigned_unit_id', $unitId));
                }
            })
            ->pluck('report_code');
    }
}
