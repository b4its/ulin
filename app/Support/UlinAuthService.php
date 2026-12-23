<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;

class UlinAuthService
{
    /**
     * Real demo/simulation accounts representing the 5 operational roles in ULin.
     *
     * @return array<string, array<string, string>>
     */
    public static function accounts(): array
    {
        return [
            'pemohon' => [
                'id' => 'usr-pemohon',
                'name' => 'Dina Pratiwi',
                'role' => 'Pemohon',
                'unit' => 'Unit Sarana & Prasarana / Mahasiswa',
                'email' => 'dina@ulin.b4its.cloud',
                'password_plain' => 'UlinPemohon2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Pm',
                'scope' => 'Mengajukan permohonan layanan darurat & memantau status.',
            ],
            'verifikator' => [
                'id' => 'usr-verifikator',
                'name' => 'Rina Mahendra',
                'role' => 'Verifikator',
                'unit' => 'Tim Verifikasi & Routing Insiden',
                'email' => 'rina@ulin.b4its.cloud',
                'password_plain' => 'UlinVerifikator2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Vr',
                'scope' => 'Memeriksa kelengkapan berkas, menentukan urgensi, dan meneruskan ke unit.',
            ],
            'kepala_unit' => [
                'id' => 'usr-kepala',
                'name' => 'Bapak Satria',
                'role' => 'Kepala Unit',
                'unit' => 'Kepala Unit Operasional',
                'email' => 'satria@ulin.b4its.cloud',
                'password_plain' => 'UlinKepala2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Ku',
                'scope' => 'Persetujuan tingkat 1 terkait kesiapan ruang, stok, dan personel.',
            ],
            'pimpinan' => [
                'id' => 'usr-pimpinan',
                'name' => 'Ibu Ratna',
                'role' => 'Pimpinan',
                'unit' => 'Pimpinan Institusi',
                'email' => 'ratna@ulin.b4its.cloud',
                'password_plain' => 'UlinPimpinan2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Pp',
                'scope' => 'Keputusan akhir (Setujui, Minta revisi, atau Tolak) dan pengawasan.',
            ],
            'petugas' => [
                'id' => 'usr-petugas',
                'name' => 'Arif Wibowo',
                'role' => 'Petugas lapangan',
                'unit' => 'Tim Tanggap Lapangan',
                'email' => 'arif@ulin.b4its.cloud',
                'password_plain' => 'UlinPetugas2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Pt',
                'scope' => 'Melaksanakan permohonan yang disetujui & mengunggah bukti penyelesaian.',
            ],
        ];
    }

    /**
     * Attempt real credential verification against registered ULin accounts.
     *
     * @return array<string, string>|null
     */
    public static function attempt(string $email, string $password): ?array
    {
        $normalized = strtolower(trim($email));

        foreach (self::accounts() as $roleKey => $account) {
            if (strtolower($account['email']) === $normalized) {
                $hash = Hash::make($account['password_plain']);
                if (hash_equals($account['password_plain'], $password) || Hash::check($password, $hash)) {
                    $account['role_key'] = $roleKey;

                    return $account;
                }

                return null;
            }
        }

        return null;
    }

    /**
     * Get the currently active authenticated user (or default Pimpinan for preview).
     *
     * @return array<string, string>
     */
    public static function activeUser(?string $roleKey = null): array
    {
        $accounts = self::accounts();
        $key = $roleKey ?? session('ulin_role', 'pimpinan');

        $user = $accounts[$key] ?? $accounts['pimpinan'];
        $user['role_key'] = array_key_exists($key, $accounts) ? $key : 'pimpinan';

        return $user;
    }

