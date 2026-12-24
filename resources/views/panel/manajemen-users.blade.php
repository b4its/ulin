@extends('layouts.panel')

@section('title', 'Manajemen User · ULin')
@section('header_kicker', 'ADMINISTRASI PENGGUNA')
@section('header_title', 'Manajemen User')
@section('header_subtitle', 'Kelola akun aktif & nonaktif serta penetapan unit kerja tanpa menghapus riwayat operasional.')

@section('content')
    <div class="space-y-5">
        {{-- Users List --}}
        <div class="rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-editorial text-2xl text-ulin-espresso">Daftar User Sistem</h2>
                    <p class="text-xs text-ulin-muted mt-0.5">Menampilkan {{ count($users) }} akun terdaftar pada sistem.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="open-create-user-drawer"
                            class="px-4 py-2 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>Tambah User</span>
                    </button>
                    @if (config('ulin.demo_mode', false) && ! app()->isProduction())
                        <form method="POST" action="{{ route('panel.users.reset') }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full border border-ulin-border bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                                <i class="fa-solid fa-rotate-left"></i>
                                <span>Reset Data Demo</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('panel.users') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
                    <input id="user-search-input"
                           name="q"
                           type="text"
                           data-ulin-search="users-list"
                           value="{{ $query ?? '' }}"
                           placeholder="Cari nama user..."
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 pl-9 pr-4 py-2.5 text-sm text-ulin-espresso placeholder:text-ulin-muted/70 focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl bg-ulin-espresso dark:bg-ulin-amber text-[#FAF6F0] text-xs font-semibold hover:opacity-90 transition-opacity cursor-pointer">
                        Cari
                    </button>
                    @if (($query ?? '') !== '')
                        <a href="{{ route('panel.users') }}"
                           class="px-4 py-2.5 rounded-xl border border-ulin-border bg-ulin-sand text-ulin-espresso text-xs font-semibold hover:bg-ulin-sand-deep transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div id="user-list-container" class="space-y-3" data-ulin-list="users-list" data-per-page="4">
                @forelse ($users as $uKey => $user)
                    @php
                        $uid = $user['id'] ?? $uKey;
                        $uRole = $user['role_key'] ?? $uKey;
                        $isActive = (bool) ($user['is_active'] ?? true);
                    @endphp
                    <div data-user-row data-ulin-item data-user-name="{{ strtolower($user['name'].' '.$user['email']) }}" class="rounded-2xl border border-ulin-border bg-ulin-cream/55 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $isActive ? '' : 'opacity-70' }}">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="w-10 h-10 rounded-full bg-ulin-espresso text-ulin-cream text-xs font-bold flex items-center justify-center shrink-0">
                                {{ $user['initials'] }}
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-bold text-ulin-espresso truncate">{{ $user['name'] }}</p>
                                    @if (! $isActive)
                                        <span class="rounded bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-[#B42318]">Nonaktif</span>
                                    @endif
                                </div>
                                <p class="text-xs text-ulin-muted truncate">{{ $user['email'] }}</p>
                                <p class="text-[11px] text-ulin-muted mt-0.5 truncate">{{ $user['unit'] }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($isActive)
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

                                <button type="button"
                                        data-edit-user
                                        data-action="{{ route('panel.users.update', $uid) }}"
                                        data-name="{{ $user['name'] }}"
                                        data-email="{{ $user['email'] }}"
                                        data-unit="{{ $user['unit'] }}"
                                        data-unit-id="{{ $user['unit_id'] ?? '' }}"
                                        data-role="{{ $uRole }}"
                                        title="Edit user"
                                        aria-label="Edit {{ $user['name'] }}"
                                        class="w-8 h-8 rounded-full border border-ulin-border text-ulin-espresso hover:border-ulin-amber hover:text-ulin-amber flex items-center justify-center transition-colors cursor-pointer">
                                    <i class="fa-solid fa-pen-to-square text-xs"></i>
                                </button>

                                @if ($uRole !== 'super_admin')
                                    <form method="POST" action="{{ route('panel.users.destroy', $uid) }}"
                                          data-ulin-confirm-delete="Nonaktifkan user {{ $user['name'] }}? Riwayat operasional tetap tersimpan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                title="Nonaktifkan user (riwayat tetap tersimpan)"
                                                aria-label="Nonaktifkan {{ $user['name'] }}"
                                                class="w-8 h-8 rounded-full border border-red-300/60 text-[#B42318] hover:bg-red-500/10 flex items-center justify-center transition-colors cursor-pointer">
                                            <i class="fa-solid fa-user-slash text-xs"></i>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <form method="POST" action="{{ route('panel.users.reactivate', $uid) }}">
                                    @csrf
                                    <button type="submit" class="rounded-full border border-[#067647] dark:border-emerald-500/50 px-3 py-1.5 text-xs font-semibold text-[#067647] dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-500/15 cursor-pointer">
                                        Aktifkan Kembali
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-ulin-border bg-ulin-cream/50 p-6 text-center text-xs text-ulin-muted">
                        Tidak ada user yang cocok dengan pencarian tersebut.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Create User Slide-Over Drawer (Right) --}}
    <div id="create-user-backdrop" class="hidden fixed inset-0 z-[9995] bg-black/50 backdrop-blur-[1px]"></div>
    <aside id="create-user-drawer" role="dialog" aria-modal="true" aria-labelledby="create-user-title"
           class="fixed inset-y-0 right-0 z-[9996] w-full max-w-md translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between shrink-0">
            <div>
                <p class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Manajemen User</p>
                <h3 id="create-user-title" class="font-editorial text-xl">Tambah User Baru</h3>
            </div>
            <button type="button" id="create-user-close" class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="Tutup panel tambah user">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('panel.users.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5">
            @csrf
            <div class="space-y-1">
                <label for="user-name" class="block text-xs font-semibold text-ulin-espresso">Nama Lengkap</label>
                <input id="user-name" name="name" type="text" required value="{{ old('name') }}" placeholder="Contoh: Budi Santoso"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>
            <div class="space-y-1">
                <label for="user-email" class="block text-xs font-semibold text-ulin-espresso">Email Institusi</label>
                <input id="user-email" name="email" type="email" required value="{{ old('email') }}" placeholder="budi@ulin.b4its.cloud"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>
            <div class="space-y-1">
                <label for="user-unit-id" class="block text-xs font-semibold text-ulin-espresso">Unit Organisasi (Opsional)</label>
                <select id="user-unit-id" name="unit_id" class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
                    <option value="">-- Umum / Tidak terikat unit --</option>
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label for="user-unit" class="block text-xs font-semibold text-ulin-espresso">Label Unit / Bagian</label>
                <input id="user-unit" name="unit" type="text" required value="{{ old('unit') }}" placeholder="Unit Kesehatan Kampus"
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
            <div class="pt-3 flex items-center justify-end gap-3 border-t border-ulin-border/60">
                <button type="button" id="create-user-cancel" class="px-4 py-2 rounded-full border border-ulin-border text-xs font-semibold text-ulin-espresso cursor-pointer">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer inline-flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i><span>Simpan User</span>
                </button>
            </div>
        </form>
    </aside>

    {{-- Edit User Slide-Over Drawer (Right) --}}
    <div id="edit-user-backdrop" class="hidden fixed inset-0 z-[9995] bg-black/50 backdrop-blur-[1px]"></div>
    <aside id="edit-user-modal" role="dialog" aria-modal="true" aria-labelledby="edit-user-title"
           class="fixed inset-y-0 right-0 z-[9996] w-full max-w-md translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between shrink-0">
            <div>
                <p class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Manajemen User</p>
                <h3 id="edit-user-title" class="font-editorial text-xl">Edit Data User</h3>
            </div>
            <button type="button" id="edit-user-close" class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="Tutup panel edit user">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="edit-user-form" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5">
            @csrf
            @method('PUT')
            <div class="space-y-1">
                <label for="edit-user-name" class="block text-xs font-semibold text-ulin-espresso">Nama Lengkap</label>
                <input id="edit-user-name" name="name" type="text" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
            </div>
            <div class="space-y-1">
                <label for="edit-user-email" class="block text-xs font-semibold text-ulin-espresso">Email</label>
                <input id="edit-user-email" name="email" type="email" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
            </div>
            <div class="space-y-1">
                <label for="edit-user-unit-id" class="block text-xs font-semibold text-ulin-espresso">Unit Organisasi</label>
                <select id="edit-user-unit-id" name="unit_id" class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
                    <option value="">-- Umum --</option>
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label for="edit-user-unit" class="block text-xs font-semibold text-ulin-espresso">Label Unit / Bagian</label>
                    <input id="edit-user-unit" name="unit" type="text" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
                </div>
                <div class="space-y-1">
                    <label for="edit-user-role" class="block text-xs font-semibold text-ulin-espresso">Peran (Role)</label>
                    <select id="edit-user-role" name="role_key" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
                        @foreach ($roles as $rKey => $rMeta)
                            <option value="{{ $rKey }}">{{ $rMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="space-y-1">
                <label for="edit-user-password" class="block text-xs font-semibold text-ulin-espresso">Kata Sandi Baru (Opsional)</label>
                <input id="edit-user-password" name="password" type="password" minlength="6" placeholder="Kosongkan jika tidak diubah" class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
            </div>
            <div class="pt-3 flex items-center justify-end gap-3 border-t border-ulin-border/60">
                <button type="button" id="edit-user-cancel" class="px-4 py-2 rounded-full border border-ulin-border text-xs font-semibold text-ulin-espresso cursor-pointer">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </aside>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const createBtn = document.getElementById('open-create-user-drawer');
        const createDrawer = document.getElementById('create-user-drawer');
        const createBackdrop = document.getElementById('create-user-backdrop');
        const createClose = document.getElementById('create-user-close');
        const createCancel = document.getElementById('create-user-cancel');

        const openCreate = () => {
            createBackdrop?.classList.remove('hidden');
            createDrawer?.classList.remove('translate-x-full');
        };
        const closeCreate = () => {
            createBackdrop?.classList.add('hidden');
            createDrawer?.classList.add('translate-x-full');
        };
        createBtn?.addEventListener('click', openCreate);
        createClose?.addEventListener('click', closeCreate);
        createCancel?.addEventListener('click', closeCreate);
        createBackdrop?.addEventListener('click', closeCreate);

        const modal = document.getElementById('edit-user-modal');
        const backdrop = document.getElementById('edit-user-backdrop');
        const form = document.getElementById('edit-user-form');
        const closeBtn = document.getElementById('edit-user-close');
        const cancelBtn = document.getElementById('edit-user-cancel');

        const nameInput = document.getElementById('edit-user-name');
        const emailInput = document.getElementById('edit-user-email');
        const unitInput = document.getElementById('edit-user-unit');
        const unitIdSelect = document.getElementById('edit-user-unit-id');
        const roleSelect = document.getElementById('edit-user-role');
        const passInput = document.getElementById('edit-user-password');

        document.querySelectorAll('[data-edit-user]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!form || !modal) return;
                form.setAttribute('action', btn.getAttribute('data-action') || '');
                if (nameInput) nameInput.value = btn.getAttribute('data-name') || '';
                if (emailInput) emailInput.value = btn.getAttribute('data-email') || '';
                if (unitInput) unitInput.value = btn.getAttribute('data-unit') || '';
                if (unitIdSelect) {
                    unitIdSelect.value = btn.getAttribute('data-unit-id') || '';
                    unitIdSelect.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (roleSelect) {
                    roleSelect.value = btn.getAttribute('data-role') || 'pemohon';
                    roleSelect.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (passInput) passInput.value = '';
                backdrop?.classList.remove('hidden');
                modal.classList.remove('translate-x-full');
            });
        });

        const closeModal = () => {
            backdrop?.classList.add('hidden');
            modal?.classList.add('translate-x-full');
        };
        closeBtn?.addEventListener('click', closeModal);
        cancelBtn?.addEventListener('click', closeModal);
        backdrop?.addEventListener('click', closeModal);
    });
</script>
@endpush
