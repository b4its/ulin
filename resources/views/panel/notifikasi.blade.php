@extends('layouts.panel')

@section('title', 'Buat Notifikasi · ULin')
@section('header_kicker', 'ULIN / NOTIFIKASI')
@section('header_title', 'Buat Notifikasi')
@section('header_subtitle', 'Kirim pemberitahuan darurat dan filter siapa saja role yang menerimanya.')

@section('content')
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-7 rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-7 space-y-5">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-ulin-amber/15 text-ulin-amber flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-bullhorn text-base"></i>
                </span>
                <div>
                    <h2 class="font-editorial text-2xl text-ulin-espresso">Kirim Pemberitahuan Role</h2>
                    <p class="text-xs text-ulin-muted mt-0.5">Notifikasi bersifat informasional dan langsung muncul pada ikon lonceng role target.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('panel.notifikasi.store') }}" class="space-y-4">
                @csrf

                <div class="space-y-1.5">
                    <label for="notif-title" class="block text-xs font-semibold text-ulin-espresso">Judul Pemberitahuan</label>
                    <input id="notif-title" name="title" type="text" required
                           placeholder="Contoh: Siaga Kabut Asap Level Tinggi"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-4 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
                </div>

                <div class="space-y-1.5">
                    <label for="notif-detail" class="block text-xs font-semibold text-ulin-espresso">Isi Pesan Notifikasi</label>
                    <textarea id="notif-detail" name="detail" rows="3" required
                              placeholder="Tuliskan instruksi atau pemberitahuan singkat untuk role penerima..."
                              class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-4 py-3 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber"></textarea>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-ulin-espresso">Filter Role Penerima Notifikasi</span>
                        <button type="button" id="select-all-roles-btn" class="text-[11px] font-semibold text-ulin-amber hover:underline cursor-pointer">
                            Pilih Semua Role
                        </button>
                    </div>

                    <div data-ulin-required-group="target_roles" data-group-message="Pilih minimal satu role penerima notifikasi terlebih dahulu." class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($roles as $rKey => $rMeta)
                            <label class="flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/55 px-3.5 py-2.5 text-xs font-medium text-ulin-espresso cursor-pointer hover:border-ulin-amber transition-colors">
                                <span class="flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-full bg-ulin-espresso text-ulin-cream text-[10px] font-bold flex items-center justify-center">
                                        {{ $rMeta['initials'] }}
                                    </span>
                                    <span>{{ $rMeta['label'] }}</span>
                                </span>
                                <input type="checkbox"
                                       name="target_roles[]"
                                       value="{{ $rKey }}"
                                       @checked($rKey === 'pemohon' || $rKey === 'petugas')
                                       class="role-target-checkbox w-4 h-4 rounded border-ulin-border text-ulin-amber focus:ring-ulin-amber">
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Kirim Notifikasi</span>
                    </button>
                </div>
            </form>
        </div>

        <aside class="lg:col-span-5 rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-6 space-y-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-editorial text-xl text-ulin-espresso">
                        {{ ($isPimpinan ?? false) ? 'Notifikasi Sistem per Role' : 'Notifikasi Aktif Anda' }}
                    </h3>
                    @if ($isPimpinan ?? false)
                        <p class="text-[11px] text-ulin-muted">Pembagian notifikasi terstruktur berdasarkan role &amp; waktu kejadian.</p>
                    @endif
                </div>
                <input type="text" data-ulin-search="notif-list" placeholder="Cari notifikasi..."
                       class="w-full sm:w-44 rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-1.5 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
            </div>

            @if (($isPimpinan ?? false) && !empty($roleGroups))
                <div class="flex flex-wrap gap-1.5">
                    <a href="{{ route('panel.notifikasi', ['role' => 'ALL']) }}"
                       class="rounded-full px-2.5 py-1 text-[11px] font-semibold transition-colors {{ ($selectedRole ?? 'ALL') === 'ALL' ? 'bg-ulin-amber text-[#FAF6F0]' : 'border border-ulin-border bg-ulin-cream text-ulin-espresso hover:border-ulin-amber' }}">
                        Semua Role ({{ collect($roleGroups)->sum('count') }})
                    </a>
                    @foreach ($roleGroups as $rg)
                        <a href="{{ route('panel.notifikasi', ['role' => $rg['key']]) }}"
                           class="rounded-full px-2.5 py-1 text-[11px] font-semibold transition-colors {{ ($selectedRole ?? 'ALL') === $rg['key'] ? 'bg-ulin-amber text-[#FAF6F0]' : 'border border-ulin-border bg-ulin-cream text-ulin-espresso hover:border-ulin-amber' }}">
                            {{ $rg['label'] }} ({{ $rg['count'] }})
                        </a>
                    @endforeach
                </div>
            @endif

            @php
                $displayNotifs = ($isPimpinan ?? false) ? ($adminNotifications ?? collect()) : collect($myNotifications);
            @endphp

            <div class="space-y-2.5" data-ulin-list="notif-list" data-per-page="4">
                @forelse ($displayNotifs as $notif)
                    <div data-ulin-item class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if (!empty($notif['role_label']))
                                    <span class="rounded-md bg-ulin-sand px-2 py-0.5 text-[10px] font-bold text-ulin-espresso">{{ $notif['role_label'] }}</span>
                                @endif
                                @if (!empty($notif['priority']))
                                    <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($notif['priority']) }}">{{ \App\Support\UlinPrdService::humanUrgency($notif['priority']) }}</span>
                                @endif
                            </div>
                            <span class="text-[10px] tabular-nums text-ulin-muted whitespace-nowrap">
                                {{ $notif['date_label'] ?? '' }}{{ !empty($notif['time_label']) ? ' · '.$notif['time_label'] : ($notif['time'] ?? '') }}
                            </span>
                        </div>
                        <p class="text-xs font-bold text-ulin-espresso">{{ $notif['title'] }}</p>
                        <p class="text-xs text-ulin-muted leading-snug">{{ $notif['detail'] }}</p>
                        @if (($isPimpinan ?? \App\Support\UlinAuthService::isAdmin()) && !empty($notif['id']))
                            <div class="flex items-center justify-end gap-2 border-t border-ulin-border/50 pt-2 text-[11px]">
                                <button type="button"
                                        data-notif-edit
                                        data-action="{{ route('panel.notifikasi.update', $notif['id']) }}"
                                        data-title="{{ $notif['title'] }}"
                                        data-detail="{{ $notif['detail'] }}"
                                        class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1 font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                    <i class="fa-solid fa-pen-to-square text-ulin-amber"></i> Edit
                                </button>
                                <form method="POST" action="{{ route('panel.notifikasi.destroy', $notif['id']) }}"
                                      data-ulin-confirm-delete="Hapus notifikasi &quot;{{ $notif['title'] }}&quot;?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-300 dark:border-rose-500/40 px-2.5 py-1 font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 cursor-pointer">
                                        <i class="fa-solid fa-trash-can"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-ulin-muted">Belum ada notifikasi.</p>
                @endforelse
            </div>
        </aside>
    </div>

    @if ($isPimpinan ?? \App\Support\UlinAuthService::isAdmin())
        <div id="notif-edit-backdrop" class="hidden fixed inset-0 z-[9995] bg-black/50 backdrop-blur-[1px]"></div>
        <aside id="notif-edit-drawer" role="dialog" aria-modal="true" aria-labelledby="notif-edit-title"
               class="fixed inset-y-0 right-0 z-[9996] w-full max-w-md translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
            <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between shrink-0">
                <div>
                    <p class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Manajemen Notifikasi</p>
                    <h3 id="notif-edit-title" class="font-editorial text-xl">Edit Notifikasi</h3>
                </div>
                <button type="button" id="notif-edit-close" class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="Tutup panel edit notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form id="notif-edit-form" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                @method('PUT')
                <div class="space-y-1">
                    <label class="block font-semibold text-ulin-espresso">Judul Notifikasi</label>
                    <input id="notif-edit-title-input" type="text" name="title" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
                </div>
                <div class="space-y-1">
                    <label class="block font-semibold text-ulin-espresso">Isi Pesan</label>
                    <textarea id="notif-edit-detail-input" name="detail" rows="4" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso"></textarea>
                </div>
                <div class="pt-3 flex items-center justify-end gap-3 border-t border-ulin-border/60">
                    <button type="button" id="notif-edit-cancel" class="px-4 py-2 rounded-full border border-ulin-border text-xs font-semibold text-ulin-espresso cursor-pointer">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </aside>
    @endif
