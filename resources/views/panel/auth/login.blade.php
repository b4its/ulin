@extends('layouts.public')

@section('title', 'Masuk · Ulin')

@section('content')
<div class="min-h-screen grid lg:grid-cols-12 bg-ulin-cream">
    {{-- Left Dark Espresso Visual Panel --}}
    <div class="lg:col-span-6 relative bg-[#2E1E16] dark:bg-[#140E0A] text-[#F6EFE6] p-8 sm:p-12 lg:p-14 flex flex-col justify-between overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-[#9E5A28]/80"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-24 w-80 h-80 rounded-full border-[28px] border-white/5"></div>

        <div class="relative z-10 flex items-center justify-between">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-sm text-[#F6EFE6]/85 hover:text-[#F6EFE6] transition-colors">
                <span aria-hidden="true">←</span>
                <span>Kembali ke Beranda</span>
            </a>
        </div>

        {{-- Architectural Photo Card (light symbol on dark bg) --}}
        <div class="relative z-10 my-8 rounded-2xl overflow-hidden border border-white/10 bg-[#1E140E]/55 shadow-xl">
            <div class="aspect-[16/9] bg-gradient-to-br from-[#3E2A20] via-[#1E140E] to-[#2E1E16] flex items-center justify-center p-8 relative">
                <div class="absolute inset-0 opacity-20" style="background-image: linear-gradient(135deg, rgba(212,173,122,0.25) 1px, transparent 1px), linear-gradient(225deg, rgba(212,173,122,0.18) 1px, transparent 1px); background-size: 32px 32px;"></div>
                <div class="relative text-center space-y-3">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Simbol Ulin" class="h-16 w-auto mx-auto opacity-95">
                    <p class="text-xs uppercase tracking-[0.2em] text-[#D4AD7A]">Posko Koordinasi Darurat</p>
                </div>
            </div>
        </div>

        <div class="relative z-10 space-y-2 max-w-md">
            <h2 class="font-editorial text-3xl sm:text-4xl text-[#FAF6F0]">Siaga Saat Dibutuhkan.</h2>
            <p class="text-sm text-[#F6EFE6]/80 leading-relaxed">
                Permohonan, persetujuan, dan tindak lanjut darurat dalam satu alur yang tercatat.
            </p>
        </div>
    </div>

    {{-- Right Login Form Panel --}}
    <div class="lg:col-span-6 relative flex items-center justify-center p-6 sm:p-12 lg:p-16 bg-ulin-cream">
        <div class="absolute top-6 right-6">
            <x-theme-toggle />
        </div>

        <div class="w-full max-w-md space-y-7">
            <div class="space-y-4">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                    {{-- Light mode logo --}}
                    <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo Ulin" class="h-10 w-auto object-contain dark:hidden">
                    {{-- Dark mode auto-adjusted logo --}}
                    <span class="hidden dark:inline-flex items-center gap-2.5">
                        <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo Ulin" class="h-9 w-auto object-contain">
                        <span class="font-editorial text-2xl text-ulin-espresso">Ulin</span>
                    </span>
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
                        class="w-full rounded-xl border border-ulin-border bg-ulin-card px-4 py-3 text-sm text-ulin-espresso placeholder:text-ulin-muted/60 focus:outline-none focus:ring-2 focus:ring-ulin-amber focus:border-ulin-amber"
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
                            class="w-full rounded-xl border border-ulin-border bg-ulin-card pl-4 pr-12 py-3 text-sm text-ulin-espresso placeholder:text-ulin-muted/60 focus:outline-none focus:ring-2 focus:ring-ulin-amber focus:border-ulin-amber"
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

                <button type="submit" class="w-full py-3 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-sm font-semibold transition-colors shadow-sm cursor-pointer">
                    Masuk
                </button>
            </form>

            <div class="space-y-4 pt-2 border-t border-ulin-border">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-ulin-espresso">Akun Riil Simulasi Alur Nyata</p>
                    <span class="text-[11px] text-ulin-muted">Klik peran untuk isi otomatis</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($accounts as $roleKey => $acc)
                        <button type="button"
                                data-fill-account
                                data-email="{{ $acc['email'] }}"
                                data-password="{{ $acc['password_plain'] }}"
                                data-role="{{ $acc['name'] }} ({{ $acc['role'] }})"
                                class="text-left rounded-xl border border-ulin-border bg-ulin-card hover:border-ulin-amber px-3 py-2 transition-colors cursor-pointer">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-ulin-espresso">{{ $acc['role'] }}</span>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-ulin-sand text-ulin-espresso font-semibold">{{ $acc['initials'] }}</span>
                            </div>
                            <p class="text-[11px] text-ulin-muted truncate mt-0.5">{{ $acc['email'] }}</p>
                        </button>
                    @endforeach
                </div>

                <p id="demo-status-text" class="hidden text-xs text-ulin-amber font-medium text-center"></p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-fill-account]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const statusText = document.getElementById('demo-status-text');
            const roleLabel = btn.getAttribute('data-role');

            if (emailInput && passwordInput) {
                emailInput.value = btn.getAttribute('data-email') || '';
                passwordInput.value = btn.getAttribute('data-password') || '';
                if (statusText) {
                    statusText.textContent = `Akun ${roleLabel} terisi · Pilih Masuk untuk melanjutkan`;
                    statusText.classList.remove('hidden');
                }
                window.ulinToast?.(`Kredensial ${roleLabel} terisi.`);
            }
        });
    });

    document.getElementById('forgot-password-btn')?.addEventListener('click', () => {
        window.ulinToast?.('Pilih salah satu kartu Akun Riil di bawah formulir untuk masuk.');
    });
</script>
@endpush
