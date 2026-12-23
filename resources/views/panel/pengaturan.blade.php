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

                {{-- Font Family --}}
                <div class="space-y-2">
                    <label for="font_family" class="block text-xs font-semibold text-ulin-espresso">Jenis Font Utama</label>
                    <select id="font_family" name="font_family"
                            class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                        <option value="plus_jakarta" @selected($design['font_family'] === 'plus_jakarta')>Plus Jakarta Sans (Modern &amp; Bersih)</option>
                        <option value="system_ui" @selected($design['font_family'] === 'system_ui')>System UI (Ringan &amp; Cepat)</option>
                        <option value="editorial_serif" @selected($design['font_family'] === 'editorial_serif')>DM Serif Editorial (Klasik Resmi)</option>
                        <option value="monospace" @selected($design['font_family'] === 'monospace')>Monospace (Teknis &amp; Terstruktur)</option>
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

                {{-- Primary Accent Color --}}
                <div class="space-y-2">
                    <span class="block text-xs font-semibold text-ulin-espresso">Warna Aksen Utama</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @foreach ([
                            '#9E5A28' => 'Ulin Amber',
                            '#C8755B' => 'Terracotta',
                            '#15803D' => 'Forest Green',
                            '#334155' => 'Deep Slate',
                        ] as $hex => $label)
                            @php
                                $isSavedAccent = $design['accent_color'] === $hex;
                            @endphp
                            <label data-option-group="accent_color"
                                   data-saved="{{ $isSavedAccent ? 'true' : 'false' }}"
                                   class="relative flex items-center gap-2.5 rounded-xl p-3 cursor-pointer transition-all {{ $isSavedAccent ? 'border-2 border-emerald-600 dark:border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30 font-bold' : 'border border-ulin-border bg-ulin-cream/50 hover:border-orange-400 dark:hover:border-orange-400' }}">
                                <input type="radio" name="accent_color" value="{{ $hex }}" @checked($isSavedAccent) class="sr-only">
                                <span class="w-5 h-5 rounded-full shrink-0 border border-white/40" style="background-color: {{ $hex }}"></span>
                                <span class="text-xs font-semibold text-ulin-espresso truncate">{{ $label }}</span>
                                @if ($isSavedAccent)
                                    <span class="ml-auto text-[10px] text-emerald-700 dark:text-emerald-300 shrink-0" title="Tersimpan">
                                        <i class="fa-solid fa-circle-check"></i>
                                    </span>
                                @endif
                            </label>
                        @endforeach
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
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fontMap = {
            plus_jakarta: "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif",
            system_ui: "ui-sans-serif, system-ui, -apple-system, sans-serif",
            editorial_serif: "'DM Serif Display', Georgia, Cambria, serif",
            monospace: "ui-monospace, SFMono-Regular, Menlo, monospace",
        };

        const previewCard = document.getElementById('design-live-preview');
        const sampleBox = document.getElementById('preview-sample-box');
        const sampleBtn = document.getElementById('preview-sample-btn');
        const metaBadge = document.getElementById('preview-meta-badge');
        const pagePreviewToggle = document.getElementById('live-page-preview-toggle');

        const fontSelect = document.getElementById('font_family');
        const radiusSelect = document.getElementById('border_radius');
        const densitySelect = document.getElementById('layout_density');
        const themeSelect = document.getElementById('default_theme');

        const applyLivePreview = () => {
            const fontKey = fontSelect?.value || 'plus_jakarta';
            const scale = document.querySelector('input[name="font_scale"]:checked')?.value || '100';
            const accent = document.querySelector('input[name="accent_color"]:checked')?.value || '#9E5A28';
            const radius = radiusSelect?.value || '16';
            const density = densitySelect?.value || 'comfortable';
            const theme = themeSelect?.value || 'system';
            const fontStack = fontMap[fontKey] || fontMap.plus_jakarta;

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
                document.documentElement.style.setProperty('--color-ulin-amber', accent);
                if (theme === 'dark') {
                    document.documentElement.classList.add('dark');
                } else if (theme === 'light') {
                    document.documentElement.classList.remove('dark');
                }
            }
        };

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
        document.querySelectorAll('input[name="font_scale"], input[name="accent_color"]').forEach((el) => {
            el.addEventListener('change', () => {
                syncOptionBorders(el.name);
                applyLivePreview();
            });
        });
    });
</script>
@endpush