@endsection

@push('scripts')
<script>
    document.getElementById('select-all-roles-btn')?.addEventListener('click', () => {
        document.querySelectorAll('.role-target-checkbox').forEach((cb) => {
            cb.checked = true;
        });
    });

    document.addEventListener('DOMContentLoaded', () => {
        const drawer = document.getElementById('notif-edit-drawer');
        const backdrop = document.getElementById('notif-edit-backdrop');
        const form = document.getElementById('notif-edit-form');
        const titleInput = document.getElementById('notif-edit-title-input');
        const detailInput = document.getElementById('notif-edit-detail-input');

        const closeDrawer = () => {
            backdrop?.classList.add('hidden');
            drawer?.classList.add('translate-x-full');
        };

        document.querySelectorAll('[data-notif-edit]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!form || !drawer) return;
                form.setAttribute('action', btn.getAttribute('data-action') || '');
                if (titleInput) titleInput.value = btn.getAttribute('data-title') || '';
                if (detailInput) detailInput.value = btn.getAttribute('data-detail') || '';
                backdrop?.classList.remove('hidden');
                drawer.classList.remove('translate-x-full');
            });
        });

        document.getElementById('notif-edit-close')?.addEventListener('click', closeDrawer);
        document.getElementById('notif-edit-cancel')?.addEventListener('click', closeDrawer);
        backdrop?.addEventListener('click', closeDrawer);
    });
</script>
@endpush
