@extends('layouts.panel')

@section('title', 'Laporan & Evaluasi · ULin')
@section('header_kicker', 'PEMANTAUAN & EVALUASI')
@section('header_title', 'Laporan Operasional & Kinerja Layanan')
@section('header_subtitle', 'Analisis kinerja berdasarkan rentang tanggal, insiden, unit, kategori, batas waktu layanan, waktu respons, dan sanggahan.')

@section('content')
<div class="space-y-5">
    {{-- Filter Form --}}
    <form method="GET" action="{{ route('panel.laporan') }}" class="rounded-2xl border border-ulin-border bg-ulin-card p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div>
                <label class="mb-1 block font-semibold text-ulin-muted">Dari Tanggal</label>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
            </div>
            <div>
                <label class="mb-1 block font-semibold text-ulin-muted">Sampai Tanggal</label>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
            </div>
            <div>
                <label class="mb-1 block font-semibold text-ulin-muted">Insiden</label>
                <select name="incident_id" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
                    <option value="">Semua Insiden</option>
                    @foreach ($incidents as $inc)
                        <option value="{{ $inc->id }}" @selected($filters['incident_id'] == $inc->id)>{{ $inc->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block font-semibold text-ulin-muted">Unit</label>
                <select name="unit_id" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
                    <option value="">Semua Unit</option>
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}" @selected($filters['unit_id'] == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block font-semibold text-ulin-muted">Kategori</label>
                <select name="category_id" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected($filters['category_id'] == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block font-semibold text-ulin-muted">Status</label>
                <select name="status" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
                    <option value="">Semua Status</option>
                    @foreach (['OPEN', 'IN_APPROVAL', 'QUEUED', 'IN_PROGRESS', 'VERIFICATION', 'CLOSED', 'REJECTED'] as $st)
                        <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ \App\Support\UlinPrdService::statusLabel($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block font-semibold text-ulin-muted">Urgensi</label>
                <select name="urgency" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
                    <option value="">Semua Urgensi</option>
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $urg)
                        <option value="{{ $urg }}" @selected($filters['urgency'] === $urg)>{{ \App\Support\UlinPrdService::humanUrgency($urg) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block font-semibold text-ulin-muted">Kepatuhan Batas Waktu Layanan</label>
                <select name="sla" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
                    <option value="">Semua</option>
                    <option value="compliant" @selected($filters['sla'] === 'compliant')>Tepat Waktu</option>
                    <option value="breached" @selected($filters['sla'] === 'breached')>Melewati Batas Waktu</option>
                </select>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-ulin-border">
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                    <i class="fa-solid fa-filter mr-1"></i> Terapkan Filter
                </button>
                <a href="{{ route('panel.laporan') }}" class="rounded-xl border border-ulin-border px-4 py-2 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand">
                    Reset
                </a>
            </div>
            <a href="{{ route('panel.laporan.export', $filters) }}" class="inline-flex items-center gap-2 rounded-xl bg-ulin-espresso dark:bg-ulin-amber px-4 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover">
                <i class="fa-solid fa-file-csv"></i> Ekspor Tabel Sesuai Filter
            </a>
        </div>
    </form>

    {{-- Operational Metrics --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
            <p class="text-[10px] font-bold uppercase text-ulin-muted">Total Data</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ $metrics['total'] }}</p>
        </div>
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
            <p class="text-[10px] font-bold uppercase text-[#067647]">Kepatuhan Batas Waktu Layanan</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-[#067647]">{{ $metrics['sla_rate'] !== null ? $metrics['sla_rate'].'%' : 'Belum ada data' }}</p>
        </div>
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
            <p class="text-[10px] font-bold uppercase text-ulin-muted">Rata-rata Respon</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ $metrics['avg_response_hours'] !== null ? $metrics['avg_response_hours'].' j' : 'Belum ada data' }}</p>
        </div>
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
            <p class="text-[10px] font-bold uppercase text-ulin-muted">Rata-rata Selesai</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ $metrics['avg_resolution_hours'] !== null ? $metrics['avg_resolution_hours'].' j' : 'Belum ada data' }}</p>
        </div>
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
            <p class="text-[10px] font-bold uppercase text-[#B42318]">Melewati Batas Waktu</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-[#B42318]">{{ $metrics['breached_count'] }}</p>
        </div>
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-4">
            <p class="text-[10px] font-bold uppercase text-[#B54708]">Total Sanggahan</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-[#B54708]">{{ $metrics['reopen_count'] }}</p>
        </div>
    </div>

    {{-- Measurable SDG Alignment Indicators --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-3">
        <h2 class="text-xs font-bold uppercase tracking-wider text-ulin-amber">Indikator Kontribusi Terukur (SDG Alignment)</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5">
                <p class="font-bold text-ulin-espresso">SDG 4 · Quality Education</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-ulin-amber">{{ $sdgMetrics['sdg4_dispensations'] }}</p>
                <p class="text-[11px] text-ulin-muted">Layanan dispensasi akademik/kerja tercatat</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5">
                <p class="font-bold text-ulin-espresso">SDG 11 · Resilient Communities</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-ulin-amber">{{ $sdgMetrics['sdg11_safe_facilities'] }}</p>
                <p class="text-[11px] text-ulin-muted">Penyediaan fasilitas &amp; ruang aman</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5">
                <p class="font-bold text-ulin-espresso">SDG 13 · Climate Action</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-ulin-amber">{{ $sdgMetrics['sdg13_climate_health'] }}</p>
                <p class="text-[11px] text-ulin-muted">Respons kesehatan &amp; logistik lingkungan</p>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5">
                <p class="font-bold text-ulin-espresso">SDG 16 · Strong Institutions</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-[#067647]">{{ $sdgMetrics['sdg16_sla_compliance'] !== null ? $sdgMetrics['sdg16_sla_compliance'].'%' : 'Belum ada data' }}</p>
                <p class="text-[11px] text-ulin-muted">Kepatuhan batas waktu layanan teraudit</p>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-4 overflow-x-auto">
        <table class="min-w-[820px] w-full divide-y divide-ulin-border text-left text-xs">
            <thead class="bg-ulin-cream/80 text-[10px] font-bold uppercase text-ulin-muted">
                <tr>
                    <th class="px-3 py-2.5">Kode</th>
                    <th class="px-3 py-2.5">Judul</th>
                    <th class="px-3 py-2.5">Kategori &amp; Unit</th>
                    <th class="px-3 py-2.5">Urgensi</th>
                    <th class="px-3 py-2.5">Status</th>
                    <th class="px-3 py-2.5">Sanggahan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ulin-border/70" data-ulin-list="laporan-tickets" data-per-page="4">
                @forelse ($tickets as $t)
                    <tr data-ulin-item class="hover:bg-ulin-sand/40">
                        <td class="px-3 py-3 font-mono font-bold text-ulin-amber whitespace-nowrap">
                            <a href="{{ route('panel.pelacakan.detail', $t->ticket_code) }}" class="hover:underline">{{ $t->ticket_code }}</a>
                        </td>
                        <td class="px-3 py-3 font-semibold text-ulin-espresso">{{ $t->title }}</td>
                        <td class="px-3 py-3 text-ulin-muted">{{ $t->serviceCategory?->name }} · {{ $t->assignedUnit?->name }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($t->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($t->urgency_level) }}</span>
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ \App\Support\UlinPrdService::statusBadgeClass($t->status, (bool) $t->needs_revision) }}">{{ \App\Support\UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision, $t->sub_status) }}</span>
                        </td>
                        <td class="px-3 py-3 tabular-nums">{{ $t->reopened_count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8 text-center text-ulin-muted">Belum ada data sesuai filter laporan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
