<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManajemenUserController extends Controller
{
    public function index(): View
    {
        $activeUser = UlinAuthService::activeUser();
        $users = array_filter(
            UlinAuthService::accounts(),
            fn (array $user): bool => (string) $user['id'] !== (string) $activeUser['id']
        );

        return view('panel.manajemen-users', [
            'users' => $users,
            'roles' => UlinAuthService::roleDefinitions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'unit' => ['required', 'string', 'max:150'],
            'role_key' => ['required', 'in:pemohon,verifikator,kepala_unit,pimpinan,petugas'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $created = UlinAuthService::addUser($validated);

        return redirect()->route('panel.users')
            ->with('status', "User {$created['name']} ({$created['role']}) berhasil ditambahkan.");
    }

    public function updateRole(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'role_key' => ['required', 'in:pemohon,verifikator,kepala_unit,pimpinan,petugas'],
        ]);

        UlinAuthService::updateUserRole($id, $validated['role_key']);

        return redirect()->route('panel.users')
            ->with('status', 'Peran user berhasil diperbarui.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'unit' => ['required', 'string', 'max:150'],
            'role_key' => ['required', 'in:pemohon,verifikator,kepala_unit,pimpinan,petugas'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        UlinAuthService::updateUser($id, $validated);

        return redirect()->route('panel.users')
            ->with('status', "Data user {$validated['name']} berhasil diperbarui.");
    }

    public function destroy(string $id): RedirectResponse
    {
        UlinAuthService::deleteUser($id);

        return redirect()->route('panel.users')
            ->with('status', 'User berhasil dihapus dari daftar aktif.');
    }

    public function reset(): RedirectResponse
    {
        UlinAuthService::resetUsers();

        return redirect()->route('panel.users')
            ->with('status', 'Daftar user dikembalikan ke data awal.');
    }
}
