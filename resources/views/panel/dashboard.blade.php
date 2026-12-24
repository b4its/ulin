@extends('layouts.panel')

@section('title', 'Pusat Kendali · ULin')
@section('header_kicker', 'PUSAT KENDALI OPERASIONAL')
@section('header_title', 'Pusat Kendali Darurat & Batas Waktu Layanan')
@section('header_subtitle', 'Ringkasan beban unit, kepatuhan batas waktu layanan, dan antrean prioritas berdasarkan insiden aktif.')

@section('content')
<div class="space-y-5">
    {{-- Incident Filter & CSV Export --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-ulin-border bg-ulin-card p-3.5 shadow-xs ">
        <form method="GET" action="{{ route('panel.dashboard') }}" class="flex items-center gap-2">
            <label class="text-xs font-semibold text-ulin-muted "><i class="fa-solid fa-layer-group mr-1"></i>Insiden:</label>
            <select name="incident_id" onchange="this.form.submit()"
                    class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-1.5 text-xs font-semibold text-ulin-espresso ">
                <option value="">Semua Event Insiden</option>
                @foreach ($incidents as $inc)
                    <option value="{{ $inc->id }}" @selected((string) $selectedIncidentId === (string) $inc->id)>
                        {{ $inc->title }} ({{ $inc->status }})
                    </option>
                @endforeach
            </select>
        </form>

        <a href="{{ route('panel.dashboard.export', ['incident_id' => $selectedIncidentId]) }}"
           class="inline-flex items-center gap-2 rounded-lg border border-ulin-border bg-ulin-amber px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-blue-600">
            <i class="fa-solid fa-file-csv"></i> Ekspor Laporan CSV
        </a>
    </div>

    {{-- Clean Neutral Operational Metrics --}}
    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-xs ">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-muted">Total Permohonan</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-espresso ">{{ $total }}</p>
            <p class="mt-0.5 text-[11px] text-ulin-muted tabular-nums">{{ $inProgressCount }} aktif · {{ $completedCount }} selesai</p>
        </div>

        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-xs ">
            <p class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Permohonan Kritis Aktif</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-rose-600">{{ $criticalActive }}</p>
            <p class="mt-0.5 text-[11px] text-ulin-muted">Prioritas tertinggi di antrean</p>
        </div>

        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-xs ">
            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Tingkat Kepatuhan Batas Waktu</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-emerald-600">{{ $slaComplianceRate }}%</p>
            <p class="mt-0.5 text-[11px] text-ulin-muted">Tepat waktu sesuai matriks</p>
        </div>

        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-xs ">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-muted">Rata-rata Penyelesaian</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-ulin-espresso ">{{ $avgResolutionHours }} <span class="text-xs font-medium">jam</span></p>
            <p class="mt-0.5 text-[11px] text-ulin-muted">Sejak pengajuan hingga selesai</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        {{-- Unit Workload --}}
        <div class="xl:col-span-4 rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-xs ">
            <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-ulin-espresso ">
                <i class="fa-solid fa-building-shield text-blue-600"></i> Beban &amp; Bottleneck Unit
            </h2>
            <div class="mt-3 divide-y divide-ulin-border/70 ">
                @foreach ($unitWorkload as $uw)
                    <div class="py-2.5 flex items-center justify-between text-xs">
                        <div>
                            <p class="font-semibold text-ulin-espresso ">{{ $uw['name'] }}</p>
                            @if ($uw['breached'] > 0)
                                <p class="text-[11px] font-semibold text-rose-600">{{ $uw['breached'] }} melewati batas waktu</p>
                            @endif
                        </div>
                        <span class="rounded bg-ulin-sand/70 px-2 py-0.5 font-mono text-[11px] font-bold tabular-nums text-ulin-espresso  ">
                            {{ $uw['active'] }}/{{ $uw['total'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Priority Table Preview (Opens Slide-Over Drawer) --}}
        <div class="xl:col-span-8 rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-xs ">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-3">
                <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-ulin-espresso ">
                    <i class="fa-solid fa-bolt text-amber-500"></i> Antrean Prioritas Teratas
                </h2>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-[10px] text-ulin-muted"></i>
                        <input type="text" data-ulin-search="dashboard-pq" placeholder="Cari antrean..."
                               class="w-40 sm:w-48 rounded-lg border border-ulin-border bg-ulin-cream/80 pl-7 pr-2.5 py-1 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                    </div>
                    <a href="{{ route('panel.pelacakan') }}" class="text-xs font-semibold text-ulin-amber hover:underline whitespace-nowrap">Lihat Semua</a>
                </div>
            </div>
            <div class="w-full overflow-x-auto pb-2">
                <table class="min-w-[760px] w-full divide-y divide-ulin-border text-left text-xs">
                    <thead class="bg-ulin-cream/80 text-[10px] font-bold uppercase tracking-wider text-ulin-muted">
                        <tr>
                            <th class="px-3 py-2.5 whitespace-nowrap">Kode</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Permohonan</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Urgensi</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Unit</th>
                            <th class="px-3 py-2.5 whitespace-nowrap">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ulin-border/70" data-ulin-list="dashboard-pq" data-per-page="4">
                        @foreach ($priorityQueue as $pq)
                            <tr data-ulin-item onclick="window.openUlinDrawer('{{ $pq->ticket_code }}')" class="cursor-pointer transition-colors hover:bg-ulin-sand/50">
                                <td class="px-3 py-3 font-mono font-bold tabular-nums text-ulin-espresso whitespace-nowrap">{{ $pq->ticket_code }}</td>
                                <td class="px-3 py-3 font-medium text-ulin-espresso min-w-[220px]">{{ $pq->title }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded px-2 py-0.5 text-[10px] font-bold whitespace-nowrap {{ \App\Support\UlinPrdService::urgencyBadgeClass($pq->urgency_level) }}">
                                        {{ \App\Support\UlinPrdService::humanUrgency($pq->urgency_level) }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-ulin-muted whitespace-nowrap">{{ $pq->assignedUnit?->name ?? '-' }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap {{ \App\Support\UlinPrdService::statusBadgeClass($pq->status, (bool) $pq->needs_revision) }}">
                                        {{ \App\Support\UlinPrdService::humanStatus($pq->status, (int) $pq->approval_step, (bool) $pq->needs_revision) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
