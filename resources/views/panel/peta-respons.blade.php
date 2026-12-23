@extends('layouts.panel')

@section('title', 'Peta Respons Darurat')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-ulin-gold">Visualisasi Geospasial</p>
            <h1 class="mt-1 font-display text-2xl text-ulin-ink dark:text-ulin-surface sm:text-3xl">Peta Respons Kampus</h1>
            <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-surface/70">Sebaran titik permohonan layanan berdasarkan urgensi (Kritis, Tinggi, Sedang, Rendah).</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach (['SEMUA' => 'Semua', 'CRITICAL' => 'Kritis', 'HIGH' => 'Tinggi', 'MEDIUM' => 'Sedang', 'LOW' => 'Rendah'] as $key => $label)
                <a href="{{ route('panel.peta', ['prioritas' => $key]) }}"
                   class="rounded-xl px-3 py-1.5 text-xs font-semibold transition {{ $selectedPriority === $key ? 'bg-ulin-gold text-white' : 'border border-ulin-line bg-white text-ulin-ink hover:bg-ulin-canvas dark:border-white/15 dark:bg-ulin-ink dark:text-ulin-surface' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="rounded-2xl border border-ulin-line bg-white p-4 shadow-sm dark:border-white/10 dark:bg-ulin-ink/60">
        <div class="mb-3 flex justify-end">
            <button type="button" data-open-full-map class="inline-flex items-center gap-2 rounded-xl border border-ulin-line bg-ulin-canvas px-3 py-1.5 text-xs font-semibold text-ulin-ink hover:border-ulin-gold dark:border-white/15 dark:bg-ulin-espresso dark:text-ulin-surface">
                <i class="fa-solid fa-expand"></i> Buka Peta Penuh
            </button>
        </div>
        @include('panel.partials.leaflet-map', ['requests' => $mapPoints, 'mapId' => 'ulin-response-map', 'heightClass' => 'h-[360px] sm:h-[460px]'])
    </div>

    @include('panel.partials.full-map-modal', ['requests' => $mapPoints])

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($tickets as $t)
            <a href="{{ route('panel.pelacakan.detail', $t->ticket_code) }}"
               class="rounded-2xl border border-ulin-line bg-white p-4 shadow-sm transition hover:border-ulin-gold dark:border-white/10 dark:bg-ulin-ink/60">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-ulin-gold">{{ $t->ticket_code }}</span>
                    <span class="font-semibold">{{ $t->urgency_level }}</span>
                </div>
                <p class="mt-1.5 text-sm font-bold text-ulin-ink dark:text-ulin-surface">{{ $t->title }}</p>
                <p class="mt-1 text-xs text-ulin-muted dark:text-ulin-surface/70">{{ $t->location }} · {{ $t->assignedUnit?->name }}</p>
            </a>
        @endforeach
    </div>
</div>
@endsection
