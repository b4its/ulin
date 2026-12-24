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

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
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
                            <details class="border-t border-ulin-border/50 pt-1.5 text-[11px]">
                                <summary class="cursor-pointer font-semibold text-ulin-amber hover:underline">Edit / Hapus (Admin)</summary>
                                <form method="POST" action="{{ route('panel.notifikasi.update', $notif['id']) }}" class="mt-2 space-y-1.5">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="title" value="{{ $notif['title'] }}" required class="w-full rounded-lg border border-ulin-border bg-ulin-card px-2 py-1 text-xs text-ulin-espresso">
                                    <textarea name="detail" rows="2" required class="w-full rounded-lg border border-ulin-border bg-ulin-card px-2 py-1 text-xs text-ulin-espresso">{{ $notif['detail'] }}</textarea>
                                    <button type="submit" class="rounded-lg bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer">Simpan</button>
                                </form>
                                <form method="POST" action="{{ route('panel.notifikasi.destroy', $notif['id']) }}" class="mt-1" onsubmit="return confirm('Hapus notifikasi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-300 dark:border-rose-500/40 px-2.5 py-1 text-[11px] font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 cursor-pointer">Hapus</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-ulin-muted">Belum ada notifikasi.</p>
                @endforelse
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('select-all-roles-btn')?.addEventListener('click', () => {
        document.querySelectorAll('.role-target-checkbox').forEach((cb) => {
            cb.checked = true;
        });
    });
</script>
@endpush
