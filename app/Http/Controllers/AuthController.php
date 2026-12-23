<?php

namespace App\Http\Controllers;

use App\Support\UlinDummyData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('panel.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($validated['email']));
        $matchedRole = 'pimpinan';

        foreach (UlinDummyData::users() as $roleKey => $user) {
            if (strtolower($user['email']) === $email) {
                $matchedRole = $roleKey;
                break;
            }
        }

        session([
            'ulin_authenticated' => true,
            'ulin_role' => $matchedRole,
        ]);

        return redirect()->route('panel.dashboard')
            ->with('status', 'Selamat datang kembali di Ulin.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['ulin_authenticated', 'ulin_role']);

        return redirect()->route('panel.login')
            ->with('status', 'Anda telah keluar dari sesi panel Ulin.');
    }
}
