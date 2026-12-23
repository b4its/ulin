@extends('layouts.panel')

@section('title', 'Pusat Kendali · ULin')
@section('header_kicker', 'PUSAT KENDALI OPERASIONAL')
@section('header_title', 'Pusat Kendali Darurat & Batas Waktu Layanan')
@section('header_subtitle', 'Ringkasan beban unit, kepatuhan batas waktu layanan, dan antrean prioritas berdasarkan insiden aktif.')

@section('content')
<div class="space-y-5">
    {{-- Incident Filter & CSV Export --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs dark:border-slate-700 dark:bg-slate-900">
        <form method="GET" action="{{ route('panel.dashboard') }}" class="flex items-center gap-2">
            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300"><i class="fa-solid fa-layer-group mr-1"></i>Insiden:</label>
            <select name="incident_id" onchange="this.form.submit()"
                    class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                <option value="">Semua Event Insiden</option>
                @foreach ($incidents as $inc)
                    <option value="{{ $inc->id }}" @selected((string) $selectedIncidentId === (string) $inc->id)>
                        {{ $inc->title }} ({{ $inc->status }})
                    </option>
                @endforeach
            </select>
        </form>

        <a href="{{ route('panel.dashboard.export', ['incident_id' => $selectedIncidentId]) }}"
           class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-blue-600">
            <i class="fa-solid fa-file-csv"></i> Ekspor Laporan CSV
        </a>
    </div>

    {{-- Clean Neutral Operational Metrics --}}
    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-700 dark:bg-slate-900">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Permohonan</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ $total }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500 tabular-nums">{{ $inProgressCount }} aktif · {{ $completedCount }} selesai</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-700 dark:bg-slate-900">
            <p class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Permohonan Kritis Aktif</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-rose-600">{{ $criticalActive }}</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Prioritas tertinggi di antrean</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-700 dark:bg-slate-900">
            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Tingkat Kepatuhan Batas Waktu</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-emerald-600">{{ $slaComplianceRate }}%</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Tepat waktu sesuai matriks</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-700 dark:bg-slate-900">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rata-rata Penyelesaian</p>
            <p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ $avgResolutionHours }} <span class="text-xs font-medium">jam</span></p>
            <p class="mt-0.5 text-[11px] text-slate-500">Sejak pengajuan hingga selesai</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        {{-- Unit Workload --}}
        <div class="xl:col-span-4 rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-700 dark:bg-slate-900">
            <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                <i class="fa-solid fa-building-shield text-blue-600"></i> Beban &amp; Bottleneck Unit
            </h2>
            <div class="mt-3 divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($unitWorkload as $uw)
                    <div class="py-2.5 flex items-center justify-between text-xs">
                        <div>
                            <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $uw['name'] }}</p>
                            @if ($uw['breached'] > 0)
                                <p class="text-[11px] font-semibold text-rose-600">{{ $uw['breached'] }} melewati batas waktu</p>
                            @endif
                        </div>
                        <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold tabular-nums text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            {{ $uw['active'] }}/{{ $uw['total'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Priority Table Preview (Opens Slide-Over Drawer) --}}
        <div class="xl:col-span-8 rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-center justify-between mb-3">
                <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    <i class="fa-solid fa-bolt text-amber-500"></i> Antrean Prioritas Teratas
                </h2>
                <a href="{{ route('panel.pelacakan') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat Semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-700">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70">
                        <tr>
                            <th class="px-3 py-2">Kode</th>
                            <th class="px-3 py-2">Permohonan</th>
                            <th class="px-3 py-2">Urgensi</th>
                            <th class="px-3 py-2">Unit</th>
                            <th class="px-3 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($priorityQueue as $pq)
                            <tr onclick="window.openUlinDrawer('{{ $pq->ticket_code }}')" class="cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                <td class="px-3 py-2.5 font-mono font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ $pq->ticket_code }}</td>
                                <td class="px-3 py-2.5 font-medium text-slate-800 dark:text-slate-200">{{ $pq->title }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($pq->urgency_level) }}">
                                        {{ \App\Support\UlinPrdService::humanUrgency($pq->urgency_level) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-slate-500">{{ $pq->assignedUnit?->name ?? '-' }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ \App\Support\UlinPrdService::statusBadgeClass($pq->status, (bool) $pq->needs_revision) }}">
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
