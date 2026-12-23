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
                    <span class="block text-xs font-semibold text-ulin-espresso">Ukuran Teks (Skala Font)</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @foreach ([
                            '90' => ['label' => 'Kecil', 'sub' => '90%'],
                            '100' => ['label' => 'Normal', 'sub' => '100%'],
                            '110' => ['label' => 'Besar', 'sub' => '110%'],
                            '120' => ['label' => 'Ekstra Besar', 'sub' => '120%'],
                        ] as $val => $meta)
                            <label class="flex flex-col items-center justify-center rounded-xl border p-3 cursor-pointer transition-colors {{ $design['font_scale'] === (string) $val ? 'border-ulin-amber bg-ulin-sand/70' : 'border-ulin-border bg-ulin-cream/50 hover:border-ulin-amber/60' }}">
                                <input type="radio" name="font_scale" value="{{ $val }}" @checked($design['font_scale'] === (string) $val) class="sr-only">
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
                            <label class="flex items-center gap-2.5 rounded-xl border p-3 cursor-pointer transition-colors {{ $design['accent_color'] === $hex ? 'border-ulin-amber bg-ulin-sand/70' : 'border-ulin-border bg-ulin-cream/50 hover:border-ulin-amber/60' }}">
                                <input type="radio" name="accent_color" value="{{ $hex }}" @checked($design['accent_color'] === $hex) class="sr-only">
                                <span class="w-5 h-5 rounded-full shrink-0 border border-white/40" style="background-color: {{ $hex }}"></span>
                                <span class="text-xs font-semibold text-ulin-espresso truncate">{{ $label }}</span>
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
                    <p class="text-xs text-ulin-muted">Semua pengunjung &amp; role akan melihat tampilan yang disimpan.</p>
                    <button type="submit"
                            class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Desain Global</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Brand Identity Preview Card --}}
        <aside class="lg:col-span-4 rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-4">
            <div class="flex items-center gap-3">
                <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo Ulin" class="h-9 w-auto object-contain dark:hidden">
                <span class="hidden dark:inline-flex items-center gap-2.5">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo Ulin" class="h-8 w-auto object-contain">
                    <span class="font-editorial text-2xl text-ulin-espresso">ULin</span>
                </span>
            </div>
            <h3 class="font-editorial text-2xl text-ulin-espresso">ULin: Unit Layanan Insiden dan Notifikasi</h3>
            <p class="text-xs sm:text-sm text-ulin-muted leading-relaxed">
                Pengaturan font, skala teks, warna aksen, tema default, dan tata letak di halaman ini tersimpan terpusat di database sehingga konsisten di semua perangkat.
            </p>
            <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-4 space-y-1.5 text-xs">
                <p class="font-semibold text-ulin-espresso">Status Konfigurasi Aktif</p>
                <p class="text-ulin-muted">Skala Font: <strong class="text-ulin-espresso">{{ $design['font_scale'] }}%</strong></p>
                <p class="text-ulin-muted">Tema Default: <strong class="text-ulin-espresso">{{ ucfirst($design['default_theme']) }}</strong></p>
                <p class="text-ulin-muted">Kerapatan: <strong class="text-ulin-espresso">{{ ucfirst($design['layout_density']) }}</strong></p>
            </div>
        </aside>
    </div>
@endsection
