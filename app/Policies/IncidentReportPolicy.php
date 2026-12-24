<?php

namespace App\Policies;

use App\Models\IncidentReport;
use App\Models\User;
use App\Support\UlinAuthService;

class IncidentReportPolicy
{
    public function view(User $user, IncidentReport $report): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $canonical = UlinAuthService::canonicalRole($user->role_key);
        if (in_array($canonical, ['dispatcher', 'executor', 'approver_l2', 'super_admin'], true)) {
            return true;
        }

        return (int) $report->reporter_id === (int) $user->id;
    }

    public function verify(User $user): bool
    {
        $canonical = UlinAuthService::canonicalRole($user->role_key);

        return $user->is_active && in_array($canonical, ['dispatcher', 'executor', 'approver_l2', 'super_admin'], true);
    }
}
