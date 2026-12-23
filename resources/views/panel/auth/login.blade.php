@extends('layouts.public')

@section('title', 'Masuk · Ulin')

@section('content')
<div class="min-h-screen grid lg:grid-cols-12 bg-ulin-cream">
    {{-- Left Dark Espresso Visual Panel --}}
    <div class="lg:col-span-6 relative bg-ulin-espresso text-ulin-cream p-8 sm:p-12 lg:p-14 flex flex-col justify-between overflow-hidden">
        {{-- Decorative Ulin Amber Curve --}}
        <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-ulin-amber/80"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-24 w-80 h-80 rounded-full border-[28px] border-white/5"></div>

        <div class="relative z-10 flex items-center justify-between">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-sm text-ulin-cream/85 hover:text-ulin-cream transition-colors">
                <span aria-hidden="true">←</span>
                <span>Kembali ke Beranda</span>
            </a>
        </div>

        {{-- Architectural Photo Card --}}
        <div class="relative z-10 my-8 rounded-2xl overflow-hidden border border-white/10 bg-ulin-charcoal/50 shadow-xl">
            <div class="aspect-[16/9] bg-gradient-to-br from-ulin-espresso-light via-ulin-charcoal to-ulin-espresso flex items-center justify-center p-8 relative">
                <div class="absolute inset-0 opacity-20" style="background-image: linear-gradient(135deg, rgba(212,173,122,0.25) 1px, transparent 1px), linear-gradient(225deg, rgba(212,173,122,0.18) 1px, transparent 1px); background-size: 32px 32px;"></div>
                <div class="relative text-center space-y-3">
                    <img src="{{ asset('assets/logo/no_bg/symbol_no_bg.png') }}" alt="Simbol Ulin" class="h-16 w-auto mx-auto opacity-90">
                    <p class="text-xs uppercase tracking-[0.2em] text-ulin-gold">Posko Koordinasi Darurat</p>
                </div>
            </div>
        </div>

        <div class="relative z-10 space-y-2 max-w-md">
            <h2 class="font-editorial text-3xl sm:text-4xl text-ulin-cream">Siaga Saat Dibutuhkan.</h2>
            <p class="text-sm text-ulin-cream/80 leading-relaxed">
                Permohonan, persetujuan, dan tindak lanjut darurat dalam satu alur yang tercatat.
            </p>
        </div>
    </div>

    {{-- Right Login Form Panel --}}
    <div class="lg:col-span-6 flex items-center justify-center p-6 sm:p-12 lg:p-16 bg-ulin-cream">
        <div class="w-full max-w-md space-y-7">
            <div class="space-y-4">
                <a href="{{ route('home') }}" class="inline-block">
                    <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo Ulin" class="h-10 w-auto object-contain">
                </a>
                <div>
                    <h1 class="font-editorial text-3xl sm:text-4xl text-ulin-espresso">Selamat Datang Kembali</h1>
                    <p class="text-sm text-ulin-muted mt-1">Gunakan akun institusi Anda.</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-xs text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('status'))
                <div class="rounded-xl border border-ulin-amber/40 bg-ulin-card px-4 py-3 text-xs text-ulin-espresso">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('panel.login.submit') }}" class="space-y-5" id="ulin-login-form">
                @csrf

                <div class="space-y-1.5">
                    <label for="email" class="block text-xs font-semibold text-ulin-espresso">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        placeholder="nama@kampus.ac.id"
                        class="w-full rounded-xl border border-ulin-espresso/40 bg-ulin-card px-4 py-3 text-sm text-ulin-espresso placeholder:text-ulin-muted/60 focus:outline-none focus:ring-2 focus:ring-ulin-amber focus:border-ulin-amber"
                    >
                </div>

                <div class="space-y-1.5">
                    <label for="password" class="block text-xs font-semibold text-ulin-espresso">Kata sandi</label>
                    <div class="relative flex items-center">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            class="w-full rounded-xl border border-ulin-espresso/40 bg-ulin-card pl-4 pr-12 py-3 text-sm text-ulin-espresso placeholder:text-ulin-muted/60 focus:outline-none focus:ring-2 focus:ring-ulin-amber focus:border-ulin-amber"
                        >
                        <button
                            type="button"
                            data-password-toggle="password"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            aria-pressed="false"
                            class="absolute right-3 p-1.5 rounded-lg text-ulin-espresso/75 hover:text-ulin-amber hover:bg-ulin-sand/60 transition-colors cursor-pointer"
                            title="Tampilkan / Sembunyikan kata sandi"
                        >
                            {{-- Eye Open Icon --}}
                            <svg data-eye-open class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                <circle cx="12" cy="12" r="3" stroke-width="1.8"/>
                            </svg>
                            {{-- Eye Closed Icon --}}
                            <svg data-eye-closed class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.828 2.83M9.363 5.365A9.466 9.466 0 0 1 12 5c4.478 0 8.268 2.943 9.542 7a9.77 9.77 0 0 1-1.563 2.752M6.228 6.228A9.956 9.956 0 0 0 2.458 12c1.274 4.057 5.064 7 9.542 7a9.95 9.95 0 0 0 4.24-.94"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-ulin-espresso cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="rounded border-ulin-border text-ulin-amber focus:ring-ulin-amber">
                        <span>Ingat saya</span>
                    </label>
                    <button type="button" id="forgot-password-btn" class="text-ulin-espresso hover:text-ulin-amber font-medium cursor-pointer">
                        Lupa kata sandi?
                    </button>
                </div>

                <button type="submit" class="w-full py-3 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-ulin-cream text-sm font-semibold transition-colors shadow-sm cursor-pointer">
                    Masuk
                </button>
            </form>

            <div class="text-center space-y-3 pt-1">
                <p class="text-xs text-ulin-espresso">
                    Belum punya akun?
                    <button type="button" id="register-info-btn" class="font-semibold text-ulin-amber hover:underline cursor-pointer">Daftar</button>
                </p>

                <div>
                    <button type="button" id="fill-demo-btn" class="text-xs text-ulin-muted hover:text-ulin-espresso underline underline-offset-4 cursor-pointer">
                        Isi akun demo
                    </button>
                    <p id="demo-status-text" class="hidden text-xs text-ulin-amber font-medium mt-1.5">
                        Akun demo terisi · Pilih Masuk untuk melanjutkan
                    </p>
                </div>

                <div id="auth-helper-toast" class="hidden rounded-xl border border-ulin-border bg-ulin-card px-4 py-2.5 text-xs text-ulin-muted"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('fill-demo-btn')?.addEventListener('click', () => {
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const statusText = document.getElementById('demo-status-text');

        if (emailInput && passwordInput) {
            emailInput.value = 'ratna@kampus.ac.id';
            passwordInput.value = 'ulin-demo-2026';
            statusText?.classList.remove('hidden');
        }
    });

    const showAuthHelper = (msg) => {
        const toast = document.getElementById('auth-helper-toast');
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.remove('hidden');
    };

    document.getElementById('forgot-password-btn')?.addEventListener('click', () => {
        showAuthHelper('Hubungi administrator unit atau gunakan tombol "Isi akun demo" untuk masuk.');
    });

    document.getElementById('register-info-btn')?.addEventListener('click', () => {
        showAuthHelper('Pendaftaran akun institusi dikelola melalui admin organisasi Ulin.');
    });
</script>
@endpush
