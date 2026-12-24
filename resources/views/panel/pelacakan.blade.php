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
            <input type="text" name="q" value="{{ $query }}" placeholder="Cari kode ULIN-2026... atau judul"
                   class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso sm:w-64">
            <button type="submit" class="rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> Cari
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" data-ulin-list="pelacakan-grid" data-per-page="4">
        @forelse ($tickets as $t)
            @php $sla = \App\Support\UlinPrdService::slaMeta($t); @endphp
            <div data-ulin-item class="flex flex-col justify-between rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm transition hover:border-ulin-amber dark:border-white/10 dark:bg-ulin-sand/60 space-y-3">
                <a href="{{ route('panel.pelacakan.detail', $t->ticket_code) }}" class="block">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-bold tabular-nums text-ulin-amber">{{ $t->ticket_code }}</span>
                        <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($t->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($t->urgency_level) }}</span>
                    </div>
                    <h3 class="mt-2 text-sm font-bold text-ulin-espresso dark:text-ulin-espresso">{{ $t->title }}</h3>
                    <p class="mt-1 text-xs text-ulin-muted dark:text-ulin-espresso/70">{{ $t->assignedUnit?->name }} · {{ $t->location }}</p>
                </a>

                <div class="flex items-center justify-between border-t border-ulin-border/60 pt-3 text-[11px] dark:border-white/10">
                    <span class="rounded-md px-2 py-0.5 font-semibold {{ \App\Support\UlinPrdService::statusBadgeClass($t->status, (bool) $t->needs_revision) }}">{{ \App\Support\UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision) }}</span>
                    <span class="font-semibold {{ $sla['breached'] ? 'text-rose-600' : ($sla['warning'] ? 'text-amber-600' : 'text-emerald-600') }}">
                        {{ $sla['label'] }}
                    </span>
                </div>

                @if ($isPimpinan ?? \App\Support\UlinAuthService::isAdmin())
                    <details class="border-t border-ulin-border/50 pt-2 text-xs">
                        <summary class="cursor-pointer font-semibold text-ulin-amber hover:underline">Kelola (Pimpinan)</summary>
                        <form method="POST" action="{{ route('panel.pelacakan.update', $t->ticket_code) }}" class="mt-2 space-y-2">
                            @csrf
                            @method('PUT')
                            <input type="text" name="title" value="{{ $t->title }}" required class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs text-ulin-espresso">
                            <input type="text" name="location" value="{{ $t->location }}" required class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs text-ulin-espresso">
                            <select name="urgency_level" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs text-ulin-espresso">
                                @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $urg)
                                    <option value="{{ $urg }}" @selected($t->urgency_level === $urg)>{{ \App\Support\UlinPrdService::humanUrgency($urg) }}</option>
                                @endforeach
                            </select>
                            <div class="flex items-center gap-2">
                                <button type="submit" class="rounded-lg bg-ulin-amber px-3 py-1 text-[11px] font-semibold text-white cursor-pointer">Simpan</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('panel.pelacakan.destroy', $t->ticket_code) }}" class="mt-1.5" onsubmit="return confirm('Hapus tiket {{ $t->ticket_code }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-300 dark:border-rose-500/40 px-3 py-1 text-[11px] font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 cursor-pointer">Hapus Tiket</button>
                        </form>
                    </details>
                @endif
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-ulin-border bg-ulin-card p-8 text-center text-sm text-ulin-muted dark:border-white/10 dark:bg-ulin-sand/60">
                Tidak ditemukan tiket yang sesuai dengan filter pencarian.
            </div>
        @endforelse
    </div>
</div>
@endsection
