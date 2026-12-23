<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use App\Support\UlinWorkflowStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('panel.pengaturan', [
            'users' => UlinAuthService::accounts(),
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

        $user = UlinAuthService::activeUser($validated['role']);

        return redirect()->route('panel.pengaturan')
            ->with('status', "Peran aktif diubah menjadi {$user['name']} ({$user['role']}).");
    }

    public function resetDemo(): RedirectResponse
    {
        UlinWorkflowStore::reset();

        return redirect()->route('panel.dashboard')
            ->with('status', 'Data simulasi alur darurat dikembalikan ke kondisi awal.');
    }
}
