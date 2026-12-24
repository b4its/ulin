@extends('layouts.panel')

@section('title', 'Peta Respons Darurat · ULin')
@section('header_kicker', 'VISUALISASI GEOSPASIAL INDONESIA')
@section('header_title', 'Peta Respons Darurat')
@section('header_subtitle', 'Sebaran titik permohonan layanan dan kondisi darurat di wilayah Indonesia sesuai kewenangan akses Anda.')

@section('content')
<div class="space-y-5">
    {{-- Filters --}}
    <form method="GET" action="{{ route('panel.peta') }}" class="rounded-2xl border border-ulin-border bg-ulin-card p-4 flex flex-wrap items-end gap-3 text-xs">
        <div>
            <label class="mb-1 block font-semibold text-ulin-muted">Urgensi</label>
            <select name="prioritas" onchange="this.form.submit()" class="rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 font-semibold">
                @foreach (['SEMUA' => 'Semua Urgensi', 'CRITICAL' => 'Kritis', 'HIGH' => 'Tinggi', 'MEDIUM' => 'Sedang', 'LOW' => 'Rendah'] as $k => $l)
                    <option value="{{ $k }}" @selected($selectedPriority === $k)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block font-semibold text-ulin-muted">Insiden</label>
            <select name="incident_id" onchange="this.form.submit()" class="rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 font-semibold">
                <option value="">Semua Insiden</option>
                @foreach ($incidents as $inc)
                    <option value="{{ $inc->id }}" @selected((string) $selectedIncidentId === (string) $inc->id)>{{ $inc->title }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block font-semibold text-ulin-muted">Status</label>
            <select name="status" onchange="this.form.submit()" class="rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 font-semibold">
                <option value="">Semua Status</option>
                @foreach (['OPEN', 'IN_APPROVAL', 'QUEUED', 'IN_PROGRESS', 'VERIFICATION', 'CLOSED'] as $st)
                    <option value="{{ $st }}" @selected($selectedStatus === $st)>{{ \App\Support\UlinPrdService::statusLabel($st) }}</option>
                @endforeach
            </select>
        </div>
        @if ($canFilterUnit && $units->isNotEmpty())
            <div>
                <label class="mb-1 block font-semibold text-ulin-muted">Unit</label>
                <select name="unit_id" onchange="this.form.submit()" class="rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 font-semibold">
                    <option value="">Semua Unit</option>
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}" @selected((string) $selectedUnitId === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <a href="{{ route('panel.peta') }}" class="rounded-lg border border-ulin-border px-3 py-2 font-semibold text-ulin-espresso hover:bg-ulin-sand">
            Reset Filter
        </a>
    </form>

    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-4 shadow-2xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-ulin-muted">
                <span>Legenda Peta:</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#DC2626]"></span> Kritis</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#EA580C]"></span> Tinggi</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#EAB308]"></span> Sedang</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#0284C7]"></span> Rendah</span>
            </div>
            <button type="button" data-open-full-map class="inline-flex items-center gap-2 rounded-xl border border-ulin-border bg-ulin-cream px-3 py-1.5 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                <i class="fa-solid fa-expand"></i> Buka Peta Penuh
            </button>
        </div>

        @include('panel.partials.leaflet-map', ['requests' => $mapPoints, 'mapId' => 'ulin-response-map', 'heightClass' => 'h-[360px] sm:h-[460px]'])

        <div id="ulin-map-fallback" class="hidden rounded-xl border border-amber-300 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/15 p-3 text-xs text-amber-900 dark:text-amber-200">
            <i class="fa-solid fa-circle-info mr-1"></i> Peta OpenStreetMap sedang tidak dapat dimuat (periksa koneksi). Gunakan daftar lokasi alternatif di bawah ini.
        </div>
    </div>

    @include('panel.partials.full-map-modal', ['requests' => $mapPoints])

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h2 class="text-sm font-bold text-ulin-espresso">Daftar Lokasi &amp; Koordinat ({{ $tickets->count() }})</h2>
        <div class="relative w-full sm:w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
            <input type="text" data-ulin-search="peta-cards" placeholder="Cari lokasi, kode, atau koordinat..."
                   class="w-full rounded-xl border border-ulin-border bg-ulin-card pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 items-start" data-ulin-list="peta-cards" data-per-page="4">
        @forelse ($tickets as $t)
            @php $sla = \App\Support\UlinPrdService::slaMeta($t); @endphp
            <div data-ulin-item class="flex flex-col justify-between rounded-2xl border border-ulin-border bg-ulin-card p-4 shadow-2xs transition hover:border-ulin-amber space-y-2.5 break-words">
                <div>
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-mono font-bold text-ulin-amber">{{ $t->ticket_code }}</span>
                        <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($t->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($t->urgency_level) }}</span>
                    </div>
                    <p class="mt-1.5 text-sm font-bold text-ulin-espresso">{{ $t->title }}</p>
                    <p class="mt-1 text-xs text-ulin-muted"><i class="fa-solid fa-location-dot mr-1 text-ulin-amber"></i>{{ $t->location }}</p>
                    @if ($t->lat !== null && $t->lng !== null)
                        <p class="mt-1 font-mono text-[11px] tabular-nums text-ulin-muted">Koordinat: {{ number_format((float) $t->lat, 6) }}, {{ number_format((float) $t->lng, 6) }}</p>
                    @endif
                    <p class="mt-1 text-[11px] text-ulin-muted">{{ $t->assignedUnit?->name }} · {{ \App\Support\UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision, $t->sub_status) }} · {{ $sla['label'] }}</p>
                </div>

                <div class="flex items-center justify-between gap-2 border-t border-ulin-border/60 pt-2.5 text-xs">
                    @if ($t->lat !== null && $t->lng !== null)
                        <button type="button"
                                onclick="const reg = window.ulinMapRegistry?.['ulin-response-map']; if (reg) { reg.map.setView([{{ (float) $t->lat }}, {{ (float) $t->lng }}], 17); reg.markersByCode['{{ $t->ticket_code }}']?.openPopup(); window.scrollTo({ top: 0, behavior: 'smooth' }); }"
                                class="inline-flex items-center gap-1 font-semibold text-ulin-espresso hover:text-ulin-amber cursor-pointer">
                            <i class="fa-solid fa-crosshairs"></i> Fokus Peta
                        </button>
                    @else
                        <span class="text-[11px] text-ulin-muted">Tanpa titik koordinat</span>
                    @endif
                    <a href="{{ route('panel.pelacakan.detail', $t->ticket_code) }}" class="font-semibold text-ulin-amber hover:underline">
                        Detail →
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-ulin-border bg-ulin-card p-8 text-center text-xs text-ulin-muted">
                Belum ada titik lokasi permohonan yang sesuai dengan filter.
            </div>
        @endforelse
    </div>
</div>
@endsection
