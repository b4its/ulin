<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanduanPreferenceController extends Controller
{
    public function show(): JsonResponse
    {
        $user = UlinAuthService::resolveAuthenticatedUser();
        if (! $user || ! $user->is_active || $user->trashed()) {
            return response()->json(['message' => 'Autentikasi diperlukan.'], 401);
        }

        $prefs = self::sanitize(is_array($user->panduan_preferences) ? $user->panduan_preferences : []);
        $roleKey = (string) $user->role_key;
        $autoEnabled = ($prefs['roles'][$roleKey]['auto_enabled'] ?? true) !== false;

        return response()->json([
            'ok' => true,
            'scope' => "user_{$user->id}:{$roleKey}",
            'role_key' => $roleKey,
            'auto_enabled' => $autoEnabled,
            'preferences' => $prefs,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = UlinAuthService::resolveAuthenticatedUser();
        if (! $user || ! $user->is_active || $user->trashed()) {
            return response()->json(['message' => 'Autentikasi diperlukan.'], 401);
        }

        $validated = $request->validate([
            'auto_enabled' => ['required', 'boolean'],
            'dismissed_reason' => ['nullable', 'string', 'max:40'],
        ]);

        $roleKey = (string) $user->role_key;
        $existing = self::sanitize(is_array($user->panduan_preferences) ? $user->panduan_preferences : []);
        $autoEnabled = (bool) $validated['auto_enabled'];
        $reason = trim((string) ($validated['dismissed_reason'] ?? ($autoEnabled ? 'enabled' : 'skipped')));

        $existing['roles'][$roleKey] = [
            'auto_enabled' => $autoEnabled,
            'dismissed_reason' => $reason !== '' ? $reason : ($autoEnabled ? 'enabled' : 'skipped'),
            'updated_at' => now()->toIso8601String(),
        ];

        $user->update(['panduan_preferences' => $existing]);

        return response()->json([
            'ok' => true,
            'scope' => "user_{$user->id}:{$roleKey}",
            'role_key' => $roleKey,
            'auto_enabled' => $autoEnabled,
            'preferences' => $existing,
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function sanitize(array $input): array
    {
        $roles = [];
        $rawRoles = is_array($input['roles'] ?? null) ? $input['roles'] : [];
        foreach ($rawRoles as $rKey => $entry) {
            if (! is_string($rKey) || ! is_array($entry)) {
                continue;
            }
            $roles[$rKey] = [
                'auto_enabled' => ($entry['auto_enabled'] ?? true) !== false,
                'dismissed_reason' => is_string($entry['dismissed_reason'] ?? null)
                    ? mb_substr($entry['dismissed_reason'], 0, 40)
                    : null,
                'updated_at' => is_string($entry['updated_at'] ?? null) ? $entry['updated_at'] : null,
            ];
        }

        return ['roles' => $roles];
    }
}
