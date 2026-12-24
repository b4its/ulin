<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($activeUser['id'])],
            'unit' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        UlinAuthService::updateProfile($activeUser['id'], $validated);

        return redirect()->route('panel.profil')
            ->with('status', 'Profil akun Anda berhasil diperbarui.');
    }
}
