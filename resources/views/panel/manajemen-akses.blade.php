@extends('layouts.panel')

@section('title', 'Manajemen Role Akses · ULin')
@section('header_kicker', 'ULIN / MANAJEMEN AKSES')
@section('header_title', 'Manajemen Role Akses')
@section('header_subtitle', 'Atur batas menu dan wewenang modul untuk setiap peran operasional (khusus Pimpinan).')

@section('content')
    <div class="rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-7 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-editorial text-2xl text-ulin-espresso">Matriks Hak Akses Peran</h2>
                <p class="text-xs text-ulin-muted mt-0.5">
                    Dashboard &amp; Pengaturan selalu aktif untuk semua peran. Perubahan langsung berlaku pada sidebar dan proteksi route.
                </p>
            </div>

            <form method="POST" action="{{ route('panel.manajemen-akses.reset') }}">
                @csrf
                <button type="submit"
                        class="px-4 py-2 rounded-full border border-ulin-border bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors cursor-pointer">
                    Reset Hak Akses Default
                </button>
            </form>
        </div>

        <form method="POST" action="{{ route('panel.manajemen-akses.update') }}" class="space-y-6">
            @csrf

            {{-- Mobile Responsive Cards (< md) --}}
            <div class="md:hidden space-y-4">
                @foreach ($roles as $roleKey => $roleInfo)
                    <div class="rounded-2xl border border-ulin-border bg-ulin-cream/60 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-ulin-espresso">{{ $roleInfo['role'] }}</p>
                                <p class="text-xs text-ulin-muted">{{ $roleInfo['name'] }} · {{ $roleInfo['email'] }}</p>
                            </div>
                            <span class="w-8 h-8 rounded-full bg-ulin-espresso text-ulin-cream text-xs font-semibold flex items-center justify-center shrink-0">
                                {{ $roleInfo['initials'] }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1">
                            @foreach ($modules as $modKey => $modLabel)
                                @php
                                    $checked = in_array($modKey, $matrix[$roleKey] ?? [], true);
                                @endphp
                                <label class="flex items-center gap-2 rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso cursor-pointer">
                                    <input type="checkbox"
                                           name="permissions[{{ $roleKey }}][]"
                                           value="{{ $modKey }}"
                                           @checked($checked)
                                           class="rounded border-ulin-border text-ulin-amber focus:ring-ulin-amber">
                                    <span>{{ $modLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Desktop Matrix Table (md+) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-ulin-sand/85 text-[11px] uppercase tracking-wider text-ulin-muted">
                            <th class="py-3 px-4 rounded-l-xl font-semibold">Peran</th>
                            @foreach ($modules as $modLabel)
                                <th class="py-3 px-3 text-center font-semibold">{{ $modLabel }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ulin-border text-sm text-ulin-espresso">
                        @foreach ($roles as $roleKey => $roleInfo)
                            <tr class="hover:bg-ulin-sand/35 transition-colors">
                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-ulin-espresso">{{ $roleInfo['role'] }}</p>
                                    <p class="text-xs text-ulin-muted">{{ $roleInfo['name'] }}</p>
                                </td>
                                @foreach ($modules as $modKey => $modLabel)
                                    @php
                                        $checked = in_array($modKey, $matrix[$roleKey] ?? [], true);
                                    @endphp
                                    <td class="py-3.5 px-3 text-center">
                                        <input type="checkbox"
                                               name="permissions[{{ $roleKey }}][]"
                                               value="{{ $modKey }}"
                                               aria-label="{{ $roleInfo['role'] }} - {{ $modLabel }}"
                                               @checked($checked)
                                               class="w-4 h-4 rounded border-ulin-border text-ulin-amber focus:ring-ulin-amber cursor-pointer">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-ulin-border">
                <p class="text-xs text-ulin-muted">Klik simpan untuk menerapkan pembatasan akses ke seluruh peran.</p>
                <button type="submit"
                        class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer">
                    Simpan Perubahan Akses
                </button>
            </div>
        </form>
    </div>
@endsection
