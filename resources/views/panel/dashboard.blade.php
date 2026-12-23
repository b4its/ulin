@extends('layouts.panel')

@section('title', 'Command Center Dashboard')

@section('content')
<div class="space-y-6">
    {{-- Header + Incident Filter + Export CSV --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-ulin-amber">ULin Command Center</p>
            <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">Pusat Kendali Darurat &amp; SLA</h1>
            <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-espresso/70">Pantau beban unit kerja, kepatuhan SLA, dan antrean prioritas berdasarkan insiden aktif.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('panel.dashboard') }}" class="flex items-center gap-2">
                <select name="incident_id" onchange="this.form.submit()"
                        class="rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs font-semibold text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                    <option value="">Semua Event Insiden</option>
                    @foreach ($incidents as $inc)
                        <option value="{{ $inc->id }}" @selected((string) $selectedIncidentId === (string) $inc->id)>
                            {{ $inc->title }} ({{ $inc->status }})
                        </option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('panel.dashboard.export', ['incident_id' => $selectedIncidentId]) }}"
               class="inline-flex items-center gap-2 rounded-xl bg-ulin-espresso px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-ulin-amber-hover dark:bg-ulin-amber dark:hover:bg-ulin-amber-hover">
                <i class="fa-solid fa-file-csv"></i> Ekspor Laporan CSV
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
            <p class="text-xs font-semibold text-ulin-muted dark:text-ulin-espresso/65">Total Permohonan</p>
            <p class="mt-2 font-editorial text-3xl text-ulin-espresso dark:text-ulin-espresso">{{ $total }}</p>
            <p class="mt-1 text-[11px] text-ulin-muted dark:text-ulin-espresso/60">{{ $inProgressCount }} aktif diproses · {{ $completedCount }} selesai</p>
        </div>

        <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-5 shadow-sm dark:border-rose-500/25 dark:bg-rose-500/10">
            <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">Tiket CRITICAL Aktif</p>
            <p class="mt-2 font-editorial text-3xl text-rose-700 dark:text-rose-300">{{ $criticalActive }}</p>
            <p class="mt-1 text-[11px] text-rose-600/80 dark:text-rose-200/75">Prioritas tertinggi di antrean</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-sm dark:border-emerald-500/25 dark:bg-emerald-500/10">
            <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">SLA Compliance Rate</p>
            <p class="mt-2 font-editorial text-3xl text-emerald-700 dark:text-emerald-300">{{ $slaComplianceRate }}%</p>
            <p class="mt-1 text-[11px] text-emerald-600/80 dark:text-emerald-200/75">Tiket selesai tepat waktu</p>
        </div>

        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
            <p class="text-xs font-semibold text-ulin-muted dark:text-ulin-espresso/65">Rata-rata Waktu Selesai</p>
            <p class="mt-2 font-editorial text-3xl text-ulin-espresso dark:text-ulin-espresso">{{ $avgResolutionHours }} <span class="text-base font-normal">jam</span></p>
            <p class="mt-1 text-[11px] text-ulin-muted dark:text-ulin-espresso/60">Sejak pengajuan hingga RESOLVED</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Unit Workload & Bottleneck --}}
        <div class="xl:col-span-5 rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
            <h2 class="flex items-center gap-2 text-base font-bold text-ulin-espresso dark:text-ulin-espresso">
                <i class="fa-solid fa-chart-column text-ulin-amber"></i>
                Distribusi Beban &amp; Bottleneck Unit Kerja
            </h2>
            <div class="mt-4 space-y-3">
                @foreach ($unitWorkload as $uw)
                    <div class="rounded-xl bg-ulin-cream/70 p-3.5 dark:bg-ulin-sand/50">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $uw['name'] }} ({{ $uw['code'] }})</span>
                            <span class="text-ulin-muted dark:text-ulin-espresso/70">{{ $uw['active'] }} aktif / {{ $uw['total'] }} total</span>
                        </div>
                        @if ($uw['breached'] > 0)
                            <p class="mt-1 text-[11px] font-semibold text-rose-600"><i class="fa-solid fa-triangle-exclamation mr-1"></i> {{ $uw['breached'] }} tiket melewati SLA</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Priority Queue Overview --}}
        <div class="xl:col-span-7 rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
            <div class="flex items-center justify-between">
                <h2 class="flex items-center gap-2 text-base font-bold text-ulin-espresso dark:text-ulin-espresso">
                    <i class="fa-solid fa-bolt text-ulin-amber"></i>
                    Antrean Prioritas Teratas
                </h2>
                <a href="{{ route('panel.pelacakan') }}" class="text-xs font-semibold text-ulin-amber hover:underline">Lihat Semua</a>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-ulin-line text-left text-xs dark:divide-white/10">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wider text-ulin-muted dark:text-ulin-espresso/65">
                            <th class="py-2 pr-3">Kode</th>
                            <th class="py-2 pr-3">Permohonan</th>
                            <th class="py-2 pr-3">Urgensi</th>
                            <th class="py-2 pr-3">Unit</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ulin-line/60 dark:divide-white/5">
                        @foreach ($priorityQueue as $pq)
                            <tr>
                                <td class="py-2.5 pr-3 font-bold text-ulin-amber">
                                    <a href="{{ route('panel.pelacakan.detail', $pq->ticket_code) }}" class="hover:underline">{{ $pq->ticket_code }}</a>
                                </td>
                                <td class="py-2.5 pr-3 font-medium text-ulin-espresso dark:text-ulin-espresso">{{ $pq->title }}</td>
                                <td class="py-2.5 pr-3 font-bold">{{ $pq->urgency_level }}</td>
                                <td class="py-2.5 pr-3 text-ulin-muted dark:text-ulin-espresso/70">{{ $pq->assignedUnit?->code }}</td>
                                <td class="py-2.5">{{ \App\Support\UlinPrdService::statusLabel($pq->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
