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
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-700 dark:bg-slate-900">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($steps as $idx => $st)
                @php
                    $done = $idx < $currentIdx || $ticket->status === 'CLOSED';
                    $active = $idx === $currentIdx && $ticket->status !== 'CLOSED';
                @endphp
                <button type="button"
                        data-step-filter="{{ $st['key'] }}"
                        class="stepper-btn flex items-center gap-2 rounded-lg border px-3 py-2 text-left text-xs font-semibold transition cursor-pointer {{ $active ? 'border-blue-600 bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' : ($done ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300' : 'border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800') }}">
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
            <div class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-700 dark:bg-slate-900 sm:grid-cols-3 text-xs">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Penanggung Jawab Aktif</p>
                    <p class="mt-1 font-bold text-slate-900 dark:text-slate-100">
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
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Urgensi &amp; Status</p>
                    <p class="mt-1 font-bold text-slate-900 dark:text-slate-100">{{ \App\Support\UlinPrdService::humanUrgency($ticket->urgency_level) }} · {{ \App\Support\UlinPrdService::humanStatus($ticket->status, (int) $ticket->approval_step, (bool) $ticket->needs_revision) }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Sisa Waktu Penanganan</p>
                    <p class="mt-1 font-bold tabular-nums {{ $sla['breached'] ? 'text-rose-600' : ($sla['warning'] ? 'text-amber-600' : 'text-emerald-600') }}">
                        {{ $sla['label'] }}
                    </p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-700 dark:bg-slate-900 space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Rincian Permohonan</h2>
                <p class="text-sm text-slate-800 dark:text-slate-200">{{ $ticket->description }}</p>
                <p class="text-xs text-slate-500"><i class="fa-solid fa-location-dot mr-1"></i>{{ $ticket->location }}</p>
                @if ($ticket->supporting_attachment)
                    @php
                        $attPath = $ticket->supporting_attachment === 'uploads/evidences/sample-hepa-lab.pdf'
                            ? 'samples/sample-hepa-lab.pdf'
                            : $ticket->supporting_attachment;
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800/60">
                        <span class="font-semibold text-slate-700 dark:text-slate-200">
                            <i class="fa-solid fa-paperclip mr-1 text-blue-600"></i>
                            Lampiran Pendukung: {{ basename($attPath) }}
                        </span>
                        <button type="button"
                                onclick="window.openUlinDocPreview('{{ asset($attPath) }}', '{{ basename($attPath) }}')"
                                class="rounded-lg bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-slate-700 dark:bg-blue-600 cursor-pointer">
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
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-700 dark:bg-slate-900 space-y-4">
                <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-100">
                    <i class="fa-solid fa-file-shield text-emerald-600"></i> Bukti Penyelesaian ({{ $ticket->evidences->count() }})
                </h2>

                @forelse ($ticket->evidences as $ev)
                    @php
                        $evPath = $ev->file_path === 'uploads/evidences/sample-hepa-lab.pdf'
                            ? 'samples/sample-hepa-lab.pdf'
                            : $ev->file_path;
                    @endphp
                    <div class="flex flex-col gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-800/60 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-1 text-xs">
                            <p class="font-bold text-slate-900 dark:text-slate-100">{{ basename($evPath) }}</p>
                            <p class="text-slate-600 dark:text-slate-300">{{ $ev->notes }}</p>
                            <p class="text-[11px] text-slate-500">{{ $ev->uploader?->name }} · {{ $ev->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <button type="button" onclick="window.openUlinDocPreview('{{ asset($evPath) }}', '{{ basename($evPath) }}')"
                                class="shrink-0 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-blue-600 cursor-pointer">
                            <i class="fa-solid fa-eye mr-1"></i> Pratinjau Dokumen
                        </button>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada bukti penyelesaian yang diunggah.</p>
                @endforelse

                @if ($ticket->status === 'VERIFICATION' && ((int) $ticket->requester_id === (int) $user['id'] || in_array(\App\Support\UlinAuthService::canonicalRole($user['role_key']), ['approver_l2', 'super_admin'], true)))
                    <form method="POST" action="{{ route('panel.pelacakan.confirm', $ticket->ticket_code) }}" class="space-y-3 border-t border-slate-200 pt-4 dark:border-slate-700">
                        @csrf
                        <textarea name="note" rows="2" placeholder="Catatan konfirmasi atau alasan wajib jika hasil belum sesuai..."
                                  class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"></textarea>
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
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-700 dark:bg-slate-900 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-slate-100">
                        <i class="fa-solid fa-timeline text-blue-600"></i> Linimasa Riwayat
                    </h2>
                    <button type="button" id="reset-step-filter" class="hidden text-[11px] font-semibold text-blue-600 hover:underline cursor-pointer">Tampilkan Semua</button>
                </div>

                <div class="space-y-3.5">
                    @foreach ($ticket->logs as $log)
                        <div data-log-item data-log-status="{{ $log->to_status }}" class="border-l-2 border-slate-300 pl-3.5 dark:border-slate-600">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-slate-900 dark:text-slate-100">{{ \App\Support\UlinPrdService::humanAction($log->action) }}</span>
                                <span class="tabular-nums text-slate-500">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                <span class="rounded-md bg-orange-100 px-2 py-0.5 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">{{ $log->from_status ? \App\Support\UlinPrdService::statusLabel($log->from_status) : 'Baru' }}</span>
                                <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                                <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">{{ \App\Support\UlinPrdService::statusLabel($log->to_status) }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-700 dark:text-slate-300">{{ $log->note }}</p>
                            <p class="text-[10px] text-slate-500">Oleh: {{ $log->actor?->name ?? 'Sistem' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Lightbox Modal --}}
<div id="proof-lightbox" class="hidden fixed inset-0 z-[9990] flex items-center justify-center bg-slate-900/80 p-4">
    <div class="relative max-w-3xl w-full rounded-xl bg-white p-4 dark:bg-slate-900">
        <button type="button" onclick="document.getElementById('proof-lightbox').classList.add('hidden')"
                class="absolute top-3 right-3 h-8 w-8 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">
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
    const logItems = document.querySelectorAll('[data-log-item]');
    document.querySelectorAll('.stepper-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const st = btn.getAttribute('data-step-filter');
            logItems.forEach((el) => el.classList.toggle('hidden', el.dataset.logStatus !== st));
            resetBtn?.classList.remove('hidden');
        });
    });
    resetBtn?.addEventListener('click', () => {
        logItems.forEach((el) => el.classList.remove('hidden'));
        resetBtn.classList.add('hidden');
    });
});
</script>
@endpush
@endsection
