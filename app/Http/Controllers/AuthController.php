<?php

namespace App\Http\Controllers;

use App\Support\UlinAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): RedirectResponse|View
    {
        if (session('ulin_authenticated')) {
            return redirect()->route('panel.dashboard');
        }

        return view('panel.auth.login', [
            'accounts' => UlinAuthService::accounts(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $account = UlinAuthService::attempt($validated['email'], $validated['password']);

        if (! $account) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai dengan akun ULin terdaftar.']);
        }

        session([
            'ulin_authenticated' => true,
            'ulin_user_id' => $account['id'],
            'ulin_role' => $account['role_key'],
        ]);

        return redirect()->route('panel.dashboard')
            ->with('status', "Masuk sebagai {$account['name']} ({$account['role']}).");
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['ulin_authenticated', 'ulin_user_id', 'ulin_role']);

        return redirect()->route('panel.login')
            ->with('status', 'Anda telah keluar dari sesi panel ULin.');
    }
}
