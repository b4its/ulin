@extends('layouts.panel')

@section('title', 'Pelacakan Permohonan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-ulin-gold">Transparansi Layanan</p>
            <h1 class="mt-1 font-display text-2xl text-ulin-ink dark:text-ulin-surface sm:text-3xl">Pelacakan Permohonan</h1>
            <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-surface/70">Pantau status real-time, PIC aktif, target SLA, dan bukti penyelesaian setiap permohonan.</p>
        </div>

        <form method="GET" action="{{ route('panel.pelacakan') }}" class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
            <input type="text" name="q" value="{{ $query }}" placeholder="Cari kode ULIN-2026... atau judul"
                   class="w-full rounded-xl border border-ulin-line bg-white px-3.5 py-2 text-xs text-ulin-ink focus:border-ulin-gold focus:outline-none dark:border-white/15 dark:bg-ulin-ink dark:text-ulin-surface sm:w-64">
            <button type="submit" class="rounded-xl bg-ulin-gold px-4 py-2 text-xs font-semibold text-white hover:bg-ulin-amber">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> Cari
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($tickets as $t)
            @php $sla = \App\Support\UlinPrdService::slaMeta($t); @endphp
            <a href="{{ route('panel.pelacakan.detail', $t->ticket_code) }}"
               class="flex flex-col justify-between rounded-2xl border border-ulin-line bg-white p-5 shadow-sm transition hover:border-ulin-gold dark:border-white/10 dark:bg-ulin-ink/60">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-ulin-gold">{{ $t->ticket_code }}</span>
                        <span class="rounded-full bg-ulin-canvas px-2.5 py-0.5 text-[10px] font-bold text-ulin-ink dark:bg-white/10 dark:text-ulin-surface">{{ $t->urgency_level }}</span>
                    </div>
                    <h3 class="mt-2 text-base font-bold text-ulin-ink dark:text-ulin-surface">{{ $t->title }}</h3>
                    <p class="mt-1 text-xs text-ulin-muted dark:text-ulin-surface/70">{{ $t->assignedUnit?->name }} · {{ $t->location }}</p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-ulin-line/60 pt-3 text-[11px] dark:border-white/10">
                    <span class="font-semibold text-ulin-ink dark:text-ulin-surface">{{ \App\Support\UlinPrdService::statusLabel($t->status) }}</span>
                    <span class="font-semibold {{ $sla['breached'] ? 'text-rose-600' : ($sla['warning'] ? 'text-amber-600' : 'text-emerald-600') }}">
                        {{ $sla['label'] }}
                    </span>
                </div>
            </a>
        @empty
            <div class="col-span-full rounded-2xl border border-ulin-line bg-white p-8 text-center text-sm text-ulin-muted dark:border-white/10 dark:bg-ulin-ink/60">
                Tidak ditemukan tiket yang sesuai dengan filter pencarian.
            </div>
        @endforelse
    </div>
</div>
@endsection
