@extends('layouts.panel')

@section('title', 'Audit Trail · ULin')
@section('header_kicker', $query !== '' ? 'ULIN / AUDIT TRAIL · ' . strtoupper($query) : 'ULIN / AUDIT TRAIL')
@section('header_title', $query !== '' ? 'Audit Trail · ' . strtoupper($query) : 'Audit Trail Sistem')
@section('header_subtitle', 'Riwayat kronologis lengkap setiap pengajuan, persetujuan, dan bukti penyelesaian.')

@section('content')
    <div class="rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-7 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('panel.audit-trail', array_filter(['q' => $query])) }}"
                   class="px-3.5 py-2 rounded-full text-xs font-semibold transition-colors {{ $filter === '' ? 'bg-ulin-espresso text-ulin-cream' : 'border border-ulin-border bg-ulin-cream text-ulin-espresso hover:bg-ulin-sand' }}">
                    Semua ({{ count($logs) }})
                </a>
                <a href="{{ route('panel.audit-trail', array_filter(['q' => $query, 'filter' => 'keputusan_bukti'])) }}"
                   class="px-3.5 py-2 rounded-full text-xs font-semibold transition-colors {{ $filter === 'keputusan_bukti' ? 'bg-ulin-espresso text-ulin-cream' : 'border border-ulin-border bg-ulin-cream text-ulin-espresso hover:bg-ulin-sand' }}">
                    Keputusan &amp; Bukti
                </a>
                @if ($query !== '')
                    <a href="{{ route('panel.audit-trail') }}"
                       class="px-3.5 py-2 rounded-full border border-ulin-border bg-ulin-cream text-xs font-medium text-ulin-muted hover:text-ulin-espresso">
                        Hapus Filter ({{ strtoupper($query) }})
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('panel.audit-trail') }}" class="flex items-center gap-2">
                @if ($filter !== '')
                    <input type="hidden" name="filter" value="{{ $filter }}">
                @endif
                <input
                    type="text"
                    name="q"
                    value="{{ $query }}"
                    placeholder="Cari kode atau petugas..."
                    class="rounded-full border border-ulin-border bg-ulin-cream px-4 py-2 text-xs text-ulin-espresso placeholder:text-ulin-muted/60 focus:outline-none focus:ring-2 focus:ring-ulin-amber"
                >
                <button type="submit" class="px-4 py-2 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer">
                    Cari
                </button>
            </form>
        </div>

        {{-- Mobile Cards (320px - 639px) --}}
        <div class="sm:hidden space-y-3" data-ulin-list="audit-mobile" data-per-page="4">
            @forelse ($logs as $row)
                <div data-ulin-item class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <a href="{{ route('panel.pelacakan.detail', $row['reference']) }}" class="font-mono font-bold tabular-nums text-ulin-amber hover:underline">
                            {{ $row['reference'] }}
                        </a>
                        <span class="text-ulin-muted tabular-nums">{{ $row['date'] }} · {{ $row['clock'] }}</span>
                    </div>
                    <p class="text-sm font-bold text-ulin-espresso">{{ $row['activity'] }}</p>
                    @if (! empty($row['to_label']))
                        <div class="text-[11px] font-semibold flex items-center flex-wrap gap-1.5">
                            <span class="rounded-md bg-orange-100 px-2 py-0.5 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">{{ $row['from_label'] }}</span>
                            <i class="fa-solid fa-arrow-right text-[10px] text-ulin-muted"></i>
                            <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">{{ $row['to_label'] }}</span>
                        </div>
                    @endif
                    <p class="text-xs text-ulin-espresso/85">Petugas: {{ $row['actor'] }}</p>
                    <p class="text-xs text-ulin-muted line-clamp-2">{{ $row['note'] }}</p>
                    <button type="button"
                            data-audit-detail='@json($row)'
                            class="audit-detail-btn mt-1 inline-flex items-center gap-1.5 rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand   cursor-pointer">
                        <i class="fa-solid fa-circle-info text-ulin-amber"></i> Lihat Selengkapnya
                    </button>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-ulin-muted">Tidak ada catatan audit yang sesuai dengan filter saat ini.</p>
            @endforelse
        </div>

        {{-- Desktop Scrollable Table (Date & Time separated + Lihat Selengkapnya) --}}
        <div class="hidden sm:block w-full overflow-x-auto pb-2">
            <table class="min-w-[920px] w-full text-left border-collapse">
                <thead>
                    <tr class="bg-ulin-sand/85 text-[11px] uppercase tracking-wider text-ulin-muted">
                        <th class="py-3 px-4 rounded-l-xl font-semibold whitespace-nowrap">TANGGAL</th>
                        <th class="py-3 px-4 font-semibold whitespace-nowrap">JAM · WIB</th>
                        <th class="py-3 px-4 font-semibold whitespace-nowrap">REFERENSI</th>
                        <th class="py-3 px-4 font-semibold whitespace-nowrap">AKTIVITAS</th>
                        <th class="py-3 px-4 font-semibold whitespace-nowrap">PETUGAS</th>
                        <th class="py-3 px-4 font-semibold">CATATAN</th>
                        <th class="py-3 px-4 rounded-r-xl font-semibold text-right whitespace-nowrap">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ulin-border text-sm text-ulin-espresso" data-ulin-list="audit-desktop" data-per-page="4">
                    @forelse ($logs as $row)
                        <tr data-ulin-item class="hover:bg-ulin-sand/35 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap tabular-nums text-xs font-medium">{{ $row['date'] }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap tabular-nums text-xs font-semibold text-ulin-muted">{{ $row['clock'] }}</td>
                            <td class="py-3.5 px-4 font-mono font-bold tabular-nums whitespace-nowrap">
                                <a href="{{ route('panel.pelacakan.detail', $row['reference']) }}" class="text-ulin-amber hover:underline">
                                    {{ $row['reference'] }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 font-bold whitespace-nowrap w-px">
                                <span class="audit-activity-fit block whitespace-nowrap leading-tight">{{ $row['activity'] }}</span>
                                @if (! empty($row['to_label']))
                                    <div class="mt-1 text-[11px] font-semibold flex items-center gap-1.5 whitespace-nowrap">
                                        <span class="rounded-md bg-orange-100 px-2 py-0.5 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">{{ $row['from_label'] }}</span>
                                        <i class="fa-solid fa-arrow-right text-[10px] text-ulin-muted"></i>
                                        <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">{{ $row['to_label'] }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">{{ $row['actor'] }}</td>
                            <td class="py-3.5 px-4 text-xs text-ulin-muted max-w-xs truncate">{{ $row['note'] }}</td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <button type="button"
                                        data-audit-detail='@json($row)'
                                        class="audit-detail-btn inline-flex items-center gap-1.5 rounded-lg border border-ulin-border bg-ulin-cream px-3 py-1.5 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand transition-colors cursor-pointer">
                                    <i class="fa-solid fa-circle-info text-ulin-amber"></i> Lihat Selengkapnya
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-ulin-muted">
                                Tidak ada catatan audit yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Audit Detail Slide-Over Drawer (Right, matches Inspection Drawer) --}}
    <div id="audit-drawer-backdrop" class="hidden fixed inset-0 z-[9970] bg-slate-900/40 backdrop-blur-[1px] transition-opacity"></div>
    <aside id="audit-detail-modal"
           aria-hidden="true"
           class="fixed inset-y-0 right-0 z-[9975] w-full sm:w-[520px] max-w-full translate-x-full bg-ulin-card  border-l border-ulin-border  shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-ulin-border  bg-ulin-cream/80 ">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Detail Catatan Audit</p>
                <h2 id="audit-modal-activity" class="mt-0.5 truncate text-sm font-bold text-ulin-espresso ">-</h2>
            </div>
            <button type="button" id="audit-modal-close" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-ulin-border bg-ulin-card text-ulin-muted hover:bg-ulin-sand/70  cursor-pointer" aria-label="Tutup panel">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-4 text-xs text-ulin-espresso ">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/80 p-3 ">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Tanggal &amp; Jam</p>
                    <p id="audit-modal-time" class="mt-0.5 font-semibold tabular-nums text-ulin-espresso ">-</p>
                </div>
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/80 p-3 ">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Sumber / Asal</p>
                    <p id="audit-modal-source" class="mt-0.5 font-semibold text-ulin-espresso ">-</p>
                </div>
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/80 p-3 ">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Petugas / Pelaku</p>
                    <p id="audit-modal-actor" class="mt-0.5 font-semibold text-ulin-espresso ">-</p>
                </div>
                <div class="rounded-lg border border-ulin-border bg-ulin-cream/80 p-3 ">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Konteks Insiden</p>
                    <a id="audit-modal-incident-link" href="{{ route('panel.dashboard') }}" class="mt-0.5 inline-flex items-center gap-1.5 font-semibold text-ulin-amber hover:underline">
                        <span id="audit-modal-incident">-</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    </a>
                </div>
            </div>

            <div id="audit-modal-transition-wrap" class="hidden rounded-lg border border-ulin-border p-3.5 ">
                <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted mb-2">Perubahan Status</p>
                <div class="flex flex-wrap items-center gap-2 font-semibold">
                    <span id="audit-modal-from" class="rounded-md bg-orange-100 px-2.5 py-0.5 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300"></span>
                    <i class="fa-solid fa-arrow-right text-[10px] text-ulin-muted"></i>
                    <span id="audit-modal-to" class="rounded-md bg-emerald-100 px-2.5 py-0.5 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300"></span>
                </div>
            </div>

            <div class="rounded-lg border border-ulin-border p-3.5 ">
                <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Keterangan &amp; Catatan Lengkap</p>
                <p id="audit-modal-title" class="mt-1 font-semibold text-ulin-espresso "></p>
                <p id="audit-modal-note" class="mt-1 leading-relaxed text-ulin-espresso "></p>
            </div>

            <div id="audit-modal-reason-wrap" class="hidden rounded-lg border border-amber-300/80 bg-amber-50/75 p-3.5 text-amber-950 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200">
                <p class="text-[10px] font-bold uppercase tracking-wider">Alasan / Keputusan Role Penanggung Jawab</p>
                <p id="audit-modal-reason" class="mt-1 leading-relaxed font-medium"></p>
            </div>

            <div class="pt-1 flex items-center justify-between border-t border-ulin-border ">
                <a id="audit-modal-link" href="#" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ulin-amber hover:underline">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Detail Permohonan
                </a>
                <button type="button" id="audit-modal-done" class="rounded-lg bg-ulin-amber px-4 py-2 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-blue-600 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </aside>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('audit-detail-modal');
        const backdrop = document.getElementById('audit-drawer-backdrop');
        const closeModal = () => {
            modal?.classList.add('translate-x-full');
            modal?.setAttribute('aria-hidden', 'true');
            backdrop?.classList.add('hidden');
        };
        document.getElementById('audit-modal-close')?.addEventListener('click', closeModal);
        document.getElementById('audit-modal-done')?.addEventListener('click', closeModal);
        backdrop?.addEventListener('click', closeModal);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal && !modal.classList.contains('translate-x-full')) closeModal();
        });

        // Auto-fit font size for long single-line Aktivitas text so it never wraps vertically
        document.querySelectorAll('.audit-activity-fit').forEach((el) => {
            const len = (el.textContent || '').trim().length;
            if (len > 36) {
                el.style.fontSize = '11px';
            } else if (len > 26) {
                el.style.fontSize = '12.5px';
            }
        });

        document.querySelectorAll('.audit-detail-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const row = JSON.parse(btn.getAttribute('data-audit-detail') || '{}');
                document.getElementById('audit-modal-activity').textContent = row.activity || '-';
                document.getElementById('audit-modal-time').textContent = `${row.date || '-'} · ${row.clock || '-'}`;
                document.getElementById('audit-modal-source').textContent = row.source || '-';
                document.getElementById('audit-modal-actor').textContent = `${row.actor || '-'} (${row.actor_role || '-'})`;
                document.getElementById('audit-modal-incident').textContent = row.incident_title || '-';
                document.getElementById('audit-modal-incident-link').href = row.incident_id
                    ? `/panel/dashboard?incident_id=${encodeURIComponent(row.incident_id)}`
                    : '{{ route('panel.dashboard') }}';
                document.getElementById('audit-modal-title').textContent = `${row.reference || ''} — ${row.ticket_title || ''}`;
                document.getElementById('audit-modal-note').textContent = row.note || '-';

                const reasonWrap = document.getElementById('audit-modal-reason-wrap');
                const reasonEl = document.getElementById('audit-modal-reason');
                if (row.reason && String(row.reason).trim() !== '') {
                    reasonEl.textContent = row.reason;
                    reasonWrap?.classList.remove('hidden');
                } else {
                    reasonWrap?.classList.add('hidden');
                }

                const detailLink = document.getElementById('audit-modal-link');
                const refCode = String(row.reference || '').trim().toUpperCase();
                if (refCode.startsWith('ULIN-') || refCode.startsWith('RPT-') || refCode.startsWith('REP-')) {
                    detailLink.href = '/panel/pelacakan/' + encodeURIComponent(refCode);
                    detailLink.classList.remove('hidden');
                } else {
                    detailLink.classList.add('hidden');
                }

                const transWrap = document.getElementById('audit-modal-transition-wrap');
                if (row.to_label) {
                    transWrap.classList.remove('hidden');
                    document.getElementById('audit-modal-from').textContent = row.from_label || 'Baru';
                    document.getElementById('audit-modal-to').textContent = row.to_label;
                } else {
                    transWrap.classList.add('hidden');
                }
                modal?.classList.remove('translate-x-full');
                modal?.setAttribute('aria-hidden', 'false');
                backdrop?.classList.remove('hidden');
            });
        });
    });
    </script>
    @endpush
@endsection
