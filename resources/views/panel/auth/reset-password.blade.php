@extends('layouts.public')

@section('title', 'Atur Ulang Kata Sandi · ULin')

@section('content')
<div class="min-h-screen flex items-center justify-center p-6 bg-ulin-cream">
    <div class="w-full max-w-md rounded-2xl border border-ulin-border bg-ulin-card p-6 sm:p-8 shadow-sm space-y-6">
        <div class="space-y-2">
            <h1 class="font-editorial text-2xl text-ulin-espresso">Atur Ulang Kata Sandi</h1>
            <p class="text-xs text-ulin-muted">Buat kata sandi baru minimal 8 karakter untuk akun Anda.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-xs text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('panel.password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-semibold text-ulin-espresso">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-xs font-semibold text-ulin-espresso">Kata Sandi Baru</label>
                <input id="password" name="password" type="password" required minlength="8"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>

            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-xs font-semibold text-ulin-espresso">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
</div>
@endsection
