<?php

namespace App\Support;

use App\Models\RolePermission;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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

    /**
     * Check whether a unit-scoped role (kepala_unit / petugas) can view or act on a ticket's unit.
     * Strict unit isolation applies whenever the target unit has dedicated PICs or the actor does not belong
     * to the default coordinator unit (SAR). Coordinator unit users only cover unassigned units lacking their own PIC.
     *
     * @param  User|array<string, mixed>  $user
     */
    public static function canAccessTicketUnit(User|array $user, ?int $ticketUnitId, string $roleKey): bool
    {
        $rawUnitId = is_array($user) ? ($user['unit_id'] ?? null) : $user->unit_id;
        $userUnitId = ($rawUnitId === null || $rawUnitId === '') ? null : (int) $rawUnitId;

        if ($userUnitId === null) {
            return true;
        }
        if ($ticketUnitId === null || $userUnitId === $ticketUnitId) {
            return true;
        }

        $sarUnitId = (int) (Unit::query()->where('code', 'SAR')->value('id') ?? 0);
        if ($sarUnitId > 0 && $userUnitId === $sarUnitId) {
            $hasDedicatedPic = User::query()
                ->where('role_key', $roleKey)
                ->where('is_active', true)
                ->where('unit_id', $ticketUnitId)
                ->exists();

            return ! $hasDedicatedPic;
        }

        return false;
    }

    /**
     * Resolve all unit IDs visible to a unit-scoped actor (kepala_unit / petugas).
     *
     * @param  User|array<string, mixed>  $user
     * @return array<int, int>
     */
    public static function accessibleUnitIds(User|array $user, string $roleKey): array
    {
        $rawUnitId = is_array($user) ? ($user['unit_id'] ?? null) : $user->unit_id;
        $userUnitId = ($rawUnitId === null || $rawUnitId === '') ? null : (int) $rawUnitId;
        $allUnitIds = Unit::query()->where('is_active', true)->pluck('id')->map(fn ($id): int => (int) $id)->all();

        if ($userUnitId === null) {
            return $allUnitIds;
        }

        $sarUnitId = (int) (Unit::query()->where('code', 'SAR')->value('id') ?? 0);
        if ($sarUnitId <= 0 || $userUnitId !== $sarUnitId) {
            return [$userUnitId];
        }

        $occupiedUnitIds = User::query()
            ->where('role_key', $roleKey)
            ->where('is_active', true)
            ->whereNotNull('unit_id')
            ->pluck('unit_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $allowed = array_values(array_unique(array_merge([$userUnitId], array_diff($allUnitIds, $occupiedUnitIds))));

        return $allowed;
    }

    public static function isAdmin(?array $user = null): bool
    {
        $u = $user ?? self::activeUser();
        if (! $u) {
            return false;
        }

        return self::canonicalRole((string) ($u['role_key'] ?? 'requester')) === 'super_admin';
    }

    public static function isPimpinan(?array $user = null): bool
    {
        $u = $user ?? self::activeUser();
        if (! $u) {
            return false;
        }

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
                'description' => 'Mengajukan permohonan layanan darurat, melaporkan kejadian, dan mengonfirmasi hasil.',
            ],
            'verifikator' => [
                'label' => 'Operator Posko',
                'initials' => 'Op',
                'description' => 'Memverifikasi laporan kejadian, mengelola insiden, triase urgensi, dan pengarahan unit.',
            ],
            'kepala_unit' => [
                'label' => 'Kepala Unit (Tahap 1)',
                'initials' => 'Ku',
                'description' => 'Persetujuan tingkat 1 unit kerja (kelayakan, kapasitas, & penugasan unit).',
            ],
            'pimpinan' => [
                'label' => 'Pimpinan (Tahap 2)',
                'initials' => 'Pp',
                'description' => 'Persetujuan kebijakan (Tahap 2), keputusan strategis, eskalasi darurat, dan pemantauan.',
            ],
            'petugas' => [
                'label' => 'Petugas Lapangan',
                'initials' => 'Pt',
                'description' => 'Mengklaim tugas unit, memperbarui progres, melaporkan kendala, dan mengunggah bukti.',
            ],
            'super_admin' => [
                'label' => 'Admin Sistem',
                'initials' => 'Ad',
                'description' => 'Mengelola pengguna, unit organisasi, hak akses, kategori layanan, batas waktu layanan, dan tampilan.',
            ],
        ];
    }

    /**
     * Default seeded simulation accounts (ONLY used in demo/local/testing seeding, never exposed in production UI).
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

    public static function ensureSeeded(bool $force = false): void
    {
        if (! $force && ! app()->runningUnitTests()) {
            try {
                if (Cache::get('ulin:auth_seeded:v1') === true) {
                    return;
                }
            } catch (\Throwable) {
                // fallback to DB check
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

        if (! $force && ! config('ulin.auto_seed', false)) {
            return;
        }

        if (User::withTrashed()->count() === 0 || $force) {
            foreach (self::defaultAccounts() as $acc) {
                if (! User::withTrashed()->where('email', $acc['email'])->exists()) {
                    User::query()->create([
                        'name' => $acc['name'],
                        'email' => $acc['email'],
                        'password' => $acc['password_plain'],
                        'role_key' => $acc['role_key'],
                        'unit' => $acc['unit'],
                        'initials' => $acc['initials'],
                        'is_active' => true,
                    ]);
                }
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
                    'is_active' => true,
                ]);
            }
        }

        if (! app()->runningUnitTests()) {
            try {
                Cache::put('ulin:auth_seeded:v1', true, 300);
            } catch (\Throwable) {
                // ignore cache write failure
            }
        }
    }

    /**
     * Demo login cards for explicit demo/local mode ONLY (never returned in production).
     *
     * @return array<string, array<string, string>>
     */
    public static function demoLoginCards(): array
    {
        self::ensureSeeded();
        $roles = self::roleDefinitions();
        $defaults = self::defaultAccounts();

        $cards = [];
        foreach ($defaults as $roleKey => $def) {
            $user = User::query()->where('email', $def['email'])->where('is_active', true)->first();
            $roleMeta = $roles[$roleKey] ?? $roles['pemohon'];
            $cards[$roleKey] = [
                'name' => $user?->name ?? $def['name'],
                'role' => $roleMeta['label'],
                'role_key' => $roleKey,
                'email' => $user?->email ?? $def['email'],
                'password_plain' => $def['password_plain'],
                'initials' => $user?->initials ?: $roleMeta['initials'],
            ];
        }

        return $cards;
    }

    /**
     * All users from database (safe representation without plaintext passwords).
     *
     * @return array<int|string, array<string, mixed>>
     */
    public static function accounts(bool $includeInactive = true): array
    {
        self::ensureSeeded();
        $roles = self::roleDefinitions();

        $query = $includeInactive ? User::withTrashed() : User::query()->where('is_active', true);

        return $query->orderBy('id')->get()->mapWithKeys(function (User $user) use ($roles): array {
            $roleMeta = $roles[$user->role_key] ?? $roles['pemohon'];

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
                    'initials' => $user->initials ?: $roleMeta['initials'],
                    'scope' => $roleMeta['description'],
                    'is_active' => (bool) $user->is_active && ! $user->trashed(),
                    'deactivated_at' => $user->deactivated_at?->format('d M Y H:i'),
                ],
            ];
        })->all();
    }

    /**
     * Create a brand new user without ever overwriting existing accounts.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function addUser(array $data): array
    {
        self::ensureSeeded();
        $roles = self::roleDefinitions();
        $roleKey = (string) $data['role_key'];
        $roleMeta = $roles[$roleKey] ?? $roles['pemohon'];

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => strtolower(trim((string) $data['email'])),
            'password' => $data['password'],
            'role_key' => $roleKey,
            'unit' => $data['unit'],
            'unit_id' => ! empty($data['unit_id']) ? (int) $data['unit_id'] : null,
            'phone' => $data['phone'] ?? null,
            'initials' => $roleMeta['initials'],
            'is_active' => true,
        ]);

        return self::formatUser($user);
    }

    public static function updateUserRole(string $id, string $roleKey): void
    {
        $roles = self::roleDefinitions();
        $roleMeta = $roles[$roleKey] ?? null;
        if (! $roleMeta) {
            return;
        }

        $user = User::withTrashed()->find($id);
        if ($user) {
            $user->update([
                'role_key' => $roleKey,
                'initials' => $roleMeta['initials'],
            ]);
        }
    }

    /**
     * Update user details without overwriting another account.
     *
     * @param  array<string, mixed>  $data
     */
    public static function updateUser(string $id, array $data): void
    {
        $user = User::withTrashed()->find($id);
        if (! $user) {
            return;
        }

        $roles = self::roleDefinitions();
        $roleKey = (string) ($data['role_key'] ?? $user->role_key);
        $roleMeta = $roles[$roleKey] ?? $roles['pemohon'];

        $payload = [
            'name' => $data['name'],
            'email' => strtolower(trim((string) $data['email'])),
            'unit' => $data['unit'],
            'role_key' => $roleKey,
            'initials' => $roleMeta['initials'],
        ];

        if (array_key_exists('unit_id', $data)) {
            $payload['unit_id'] = ! empty($data['unit_id']) ? (int) $data['unit_id'] : null;
        }
        if (array_key_exists('phone', $data)) {
            $payload['phone'] = $data['phone'];
        }
        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);
    }

    /**
     * Deactivate & soft-delete a user while preserving all historical tickets, evidences, and audit logs.
     */
    public static function deactivateUser(string $id): bool
    {
        if (User::query()->where('is_active', true)->count() <= 1) {
            return false;
        }

        $user = User::query()->find($id);
        if (! $user || $user->role_key === 'super_admin') {
            return false;
        }

        $user->update([
            'is_active' => false,
            'deactivated_at' => now(),
        ]);
        $user->delete();

        return true;
    }

    public static function reactivateUser(string $id): bool
    {
        $user = User::withTrashed()->find($id);
        if (! $user) {
            return false;
        }

        if ($user->trashed()) {
            $user->restore();
        }

        $user->update([
            'is_active' => true,
            'deactivated_at' => null,
        ]);

        return true;
    }

    public static function deleteUser(string $id): void
    {
        self::deactivateUser($id);
    }

    /**
     * Attempt credential verification against active database users.
     * Returns ['user' => User, 'profile' => array] or null, or throws/flags inactive.
     */
    public static function attemptUser(string $email, string $password): ?User
    {
        self::ensureSeeded();
        $user = User::withTrashed()->where('email', strtolower(trim($email)))->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }

    /**
     * Backward-compatible attempt returning array (returns null for inactive/trashed users).
     *
     * @return array<string, mixed>|null
     */
    public static function attempt(string $email, string $password): ?array
    {
        $user = self::attemptUser($email, $password);
        if (! $user || ! $user->is_active || $user->trashed()) {
            return null;
        }

        return self::formatUser($user);
    }

    /**
     * Resolve the currently authenticated user strictly from Laravel Auth / active session.
     * NEVER falls back to super_admin or first user.
     */
    public static function resolveAuthenticatedUser(): ?User
    {
        $authUser = Auth::user();
        if ($authUser instanceof User) {
            return $authUser;
        }

        if (session('ulin_authenticated') && session('ulin_user_id')) {
            $user = User::withTrashed()->find(session('ulin_user_id'));
            if ($user) {
                if ($user->is_active && ! $user->trashed()) {
                    Auth::login($user);
                }

                return $user;
            }
        }

        return null;
    }

    /**
     * Get the currently authenticated active user array, or null if unauthenticated/inactive.
     *
     * @return array<string, mixed>|null
     */
    public static function activeUser(): ?array
    {
        $user = self::resolveAuthenticatedUser();
        if (! $user || ! $user->is_active || $user->trashed()) {
            return null;
        }

        return self::formatUser($user);
    }

    /**
     * @return array<string, mixed>
     */
    public static function formatUser(User $user): array
    {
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
            'a11y_preferences' => is_array($user->a11y_preferences) ? $user->a11y_preferences : null,
            'panduan_preferences' => is_array($user->panduan_preferences) ? $user->panduan_preferences : null,
            'scope' => $roleMeta['description'],
            'is_active' => (bool) $user->is_active && ! $user->trashed(),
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

        if (! empty($data['phone'])) {
            $payload['phone'] = $data['phone'];
        }
        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);
    }

    /**
     * Grouped sidebar navigation tailored to each role using Font Awesome icons.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function groupedMenuForRole(string $roleKey): array
    {
        $matrix = self::permissionsMatrix();
        $allowed = array_flip($matrix[$roleKey] ?? $matrix['pemohon']);

        $groups = [
            'RINGKASAN' => [
                'dashboard' => [
                    'label' => 'Dashboard',
                    'route' => 'panel.dashboard',
                    'active' => request()->routeIs('panel.dashboard'),
                    'icon_class' => 'fa-solid fa-house',
                ],
                'panduan' => [
                    'label' => 'Panduan Sistem',
                    'route' => 'panel.panduan',
                    'active' => request()->routeIs('panel.panduan*'),
                    'icon_class' => 'fa-solid fa-book-open',
                ],
                'asisten_sari' => [
                    'label' => 'Asisten Sari',
                    'route' => 'panel.asisten-sari',
                    'active' => request()->routeIs('panel.asisten-sari*'),
                    'icon_class' => 'fa-solid fa-robot',
                ],
            ],
            'LAYANAN' => [
                'pengajuan' => [
                    'label' => 'Pengajuan',
                    'route' => 'panel.pengajuan',
                    'active' => request()->routeIs('panel.pengajuan*'),
                    'icon_class' => 'fa-solid fa-file-circle-plus',
                ],
                'pelacakan' => [
                    'label' => 'Pelacakan Permohonan',
                    'route' => 'panel.pelacakan',
                    'active' => request()->routeIs('panel.pelacakan*'),
                    'icon_class' => 'fa-solid fa-magnifying-glass-chart',
                ],
            ],
            'OPERASIONAL' => [
                'verifikasi_triase' => [
                    'label' => 'Verifikasi & Triase',
                    'route' => 'panel.verifikasi-triase',
                    'active' => request()->routeIs('panel.verifikasi-triase*'),
                    'icon_class' => 'fa-solid fa-clipboard-question',
                ],
                'persetujuan' => [
                    'label' => 'Persetujuan',
                    'route' => 'panel.persetujuan',
                    'active' => request()->routeIs('panel.persetujuan*'),
                    'icon_class' => 'fa-solid fa-check-double',
                ],
                'tindak_lanjut' => [
                    'label' => 'Tindak Lanjut',
                    'route' => 'panel.tindak-lanjut',
                    'active' => request()->routeIs('panel.tindak-lanjut*'),
                    'icon_class' => 'fa-solid fa-clipboard-check',
                ],
                'peta' => [
                    'label' => 'Peta Respons',
                    'route' => 'panel.peta',
                    'active' => request()->routeIs('panel.peta*'),
                    'icon_class' => 'fa-solid fa-map-location-dot',
                ],
            ],
            'PEMANTAUAN' => [
                'laporan' => [
                    'label' => 'Laporan',
                    'route' => 'panel.laporan',
                    'active' => request()->routeIs('panel.laporan*'),
                    'icon_class' => 'fa-solid fa-chart-column',
                ],
                'audit' => [
                    'label' => 'Audit Trail',
                    'route' => 'panel.audit-trail',
                    'active' => request()->routeIs('panel.audit-trail*'),
                    'icon_class' => 'fa-solid fa-list-check',
                ],
                'notifikasi_riwayat' => [
                    'label' => 'Notifikasi',
                    'route' => 'panel.notifikasi.riwayat',
                    'active' => request()->routeIs('panel.notifikasi*'),
                    'icon_class' => 'fa-solid fa-bell',
                ],
            ],
            'ADMINISTRASI' => [
                'users' => [
                    'label' => 'Manajemen User',
                    'route' => 'panel.users',
                    'active' => request()->routeIs('panel.users*'),
                    'icon_class' => 'fa-solid fa-users-gear',
                ],
                'manajemen_akses' => [
                    'label' => 'Manajemen Akses',
                    'route' => 'panel.manajemen-akses',
                    'active' => request()->routeIs('panel.manajemen-akses*'),
                    'icon_class' => 'fa-solid fa-shield-halved',
                ],
                'pengaturan' => [
                    'label' => 'Pengaturan Sistem',
                    'route' => 'panel.pengaturan',
                    'active' => request()->routeIs('panel.pengaturan*'),
                    'icon_class' => 'fa-solid fa-gear',
                ],
            ],
        ];

        $allowed['notifikasi_riwayat'] = true;
        $allowed['panduan'] = true;
        $allowed['asisten_sari'] = true;

        $result = [];
        foreach ($groups as $groupTitle => $items) {
            $visible = array_values(array_intersect_key($items, $allowed));
            if ($visible !== []) {
                $result[$groupTitle] = $visible;
            }
        }

        return $result;
    }

    /**
     * Flat sidebar navigation items for backward compatibility.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function menuForRole(string $roleKey): array
    {
        $flat = [];
        foreach (self::groupedMenuForRole($roleKey) as $items) {
            foreach ($items as $item) {
                $flat[] = $item;
            }
        }

        return $flat;
    }

    /**
     * Default module permissions per role.
     *
     * @return array<string, array<int, string>>
     */
    public static function defaultPermissionsMatrix(): array
    {
        return [
            'pemohon' => ['dashboard', 'pengajuan', 'pelacakan', 'peta'],
            'verifikator' => ['dashboard', 'verifikasi_triase', 'persetujuan', 'peta', 'pelacakan', 'laporan', 'audit'],
            'kepala_unit' => ['dashboard', 'pengajuan', 'persetujuan', 'peta', 'pelacakan', 'laporan', 'audit'],
            'pimpinan' => ['dashboard', 'persetujuan', 'peta', 'tindak_lanjut', 'pelacakan', 'laporan', 'audit'],
            'petugas' => ['dashboard', 'pengajuan', 'peta', 'tindak_lanjut', 'pelacakan', 'audit'],
            'super_admin' => ['dashboard', 'pengajuan', 'verifikasi_triase', 'persetujuan', 'peta', 'tindak_lanjut', 'pelacakan', 'laporan', 'audit', 'notifikasi', 'manajemen_akses', 'users', 'pengaturan'],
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
            fn (RolePermission $row): array => [
                $row->role_key => $row->role_key === 'pemohon'
                    ? array_values(array_diff($row->modules ?? [], ['audit']))
                    : $row->modules,
            ]
        )->all();

        return array_merge($defaults, $rows);
    }

    /**
     * Save updated permissions for manageable roles (called by Admin Sistem).
     *
     * @param  array<string, array<int, string>>  $newPermissions
     */
    public static function savePermissionsMatrix(array $newPermissions): void
    {
        self::ensureSeeded();

        foreach (['pemohon', 'verifikator', 'kepala_unit', 'pimpinan', 'petugas'] as $role) {
            if (array_key_exists($role, $newPermissions)) {
                $modules = array_values(array_unique(array_merge(['dashboard'], $newPermissions[$role])));
                if ($role === 'pemohon') {
                    $modules = array_values(array_diff($modules, ['audit']));
                }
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
     * Compute per-account and per-role auto-practice guide boot state.
     *
     * @param  array<string, mixed>|null  $activeUser
     * @return array<string, mixed>
     */
    public static function panduanBootState(?array $activeUser, bool $shouldAutoRunPage): array
    {
        if (! $activeUser) {
            return [
                'isAuth' => false,
                'scopeKey' => 'guest:tamu',
                'roleKey' => 'tamu',
                'autoEnabled' => true,
                'shouldAutoRunPage' => $shouldAutoRunPage,
            ];
        }

        $roleKey = (string) ($activeUser['role_key'] ?? 'pemohon');
        $prefs = is_array($activeUser['panduan_preferences'] ?? null) ? $activeUser['panduan_preferences'] : [];
        $roleEntry = is_array($prefs['roles'][$roleKey] ?? null) ? $prefs['roles'][$roleKey] : [];
        $autoEnabled = ($roleEntry['auto_enabled'] ?? true) !== false;

        return [
            'isAuth' => true,
            'scopeKey' => 'user_'.$activeUser['id'].':'.$roleKey,
            'roleKey' => $roleKey,
            'autoEnabled' => $autoEnabled,
            'shouldAutoRunPage' => $shouldAutoRunPage,
        ];
    }

    /**
     * Check if a role is allowed to access a given panel module.
     */
    public static function canAccess(string $roleKey, string $module): bool
    {
        if (in_array($module, ['panduan', 'notifikasi_riwayat'], true)) {
            return true;
        }

        $matrix = self::permissionsMatrix();

        return in_array($module, $matrix[$roleKey] ?? [], true);
    }
}
