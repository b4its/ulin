<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\EdgeTtsService;
use App\Support\UlinDesignSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TtsController extends Controller
{
    public function speak(Request $request): Response
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:2500'],
            'profile' => ['nullable', 'string', 'max:64'],
            'preset' => ['nullable', 'string', 'max:64'],
            'speaker' => ['nullable', 'string', 'max:120'],
            'rate' => ['nullable', 'numeric', 'min:0.5', 'max:2.0'],
        ]);

        $cfg = UlinDesignSettings::ttsConfig();
        $variants = UlinDesignSettings::ttsProfiles();
        $speakers = UlinDesignSettings::ttsSpeakers();

        $profileKey = $validated['profile'] ?? ($validated['preset'] === 'aksesibilitas' ? 'artikulasi_pelan' : null) ?? $cfg['profile'];
        $speakerKey = $validated['speaker'] ?? $cfg['speaker'];
        $vMeta = $variants[$profileKey] ?? $variants['ramah_jelas'];
        $sMeta = $speakers[$speakerKey] ?? null;

        $basePitch = ($sMeta['basePitch'] ?? $vMeta['pitch']) + ($vMeta['pitchOffset'] ?? 0.0);
        $userRate = isset($validated['rate']) ? (float) $validated['rate'] : (float) (UlinDesignSettings::current()['tts_rate'] ?? 1.0);
        $effectiveRate = $vMeta['rate'] * $userRate;

        $resolved = EdgeTtsService::resolveVoiceAndProsody([
            'neural' => $sMeta['neural'] ?? (preg_match('/^[a-z]{2,3}-[A-Z]{2}-[A-Za-z0-9]+Neural$/', (string) $speakerKey) ? $speakerKey : ''),
            'lang' => $sMeta['lang'] ?? $vMeta['lang'],
            'gender' => $sMeta['gender'] ?? ($vMeta['gender'] ?? 'female'),
            'pitch' => max(0.5, min(1.6, $basePitch)),
            'rate' => max(0.55, min(1.75, $effectiveRate)),
        ]);

        $gender = $sMeta['gender'] ?? ($vMeta['gender'] ?? 'female');
        $lang = $sMeta['lang'] ?? $vMeta['lang'];
        $fallbackVoice = str_starts_with(strtolower((string) $lang), 'en')
            ? ($gender === 'male' ? 'en-US-GuyNeural' : 'en-US-AriaNeural')
            : ($gender === 'male' ? 'id-ID-ArdiNeural' : 'id-ID-GadisNeural');

        $mp3 = EdgeTtsService::synthesize(
            $validated['text'],
            $resolved['voice'],
            $resolved['rate'],
            $resolved['pitch'],
            $fallbackVoice
        );

        if (! $mp3) {
            return response('', 503);
        }

        return response($mp3, 200, [
            'Content-Type' => 'audio/mpeg',
            'Content-Length' => (string) strlen($mp3),
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
