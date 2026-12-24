<?php

namespace App\Support;

use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UlinAuthService
{
    public static function canonicalRole(string $roleKey): string
    {
        return match ($roleKey) {
            'pemohon', 'requester' => 'requester',
            'verifikator', 'dispatcher' => 'dispatcher',
            'kepala_unit', 'approver_l1' => 'approver_l1',
            'pimpinan', 'approver_l2' => 'approver_l2',
            'petugas', 'executor' => 'executor',
            'admin', 'super_admin' => 'super_admin',
            default => 'requester',
        };
    }

    public static function isAdmin(?array $user = null): bool
    {
        $u = $user ?? self::activeUser();

        return self::canonicalRole((string) ($u['role_key'] ?? 'requester')) === 'super_admin';
    }

    public static function isPimpinan(?array $user = null): bool
    {
        $u = $user ?? self::activeUser();

        return in_array(self::canonicalRole((string) ($u['role_key'] ?? 'requester')), ['approver_l2', 'super_admin'], true);
    }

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
                'label' => 'Operator Posko',
                'initials' => 'Op',
                'description' => 'Mengelola insiden, triase urgensi, dan pengarahan unit.',
            ],
            'kepala_unit' => [
                'label' => 'Kepala Unit (Tahap 1)',
                'initials' => 'Ku',
                'description' => 'Persetujuan tingkat 1 unit kerja (kelayakan & kapasitas).',
            ],
            'pimpinan' => [
                'label' => 'Pimpinan (Tahap 2)',
                'initials' => 'Pp',
                'description' => 'Fokus pada persetujuan kebijakan (Tahap 2), eskalasi darurat, dan pemantauan layanan.',
            ],
            'petugas' => [
                'label' => 'Petugas Lapangan',
                'initials' => 'Pt',
                'description' => 'Melaksanakan tiket antrean unit & mengunggah bukti selesai.',
            ],
            'super_admin' => [
                'label' => 'Admin Sistem',
                'initials' => 'Ad',
                'description' => 'Mengelola pengaturan global, manajemen user, manajemen akses role, master data & seluruh kontrol sistem.',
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
                'name' => 'Dina Pratiwi',
                'role_key' => 'pemohon',
                'unit' => 'Unit Sarana & Prasarana / Mahasiswa',
                'email' => 'dina@ulin.b4its.cloud',
                'password_plain' => 'UlinPemohon2026!',
                'initials' => 'Pm',
            ],
            'verifikator' => [
                'name' => 'Rina Mahendra',
                'role_key' => 'verifikator',
                'unit' => 'Tim Verifikasi & Routing Insiden',
                'email' => 'rina@ulin.b4its.cloud',
                'password_plain' => 'UlinVerifikator2026!',
                'initials' => 'Vr',
            ],
            'kepala_unit' => [
                'name' => 'Bapak Satria',
                'role_key' => 'kepala_unit',
                'unit' => 'Kepala Unit Operasional',
                'email' => 'satria@ulin.b4its.cloud',
                'password_plain' => 'UlinKepala2026!',
                'initials' => 'Ku',
            ],
            'pimpinan' => [
                'name' => 'Ibu Ratna',
                'role_key' => 'pimpinan',
                'unit' => 'Pimpinan Institusi',
                'email' => 'ratna@ulin.b4its.cloud',
                'password_plain' => 'UlinPimpinan2026!',
                'initials' => 'Pp',
            ],
            'petugas' => [
                'name' => 'Arif Wibowo',
                'role_key' => 'petugas',
                'unit' => 'Tim Tanggap Lapangan',
                'email' => 'arif@ulin.b4its.cloud',
                'password_plain' => 'UlinPetugas2026!',
                'initials' => 'Pt',
            ],
            'super_admin' => [
                'name' => 'Admin Sistem',
                'role_key' => 'super_admin',
                'unit' => 'Pusat Tata Kelola & Administrasi Sistem',
                'email' => 'admin@ulin.b4its.cloud',
                'password_plain' => 'UlinAdmin2026!',
                'initials' => 'Ad',
            ],
        ];
    }

    public static function ensureSeeded(): void
    {
        if (User::query()->count() === 0) {
            foreach (self::defaultAccounts() as $acc) {
                User::query()->create([
                    'name' => $acc['name'],
                    'email' => $acc['email'],
                    'password' => $acc['password_plain'],
                    'role_key' => $acc['role_key'],
                    'unit' => $acc['unit'],
                    'initials' => $acc['initials'],
                ]);
            }
        } else {
            $adminAcc = self::defaultAccounts()['super_admin'];
            if (! User::query()->where('role_key', 'super_admin')->exists()) {
                User::query()->create([
                    'name' => $adminAcc['name'],
                    'email' => $adminAcc['email'],
                    'password' => $adminAcc['password_plain'],
                    'role_key' => $adminAcc['role_key'],
                    'unit' => $adminAcc['unit'],
                    'initials' => $adminAcc['initials'],
                ]);
            }
        }

        if (RolePermission::query()->count() === 0) {
            foreach (self::defaultPermissionsMatrix() as $roleKey => $modules) {
                RolePermission::query()->create([
                    'role_key' => $roleKey,
                    'modules' => $modules,
                ]);
            }
        }
    }

    /**
     * All active users from the real database.
     *
     * @return array<int|string, array<string, string>>
     */
    public static function accounts(): array
    {
        self::ensureSeeded();
        $roles = self::roleDefinitions();
        $defaults = self::defaultAccounts();

        return User::query()->orderBy('id')->get()->mapWithKeys(function (User $user) use ($roles, $defaults): array {
            $roleMeta = $roles[$user->role_key] ?? $roles['pemohon'];
            $defaultPass = $defaults[$user->role_key]['password_plain'] ?? '';

            return [
                (string) $user->id => [
                    'id' => (string) $user->id,
                    'name' => $user->name,
                    'role' => $roleMeta['label'],
                    'role_key' => $user->role_key,
                    'unit' => $user->unit,
                    'unit_id' => $user->unit_id ? (string) $user->unit_id : '',
                    'phone' => (string) ($user->phone ?? ''),
                    'email' => $user->email,
                    'password_plain' => $defaultPass,
                    'initials' => $user->initials ?: $roleMeta['initials'],
                    'scope' => $roleMeta['description'],
                ],
            ];
        })->all();
    }

    /**
     * Add a new user to the real database.
     *
     * @param  array<string, string>  $data
     * @return array<string, string>
     */
    public static function addUser(array $data): array
    {
        self::ensureSeeded();
        $roles = self::roleDefinitions();
        $roleKey = $data['role_key'];
        $roleMeta = $roles[$roleKey] ?? $roles['pemohon'];

        $user = User::query()->updateOrCreate(
            ['email' => strtolower(trim($data['email']))],
            [
                'name' => $data['name'],
                'password' => $data['password'],
                'role_key' => $roleKey,
                'unit' => $data['unit'],
                'initials' => $roleMeta['initials'],
            ]
        );

        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'role' => $roleMeta['label'],
            'role_key' => $user->role_key,
            'unit' => $user->unit,
            'unit_id' => $user->unit_id ? (string) $user->unit_id : '',
            'phone' => (string) ($user->phone ?? ''),
            'email' => $user->email,
            'initials' => $user->initials,
            'scope' => $roleMeta['description'],
        ];
    }

    public static function updateUserRole(string $id, string $roleKey): void
    {
        $roles = self::roleDefinitions();
        $roleMeta = $roles[$roleKey] ?? null;
        if (! $roleMeta) {
            return;
        }

        $user = User::query()->find($id);
        if ($user) {
            $user->update([
                'role_key' => $roleKey,
                'initials' => $roleMeta['initials'],
            ]);
        }
    }

    /**
     * Update full user details (name, email, unit, role, optional password) from Manajemen User.
     *
     * @param  array<string, string|null>  $data
     */
    public static function updateUser(string $id, array $data): void
    {
        $user = User::query()->find($id);
        if (! $user) {
            return;
        }

        $roles = self::roleDefinitions();
        $roleKey = $data['role_key'] ?? $user->role_key;
        $roleMeta = $roles[$roleKey] ?? $roles['pemohon'];

        $payload = [
            'name' => $data['name'],
            'email' => strtolower(trim((string) $data['email'])),
            'unit' => $data['unit'],
            'role_key' => $roleKey,
            'initials' => $roleMeta['initials'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);
    }

    public static function deleteUser(string $id): void
    {
        if (User::query()->count() <= 1) {
            return;
        }

        $user = User::query()->find($id);
        if ($user && $user->role_key !== 'super_admin') {
            $user->delete();
        }
    }

    public static function resetUsers(): void
    {
        User::query()->delete();
        self::ensureSeeded();
    }

    /**
     * Attempt real credential verification against database users.
     *
     * @return array<string, string>|null
     */
    public static function attempt(string $email, string $password): ?array
    {
        self::ensureSeeded();
        $user = User::query()->where('email', strtolower(trim($email)))->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        $roles = self::roleDefinitions();
        $roleMeta = $roles[$user->role_key] ?? $roles['pemohon'];

        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'role' => $roleMeta['label'],
            'role_key' => $user->role_key,
            'unit' => $user->unit,
            'unit_id' => $user->unit_id ? (string) $user->unit_id : '',
            'phone' => (string) ($user->phone ?? ''),
            'email' => $user->email,
            'initials' => $user->initials ?: $roleMeta['initials'],
            'scope' => $roleMeta['description'],
        ];
    }

    /**
     * Get the currently active authenticated user (or default Pimpinan for preview).
     *
     * @return array<string, string>
     */
    public static function activeUser(?string $roleKey = null): array
    {
        self::ensureSeeded();
        $roles = self::roleDefinitions();
        $userId = session('ulin_user_id');

        $user = null;
        if (! $roleKey && $userId) {
            $user = User::query()->find($userId);
        }

        if (! $user) {
            $targetRole = $roleKey ?? session('ulin_role', 'super_admin');
            $user = User::query()->where('role_key', $targetRole)->first()
                ?? User::query()->where('role_key', 'super_admin')->first()
                ?? User::query()->where('role_key', 'pimpinan')->first()
                ?? User::query()->first();
        }

        $roleMeta = $roles[$user->role_key] ?? $roles['super_admin'];

        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'role' => $roleMeta['label'],
            'role_key' => $user->role_key,
            'unit' => $user->unit,
            'unit_id' => $user->unit_id ? (string) $user->unit_id : '',
            'phone' => (string) ($user->phone ?? ''),
            'email' => $user->email,
            'initials' => $user->initials ?: $roleMeta['initials'],
            'scope' => $roleMeta['description'],
        ];
    }

    /**
     * Update the currently logged-in user's own profile in the real database.
     *
     * @param  array<string, string|null>  $data
     */
    public static function updateProfile(string $id, array $data): void
    {
        $user = User::query()->find($id);
        if (! $user) {
            return;
        }

        $payload = [
            'name' => $data['name'],
            'email' => strtolower(trim((string) $data['email'])),
            'unit' => $data['unit'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);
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
            'insiden' => [
                'label' => 'Manajemen Insiden',
                'route' => 'panel.insiden',
                'active' => request()->routeIs('panel.insiden*'),
                'icon_class' => 'fa-solid fa-triangle-exclamation',
            ],
            'master_data' => [
                'label' => 'Master Data & Matriks Batas Waktu',
                'route' => 'panel.master-data',
                'active' => request()->routeIs('panel.master-data*'),
                'icon_class' => 'fa-solid fa-sitemap',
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
            'pemohon' => ['dashboard', 'pengajuan', 'peta', 'pelacakan', 'audit'],
            'verifikator' => ['dashboard', 'pengajuan', 'insiden', 'persetujuan', 'peta', 'pelacakan', 'audit'],
            'kepala_unit' => ['dashboard', 'pengajuan', 'persetujuan', 'peta', 'pelacakan', 'audit'],
            'pimpinan' => ['dashboard', 'persetujuan', 'peta', 'tindak_lanjut', 'pelacakan', 'audit'],
            'petugas' => ['dashboard', 'pengajuan', 'peta', 'tindak_lanjut', 'pelacakan', 'audit'],
            'super_admin' => ['dashboard', 'pengajuan', 'insiden', 'persetujuan', 'peta', 'tindak_lanjut', 'pelacakan', 'audit', 'notifikasi', 'manajemen_akses', 'users', 'master_data', 'pengaturan'],
        ];
    }

    /**
     * Active module permissions matrix from the real database.
     *
     * @return array<string, array<int, string>>
     */
    public static function permissionsMatrix(): array
    {
        self::ensureSeeded();
        $defaults = self::defaultPermissionsMatrix();

        $rows = RolePermission::query()->get()->mapWithKeys(
            fn (RolePermission $row): array => [$row->role_key => $row->modules]
        )->all();

        return array_merge($defaults, $rows);
    }

    /**
     * Save updated permissions for manageable roles (called by Pimpinan).
     *
     * @param  array<string, array<int, string>>  $newPermissions
     */
    public static function savePermissionsMatrix(array $newPermissions): void
    {
        self::ensureSeeded();

        foreach (['pemohon', 'verifikator', 'kepala_unit', 'pimpinan', 'petugas'] as $role) {
            if (array_key_exists($role, $newPermissions)) {
                $modules = array_values(array_unique(array_merge(['dashboard'], $newPermissions[$role])));
                RolePermission::query()->updateOrCreate(
                    ['role_key' => $role],
                    ['modules' => $modules]
                );
            }
        }
    }

    public static function resetPermissionsMatrix(): void
    {
        RolePermission::query()->delete();
        self::ensureSeeded();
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
