<?php

namespace App\Http\Middleware;

use App\Support\UlinAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUlinRoleAccess
{
    /**
     * Enforce role-based access boundaries for panel modules.
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = UlinAuthService::activeUser();

        if (! UlinAuthService::canAccess($user['role_key'], $module)) {
            if (! $request->isMethod('GET')) {
                abort(403, "Peran {$user['role']} tidak memiliki akses untuk aksi ini.");
            }

            return redirect()->route('panel.dashboard')
                ->with('status', "Akses dibatasi: peran {$user['role']} tidak memiliki wewenang pada menu tersebut.");
        }

        return $next($request);
    }
}
