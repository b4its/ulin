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

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($tickets as $t)
            <a href="{{ route('panel.pelacakan.detail', $t->ticket_code) }}"
               class="rounded-2xl border border-ulin-border bg-ulin-card p-4 shadow-sm transition hover:border-ulin-amber dark:border-white/10 dark:bg-ulin-sand/60">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-ulin-amber">{{ $t->ticket_code }}</span>
                    <span class="font-semibold">{{ $t->urgency_level }}</span>
                </div>
                <p class="mt-1.5 text-sm font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $t->title }}</p>
                <p class="mt-1 text-xs text-ulin-muted dark:text-ulin-espresso/70">{{ $t->location }} · {{ $t->assignedUnit?->name }}</p>
            </a>
        @endforeach
    </div>
</div>
@endsection
