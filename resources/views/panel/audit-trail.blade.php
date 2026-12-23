@extends('layouts.panel')

@section('title', 'Audit Trail · Ulin')
@section('header_kicker', 'ULIN / AUDIT TRAIL')
@section('header_title', $filter === 'keputusan_bukti' ? 'Audit Trail · UL-0151' : 'Audit Trail')
@section('header_subtitle', $filter === 'keputusan_bukti' ? 'Filter aktif: keputusan dan bukti pemenuhan.' : 'Telusuri perubahan status, petugas, dan catatan keputusan.')

@section('content')
    {{-- Search & Filter Bar --}}
    <div class="rounded-2xl bg-ulin-card border border-ulin-border p-5 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('panel.audit-trail') }}" class="flex flex-wrap items-end gap-3 flex-1">
            <div class="flex-1 min-w-[220px] max-w-md space-y-1.5">
                <label for="audit-search" class="block text-xs font-semibold text-ulin-espresso">Cari riwayat</label>
                <input id="audit-search" name="q" type="text" value="{{ $query }}"
                       placeholder="Pencarian riwayat demo: UL-0151"
                       class="w-full rounded-xl border border-ulin-espresso/35 bg-ulin-cream/50 px-4 py-2.5 text-sm text-ulin-espresso placeholder:text-ulin-muted/65 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>

            @if ($filter === 'keputusan_bukti' || $query !== '')
                <a href="{{ route('panel.audit-trail') }}"
                   class="px-5 py-2.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
                    Hapus filter
                </a>
            @else
                <a href="{{ route('panel.audit-trail', ['filter' => 'keputusan_bukti']) }}"
                   class="px-5 py-2.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
                    Filter keputusan &amp; bukti
                </a>
            @endif
        </form>

        <a href="{{ route('panel.pelacakan.detail', 'UL-0151') }}"
           class="px-5 py-2.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
            Detail UL-0151
        </a>
    </div>

    {{-- Audit Table --}}
    <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-4">
        <div>
            <h2 class="font-editorial text-2xl text-ulin-espresso">Riwayat perubahan · 15 Desember 2026</h2>
            @if ($filter === 'keputusan_bukti')
                <p class="text-xs text-ulin-muted mt-1">Menampilkan riwayat keputusan pimpinan dan bukti pemenuhan yang tercatat.</p>
            @endif
        </div>

        {{-- Mobile Cards (320px - 639px) --}}
        <div class="sm:hidden space-y-3">
            @forelse ($logs as $row)
                <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <a href="{{ route('panel.pelacakan.detail', $row['reference']) }}" class="font-bold text-ulin-amber hover:underline">
                            {{ $row['reference'] }}
                        </a>
                        <span class="text-ulin-muted">{{ $row['time'] }} WIB</span>
                    </div>
                    <p class="text-sm font-bold text-ulin-espresso">{{ $row['activity'] }}</p>
                    @if (! empty($row['to_label']))
                        <div class="text-[11px] font-semibold flex items-center flex-wrap gap-1.5">
                            <span class="rounded-md bg-orange-100 px-2 py-0.5 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">{{ $row['from_label'] }}</span>
                            <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                            <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">{{ $row['to_label'] }}</span>
                        </div>
                    @endif
                    <p class="text-xs text-ulin-espresso/85">Petugas: {{ $row['actor'] }}</p>
                    <p class="text-xs text-ulin-muted">{{ $row['note'] }}</p>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-ulin-muted">Tidak ada catatan audit yang sesuai dengan filter saat ini.</p>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-ulin-sand/85 text-[11px] uppercase tracking-wider text-ulin-muted">
                        <th class="py-3 px-4 rounded-l-xl font-semibold">WAKTU · WIB</th>
                        <th class="py-3 px-4 font-semibold">REFERENSI</th>
                        <th class="py-3 px-4 font-semibold">AKTIVITAS</th>
                        <th class="py-3 px-4 font-semibold">PETUGAS</th>
                        <th class="py-3 px-4 rounded-r-xl font-semibold">CATATAN</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ulin-border text-sm text-ulin-espresso">
                    @forelse ($logs as $row)
                        <tr class="hover:bg-ulin-sand/35 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">{{ $row['time'] }}</td>
                            <td class="py-3.5 px-4 font-medium whitespace-nowrap">
                                <a href="{{ route('panel.pelacakan.detail', $row['reference']) }}" class="hover:text-ulin-amber hover:underline">
                                    {{ $row['reference'] }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 font-bold">
                                <span>{{ $row['activity'] }}</span>
                                @if (! empty($row['to_label']))
                                    <div class="mt-1 text-[11px] font-semibold flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-md bg-orange-100 px-2 py-0.5 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">{{ $row['from_label'] }}</span>
                                        <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                                        <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">{{ $row['to_label'] }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">{{ $row['actor'] }}</td>
                            <td class="py-3.5 px-4 text-ulin-muted">{{ $row['note'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-xs text-ulin-muted">
                                Tidak ada catatan audit yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
