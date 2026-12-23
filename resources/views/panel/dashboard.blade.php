@extends('layouts.panel')

@php
    $activeUser = \App\Support\UlinAuthService::activeUser();
    $roleKey = $activeUser['role_key'];

    $dashboardHeadline = match ($roleKey) {
        'pemohon' => 'Pantau permohonan darurat Anda',
        'verifikator' => 'Berkas menunggu verifikasi & routing',
        'kepala_unit' => 'Kesiapan unit menunggu persetujuan',
        'petugas' => 'Tugas lapangan siap dilaksanakan',
        default => '3 keputusan menunggu Anda',
    };
@endphp

@section('title', 'Dashboard · ULin')
@section('header_kicker', 'ULIN / DASHBOARD')
@section('header_title', $dashboardHeadline)
@section('header_subtitle', 'Siaga kabut asap, Selasa 15 Desember 2026. Data operasional.')

@section('content')
    {{-- KPI Cards (1 col mobile, 2 cols tablet, 4 cols desktop) --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Ringkasan statistik">
        @foreach ($kpis as $kpi)
            @php
                $isHighlight = ($kpi['highlight'] ?? false) === 'true';
            @endphp
            <div class="rounded-2xl border px-5 py-4 flex items-center justify-between gap-3 shadow-xs {{ $isHighlight ? 'bg-ulin-sand/70 border-ulin-amber/40' : 'bg-ulin-card border-ulin-border' }}">
                <div class="flex items-center gap-3.5">
                    <span class="font-editorial text-3xl text-ulin-espresso">{{ $kpi['value'] }}</span>
                    <span class="text-xs sm:text-sm text-ulin-espresso/85 leading-snug max-w-[140px]">{{ $kpi['label'] }}</span>
                </div>
                <span class="w-1 h-7 rounded-full {{ $kpi['accent'] }}"></span>
            </div>
        @endforeach
    </section>

    {{-- Map & Right Role-Aware Action Card --}}
    <section class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 space-y-5">
            @include('panel.partials.leaflet-map', [
                'mapId' => 'dashboard-leaflet-map',
                'requests' => $requests,
                'heightClass' => 'h-[260px] sm:h-[340px] lg:h-[360px]',
                'showBadge' => true,
            ])

            {{-- Priority Queue --}}
            <div class="rounded-2xl bg-ulin-card border border-ulin-border p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-editorial text-xl text-ulin-espresso">Antrean prioritas</h2>
                    <button type="button"
                            data-open-full-map
                            class="text-xs font-semibold text-ulin-amber hover:underline cursor-pointer">
                        Buka peta penuh →
                    </button>
                </div>

                <div class="space-y-2.5">
                    @foreach ($requests as $item)
                        @php
                            $itemTarget = match ($roleKey) {
                                'pemohon' => route('panel.pelacakan.detail', $item['code']),
                                'petugas' => route('panel.tindak-lanjut', ['kode' => $item['code']]),
                                default => route('panel.persetujuan', ['kode' => $item['code']]),
                            };
                        @endphp
                        <a href="{{ $itemTarget }}"
                           class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-4 rounded-xl border border-ulin-border bg-ulin-sand/45 hover:bg-ulin-sand/80 px-4 py-3 transition-colors group">
                            <div>
                                <p class="text-sm font-semibold text-ulin-espresso group-hover:text-ulin-amber transition-colors">{{ $item['title'] }}</p>
                                <p class="text-xs text-ulin-muted">{{ $item['location'] }} · {{ $item['code'] }} · {{ $item['current_handler'] }}</p>
                            </div>
                            <span class="text-xs font-medium text-ulin-espresso whitespace-nowrap">
                                {{ $item['remaining'] }} <span aria-hidden="true" class="ml-1">→</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right Role-Aware Action Card --}}
        <aside class="lg:col-span-4 rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-6 space-y-5">
            <div class="space-y-2">
                <span class="inline-block px-3 py-1 rounded-full bg-ulin-sand text-[11px] font-semibold text-ulin-espresso">
                    Alur permohonan, {{ $featured['code'] }}
                </span>
                <h2 class="font-editorial text-2xl text-ulin-espresso leading-snug">{{ $featured['title'] }}</h2>
                <p class="text-xs text-ulin-muted">Penanggung jawab: <strong class="text-ulin-espresso">{{ $featured['current_handler'] }}</strong></p>
            </div>

            <ol class="space-y-4">
                @foreach (array_slice($featured['progress'], 0, 4) as $step)
                    <li class="flex items-start gap-3">
                        @if ($step['done'])
                            <span class="w-3.5 h-3.5 mt-1 rounded-full bg-ulin-espresso shrink-0"></span>
                        @elseif ($step['active'])
                            <span class="w-3.5 h-3.5 mt-1 rounded-full border-2 border-ulin-amber shrink-0"></span>
                        @else
                            <span class="w-3.5 h-3.5 mt-1 rounded-full border-2 border-ulin-gold shrink-0"></span>
                        @endif
                        <div>
                            <p class="text-xs font-bold text-ulin-espresso">{{ $step['title'] }}</p>
                            <p class="text-xs text-ulin-muted">{{ $step['subtitle'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            {{-- Role-Specific Action Buttons --}}
            <div class="space-y-2.5 pt-2">
                @if ($roleKey === 'pemohon')
                    <a href="{{ route('panel.pengajuan') }}"
                       class="block w-full text-center py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors">
                        Buat Pengajuan Darurat
                    </a>
                    <a href="{{ route('panel.pelacakan.detail', $featured['code']) }}"
                       class="block w-full text-center py-2.5 rounded-full border border-ulin-espresso/40 hover:bg-ulin-sand/60 text-ulin-espresso text-xs font-semibold transition-colors">
                        Lacak Permohonan
                    </a>
                @elseif ($roleKey === 'verifikator')
                    <a href="{{ route('panel.persetujuan', ['kode' => $featured['code'], 'tahap' => 'verifikasi']) }}"
                       class="block w-full text-center py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors">
                        Verifikasi &amp; Teruskan
                    </a>
                    <a href="{{ route('panel.pelacakan.detail', $featured['code']) }}"
                       class="block w-full text-center py-2.5 rounded-full border border-ulin-espresso/40 hover:bg-ulin-sand/60 text-ulin-espresso text-xs font-semibold transition-colors">
                        Lihat Detail
                    </a>
                @elseif ($roleKey === 'kepala_unit')
                    <a href="{{ route('panel.persetujuan', ['kode' => $featured['code'], 'tahap' => 'tingkat1']) }}"
                       class="block w-full text-center py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors">
                        Tinjau Persetujuan Tingkat 1
                    </a>
                    <a href="{{ route('panel.pelacakan.detail', $featured['code']) }}"
                       class="block w-full text-center py-2.5 rounded-full border border-ulin-espresso/40 hover:bg-ulin-sand/60 text-ulin-espresso text-xs font-semibold transition-colors">
                        Lihat Detail
                    </a>
                @elseif ($roleKey === 'petugas')
                    <a href="{{ route('panel.tindak-lanjut', ['kode' => $featured['code']]) }}"
                       class="block w-full text-center py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors">
                        Buka Tindak Lanjut
                    </a>
                    <a href="{{ route('panel.pelacakan.detail', $featured['code']) }}"
                       class="block w-full text-center py-2.5 rounded-full border border-ulin-espresso/40 hover:bg-ulin-sand/60 text-ulin-espresso text-xs font-semibold transition-colors">
                        Lihat Detail
                    </a>
                @else
                    <a href="{{ route('panel.persetujuan', ['kode' => $featured['code'], 'tahap' => 'keputusan', 'aksi' => 'setujui']) }}"
                       class="block w-full text-center py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors">
                        Setujui
                    </a>
                    <a href="{{ route('panel.persetujuan', ['kode' => $featured['code'], 'tahap' => 'keputusan', 'aksi' => 'revisi']) }}"
                       class="block w-full text-center py-2.5 rounded-full border border-ulin-espresso/40 hover:bg-ulin-sand/60 text-ulin-espresso text-xs font-semibold transition-colors">
                        Minta revisi
                    </a>
                    <a href="{{ route('panel.persetujuan', ['kode' => $featured['code'], 'tahap' => 'keputusan', 'aksi' => 'tolak']) }}"
                       class="block w-full text-center py-1.5 text-xs font-semibold text-ulin-espresso underline underline-offset-4 hover:text-ulin-amber">
                        Tolak
                    </a>
                @endif
            </div>
        </aside>
    </section>

    @include('panel.partials.full-map-modal', ['requests' => $requests])
@endsection
