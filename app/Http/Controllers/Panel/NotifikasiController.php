<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\RoleNotification;
use App\Support\UlinAuthService;
use App\Support\UlinWorkflowStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function poll(): JsonResponse
    {
        $user = UlinAuthService::activeUser();

        return response()->json([
            'role' => $user['role'],
            'notifications' => UlinWorkflowStore::notificationsForRole($user['role_key']),
        ]);
    }

    public function index(): View
    {
        $user = UlinAuthService::activeUser();

        return view('panel.notifikasi', [
            'roles' => UlinAuthService::roleDefinitions(),
            'myNotifications' => UlinWorkflowStore::notificationsForRole($user['role_key']),
            'isPimpinan' => UlinAuthService::isPimpinan($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(UlinAuthService::isPimpinan(), 403, 'Hanya Pimpinan yang dapat membuat notifikasi.');
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'detail' => ['required', 'string', 'max:400'],
            'target_roles' => ['required', 'array', 'min:1'],
            'target_roles.*' => ['in:pemohon,verifikator,kepala_unit,pimpinan,petugas'],
        ]);

        UlinWorkflowStore::broadcastNotification(
            $validated['title'],
            $validated['detail'],
            $validated['target_roles'],
            UlinAuthService::activeUser()
        );

        return redirect()->route('panel.notifikasi')
            ->with('status', "Notifikasi \"{$validated['title']}\" berhasil dikirim ke role terpilih.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isPimpinan(), 403, 'Hanya Pimpinan yang dapat mengubah notifikasi.');
        $notif = RoleNotification::query()->findOrFail($id);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'detail' => ['required', 'string', 'max:400'],
        ]);

        $notif->update($validated);

        return redirect()->route('panel.notifikasi')
            ->with('status', "Notifikasi \"{$notif->title}\" berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isPimpinan(), 403, 'Hanya Pimpinan yang dapat menghapus notifikasi.');
        $notif = RoleNotification::query()->findOrFail($id);
        $title = $notif->title;
        $notif->delete();

        return redirect()->route('panel.notifikasi')
            ->with('status', "Notifikasi \"{$title}\" berhasil dihapus.");
    }
}
