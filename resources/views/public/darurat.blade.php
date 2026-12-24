@extends('layouts.public')

@section('title', 'Laporkan Kejadian & Pengajuan Darurat · ULin')

@section('content')
<div class="min-h-screen bg-ulin-cream pb-16">
    <header class="sticky top-0 z-40 backdrop-blur-md bg-ulin-cream/90 border-b border-ulin-border/75">
        <div class="max-w-5xl mx-auto px-5 sm:px-8 py-4 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo ULin" class="h-8 sm:h-9 w-auto object-contain dark:hidden">
                <span class="hidden dark:inline-flex items-center gap-2">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo ULin" class="h-7 w-auto object-contain">
                    <span class="font-editorial text-xl text-ulin-espresso">ULin</span>
                </span>
            </a>
            <div class="flex items-center gap-2.5">
                <x-theme-toggle />
                <a href="{{ route('home') }}" class="px-4 py-2 rounded-full border border-ulin-border bg-ulin-card text-xs font-semibold text-ulin-espresso hover:border-ulin-amber transition">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Beranda
                </a>
                @if ($activeUser)
                    <a href="{{ route('panel.dashboard') }}" class="px-4 py-2 rounded-full bg-ulin-amber text-[#FAF6F0] text-xs font-semibold hover:bg-ulin-amber-hover transition">
                        Buka Panel
                    </a>
                @else
                    <a href="{{ route('panel.login') }}" class="px-4 py-2 rounded-full bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0] text-xs font-semibold hover:opacity-90 transition">
                        Masuk
                    </a>
                @endif
            </div>
        </div>
    </header>

    <div class="max-w-4xl mx-auto px-5 sm:px-8 pt-8 space-y-6">
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-6 space-y-2 shadow-xs">
            <div class="inline-flex items-center gap-2 rounded-full bg-ulin-amber/10 border border-ulin-amber/25 px-3 py-1 text-[11px] font-bold text-ulin-amber">
                <i class="fa-solid fa-bullhorn"></i>
                <span>Laporkan &amp; Ajukan Bantuan Darurat</span>
            </div>
            <h1 class="font-editorial text-2xl sm:text-3xl text-ulin-espresso">Ajukan Layanan atau Laporkan Kejadian Darurat</h1>
            <p class="text-xs sm:text-sm text-ulin-muted leading-relaxed">
                Warga dan pelapor di Kota Samarinda dapat langsung mengirim pengajuan darurat. Jika Anda belum memiliki akun, cukup masukkan nama lengkap — email, kata sandi, dan akun berstatus <strong>Pemohon</strong> akan dibuatkan otomatis setelah pengajuan dikirim.
            </p>
        </div>

        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 shadow-xs">
            @include('public.partials.laporkan-form')
        </div>
    </div>
</div>
@endsection
