<?php

namespace App\Policies;

use App\Models\Incident;
use App\Models\User;
use App\Support\UlinAuthService;

class IncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function manage(User $user, ?Incident $incident = null): bool
    {
        $canonical = UlinAuthService::canonicalRole($user->role_key);

        return $user->is_active && in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true);
    }

    public function adminOnly(User $user): bool
    {
        return $user->is_active && UlinAuthService::canonicalRole($user->role_key) === 'super_admin';
    }
}
