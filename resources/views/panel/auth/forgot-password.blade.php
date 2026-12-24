@extends('layouts.public')

@section('title', 'Lupa Kata Sandi · ULin')

@section('content')
<div class="min-h-screen flex items-center justify-center p-6 bg-ulin-cream">
    <div class="w-full max-w-md rounded-2xl border border-ulin-border bg-ulin-card p-6 sm:p-8 shadow-sm space-y-6">
        <div class="space-y-2">
            <a href="{{ route('panel.login') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-ulin-muted hover:text-ulin-espresso">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Halaman Masuk
            </a>
            <h1 class="font-editorial text-2xl text-ulin-espresso">Lupa Kata Sandi</h1>
            <p class="text-xs text-ulin-muted">Masukkan email terdaftar Anda untuk menerima tautan pengaturan ulang kata sandi.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-300 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/15 px-4 py-3 text-xs text-emerald-800 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-xs text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('panel.password.email') }}" class="space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label for="reset-email" class="block text-xs font-semibold text-ulin-espresso">Email Institusi</label>
                <input id="reset-email" name="email" type="email" value="{{ old('email') }}" required
                       placeholder="nama@kampus.ac.id"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer">
                Kirim Tautan Reset Kata Sandi
            </button>
        </form>
    </div>
</div>
@endsection
