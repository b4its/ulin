@extends('layouts.panel')

@section('title', 'Peta Respons · Ulin')
@section('header_kicker', 'ULIN / PETA RESPONS')
@section('header_title', 'Peta Respons Kampus')
@section('header_subtitle', 'Pantau sebaran titik kebutuhan darurat dan sisa waktu penanganan secara langsung.')

@section('content')
    <div class="rounded-2xl bg-ulin-card border border-ulin-border p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['semua' => 'Semua Prioritas', 'Kritis' => 'Kritis', 'Tinggi' => 'Tinggi', 'Sedang' => 'Sedang'] as $key => $label)
                <a href="{{ route('panel.peta', ['prioritas' => $key]) }}"
                   class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors {{ strtolower($selectedPriority) === strtolower($key) ? 'bg-ulin-amber text-ulin-cream' : 'bg-ulin-sand text-ulin-espresso hover:bg-ulin-sand-deep' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <div class="flex items-center gap-3">
            <span class="text-xs text-ulin-muted">Menampilkan {{ count($requests) }} titik lokasi aktif</span>
            <button type="button" data-open-full-map class="px-3.5 py-1.5 rounded-full bg-ulin-espresso text-[#FAF6F0] text-xs font-semibold hover:opacity-90 transition-opacity cursor-pointer">
                Buka peta penuh ↗
            </button>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8">
            @include('panel.partials.leaflet-map', [
                'mapId' => 'full-response-leaflet-map',
                'requests' => $requests,
                'heightClass' => 'h-[440px]',
                'showBadge' => true,
            ])
        </div>

        <div class="lg:col-span-4 space-y-3">
            @foreach ($requests as $item)
                <div class="rounded-2xl bg-ulin-card border border-ulin-border p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-ulin-amber">{{ $item['code'] }} · {{ $item['priority'] }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-ulin-gold/45 text-[10px] font-semibold text-ulin-espresso">{{ $item['remaining'] }}</span>
                    </div>
                    <h3 class="font-editorial text-lg text-ulin-espresso">{{ $item['title'] }}</h3>
                    <p class="text-xs text-ulin-muted">{{ $item['location'] }} · {{ $item['unit'] }}</p>
                    <div class="pt-1 flex items-center gap-3">
                        <a href="{{ route('panel.pelacakan.detail', $item['code']) }}" class="text-xs font-semibold text-ulin-amber hover:underline">Detail permohonan →</a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @include('panel.partials.full-map-modal', ['requests' => $allRequests])
@endsection
