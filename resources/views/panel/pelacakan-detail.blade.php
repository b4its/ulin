@extends('layouts.panel')

@section('title', "Pemantauan {$ticket->ticket_code}")
@section('header_kicker', 'PEMANTAUAN LANGSUNG PEMOHON')
@section('header_title', "{$ticket->ticket_code} — {$ticket->title}")
@section('header_subtitle', ($ticket->incident?->title ?? 'Insiden') . ' · ' . ($ticket->serviceCategory?->name ?? 'Layanan'))

@section('content')
@php
    $steps = [
        ['key' => 'OPEN', 'label' => '1. Diajukan', 'icon' => 'fa-paper-plane'],
        ['key' => 'IN_APPROVAL', 'label' => '2. Persetujuan', 'icon' => 'fa-stamp'],
        ['key' => 'QUEUED', 'label' => '3. Antrean Unit', 'icon' => 'fa-layer-group'],
        ['key' => 'IN_PROGRESS', 'label' => '4. Dikerjakan', 'icon' => 'fa-person-digging'],
        ['key' => 'VERIFICATION', 'label' => '5. Konfirmasi Hasil', 'icon' => 'fa-file-shield'],
        ['key' => 'CLOSED', 'label' => '6. Selesai', 'icon' => 'fa-circle-check'],
    ];
    $order = ['OPEN' => 0, 'IN_APPROVAL' => 1, 'QUEUED' => 2, 'IN_PROGRESS' => 3, 'VERIFICATION' => 4, 'CLOSED' => 5, 'REJECTED' => 1];
    $currentIdx = $order[$ticket->status] ?? 0;
@endphp

