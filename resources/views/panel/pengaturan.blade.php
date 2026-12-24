@extends('layouts.panel')

@section('title', 'Pengaturan · ULin')
@section('header_kicker', 'ULIN / PENGATURAN DESAIN')
@section('header_title', 'Pengaturan Desain & Tampilan')
@section('header_subtitle', 'Sesuaikan tipografi, ukuran teks, warna aksen, dan tata letak halaman secara global untuk semua pengguna.')

@section('content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        {{-- Global Design Form --}}
        <div class="lg:col-span-8 rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-7 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-ulin-amber/15 text-ulin-amber flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-palette text-base"></i>
                    </span>
                    <div>
                        <h2 class="font-editorial text-2xl text-ulin-espresso">Pengaturan Halaman Global</h2>
                        <p class="text-xs text-ulin-muted mt-0.5">Perubahan disimpan ke database dan langsung dilihat oleh seluruh pengguna.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('panel.pengaturan.reset') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-full border border-ulin-border bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Reset Desain</span>
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('panel.pengaturan.update') }}" class="space-y-5">
                @csrf

                {{-- Font Family (Google Fonts: All Categories) --}}
                <div class="space-y-2">
                    <label for="font_family" class="block text-xs font-semibold text-ulin-espresso">Jenis Font Utama (Google Fonts)</label>
                    <select id="font_family" name="font_family" data-searchable-select="Cari nama font (mis. Josefin, Serif, Mono)..."
                            class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                        @foreach (\App\Support\UlinDesignSettings::groupedFonts() as $category => $items)
                            <optgroup label="{{ $category }}">
                                @foreach ($items as $key => $meta)
                                    <option value="{{ $key }}" @selected($design['font_family'] === $key)>{{ $meta['label'] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                {{-- Font Scale (Kecil, Normal, Besar, Ekstra Besar) --}}
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="block text-xs font-semibold text-ulin-espresso">Ukuran Teks (Skala Font)</span>
                        <span class="text-[11px] text-ulin-muted flex items-center gap-3">
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600 dark:bg-emerald-400"></span> Tersimpan</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-orange-500 dark:bg-orange-400"></span> Dipilih (Belum disimpan)</span>
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @foreach ([
                            '90' => ['label' => 'Kecil', 'sub' => '90%'],
                            '100' => ['label' => 'Normal', 'sub' => '100%'],
                            '110' => ['label' => 'Besar', 'sub' => '110%'],
                            '120' => ['label' => 'Ekstra Besar', 'sub' => '120%'],
                        ] as $val => $meta)
                            @php
                                $isSaved = $design['font_scale'] === (string) $val;
                            @endphp
                            <label data-option-group="font_scale"
                                   data-saved="{{ $isSaved ? 'true' : 'false' }}"
                                   class="relative flex flex-col items-center justify-center rounded-xl p-3 cursor-pointer transition-all {{ $isSaved ? 'border-2 border-emerald-600 dark:border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30 font-bold' : 'border border-ulin-border bg-ulin-cream/50 hover:border-orange-400 dark:hover:border-orange-400' }}">
                                <input type="radio" name="font_scale" value="{{ $val }}" @checked($isSaved) class="sr-only">
                                @if ($isSaved)
                                    <span class="absolute top-1.5 right-1.5 text-[10px] text-emerald-700 dark:text-emerald-300" title="Tersimpan">
                                        <i class="fa-solid fa-circle-check"></i>
                                    </span>
                                @endif
                                <span class="text-xs font-bold text-ulin-espresso">{{ $meta['label'] }}</span>
                                <span class="text-[11px] text-ulin-muted">{{ $meta['sub'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Primary Accent Color (Color Wheel Modal + Side-by-Side Preview & Previous Swatch) --}}
                <div class="space-y-2">
                    <span class="block text-xs font-semibold text-ulin-espresso">Warna Aksen Utama</span>
                    <input type="hidden" id="accent_color_input" name="accent_color" value="{{ $design['accent_color'] }}">

                    <div class="flex flex-wrap items-center gap-3">
                        {{-- Left Swatch: Active / Temporary Preview Color --}}
                        <button type="button"
                                id="accent-current-btn"
                                data-saved-color="{{ $design['accent_color'] }}"
                                class="inline-flex items-center gap-2.5 rounded-xl border-2 border-emerald-600 dark:border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30 px-3.5 py-2.5 cursor-pointer transition-all">
                            <span id="accent-current-dot" class="w-6 h-6 rounded-full border border-white/50 shadow-xs shrink-0" style="background-color: {{ $design['accent_color'] }}"></span>
                            <span class="text-left">
                                <span id="accent-current-label" class="block text-xs font-bold text-ulin-espresso">{{ strtoupper($design['accent_color']) }}</span>
                                <span id="accent-current-sub" class="block text-[10px] text-emerald-700 dark:text-emerald-300 font-semibold">Tersimpan · Klik ubah</span>
                            </span>
                        </button>

                        {{-- Right Swatch: Previous Saved Color (shown side-by-side when previewing a new color) --}}
                        <button type="button"
                                id="accent-prev-btn"
                                class="hidden inline-flex items-center gap-2.5 rounded-xl border-2 border-emerald-600 dark:border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30 px-3.5 py-2.5 cursor-pointer transition-all hover:opacity-90"
                                title="Klik untuk kembali ke warna sebelumnya">
                            <span id="accent-prev-dot" class="w-6 h-6 rounded-full border border-white/50 shadow-xs shrink-0" style="background-color: {{ $design['accent_color'] }}"></span>
                            <span class="text-left">
                                <span id="accent-prev-label" class="block text-xs font-bold text-ulin-espresso">{{ strtoupper($design['accent_color']) }}</span>
                                <span class="block text-[10px] text-emerald-700 dark:text-emerald-300 font-semibold">Sebelumnya · Klik kembali</span>
                            </span>
                        </button>
                    </div>
                </div>

                {{-- Default Theme, Border Radius, Layout Density --}}
                <div class="grid sm:grid-cols-3 gap-4">
                    <div class="space-y-1.5">
                        <label for="default_theme" class="block text-xs font-semibold text-ulin-espresso">Tema Default</label>
                        <select id="default_theme" name="default_theme"
                                class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                            <option value="system" @selected($design['default_theme'] === 'system')>Sesuai Pengguna</option>
                            <option value="light" @selected($design['default_theme'] === 'light')>Terang (Warm Cream)</option>
                            <option value="dark" @selected($design['default_theme'] === 'dark')>Gelap (Espresso)</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="border_radius" class="block text-xs font-semibold text-ulin-espresso">Sudut Kartu</label>
                        <select id="border_radius" name="border_radius"
                                class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                            <option value="8" @selected($design['border_radius'] === '8')>Minimal (8px)</option>
                            <option value="16" @selected($design['border_radius'] === '16')>Standar (16px)</option>
                            <option value="24" @selected($design['border_radius'] === '24')>Membulat (24px)</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="layout_density" class="block text-xs font-semibold text-ulin-espresso">Kerapatan Halaman</label>
                        <select id="layout_density" name="layout_density"
                                class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                            <option value="compact" @selected($design['layout_density'] === 'compact')>Ringkas (Compact)</option>
                            <option value="comfortable" @selected($design['layout_density'] === 'comfortable')>Nyaman (Standar)</option>
                            <option value="spacious" @selected($design['layout_density'] === 'spacious')>Lega (Spacious)</option>
                        </select>
                    </div>
                </div>

                {{-- Text-to-Speech Voice Configuration & Audio Preview --}}
                <div class="rounded-2xl border border-ulin-border bg-ulin-cream/55 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-amber">
                                <i class="fa-solid fa-volume-high mr-1"></i> Suara Text-to-Speech (Aksesibilitas)
                            </h3>
                            <p class="text-[11px] text-ulin-muted">Didukung suara neural alami <strong>Edge TTS (GadisNeural &amp; ArdiNeural)</strong> dengan cadangan suara perangkat.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="space-y-1">
                            <label for="tts_voice_profile" class="block text-xs font-semibold text-ulin-espresso">Varian Suara</label>
                            <select id="tts_voice_profile" name="tts_voice_profile" data-searchable-select="Cari varian suara..."
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                                @foreach (\App\Support\UlinDesignSettings::ttsVariants() as $vKey => $vMeta)
                                    <option value="{{ $vKey }}" @selected(($design['tts_voice_profile'] ?? 'ramah_jelas') === $vKey)>{{ $vMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label for="tts_voice_speaker" class="block text-xs font-semibold text-ulin-espresso">Pengisi Suara</label>
                            <select id="tts_voice_speaker" name="tts_voice_speaker" data-searchable-select="Cari pengisi suara (Gadis, Ardi, Aria, Multilingual)..."
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                                <optgroup label="Persona Pengisi Suara ULin">
                                    @foreach (\App\Support\UlinDesignSettings::ttsSpeakers() as $sKey => $sMeta)
                                        @if (empty($sMeta['neural']) || ! str_starts_with($sKey, $sMeta['neural']))
                                            <option value="{{ $sKey }}" @selected(($design['tts_voice_speaker'] ?? 'sari_wanita_id') === $sKey)>{{ $sMeta['label'] }}</option>
                                        @endif
                                    @endforeach
                                </optgroup>
                                <optgroup label="AI Voices Neural (json2video / Edge TTS)">
                                    @foreach (\App\Support\UlinDesignSettings::ttsSpeakers() as $sKey => $sMeta)
                                        @if (! empty($sMeta['neural']) && str_starts_with($sKey, $sMeta['neural']))
                                            <option value="{{ $sKey }}" @selected(($design['tts_voice_speaker'] ?? 'sari_wanita_id') === $sKey)>{{ $sMeta['label'] }}</option>
                                        @endif
                                    @endforeach
                                </optgroup>
                                <optgroup id="tts-device-voices-group" label="Suara Perangkat / Browser"></optgroup>
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label for="tts_rate" class="block text-xs font-semibold text-ulin-espresso">Kecepatan Bicara</label>
                            <select id="tts_rate" name="tts_rate"
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                                @foreach (['0.75' => '0.75x (Pelan)', '0.9' => '0.90x (Santai)', '1.0' => '1.00x (Normal)', '1.15' => '1.15x (Cepat)', '1.3' => '1.30x (Ekstra Cepat)'] as $rVal => $rLabel)
                                    <option value="{{ $rVal }}" @selected(($design['tts_rate'] ?? '1.0') === $rVal)>{{ $rLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2 pt-1">
                        <label for="tts-preview-text" class="block text-[11px] font-semibold text-ulin-espresso">Teks Uji &amp; Pratinjau Suara</label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" id="tts-preview-text"
                                   value="Halo, ini adalah pratinjau suara Text to Speech sistem ULin Unit Layanan Insiden dan Notifikasi."
                                   class="flex-1 rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" id="tts-preview-play-btn"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-ulin-espresso dark:bg-ulin-amber px-3.5 py-2 text-xs font-semibold text-[#FAF6F0] hover:opacity-90 cursor-pointer">
                                    <i class="fa-solid fa-play"></i>
                                    <span>Dengarkan</span>
                                </button>
                                <button type="button" id="tts-preview-stop-btn"
                                        class="inline-flex items-center gap-1 rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                    <i class="fa-solid fa-stop"></i>
                                    <span>Stop</span>
                                </button>
                            </div>
                        </div>
                        <p id="tts-preview-status" class="text-[11px] text-ulin-muted">Siap memutar pratinjau suara sesuai pilihan di atas.</p>
                    </div>
                </div>

                <div class="pt-2 border-t border-ulin-border flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-ulin-espresso cursor-pointer select-none">
                        <input type="checkbox" id="live-page-preview-toggle" checked class="rounded border-ulin-border text-ulin-amber focus:ring-ulin-amber">
                        <span>Pratinjau langsung sebelum disimpan</span>
                    </label>
                    <button type="submit"
                            class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Desain</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Real-Time Interactive Preview Card --}}
        <aside class="lg:col-span-4 space-y-5">
            <div id="design-live-preview"
                 class="rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-6 space-y-4 transition-all duration-200 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] uppercase tracking-widest font-bold text-ulin-amber">Pratinjau Real-Time</span>
                    <span id="preview-meta-badge" class="px-2.5 py-0.5 rounded-full bg-ulin-sand text-[10px] font-semibold text-ulin-espresso">
                        {{ $design['font_scale'] }}% · {{ $design['border_radius'] }}px
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo Ulin" class="h-8 w-auto object-contain dark:hidden">
                    <span class="hidden dark:inline-flex items-center gap-2">
                        <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo Ulin" class="h-7 w-auto object-contain">
                        <span class="font-editorial text-xl text-ulin-espresso">ULin</span>
                    </span>
                </div>

                <div id="preview-sample-box" class="rounded-2xl border border-ulin-border bg-ulin-cream/70 p-4 space-y-2.5 transition-all duration-200">
                    <h3 id="preview-sample-title" class="font-editorial text-xl text-ulin-espresso leading-snug">
                        Siaga Saat Dibutuhkan.
                    </h3>
                    <p id="preview-sample-text" class="text-xs text-ulin-muted leading-relaxed">
                        Contoh tampilan kartu permohonan darurat ULin: Unit Layanan Insiden dan Notifikasi sebelum Anda menekan Simpan Desain.
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-2">
                        <span id="preview-sample-btn" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-[#FAF6F0] text-xs font-semibold" style="background-color: {{ $design['accent_color'] }}">
                            <i class="fa-solid fa-check text-[10px]"></i>
                            <span>Tombol Aksen</span>
                        </span>
                        <span class="px-3 py-1 rounded-full bg-ulin-sand text-[11px] font-medium text-ulin-espresso">
                            {{ ucfirst($design['layout_density']) }}
                        </span>
                    </div>
                </div>

                <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 space-y-1 text-xs">
                    <p class="font-semibold text-ulin-espresso">Konfigurasi Tersimpan Saat Ini</p>
                    <p class="text-ulin-muted">Skala: <strong class="text-ulin-espresso">{{ $design['font_scale'] }}%</strong> · Tema: <strong class="text-ulin-espresso">{{ ucfirst($design['default_theme']) }}</strong></p>
                </div>
            </div>
        </aside>
    </div>

    {{-- Color Wheel Modal --}}
    <div id="accent-wheel-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="accent-wheel-title"
         class="hidden fixed inset-0 z-[9996] flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div class="w-full max-w-sm rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden">
            <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between">
                <div>
                    <p class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Roda Warna</p>
                    <h3 id="accent-wheel-title" class="font-editorial text-lg">Pilih Warna Aksen</h3>
                </div>
                <button type="button" id="accent-wheel-close" class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="Tutup roda warna">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-5 space-y-4">
                <div class="flex justify-center">
                    <canvas id="accent-wheel-canvas" width="220" height="220" class="rounded-full cursor-crosshair shadow-inner touch-none"></canvas>
                </div>

                <div class="flex items-center gap-3">
                    <input type="color" id="accent-native-picker" value="{{ $design['accent_color'] }}"
                           aria-label="Pemilih warna"
                           class="w-11 h-10 rounded-xl border border-ulin-border bg-transparent cursor-pointer shrink-0">
                    <input type="text" id="accent-hex-input" value="{{ strtoupper($design['accent_color']) }}" maxlength="7"
                           aria-label="Kode hex warna"
                           class="flex-1 rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2 text-sm font-mono text-ulin-espresso uppercase focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" id="accent-wheel-apply"
                            class="w-full py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer">
                        Terapkan ke Pratinjau
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fontCatalog = @json(\App\Support\UlinDesignSettings::fontCatalog());
        const fontMap = Object.fromEntries(Object.entries(fontCatalog).map(([k, v]) => [k, v.stack]));

        function ensureGoogleFontLoaded(fontKey) {
            const spec = fontCatalog[fontKey]?.google;
            if (!spec) return;
            const linkEl = document.getElementById('ulin-google-font-link');
            const href = `https://fonts.googleapis.com/css2?family=Josefin+Sans:ital,wght@0,300..700;1,300..700&family=${spec}&display=swap`;
            if (linkEl) {
                linkEl.setAttribute('href', href);
            }
        }

        const previewCard = document.getElementById('design-live-preview');
        const sampleBox = document.getElementById('preview-sample-box');
        const sampleBtn = document.getElementById('preview-sample-btn');
        const metaBadge = document.getElementById('preview-meta-badge');
        const pagePreviewToggle = document.getElementById('live-page-preview-toggle');

        const fontSelect = document.getElementById('font_family');
        const radiusSelect = document.getElementById('border_radius');
        const densitySelect = document.getElementById('layout_density');
        const themeSelect = document.getElementById('default_theme');
        const accentInput = document.getElementById('accent_color_input');

        const currentBtn = document.getElementById('accent-current-btn');
        const currentDot = document.getElementById('accent-current-dot');
        const currentLabel = document.getElementById('accent-current-label');
        const currentSub = document.getElementById('accent-current-sub');
        const prevBtn = document.getElementById('accent-prev-btn');
        const savedAccent = (currentBtn?.getAttribute('data-saved-color') || '#9E5A28').toUpperCase();

        const modal = document.getElementById('accent-wheel-modal');
        const closeBtn = document.getElementById('accent-wheel-close');
        const applyBtn = document.getElementById('accent-wheel-apply');
        const canvas = document.getElementById('accent-wheel-canvas');
        const nativePicker = document.getElementById('accent-native-picker');
        const hexInput = document.getElementById('accent-hex-input');

        const applyLivePreview = () => {
            const fontKey = fontSelect?.value || 'josefin_sans';
            ensureGoogleFontLoaded(fontKey);
            const scale = document.querySelector('input[name="font_scale"]:checked')?.value || '100';
            const accent = accentInput?.value || '#9E5A28';
            const radius = radiusSelect?.value || '16';
            const density = densitySelect?.value || 'comfortable';
            const theme = themeSelect?.value || 'system';
            const fontStack = fontMap[fontKey] || fontMap.josefin_sans;

            if (previewCard) {
                previewCard.style.fontFamily = fontStack;
                previewCard.style.borderRadius = `${radius}px`;
            }
            if (sampleBox) {
                sampleBox.style.borderRadius = `${Math.max(6, parseInt(radius, 10) - 4)}px`;
                sampleBox.style.padding = density === 'compact' ? '0.75rem' : (density === 'spacious' ? '1.35rem' : '1rem');
            }
            if (sampleBtn) {
                sampleBtn.style.backgroundColor = accent;
            }
            if (metaBadge) {
                metaBadge.textContent = `${scale}% · ${radius}px`;
            }

            if (pagePreviewToggle?.checked) {
                document.documentElement.style.fontSize = `${scale}%`;
                document.documentElement.style.setProperty('--font-sans', fontStack);
                document.documentElement.style.setProperty('--font-serif', fontStack);
                document.documentElement.style.setProperty('--color-ulin-amber', accent);
                if (theme === 'dark') {
                    document.documentElement.classList.add('dark');
                } else if (theme === 'light') {
                    document.documentElement.classList.remove('dark');
                }
            }
        };

        const setAccentColor = (hex) => {
            const normalized = hex.toUpperCase();
            if (!/^#[0-9A-F]{6}$/.test(normalized)) return;

            if (accentInput) accentInput.value = normalized;
            if (currentDot) currentDot.style.backgroundColor = normalized;
            if (currentLabel) currentLabel.textContent = normalized;
            if (nativePicker) nativePicker.value = normalized;
            if (hexInput) hexInput.value = normalized;

            const isChanged = normalized !== savedAccent;
            if (currentBtn && currentSub && prevBtn) {
                currentBtn.classList.remove(
                    'border-emerald-600', 'dark:border-emerald-400', 'bg-emerald-50/70', 'dark:bg-emerald-950/30',
                    'border-orange-500', 'dark:border-orange-400', 'bg-orange-50/70', 'dark:bg-orange-950/30'
                );

                if (isChanged) {
                    currentBtn.classList.add('border-orange-500', 'dark:border-orange-400', 'bg-orange-50/70', 'dark:bg-orange-950/30');
                    currentSub.textContent = 'Sementara · Klik ubah';
                    currentSub.className = 'block text-[10px] text-orange-600 dark:text-orange-300 font-semibold';
                    prevBtn.classList.remove('hidden');
                    prevBtn.classList.add('inline-flex');
                } else {
                    currentBtn.classList.add('border-emerald-600', 'dark:border-emerald-400', 'bg-emerald-50/70', 'dark:bg-emerald-950/30');
                    currentSub.textContent = 'Tersimpan · Klik ubah';
                    currentSub.className = 'block text-[10px] text-emerald-700 dark:text-emerald-300 font-semibold';
                    prevBtn.classList.add('hidden');
                    prevBtn.classList.remove('inline-flex');
                }
            }

            applyLivePreview();
        };

        // Draw HSL Color Wheel on Canvas
        if (canvas && canvas.getContext) {
            const ctx = canvas.getContext('2d');
            const radius = canvas.width / 2;
            const cx = radius;
            const cy = radius;
            for (let angle = 0; angle < 360; angle += 1) {
                const start = (angle - 1) * Math.PI / 180;
                const end = (angle + 1) * Math.PI / 180;
                const grad = ctx.createRadialGradient(cx, cy, 0, cx, cy, radius);
                grad.addColorStop(0, '#FFFFFF');
                grad.addColorStop(0.55, `hsl(${angle}, 90%, 55%)`);
                grad.addColorStop(1, `hsl(${angle}, 100%, 30%)`);
                ctx.beginPath();
                ctx.moveTo(cx, cy);
                ctx.arc(cx, cy, radius, start, end);
                ctx.closePath();
                ctx.fillStyle = grad;
                ctx.fill();
            }

            const pickFromCanvas = (e) => {
                const rect = canvas.getBoundingClientRect();
                const clientX = e.touches ? e.touches[0].clientX : e.clientX;
                const clientY = e.touches ? e.touches[0].clientY : e.clientY;
                const x = Math.round((clientX - rect.left) * (canvas.width / rect.width));
                const y = Math.round((clientY - rect.top) * (canvas.height / rect.height));
                const dx = x - cx;
                const dy = y - cy;
                if (dx * dx + dy * dy > radius * radius) return;
                const pixel = ctx.getImageData(x, y, 1, 1).data;
                const hex = '#' + [pixel[0], pixel[1], pixel[2]].map((v) => v.toString(16).padStart(2, '0')).join('');
                setAccentColor(hex);
            };

            let dragging = false;
            canvas.addEventListener('mousedown', (e) => { dragging = true; pickFromCanvas(e); });
            window.addEventListener('mousemove', (e) => { if (dragging) pickFromCanvas(e); });
            window.addEventListener('mouseup', () => { dragging = false; });
            canvas.addEventListener('touchstart', (e) => { pickFromCanvas(e); }, { passive: true });
            canvas.addEventListener('touchmove', (e) => { pickFromCanvas(e); }, { passive: true });
        }

        currentBtn?.addEventListener('click', () => modal?.classList.remove('hidden'));
        closeBtn?.addEventListener('click', () => modal?.classList.add('hidden'));
        applyBtn?.addEventListener('click', () => modal?.classList.add('hidden'));
        modal?.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.add('hidden');
        });

        nativePicker?.addEventListener('input', (e) => setAccentColor(e.target.value));
        hexInput?.addEventListener('input', (e) => {
            if (/^#[0-9A-Fa-f]{6}$/.test(e.target.value)) setAccentColor(e.target.value);
        });

        prevBtn?.addEventListener('click', () => setAccentColor(savedAccent));

        const syncOptionBorders = (groupName) => {
            document.querySelectorAll(`[data-option-group="${groupName}"]`).forEach((label) => {
                const input = label.querySelector('input[type="radio"]');
                const isSaved = label.getAttribute('data-saved') === 'true';
                const isChecked = Boolean(input?.checked);

                label.classList.remove(
                    'border', 'border-2', 'border-ulin-border',
                    'border-emerald-600', 'dark:border-emerald-400', 'bg-emerald-50/70', 'dark:bg-emerald-950/30',
                    'border-orange-500', 'dark:border-orange-400', 'bg-orange-50/70', 'dark:bg-orange-950/30',
                    'bg-ulin-cream/50'
                );

                if (isChecked && isSaved) {
                    label.classList.add('border-2', 'border-emerald-600', 'dark:border-emerald-400', 'bg-emerald-50/70', 'dark:bg-emerald-950/30');
                } else if (isChecked && !isSaved) {
                    label.classList.add('border-2', 'border-orange-500', 'dark:border-orange-400', 'bg-orange-50/70', 'dark:bg-orange-950/30');
                } else {
                    label.classList.add('border', 'border-ulin-border', 'bg-ulin-cream/50');
                }
            });
        };

        [fontSelect, radiusSelect, densitySelect, themeSelect, pagePreviewToggle].forEach((el) => {
            el?.addEventListener('change', applyLivePreview);
        });
        document.querySelectorAll('input[name="font_scale"]').forEach((el) => {
            el.addEventListener('change', () => {
                syncOptionBorders(el.name);
                applyLivePreview();
            });
        });
        // Text-to-Speech Live Audio Preview (Varian Suara + Pengisi Suara)
        const ttsProfiles = @json(\App\Support\UlinDesignSettings::ttsProfiles());
        const ttsSpeakers = @json(\App\Support\UlinDesignSettings::ttsSpeakers());
        const savedSpeaker = @json($design['tts_voice_speaker'] ?? 'sari_wanita_id');
        const ttsProfileEl = document.getElementById('tts_voice_profile');
        const ttsSpeakerEl = document.getElementById('tts_voice_speaker');
        const ttsDeviceGroup = document.getElementById('tts-device-voices-group');
        const ttsRateEl = document.getElementById('tts_rate');
        const ttsTextEl = document.getElementById('tts-preview-text');
        const ttsPlayBtn = document.getElementById('tts-preview-play-btn');
        const ttsStopBtn = document.getElementById('tts-preview-stop-btn');
        const ttsStatusEl = document.getElementById('tts-preview-status');

        const populateDeviceVoices = () => {
            if (!ttsDeviceGroup || !('speechSynthesis' in window)) return;
            const voices = window.speechSynthesis.getVoices?.() || [];
            if (!voices.length) return;
            ttsDeviceGroup.innerHTML = '';
            voices.forEach((v) => {
                const opt = document.createElement('option');
                opt.value = v.name;
                opt.textContent = `${v.name} (${v.lang})`;
                if (savedSpeaker === v.name) opt.selected = true;
                ttsDeviceGroup.appendChild(opt);
            });
        };
        populateDeviceVoices();
        if ('speechSynthesis' in window && 'onvoiceschanged' in window.speechSynthesis) {
            window.speechSynthesis.onvoiceschanged = populateDeviceVoices;
        }

        const buildTtsCfg = () => {
            const pKey = ttsProfileEl?.value || 'ramah_jelas';
            const meta = ttsProfiles[pKey] || ttsProfiles.ramah_jelas;
            const sKey = ttsSpeakerEl?.value || 'sari_wanita_id';
            const sMeta = ttsSpeakers[sKey] || null;
            const basePitch = Number(sMeta?.basePitch ?? meta.pitch ?? 1.0) + Number(meta.pitchOffset || 0);
            const userRate = Number(ttsRateEl?.value || 1.0);
            const effectiveRate = Number(meta.rate || 1.0) * userRate;
            return {
                profile: pKey,
                speaker: sKey,
                speakerName: sMeta ? null : sKey,
                lang: sMeta?.lang || meta.lang,
                pitch: Number(Math.max(0.5, Math.min(1.6, basePitch)).toFixed(2)),
                rate: Number(Math.max(0.55, Math.min(1.75, effectiveRate)).toFixed(2)),
                userRate: userRate,
                gender: sMeta?.gender || meta.gender || 'female',
            };
        };

        [ttsProfileEl, ttsSpeakerEl, ttsRateEl].forEach((el) => {
            el?.addEventListener('change', () => {
                window.ULIN_TTS_CONFIG = buildTtsCfg();
            });
        });

        ttsPlayBtn?.addEventListener('click', () => {
            const text = (ttsTextEl?.value || '').trim();
            if (!text) return;
            const cfg = buildTtsCfg();
            window.ULIN_TTS_CONFIG = cfg;
            if (typeof window.ulinSpeakText === 'function') {
                window.ulinSpeakText(text, cfg);
            }
            if (ttsStatusEl) {
                const vLabel = ttsProfiles[cfg.profile]?.label || cfg.profile;
                const sLabel = ttsSpeakers[cfg.speaker]?.label || cfg.speaker;
                ttsStatusEl.textContent = `Memutar: ${vLabel} · ${sLabel} (${cfg.rate}x)`;
            }
        });

        ttsStopBtn?.addEventListener('click', () => {
            window.ulinStopTts?.();
            if (ttsStatusEl) ttsStatusEl.textContent = 'Pratinjau suara dihentikan.';
        });
    });
</script>
@endpush
