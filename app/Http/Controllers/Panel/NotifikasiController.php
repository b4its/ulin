<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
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
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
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
}
