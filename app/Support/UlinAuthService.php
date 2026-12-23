<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;

class UlinAuthService
{
    private const SESSION_USERS_KEY = 'ulin_users_store';

    /**
     * Role definitions (role-only metadata without personal names).
     *
     * @return array<string, array<string, string>>
     */
    public static function roleDefinitions(): array
    {
        return [
            'pemohon' => [
                'label' => 'Pemohon',
                'initials' => 'Pm',
                'description' => 'Mengajukan permohonan layanan darurat & memantau progres.',
            ],
            'verifikator' => [
                'label' => 'Verifikator',
                'initials' => 'Vr',
                'description' => 'Memeriksa kelengkapan berkas, urgensi, dan meneruskan ke unit.',
            ],
            'kepala_unit' => [
                'label' => 'Kepala Unit',
                'initials' => 'Ku',
                'description' => 'Persetujuan tingkat 1 terkait kesiapan ruang dan stok.',
            ],
            'pimpinan' => [
                'label' => 'Pimpinan',
                'initials' => 'Pp',
                'description' => 'Keputusan akhir, siaran notifikasi, manajemen user & hak akses.',
            ],
            'petugas' => [
                'label' => 'Petugas lapangan',
                'initials' => 'Pt',
                'description' => 'Melaksanakan permohonan disetujui & mengunggah bukti selesai.',
            ],
        ];
    }

    /**
     * Default seeded real accounts.
     *
     * @return array<string, array<string, string>>
     */
    public static function defaultAccounts(): array
    {
        return [
            'pemohon' => [
                'id' => 'usr-pemohon',
                'name' => 'Dina Pratiwi',
                'role' => 'Pemohon',
                'role_key' => 'pemohon',
                'unit' => 'Unit Sarana & Prasarana / Mahasiswa',
                'email' => 'dina@ulin.b4its.cloud',
                'password_plain' => 'UlinPemohon2026!',
                'initials' => 'Pm',
                'scope' => 'Mengajukan permohonan layanan darurat & memantau status.',
            ],
            'verifikator' => [
                'id' => 'usr-verifikator',
                'name' => 'Rina Mahendra',
                'role' => 'Verifikator',
                'role_key' => 'verifikator',
                'unit' => 'Tim Verifikasi & Routing Insiden',
                'email' => 'rina@ulin.b4its.cloud',
                'password_plain' => 'UlinVerifikator2026!',
                'initials' => 'Vr',
                'scope' => 'Memeriksa kelengkapan berkas, menentukan urgensi, dan meneruskan ke unit.',
            ],
            'kepala_unit' => [
                'id' => 'usr-kepala',
                'name' => 'Bapak Satria',
                'role' => 'Kepala Unit',
                'role_key' => 'kepala_unit',
                'unit' => 'Kepala Unit Operasional',
                'email' => 'satria@ulin.b4its.cloud',
                'password_plain' => 'UlinKepala2026!',
                'initials' => 'Ku',
                'scope' => 'Persetujuan tingkat 1 terkait kesiapan ruang, stok, dan personel.',
            ],
            'pimpinan' => [
                'id' => 'usr-pimpinan',
                'name' => 'Ibu Ratna',
                'role' => 'Pimpinan',
                'role_key' => 'pimpinan',
                'unit' => 'Pimpinan Institusi',
                'email' => 'ratna@ulin.b4its.cloud',
                'password_plain' => 'UlinPimpinan2026!',
                'initials' => 'Pp',
                'scope' => 'Keputusan akhir, manajemen user, hak akses, dan siaran notifikasi.',
            ],
            'petugas' => [
                'id' => 'usr-petugas',
                'name' => 'Arif Wibowo',
                'role' => 'Petugas lapangan',
                'role_key' => 'petugas',
                'unit' => 'Tim Tanggap Lapangan',
                'email' => 'arif@ulin.b4its.cloud',
                'password_plain' => 'UlinPetugas2026!',
                'initials' => 'Pt',
                'scope' => 'Melaksanakan permohonan yang disetujui & mengunggah bukti penyelesaian.',
            ],
        ];
    }

    /**
     * All active users in the system (manageable by Pimpinan).
     *
     * @return array<string, array<string, string>>
     */
    public static function accounts(): array
    {
        if (! session()->has(self::SESSION_USERS_KEY)) {
            session([self::SESSION_USERS_KEY => self::defaultAccounts()]);
        }

        return session(self::SESSION_USERS_KEY, self::defaultAccounts());
    }

    /**
     * Add a new user from Manajemen User (Pimpinan).
     *
     * @param  array<string, string>  $data
     * @return array<string, string>
     */
    public static function addUser(array $data): array
    {
        $users = self::accounts();
        $roles = self::roleDefinitions();
        $roleKey = $data['role_key'];
        $roleMeta = $roles[$roleKey] ?? $roles['pemohon'];
        $id = 'usr-'.substr(md5(strtolower(trim($data['email'])).microtime()), 0, 8);

        $newUser = [
            'id' => $id,
            'name' => $data['name'],
            'role' => $roleMeta['label'],
            'role_key' => $roleKey,
            'unit' => $data['unit'],
            'email' => strtolower(trim($data['email'])),
            'password_plain' => $data['password'],
            'initials' => $roleMeta['initials'],
            'scope' => $roleMeta['description'],
        ];

        $users[$id] = $newUser;
        session([self::SESSION_USERS_KEY => $users]);

        return $newUser;
    }