<div class="space-y-6">
    {{-- Interactive 6-Stage Stepper --}}
    <div class="rounded-xl border border-ulin-border bg-ulin-card p-4 shadow-xs ">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($steps as $idx => $st)
                @php
                    $done = $idx < $currentIdx || $ticket->status === 'CLOSED';
                    $active = $idx === $currentIdx && $ticket->status !== 'CLOSED';
                @endphp
                <button type="button"
                        data-step-filter="{{ $st['key'] }}"
                        class="stepper-btn flex items-center gap-2 rounded-lg border px-3 py-2 text-left text-xs font-semibold transition cursor-pointer {{ $active ? 'border-blue-600 bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : ($done ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-ulin-border bg-ulin-cream/80 text-ulin-muted ') }}">
                    <i class="fa-solid {{ $st['icon'] }}"></i>
                    <span class="truncate">{{ $st['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Left: Active PIC Card + Details + Proof Lightbox + Confirm/Reopen --}}
        <div class="xl:col-span-7 space-y-5">
            {{-- Active PIC & SLA Card --}}
            <div class="grid grid-cols-1 gap-3 rounded-xl border border-ulin-border bg-ulin-card p-5 shadow-xs  sm:grid-cols-3 text-xs">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Penanggung Jawab Aktif</p>
                    <p class="mt-1 font-bold text-ulin-espresso ">
                        @if ($ticket->assignedExecutor)
                            {{ $ticket->assignedExecutor->name }} (Petugas Lapangan)
                        @elseif ($ticket->status === 'IN_APPROVAL')
                            Persetujuan Tahap {{ $ticket->approval_step }} · {{ $ticket->assignedUnit?->name }}
                        @else
                            {{ $ticket->assignedUnit?->name }}
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Urgensi &amp; Status</p>
                    <p class="mt-1 font-bold text-ulin-espresso ">{{ \App\Support\UlinPrdService::humanUrgency($ticket->urgency_level) }} · {{ \App\Support\UlinPrdService::humanStatus($ticket->status, (int) $ticket->approval_step, (bool) $ticket->needs_revision) }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Sisa Waktu Penanganan</p>
                    <p class="mt-1 font-bold tabular-nums {{ $sla['breached'] ? 'text-rose-600' : ($sla['warning'] ? 'text-amber-600' : 'text-emerald-600') }}">
                        {{ $sla['label'] }}
                    </p>
                </div>
            </div>

            <div class="rounded-xl border border-ulin-border bg-ulin-card p-5 shadow-xs  space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ulin-muted">Rincian Permohonan</h2>
                <p class="text-sm text-ulin-espresso ">{{ $ticket->description }}</p>
                <p class="text-xs text-ulin-muted">
                    <i class="fa-solid fa-location-dot mr-1 text-ulin-amber"></i>{{ $ticket->location }}
                    @if ($ticket->lat && $ticket->lng)
                        <span class="ml-2 inline-flex items-center rounded-md bg-ulin-cream px-2 py-0.5 font-mono text-[11px] tabular-nums text-ulin-espresso border border-ulin-border">
                            Koordinat: {{ number_format((float) $ticket->lat, 6) }}, {{ number_format((float) $ticket->lng, 6) }}
                        </span>
                    @endif
                </p>
                @if ($ticket->supporting_attachment)
                    @php
                        $attPath = $ticket->supporting_attachment === 'uploads/evidences/sample-hepa-lab.pdf'
                            ? 'samples/sample-hepa-lab.pdf'
                            : $ticket->supporting_attachment;
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2 text-xs ">
                        <span class="font-semibold text-ulin-espresso ">
                            <i class="fa-solid fa-paperclip mr-1 text-blue-600"></i>
                            Lampiran Pendukung: {{ basename($attPath) }}
                        </span>
                        <button type="button"
                                onclick="window.openUlinDocPreview('{{ asset($attPath) }}', '{{ basename($attPath) }}')"
                                class="rounded-lg bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-slate-700 dark:bg-blue-600 cursor-pointer">
                            <i class="fa-solid fa-eye mr-1"></i> Pratinjau Dokumen
                        </button>
                    </div>
                @endif

                @if ($ticket->needs_revision && (int) $ticket->requester_id === (int) $user['id'])
                    <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                        <p class="font-bold">Revisi Diminta (Step L{{ $ticket->approval_step }}): {{ $ticket->revision_note }}</p>
                        <a href="{{ route('panel.pengajuan', ['edit' => $ticket->ticket_code]) }}" class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3 py-1.5 font-semibold text-white hover:bg-amber-700">
                            <i class="fa-solid fa-pen-to-square"></i> Perbaiki &amp; Kirim Ulang
                        </a>
                    </div>
                @endif
            </div>

            {{-- Proof Preview & Lightbox + Direct Confirm/Reopen --}}
            <div class="rounded-xl border border-ulin-border bg-ulin-card p-5 shadow-xs  space-y-4">
                <h2 class="flex items-center gap-2 text-sm font-bold text-ulin-espresso ">
                    <i class="fa-solid fa-file-shield text-emerald-600"></i> Bukti Penyelesaian ({{ $ticket->evidences->count() }})
                </h2>

                @forelse ($ticket->evidences as $ev)
                    @php
                        $evPath = $ev->file_path === 'uploads/evidences/sample-hepa-lab.pdf'
                            ? 'samples/sample-hepa-lab.pdf'
                            : $ev->file_path;
                    @endphp
                    <div class="flex flex-col gap-2 rounded-lg border border-ulin-border bg-ulin-cream/80 p-3.5  sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-1 text-xs">
                            <p class="font-bold text-ulin-espresso ">{{ basename($evPath) }}</p>
                            <p class="text-ulin-muted ">{{ $ev->notes }}</p>
                            <p class="text-[11px] text-ulin-muted">{{ $ev->uploader?->name }} · {{ $ev->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <button type="button" onclick="window.openUlinDocPreview('{{ asset($evPath) }}', '{{ basename($evPath) }}')"
                                class="shrink-0 rounded-lg bg-ulin-amber px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-blue-600 cursor-pointer">
                            <i class="fa-solid fa-eye mr-1"></i> Pratinjau Dokumen
                        </button>
                    </div>
                @empty
                    <p class="text-xs text-ulin-muted">Belum ada bukti penyelesaian yang diunggah.</p>
                @endforelse

                @if ($ticket->status === 'VERIFICATION' && ((int) $ticket->requester_id === (int) $user['id'] || in_array(\App\Support\UlinAuthService::canonicalRole($user['role_key']), ['approver_l2', 'super_admin'], true)))
                    <form method="POST" action="{{ route('panel.pelacakan.confirm', $ticket->ticket_code) }}" class="space-y-3 border-t border-ulin-border pt-4 ">
                        @csrf
                        <textarea name="note" rows="2" placeholder="Catatan konfirmasi atau alasan wajib jika hasil belum sesuai..."
                                  class="w-full rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2 text-xs text-ulin-espresso "></textarea>
                        <div class="flex flex-col gap-2.5 sm:flex-row">
                            <button type="submit" name="action" value="CONFIRM_CLOSE"
                                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                <i class="fa-solid fa-circle-check"></i> Konfirmasi Selesai
                            </button>
                            <button type="submit" name="action" value="REQUEST_REOPEN"
                                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer">
                                <i class="fa-solid fa-rotate-left"></i> Belum Sesuai
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        {{-- Right: Interactive Chronological Timeline --}}
        <div class="xl:col-span-5">
            <div class="rounded-xl border border-ulin-border bg-ulin-card p-5 shadow-xs  space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-sm font-bold text-ulin-espresso ">
                        <i class="fa-solid fa-timeline text-blue-600"></i> Linimasa Riwayat
                    </h2>
                    <button type="button" id="reset-step-filter" class="hidden text-[11px] font-semibold text-blue-600 hover:underline cursor-pointer">Tampilkan Semua</button>
                </div>

                {{-- Skeleton Loader when switching stage / loading timeline --}}
                <div id="timeline-skeleton" class="hidden space-y-3.5 animate-pulse" aria-hidden="true">
                    @for ($i = 0; $i < 3; $i++)
                        <div class="border-l-2 border-ulin-border pl-3.5 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="h-3.5 w-32 rounded bg-ulin-sand/70"></div>
                                <div class="h-3 w-20 rounded bg-ulin-sand/60"></div>
                            </div>
                            <div class="h-4 w-44 rounded bg-ulin-sand/60"></div>
                            <div class="h-3 w-full rounded bg-ulin-sand/50"></div>
                        </div>
                    @endfor
                </div>

                <div id="timeline-stage-notice" class="hidden rounded-lg border border-amber-200 bg-amber-50/80 px-3 py-2 text-[11px] text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    <i class="fa-solid fa-circle-info mr-1"></i>
                    <span id="timeline-stage-notice-text">Menampilkan seluruh linimasa riwayat secara otomatis.</span>
                </div>

                <div class="space-y-3.5" id="timeline-logs-container">
                    @foreach ($ticket->logs as $log)
                        <div data-log-item data-log-status="{{ $log->to_status }}" data-log-from="{{ $log->from_status ?? '' }}" class="border-l-2 border-ulin-border pl-3.5 transition-all">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-ulin-espresso ">{{ \App\Support\UlinPrdService::humanAction($log->action) }}</span>
                                <span class="tabular-nums text-ulin-muted">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                <span class="rounded-md bg-orange-100 px-2 py-0.5 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">{{ $log->from_status ? \App\Support\UlinPrdService::statusLabel($log->from_status) : 'Baru' }}</span>
                                <i class="fa-solid fa-arrow-right text-[10px] text-ulin-muted"></i>
                                <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">{{ \App\Support\UlinPrdService::statusLabel($log->to_status) }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-ulin-espresso ">{{ $log->note }}</p>
                            <p class="text-[10px] text-ulin-muted">Oleh: {{ $log->actor?->name ?? 'Sistem' }}</p>
                        </div>
                    @endforeach
                    <div id="timeline-empty-stage" class="hidden rounded-lg border border-dashed border-ulin-border bg-ulin-cream/60 p-4 text-center text-xs text-ulin-muted space-y-2">
                        <p>Belum ada catatan aktivitas pada permohonan ini.</p>
                        <button type="button" id="timeline-empty-reset" class="inline-flex items-center gap-1.5 rounded-lg bg-ulin-amber px-3 py-1.5 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                            Muat Ulang Riwayat
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Lightbox Modal --}}
<div id="proof-lightbox" class="hidden fixed inset-0 z-[9990] flex items-center justify-center bg-slate-900/80 p-4">
    <div class="relative max-w-3xl w-full rounded-xl bg-ulin-card p-4 ">
        <button type="button" onclick="document.getElementById('proof-lightbox').classList.add('hidden')"
                class="absolute top-3 right-3 h-8 w-8 rounded-lg bg-ulin-sand/70 text-ulin-espresso hover:bg-slate-200 cursor-pointer">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div id="proof-lightbox-body" class="mt-2 flex justify-center"></div>
    </div>
</div>

@push('scripts')
<script>
function openProofLightbox(url, type) {
    const lb = document.getElementById('proof-lightbox');
    const body = document.getElementById('proof-lightbox-body');
    body.innerHTML = type === 'pdf'
        ? `<iframe src="${url}" class="h-[70vh] w-full rounded-lg border"></iframe>`
        : `<img src="${url}" alt="Bukti" class="max-h-[75vh] rounded-lg object-contain">`;
    lb.classList.remove('hidden');
}

document.addEventListener('DOMContentLoaded', () => {
    const resetBtn = document.getElementById('reset-step-filter');
    const emptyNotice = document.getElementById('timeline-empty-stage');
    const emptyReset = document.getElementById('timeline-empty-reset');
    const stageNotice = document.getElementById('timeline-stage-notice');
    const stageNoticeText = document.getElementById('timeline-stage-notice-text');
    const skeletonEl = document.getElementById('timeline-skeleton');
    const containerEl = document.getElementById('timeline-logs-container');
    const stepBtns = document.querySelectorAll('.stepper-btn');
    const apiUrl = @json(route('panel.api.tickets.show', $ticket->ticket_code));
    let activeStage = null;
    let activeRequestId = 0;

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderLogItems(logs) {
        if (!containerEl) return;
        const emptyEl = document.getElementById('timeline-empty-stage');
        containerEl.querySelectorAll('[data-log-item]').forEach((el) => el.remove());

        logs.forEach((l) => {
            const div = document.createElement('div');
            div.setAttribute('data-log-item', '');
            div.setAttribute('data-log-status', l.to_status_raw || '');
            div.setAttribute('data-log-from', l.from_status_raw || '');
            div.className = 'border-l-2 border-ulin-border pl-3.5 transition-all';
            div.innerHTML = `
                <div class="flex items-center justify-between text-[11px]">
                    <span class="font-bold text-ulin-espresso">${escHtml(l.action)}</span>
                    <span class="tabular-nums text-ulin-muted">${escHtml(l.created_at)}</span>
                </div>
                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                    <span class="rounded-md bg-orange-100 px-2 py-0.5 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">${escHtml(l.from_status || 'Baru')}</span>
                    <i class="fa-solid fa-arrow-right text-[10px] text-ulin-muted"></i>
                    <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">${escHtml(l.to_status)}</span>
                </div>
                <p class="mt-0.5 text-xs text-ulin-espresso">${escHtml(l.note)}</p>
                <p class="text-[10px] text-ulin-muted">Oleh: ${escHtml(l.actor || 'Sistem')}</p>
            `;
            if (emptyEl) {
                containerEl.insertBefore(div, emptyEl);
            } else {
                containerEl.appendChild(div);
            }
        });
    }

    function applyStageFilter(stageKey, stageLabel) {
        const logItems = document.querySelectorAll('[data-log-item]');
        if (logItems.length === 0) {
            emptyNotice?.classList.remove('hidden');
            stageNotice?.classList.add('hidden');
            return;
        }
        emptyNotice?.classList.add('hidden');

        if (!stageKey) {
            logItems.forEach((el) => el.classList.remove('hidden'));
            stageNotice?.classList.add('hidden');
            resetBtn?.classList.add('hidden');
            return;
        }

        let visible = 0;
        logItems.forEach((el) => {
            const match = el.dataset.logStatus === stageKey || el.dataset.logFrom === stageKey;
            el.classList.toggle('hidden', !match);
            if (match) visible++;
        });

        if (visible === 0) {
            logItems.forEach((el) => el.classList.remove('hidden'));
            if (stageNoticeText) {
                stageNoticeText.textContent = `Tahap "${stageLabel}" belum memiliki catatan khusus — menampilkan seluruh linimasa riwayat secara otomatis.`;
            }
            stageNotice?.classList.remove('hidden');
            resetBtn?.classList.remove('hidden');
        } else {
            stageNotice?.classList.add('hidden');
            resetBtn?.classList.remove('hidden');
        }
    }

    async function loadAndFilterTimeline(stageKey, stageLabel) {
        const reqId = ++activeRequestId;
        skeletonEl?.classList.remove('hidden');
        containerEl?.classList.add('hidden');
        stageNotice?.classList.add('hidden');

        try {
            const res = await fetch(apiUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (res.ok) {
                const payload = await res.json();
                if (reqId !== activeRequestId) return;
                if (payload?.ticket?.logs) {
                    renderLogItems(payload.ticket.logs);
                }
            }
        } catch (e) {
            // Fallback ke data DOM yang sudah tersedia jika jaringan bermasalah
        }

        if (reqId !== activeRequestId) return;
        applyStageFilter(stageKey, stageLabel);
        skeletonEl?.classList.add('hidden');
        containerEl?.classList.remove('hidden');
    }

    function showAllLogs() {
        activeStage = null;
        stepBtns.forEach((b) => b.classList.remove('ring-2', 'ring-ulin-amber'));
        loadAndFilterTimeline(null, '');
    }

    stepBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const st = btn.getAttribute('data-step-filter');
            const label = btn.textContent?.trim() || st;
            if (activeStage === st) {
                showAllLogs();
                return;
            }
            activeStage = st;
            stepBtns.forEach((b) => b.classList.remove('ring-2', 'ring-ulin-amber'));
            btn.classList.add('ring-2', 'ring-ulin-amber');
            loadAndFilterTimeline(st, label);
        });
    });

    resetBtn?.addEventListener('click', showAllLogs);
    emptyReset?.addEventListener('click', showAllLogs);
});
</script>
@endpush
@endsection
