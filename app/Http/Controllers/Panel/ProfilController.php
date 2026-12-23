<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function edit(): View
    {
        return view('panel.profil', [
            'user' => UlinAuthService::activeUser(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $activeUser = UlinAuthService::activeUser();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'unit' => ['required', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        UlinAuthService::updateProfile($activeUser['id'], $validated);

        return redirect()->route('panel.profil')
            ->with('status', 'Profil akun Anda berhasil diperbarui.');
    }
}
