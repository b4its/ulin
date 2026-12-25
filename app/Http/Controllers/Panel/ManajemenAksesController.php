<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Support\UlinAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManajemenAksesController extends Controller
{
    public function index(): View
    {
        $roles = UlinAuthService::roleDefinitions();
        $manageableRoles = array_intersect_key($roles, array_flip(['pemohon', 'verifikator', 'kepala_unit', 'pimpinan', 'petugas']));

        $modules = [
            'pengajuan' => 'Pengajuan',
            'verifikasi_triase' => 'Verifikasi & Triase',
            'persetujuan' => 'Persetujuan',
            'peta' => 'Peta Respons',
            'tindak_lanjut' => 'Tindak Lanjut',
            'pelacakan' => 'Pelacakan',
            'laporan' => 'Laporan',
            'audit' => 'Audit Trail',
            'notifikasi' => 'Siaran Notifikasi',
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
        $allowedModules = ['pengajuan', 'verifikasi_triase', 'persetujuan', 'peta', 'tindak_lanjut', 'pelacakan', 'laporan', 'audit', 'notifikasi'];
        $sanitized = [];

        foreach (['pemohon', 'verifikator', 'kepala_unit', 'pimpinan', 'petugas'] as $role) {
            $roleModules = is_array($input[$role] ?? null) ? $input[$role] : [];
            if ($role === 'pemohon') {
                $roleModules = array_values(array_diff($roleModules, ['audit']));
            }
            $sanitized[$role] = array_values(array_intersect($roleModules, $allowedModules));
        }

        UlinAuthService::savePermissionsMatrix($sanitized);
        $actor = UlinAuthService::activeUser();

        AuditService::record(
            'ACCESS-MATRIX',
            'Perubahan Hak Akses Role',
            'Matriks hak akses modul berdasarkan role diperbarui.',
            'konfigurasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role'],
            'role_permission',
            null,
            null,
            $sanitized
        );

        return redirect()->route('panel.manajemen-akses')
            ->with('status', 'Hak akses berdasarkan peran berhasil diperbarui.');
    }

    public function reset(): RedirectResponse
    {
        abort_if(app()->isProduction() || ! config('ulin.demo_mode', false), 403, 'Operasi reset hak akses dinonaktifkan di lingkungan production.');

        UlinAuthService::resetPermissionsMatrix();

        return redirect()->route('panel.manajemen-akses')
            ->with('status', 'Hak akses seluruh peran dikembalikan ke pengaturan awal.');
    }
}
