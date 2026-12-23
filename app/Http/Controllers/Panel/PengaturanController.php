<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinDummyData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('panel.pengaturan', [
            'users' => UlinDummyData::users(),
            'activeRole' => session('ulin_role', 'pimpinan'),
        ]);
    }

    public function updateRole(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:pimpinan,pemohon,verifikator,kepala_unit,petugas'],
        ]);

        session([
            'ulin_authenticated' => true,
            'ulin_role' => $validated['role'],
        ]);

        $user = UlinDummyData::activeUser($validated['role']);

        return redirect()->route('panel.pengaturan')
            ->with('status', "Peran aktif diubah menjadi {$user['name']} ({$user['role']}).");
    }
}
