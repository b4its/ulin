@extends('layouts.panel')

@section('title', 'Manajemen User · ULin')
@section('header_kicker', 'ULIN / MANAJEMEN USER')
@section('header_title', 'Manajemen User')
@section('header_subtitle', 'Kelola akun pengguna yang terdaftar pada sistem ULin dan tetapkan perannya.')

@section('content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        {{-- Add User Form --}}
        <div class="lg:col-span-4 rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-6 space-y-5">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-ulin-amber/15 text-ulin-amber flex items-center justify-center">
                    <i class="fa-solid fa-user-plus text-sm"></i>
                </span>
                <div>
                    <h2 class="font-editorial text-xl text-ulin-espresso">Tambah User Baru</h2>
                    <p class="text-xs text-ulin-muted">Akun baru langsung bisa dipakai login.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('panel.users.store') }}" class="space-y-3.5">
                @csrf
                <div class="space-y-1">
                    <label for="user-name" class="block text-xs font-semibold text-ulin-espresso">Nama Lengkap</label>
                    <input id="user-name" name="name" type="text" required placeholder="Contoh: Budi Santoso"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>

                <div class="space-y-1">
                    <label for="user-email" class="block text-xs font-semibold text-ulin-espresso">Email Institusi</label>
                    <input id="user-email" name="email" type="email" required placeholder="budi@ulin.b4its.cloud"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>

                <div class="space-y-1">
                    <label for="user-unit" class="block text-xs font-semibold text-ulin-espresso">Unit / Bagian</label>
                    <input id="user-unit" name="unit" type="text" required placeholder="Unit Kesehatan Kampus"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>

                <div class="space-y-1">
                    <label for="user-role" class="block text-xs font-semibold text-ulin-espresso">Peran (Role)</label>
                    <select id="user-role" name="role_key" required
                            class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                        @foreach ($roles as $rKey => $rMeta)
                            <option value="{{ $rKey }}">{{ $rMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1">
                    <label for="user-password" class="block text-xs font-semibold text-ulin-espresso">Kata Sandi</label>
                    <input id="user-password" name="password" type="password" required minlength="6" placeholder="Minimal 6 karakter"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer inline-flex items-center justify-center gap-2">
                    <i class="fa-solid fa-plus"></i>
                    <span>Simpan User</span>
                </button>
            </form>
        </div>

        {{-- Active Users List --}}
        <div class="lg:col-span-8 rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-editorial text-2xl text-ulin-espresso">Daftar User Sistem</h2>
                    <p class="text-xs text-ulin-muted mt-0.5">Total {{ count($users) }} akun terdaftar pada sistem.</p>
                </div>
                <form method="POST" action="{{ route('panel.users.reset') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-full border border-ulin-border bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Reset User</span>
                    </button>
                </form>
            </div>

            <div class="space-y-3">
                @foreach ($users as $uKey => $user)
                    @php
                        $uid = $user['id'] ?? $uKey;
                        $uRole = $user['role_key'] ?? $uKey;
                    @endphp
                    <div class="rounded-2xl border border-ulin-border bg-ulin-cream/55 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="w-10 h-10 rounded-full bg-ulin-espresso text-ulin-cream text-xs font-bold flex items-center justify-center shrink-0">
                                {{ $user['initials'] }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ulin-espresso truncate">{{ $user['name'] }}</p>
                                <p class="text-xs text-ulin-muted truncate">{{ $user['email'] }}</p>
                                <p class="text-[11px] text-ulin-muted mt-0.5 truncate">{{ $user['unit'] }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('panel.users.update-role', $uid) }}" class="flex items-center gap-2">
                                @csrf
                                <select name="role_key" aria-label="Ubah role {{ $user['name'] }}"
                                        onchange="this.form.submit()"
                                        class="rounded-full border border-ulin-border bg-ulin-card px-3 py-1.5 text-xs font-semibold text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber cursor-pointer">
                                    @foreach ($roles as $rKey => $rMeta)
                                        <option value="{{ $rKey }}" @selected($uRole === $rKey)>{{ $rMeta['label'] }}</option>
                                    @endforeach
                                </select>
                            </form>

                            @if ($uRole !== 'pimpinan')
                                <form method="POST" action="{{ route('panel.users.destroy', $uid) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="Hapus user"
                                            aria-label="Hapus {{ $user['name'] }}"
                                            class="w-8 h-8 rounded-full border border-red-300/60 text-red-700 dark:text-red-400 hover:bg-red-500/10 flex items-center justify-center transition-colors cursor-pointer">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