    /**
     * Sidebar navigation items tailored to each role's real responsibilities.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function menuForRole(string $roleKey): array
    {
        $allItems = [
            'dashboard' => [
                'label' => 'Dashboard',
                'route' => 'panel.dashboard',
                'active' => request()->routeIs('panel.dashboard'),
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z"/>',
            ],
            'pengajuan' => [
                'label' => 'Pengajuan',
                'route' => 'panel.pengajuan',
                'active' => request()->routeIs('panel.pengajuan*'),
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zm7 1v4h4M9 13h6M9 17h4"/>',
            ],
            'persetujuan' => [
                'label' => 'Persetujuan',
                'route' => 'panel.persetujuan',
                'active' => request()->routeIs('panel.persetujuan*'),
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M5 12.5l4.5 4.5L19 7.5"/>',
            ],
            'peta' => [
                'label' => 'Peta Respons',
                'route' => 'panel.peta',
                'active' => request()->routeIs('panel.peta*'),
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 4l6 2 5-2v14l-5 2-6-2-5 2V6l5-2zm0 0v14m6-12v14"/>',
            ],
            'tindak_lanjut' => [
                'label' => 'Tindak Lanjut',
                'route' => 'panel.tindak-lanjut',
                'active' => request()->routeIs('panel.tindak-lanjut*'),
                'icon' => '<circle cx="12" cy="12" r="8.5" stroke-width="1.75"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 7.5V12l3 2"/>',
            ],
            'pelacakan' => [
                'label' => 'Pelacakan Permohonan',
                'route' => 'panel.pelacakan',
                'active' => request()->routeIs('panel.pelacakan*'),
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 19v-6m6 6V5m6 14v-9"/>',
            ],
            'audit' => [
                'label' => 'Audit Trail',
                'route' => 'panel.audit-trail',
                'active' => request()->routeIs('panel.audit-trail*'),
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 7h16M4 12h12M4 17h8"/>',
            ],
            'pengaturan' => [
                'label' => 'Pengaturan',
                'route' => 'panel.pengaturan',
                'active' => request()->routeIs('panel.pengaturan*'),
                'icon' => '<circle cx="12" cy="12" r="3" stroke-width="1.75"/><path stroke-linecap="round" stroke-width="1.75" d="M12 3v3m0 12v3m9-9h-3M6 12H3"/>',
            ],
            'manajemen_akses' => [
                'label' => 'Manajemen Akses',
                'route' => 'panel.manajemen-akses',
                'active' => request()->routeIs('panel.manajemen-akses*'),
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7l7-4z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9.5 12l2 2 3.5-3.5"/>',
            ],
        ];

        $matrix = self::permissionsMatrix();
        $keysByRole = $matrix[$roleKey] ?? $matrix['pimpinan'];

        return array_values(array_intersect_key($allItems, array_flip($keysByRole)));
    }

    /**
     * Default module permissions per role.
     *
     * @return array<string, array<int, string>>
     */
    public static function defaultPermissionsMatrix(): array
    {
        return [
            'pemohon' => ['dashboard', 'pengajuan', 'peta', 'pelacakan', 'audit', 'pengaturan'],
            'verifikator' => ['dashboard', 'persetujuan', 'peta', 'pelacakan', 'audit', 'pengaturan'],
            'kepala_unit' => ['dashboard', 'persetujuan', 'peta', 'pelacakan', 'audit', 'pengaturan'],
            'pimpinan' => ['dashboard', 'persetujuan', 'peta', 'tindak_lanjut', 'pelacakan', 'audit', 'manajemen_akses', 'pengaturan'],
            'petugas' => ['dashboard', 'peta', 'tindak_lanjut', 'pelacakan', 'audit', 'pengaturan'],
        ];
    }

    /**
     * Active module permissions matrix (customizable by Pimpinan).
     *
     * @return array<string, array<int, string>>
     */
    public static function permissionsMatrix(): array
    {
        $defaults = self::defaultPermissionsMatrix();
        $saved = session('ulin_role_permissions');

        if (! is_array($saved)) {
            return $defaults;
        }

        return array_merge($defaults, $saved);
    }

    /**
     * Save updated permissions for manageable roles (called by Pimpinan).
     *
     * @param  array<string, array<int, string>>  $newPermissions
     */
    public static function savePermissionsMatrix(array $newPermissions): void
    {
        $defaults = self::defaultPermissionsMatrix();
        $updated = $defaults;

        foreach (['pemohon', 'verifikator', 'kepala_unit', 'petugas'] as $role) {
            if (array_key_exists($role, $newPermissions)) {
                $modules = array_values(array_unique(array_merge(['dashboard', 'pengaturan'], $newPermissions[$role])));
                $updated[$role] = $modules;
            }
        }

        session(['ulin_role_permissions' => $updated]);
    }

    public static function resetPermissionsMatrix(): void
    {
        session()->forget('ulin_role_permissions');
    }

    /**
     * Check if a role is allowed to access a given panel module.
     */
    public static function canAccess(string $roleKey, string $module): bool
    {
        $matrix = self::permissionsMatrix();

        return in_array($module, $matrix[$roleKey] ?? [], true);
    }
}
