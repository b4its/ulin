@extends('layouts.panel')

@section('title', 'Pengaturan Sistem · ULin')
@section('header_kicker', 'ADMINISTRASI SISTEM')
@section('header_title', 'Pengaturan Sistem & Kebijakan')
@section('header_subtitle', 'Konfigurasi tampilan global, unit organisasi, kategori layanan, dan kebijakan operasional.')

@section('content')
@php
    $activeTab = in_array(($tab ?? 'tampilan'), ['tampilan', 'unit', 'kategori', 'operasional', 'pertimbangan'], true) ? $tab : 'tampilan';
    $sectionOptions = [
        'tampilan' => ['label' => 'Tampilan & Suara', 'icon' => 'fa-solid fa-sliders'],
        'unit' => ['label' => 'Unit Organisasi', 'icon' => 'fa-solid fa-building'],
        'kategori' => ['label' => 'Kategori Layanan', 'icon' => 'fa-solid fa-layer-group'],
        'operasional' => ['label' => 'Kebijakan & Penjadwal', 'icon' => 'fa-solid fa-gear'],
        'pertimbangan' => ['label' => 'AI Sari & Pertimbangan (' . ($considerationStats['total'] ?? 0) . ')', 'icon' => 'fa-solid fa-robot'],
    ];
@endphp
<div class="space-y-5">
    {{-- Horizontal Tab Bar inside Pengaturan Sistem --}}
    <nav id="pengaturan-section-tabs" aria-label="Navigasi bagian pengaturan sistem"
         class="flex items-center gap-1 border-b border-ulin-border overflow-x-auto">
        @foreach ($sectionOptions as $sKey => $sMeta)
            @php $isActiveTab = $activeTab === $sKey; @endphp
            <a href="{{ route('panel.pengaturan', ['tab' => $sKey]) }}"
               aria-current="{{ $isActiveTab ? 'page' : 'false' }}"
               class="inline-flex items-center gap-2 whitespace-nowrap px-4 py-2.5 text-xs transition-colors rounded-t-xl border-b-2 -mb-px {{ $isActiveTab ? 'border-ulin-amber bg-ulin-amber/10 text-ulin-amber font-bold' : 'border-transparent text-ulin-muted hover:text-ulin-espresso hover:bg-ulin-sand/50 font-semibold' }}">
                <i class="{{ $sMeta['icon'] }} text-[12px]"></i>
                <span>{{ $sMeta['label'] }}</span>
            </a>
        @endforeach
    </nav>

    @if ($activeTab === 'unit')
        {{-- Unit Organisasi (CRUD + Search + Pagination > 4) --}}
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-editorial text-xl text-ulin-espresso">Unit Organisasi</h2>
                    <p class="text-xs text-ulin-muted mt-0.5">Daftar unit kerja pelaksana di instansi yang bertanggung jawab menangani permohonan layanan sesuai bidangnya.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative w-full sm:w-56">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
                        <input type="text" data-ulin-search="pengaturan-units" placeholder="Cari kode atau nama unit..."
                               class="w-full rounded-xl border border-ulin-border bg-ulin-cream pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                    </div>
                    <button type="button"
                            data-pengaturan-unit-create
                            data-action="{{ route('panel.pengaturan.unit') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer shrink-0">
                        <i class="fa-solid fa-plus"></i> Tambah Unit
                    </button>
                </div>
            </div>

            <div class="divide-y divide-ulin-border text-xs" data-ulin-list="pengaturan-units" data-per-page="4">
                @foreach ($units as $u)
                    <div data-ulin-item class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-ulin-espresso">{{ $u->name }} <span class="font-mono text-ulin-amber">({{ $u->code }})</span></p>
                            <p class="text-ulin-muted mt-0.5">{{ $u->description ?: 'Tidak ada deskripsi tambahan.' }}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    data-pengaturan-unit-edit
                                    data-action="{{ route('panel.pengaturan.unit.update', $u->id) }}"
                                    data-code="{{ $u->code }}"
                                    data-name="{{ $u->name }}"
                                    data-description="{{ $u->description }}"
                                    class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-cream px-3 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                <i class="fa-solid fa-pen-to-square text-ulin-amber"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('panel.pengaturan.unit.destroy', $u->id) }}"
                                  data-ulin-confirm-delete="Hapus unit {{ $u->name }} ({{ $u->code }})?" class="shrink-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-300 dark:border-rose-500/40 px-3 py-1.5 text-[11px] font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 cursor-pointer">
                                    <i class="fa-solid fa-trash-can"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($activeTab === 'kategori')
        {{-- Kategori Layanan (CRUD + Search + Pagination > 4) --}}
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-editorial text-xl text-ulin-espresso">Kategori Layanan</h2>
                    <p class="text-xs text-ulin-muted mt-0.5">Jenis layanan darurat yang dapat dipilih pemohon dan otomatis diarahkan ke Unit Organisasi penanggung jawabnya.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative w-full sm:w-56">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
                        <input type="text" data-ulin-search="pengaturan-categories" placeholder="Cari kategori atau unit..."
                               class="w-full rounded-xl border border-ulin-border bg-ulin-cream pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                    </div>
                    <button type="button"
                            data-pengaturan-category-create
                            data-action="{{ route('panel.pengaturan.category') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-ulin-amber px-4 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer shrink-0">
                        <i class="fa-solid fa-plus"></i> Tambah Kategori
                    </button>
                </div>
            </div>

            <div class="divide-y divide-ulin-border text-xs" data-ulin-list="pengaturan-categories" data-per-page="4">
                @foreach ($categories as $c)
                    <div data-ulin-item class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-ulin-espresso">{{ $c->name }}</p>
                            <p class="text-ulin-muted mt-0.5">Unit penanggung jawab: <span class="font-semibold text-ulin-espresso">{{ $c->defaultUnit?->name ?? '-' }}</span>{{ $c->description ? " · {$c->description}" : '' }}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    data-pengaturan-category-edit
                                    data-action="{{ route('panel.pengaturan.category.update', $c->id) }}"
                                    data-name="{{ $c->name }}"
                                    data-unit-id="{{ $c->default_unit_id }}"
                                    data-description="{{ $c->description }}"
                                    class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-cream px-3 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                <i class="fa-solid fa-pen-to-square text-ulin-amber"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('panel.pengaturan.category.destroy', $c->id) }}"
                                  data-ulin-confirm-delete="Hapus kategori layanan {{ $c->name }}?" class="shrink-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-300 dark:border-rose-500/40 px-3 py-1.5 text-[11px] font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 cursor-pointer">
                                    <i class="fa-solid fa-trash-can"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($activeTab === 'operasional')
        {{-- Timezone, Auto-Close 48h & Scheduler Config --}}
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-5 max-w-2xl">
            <div>
                <h2 class="font-editorial text-xl text-ulin-espresso">Kebijakan Operasional &amp; Penjadwal Batas Waktu Layanan</h2>
                <p class="text-xs text-ulin-muted">Atur zona waktu instansi dan kebijakan penutupan otomatis tiket yang menunggu konfirmasi.</p>
            </div>

            <form method="POST" action="{{ route('panel.pengaturan.operasional') }}" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="mb-1 block font-semibold text-ulin-espresso">Zona Waktu Instansi</label>
                    <select name="timezone" class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm">
                        @foreach (['Asia/Jakarta' => 'WIB (Asia/Jakarta)', 'Asia/Makassar' => 'WITA (Asia/Makassar)', 'Asia/Jayapura' => 'WIT (Asia/Jayapura)', 'UTC' => 'UTC'] as $tz => $tzLabel)
                            <option value="{{ $tz }}" @selected(($design['timezone'] ?? 'Asia/Jakarta') === $tz)>{{ $tzLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-center gap-2.5 font-semibold text-ulin-espresso cursor-pointer">
                    <input type="checkbox" name="auto_close_enabled" value="1" @checked(($design['auto_close_enabled'] ?? '1') === '1') class="h-4 w-4">
                    <span>Aktifkan penutupan otomatis oleh sistem jika pemohon tidak menyanggah</span>
                </label>

                <div>
                    <label for="ops-auto-close-hours" class="mb-1 block font-semibold text-ulin-espresso">Batas Waktu Auto-Close (Jam)</label>
                    <input id="ops-auto-close-hours" type="number" name="auto_close_hours" required min="12" max="336" value="{{ $design['auto_close_hours'] ?? 48 }}"
                           class="w-32 rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2 text-sm tabular-nums">
                </div>

                <div class="rounded-xl border border-ulin-border bg-ulin-cream/70 p-3.5 space-y-1 text-[11px] text-ulin-muted">
                    <p class="font-bold text-ulin-espresso">Perintah Penjadwal Laravel (Shared Hosting Cron):</p>
                    <code class="block font-mono text-ulin-amber">* * * * * cd /path/to/ulin && php artisan schedule:run >> /dev/null 2>&1</code>
                    <p>Job terjadwal <code>ulin:process-sla</code> berjalan tiap 5 menit untuk mengevaluasi batas waktu layanan, eskalasi darurat, pengingat konfirmasi, dan penutupan otomatis secara idempoten.</p>
                </div>

                <button type="submit" class="rounded-full bg-ulin-amber px-6 py-2.5 text-xs font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                    Simpan Kebijakan Operasional
                </button>
            </form>
        </div>
    @elseif ($activeTab === 'pertimbangan')
        {{-- AI Sari Document Inspection Policy & Bulk Reject "Perlu Dipertimbangkan" --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">
            <div class="lg:col-span-5 rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-5">
                <div>
                    <h2 class="font-editorial text-xl text-ulin-espresso flex items-center gap-2">
                        <i class="fa-solid fa-robot text-ulin-amber"></i> Kebijakan Pemeriksaan AI Sari
                    </h2>
                    <p class="text-xs text-ulin-muted mt-1">
                        Asisten AI Sari memeriksa dokumen atau gambar bukti saat pemohon mengajukan permohonan atau melaporkan insiden baru. Jika belum sesuai, item langsung ditandai <strong>Perlu Dipertimbangkan</strong>.
                    </p>
                </div>

                <form method="POST" action="{{ route('panel.pengaturan.pertimbangan.policy') }}" class="space-y-4 text-xs">
                    @csrf
                    <div>
                        <label for="ai_review_default_status" class="mb-1.5 block font-semibold text-ulin-espresso">Status Default Pengajuan &amp; Laporan</label>
                        <select id="ai_review_default_status" name="ai_review_default_status" data-searchable-select="Pilih kebijakan default AI Sari..."
                                class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-xs text-ulin-espresso">
                            <option value="PERLU_DIPERTIMBANGKAN" @selected(($design['ai_review_default_status'] ?? 'PERLU_DIPERTIMBANGKAN') === 'PERLU_DIPERTIMBANGKAN')>
                                Perlu Dipertimbangkan (Default · Wajib Lolos Cek AI Sari)
                            </option>
                            <option value="LOLOS_JIKA_TANPA_MASALAH" @selected(($design['ai_review_default_status'] ?? 'PERLU_DIPERTIMBANGKAN') === 'LOLOS_JIKA_TANPA_MASALAH')>
                                Longgar (Tandai Perlu Dipertimbangkan Jika Dokumen Tidak Sesuai)
                            </option>
                        </select>
                        <p class="mt-1.5 text-[11px] text-ulin-muted">Secara default, seluruh pengajuan/laporan tanpa verifikasi dokumen yang sesuai ditandai <strong>Perlu Dipertimbangkan</strong>.</p>
                    </div>

                    <button type="submit" class="rounded-full bg-ulin-amber px-5 py-2.5 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                        Simpan Kebijakan AI Sari
                    </button>
                </form>

                <div class="border-t border-ulin-border pt-4 space-y-3">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300">
                            <i class="fa-solid fa-ban mr-1"></i> Tolak Massal "Perlu Dipertimbangkan"
                        </h3>
                        <p class="text-[11px] text-ulin-muted mt-0.5">
                            Saat ini terdapat <strong>{{ $considerationStats['total'] ?? 0 }}</strong> item aktif ({{ $considerationStats['tickets'] ?? 0 }} permohonan layanan, {{ $considerationStats['reports'] ?? 0 }} laporan kejadian) yang bertanda <strong>Perlu Dipertimbangkan</strong>.
                        </p>
                    </div>

                    <form method="POST"
                          action="{{ route('panel.pengaturan.reject-consideration') }}"
                          data-ulin-confirm-delete="Tolak seluruh {{ $considerationStats['total'] ?? 0 }} pengajuan dan laporan yang saat ini bertanda Perlu Dipertimbangkan?"
                          data-ulin-confirm-title="Konfirmasi Penolakan Massal"
                          data-ulin-confirm-btn="Ya, Tolak Semua"
                          class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label for="bulk_rejection_reason" class="mb-1 block font-semibold text-ulin-espresso">Alasan Penolakan Massal *</label>
                            <textarea id="bulk_rejection_reason" name="rejection_reason" required rows="2"
                                      placeholder="Alasan penolakan untuk pemohon..."
                                      class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">Ditolak massal melalui Pengaturan Sistem karena berstatus Perlu Dipertimbangkan dan dokumen belum sesuai hasil pemeriksaan AI Sari.</textarea>
                        </div>
                        <button type="submit"
                                id="pengaturan-reject-all-consideration-btn"
                                @disabled(($considerationStats['total'] ?? 0) === 0)
                                class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-rose-700 hover:bg-rose-800 disabled:opacity-50 px-5 py-2.5 text-xs font-semibold text-white cursor-pointer">
                            <i class="fa-solid fa-circle-xmark"></i>
                            <span>Tolak Semua yang Perlu Pertimbangan ({{ $considerationStats['total'] ?? 0 }})</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="lg:col-span-7 rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-editorial text-xl text-ulin-espresso">Daftar Antrean "Perlu Dipertimbangkan"</h2>
                        <p class="text-xs text-ulin-muted mt-0.5">Pengajuan &amp; laporan kejadian aktif yang belum lolos pemeriksaan dokumen AI Sari.</p>
                    </div>
                    <div class="relative w-full sm:w-56">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
                        <input type="text" data-ulin-search="pengaturan-pertimbangan" placeholder="Cari kode, judul, pemohon..."
                               class="w-full rounded-xl border border-ulin-border bg-ulin-cream pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                    </div>
                </div>

                <div class="divide-y divide-ulin-border text-xs" data-ulin-list="pengaturan-pertimbangan" data-per-page="4">
                    @forelse ($considerationItems ?? collect() as $cItem)
                        <div data-ulin-item class="py-3 space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ $cItem['url'] }}" class="font-mono font-bold text-ulin-amber hover:underline">{{ $cItem['code'] }}</a>
                                    <span class="rounded-md bg-ulin-sand px-2 py-0.5 text-[10px] font-semibold text-ulin-espresso">{{ $cItem['kind'] }}</span>
                                    <span class="inline-flex items-center gap-1 rounded-md border border-orange-300/80 bg-orange-500/15 px-2 py-0.5 text-[10px] font-bold text-orange-800 dark:border-orange-500/40 dark:bg-orange-500/20 dark:text-orange-200">
                                        <i class="fa-solid fa-triangle-exclamation"></i> Perlu Dipertimbangkan
                                    </span>
                                </div>
                                <span class="text-[11px] text-ulin-muted">{{ $cItem['actor'] }}</span>
                            </div>
                            <p class="font-bold text-ulin-espresso">{{ $cItem['title'] }}</p>
                            <p class="text-[11px] text-ulin-muted"><i class="fa-solid fa-location-dot mr-1"></i>{{ $cItem['location'] }}</p>
                            <p class="rounded-lg border border-orange-300/60 bg-orange-50/70 dark:bg-orange-500/10 px-2.5 py-1.5 text-[11px] text-orange-900 dark:text-orange-200">
                                <i class="fa-solid fa-robot mr-1 text-ulin-amber"></i>{{ $cItem['note'] }}
                            </p>
                        </div>
                    @empty
                        <p class="py-8 text-center text-xs text-ulin-muted">Tidak ada pengajuan atau laporan aktif yang berstatus Perlu Dipertimbangkan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @else
        {{-- Tampilan & Suara (Existing Design Settings) --}}
        <div class="grid lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-8 rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-7 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="w-10 h-10 rounded-xl bg-ulin-amber/15 text-ulin-amber flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-palette text-base"></i>
                        </span>
                        <div>
                            <h2 class="font-editorial text-2xl text-ulin-espresso">Pengaturan Halaman Global</h2>
                            <p class="text-xs text-ulin-muted mt-0.5">Perubahan disimpan ke database dan langsung dilihat oleh seluruh pengguna.</p>
                        </div>
                    </div>

                    @if (config('ulin.demo_mode', false) && ! app()->isProduction())
                        <form method="POST" action="{{ route('panel.pengaturan.reset') }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full border border-ulin-border bg-ulin-sand hover:bg-ulin-sand-deep text-ulin-espresso text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-2">
                                <i class="fa-solid fa-rotate-left"></i>
                                <span>Reset Desain</span>
                            </button>
                        </form>
                    @endif
                </div>

                <form method="POST" action="{{ route('panel.pengaturan.update') }}" class="space-y-5">
                    @csrf

                    <div class="space-y-2">
                        <label for="font_family" class="block text-xs font-semibold text-ulin-espresso">Jenis Font Utama (Google Fonts)</label>
                        <select id="font_family" name="font_family" data-global-option data-saved-value="{{ $design['font_family'] }}" data-searchable-select="Cari nama font (mis. Plus Jakarta, Serif, Mono)..."
                                class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-4 py-2.5 text-sm text-ulin-espresso transition-colors hover:border-orange-500 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/35">
                            @foreach (\App\Support\UlinDesignSettings::groupedFonts() as $category => $items)
                                <optgroup label="{{ $category }}">
                                    @foreach ($items as $key => $meta)
                                        <option value="{{ $key }}" @selected($design['font_family'] === $key)>{{ $meta['label'] }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <span class="block text-xs font-semibold text-ulin-espresso">Ukuran Teks (Skala Font)</span>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            @foreach (['90' => ['Kecil', '90%'], '100' => ['Normal', '100%'], '110' => ['Besar', '110%'], '120' => ['Ekstra Besar', '120%']] as $val => [$lbl, $sub])
                                @php $isSaved = $design['font_scale'] === (string) $val; @endphp
                                <label data-option-group="font_scale" data-option-value="{{ $val }}" data-saved="{{ $isSaved ? 'true' : 'false' }}" data-selected="{{ $isSaved ? 'true' : 'false' }}"
                                       class="relative flex flex-col items-center justify-center rounded-xl p-3 cursor-pointer transition-all hover:border-orange-500 focus-within:border-2 focus-within:border-orange-500 focus-within:ring-2 focus-within:ring-orange-500/35 {{ $isSaved ? 'border-2 border-emerald-600 bg-emerald-50/70 dark:bg-emerald-500/15 font-bold' : 'border border-ulin-border bg-ulin-cream/50' }}">
                                    <input type="radio" name="font_scale" value="{{ $val }}" @checked($isSaved) class="sr-only">
                                    <span class="text-xs font-bold text-ulin-espresso">{{ $lbl }}</span>
                                    <span class="text-[11px] text-ulin-muted">{{ $sub }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2">
                        <span class="block text-xs font-semibold text-ulin-espresso">Warna Aksen Utama</span>
                        <input type="hidden" id="accent_color_input" name="accent_color" value="{{ $design['accent_color'] }}">
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" id="accent-current-btn" data-saved-color="{{ $design['accent_color'] }}"
                                    class="inline-flex items-center gap-2.5 rounded-xl border-2 border-emerald-600 bg-emerald-50/70 dark:bg-emerald-500/15 hover:border-orange-500 focus:outline-none focus-visible:border-orange-500 focus-visible:ring-2 focus-visible:ring-orange-500/35 px-3.5 py-2.5 transition-all cursor-pointer">
                                <span id="accent-current-dot" class="w-6 h-6 rounded-full border border-white/50 shrink-0" style="background-color: {{ $design['accent_color'] }}"></span>
                                <span class="text-left">
                                    <span id="accent-current-label" class="block text-xs font-bold text-ulin-espresso">{{ strtoupper($design['accent_color']) }}</span>
                                    <span id="accent-current-sub" class="block text-[10px] text-emerald-700 dark:text-emerald-300 font-semibold">Tersimpan · Klik ubah</span>
                                </span>
                            </button>
                            <button type="button" id="accent-prev-btn" class="hidden inline-flex items-center gap-2.5 rounded-xl border-2 border-emerald-600 bg-emerald-50/70 dark:bg-emerald-500/15 hover:border-orange-500 focus:outline-none focus-visible:border-orange-500 focus-visible:ring-2 focus-visible:ring-orange-500/35 px-3.5 py-2.5 transition-all cursor-pointer">
                                <span id="accent-prev-dot" class="w-6 h-6 rounded-full shrink-0" style="background-color: {{ $design['accent_color'] }}"></span>
                                <span class="text-left">
                                    <span id="accent-prev-label" class="block text-xs font-bold text-ulin-espresso">{{ strtoupper($design['accent_color']) }}</span>
                                    <span class="block text-[10px] text-emerald-700 dark:text-emerald-300 font-semibold">Sebelumnya</span>
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <label for="default_theme" class="block text-xs font-semibold text-ulin-espresso">Tema Default</label>
                            <select id="default_theme" name="default_theme" data-global-option data-saved-value="{{ $design['default_theme'] }}"
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm transition-colors hover:border-orange-500 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/35">
                                <option value="system" @selected($design['default_theme'] === 'system')>Sesuai Pengguna</option>
                                <option value="light" @selected($design['default_theme'] === 'light')>Terang</option>
                                <option value="dark" @selected($design['default_theme'] === 'dark')>Gelap</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label for="border_radius" class="block text-xs font-semibold text-ulin-espresso">Sudut Kartu</label>
                            <select id="border_radius" name="border_radius" data-global-option data-saved-value="{{ $design['border_radius'] }}"
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm transition-colors hover:border-orange-500 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/35">
                                <option value="8" @selected($design['border_radius'] === '8')>Minimal (8px)</option>
                                <option value="16" @selected($design['border_radius'] === '16')>Standar (16px)</option>
                                <option value="24" @selected($design['border_radius'] === '24')>Membulat (24px)</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label for="layout_density" class="block text-xs font-semibold text-ulin-espresso">Kerapatan Halaman</label>
                            <select id="layout_density" name="layout_density" data-global-option data-saved-value="{{ $design['layout_density'] }}"
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm transition-colors hover:border-orange-500 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/35">
                                <option value="compact" @selected($design['layout_density'] === 'compact')>Ringkas (Compact)</option>
                                <option value="comfortable" @selected($design['layout_density'] === 'comfortable')>Nyaman (Standar)</option>
                                <option value="spacious" @selected($design['layout_density'] === 'spacious')>Lega (Spacious)</option>
                            </select>
                        </div>
                    </div>

                    {{-- TTS Configuration --}}
                    <div class="rounded-2xl border border-ulin-border bg-ulin-cream/55 p-4 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-amber"><i class="fa-solid fa-volume-high mr-1"></i> Suara Text-to-Speech (Aksesibilitas)</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="space-y-1">
                                <label for="tts_voice_profile" class="block text-xs font-semibold">Varian Suara</label>
                                <select id="tts_voice_profile" name="tts_voice_profile" data-global-option data-saved-value="{{ $design['tts_voice_profile'] ?? 'ramah_jelas' }}" data-searchable-select="Cari varian suara..."
                                        class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs transition-colors hover:border-orange-500 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/35">
                                    @foreach (\App\Support\UlinDesignSettings::ttsVariants() as $vKey => $vMeta)
                                        <option value="{{ $vKey }}" @selected(($design['tts_voice_profile'] ?? 'ramah_jelas') === $vKey)>{{ $vMeta['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="tts_voice_speaker" class="block text-xs font-semibold">Pengisi Suara</label>
                                <select id="tts_voice_speaker" name="tts_voice_speaker" data-global-option data-saved-value="{{ $design['tts_voice_speaker'] ?? 'sari_wanita_id' }}" data-searchable-select="Cari pengisi suara..."
                                        class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs transition-colors hover:border-orange-500 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/35">
                                    <optgroup label="Persona ULin">
                                        @foreach (\App\Support\UlinDesignSettings::ttsSpeakers() as $sKey => $sMeta)
                                            @if (empty($sMeta['neural']) || ! str_starts_with($sKey, $sMeta['neural']))
                                                <option value="{{ $sKey }}" @selected(($design['tts_voice_speaker'] ?? 'sari_wanita_id') === $sKey)>{{ $sMeta['label'] }}</option>
                                            @endif
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="AI Voices Neural">
                                        @foreach (\App\Support\UlinDesignSettings::ttsSpeakers() as $sKey => $sMeta)
                                            @if (! empty($sMeta['neural']) && str_starts_with($sKey, $sMeta['neural']))
                                                <option value="{{ $sKey }}" @selected(($design['tts_voice_speaker'] ?? 'sari_wanita_id') === $sKey)>{{ $sMeta['label'] }}</option>
                                            @endif
                                        @endforeach
                                    </optgroup>
                                    <optgroup id="tts-device-voices-group" label="Suara Perangkat"></optgroup>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="tts_rate" class="block text-xs font-semibold">Kecepatan Bicara</label>
                                <select id="tts_rate" name="tts_rate" data-global-option data-saved-value="{{ $design['tts_rate'] ?? '1.0' }}"
                                        class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs transition-colors hover:border-orange-500 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/35">
                                    @foreach (['0.75' => '0.75x', '0.9' => '0.90x', '1.0' => '1.00x', '1.15' => '1.15x', '1.3' => '1.30x'] as $rVal => $rLabel)
                                        <option value="{{ $rVal }}" @selected(($design['tts_rate'] ?? '1.0') === $rVal)>{{ $rLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-2 pt-1">
                            <input type="text" id="tts-preview-text" value="Halo, ini adalah pratinjau suara Text to Speech sistem ULin Unit Layanan Insiden dan Notifikasi."
                                   class="flex-1 rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs">
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" id="tts-preview-play-btn" class="rounded-xl bg-ulin-espresso dark:bg-ulin-amber px-3.5 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover cursor-pointer"><i class="fa-solid fa-play mr-1"></i>Dengarkan</button>
                                <button type="button" id="tts-preview-stop-btn" class="rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs font-semibold cursor-pointer"><i class="fa-solid fa-stop mr-1"></i>Stop</button>
                            </div>
                        </div>
                        <p id="tts-preview-status" class="text-[11px] text-ulin-muted">Siap memutar pratinjau suara sesuai pilihan di atas.</p>
                    </div>

                    <div class="pt-2 border-t border-ulin-border flex flex-wrap items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-ulin-espresso cursor-pointer">
                            <input type="checkbox" id="live-page-preview-toggle" checked class="rounded border-ulin-border text-ulin-amber">
                            <span>Pratinjau langsung sebelum disimpan</span>
                        </label>
                        <button type="submit" class="px-7 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer inline-flex items-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Desain</span>
                        </button>
                    </div>
                </form>
            </div>

            <aside class="lg:col-span-4 space-y-5">
                <div id="design-live-preview" class="rounded-2xl bg-ulin-card border border-ulin-border p-5 sm:p-6 space-y-4 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] uppercase tracking-widest font-bold text-ulin-amber">Pratinjau Real-Time</span>
                        <span id="preview-meta-badge" class="px-2.5 py-0.5 rounded-full bg-ulin-sand text-[10px] font-semibold text-ulin-espresso">
                            {{ $design['font_scale'] }}% · {{ $design['border_radius'] }}px
                        </span>
                    </div>
                    <div id="preview-sample-box" class="rounded-2xl border border-ulin-border bg-ulin-cream/70 p-4 space-y-2.5">
                        <h3 id="preview-sample-title" class="font-editorial text-xl text-ulin-espresso leading-snug">Siaga Saat Dibutuhkan.</h3>
                        <p id="preview-sample-text" class="text-xs text-ulin-muted leading-relaxed">Contoh tampilan kartu permohonan darurat ULin sebelum Anda menekan Simpan Desain.</p>
                        <span id="preview-sample-btn" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-[#FAF6F0] text-xs font-semibold" style="background-color: {{ $design['accent_color'] }}">
                            <i class="fa-solid fa-check text-[10px]"></i><span>Tombol Aksen</span>
                        </span>
                    </div>
                </div>
            </aside>
        </div>

        {{-- Color Wheel Modal --}}
        <div id="accent-wheel-modal" role="dialog" aria-modal="true" aria-labelledby="accent-wheel-title" class="hidden fixed inset-0 z-[9996] flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
            <div class="w-full max-w-sm rounded-3xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden">
                <div class="px-5 py-4 bg-[#2E1E16] text-[#FAF6F0] flex items-center justify-between">
                    <h3 id="accent-wheel-title" class="font-editorial text-lg">Pilih Warna Aksen</h3>
                    <button type="button" id="accent-wheel-close" class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="Tutup roda warna"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="p-5 space-y-4">
                    <div class="flex justify-center"><canvas id="accent-wheel-canvas" width="220" height="220" class="rounded-full cursor-crosshair shadow-inner touch-none"></canvas></div>
                    <div class="flex items-center gap-3">
                        <input type="color" id="accent-native-picker" value="{{ $design['accent_color'] }}" aria-label="Pemilih warna" class="w-11 h-10 rounded-xl border border-ulin-border cursor-pointer shrink-0">
                        <input type="text" id="accent-hex-input" value="{{ strtoupper($design['accent_color']) }}" maxlength="7" aria-label="Kode hex warna" class="flex-1 rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2 text-sm font-mono uppercase">
                    </div>
                    <button type="button" id="accent-wheel-apply" class="w-full py-2.5 rounded-full bg-ulin-amber text-[#FAF6F0] text-xs font-semibold cursor-pointer">Terapkan ke Pratinjau</button>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@if ($activeTab === 'tampilan')
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fontCatalog = @json(\App\Support\UlinDesignSettings::fontCatalog());
        const fontMap = Object.fromEntries(Object.entries(fontCatalog).map(([k, v]) => [k, v.stack]));

        function ensureGoogleFontLoaded(fontKey) {
            const spec = fontCatalog[fontKey]?.google;
            if (!spec) return;
            const linkEl = document.getElementById('ulin-google-font-link');
            const href = `https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400..800&family=${spec}&display=swap`;
            if (linkEl) linkEl.setAttribute('href', href);
        }

        const previewCard = document.getElementById('design-live-preview');
        const sampleBox = document.getElementById('preview-sample-box');
        const sampleBtn = document.getElementById('preview-sample-btn');
        const metaBadge = document.getElementById('preview-meta-badge');
        const pagePreviewToggle = document.getElementById('live-page-preview-toggle');

        const fontSelect = document.getElementById('font_family');
        const radiusSelect = document.getElementById('border_radius');
        const densitySelect = document.getElementById('layout_density');
        const themeSelect = document.getElementById('default_theme');
        const accentInput = document.getElementById('accent_color_input');

        const currentBtn = document.getElementById('accent-current-btn');
        const currentDot = document.getElementById('accent-current-dot');
        const currentLabel = document.getElementById('accent-current-label');
        const currentSub = document.getElementById('accent-current-sub');
        const prevBtn = document.getElementById('accent-prev-btn');
        const savedAccent = (currentBtn?.getAttribute('data-saved-color') || '#9E5A28').toUpperCase();

        const modal = document.getElementById('accent-wheel-modal');
        const closeBtn = document.getElementById('accent-wheel-close');
        const applyBtn = document.getElementById('accent-wheel-apply');
        const canvas = document.getElementById('accent-wheel-canvas');
        const nativePicker = document.getElementById('accent-native-picker');
        const hexInput = document.getElementById('accent-hex-input');

        const applyLivePreview = () => {
            const fontKey = fontSelect?.value || 'plus_jakarta';
            ensureGoogleFontLoaded(fontKey);
            const scale = document.querySelector('input[name="font_scale"]:checked')?.value || '100';
            const accent = accentInput?.value || '#9E5A28';
            const radius = radiusSelect?.value || '16';
            const density = densitySelect?.value || 'comfortable';
            const theme = themeSelect?.value || 'system';
            const fontStack = fontMap[fontKey] || fontMap.plus_jakarta;

            if (previewCard) {
                previewCard.style.fontFamily = fontStack;
                previewCard.style.borderRadius = `${radius}px`;
            }
            if (sampleBox) {
                sampleBox.style.borderRadius = `${Math.max(6, parseInt(radius, 10) - 4)}px`;
                sampleBox.style.padding = density === 'compact' ? '0.75rem' : (density === 'spacious' ? '1.35rem' : '1rem');
            }
            if (sampleBtn) sampleBtn.style.backgroundColor = accent;
            if (metaBadge) metaBadge.textContent = `${scale}% · ${radius}px`;

            if (pagePreviewToggle?.checked) {
                document.documentElement.style.fontSize = `${scale}%`;
                document.documentElement.style.setProperty('--font-sans', fontStack);
                document.documentElement.style.setProperty('--color-ulin-amber', accent);
                if (theme === 'dark') document.documentElement.classList.add('dark');
                else if (theme === 'light') document.documentElement.classList.remove('dark');
            }
        };

        const syncOptionHighlights = () => {
            document.querySelectorAll('label[data-option-group="font_scale"]').forEach((lbl) => {
                const radio = lbl.querySelector('input[type="radio"]');
                const isSelected = Boolean(radio?.checked);
                const isSaved = lbl.getAttribute('data-saved') === 'true';

                lbl.setAttribute('data-selected', isSelected ? 'true' : 'false');
                lbl.classList.remove(
                    'border', 'border-2',
                    'border-emerald-600', 'border-emerald-600/60', 'bg-emerald-50/70', 'bg-emerald-50/40', 'dark:bg-emerald-500/15', 'dark:bg-emerald-500/10',
                    'border-orange-500', 'bg-orange-500/15', 'dark:bg-orange-500/20', 'ring-2', 'ring-orange-500/30',
                    'border-ulin-border', 'bg-ulin-cream/50', 'font-bold'
                );

                if (isSelected && !isSaved) {
                    lbl.classList.add('border-2', 'border-orange-500', 'bg-orange-500/15', 'dark:bg-orange-500/20', 'ring-2', 'ring-orange-500/30', 'font-bold');
                } else if (isSelected && isSaved) {
                    lbl.classList.add('border-2', 'border-emerald-600', 'bg-emerald-50/70', 'dark:bg-emerald-500/15', 'font-bold');
                } else if (isSaved) {
                    lbl.classList.add('border', 'border-emerald-600/60', 'bg-emerald-50/40', 'dark:bg-emerald-500/10');
                } else {
                    lbl.classList.add('border', 'border-ulin-border', 'bg-ulin-cream/50');
                }
            });

            document.querySelectorAll('select[data-global-option]').forEach((sel) => {
                const savedVal = sel.getAttribute('data-saved-value');
                const isChanged = savedVal !== null && sel.value !== savedVal;
                const ssBtn = sel.closest('.ulin-searchable-select')?.querySelector('button[aria-haspopup="listbox"]');
                const targets = ssBtn ? [sel, ssBtn] : [sel];
                targets.forEach((el) => {
                    el.setAttribute('data-changed-option', isChanged ? 'true' : 'false');
                    el.classList.remove('border-2', 'border-orange-500', 'ring-2', 'ring-orange-500/25', 'border-ulin-border');
                    if (isChanged) {
                        el.classList.add('border-2', 'border-orange-500', 'ring-2', 'ring-orange-500/25');
                    } else {
                        el.classList.add('border-ulin-border');
                    }
                });
            });
        };

        const setAccentColor = (hex) => {
            const normalized = hex.toUpperCase();
            if (!/^#[0-9A-F]{6}$/.test(normalized)) return;
            if (accentInput) accentInput.value = normalized;
            if (currentDot) currentDot.style.backgroundColor = normalized;
            if (currentLabel) currentLabel.textContent = normalized;
            if (nativePicker) nativePicker.value = normalized;
            if (hexInput) hexInput.value = normalized;
            const isChanged = normalized !== savedAccent;
            if (currentBtn) {
                currentBtn.setAttribute('data-selected', isChanged ? 'true' : 'false');
                currentBtn.classList.remove(
                    'border-emerald-600', 'bg-emerald-50/70', 'dark:bg-emerald-500/15',
                    'border-orange-500', 'bg-orange-500/15', 'dark:bg-orange-500/20', 'ring-2', 'ring-orange-500/30'
                );
                if (isChanged) {
                    currentBtn.classList.add('border-orange-500', 'bg-orange-500/15', 'dark:bg-orange-500/20', 'ring-2', 'ring-orange-500/30');
                } else {
                    currentBtn.classList.add('border-emerald-600', 'bg-emerald-50/70', 'dark:bg-emerald-500/15');
                }
            }
            if (currentSub && prevBtn) {
                currentSub.textContent = isChanged ? 'Sementara · Klik ubah' : 'Tersimpan · Klik ubah';
                currentSub.classList.toggle('text-orange-700', isChanged);
                currentSub.classList.toggle('dark:text-orange-300', isChanged);
                currentSub.classList.toggle('text-emerald-700', !isChanged);
                currentSub.classList.toggle('dark:text-emerald-300', !isChanged);
                prevBtn.classList.toggle('hidden', !isChanged);
                prevBtn.classList.toggle('inline-flex', isChanged);
            }
            applyLivePreview();
        };

        if (canvas && canvas.getContext) {
            const ctx = canvas.getContext('2d');
            const radius = canvas.width / 2;
            for (let angle = 0; angle < 360; angle += 1) {
                const start = (angle - 1) * Math.PI / 180;
                const end = (angle + 1) * Math.PI / 180;
                const grad = ctx.createRadialGradient(radius, radius, 0, radius, radius, radius);
                grad.addColorStop(0, '#FFFFFF');
                grad.addColorStop(0.55, `hsl(${angle}, 90%, 55%)`);
                grad.addColorStop(1, `hsl(${angle}, 100%, 30%)`);
                ctx.beginPath();
                ctx.moveTo(radius, radius);
                ctx.arc(radius, radius, radius, start, end);
                ctx.closePath();
                ctx.fillStyle = grad;
                ctx.fill();
            }
            const pickFromCanvas = (e) => {
                const rect = canvas.getBoundingClientRect();
                const cx = e.touches ? e.touches[0].clientX : e.clientX;
                const cy = e.touches ? e.touches[0].clientY : e.clientY;
                const x = Math.round((cx - rect.left) * (canvas.width / rect.width));
                const y = Math.round((cy - rect.top) * (canvas.height / rect.height));
                const p = ctx.getImageData(x, y, 1, 1).data;
                const hex = '#' + [p[0], p[1], p[2]].map((v) => v.toString(16).padStart(2, '0')).join('');
                setAccentColor(hex);
            };
            canvas.addEventListener('click', pickFromCanvas);
        }

        currentBtn?.addEventListener('click', () => modal?.classList.remove('hidden'));
        closeBtn?.addEventListener('click', () => modal?.classList.add('hidden'));
        applyBtn?.addEventListener('click', () => modal?.classList.add('hidden'));
        nativePicker?.addEventListener('input', (e) => setAccentColor(e.target.value));
        hexInput?.addEventListener('input', (e) => { if (/^#[0-9A-Fa-f]{6}$/.test(e.target.value)) setAccentColor(e.target.value); });
        prevBtn?.addEventListener('click', () => setAccentColor(savedAccent));
        [fontSelect, radiusSelect, densitySelect, themeSelect, pagePreviewToggle].forEach((el) => el?.addEventListener('change', () => {
            syncOptionHighlights();
            applyLivePreview();
        }));
        document.querySelectorAll('input[name="font_scale"]').forEach((el) => el.addEventListener('change', () => {
            syncOptionHighlights();
            applyLivePreview();
        }));

        const ttsProfiles = @json(\App\Support\UlinDesignSettings::ttsProfiles());
        const ttsSpeakers = @json(\App\Support\UlinDesignSettings::ttsSpeakers());
        const savedSpeaker = @json($design['tts_voice_speaker'] ?? 'sari_wanita_id');
        const ttsProfileEl = document.getElementById('tts_voice_profile');
        const ttsSpeakerEl = document.getElementById('tts_voice_speaker');
        const ttsDeviceGroup = document.getElementById('tts-device-voices-group');
        const ttsRateEl = document.getElementById('tts_rate');
        const ttsTextEl = document.getElementById('tts-preview-text');
        const ttsPlayBtn = document.getElementById('tts-preview-play-btn');
        const ttsStopBtn = document.getElementById('tts-preview-stop-btn');
        const ttsStatusEl = document.getElementById('tts-preview-status');

        const populateDeviceVoices = () => {
            if (!ttsDeviceGroup || !('speechSynthesis' in window)) return;
            const voices = window.speechSynthesis.getVoices?.() || [];
            ttsDeviceGroup.innerHTML = '';
            voices.forEach((v) => {
                const opt = document.createElement('option');
                opt.value = v.name;
                opt.textContent = `${v.name} (${v.lang || 'device'})`;
                if (savedSpeaker === v.name) opt.selected = true;
                ttsDeviceGroup.appendChild(opt);
            });
        };
        populateDeviceVoices();
        if ('speechSynthesis' in window) {
            window.speechSynthesis.addEventListener?.('voiceschanged', populateDeviceVoices);
        }

        const buildTtsCfg = () => {
            const pKey = ttsProfileEl?.value || 'ramah_jelas';
            const meta = ttsProfiles[pKey] || ttsProfiles.ramah_jelas;
            const sKey = ttsSpeakerEl?.value || 'sari_wanita_id';
            const sMeta = ttsSpeakers[sKey] || null;
            const basePitch = Number(sMeta?.basePitch ?? meta.pitch ?? 1.0) + Number(meta.pitchOffset || 0);
            const userRate = Number(ttsRateEl?.value || 1.0);
            const effectiveRate = Number(meta.rate || 1.0) * userRate;
            return {
                profile: pKey, speaker: sKey, speakerName: sMeta ? null : sKey,
                lang: sMeta?.lang || meta.lang,
                pitch: Number(Math.max(0.5, Math.min(1.6, basePitch)).toFixed(2)),
                rate: Number(Math.max(0.55, Math.min(1.75, effectiveRate)).toFixed(2)),
                userRate, gender: sMeta?.gender || meta.gender || 'female',
            };
        };

        [ttsProfileEl, ttsSpeakerEl, ttsRateEl].forEach((el) => {
            el?.addEventListener('change', () => {
                window.ULIN_TTS_CONFIG = buildTtsCfg();
                syncOptionHighlights();
            });
        });

        setTimeout(syncOptionHighlights, 0);

        ttsPlayBtn?.addEventListener('click', () => {
            const text = (ttsTextEl?.value || '').trim();
            if (!text) return;
            const cfg = buildTtsCfg();
            window.ULIN_TTS_CONFIG = cfg;
            const vLabel = ttsProfiles[cfg.profile]?.label || cfg.profile;
            const sLabel = ttsSpeakers[cfg.speaker]?.label || cfg.speaker;
            if (ttsStatusEl) {
                ttsStatusEl.textContent = `Menyiapkan suara: ${vLabel} · ${sLabel} (${cfg.rate}x)...`;
            }
            window.ulinSpeakText?.(text, cfg, {
                force: true,
                priority: true,
                onStart: () => {
                    if (ttsStatusEl) ttsStatusEl.textContent = `Memutar: ${vLabel} · ${sLabel} (${cfg.rate}x)`;
                },
                onEnd: () => {
                    if (ttsStatusEl) ttsStatusEl.textContent = 'Pratinjau suara selesai diputar.';
                },
            });
        });
        ttsStopBtn?.addEventListener('click', () => {
            window.ulinStopTts?.();
            if (ttsStatusEl) ttsStatusEl.textContent = 'Pratinjau suara dihentikan.';
        });
    });
</script>
@endpush
@endif

@if (in_array($activeTab, ['unit', 'kategori'], true))
    <div id="pengaturan-crud-backdrop" class="hidden fixed inset-0 z-[9995] bg-black/50 backdrop-blur-[1px]"></div>
    <aside id="pengaturan-crud-drawer" role="dialog" aria-modal="true" aria-labelledby="pengaturan-crud-title"
           class="fixed inset-y-0 right-0 z-[9996] w-full max-w-md translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between shrink-0">
            <div>
                <p id="pengaturan-crud-kicker" class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Pengaturan Sistem</p>
                <h3 id="pengaturan-crud-title" class="font-editorial text-xl">Kelola Data</h3>
            </div>
            <button type="button" id="pengaturan-crud-close" class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="Tutup panel">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="pengaturan-crud-form" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="_method" id="pengaturan-crud-method" value="POST" disabled>

            <div id="pengaturan-crud-code-wrap" class="space-y-1">
                <label class="block font-semibold text-ulin-espresso">Kode Unit</label>
                <input id="pengaturan-crud-code" type="text" name="code" placeholder="Mis. IT" class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso uppercase">
            </div>

            <div class="space-y-1">
                <label id="pengaturan-crud-name-label" class="block font-semibold text-ulin-espresso">Nama</label>
                <input id="pengaturan-crud-name" type="text" name="name" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
            </div>

            <div id="pengaturan-crud-unit-wrap" class="hidden space-y-1">
                <label class="block font-semibold text-ulin-espresso">Unit Penanggung Jawab</label>
                <select id="pengaturan-crud-unit" name="default_unit_id" class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso">
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1">
                <label class="block font-semibold text-ulin-espresso">Deskripsi</label>
                <textarea id="pengaturan-crud-desc" name="description" rows="3" placeholder="Deskripsi singkat..." class="w-full rounded-xl border border-ulin-border bg-ulin-cream/60 px-3.5 py-2.5 text-sm text-ulin-espresso"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-3 border-t border-ulin-border/60">
                <button type="button" id="pengaturan-crud-cancel" class="px-4 py-2 rounded-full border border-ulin-border text-xs font-semibold text-ulin-espresso cursor-pointer">Batal</button>
                <button type="submit" id="pengaturan-crud-submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer">Simpan</button>
            </div>
        </form>
    </aside>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const drawer = document.getElementById('pengaturan-crud-drawer');
            const backdrop = document.getElementById('pengaturan-crud-backdrop');
            const form = document.getElementById('pengaturan-crud-form');
            const methodInput = document.getElementById('pengaturan-crud-method');
            const kickerEl = document.getElementById('pengaturan-crud-kicker');
            const titleEl = document.getElementById('pengaturan-crud-title');
            const codeWrap = document.getElementById('pengaturan-crud-code-wrap');
            const codeInput = document.getElementById('pengaturan-crud-code');
            const nameLabel = document.getElementById('pengaturan-crud-name-label');
            const nameInput = document.getElementById('pengaturan-crud-name');
            const unitWrap = document.getElementById('pengaturan-crud-unit-wrap');
            const unitSelect = document.getElementById('pengaturan-crud-unit');
            const descInput = document.getElementById('pengaturan-crud-desc');
            const submitBtn = document.getElementById('pengaturan-crud-submit');

            const closeDrawer = () => {
                backdrop?.classList.add('hidden');
                drawer?.classList.add('translate-x-full');
            };

            const openDrawer = ({ mode, kind, action, code = '', name = '', unitId = '', description = '' }) => {
                if (!form || !drawer) return;
                form.setAttribute('action', action);
                if (mode === 'edit') {
                    methodInput.disabled = false;
                    methodInput.value = 'PUT';
                } else {
                    methodInput.disabled = true;
                }

                const isUnit = kind === 'unit';
                if (kickerEl) kickerEl.textContent = isUnit ? 'Unit Organisasi' : 'Kategori Layanan';
                if (titleEl) titleEl.textContent = (mode === 'edit' ? 'Edit ' : 'Tambah ') + (isUnit ? 'Unit Organisasi' : 'Kategori Layanan');
                if (nameLabel) nameLabel.textContent = isUnit ? 'Nama Unit Organisasi' : 'Nama Kategori Layanan';
                if (submitBtn) submitBtn.textContent = mode === 'edit' ? 'Simpan Perubahan' : (isUnit ? 'Tambah Unit' : 'Tambah Kategori');

                codeWrap?.classList.toggle('hidden', !isUnit);
                if (codeInput) {
                    codeInput.required = isUnit;
                    codeInput.disabled = !isUnit;
                    codeInput.value = code;
                }

                unitWrap?.classList.toggle('hidden', isUnit);
                if (unitSelect) {
                    unitSelect.required = !isUnit;
                    unitSelect.disabled = isUnit;
                    if (unitId) {
                        unitSelect.value = unitId;
                        unitSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }

                if (nameInput) nameInput.value = name;
                if (descInput) descInput.value = description;

                backdrop?.classList.remove('hidden');
                drawer.classList.remove('translate-x-full');
            };

            document.querySelectorAll('[data-pengaturan-unit-create]').forEach((btn) => {
                btn.addEventListener('click', () => openDrawer({ mode: 'create', kind: 'unit', action: btn.getAttribute('data-action') || '' }));
            });
            document.querySelectorAll('[data-pengaturan-unit-edit]').forEach((btn) => {
                btn.addEventListener('click', () => openDrawer({
                    mode: 'edit',
                    kind: 'unit',
                    action: btn.getAttribute('data-action') || '',
                    code: btn.getAttribute('data-code') || '',
                    name: btn.getAttribute('data-name') || '',
                    description: btn.getAttribute('data-description') || '',
                }));
            });
            document.querySelectorAll('[data-pengaturan-category-create]').forEach((btn) => {
                btn.addEventListener('click', () => openDrawer({ mode: 'create', kind: 'category', action: btn.getAttribute('data-action') || '' }));
            });
            document.querySelectorAll('[data-pengaturan-category-edit]').forEach((btn) => {
                btn.addEventListener('click', () => openDrawer({
                    mode: 'edit',
                    kind: 'category',
                    action: btn.getAttribute('data-action') || '',
                    name: btn.getAttribute('data-name') || '',
                    unitId: btn.getAttribute('data-unit-id') || '',
                    description: btn.getAttribute('data-description') || '',
                }));
            });

            document.getElementById('pengaturan-crud-close')?.addEventListener('click', closeDrawer);
            document.getElementById('pengaturan-crud-cancel')?.addEventListener('click', closeDrawer);
            backdrop?.addEventListener('click', closeDrawer);
        });
    </script>
    @endpush
@endif
