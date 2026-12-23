@extends('layouts.panel')

@section('title', "Detail Tiket {$ticket->ticket_code}")

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('panel.pelacakan') }}" class="text-xs font-semibold text-ulin-amber hover:underline">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Pelacakan
            </a>
            <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">{{ $ticket->ticket_code }} — {{ $ticket->title }}</h1>
            <p class="mt-1 text-xs text-ulin-muted dark:text-ulin-espresso/70">Insiden: {{ $ticket->incident?->title }} · Kategori: {{ $ticket->serviceCategory?->name }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-ulin-amber/15 px-3 py-1 text-xs font-bold text-ulin-amber">
                {{ \App\Support\UlinPrdService::statusLabel($ticket->status) }}
            </span>
            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $sla['breached'] ? 'bg-rose-100 text-rose-700' : ($sla['warning'] ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') }}">
                {{ $sla['label'] }}
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Left Column: Details, Evidences, Confirm/Reopen --}}
        <div class="xl:col-span-7 space-y-6">
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60 sm:p-6 space-y-4">
                <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                    <div class="rounded-xl bg-ulin-cream/70 p-3 dark:bg-ulin-sand/50">
                        <p class="text-ulin-muted dark:text-ulin-espresso/60">Unit Penanggung Jawab</p>
                        <p class="mt-0.5 font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $ticket->assignedUnit?->name }}</p>
                    </div>
                    <div class="rounded-xl bg-ulin-cream/70 p-3 dark:bg-ulin-sand/50">
                        <p class="text-ulin-muted dark:text-ulin-espresso/60">Pemohon &amp; Lokasi</p>
                        <p class="mt-0.5 font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $ticket->requester?->name }} — {{ $ticket->location }}</p>
                    </div>
                    <div class="rounded-xl bg-ulin-cream/70 p-3 dark:bg-ulin-sand/50">
                        <p class="text-ulin-muted dark:text-ulin-espresso/60">Urgensi &amp; Tenggat SLA</p>
                        <p class="mt-0.5 font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $ticket->urgency_level }} · {{ $ticket->sla_due_at?->format('d M Y H:i') ?? '-' }}</p>
                    </div>
                    <div class="rounded-xl bg-ulin-cream/70 p-3 dark:bg-ulin-sand/50">
                        <p class="text-ulin-muted dark:text-ulin-espresso/60">Pelaksana Lapangan</p>
                        <p class="mt-0.5 font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $ticket->assignedExecutor?->name ?? 'Menunggu Penugasan' }}</p>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-muted dark:text-ulin-espresso/60">Deskripsi Permohonan</h3>
                    <p class="mt-1 text-sm leading-relaxed text-ulin-espresso dark:text-ulin-espresso/85">{{ $ticket->description }}</p>
                </div>

                @if (in_array($ticket->status, ['DRAFT', 'NEEDS_REVISION'], true) && (int) $ticket->requester_id === (int) $user['id'])
                    <a href="{{ route('panel.pengajuan', ['edit' => $ticket->ticket_code]) }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover">
                        <i class="fa-solid fa-pen-to-square"></i> Edit &amp; Kirim Ulang Tiket
                    </a>
                @endif
            </div>

            {{-- Bukti Penyelesaian & Konfirmasi Pemohon --}}
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60 sm:p-6 space-y-4">
                <h2 class="flex items-center gap-2 text-base font-bold text-ulin-espresso dark:text-ulin-espresso">
                    <i class="fa-solid fa-file-shield text-ulin-amber"></i>
                    Bukti Penyelesaian ({{ $ticket->evidences->count() }})
                </h2>

                @forelse ($ticket->evidences as $ev)
                    <div class="rounded-xl border border-ulin-border/70 bg-ulin-cream/60 p-4 dark:border-white/10 dark:bg-ulin-sand/40">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-ulin-espresso dark:text-ulin-espresso">{{ basename($ev->file_path) }}</span>
                            <span class="text-ulin-muted dark:text-ulin-espresso/65">{{ $ev->uploader?->name }} · {{ $ev->created_at?->format('d M Y H:i') }}</span>
                        </div>
                        <p class="mt-1.5 text-sm text-ulin-espresso dark:text-ulin-espresso/85">{{ $ev->notes }}</p>
                        @if (file_exists(public_path($ev->file_path)))
                            <a href="{{ asset($ev->file_path) }}" target="_blank" class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-ulin-amber hover:underline">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Lampiran Bukti
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-ulin-muted dark:text-ulin-espresso/65">Belum ada bukti penyelesaian yang diunggah.</p>
                @endforelse

                @if ($ticket->status === 'RESOLVED' && ((int) $ticket->requester_id === (int) $user['id'] || $user['role_key'] === 'pimpinan'))
                    <form method="POST" action="{{ route('panel.pelacakan.confirm', $ticket->ticket_code) }}" class="space-y-3 border-t border-ulin-border pt-4 dark:border-white/10">
                        @csrf
                        <label class="block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Konfirmasi Hasil Pekerjaan (Wajib isi alasan jika membuka kembali / Reopen)</label>
                        <textarea name="note" rows="2" placeholder="Catatan konfirmasi atau alasan ketidaksesuaian..."
                                  class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso"></textarea>
                        <div class="flex flex-col gap-2.5 sm:flex-row">
                            <button type="submit" name="action" value="CONFIRM_CLOSE"
                                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                <i class="fa-solid fa-circle-check"></i> Konfirmasi Selesai (CLOSED)
                            </button>
                            <button type="submit" name="action" value="REQUEST_REOPEN"
                                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-rose-700">
                                <i class="fa-solid fa-rotate-left"></i> Tolak &amp; Reopen (IN_PROGRESS)
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        {{-- Right Column: Immutable Audit Timeline --}}
        <div class="xl:col-span-5">
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60 sm:p-6">
                <h2 class="flex items-center gap-2 text-base font-bold text-ulin-espresso dark:text-ulin-espresso">
                    <i class="fa-solid fa-timeline text-ulin-amber"></i>
                    Timeline Kronologis (Immutable Audit Log)
                </h2>
                <div class="mt-4 space-y-4">
                    @foreach ($ticket->logs as $log)
                        <div class="relative border-l-2 border-ulin-amber/40 pl-4">
                            <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-ulin-amber"></span>
                            <div class="flex flex-wrap items-center justify-between gap-1 text-[11px] text-ulin-muted dark:text-ulin-espresso/60">
                                <span class="font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $log->action }}</span>
                                <span>{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            <p class="mt-0.5 text-xs font-semibold text-ulin-amber">{{ $log->from_status ?? 'NEW' }} -> {{ $log->to_status }}</p>
                            <p class="mt-1 text-xs text-ulin-espresso dark:text-ulin-espresso/80">{{ $log->note }}</p>
                            <p class="mt-0.5 text-[11px] text-ulin-muted dark:text-ulin-espresso/60">Oleh: {{ $log->actor?->name ?? 'Sistem' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
