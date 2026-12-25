@extends('layouts.panel')

@section('title', 'Pelacakan Permohonan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-ulin-amber">Transparansi Layanan</p>
            <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">Pelacakan Permohonan</h1>
            <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-espresso/70">Pantau status langsung, penanggung jawab aktif, target batas waktu layanan, dan bukti penyelesaian setiap permohonan.</p>
        </div>

        <form method="GET" action="{{ route('panel.pelacakan') }}" class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
            <input type="text" name="q" value="{{ $query }}" data-ulin-search="pelacakan-grid" placeholder="Cari kode ULIN / RPT... atau judul"
                   class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso sm:w-64">
            <button type="submit" class="rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> Cari
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" data-ulin-list="pelacakan-grid" data-per-page="6">
        @forelse ($tickets as $t)
            @php
                $sla = \App\Support\UlinPrdService::slaMeta($t);
                $reasonMeta = $ticketReasons[$t->ticket_code] ?? null;
                $toneClass = match ($reasonMeta['tone'] ?? 'info') {
                    'danger' => 'border-rose-300/80 bg-rose-50/80 text-rose-900 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-200',
                    'warning' => 'border-amber-300/80 bg-amber-50/80 text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200',
                    'success' => 'border-emerald-300/80 bg-emerald-50/75 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200',
                    default => 'border-ulin-border bg-ulin-cream/70 text-ulin-espresso',
                };
            @endphp
            <div data-ulin-item class="flex flex-col justify-between rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm transition hover:border-ulin-amber dark:border-white/10 dark:bg-ulin-sand/60 space-y-3">
                <a href="{{ route('panel.pelacakan.detail', $t->ticket_code) }}" class="block space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono text-xs font-bold tabular-nums text-ulin-amber">{{ $t->ticket_code }}</span>
                        <div class="flex flex-wrap items-center gap-1">
                            @include('panel.partials.consideration-badge', [
                                'needsConsideration' => $t->needs_consideration,
                                'aiReviewStatus' => $t->ai_review_status,
                                'aiReviewNote' => $t->ai_review_note,
                                'workflowStatus' => $t->status,
                                'entityType' => 'ticket',
                                'entityCode' => $t->ticket_code,
                            ])
                            <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($t->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($t->urgency_level) }}</span>
                        </div>
                    </div>
                    <h3 class="text-sm font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $t->title }}</h3>
                    <p class="text-xs text-ulin-muted dark:text-ulin-espresso/70">{{ $t->assignedUnit?->name ?? 'Pusat Kendali Posko' }} · {{ $t->location }}</p>
                    @if ($reasonMeta)
                        <div class="rounded-xl border px-3 py-2 text-[11px] leading-relaxed {{ $toneClass }}">
                            <p class="font-bold">{{ $reasonMeta['actor_name'] }} ({{ $reasonMeta['actor_role'] }})</p>
                            <p class="mt-0.5 line-clamp-2" title="{{ $reasonMeta['reason'] }}">{{ $reasonMeta['reason'] }}</p>
                        </div>
                    @endif
                </a>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-ulin-border/60 pt-3 text-[11px] dark:border-white/10">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="rounded-md px-2 py-0.5 font-semibold {{ \App\Support\UlinPrdService::statusBadgeClass($t->status, (bool) $t->needs_revision) }}">{{ \App\Support\UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision) }}</span>
                        <button type="button" data-sari-audit-fetch="ticket:{{ $t->ticket_code }}"
                                class="inline-flex items-center gap-1 rounded-md border border-ulin-border bg-ulin-cream px-2 py-0.5 text-[10px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                            <i class="fa-solid fa-robot text-ulin-amber"></i> Audit Sari
                        </button>
                    </div>
                    <span class="font-semibold {{ $sla['breached'] ? 'text-rose-600' : ($sla['warning'] ? 'text-amber-600' : 'text-emerald-600') }}">
                        {{ $sla['label'] }}
                    </span>
                </div>

                @if ($isPimpinan ?? \App\Support\UlinAuthService::isAdmin())
                    <div class="flex items-center justify-end gap-2 border-t border-ulin-border/50 pt-2.5 text-xs">
                        <button type="button"
                                data-pelacakan-edit
                                data-action="{{ route('panel.pelacakan.update', $t->ticket_code) }}"
                                data-code="{{ $t->ticket_code }}"
                                data-title="{{ $t->title }}"
                                data-location="{{ $t->location }}"
                                data-urgency="{{ $t->urgency_level }}"
                                class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                            <i class="fa-solid fa-pen-to-square text-ulin-amber"></i> Edit
                        </button>
                        <form method="POST" action="{{ route('panel.pelacakan.destroy', $t->ticket_code) }}"
                              data-ulin-confirm-delete="Hapus tiket {{ $t->ticket_code }}? Tindakan ini tidak dapat dibatalkan.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-300 dark:border-rose-500/40 px-2.5 py-1 text-[11px] font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 cursor-pointer">
                                <i class="fa-solid fa-trash-can"></i> Hapus
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            @if (($reports ?? collect())->isEmpty())
                <div class="col-span-full rounded-2xl border border-ulin-border bg-ulin-card p-8 text-center text-sm text-ulin-muted dark:border-white/10 dark:bg-ulin-sand/60">
                    Tidak ditemukan permohonan layanan maupun laporan kejadian yang sesuai dengan filter pencarian.
                </div>
            @endif
        @endforelse
    </div>

    @if (($reports ?? collect())->isNotEmpty())
        <div class="space-y-3 pt-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-ulin-amber">Laporan Kejadian Baru</p>
                    <h2 class="font-editorial text-xl text-ulin-espresso">Pelacakan Laporan Insiden ({{ $reports->count() }})</h2>
                </div>
                <span class="text-xs text-ulin-muted">Menampilkan seluruh status laporan: menunggu verifikasi, valid, butuh info, hingga ditolak.</span>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" data-ulin-list="pelacakan-reports-grid" data-per-page="6">
                @foreach ($reports as $rep)
                    @php
                        $repEnum = \App\Enums\IncidentReportStatus::tryFrom((string) $rep->status);
                        $repReason = $reportReasons[$rep->report_code] ?? null;
                        $repTone = match ($repReason['tone'] ?? 'info') {
                            'danger' => 'border-rose-300/80 bg-rose-50/80 text-rose-900 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-200',
                            'warning' => 'border-amber-300/80 bg-amber-50/80 text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200',
                            'success' => 'border-emerald-300/80 bg-emerald-50/75 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200',
                            default => 'border-ulin-border bg-ulin-cream/70 text-ulin-espresso',
                        };
                    @endphp
                    <div data-ulin-item class="flex flex-col justify-between rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm transition hover:border-ulin-amber dark:border-white/10 dark:bg-ulin-sand/60 space-y-3">
                        <a href="{{ route('panel.pelacakan.detail', $rep->report_code) }}" class="block space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold tabular-nums text-ulin-amber">{{ $rep->report_code }}</span>
                                <div class="flex flex-wrap items-center gap-1">
                                    @include('panel.partials.consideration-badge', [
                                        'needsConsideration' => $rep->needs_consideration,
                                        'aiReviewStatus' => $rep->ai_review_status,
                                        'aiReviewNote' => $rep->ai_review_note,
                                        'workflowStatus' => $rep->status,
                                        'entityType' => 'report',
                                        'entityCode' => $rep->report_code,
                                    ])
                                    <span class="rounded px-2 py-0.5 text-[10px] font-bold bg-ulin-sand text-ulin-espresso">{{ $rep->incident_type }}</span>
                                </div>
                            </div>
                            <h3 class="text-sm font-bold text-ulin-espresso">{{ $rep->title }}</h3>
                            <p class="text-xs text-ulin-muted">{{ $rep->affected_location }}</p>
                            @if ($repReason)
                                <div class="rounded-xl border px-3 py-2 text-[11px] leading-relaxed {{ $repTone }}">
                                    <p class="font-bold">{{ $repReason['actor_name'] }} ({{ $repReason['actor_role'] }})</p>
                                    <p class="mt-0.5 line-clamp-2" title="{{ $repReason['reason'] }}">{{ $repReason['reason'] }}</p>
                                </div>
                            @endif
                        </a>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-ulin-border/60 pt-3 text-[11px] dark:border-white/10">
                            <span class="rounded-md px-2 py-0.5 font-semibold {{ $repEnum ? $repEnum->badgeClass() : 'bg-ulin-sand text-ulin-espresso' }}">
                                {{ $repEnum ? $repEnum->label() : $rep->status }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                <button type="button" data-sari-audit-fetch="report:{{ $rep->report_code }}"
                                        class="inline-flex items-center gap-1 rounded-md border border-ulin-border bg-ulin-cream px-2 py-0.5 text-[10px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                    <i class="fa-solid fa-robot text-ulin-amber"></i> Audit Sari
                                </button>
                                <a href="{{ route('panel.pelacakan.detail', $rep->report_code) }}"
                                   class="inline-flex items-center gap-1 rounded-md bg-ulin-amber px-2.5 py-0.5 text-[10px] font-semibold text-white hover:bg-ulin-amber-hover">
                                    Detail <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

@if ($isPimpinan ?? \App\Support\UlinAuthService::isAdmin())
    <div id="pelacakan-edit-backdrop" class="hidden fixed inset-0 z-[9995] bg-black/50 backdrop-blur-[1px]"></div>
    <aside id="pelacakan-edit-drawer" role="dialog" aria-modal="true" aria-labelledby="pelacakan-edit-title"
           class="fixed inset-y-0 right-0 z-[9996] w-full max-w-md translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between shrink-0">
            <div>
                <p class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Kelola Tiket</p>
                <h3 id="pelacakan-edit-title" class="font-editorial text-xl">Edit Permohonan</h3>
            </div>
            <button type="button" id="pelacakan-edit-close" class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="Tutup panel edit tiket">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="pelacakan-edit-form" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            @method('PUT')
            <div class="space-y-1">
                <label class="block font-semibold text-ulin-espresso">Judul Permohonan</label>
                <input id="pelacakan-edit-title-input" type="text" name="title" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
            </div>
            <div class="space-y-1">
                <label class="block font-semibold text-ulin-espresso">Lokasi</label>
                <input id="pelacakan-edit-location-input" type="text" name="location" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
            </div>
            <div class="space-y-1">
                <label class="block font-semibold text-ulin-espresso">Tingkat Urgensi</label>
                <select id="pelacakan-edit-urgency-input" name="urgency_level" class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
                    @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $urg)
                        <option value="{{ $urg }}">{{ \App\Support\UlinPrdService::humanUrgency($urg) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pt-3 flex items-center justify-end gap-3 border-t border-ulin-border/60">
                <button type="button" id="pelacakan-edit-cancel" class="px-4 py-2 rounded-full border border-ulin-border text-xs font-semibold text-ulin-espresso cursor-pointer">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </aside>
@endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const drawer = document.getElementById('pelacakan-edit-drawer');
        const backdrop = document.getElementById('pelacakan-edit-backdrop');
        const form = document.getElementById('pelacakan-edit-form');
        const titleHeading = document.getElementById('pelacakan-edit-title');
        const titleInput = document.getElementById('pelacakan-edit-title-input');
        const locInput = document.getElementById('pelacakan-edit-location-input');
        const urgInput = document.getElementById('pelacakan-edit-urgency-input');

        const closeDrawer = () => {
            backdrop?.classList.add('hidden');
            drawer?.classList.add('translate-x-full');
        };

        document.querySelectorAll('[data-pelacakan-edit]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!form || !drawer) return;
                form.setAttribute('action', btn.getAttribute('data-action') || '');
                if (titleHeading) titleHeading.textContent = `Edit ${btn.getAttribute('data-code') || 'Tiket'}`;
                if (titleInput) titleInput.value = btn.getAttribute('data-title') || '';
                if (locInput) locInput.value = btn.getAttribute('data-location') || '';
                if (urgInput) {
                    urgInput.value = btn.getAttribute('data-urgency') || 'MEDIUM';
                    urgInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
                backdrop?.classList.remove('hidden');
                drawer.classList.remove('translate-x-full');
            });
        });

        document.getElementById('pelacakan-edit-close')?.addEventListener('click', closeDrawer);
        document.getElementById('pelacakan-edit-cancel')?.addEventListener('click', closeDrawer);
        backdrop?.addEventListener('click', closeDrawer);
    });
</script>
@endpush
