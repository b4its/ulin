<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class A11yPreferenceController extends Controller
{
    private const BOOLEAN_KEYS = [
        'tts_enabled',
        'select_speak',
        'contrast',
        'invert',
        'colorblind',
        'extradim',
        'cursor_guide',
        'live_caption',
        'flash_notif',
        'audio_mono',
        'assistive_touch',
        'voice_access',
        'focus',
        'quick_tap',
        'guided_access',
        'spacing',
        'motion',
    ];

    public function show(): JsonResponse
    {
        $user = UlinAuthService::resolveAuthenticatedUser();
        if (! $user || ! $user->is_active || $user->trashed()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'ok' => true,
            'scope' => 'user_'.$user->id,
            'preferences' => self::sanitize(is_array($user->a11y_preferences) ? $user->a11y_preferences : []),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = UlinAuthService::resolveAuthenticatedUser();
        if (! $user || ! $user->is_active || $user->trashed()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.scale' => ['nullable', 'string', 'in:100,115,130,150'],
            'preferences.timeout' => ['nullable', 'string', 'in:4000,10000,30000'],
            'preferences.tts_rate' => ['nullable', 'string', 'in:0.85,1.0,1.25'],
            'preferences.assist_x' => ['nullable', 'integer', 'min:0', 'max:4000'],
            'preferences.assist_y' => ['nullable', 'integer', 'min:0', 'max:4000'],
        ]);

        $raw = (array) $request->input('preferences', []);
        $clean = self::sanitize(array_merge($raw, $validated['preferences']));

        $user->update(['a11y_preferences' => $clean]);

        return response()->json([
            'ok' => true,
            'scope' => 'user_'.$user->id,
            'preferences' => $clean,
        ]);
    }

    public function reset(): JsonResponse
    {
        $user = UlinAuthService::resolveAuthenticatedUser();
        if (! $user || ! $user->is_active || $user->trashed()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user->update(['a11y_preferences' => null]);

        return response()->json([
            'ok' => true,
            'scope' => 'user_'.$user->id,
            'preferences' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function sanitize(array $input): array
    {
        $scale = isset($input['scale']) && in_array((string) $input['scale'], ['100', '115', '130', '150'], true)
            ? (string) $input['scale']
            : '100';
        $timeout = isset($input['timeout']) && in_array((string) $input['timeout'], ['4000', '10000', '30000'], true)
            ? (string) $input['timeout']
            : '4000';
        $ttsRate = isset($input['tts_rate']) && in_array((string) $input['tts_rate'], ['0.85', '1.0', '1.25'], true)
            ? (string) $input['tts_rate']
            : '1.0';

        $clean = [
            'scale' => $scale,
            'timeout' => $timeout,
            'tts_rate' => $ttsRate,
        ];

        foreach (self::BOOLEAN_KEYS as $key) {
            $clean[$key] = filter_var($input[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        if (isset($input['assist_x']) && is_numeric($input['assist_x'])) {
            $clean['assist_x'] = max(0, min(4000, (int) $input['assist_x']));
        }
        if (isset($input['assist_y']) && is_numeric($input['assist_y'])) {
            $clean['assist_y'] = max(0, min(4000, (int) $input['assist_y']));
        }

        return $clean;
    }
}
