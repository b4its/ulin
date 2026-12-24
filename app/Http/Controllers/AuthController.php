<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Support\UlinAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): RedirectResponse|View
    {
        if (UlinAuthService::activeUser() !== null) {
            return redirect()->route('panel.dashboard');
        }

        return view('panel.auth.login', [
            'accounts' => UlinAuthService::demoLoginCards(),
            'demoMode' => (bool) config('ulin.demo_mode', false),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $email = strtolower(trim($validated['email']));
        $throttleKey = Str::transliterate($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik."]);
        }

        $user = UlinAuthService::attemptUser($email, $validated['password']);

        if (! $user) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai dengan akun ULin terdaftar.']);
        }

        if (! $user->is_active || $user->trashed()) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda telah dinonaktifkan. Hubungi Admin Sistem untuk mengaktifkan kembali.']);
        }

        RateLimiter::clear($throttleKey);

        $remember = $request->boolean('remember');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        session([
            'ulin_authenticated' => true,
            'ulin_user_id' => $user->id,
            'ulin_role' => $user->role_key,
        ]);

        $profile = UlinAuthService::formatUser($user);
        AuditService::record(
            'AUTH',
            'Masuk Sistem',
            "{$profile['name']} ({$profile['role']}) masuk ke panel ULin.",
            'autentikasi',
            $user->id,
            $profile['name'],
            $profile['role'],
            'user',
            $user->id
        );

        return redirect()->intended(route('panel.dashboard'))
            ->with('status', "Masuk sebagai {$profile['name']} — {$profile['role']}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = UlinAuthService::activeUser();
        if ($user) {
            AuditService::record(
                'AUTH',
                'Keluar Sistem',
                "{$user['name']} keluar dari sesi panel ULin.",
                'autentikasi',
                (int) $user['id'],
                $user['name'],
                $user['role'],
                'user',
                (int) $user['id']
            );
        }

        Auth::logout();
        $request->session()->forget(['ulin_authenticated', 'ulin_user_id', 'ulin_role']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('panel.login')
            ->with('status', 'Anda telah keluar dari sesi panel ULin.');
    }

    public function showForgotPassword(): View
    {
        return view('panel.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $throttleKey = 'pwd-reset|'.strtolower($validated['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors(['email' => "Terlalu banyak permintaan reset. Coba lagi dalam {$seconds} detik."]);
        }
        RateLimiter::hit($throttleKey, 60);

        $status = Password::sendResetLink(['email' => strtolower(trim($validated['email']))]);

        return back()->with('status', 'Jika alamat email terdaftar dan aktif, tautan pengaturan ulang kata sandi telah diproses oleh sistem email.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('panel.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            [
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'password_confirmation' => $validated['password'],
                'token' => $validated['token'],
            ],
            function ($user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('panel.login')
                ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru Anda.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
