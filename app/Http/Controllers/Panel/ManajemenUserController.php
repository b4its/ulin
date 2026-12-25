<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Models\User;
use App\Services\AuditService;
use App\Support\UlinAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ManajemenUserController extends Controller
{
    public function index(Request $request): View
    {
        $activeUser = UlinAuthService::activeUser();
        $query = trim((string) $request->query('q', ''));

        $users = array_filter(
            UlinAuthService::accounts(includeInactive: true),
            function (array $user) use ($activeUser, $query): bool {
                if ((string) $user['id'] === (string) $activeUser['id']) {
                    return false;
                }

                if ($query === '') {
                    return true;
                }

                return str_contains(strtolower($user['name']), strtolower($query))
                    || str_contains(strtolower($user['email']), strtolower($query));
            }
        );

        return view('panel.manajemen-users', [
            'users' => $users,
            'roles' => UlinAuthService::roleDefinitions(),
            'units' => Unit::query()->where('is_active', true)->orderBy('id')->get(),
            'query' => $query,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'unit' => ['required', 'string', 'max:150'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'role_key' => ['required', 'in:pemohon,verifikator,kepala_unit,pimpinan,petugas,super_admin'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'email.required' => 'Email pengguna wajib diisi.',
            'email.email' => 'Format email pengguna belum valid.',
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
            'unit.required' => 'Label unit / bagian wajib diisi.',
            'role_key.required' => 'Peran pengguna wajib dipilih.',
            'password.required' => 'Kata sandi wajib diisi minimal 6 karakter.',
            'password.min' => 'Kata sandi minimal terdiri dari 6 karakter.',
        ]);

        $created = UlinAuthService::addUser($validated);
        $actor = UlinAuthService::activeUser();

        AuditService::record(
            'USER-'.$created['id'],
            'Tambah Pengguna Baru',
            "User {$created['name']} ({$created['role']}) ditambahkan.",
            'administrasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role'],
            'user',
            (int) $created['id']
        );

        return redirect()->route('panel.users')
            ->with('status', "Pengguna {$created['name']} ({$created['role']}) berhasil ditambahkan.");
    }

    public function updateRole(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'role_key' => ['required', 'in:pemohon,verifikator,kepala_unit,pimpinan,petugas,super_admin'],
        ]);

        $target = User::withTrashed()->findOrFail($id);
        $oldRole = $target->role_key;
        UlinAuthService::updateUserRole($id, $validated['role_key']);
        $actor = UlinAuthService::activeUser();

        AuditService::record(
            'USER-'.$id,
            'Perubahan Role Pengguna',
            "Peran {$target->name} diubah dari {$oldRole} ke {$validated['role_key']}.",
            'administrasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role'],
            'user',
            (int) $id,
            ['role_key' => $oldRole],
            ['role_key' => $validated['role_key']]
        );

        return redirect()->route('panel.users')
            ->with('status', 'Peran pengguna berhasil diperbarui.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'unit' => ['required', 'string', 'max:150'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'role_key' => ['required', 'in:pemohon,verifikator,kepala_unit,pimpinan,petugas,super_admin'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'email.required' => 'Email pengguna wajib diisi.',
            'email.email' => 'Format email pengguna belum valid.',
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
            'unit.required' => 'Label unit / bagian wajib diisi.',
            'role_key.required' => 'Peran pengguna wajib dipilih.',
            'password.min' => 'Kata sandi minimal terdiri dari 6 karakter.',
        ]);

        UlinAuthService::updateUser($id, $validated);
        $actor = UlinAuthService::activeUser();

        AuditService::record(
            'USER-'.$id,
            'Pembaruan Data Pengguna',
            "Data akun {$validated['name']} diperbarui.",
            'administrasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role'],
            'user',
            (int) $id
        );

        return redirect()->route('panel.users')
            ->with('status', "Data pengguna {$validated['name']} berhasil diperbarui.");
    }

    public function destroy(string $id): RedirectResponse
    {
        $target = User::query()->findOrFail($id);
        $ok = UlinAuthService::deactivateUser($id);
        $actor = UlinAuthService::activeUser();

        if (! $ok) {
            return redirect()->route('panel.users')
                ->with('status', 'Akun ini tidak dapat dinonaktifkan.');
        }

        AuditService::record(
            'USER-'.$id,
            'Penonaktifan Pengguna',
            "Akun {$target->name} dinonaktifkan (riwayat tiket & audit tetap dipertahankan).",
            'administrasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role'],
            'user',
            (int) $id,
            ['is_active' => true],
            ['is_active' => false]
        );

        return redirect()->route('panel.users')
            ->with('status', "Pengguna {$target->name} dinonaktifkan dengan aman (riwayat tetap tersimpan).");
    }

    public function reactivate(string $id): RedirectResponse
    {
        $ok = UlinAuthService::reactivateUser($id);
        $actor = UlinAuthService::activeUser();

        if ($ok) {
            AuditService::record(
                'USER-'.$id,
                'Pengaktifan Kembali Pengguna',
                "Akun #{$id} diaktifkan kembali.",
                'administrasi',
                (int) $actor['id'],
                $actor['name'],
                $actor['role'],
                'user',
                (int) $id
            );
        }

        return redirect()->route('panel.users')
            ->with('status', $ok ? 'Akun pengguna berhasil diaktifkan kembali.' : 'Akun tidak ditemukan.');
    }

    public function reset(): RedirectResponse
    {
        abort_if(app()->isProduction() || ! config('ulin.demo_mode', false), 403, 'Operasi reset data user dinonaktifkan di lingkungan production.');

        User::withTrashed()->whereNotIn('email', array_column(UlinAuthService::defaultAccounts(), 'email'))->forceDelete();
        UlinAuthService::ensureSeeded(force: true);

        return redirect()->route('panel.users')
            ->with('status', 'Daftar akun contoh dikembalikan ke data awal.');
    }
}
