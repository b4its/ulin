@extends('layouts.panel')

@section('title', 'Notifikasi · ULin')
@section('header_kicker', 'PUSAT PEMBERITAHUAN')
@section('header_title', ($isAdmin ?? false) ? 'Notifikasi & Siaran Role' : 'Riwayat Notifikasi Anda')
@section('header_subtitle', 'Daftar pemberitahuan pribadi, unit kerja, dan siaran insiden beserta status baca dan manajemen siaran.')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-ulin-border bg-ulin-card p-4">
        <form method="GET" action="{{ route('panel.notifikasi.riwayat') }}" class="flex flex-wrap items-center gap-2 text-xs">
            @if (($isAdmin ?? false) && ($selectedRole ?? 'MY') !== 'MY')
                <input type="hidden" name="role" value="{{ $selectedRole }}">
            @endif
            <select name="kategori" onchange="this.form.submit()" class="rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 font-semibold">
                <option value="ALL" @selected($selectedCategory === 'ALL')>Semua Kategori</option>
                <option value="STATUS_CHANGED" @selected($selectedCategory === 'STATUS_CHANGED')>Perubahan Status</option>
                <option value="APPROVAL_QUEUE" @selected($selectedCategory === 'APPROVAL_QUEUE')>Antrean Persetujuan</option>
                <option value="EXECUTOR_QUEUE" @selected($selectedCategory === 'EXECUTOR_QUEUE')>Penugasan Petugas</option>
                <option value="SLA_WARNING" @selected($selectedCategory === 'SLA_WARNING')>Peringatan Batas Waktu Layanan</option>
                <option value="ESCALATED" @selected($selectedCategory === 'ESCALATED')>Eskalasi Darurat</option>
                <option value="INCIDENT_BROADCAST" @selected($selectedCategory === 'INCIDENT_BROADCAST')>Siaran Insiden</option>
            </select>
            <select name="status" onchange="this.form.submit()" class="rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 font-semibold">
                <option value="all" @selected($selectedReadState === 'all')>Semua ({{ $unreadCount }} belum dibaca)</option>
                <option value="unread" @selected($selectedReadState === 'unread')>Belum Dibaca</option>
                <option value="read" @selected($selectedReadState === 'read')>Sudah Dibaca</option>
            </select>
            @if (($isAdmin ?? false) && ($selectedRole ?? 'MY') !== 'MY')
                <input type="text" data-ulin-search="admin-notif-list" placeholder="Cari notifikasi..."
                       class="w-full sm:w-52 rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('panel.notifikasi.read-all') }}">
                    @csrf
                    <button type="submit" class="rounded-xl border border-ulin-border bg-ulin-sand px-3.5 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                        <i class="fa-solid fa-check-double mr-1"></i> Tandai Semua Dibaca
                    </button>
                </form>
            @endif
            @if ($canBroadcast)
                <button type="button" id="open-create-notif-drawer"
                        class="rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-bullhorn"></i> Buat Notifikasi
                </button>
            @endif
        </div>
    </div>

    @if (($isAdmin ?? false) && !empty($roleGroups))
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('panel.notifikasi.riwayat', ['role' => 'MY', 'kategori' => $selectedCategory, 'status' => $selectedReadState]) }}"
               class="rounded-full px-3 py-1.5 text-xs font-semibold transition-colors {{ ($selectedRole ?? 'MY') === 'MY' ? 'bg-ulin-amber text-[#FAF6F0]' : 'border border-ulin-border bg-ulin-card text-ulin-espresso hover:border-ulin-amber' }}">
                Notifikasi Saya
            </a>
            <a href="{{ route('panel.notifikasi.riwayat', ['role' => 'ALL', 'kategori' => $selectedCategory, 'status' => $selectedReadState]) }}"
               class="rounded-full px-3 py-1.5 text-xs font-semibold transition-colors {{ ($selectedRole ?? 'MY') === 'ALL' ? 'bg-ulin-amber text-[#FAF6F0]' : 'border border-ulin-border bg-ulin-card text-ulin-espresso hover:border-ulin-amber' }}">
                Semua Role ({{ collect($roleGroups)->sum('count') }})
            </a>
            @foreach ($roleGroups as $rg)
                <a href="{{ route('panel.notifikasi.riwayat', ['role' => $rg['key'], 'kategori' => $selectedCategory, 'status' => $selectedReadState]) }}"
                   class="rounded-full px-3 py-1.5 text-xs font-semibold transition-colors {{ ($selectedRole ?? 'MY') === $rg['key'] ? 'bg-ulin-amber text-[#FAF6F0]' : 'border border-ulin-border bg-ulin-card text-ulin-espresso hover:border-ulin-amber' }}">
                    {{ $rg['label'] }} ({{ $rg['count'] }})
                </a>
            @endforeach
        </div>
    @endif

    @if (($isAdmin ?? false) && ($selectedRole ?? 'MY') !== 'MY')
        <div class="rounded-2xl border border-ulin-border bg-ulin-card divide-y divide-ulin-border overflow-hidden" data-ulin-list="admin-notif-list" data-per-page="4">
            @forelse ($adminNotifications as $notif)
                <div data-ulin-item class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-md bg-ulin-sand px-2 py-0.5 text-[10px] font-bold text-ulin-espresso">{{ $notif['role_label'] }}</span>
                            <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($notif['priority']) }}">{{ \App\Support\UlinPrdService::humanUrgency($notif['priority']) }}</span>
                            <span class="text-[11px] tabular-nums text-ulin-muted">{{ $notif['date_label'] }} · {{ $notif['time_label'] }}</span>
                        </div>
                        <p class="text-sm font-bold text-ulin-espresso">{{ $notif['title'] }}</p>
                        <p class="text-xs text-ulin-muted">{{ $notif['detail'] }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if (!empty($notif['action_url']))
                            <a href="{{ $notif['action_url'] }}" class="rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5 text-xs font-semibold text-ulin-amber hover:border-ulin-amber">
                                Buka Objek →
                            </a>
                        @endif
                        <button type="button"
                                data-notif-edit
                                data-action="{{ route('panel.notifikasi.update', $notif['id']) }}"
                                data-title="{{ $notif['title'] }}"
                                data-detail="{{ $notif['detail'] }}"
                                class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1.5 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                            <i class="fa-solid fa-pen-to-square text-ulin-amber"></i> Edit
                        </button>
                        <form method="POST" action="{{ route('panel.notifikasi.destroy', $notif['id']) }}"
                              data-ulin-confirm-delete="Hapus notifikasi &quot;{{ $notif['title'] }}&quot;?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-300 dark:border-rose-500/40 px-2.5 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 cursor-pointer">
                                <i class="fa-solid fa-trash-can"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-ulin-muted">
                    Belum ada notifikasi untuk role ini.
                </div>
            @endforelse
        </div>
    @else
        <div class="rounded-2xl border border-ulin-border bg-ulin-card divide-y divide-ulin-border overflow-hidden">
            @forelse ($notifications as $n)
                @php
                    $isUnread = $n->read_at === null;
                    $targetUrl = $n->action_url ?: ($n->ticket ? route('panel.pelacakan.detail', $n->ticket->ticket_code) : null);
                @endphp
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $isUnread ? 'bg-ulin-amber/5' : '' }}">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            @if ($isUnread)
                                <span class="w-2 h-2 rounded-full bg-ulin-amber shrink-0" title="Belum dibaca"></span>
                            @endif
                            <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($n->priority ?? 'MEDIUM') }}">{{ \App\Support\UlinPrdService::humanUrgency($n->priority ?? 'MEDIUM') }}</span>
                            @php
                                $scopeLabel = match (strtoupper((string) ($n->scope ?? 'PERSONAL'))) {
                                    'UNIT' => 'Unit Kerja',
                                    'ROLE' => 'Peran',
                                    'BROADCAST' => 'Siaran Umum',
                                    default => 'Pribadi',
                                };
                            @endphp
                            <span class="rounded bg-ulin-sand px-2 py-0.5 text-[10px] font-semibold text-ulin-muted">{{ $scopeLabel }}</span>
                            <span class="text-[11px] tabular-nums text-ulin-muted">
                                {{ $n->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB ({{ $n->created_at?->diffForHumans() }})
                            </span>
                        </div>
                        <p class="text-sm font-bold text-ulin-espresso">{{ \App\Support\UlinPrdService::sanitizeInformativeText($n->title) }}</p>
                        <p class="text-xs text-ulin-muted">{{ \App\Support\UlinPrdService::sanitizeInformativeText($n->message) }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($targetUrl)
                            <a href="{{ $targetUrl }}" class="rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5 text-xs font-semibold text-ulin-amber hover:border-ulin-amber">
                                Buka Objek →
                            </a>
                        @endif
                        @if ($isUnread)
                            <form method="POST" action="{{ route('panel.notifikasi.read', $n->id) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-3 py-1.5 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover cursor-pointer">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-ulin-muted">
                    Belum ada riwayat notifikasi untuk filter ini.
                </div>
            @endforelse
        </div>

        <div>
            {{ $notifications->links() }}
        </div>
    @endif
</div>

@if ($canBroadcast)
    {{-- Right Slide-Over Drawer: Buat Notifikasi / Siaran Role --}}
    <div id="create-notif-backdrop" class="hidden fixed inset-0 z-[9995] bg-black/50 backdrop-blur-[1px]"></div>
    <aside id="create-notif-drawer" role="dialog" aria-modal="true" aria-labelledby="create-notif-title"
           class="fixed inset-y-0 right-0 z-[9996] w-full max-w-md translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between shrink-0">
            <div>
                <p class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Siaran Role</p>
                <h3 id="create-notif-title" class="font-editorial text-xl">Buat Notifikasi Baru</h3>
            </div>
            <button type="button" id="create-notif-close" class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="Tutup panel buat notifikasi">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('panel.notifikasi.store') }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
            @csrf
            <div class="space-y-1.5">
                <label for="notif-title" class="block font-semibold text-ulin-espresso">Judul Pemberitahuan</label>
                <input id="notif-title" name="title" type="text" required
                       placeholder="Contoh: Siaga Kabut Asap Level Tinggi"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber">
            </div>

            <div class="space-y-1.5">
                <label for="notif-detail" class="block font-semibold text-ulin-espresso">Isi Pesan Notifikasi</label>
                <textarea id="notif-detail" name="detail" rows="3" required
                          placeholder="Tuliskan instruksi atau pemberitahuan singkat untuk role penerima..."
                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso focus:outline-none focus:ring-2 focus:ring-ulin-amber"></textarea>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-ulin-espresso">Filter Role Penerima Notifikasi</span>
                    <button type="button" id="select-all-roles-btn" class="text-[11px] font-semibold text-ulin-amber hover:underline cursor-pointer">
                        Pilih Semua Role
                    </button>
                </div>

                <div data-ulin-required-group="target_roles" data-group-message="Pilih minimal satu role penerima notifikasi terlebih dahulu." class="grid grid-cols-1 gap-2">
                    @foreach (($roles ?? []) as $rKey => $rMeta)
                        @continue($rKey === 'super_admin')
                        <label class="flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/55 px-3.5 py-2 text-xs font-medium text-ulin-espresso cursor-pointer hover:border-ulin-amber transition-colors">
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

            <div class="pt-3 flex items-center justify-end gap-3 border-t border-ulin-border/60">
                <button type="button" id="create-notif-cancel" class="px-4 py-2 rounded-full border border-ulin-border text-xs font-semibold text-ulin-espresso cursor-pointer">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-paper-plane"></i><span>Kirim Notifikasi</span>
                </button>
            </div>
        </form>
    </aside>

    {{-- Right Slide-Over Drawer: Edit Notifikasi --}}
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
    document.addEventListener('DOMContentLoaded', () => {
        const createDrawer = document.getElementById('create-notif-drawer');
        const createBackdrop = document.getElementById('create-notif-backdrop');
        const openCreate = () => {
            createBackdrop?.classList.remove('hidden');
            createDrawer?.classList.remove('translate-x-full');
        };
        const closeCreate = () => {
            createBackdrop?.classList.add('hidden');
            createDrawer?.classList.add('translate-x-full');
        };
        document.getElementById('open-create-notif-drawer')?.addEventListener('click', openCreate);
        document.getElementById('create-notif-close')?.addEventListener('click', closeCreate);
        document.getElementById('create-notif-cancel')?.addEventListener('click', closeCreate);
        createBackdrop?.addEventListener('click', closeCreate);

        document.getElementById('select-all-roles-btn')?.addEventListener('click', () => {
            document.querySelectorAll('.role-target-checkbox').forEach((cb) => {
                cb.checked = true;
            });
        });

        const editDrawer = document.getElementById('notif-edit-drawer');
        const editBackdrop = document.getElementById('notif-edit-backdrop');
        const editForm = document.getElementById('notif-edit-form');
        const editTitleInput = document.getElementById('notif-edit-title-input');
        const editDetailInput = document.getElementById('notif-edit-detail-input');
        const closeEdit = () => {
            editBackdrop?.classList.add('hidden');
            editDrawer?.classList.add('translate-x-full');
        };

        document.querySelectorAll('[data-notif-edit]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!editForm || !editDrawer) return;
                editForm.setAttribute('action', btn.getAttribute('data-action') || '');
                if (editTitleInput) editTitleInput.value = btn.getAttribute('data-title') || '';
                if (editDetailInput) editDetailInput.value = btn.getAttribute('data-detail') || '';
                editBackdrop?.classList.remove('hidden');
                editDrawer.classList.remove('translate-x-full');
            });
        });

        document.getElementById('notif-edit-close')?.addEventListener('click', closeEdit);
        document.getElementById('notif-edit-cancel')?.addEventListener('click', closeEdit);
        editBackdrop?.addEventListener('click', closeEdit);
    });
</script>
@endpush
