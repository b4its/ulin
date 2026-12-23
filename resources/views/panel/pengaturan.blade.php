@extends('layouts.panel')

@section('title', 'Pengaturan · Ulin')
@section('header_kicker', 'ULIN / PENGATURAN')
@section('header_title', 'Pengaturan')
@section('header_subtitle', 'Kelola peran demo aktif dan preferensi tampilan panel Ulin.')

@section('content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-7 rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-5">
            <div>
                <h2 class="font-editorial text-2xl text-ulin-espresso">Ganti peran demo aktif</h2>
                <p class="text-xs text-ulin-muted mt-1">Pilih salah satu dari peran pengguna untuk menguji tampilan panel sesuai tugasnya.</p>
            </div>

            <form method="POST" action="{{ route('panel.pengaturan.role') }}" class="space-y-3">
                @csrf
                @foreach ($users as $key => $user)
                    <label class="flex items-center justify-between gap-4 rounded-xl border p-4 cursor-pointer transition-colors {{ $activeRole === $key ? 'border-ulin-amber bg-ulin-sand/65' : 'border-ulin-border bg-ulin-cream/40 hover:bg-ulin-sand/40' }}">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="role" value="{{ $key }}" @checked($activeRole === $key) class="text-ulin-amber focus:ring-ulin-amber">
                            <div>
                                <p class="text-sm font-semibold text-ulin-espresso">{{ $user['name'] }}</p>
                                <p class="text-xs text-ulin-muted">{{ $user['role'] }} · {{ $user['email'] }}</p>
                            </div>
                        </div>
                        <span class="w-8 h-8 rounded-full bg-ulin-espresso text-ulin-cream text-xs font-semibold flex items-center justify-center">
                            {{ $user['initials'] }}
                        </span>
                    </label>
                @endforeach

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer">
                        Simpan peran aktif
                    </button>
                </div>
            </form>

            <div class="pt-4 border-t border-ulin-border flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-ulin-muted">Kembalikan daftar permohonan &amp; audit trail ke kondisi awal.</p>
                <form method="POST" action="{{ route('panel.pengaturan.reset') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-full border border-ulin-border bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors cursor-pointer">
                        Reset Data Simulasi
                    </button>
                </form>
            </div>
        </div>

        <aside class="lg:col-span-5 rounded-2xl bg-ulin-card border border-ulin-border p-6 space-y-4">
            <div class="flex items-center gap-3">
                <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo Ulin" class="h-9 w-auto object-contain dark:hidden">
                <span class="hidden dark:inline-flex items-center gap-2.5">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo Ulin" class="h-8 w-auto object-contain">
                    <span class="font-editorial text-2xl text-ulin-espresso">Ulin</span>
                </span>
            </div>
            <h3 class="font-editorial text-2xl text-ulin-espresso">ULin: Unit Layanan Insiden dan Notifikasi</h3>
            <p class="text-xs sm:text-sm text-ulin-muted leading-relaxed">
                Seluruh warna antarmuka diselaraskan dengan palet kayu ulin pada logo resmi, dipadukan dengan peta interaktif Leaflet dan data contoh untuk pengujian alur kerja darurat.
            </p>
        </aside>
    </div>
@endsection
