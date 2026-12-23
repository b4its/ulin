@extends('layouts.panel')

@section('title', 'Dashboard · Ulin')
@section('header_kicker', 'ULIN / DASHBOARD')
@section('header_title', '3 keputusan menunggu Anda')
@section('header_subtitle', 'Siaga kabut asap, Selasa 15 Desember 2026. Data contoh.')

@section('content')
    {{-- KPI Cards --}}
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Ringkasan statistik">
        @foreach ($kpis as $kpi)
            @php
                $isHighlight = ($kpi['highlight'] ?? false) === 'true';
            @endphp
            <div class="rounded-2xl border px-5 py-4 flex items-center justify-between gap-3 shadow-xs {{ $isHighlight ? 'bg-ulin-sand/70 border-ulin-amber/40' : 'bg-ulin-card border-ulin-border' }}">
                <div class="flex items-center gap-3.5">
                    <span class="font-editorial text-3xl text-ulin-espresso">{{ $kpi['value'] }}</span>
                    <span class="text-xs sm:text-sm text-ulin-espresso/85 leading-snug max-w-[110px]">{{ $kpi['label'] }}</span>
                </div>
                <span class="w-1 h-7 rounded-full {{ $kpi['accent'] }}"></span>
            </div>
        @endforeach
    </section>

    {{-- Map & Right Approval Flow --}}
    <section class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 space-y-5">
            @include('panel.partials.leaflet-map', [
                'mapId' => 'dashboard-leaflet-map',
                'requests' => $requests,
                'heightClass' => 'h-[320px] sm:h-[360px]',
                'showBadge' => true,
            ])

            {{-- Priority Queue --}}
            <div class="rounded-2xl bg-ulin-card border border-ulin-border p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-editorial text-xl text-ulin-espresso">Antrean prioritas</h2>
                    <a href="{{ route('panel.peta') }}" class="text-xs font-semibold text-ulin-amber hover:underline">Buka peta penuh →</a>
                </div>

                <div class="space-y-2.5">
                    @foreach ($requests as $item)
                        <a href="{{ route('panel.persetujuan', ['kode' => $item['code']]) }}"
                           class="flex items-center justify-between gap-4 rounded-xl border border-ulin-border bg-ulin-sand/45 hover:bg-ulin-sand/80 px-4 py-3 transition-colors group">
                            <div>
                                <p class="text-sm font-semibold text-ulin-espresso group-hover:text-ulin-amber transition-colors">{{ $item['title'] }}</p>
                                <p class="text-xs text-ulin-muted">{{ $item['location'] }} · {{ $item['code'] }}</p>
                            </div>
                            <span class="text-xs font-medium text-ulin-espresso whitespace-nowrap">
                                {{ $item['remaining'] }} <span aria-hidden="true" class="ml-1">→</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right Approval Flow Card --}}
        <aside class="lg:col-span-4 rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-6 space-y-5">
            <div class="space-y-2">
                <span class="inline-block px-3 py-1 rounded-full bg-ulin-sand text-[11px] font-semibold text-ulin-espresso">
                    Alur persetujuan, {{ $featured['code'] }}
                </span>
                <h2 class="font-editorial text-2xl text-ulin-espresso leading-snug">{{ $featured['title'] }}</h2>
            </div>

            <ol class="space-y-4">
                <li class="flex items-start gap-3">
                    <span class="w-3.5 h-3.5 mt-1 rounded-full bg-ulin-espresso shrink-0"></span>
                    <div>
                        <p class="text-xs font-bold text-ulin-espresso">Diajukan</p>
                        <p class="text-xs text-ulin-muted">Berkas diterima dari unit pemohon</p>
                    </div>
                </li>
                <li class="flex items-start gap-3">
                    <span class="w-3.5 h-3.5 mt-1 rounded-full bg-ulin-espresso shrink-0"></span>
                    <div>
                        <p class="text-xs font-bold text-ulin-espresso">Diverifikasi</p>
                        <p class="text-xs text-ulin-muted">Kelengkapan sudah diperiksa</p>
                    </div>
                </li>
                <li class="flex items-start gap-3">
                    <span class="w-3.5 h-3.5 mt-1 rounded-full border-2 border-ulin-amber shrink-0"></span>
                    <div>
                        <p class="text-xs font-bold text-ulin-espresso">Keputusan pimpinan</p>
                        <p class="text-xs text-ulin-muted">Menunggu Anda</p>
                    </div>
                </li>
                <li class="flex items-start gap-3">
                    <span class="w-3.5 h-3.5 mt-1 rounded-full border-2 border-ulin-gold shrink-0"></span>
                    <div>
                        <p class="text-xs font-bold text-ulin-espresso">Tindak lanjut</p>
                        <p class="text-xs text-ulin-muted">Petugas mengunggah bukti</p>
                    </div>
                </li>
            </ol>

            <div class="space-y-2.5 pt-2">
                <a href="{{ route('panel.persetujuan', ['tahap' => 'keputusan', 'aksi' => 'setujui']) }}"
                   class="block w-full text-center py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-xs font-semibold transition-colors">
                    Setujui
                </a>
                <a href="{{ route('panel.persetujuan', ['tahap' => 'keputusan', 'aksi' => 'revisi']) }}"
                   class="block w-full text-center py-2.5 rounded-full border border-ulin-espresso/40 hover:bg-ulin-sand/60 text-ulin-espresso text-xs font-semibold transition-colors">
                    Minta revisi
                </a>
                <a href="{{ route('panel.persetujuan', ['tahap' => 'keputusan', 'aksi' => 'tolak']) }}"
                   class="block w-full text-center py-1.5 text-xs font-semibold text-ulin-espresso underline underline-offset-4 hover:text-ulin-amber">
                    Tolak
                </a>
            </div>
        </aside>
    </section>
@endsection