    public static function updateUserRole(string $id, string $roleKey): void
    {
        $users = self::accounts();
        $roles = self::roleDefinitions();
        $roleMeta = $roles[$roleKey] ?? null;

        if (! $roleMeta) {
            return;
        }

        foreach ($users as $key => &$user) {
            if (($user['id'] ?? $key) === $id) {
                $user['role_key'] = $roleKey;
                $user['role'] = $roleMeta['label'];
                $user['initials'] = $roleMeta['initials'];
                $user['scope'] = $roleMeta['description'];
                break;
            }
        }

        session([self::SESSION_USERS_KEY => $users]);
    }

    public static function deleteUser(string $id): void
    {
        $users = self::accounts();
        if (count($users) <= 1) {
            return;
        }

        foreach ($users as $key => $user) {
            if (($user['id'] ?? $key) === $id && ($user['role_key'] ?? '') !== 'pimpinan') {
                unset($users[$key]);
                break;
            }
        }

        session([self::SESSION_USERS_KEY => $users]);
    }

    public static function resetUsers(): void
    {
        session()->forget(self::SESSION_USERS_KEY);
    }

    /**
     * Attempt real credential verification against registered ULin accounts.
     *
     * @return array<string, string>|null
     */
    public static function attempt(string $email, string $password): ?array
    {
        $normalized = strtolower(trim($email));

        foreach (self::accounts() as $key => $account) {
            if (strtolower($account['email']) === $normalized) {
                $hash = Hash::make($account['password_plain']);
                if (hash_equals($account['password_plain'], $password) || Hash::check($password, $hash)) {
                    $account['role_key'] = $account['role_key'] ?? $key;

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

        if (isset($accounts[$key])) {
            $user = $accounts[$key];
            $user['role_key'] = $user['role_key'] ?? $key;

            return $user;
        }

        foreach ($accounts as $account) {
            if (($account['role_key'] ?? '') === $key) {
                return $account;
            }
        }

        return $accounts['pimpinan'] ?? reset($accounts);
    }

    /**
     * Sidebar navigation items tailored to each role using Font Awesome icons.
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
                'icon_class' => 'fa-solid fa-house',
            ],
            'pengajuan' => [
                'label' => 'Pengajuan',
                'route' => 'panel.pengajuan',
                'active' => request()->routeIs('panel.pengajuan*'),
                'icon_class' => 'fa-solid fa-file-circle-plus',
            ],
            'persetujuan' => [
                'label' => 'Persetujuan',
                'route' => 'panel.persetujuan',
                'active' => request()->routeIs('panel.persetujuan*'),
                'icon_class' => 'fa-solid fa-check-double',
            ],
            'peta' => [
                'label' => 'Peta Respons',
                'route' => 'panel.peta',
                'active' => request()->routeIs('panel.peta*'),
                'icon_class' => 'fa-solid fa-map-location-dot',
            ],
            'tindak_lanjut' => [
                'label' => 'Tindak Lanjut',
                'route' => 'panel.tindak-lanjut',
                'active' => request()->routeIs('panel.tindak-lanjut*'),
                'icon_class' => 'fa-solid fa-clipboard-check',
            ],
            'pelacakan' => [
                'label' => 'Pelacakan Permohonan',
                'route' => 'panel.pelacakan',
                'active' => request()->routeIs('panel.pelacakan*'),
                'icon_class' => 'fa-solid fa-magnifying-glass-chart',
            ],
            'audit' => [
                'label' => 'Audit Trail',
                'route' => 'panel.audit-trail',
                'active' => request()->routeIs('panel.audit-trail*'),
                'icon_class' => 'fa-solid fa-list-check',
            ],
            'notifikasi' => [
                'label' => 'Buat Notifikasi',
                'route' => 'panel.notifikasi',
                'active' => request()->routeIs('panel.notifikasi*'),
                'icon_class' => 'fa-solid fa-bullhorn',
            ],
            'manajemen_akses' => [
                'label' => 'Manajemen Akses',
                'route' => 'panel.manajemen-akses',
                'active' => request()->routeIs('panel.manajemen-akses*'),
                'icon_class' => 'fa-solid fa-shield-halved',
            ],
            'users' => [
                'label' => 'Manajemen User',
                'route' => 'panel.users',
                'active' => request()->routeIs('panel.users*'),
                'icon_class' => 'fa-solid fa-users-gear',
            ],
            'pengaturan' => [
                'label' => 'Pengaturan',
                'route' => 'panel.pengaturan',
                'active' => request()->routeIs('panel.pengaturan*'),
                'icon_class' => 'fa-solid fa-gear',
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
            'pimpinan' => ['dashboard', 'persetujuan', 'peta', 'tindak_lanjut', 'pelacakan', 'audit', 'notifikasi', 'manajemen_akses', 'users', 'pengaturan'],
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
