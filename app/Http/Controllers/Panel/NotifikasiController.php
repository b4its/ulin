<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\RoleNotification;
use App\Models\UlinNotification;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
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
        return $this->renderUnifiedPage($request);
    }

    public function index(Request $request): View
    {
        return $this->renderUnifiedPage($request);
    }

    private function renderUnifiedPage(Request $request): View
    {
        $user = UlinAuthService::activeUser();
        $isAdmin = UlinAuthService::isAdmin($user);
        $roles = UlinAuthService::roleDefinitions();
        $category = (string) $request->query('kategori', 'ALL');
        $readState = (string) $request->query('status', 'all');
        $selectedRole = (string) $request->query('role', 'MY');

        $notifications = NotificationService::paginateHistoryForUser((int) $user['id'], $category, $readState);
        $unreadCount = UlinNotification::query()
            ->where('user_id', (int) $user['id'])
            ->whereNull('read_at')
            ->count();

        $roleGroups = [];
        $adminNotifications = collect();

        if ($isAdmin) {
            if (UlinNotification::query()->count() < 5) {
                NotificationService::syncFromExistingWorkflowData();
            }

            $allNotifs = UlinNotification::query()
                ->with(['ticket', 'user'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(120)
                ->get()
                ->map(function (UlinNotification $n) use ($roles): array {
                    $rKey = $n->role_key ?: ($n->user?->role_key ?? 'pemohon');
                    $dt = $n->created_at?->timezone('Asia/Jakarta');

                    return [
                        'id' => $n->id,
                        'role_key' => $rKey,
                        'role_label' => $roles[$rKey]['label'] ?? ucfirst(str_replace('_', ' ', $rKey)),
                        'title' => UlinPrdService::sanitizeInformativeText($n->title),
                        'detail' => UlinPrdService::sanitizeInformativeText($n->message),
                        'priority' => $n->priority ?? 'MEDIUM',
                        'date_label' => $dt?->translatedFormat('d M Y') ?? '-',
                        'time_label' => $dt ? $dt->format('H:i').' WIB' : '-',
                        'time' => $n->created_at?->diffForHumans() ?? 'Baru saja',
                        'timestamp' => $n->created_at?->timestamp ?? time(),
                        'action_url' => $n->action_url ?: ($n->ticket ? route('panel.pelacakan.detail', $n->ticket->ticket_code) : null),
                        'is_read' => $n->read_at !== null,
                    ];
                });

            foreach ($roles as $rKey => $rMeta) {
                $items = $allNotifs->where('role_key', $rKey)->values();
                $roleGroups[$rKey] = [
                    'key' => $rKey,
                    'label' => $rMeta['label'],
                    'initials' => $rMeta['initials'],
                    'count' => $items->count(),
                    'items' => $items,
                ];
            }

            if ($selectedRole === 'ALL') {
                $adminNotifications = $allNotifs->values();
            } elseif (isset($roleGroups[$selectedRole])) {
                $adminNotifications = $roleGroups[$selectedRole]['items'];
            }
        }

        return view('panel.notifikasi-riwayat', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'selectedCategory' => $category,
            'selectedReadState' => $readState,
            'canBroadcast' => $isAdmin || UlinAuthService::canAccess($user['role_key'], 'notifikasi'),
            'isAdmin' => $isAdmin,
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'roleGroups' => $roleGroups,
            'adminNotifications' => $adminNotifications,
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

    public function store(Request $request): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat mengirim siaran notifikasi.');
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'detail' => ['required', 'string', 'max:400'],
            'priority' => ['nullable', 'in:CRITICAL,HIGH,MEDIUM,LOW'],
            'target_roles' => ['required', 'array', 'min:1'],
            'target_roles.*' => ['in:pemohon,verifikator,kepala_unit,pimpinan,petugas'],
        ], [
            'title.required' => 'Judul pemberitahuan wajib diisi.',
            'detail.required' => 'Isi pesan notifikasi wajib diisi.',
            'target_roles.required' => 'Pilih minimal satu role penerima notifikasi.',
            'target_roles.min' => 'Pilih minimal satu role penerima notifikasi.',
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
            ->with('status', "Pemberitahuan \"{$validated['title']}\" berhasil dikirim ke peran terpilih.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat mengubah notifikasi.');
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'detail' => ['required', 'string', 'max:400'],
        ], [
            'title.required' => 'Judul notifikasi wajib diisi.',
            'detail.required' => 'Isi pesan notifikasi wajib diisi.',
        ]);

        if ($ulinNotif = UlinNotification::query()->find($id)) {
            $ulinNotif->update([
                'title' => $validated['title'],
                'message' => $validated['detail'],
            ]);

            return redirect()->route('panel.notifikasi')
                ->with('status', "Notifikasi \"{$ulinNotif->title}\" berhasil diperbarui.");
        }

        $notif = RoleNotification::query()->findOrFail($id);
        $notif->update($validated);

        return redirect()->route('panel.notifikasi')
            ->with('status', "Notifikasi \"{$notif->title}\" berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat menghapus notifikasi.');
        if ($ulinNotif = UlinNotification::query()->find($id)) {
            $title = $ulinNotif->title;
            $ulinNotif->delete();

            return redirect()->route('panel.notifikasi')
                ->with('status', "Notifikasi \"{$title}\" berhasil dihapus.");
        }

        $notif = RoleNotification::query()->findOrFail($id);
        $title = $notif->title;
        $notif->delete();

        return redirect()->route('panel.notifikasi')
            ->with('status', "Notifikasi \"{$title}\" berhasil dihapus.");
    }
}
