@extends('layouts.panel')

@section('title', 'Antrean Prioritas · Triase & Persetujuan')
@section('header_kicker', 'RUANG KERJA / ANTREAN PRIORITAS')
@section('header_title', 'Persetujuan Berjenjang & Penugasan')
@section('header_subtitle', 'Antrean terurut berdasarkan urgensi, pelanggaran batas waktu layanan, dan tenggat waktu terdekat.')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col gap-3 rounded-xl border border-ulin-border bg-ulin-card p-3.5 lg:flex-row lg:items-center lg:justify-between">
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
                        class="filter-chip rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer {{ $chipKey === 'all' ? 'bg-ulin-amber text-[#FAF6F0]' : 'border border-ulin-border bg-ulin-cream/80 text-ulin-espresso hover:bg-ulin-sand/70' }}">
                    {{ $chipLabel }}
                </button>
            @endforeach
        </div>
        <div class="relative w-full lg:w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
            <input type="text" id="priority-instant-search" data-ulin-search="persetujuan-queue" placeholder="Cari kode, judul, atau lokasi..."
                   class="w-full rounded-lg border border-ulin-border bg-ulin-cream/80 pl-8 pr-3 py-1.5 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
        </div>
    </div>

    <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 sm:p-5 shadow-2xs space-y-3">
        <div class="overflow-x-auto rounded-lg border border-ulin-border/60">
            <table class="min-w-full divide-y divide-ulin-border text-left text-xs">
                <thead class="bg-ulin-cream/80 text-[11px] font-bold uppercase tracking-wider text-ulin-muted">
                    <tr>
                        <th class="px-4 py-3">Kode Tiket</th>
                        <th class="px-4 py-3">Urgensi &amp; Sinyal</th>
                        <th class="px-4 py-3">Permohonan &amp; Lokasi</th>
                        <th class="px-4 py-3">Unit Tujuan</th>
                        <th class="px-4 py-3">Status &amp; Tahap</th>
                        <th class="px-4 py-3">Sisa Waktu</th>
                        <th class="px-4 py-3 text-right">Inspeksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ulin-border" data-ulin-list="persetujuan-queue" data-per-page="4">
                    @forelse ($queue as $item)
                        @php
                            $sla = \App\Support\UlinPrdService::slaMeta($item);
                            $needsMyAction = ($canonicalRole === 'approver_l1' && $item->status === 'IN_APPROVAL' && (int) $item->approval_step === 1 && ! $item->needs_revision)
                                || (in_array($canonicalRole, ['approver_l2', 'super_admin'], true) && (($item->status === 'IN_APPROVAL' && (int) $item->approval_step === 2 && ! $item->needs_revision) || $item->is_escalated))
                                || ($canonicalRole === 'dispatcher' && $item->status === 'OPEN');
                        @endphp
                        <tr data-ulin-item onclick="window.openUlinDrawer('{{ $item->ticket_code }}')"
                            data-ticket-row
                            data-search="{{ strtolower($item->ticket_code . ' ' . $item->title . ' ' . $item->location . ' ' . ($item->assignedUnit?->name ?? '')) }}"
                            data-needs-me="{{ $needsMyAction ? '1' : '0' }}"
                            data-critical="{{ $item->urgency_level === 'CRITICAL' ? '1' : '0' }}"
                            data-near-sla="{{ ($sla['warning'] || $sla['breached']) ? '1' : '0' }}"
                            data-revision="{{ $item->needs_revision ? '1' : '0' }}"
                            data-escalated="{{ $item->is_escalated ? '1' : '0' }}"
                            class="cursor-pointer transition hover:bg-ulin-cream/80">
                            <td class="px-3 py-3 font-mono font-bold tabular-nums text-ulin-espresso whitespace-nowrap">
                                {{ $item->ticket_code }}
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($item->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($item->urgency_level) }}</span>
                                    @if ($item->is_escalated)
                                        <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">Eskalasi Darurat</span>
                                    @endif
                                    @if ($item->needs_revision)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">Perlu Revisi</span>
                                    @endif
                                    @include('panel.partials.consideration-badge', [
                                        'needsConsideration' => $item->needs_consideration,
                                        'aiReviewStatus' => $item->ai_review_status,
                                        'aiReviewNote' => $item->ai_review_note,
                                        'workflowStatus' => $item->status,
                                        'entityType' => 'ticket',
                                        'entityCode' => $item->ticket_code,
                                    ])
                                </div>
                            </td>
                            <td class="px-3 py-3">
                                <p class="font-semibold text-ulin-espresso">{{ $item->title }}</p>
                                <p class="text-[11px] text-ulin-muted">{{ $item->requester?->name }} · {{ $item->location }}</p>
                            </td>
                            <td class="px-3 py-3 text-ulin-espresso">{{ $item->assignedUnit?->name }}</td>
                            <td class="px-3 py-3">
                                <span class="inline-block rounded-md px-2 py-0.5 text-[11px] font-semibold {{ \App\Support\UlinPrdService::statusBadgeClass($item->status, (bool) $item->needs_revision) }}">
                                    {{ \App\Support\UlinPrdService::humanStatus($item->status, (int) $item->approval_step, (bool) $item->needs_revision, $item->sub_status) }}
                                </span>
                            </td>
                            <td class="px-3 py-3 font-semibold tabular-nums whitespace-nowrap {{ $sla['breached'] ? 'text-[#B42318]' : ($sla['warning'] ? 'text-[#B54708]' : 'text-[#067647]') }}">
                                {{ $sla['label'] }}
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <button type="button" onclick="event.stopPropagation(); window.openUlinDrawer('{{ $item->ticket_code }}')"
                                        class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:bg-ulin-sand/70 cursor-pointer">
                                    <i class="fa-solid fa-up-right-from-square"></i> Buka
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-ulin-muted">Tidak ada tiket dalam antrean persetujuan Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Triase Posko Langsung untuk Tiket Menunggu Triase (status OPEN) --}}
    @if ($selected && $selected->status === 'OPEN' && in_array($canonicalRole, ['dispatcher', 'super_admin'], true))
        @php $sariUrg = $selected->ai_suggested_urgency ?: $selected->urgency_level; @endphp
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-ulin-espresso">
                    <i class="fa-solid fa-route text-ulin-amber"></i> Triase &amp; Penetapan Posko ({{ $selected->ticket_code }})
                </h2>
                <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($sariUrg) }}">
                    Saran Sementara AI Sari: {{ \App\Support\UlinPrdService::humanUrgency($sariUrg) }}
                </span>
            </div>
            @if ($selected->ai_review_note)
                <p class="rounded-lg border border-ulin-border bg-ulin-cream/70 px-3 py-2 text-[11px] text-ulin-espresso">
                    <i class="fa-solid fa-robot text-ulin-amber mr-1"></i> <strong>Penilaian AI Sari:</strong> {{ $selected->ai_review_note }}
                </p>
            @endif
            <form method="POST" action="{{ route('panel.persetujuan.triage') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-5 text-xs">
                @csrf
                <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">
                <select name="urgency_level" class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2">
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $urg)
                        <option value="{{ $urg }}" @selected($sariUrg === $urg)>{{ \App\Support\UlinPrdService::humanUrgency($urg) }}</option>
                    @endforeach
                </select>
                <select name="assigned_unit_id" required class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2">
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}" @selected($selected->assigned_unit_id === $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="note" placeholder="Catatan triase Posko (opsional)..." class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2">
                <button type="submit" name="triage_action" value="ACCEPT_SARI" class="rounded-lg bg-[#067647] px-3 py-2 font-semibold text-white hover:opacity-90 cursor-pointer">
                    Setujui Saran Sari
                </button>
                <button type="submit" name="triage_action" value="REJECT_SARI" class="rounded-lg bg-ulin-amber px-3 py-2 font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                    Tolak Saran &amp; Tetapkan Manual
                </button>
            </form>
        </div>
    @endif

    {{-- Penugasan Petugas oleh Kepala Unit (untuk tiket QUEUED) --}}
    @if ($selected && $selected->status === 'QUEUED' && in_array($canonicalRole, ['approver_l1', 'approver_l2', 'super_admin'], true) && $unitExecutors->isNotEmpty())
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-5 space-y-3">
            <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-ulin-espresso">
                <i class="fa-solid fa-user-check text-ulin-amber"></i> Penugasan Petugas Lapangan ({{ $selected->ticket_code }})
            </h2>
            <form method="POST" action="{{ route('panel.persetujuan.assign') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3 text-xs">
                @csrf
                <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">
                <select name="executor_id" required class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2">
                    @foreach ($unitExecutors as $ex)
                        <option value="{{ $ex->id }}" @selected($selected->assigned_executor_id === $ex->id)>{{ $ex->name }} ({{ $ex->unit }})</option>
                    @endforeach
                </select>
                <input type="text" name="note" placeholder="Instruksi penugasan petugas..." class="rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2">
                <button type="submit" class="rounded-lg bg-ulin-amber px-4 py-2 font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                    Tugaskan Petugas
                </button>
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
            const show = matchesChip && matchesQuery;
            row.classList.toggle('hidden', !show);
            row.setAttribute('data-ulin-filtered-out', show ? '0' : '1');
        });
        document.querySelector('[data-ulin-list="persetujuan-queue"]')?.dispatchEvent(new CustomEvent('ulin:list-refresh'));
    }

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            activeChip = chip.getAttribute('data-filter-chip');
            chips.forEach((c) => {
                c.classList.remove('bg-ulin-amber', 'text-[#FAF6F0]');
                c.classList.add('border', 'border-ulin-border', 'bg-ulin-cream/80', 'text-ulin-espresso');
            });
            chip.classList.add('bg-ulin-amber', 'text-[#FAF6F0]');
            chip.classList.remove('border', 'border-ulin-border', 'bg-ulin-cream/80', 'text-ulin-espresso');
            applyFilters();
        });
    });

    searchInput?.addEventListener('input', applyFilters);
    document.addEventListener('ulin:ticket-updated', () => window.location.reload());
    @if (request()->filled('kode') && $selected)
        if (typeof window.openUlinDrawer === 'function') {
            window.openUlinDrawer(@json($selected->ticket_code));
        }
    @endif
});
</script>
@endpush
@endsection
