<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\RoleNotification;
use App\Models\UlinNotification;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Support\UlinAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function poll(): JsonResponse
    {
        $user = UlinAuthService::activeUser();
        $data = NotificationService::dropdownForUser((int) $user['id']);

        return response()->json([
            'role' => $user['role'],
            'unread_count' => $data['unread_count'],
            'notifications' => $data['items'],
        ]);
    }

    public function history(Request $request): View
    {
        $user = UlinAuthService::activeUser();
        $category = (string) $request->query('kategori', 'ALL');
        $readState = (string) $request->query('status', 'all');

        $notifications = NotificationService::paginateHistoryForUser((int) $user['id'], $category, $readState);
        $unreadCount = UlinNotification::query()
            ->where('user_id', (int) $user['id'])
            ->whereNull('read_at')
            ->count();

        return view('panel.notifikasi-riwayat', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'selectedCategory' => $category,
            'selectedReadState' => $readState,
            'canBroadcast' => UlinAuthService::isAdmin($user) || UlinAuthService::canAccess($user['role_key'], 'notifikasi'),
        ]);
    }

    public function markRead(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = UlinAuthService::activeUser();
        $ok = NotificationService::markRead($id, (int) $user['id']);

        if (! $ok) {
            abort(403, 'Notifikasi ini tidak dapat diakses.');
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = UlinAuthService::activeUser();
        NotificationService::markAllRead((int) $user['id']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Seluruh notifikasi Anda ditandai sudah dibaca.');
    }

    public function index(): View
    {
        $user = UlinAuthService::activeUser();

        return view('panel.notifikasi', [
            'roles' => UlinAuthService::roleDefinitions(),
            'myNotifications' => NotificationService::dropdownForUser((int) $user['id'])['items'],
            'isPimpinan' => UlinAuthService::isAdmin($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat mengirim siaran notifikasi.');
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'detail' => ['required', 'string', 'max:400'],
            'priority' => ['nullable', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'target_roles' => ['required', 'array', 'min:1'],
            'target_roles.*' => ['in:pemohon,verifikator,kepala_unit,pimpinan,petugas'],
        ]);

        $actor = UlinAuthService::activeUser();
        $priority = strtoupper((string) ($validated['priority'] ?? 'HIGH'));

        foreach ($validated['target_roles'] as $roleKey) {
            NotificationService::sendToRole(
                $roleKey,
                'ADMIN_BROADCAST',
                $validated['title'],
                $validated['detail'],
                null,
                null,
                null,
                $priority,
                route('panel.notifikasi.riwayat')
            );
        }

        AuditService::record(
            'BROADCAST',
            'Siaran Notifikasi',
            "{$validated['title']} (Target: ".implode(', ', $validated['target_roles']).')',
            'notifikasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role']
        );

        return redirect()->route('panel.notifikasi')
            ->with('status', "Notifikasi \"{$validated['title']}\" berhasil dikirim ke role terpilih.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat mengubah notifikasi.');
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
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat menghapus notifikasi.');
        $notif = RoleNotification::query()->findOrFail($id);
        $title = $notif->title;
        $notif->delete();

        return redirect()->route('panel.notifikasi')
            ->with('status', "Notifikasi \"{$title}\" berhasil dihapus.");
    }
}
