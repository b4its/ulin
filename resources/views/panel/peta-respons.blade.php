@extends('layouts.panel')

@section('title', 'Peta Respons Darurat')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-ulin-amber">Visualisasi Geospasial</p>
            <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">Peta Respons Kampus</h1>
            <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-espresso/70">Sebaran titik permohonan layanan berdasarkan urgensi (Kritis, Tinggi, Sedang, Rendah).</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach (['SEMUA' => 'Semua', 'CRITICAL' => 'Kritis', 'HIGH' => 'Tinggi', 'MEDIUM' => 'Sedang', 'LOW' => 'Rendah'] as $key => $label)
                <a href="{{ route('panel.peta', ['prioritas' => $key]) }}"
                   class="rounded-xl px-3 py-1.5 text-xs font-semibold transition {{ $selectedPriority === $key ? 'bg-ulin-amber text-white' : 'border border-ulin-border bg-ulin-card text-ulin-espresso hover:bg-ulin-cream dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-4 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
        <div class="mb-3 flex justify-end">
            <button type="button" data-open-full-map class="inline-flex items-center gap-2 rounded-xl border border-ulin-border bg-ulin-cream px-3 py-1.5 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                <i class="fa-solid fa-expand"></i> Buka Peta Penuh
            </button>
        </div>
        @include('panel.partials.leaflet-map', ['requests' => $mapPoints, 'mapId' => 'ulin-response-map', 'heightClass' => 'h-[360px] sm:h-[460px]'])
    </div>

    @include('panel.partials.full-map-modal', ['requests' => $mapPoints])

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h2 class="text-sm font-bold text-ulin-espresso">Daftar Titik Lokasi &amp; Koordinat ({{ $tickets->count() }})</h2>
        <div class="relative w-full sm:w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
            <input type="text" data-ulin-search="peta-cards" placeholder="Cari lokasi, kode, atau koordinat..."
                   class="w-full rounded-xl border border-ulin-border bg-ulin-card pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 items-start" data-ulin-list="peta-cards" data-per-page="4">
        @foreach ($tickets as $t)
            @php $sla = \App\Support\UlinPrdService::slaMeta($t); @endphp
            <div data-ulin-item class="flex flex-col justify-between rounded-2xl border border-ulin-border bg-ulin-card p-4 shadow-sm transition hover:border-ulin-amber dark:border-white/10 dark:bg-ulin-sand/60 space-y-2.5 break-words">
                <div>
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-mono font-bold text-ulin-amber">{{ $t->ticket_code }}</span>
                        <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($t->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($t->urgency_level) }}</span>
                    </div>
                    <p class="mt-1.5 text-sm font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $t->title }}</p>
                    <p class="mt-1 text-xs text-ulin-muted dark:text-ulin-espresso/75"><i class="fa-solid fa-location-dot mr-1 text-ulin-amber"></i>{{ $t->location }}</p>
                    <p class="mt-1 font-mono text-[11px] tabular-nums text-ulin-muted">Koordinat: {{ number_format((float) $t->lat, 6) }}, {{ number_format((float) $t->lng, 6) }}</p>
                    <p class="mt-1 text-[11px] text-ulin-muted">{{ $t->assignedUnit?->name }} · {{ \App\Support\UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision) }} · {{ $sla['label'] }}</p>
                </div>

                <div class="flex items-center justify-between gap-2 border-t border-ulin-border/60 pt-2.5 text-xs">
                    <button type="button"
                            onclick="const reg = window.ulinMapRegistry?.['ulin-response-map']; if (reg) { reg.map.setView([{{ (float) $t->lat }}, {{ (float) $t->lng }}], 17); reg.markersByCode['{{ $t->ticket_code }}']?.openPopup(); window.scrollTo({ top: 0, behavior: 'smooth' }); }"
                            class="inline-flex items-center gap-1 font-semibold text-ulin-espresso hover:text-ulin-amber cursor-pointer">
                        <i class="fa-solid fa-crosshairs"></i> Fokus Peta
                    </button>
                    <a href="{{ route('panel.pelacakan.detail', $t->ticket_code) }}" class="font-semibold text-ulin-amber hover:underline">
                        Detail →
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
