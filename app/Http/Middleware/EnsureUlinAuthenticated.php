<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\UlinAuthService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUlinAuthenticated
{
    /**
     * Require an active authenticated ULin user on all private routes and internal APIs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = UlinAuthService::resolveAuthenticatedUser();
        $freshUser = $user ? User::withTrashed()->find($user->id) : null;

        if (! $freshUser) {
            if ($request->expectsJson() || $request->is('panel/api/*')) {
                return response()->json(['message' => 'Autentikasi diperlukan.'], 401);
            }

            return redirect()->route('panel.login')
                ->with('status', 'Silakan masuk terlebih dahulu untuk mengakses panel ULin.');
        }

        if (! $freshUser->is_active || $freshUser->trashed()) {
            Auth::logout();
            $request->session()->forget(['ulin_authenticated', 'ulin_user_id', 'ulin_role']);
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->is('panel/api/*')) {
                return response()->json(['message' => 'Akun Anda telah dinonaktifkan.'], 403);
            }

            return redirect()->route('panel.login')
                ->withErrors(['email' => 'Akun Anda tidak aktif atau telah dinonaktifkan oleh Admin Sistem.']);
        }

        return $next($request);
    }
}
