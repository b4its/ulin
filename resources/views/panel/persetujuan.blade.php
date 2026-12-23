@extends('layouts.panel')

@section('title', 'Priority Table · Triase & Persetujuan')
@section('header_kicker', 'OPERATIONAL WORKSPACE / PRIORITY TABLE')
@section('header_title', 'Triase & Persetujuan Berjenjang')
@section('header_subtitle', 'Antrean terurut berdasarkan urgensi tertinggi dan tenggat SLA terdekat. Klik baris untuk inspeksi & aksi langsung.')

@section('content')
<div class="space-y-4">
    {{-- Quick Filter Chips (Reactive, no page reload) --}}
    <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-900">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mr-1"><i class="fa-solid fa-filter mr-1"></i>Filter:</span>
        @foreach ([
            'all' => 'Semua (' . $queue->count() . ')',
            'needs_me' => 'Butuh Aksi Saya',
            'critical' => 'Kritis',
            'near_sla' => 'Mendekati SLA',
            'revision' => 'Perlu Revisi',
            'escalated' => 'Tereskalasi',
        ] as $chipKey => $chipLabel)
            <button type="button"
                    data-filter-chip="{{ $chipKey }}"
                    class="filter-chip rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer {{ $chipKey === 'all' ? 'bg-slate-900 text-white dark:bg-blue-600' : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                {{ $chipLabel }}
            </button>
        @endforeach
    </div>

    {{-- Priority Table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-700 dark:bg-slate-900 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-700">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Kode Tiket</th>
                        <th class="px-4 py-3">Urgensi &amp; Sinyal</th>
                        <th class="px-4 py-3">Permohonan &amp; Lokasi</th>
                        <th class="px-4 py-3">Unit Tujuan</th>
                        <th class="px-4 py-3">Status &amp; Step</th>
                        <th class="px-4 py-3">SLA Countdown</th>
                        <th class="px-4 py-3 text-right">Inspeksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700/70">
                    @forelse ($queue as $item)
                        @php
                            $sla = \App\Support\UlinPrdService::slaMeta($item);
                            $needsMyAction = ($canonicalRole === 'approver_l1' && $item->status === 'IN_APPROVAL' && (int) $item->approval_step === 1)
                                || (in_array($canonicalRole, ['approver_l2', 'super_admin'], true) && (($item->status === 'IN_APPROVAL' && (int) $item->approval_step === 2) || $item->is_escalated))
                                || ($canonicalRole === 'dispatcher' && $item->status === 'OPEN');
                            $urgBadge = match ($item->urgency_level) {
                                'CRITICAL' => 'bg-rose-600 text-white',
                                'HIGH' => 'bg-amber-500 text-white',
                                'MEDIUM' => 'bg-blue-600 text-white',
                                default => 'bg-slate-200 text-slate-800',
                            };
                        @endphp
                        <tr onclick="window.openUlinDrawer('{{ $item->ticket_code }}')"
                            data-ticket-row
                            data-needs-me="{{ $needsMyAction ? '1' : '0' }}"
                            data-critical="{{ $item->urgency_level === 'CRITICAL' ? '1' : '0' }}"
                            data-near-sla="{{ ($sla['warning'] || $sla['breached']) ? '1' : '0' }}"
                            data-revision="{{ $item->needs_revision ? '1' : '0' }}"
                            data-escalated="{{ $item->is_escalated ? '1' : '0' }}"
                            class="cursor-pointer transition hover:bg-slate-50 dark:hover:bg-slate-800/60">
                            <td class="px-4 py-3 font-mono font-bold tabular-nums text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                {{ $item->ticket_code }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ $urgBadge }}">{{ $item->urgency_level }}</span>
                                    @if ($item->is_escalated)
                                        <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">ESCALATED</span>
                                    @endif
                                    @if ($item->needs_revision)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">REVISI</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $item->title }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $item->requester?->name }} · {{ $item->location }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ $item->assignedUnit?->name }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                                    {{ $item->status }} (L{{ $item->approval_step }})
                                </span>
                            </td>
                            <td class="px-4 py-3 font-semibold tabular-nums whitespace-nowrap {{ $sla['breached'] ? 'text-rose-600' : ($sla['warning'] ? 'text-amber-600' : 'text-emerald-600') }}">
                                {{ $sla['label'] }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button" onclick="event.stopPropagation(); window.openUlinDrawer('{{ $item->ticket_code }}')"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 cursor-pointer">
                                    <i class="fa-solid fa-up-right-from-square"></i> Buka
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada tiket dalam antrean persetujuan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Dispatcher Triage Override Panel --}}
    @if ($selected && in_array($canonicalRole, ['dispatcher', 'approver_l2', 'super_admin'], true))
        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900">
            <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                <i class="fa-solid fa-route text-blue-600"></i> Triase Dispatcher Cepat ({{ $selected->ticket_code }})
            </h2>
            <form method="POST" action="{{ route('panel.persetujuan.triage') }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-4">
                @csrf
                <input type="hidden" name="ticket_code" value="{{ $selected->ticket_code }}">
                <select name="urgency_level" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-800">
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $urg)
                        <option value="{{ $urg }}" @selected($selected->urgency_level === $urg)>{{ $urg }}</option>
                    @endforeach
                </select>
                <select name="assigned_unit_id" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-800">
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected($selected->assigned_unit_id === $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="note" placeholder="Catatan override triase..." class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-600 dark:bg-slate-800">
                <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-blue-600 cursor-pointer">
                    Simpan Triase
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

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            const key = chip.getAttribute('data-filter-chip');
            chips.forEach((c) => {
                c.classList.remove('bg-slate-900', 'text-white', 'dark:bg-blue-600');
                c.classList.add('border', 'border-slate-200', 'bg-slate-50', 'text-slate-700', 'dark:border-slate-700', 'dark:bg-slate-800', 'dark:text-slate-300');
            });
            chip.classList.add('bg-slate-900', 'text-white', 'dark:bg-blue-600');
            chip.classList.remove('border', 'border-slate-200', 'bg-slate-50', 'text-slate-700', 'dark:border-slate-700', 'dark:bg-slate-800', 'dark:text-slate-300');

            rows.forEach((row) => {
                if (key === 'all') { row.classList.remove('hidden'); return; }
                const match = (key === 'needs_me' && row.dataset.needsMe === '1')
                    || (key === 'critical' && row.dataset.critical === '1')
                    || (key === 'near_sla' && row.dataset.nearSla === '1')
                    || (key === 'revision' && row.dataset.revision === '1')
                    || (key === 'escalated' && row.dataset.escalated === '1');
                row.classList.toggle('hidden', !match);
            });
        });
    });

    document.addEventListener('ulin:ticket-updated', () => window.location.reload());
});
</script>
@endpush
@endsection
