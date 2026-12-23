@extends('layouts.panel')

@section('title', "Detail {$item['code']} · Ulin")
@section('header_kicker', 'ULIN / DETAIL PERMOHONAN')
@section('header_title', 'Detail permohonan')
@section('header_subtitle', 'Kebutuhan, status, dan catatan untuk permohonan ini.')

@section('content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-8 space-y-5">
            <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-3">
                <p class="text-xs text-ulin-muted">{{ $item['code'] }} / {{ $item['unit'] }} / {{ $item['location'] }}</p>
                <h2 class="font-editorial text-2xl sm:text-3xl text-ulin-espresso">{{ $item['title'] }}</h2>
                <p class="text-sm text-ulin-muted leading-relaxed">{{ $item['description'] }}</p>
                <div class="pt-1 flex flex-wrap items-center gap-2.5">
                    <span class="inline-block px-4 py-1.5 rounded-full bg-ulin-gold/55 text-xs font-semibold text-ulin-espresso">
                        {{ $item['status'] }}
                    </span>
                    @if (!empty($item['current_handler']))
                        <span class="inline-block px-3.5 py-1.5 rounded-full bg-ulin-sand text-xs font-medium text-ulin-espresso">
                            Penanggung jawab: <strong>{{ $item['current_handler'] }}</strong>
                        </span>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-3">
                <h3 class="font-editorial text-2xl text-ulin-espresso">Kebutuhan darurat</h3>
                <ul class="space-y-1.5 text-sm text-ulin-espresso">
                    @foreach ($item['needs'] as $need)
                        <li>{{ $need }}</li>
                    @endforeach
                </ul>
            </div>

            <div class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-ulin-espresso">Catatan terakhir</h3>
                    <p class="text-xs text-ulin-muted mt-1">{{ $item['last_note'] }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('panel.pelacakan') }}"
                       class="px-5 py-2.5 rounded-full bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors">
                        Kembali ke pelacakan
                    </a>
                    <a href="{{ route('panel.audit-trail', ['q' => $item['code']]) }}"
                       class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">
                        Buka riwayat audit
                    </a>
                </div>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-5">
            @include('panel.partials.request-summary', ['item' => $item])

            <aside class="rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-4">
                <h3 class="font-editorial text-2xl text-ulin-espresso">Progres {{ $item['code'] }}</h3>
                <ol class="space-y-3.5">
                    @foreach ($item['progress'] as $step)
                        <li class="flex items-start gap-3">
                            @if ($step['done'])
                                <span class="w-3.5 h-3.5 mt-0.5 rounded-full bg-ulin-espresso shrink-0"></span>
                            @elseif ($step['active'])
                                <span class="w-3.5 h-3.5 mt-0.5 rounded-full border-2 border-ulin-amber shrink-0"></span>
                            @else
                                <span class="w-3.5 h-3.5 mt-0.5 rounded-full border-2 border-ulin-gold shrink-0"></span>
                            @endif
                            <span class="text-xs font-semibold text-ulin-espresso">{{ $step['title'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </aside>
        </div>
    </div>
@endsection
