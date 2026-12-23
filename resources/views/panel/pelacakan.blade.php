@extends('layouts.panel')

@section('title', 'Pelacakan Permohonan · Ulin')
@section('header_kicker', 'ULIN / PELACAKAN')
@section('header_title', $query !== '' ? 'Hasil pelacakan' : 'Pelacakan Permohonan')
@section('header_subtitle', $query !== '' ? "Lihat hasil pencarian untuk {$query}." : 'Pantau status dan progres permohonan selama siaga kabut asap.')

@section('content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
            <form method="GET" action="{{ route('panel.pelacakan') }}" class="space-y-2">
                <label for="tracking-search" class="block text-xs font-semibold text-ulin-espresso">Cari permohonan</label>
                <div class="flex flex-wrap items-center gap-3">
                    <input id="tracking-search" name="q" type="text" value="{{ $query }}"
                           placeholder="Pencarian demo: UL-0151"
                           class="flex-1 min-w-[220px] rounded-xl border border-ulin-espresso/35 bg-ulin-cream/50 px-4 py-2.5 text-sm text-ulin-espresso placeholder:text-ulin-muted/65 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                    @if ($query !== '')
                        <a href="{{ route('panel.pelacakan') }}"
                           class="px-5 py-2.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
                            Hapus filter
                        </a>
                    @else
                        <a href="{{ route('panel.pelacakan', ['q' => 'UL-0151']) }}"
                           class="px-5 py-2.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
                            Cari UL-0151
                        </a>
                    @endif
                </div>
            </form>

            <div class="space-y-3">
                <p class="text-[11px] uppercase tracking-wider text-ulin-muted font-semibold">
                    HASIL · {{ count($results) }} PERMOHONAN
                </p>

                @forelse ($results as $row)
                    <a href="{{ route('panel.pelacakan.detail', $row['code']) }}"
                       class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl bg-ulin-sand/75 hover:bg-ulin-sand border border-ulin-border p-5 transition-colors group">
                        <div>
                            <p class="text-xs text-ulin-muted">{{ $row['code'] }} · {{ $row['location'] }}</p>
                            <h2 class="font-editorial text-xl sm:text-2xl text-ulin-espresso group-hover:text-ulin-amber transition-colors mt-0.5">{{ $row['title'] }}</h2>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="px-4 py-1.5 rounded-full bg-ulin-gold/55 text-xs font-semibold text-ulin-espresso whitespace-nowrap">
                                {{ $row['status'] }}
                            </span>
                            <span class="text-ulin-espresso text-sm" aria-hidden="true">›</span>
                        </div>
                    </a>
                @empty
                    <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-5 text-sm text-ulin-muted">
                        Tidak ditemukan permohonan yang cocok dengan kata kunci "{{ $query }}".
                    </div>
                @endforelse
            </div>

            <div class="pt-1">
                <a href="{{ route('panel.audit-trail') }}"
                   class="inline-flex px-5 py-2.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
                    Lihat Audit Trail
                </a>
            </div>
        </div>

        {{-- Right Progress Timeline --}}
        <aside class="lg:col-span-4 rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
            <h2 class="font-editorial text-2xl text-ulin-espresso">Progres {{ $selected['code'] }}</h2>

            <ol class="space-y-4">
                @foreach ($selected['progress'] as $step)
                    <li class="flex items-start gap-3">
                        @if ($step['done'])
                            <span class="w-3.5 h-3.5 mt-1 rounded-full bg-ulin-espresso shrink-0"></span>
                        @elseif ($step['active'])
                            <span class="w-3.5 h-3.5 mt-1 rounded-full border-2 border-ulin-amber shrink-0"></span>
                        @else
                            <span class="w-3.5 h-3.5 mt-1 rounded-full border-2 border-ulin-gold shrink-0"></span>
                        @endif
                        <div>
                            <p class="text-xs font-bold text-ulin-espresso">{{ $step['title'] }}</p>
                            <p class="text-xs text-ulin-muted">{{ $step['subtitle'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="pt-4 border-t border-ulin-border space-y-1">
                <p class="text-xs font-bold text-ulin-espresso">Catatan terakhir</p>
                <p class="text-xs text-ulin-muted leading-relaxed">{{ $selected['last_note'] }}</p>
            </div>
        </aside>
    </div>
@endsection
