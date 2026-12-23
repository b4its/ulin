<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManajemenAksesController extends Controller
{
    public function index(): View
    {
        $roles = UlinAuthService::roleDefinitions();
        $manageableRoles = array_intersect_key($roles, array_flip(['pemohon', 'verifikator', 'kepala_unit', 'petugas']));

        $modules = [
            'pengajuan' => 'Pengajuan',
            'persetujuan' => 'Persetujuan',
            'peta' => 'Peta Respons',
            'tindak_lanjut' => 'Tindak Lanjut',
            'pelacakan' => 'Pelacakan',
            'audit' => 'Audit Trail',
            'notifikasi' => 'Buat Notifikasi',
        ];

        return view('panel.manajemen-akses', [
            'roles' => $manageableRoles,
            'modules' => $modules,
            'matrix' => UlinAuthService::permissionsMatrix(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $input = $request->input('permissions', []);
        $allowedModules = ['pengajuan', 'persetujuan', 'peta', 'tindak_lanjut', 'pelacakan', 'audit', 'notifikasi'];
        $sanitized = [];

        foreach (['pemohon', 'verifikator', 'kepala_unit', 'petugas'] as $role) {
            $roleModules = is_array($input[$role] ?? null) ? $input[$role] : [];
            $sanitized[$role] = array_values(array_intersect($roleModules, $allowedModules));
        }

        UlinAuthService::savePermissionsMatrix($sanitized);

        return redirect()->route('panel.manajemen-akses')
            ->with('status', 'Hak akses berdasarkan role berhasil diperbarui.');
    }

    public function reset(): RedirectResponse
    {
        UlinAuthService::resetPermissionsMatrix();

        return redirect()->route('panel.manajemen-akses')
            ->with('status', 'Hak akses seluruh role dikembalikan ke pengaturan awal.');
    }
}
