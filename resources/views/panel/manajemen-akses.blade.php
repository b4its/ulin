@extends('layouts.panel')

@section('title', 'Manajemen Role Akses · ULin')
@section('header_kicker', 'ADMINISTRASI KEAMANAN')
@section('header_title', 'Manajemen Role Akses')
@section('header_subtitle', 'Atur hak akses modul berdasarkan role operasional dan terapkan langsung pada middleware backend.')

@section('content')
    <div class="rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-7 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-ulin-amber/15 text-ulin-amber flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-shield-halved text-base"></i>
                </span>
                <div>
                    <h2 class="font-editorial text-2xl text-ulin-espresso">Matriks Hak Akses Role</h2>
                    <p class="text-xs text-ulin-muted mt-0.5">
                        Pengaturan berlaku per <strong>Role</strong> dan otomatis diberlakukan pada navigasi maupun route backend.
                    </p>
                </div>
            </div>

            @if (config('ulin.demo_mode', false) && ! app()->isProduction())
                <form method="POST" action="{{ route('panel.manajemen-akses.reset') }}">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 rounded-full border border-ulin-border bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Reset Default</span>
                    </button>
                </form>
            @endif
        </div>

        <form method="POST" action="{{ route('panel.manajemen-akses.update') }}" class="space-y-6">
            @csrf

            <div class="lg:hidden space-y-4">
                @foreach ($roles as $roleKey => $roleMeta)
                    <div class="rounded-2xl border border-ulin-border bg-ulin-cream/60 p-4 sm:p-5 space-y-3.5">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-base font-bold text-ulin-espresso">{{ $roleMeta['label'] }}</p>
                                <p class="text-xs text-ulin-muted mt-0.5">{{ $roleMeta['description'] }}</p>
                            </div>
                            <span class="w-9 h-9 rounded-full bg-ulin-espresso text-ulin-cream text-xs font-bold flex items-center justify-center shrink-0">
                                {{ $roleMeta['initials'] }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            @foreach ($modules as $modKey => $modLabel)
                                @php
                                    $isBlockedForRole = $roleKey === 'pemohon' && $modKey === 'audit';
                                    $checked = ! $isBlockedForRole && in_array($modKey, $matrix[$roleKey] ?? [], true);
                                @endphp
                                <label class="flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2.5 text-xs font-medium {{ $isBlockedForRole ? 'opacity-55 cursor-not-allowed text-ulin-muted' : 'text-ulin-espresso cursor-pointer hover:border-ulin-amber' }} transition-colors">
                                    <span>{{ $modLabel }}</span>
                                    @if ($isBlockedForRole)
                                        <span class="text-[10px] font-semibold uppercase tracking-wider text-ulin-muted">Dinonaktifkan</span>
                                    @else
                                        <input type="checkbox" name="permissions[{{ $roleKey }}][]" value="{{ $modKey }}" @checked($checked) class="w-4 h-4 rounded border-ulin-border text-ulin-amber">
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="hidden lg:block space-y-3">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-ulin-sand/85 text-[11px] uppercase tracking-wider text-ulin-muted">
                                <th class="py-3.5 px-4 rounded-l-xl font-semibold">Role</th>
                                @foreach ($modules as $modLabel)
                                    <th class="py-3.5 px-2.5 text-center font-semibold">{{ $modLabel }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ulin-border text-sm text-ulin-espresso">
                            @foreach ($roles as $roleKey => $roleMeta)
                                <tr class="hover:bg-ulin-sand/35 transition-colors">
                                    <td class="py-4 px-4">
                                        <div class="flex items-center gap-3">
                                            <span class="w-8 h-8 rounded-full bg-ulin-espresso text-ulin-cream text-xs font-bold flex items-center justify-center shrink-0">
                                                {{ $roleMeta['initials'] }}
                                            </span>
                                            <div>
                                                <p class="font-bold text-ulin-espresso">{{ $roleMeta['label'] }}</p>
                                                <p class="text-[11px] text-ulin-muted">{{ $roleMeta['description'] }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    @foreach ($modules as $modKey => $modLabel)
                                        @php
                                            $isBlockedForRole = $roleKey === 'pemohon' && $modKey === 'audit';
                                            $checked = ! $isBlockedForRole && in_array($modKey, $matrix[$roleKey] ?? [], true);
                                        @endphp
                                        <td class="py-4 px-2.5 text-center">
                                            @if ($isBlockedForRole)
                                                <span class="inline-block text-[11px] font-semibold text-ulin-muted" title="Menu Audit Trail tidak tersedia untuk Pemohon">—</span>
                                            @else
                                                <input type="checkbox"
                                                       name="permissions[{{ $roleKey }}][]"
                                                       value="{{ $modKey }}"
                                                       aria-label="{{ $roleMeta['label'] }} - {{ $modLabel }}"
                                                       @checked($checked)
                                                       class="w-4 h-4 rounded border-ulin-border text-ulin-amber cursor-pointer">
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-ulin-border">
                <p class="text-xs text-ulin-muted">Dashboard &amp; Profil selalu aktif. Perubahan langsung berlaku pada backend.</p>
                <button type="submit"
                        class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Hak Akses</span>
                </button>
            </div>
        </form>
    </div>
@endsection
