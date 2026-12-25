<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use App\Support\UlinAuthService;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && UlinAuthService::canAccess($user->role_key, 'pelacakan');
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $canonical = UlinAuthService::canonicalRole($user->role_key);

        if (in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)) {
            return true;
        }

        if ((int) $ticket->requester_id === (int) $user->id) {
            return true;
        }

        if (in_array($canonical, ['approver_l1', 'executor'], true)) {
            $roleKey = $canonical === 'approver_l1' ? 'kepala_unit' : 'petugas';

            return UlinAuthService::canAccessTicketUnit($user, $ticket->assigned_unit_id ? (int) $ticket->assigned_unit_id : null, $roleKey);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->is_active && UlinAuthService::canAccess($user->role_key, 'pengajuan');
    }

    public function triage(User $user, Ticket $ticket): bool
    {
        $canonical = UlinAuthService::canonicalRole($user->role_key);

        return $user->is_active && in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true);
    }

    public function approve(User $user, Ticket $ticket): bool
    {
        if (! $user->is_active || (int) $ticket->requester_id === (int) $user->id) {
            return false;
        }

        $canonical = UlinAuthService::canonicalRole($user->role_key);

        if ((int) $ticket->approval_step === 1) {
            if ($canonical === 'approver_l1') {
                return UlinAuthService::canAccessTicketUnit($user, $ticket->assigned_unit_id ? (int) $ticket->assigned_unit_id : null, 'kepala_unit');
            }

            return in_array($canonical, ['approver_l2', 'super_admin'], true);
        }

        if ((int) $ticket->approval_step === 2) {
            return in_array($canonical, ['approver_l2', 'super_admin'], true);
        }

        return false;
    }

    public function execute(User $user, Ticket $ticket): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $canonical = UlinAuthService::canonicalRole($user->role_key);
        if (in_array($canonical, ['approver_l2', 'super_admin'], true)) {
            return true;
        }

        if ($canonical === 'executor') {
            return UlinAuthService::canAccessTicketUnit($user, $ticket->assigned_unit_id ? (int) $ticket->assigned_unit_id : null, 'petugas');
        }

        return false;
    }

    public function confirmOrReopen(User $user, Ticket $ticket): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $canonical = UlinAuthService::canonicalRole($user->role_key);

        return (int) $ticket->requester_id === (int) $user->id
            || in_array($canonical, ['approver_l2', 'super_admin'], true);
    }

    public function adminManage(User $user): bool
    {
        return $user->is_active && UlinAuthService::canonicalRole($user->role_key) === 'super_admin';
    }
}
