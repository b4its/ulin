@extends('layouts.panel')

@section('title', 'Antrean Prioritas · Triase & Persetujuan')
@section('header_kicker', 'RUANG KERJA / ANTREAN PRIORITAS')
@section('header_title', 'Triase & Persetujuan Berjenjang')
@section('header_subtitle', 'Antrean terurut berdasarkan urgensi tertinggi dan tenggat batas waktu terdekat. Klik baris untuk inspeksi & aksi langsung.')

@section('content')
<div class="space-y-4">
    {{-- Quick Filter Chips + Instant Search (Reactive, no page reload) --}}
    <div class="flex flex-col gap-3 rounded-xl border border-ulin-border bg-ulin-card p-3.5  lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-ulin-muted mr-1"><i class="fa-solid fa-filter mr-1"></i>Filter:</span>
            @foreach ([
                'all' => 'Semua (' . $queue->count() . ')',
                'needs_me' => 'Butuh Aksi Saya',
                'critical' => 'Kritis',
                'near_sla' => 'Mendekati Batas Waktu',
                'revision' => 'Perlu Revisi',
                'escalated' => 'Eskalasi Darurat',
            ] as $chipKey => $chipLabel)
                <button type="button"
                        data-filter-chip="{{ $chipKey }}"
                        class="filter-chip rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer {{ $chipKey === 'all' ? 'bg-ulin-amber text-[#FAF6F0] dark:bg-blue-600' : 'border border-ulin-border bg-ulin-cream/80 text-ulin-espresso hover:bg-ulin-sand/70  ' }}">
                    {{ $chipLabel }}
                </button>
            @endforeach
        </div>
        <div class="relative w-full lg:w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
            <input type="text" id="priority-instant-search" placeholder="Cari kode, judul, atau lokasi..."
                   class="w-full rounded-lg border border-ulin-border bg-ulin-cream/80 pl-8 pr-3 py-1.5 text-xs text-ulin-espresso focus:border-slate-400 focus:outline-none  ">
        </div>
    </div>

    {{-- Priority Table --}}
    <div class="rounded-xl border border-ulin-border bg-ulin-card shadow-xs  overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-ulin-border text-left text-xs ">
                <thead class="bg-ulin-cream/80 text-[11px] font-bold uppercase tracking-wider text-ulin-muted  ">
                    <tr>
                        <th class="px-4 py-3">Kode Tiket</th>
                        <th class="px-4 py-3">Urgensi &amp; Sinyal</th>
                        <th class="px-4 py-3">Permohonan &amp; Lokasi</th>
                        <th class="px-4 py-3">Unit Tujuan</th>
                        <th class="px-4 py-3">Status &amp; Step</th>
                        <th class="px-4 py-3">Sisa Waktu Penanganan</th>
                        <th class="px-4 py-3 text-right">Inspeksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ulin-border " data-ulin-list="persetujuan-queue" data-per-page="4">
                    @forelse ($queue as $item)
                        @php
                            $sla = \App\Support\UlinPrdService::slaMeta($item);
                            $needsMyAction = ($canonicalRole === 'approver_l1' && $item->status === 'IN_APPROVAL' && (int) $item->approval_step === 1)
                                || (in_array($canonicalRole, ['approver_l2', 'super_admin'], true) && (($item->status === 'IN_APPROVAL' && (int) $item->approval_step === 2) || $item->is_escalated))
                                || ($canonicalRole === 'dispatcher' && $item->status === 'OPEN');
                            $urgBadge = match ($item->urgency_level) {
                                'CRITICAL' => 'border border-rose-300/70 bg-rose-500/15 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-200',
                                'HIGH' => 'border border-amber-300/70 bg-amber-500/15 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200',
                                'MEDIUM' => 'border border-sky-300/70 bg-sky-500/15 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/20 dark:text-sky-200',
                                default => 'bg-slate-200 text-ulin-espresso',
                            };
                        @endphp
                        <tr data-ulin-item onclick="window.openUlinDrawer('{{ $item->ticket_code }}')"
                            data-ticket-row
                            data-search="{{ strtolower($item->ticket_code . ' ' . $item->title . ' ' . $item->location . ' ' . ($item->assignedUnit?->name ?? '')) }}"
                            data-needs-me="{{ $needsMyAction ? '1' : '0' }}"
                            data-critical="{{ $item->urgency_level === 'CRITICAL' ? '1' : '0' }}"
                            data-near-sla="{{ ($sla['warning'] || $sla['breached']) ? '1' : '0' }}"
                            data-revision="{{ $item->needs_revision ? '1' : '0' }}"
                            data-escalated="{{ $item->is_escalated ? '1' : '0' }}"
                            class="cursor-pointer transition hover:bg-ulin-cream/80 ">
                            <td class="px-4 py-3 font-mono font-bold tabular-nums text-ulin-espresso  whitespace-nowrap">
                                {{ $item->ticket_code }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($item->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($item->urgency_level) }}</span>
                                    @if ($item->is_escalated)
                                        <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">Eskalasi Darurat</span>
                                    @endif
                                    @if ($item->needs_revision)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Perlu Revisi</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-ulin-espresso ">{{ $item->title }}</p>
                                <p class="text-[11px] text-ulin-muted ">{{ $item->requester?->name }} · {{ $item->location }}</p>
                            </td>
                            <td class="px-4 py-3 text-ulin-espresso  whitespace-nowrap">{{ $item->assignedUnit?->name }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ \App\Support\UlinPrdService::statusBadgeClass($item->status, (bool) $item->needs_revision) }}">
                                    {{ \App\Support\UlinPrdService::humanStatus($item->status, (int) $item->approval_step, (bool) $item->needs_revision) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-semibold tabular-nums whitespace-nowrap {{ $sla['breached'] ? 'text-rose-600' : ($sla['warning'] ? 'text-amber-600' : 'text-emerald-600') }}">
                                {{ $sla['label'] }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button" onclick="event.stopPropagation(); window.openUlinDrawer('{{ $item->ticket_code }}')"
                                        class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:bg-ulin-sand/70  cursor-pointer">
                                    <i class="fa-solid fa-up-right-from-square"></i> Buka
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-ulin-muted">Tidak ada tiket dalam antrean persetujuan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Dispatcher Triage Override Panel --}}
    @if ($selected && in_array($canonicalRole, ['dispatcher', 'approver_l2', 'super_admin'], true))
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-5 ">
            <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-ulin-espresso ">
                <i class="fa-solid fa-route text-blue-600"></i> Triase Cepat Operator Posko ({{ $selected->ticket_code }})
            </h2>
            <form method="POST" action="{{ route('panel.persetujuan.triage') }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-4">
                @csrf
                <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">
                <select name="urgency_level" class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2 text-xs  ">
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $urg)
                        <option value="{{ $urg }}" @selected($selected->urgency_level === $urg)>{{ $urg }}</option>
                    @endforeach
                </select>
                <select name="assigned_unit_id" class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2 text-xs  ">
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected($selected->assigned_unit_id === $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="note" placeholder="Catatan triase / alasan revisi..." class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2 text-xs  ">
                <div class="flex flex-wrap gap-2">
                    <button type="submit" name="triage_action" value="APPROVE_TRIAGE" class="flex-1 rounded-lg bg-ulin-amber px-3 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                        Tetapkan &amp; Teruskan
                    </button>
                    <button type="submit" name="triage_action" value="REQUEST_REVISION" class="rounded-lg border border-amber-400 px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-50 dark:text-amber-200 cursor-pointer">
                        Minta Revisi
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const chips = document.querySelectorAll('.filter-chip');
    const rows = document.querySelectorAll('[data-ticket-row]');
    const searchInput = document.getElementById('priority-instant-search');
    let activeChip = 'all';

    function applyFilters() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        rows.forEach((row) => {
            const matchesChip = activeChip === 'all'
                || (activeChip === 'needs_me' && row.dataset.needsMe === '1')
                || (activeChip === 'critical' && row.dataset.critical === '1')
                || (activeChip === 'near_sla' && row.dataset.nearSla === '1')
                || (activeChip === 'revision' && row.dataset.revision === '1')
                || (activeChip === 'escalated' && row.dataset.escalated === '1');
            const matchesQuery = q === '' || (row.dataset.search || '').includes(q);
            row.classList.toggle('hidden', !(matchesChip && matchesQuery));
        });
    }

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            activeChip = chip.getAttribute('data-filter-chip');
            chips.forEach((c) => {
                c.classList.remove('bg-slate-900', 'text-white', 'dark:bg-blue-600');
                c.classList.add('border', 'border-ulin-border', 'bg-ulin-cream/80', 'text-ulin-espresso');
            });
            chip.classList.add('bg-slate-900', 'text-white', 'dark:bg-blue-600');
            chip.classList.remove('border', 'border-ulin-border', 'bg-ulin-cream/80', 'text-ulin-espresso');
            applyFilters();
        });
    });

    searchInput?.addEventListener('input', applyFilters);

    document.addEventListener('ulin:ticket-updated', () => window.location.reload());
});
</script>
@endpush
@endsection
