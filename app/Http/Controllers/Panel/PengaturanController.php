<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinDesignSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('panel.pengaturan', [
            'design' => UlinDesignSettings::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'font_family' => ['required', Rule::in(array_keys(UlinDesignSettings::fontCatalog()))],
            'font_scale' => ['required', 'in:90,100,110,120'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'border_radius' => ['required', 'in:8,16,24'],
            'default_theme' => ['required', 'in:system,light,dark'],
            'layout_density' => ['required', 'in:compact,comfortable,spacious'],
            'tts_voice_profile' => ['nullable', Rule::in(array_keys(UlinDesignSettings::ttsProfiles()))],
            'tts_voice_speaker' => ['nullable', 'string', 'max:120'],
            'tts_rate' => ['nullable', 'in:0.75,0.9,1.0,1.15,1.3'],
        ]);

        UlinDesignSettings::save($validated);

        return redirect()->route('panel.pengaturan')
            ->with('status', 'Pengaturan desain halaman disimpan secara global untuk semua pengguna.');
    }

    public function reset(): RedirectResponse
    {
        UlinDesignSettings::reset();

        return redirect()->route('panel.pengaturan')
            ->with('status', 'Pengaturan desain halaman dikembalikan ke standar awal.');
    }
}
