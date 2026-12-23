@extends('layouts.panel')

@section('title', 'Edit Profil · ULin')
@section('header_kicker', 'ULIN / PROFIL AKUN')
@section('header_title', 'Edit Profil')
@section('header_subtitle', 'Perbarui informasi akun dan kata sandi Anda.')

@section('content')
    <div class="max-w-2xl rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-7 space-y-6">
        <div class="flex items-center gap-4">
            <span class="w-12 h-12 rounded-full bg-ulin-espresso text-ulin-cream text-sm font-bold flex items-center justify-center shrink-0">
                {{ $user['initials'] }}
            </span>
            <div>
                <h2 class="font-editorial text-2xl text-ulin-espresso">{{ $user['name'] }}</h2>
                <p class="text-xs text-ulin-muted">{{ $user['role'] }} · {{ $user['unit'] }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('panel.profil.update') }}" class="space-y-4">
            @csrf

            <div class="space-y-1.5">
                <label for="profil-name" class="block text-xs font-semibold text-ulin-espresso">Nama Lengkap</label>
                <input id="profil-name" name="name" type="text" required value="{{ old('name', $user['name']) }}"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="profil-email" class="block text-xs font-semibold text-ulin-espresso">Email</label>
                    <input id="profil-email" name="email" type="email" required value="{{ old('email', $user['email']) }}"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>

                <div class="space-y-1.5">
                    <label for="profil-unit" class="block text-xs font-semibold text-ulin-espresso">Unit / Bagian</label>
                    <input id="profil-unit" name="unit" type="text" required value="{{ old('unit', $user['unit']) }}"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="profil-password" class="block text-xs font-semibold text-ulin-espresso">Kata Sandi Baru (Opsional)</label>
                <input id="profil-password" name="password" type="password" minlength="6" placeholder="Kosongkan jika tidak ingin mengubah"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>

            <div class="pt-2 flex flex-wrap items-center gap-3">
                <button type="submit"
                        class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Profil</span>
                </button>
                <a href="{{ route('panel.dashboard') }}" class="text-xs font-semibold text-ulin-espresso hover:text-ulin-amber">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
