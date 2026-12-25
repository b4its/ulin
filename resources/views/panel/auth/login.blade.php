@extends('layouts.public')

@section('title', 'Masuk · ULin')

@section('content')
<div class="min-h-screen grid lg:grid-cols-12 bg-ulin-cream">
    {{-- Left Dark Espresso Visual Panel --}}
    <div class="lg:col-span-6 relative bg-[#2E1E16] dark:bg-[#140E0A] text-[#F7F3EE] p-8 sm:p-12 lg:p-14 flex flex-col justify-between overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-[#9E5A28]/70"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-24 w-80 h-80 rounded-full border-[28px] border-white/5"></div>

        <div class="relative z-10 flex items-center justify-between">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-sm text-[#F7F3EE]/85 hover:text-[#F7F3EE] transition-colors">
                <i class="fa-solid fa-arrow-left text-xs"></i>
                <span>Kembali ke Beranda</span>
            </a>
        </div>

        <div class="relative z-10 my-8 rounded-2xl overflow-hidden border border-white/10 bg-[#1E140E]/55 shadow-xl">
            <div class="aspect-[16/9] bg-gradient-to-br from-[#3E2A20] via-[#1E140E] to-[#2E1E16] flex items-center justify-center p-8 relative">
                <div class="absolute inset-0 opacity-20" style="background-image: linear-gradient(135deg, rgba(212,173,122,0.25) 1px, transparent 1px), linear-gradient(225deg, rgba(212,173,122,0.18) 1px, transparent 1px); background-size: 32px 32px;"></div>
                <div class="relative text-center space-y-3">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Simbol ULin" class="h-16 w-auto mx-auto opacity-95">
                    <p class="text-xs uppercase tracking-[0.2em] text-[#D4AD7A]">Posko Koordinasi Darurat</p>
                </div>
            </div>
        </div>

        <div class="relative z-10 space-y-2 max-w-md">
            <h2 class="font-editorial text-3xl sm:text-4xl text-[#FAF6F0]">Siaga Saat Dibutuhkan.</h2>
            <p class="text-sm text-[#F7F3EE]/80 leading-relaxed">
                Pelaporan kejadian, verifikasi posko, persetujuan berjenjang, dan tindak lanjut darurat dalam satu alur akuntabel.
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
                    <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo ULin" class="h-10 w-auto object-contain dark:hidden">
                    <span class="hidden dark:inline-flex items-center gap-2.5">
                        <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo ULin" class="h-9 w-auto object-contain">
                        <span class="font-editorial text-2xl text-ulin-espresso">ULin</span>
                    </span>
                </a>
                <div>
                    <h1 class="font-editorial text-3xl sm:text-4xl text-ulin-espresso">Selamat Datang Kembali</h1>
                    <p class="text-sm text-ulin-muted mt-1">Masuk menggunakan akun institusi Anda.</p>
                </div>
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-xs text-red-800 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-200">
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
                            <i data-password-icon class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-ulin-espresso cursor-pointer select-none">
                        <input type="checkbox" name="remember" value="1" class="rounded border-ulin-border text-ulin-amber focus:ring-ulin-amber">
                        <span>Ingat saya</span>
                    </label>
                    <a href="{{ route('panel.password.request') }}" class="text-ulin-espresso hover:text-ulin-amber font-medium">
                        Lupa kata sandi?
                    </a>
                </div>

                <button type="submit" class="w-full py-3 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-sm font-semibold transition-colors shadow-sm cursor-pointer">
                    Masuk
                </button>
            </form>

            {{-- Akun Peran ULin: Terkunci secara default sampai kode akses benar --}}
            <div class="space-y-4 pt-3 border-t border-ulin-border" id="role-access-section">
                <div id="role-access-gate" class="{{ ($roleCardsUnlocked ?? false) ? 'hidden' : 'space-y-3' }}">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-ulin-espresso flex items-center gap-1.5">
                            <i class="fa-solid fa-lock text-ulin-amber text-[11px]"></i>
                            <span>Akses Akun Peran ULin</span>
                        </p>
                        <span class="text-[10px] rounded-full bg-ulin-sand px-2.5 py-0.5 font-semibold text-ulin-espresso">Terkunci</span>
                    </div>
                    <p class="text-[11px] text-ulin-muted">Masukkan kode akses untuk membuka daftar akun cepat peran ULin.</p>

                    <form method="POST" action="{{ route('panel.login.unlock-role-cards') }}" id="role-access-unlock-form" class="flex flex-col sm:flex-row gap-2">
                        @csrf
                        <div class="relative flex-1 flex items-center">
                            <input
                                id="role-access-code"
                                name="access_code"
                                type="password"
                                required
                                autocomplete="off"
                                placeholder="Masukkan kode akses..."
                                class="w-full rounded-xl border border-ulin-border bg-ulin-card pl-3.5 pr-10 py-2.5 text-xs text-ulin-espresso placeholder:text-ulin-muted/60 focus:outline-none focus:ring-2 focus:ring-ulin-amber"
                            >
                            <button
                                type="button"
                                data-password-toggle="role-access-code"
                                aria-label="Tampilkan atau sembunyikan kode akses"
                                aria-pressed="false"
                                class="absolute right-2.5 p-1 rounded-lg text-ulin-espresso/75 hover:text-ulin-amber hover:bg-ulin-sand/60 cursor-pointer"
                            >
                                <i data-password-icon class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>
                        <button type="submit" id="role-access-submit-btn"
                                class="shrink-0 rounded-xl bg-ulin-espresso dark:bg-ulin-amber hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover px-4 py-2.5 text-xs font-semibold text-[#FAF6F0] transition-colors cursor-pointer">
                            Buka Akun Peran
                        </button>
                    </form>

                    <p id="role-access-error"
                       class="{{ $errors->has('access_code') ? '' : 'hidden' }} rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-[11px] text-red-800 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-200">
                        {{ $errors->first('access_code') }}
                    </p>
                </div>

                <div id="role-cards-panel" class="{{ ($roleCardsUnlocked ?? false) && ! empty($accounts) ? 'space-y-4' : 'hidden space-y-4' }}">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold text-ulin-espresso flex items-center gap-1.5">
                                <i class="fa-solid fa-unlock text-emerald-600 dark:text-emerald-400 text-[11px]"></i>
                                <span>Akun Peran ULin</span>
                            </p>
                            <span class="text-[11px] text-ulin-muted">Klik peran untuk isi otomatis</span>
                        </div>
                        <form method="POST" action="{{ route('panel.login.lock-role-cards') }}" id="role-access-lock-form">
                            @csrf
                            <button type="submit" class="rounded-lg border border-ulin-border bg-ulin-card hover:border-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso cursor-pointer">
                                <i class="fa-solid fa-lock mr-1"></i>Kunci
                            </button>
                        </form>
                    </div>

                    <div id="role-cards-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @if (($roleCardsUnlocked ?? false) && ! empty($accounts))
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
                        @endif
                    </div>

                    <p id="demo-status-text" class="hidden text-xs text-ulin-amber font-medium text-center"></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const bindRoleCardButtons = () => {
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
                    window.ulinToast?.(`Akun ${roleLabel} siap dipakai. Tekan Masuk untuk melanjutkan.`);
                }
            });
        });
    };

    bindRoleCardButtons();

    const unlockForm = document.getElementById('role-access-unlock-form');
    const gateEl = document.getElementById('role-access-gate');
    const panelEl = document.getElementById('role-cards-panel');
    const gridEl = document.getElementById('role-cards-grid');
    const errEl = document.getElementById('role-access-error');
    const codeInput = document.getElementById('role-access-code');
    const submitBtn = document.getElementById('role-access-submit-btn');

    unlockForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const codeVal = codeInput?.value?.trim() || '';
        if (!codeVal) {
            if (errEl) {
                errEl.textContent = 'Kode akses wajib diisi.';
                errEl.classList.remove('hidden');
            }
            codeInput?.focus();
            return;
        }

        if (submitBtn) submitBtn.disabled = true;
        errEl?.classList.add('hidden');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        try {
            const res = await fetch(unlockForm.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ access_code: codeVal }),
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok || !data.ok) {
                if (errEl) {
                    errEl.textContent = data.message || 'Kode akses tidak valid. Akun Peran ULin tetap disembunyikan.';
                    errEl.classList.remove('hidden');
                }
                if (codeInput) codeInput.focus();
                return;
            }

            if (gridEl && Array.isArray(data.accounts)) {
                gridEl.innerHTML = '';
                data.accounts.forEach((acc) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('data-fill-account', '');
                    btn.setAttribute('data-email', acc.email || '');
                    btn.setAttribute('data-password', acc.password_plain || '');
                    btn.setAttribute('data-role', `${acc.name || ''} (${acc.role || ''})`);
                    btn.className = 'text-left rounded-xl border border-ulin-border bg-ulin-card hover:border-ulin-amber px-3 py-2 transition-colors cursor-pointer';

                    const top = document.createElement('div');
                    top.className = 'flex items-center justify-between gap-2';
                    const roleSpan = document.createElement('span');
                    roleSpan.className = 'text-xs font-bold text-ulin-espresso';
                    roleSpan.textContent = acc.role || '';
                    const initSpan = document.createElement('span');
                    initSpan.className = 'text-[10px] px-2 py-0.5 rounded-full bg-ulin-sand text-ulin-espresso font-semibold';
                    initSpan.textContent = acc.initials || '';
                    top.append(roleSpan, initSpan);

                    const emailP = document.createElement('p');
                    emailP.className = 'text-[11px] text-ulin-muted truncate mt-0.5';
                    emailP.textContent = acc.email || '';

                    btn.append(top, emailP);
                    gridEl.appendChild(btn);
                });
                bindRoleCardButtons();
            }

            gateEl?.classList.add('hidden');
            panelEl?.classList.remove('hidden');
            if (codeInput) codeInput.value = '';
            window.ulinToast?.(data.message || 'Daftar akun peran sudah dibuka.');
        } catch {
            if (errEl) {
                errEl.textContent = 'Gagal memverifikasi kode akses. Silakan coba lagi.';
                errEl.classList.remove('hidden');
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
});
</script>
@endpush
