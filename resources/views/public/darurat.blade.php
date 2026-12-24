@extends('layouts.public')

@section('title', 'Pengajuan Darurat Cepat · ULin')

@section('content')
<div class="min-h-screen bg-ulin-cream pb-16">
    <header class="sticky top-0 z-40 backdrop-blur-md bg-ulin-cream/90 border-b border-ulin-border/75">
        <div class="max-w-5xl mx-auto px-5 sm:px-8 py-4 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <img src="{{ asset('assets/logo/no_bg/primary_warna_no_bg.png') }}" alt="Logo ULin" class="h-8 sm:h-9 w-auto object-contain dark:hidden">
                <span class="hidden dark:inline-flex items-center gap-2">
                    <img src="{{ asset('assets/logo/no_bg/logo_no_bckg.png') }}" alt="Logo ULin" class="h-7 w-auto object-contain">
                    <span class="font-editorial text-xl text-ulin-espresso">ULin</span>
                </span>
            </a>
            <div class="flex items-center gap-2.5">
                <x-theme-toggle />
                <a href="{{ route('home') }}" class="px-4 py-2 rounded-full border border-ulin-border bg-ulin-card text-xs font-semibold text-ulin-espresso hover:border-ulin-amber transition">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Beranda
                </a>
                @if ($activeUser)
                    <a href="{{ route('panel.dashboard') }}" class="px-4 py-2 rounded-full bg-ulin-amber text-[#FAF6F0] text-xs font-semibold hover:bg-ulin-amber-hover transition">
                        Buka Panel
                    </a>
                @else
                    <a href="{{ route('panel.login') }}" class="px-4 py-2 rounded-full bg-[#2E1E16] dark:bg-ulin-amber text-[#FAF6F0] text-xs font-semibold hover:opacity-90 transition">
                        Masuk
                    </a>
                @endif
            </div>
        </div>
    </header>

    <div class="max-w-4xl mx-auto px-5 sm:px-8 pt-8 space-y-6">
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-6 space-y-2 shadow-xs">
            <div class="inline-flex items-center gap-2 rounded-full bg-red-600/10 border border-red-600/25 px-3 py-1 text-[11px] font-bold text-red-700 dark:text-red-300">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Layanan Pengajuan Darurat Tanpa Daftar Terlebih Dahulu</span>
            </div>
            <h1 class="font-editorial text-2xl sm:text-3xl text-ulin-espresso">Ajukan Bantuan atau Laporkan Kejadian Darurat</h1>
            <p class="text-xs sm:text-sm text-ulin-muted leading-relaxed">
                Warga dan pelapor di Kota Samarinda dapat langsung mengirim pengajuan darurat. Jika Anda belum memiliki akun, cukup masukkan nama lengkap — email, kata sandi, dan akun berstatus <strong>Pemohon</strong> akan dibuatkan otomatis setelah pengajuan dikirim.
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-300 bg-red-50 dark:bg-red-950/30 p-4 text-xs text-red-800 dark:text-red-200 space-y-1">
                <p class="font-bold">Periksa kembali data Anda:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('public.darurat.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            @if (! $activeUser)
                <section class="rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-3">
                    <h2 class="font-editorial text-lg text-ulin-espresso flex items-center gap-2">
                        <i class="fa-solid fa-user-plus text-ulin-amber"></i>
                        <span>Informasi Pelapor (Akun Pemohon Otomatis)</span>
                    </h2>
                    <div class="space-y-1.5">
                        <label for="darurat-guest-name" class="block text-xs font-semibold text-ulin-espresso">Nama Lengkap Anda *</label>
                        <input id="darurat-guest-name" type="text" name="guest_name" required value="{{ old('guest_name') }}"
                               placeholder="Contoh: Budi Santoso"
                               class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                        <p class="text-[11px] text-ulin-muted">Email, kata sandi, dan akses akun sebagai <strong>Pemohon</strong> akan dibuat dan diaktifkan secara otomatis.</p>
                    </div>
                </section>
            @else
                <section class="rounded-2xl border border-ulin-border bg-ulin-card px-5 py-3.5 text-xs flex items-center justify-between gap-2">
                    <span>Masuk sebagai <strong>{{ $activeUser['name'] }}</strong> ({{ $activeUser['role'] }})</span>
                    <span class="text-ulin-muted">{{ $activeUser['email'] }}</span>
                </section>
            @endif

            <section class="rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-4">
                <p class="text-xs font-bold uppercase tracking-wider text-ulin-muted">Pilih Jenis Pelaporan *</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-2.5 rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 cursor-pointer hover:border-ulin-amber">
                        <input type="radio" name="incident_mode" value="existing" {{ old('incident_mode', 'existing') === 'existing' ? 'checked' : '' }} class="mt-0.5 text-ulin-amber">
                        <span class="text-xs">
                            <strong class="block text-ulin-espresso">A. Insiden yang Sedang Terjadi</strong>
                            <span class="text-ulin-muted">Pilih kejadian resmi yang sedang berlangsung di Samarinda.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 cursor-pointer hover:border-ulin-amber">
                        <input type="radio" name="incident_mode" value="new" {{ old('incident_mode') === 'new' ? 'checked' : '' }} class="mt-0.5 text-ulin-amber">
                        <span class="text-xs">
                            <strong class="block text-ulin-espresso">B. Laporkan Kejadian Baru</strong>
                            <span class="text-ulin-muted">Laporkan kejadian darurat baru untuk diaudit oleh Posko.</span>
                        </span>
                    </label>
                </div>

                {{-- Mode A: Existing Active Incident --}}
                <div id="darurat-existing-wrap" class="space-y-4 pt-2">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="darurat-incident-id" class="block text-xs font-semibold text-ulin-espresso">Insiden yang Sedang Terjadi *</label>
                            <select id="darurat-incident-id" name="incident_id" data-searchable-select="Cari insiden aktif..."
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-xs text-ulin-espresso">
                                @foreach ($activeIncidents as $inc)
                                    <option value="{{ $inc->id }}" @selected(old('incident_id') == $inc->id)>
                                        {{ $inc->title }} ({{ \App\Support\UlinPrdService::humanUrgency($inc->severity_level) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label for="darurat-category-id" class="block text-xs font-semibold text-ulin-espresso">Kategori Layanan *</label>
                            <select id="darurat-category-id" name="service_category_id" data-searchable-select="Cari kategori layanan..."
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-xs text-ulin-espresso">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('service_category_id') == $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="darurat-title" class="block text-xs font-semibold text-ulin-espresso">Judul Kebutuhan Bantuan *</label>
                            <input id="darurat-title" type="text" name="title" value="{{ old('title') }}" placeholder="Contoh: Butuh evakuasi & masker N95"
                                   class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-xs text-ulin-espresso">
                        </div>
                        <div class="space-y-1.5">
                            <label for="darurat-urgency" class="block text-xs font-semibold text-ulin-espresso">Tingkat Urgensi *</label>
                            <select id="darurat-urgency" name="requester_urgency" data-searchable-select="Pilih tingkat urgensi..."
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-xs text-ulin-espresso">
                                <option value="CRITICAL" @selected(old('requester_urgency') === 'CRITICAL')>Kritis (Butuh Penanganan Segera)</option>
                                <option value="HIGH" @selected(old('requester_urgency', 'HIGH') === 'HIGH')>Tinggi</option>
                                <option value="MEDIUM" @selected(old('requester_urgency') === 'MEDIUM')>Sedang</option>
                                <option value="LOW" @selected(old('requester_urgency') === 'LOW')>Rendah</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="darurat-desc" class="block text-xs font-semibold text-ulin-espresso">Detail Kondisi & Kebutuhan *</label>
                        <textarea id="darurat-desc" name="description" rows="3" placeholder="Jelaskan kondisi di lokasi dan bantuan yang dibutuhkan..."
                                  class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-xs text-ulin-espresso">{{ old('description') }}</textarea>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label for="darurat-location" class="text-xs font-semibold text-ulin-espresso">Lokasi Kejadian (Samarinda) *</label>
                            <button type="button" id="darurat-gps-btn" class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                <i class="fa-solid fa-location-crosshairs text-ulin-amber"></i> Gunakan GPS
                            </button>
                        </div>
                        <div class="flex gap-2">
                            <input id="darurat-map-search" type="text" placeholder="Cari jalan/kelurahan di Samarinda..."
                                   class="flex-1 rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                            <button type="button" id="darurat-map-search-btn" class="rounded-xl bg-ulin-sand px-3.5 py-2 text-xs font-semibold text-ulin-espresso cursor-pointer">Cari</button>
                        </div>
                        <div id="darurat-map" class="h-[220px] w-full rounded-xl border border-ulin-border overflow-hidden"></div>
                        <input type="hidden" id="darurat-lat" name="lat" value="{{ old('lat') }}">
                        <input type="hidden" id="darurat-lng" name="lng" value="{{ old('lng') }}">
                        <input id="darurat-location" type="text" name="location" value="{{ old('location') }}" placeholder="Klik peta atau ketik alamat lokasi di Samarinda"
                               class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                        <p id="darurat-summary-place" class="text-[11px] text-ulin-muted">Klik peta untuk menandai titik lokasi di Kota Samarinda.</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="darurat-file" class="block text-xs font-semibold text-ulin-espresso">Lampiran Bukti (Opsional · JPG/PNG/WEBP/PDF maks 5MB)</label>
                        <input id="darurat-file" type="file" name="supporting_attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs text-ulin-muted">
                    </div>
                </div>

                {{-- Mode B: New Incident Report --}}
                <div id="darurat-new-wrap" class="hidden space-y-4 pt-2">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="darurat-new-title" class="block text-xs font-semibold text-ulin-espresso">Judul Kejadian Baru *</label>
                            <input id="darurat-new-title" type="text" name="new_incident_title" value="{{ old('new_incident_title') }}" placeholder="Contoh: Banjir Jl. Antasari Samarinda"
                                   class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-xs text-ulin-espresso">
                        </div>
                        <div class="space-y-1.5">
                            <label for="darurat-new-type" class="block text-xs font-semibold text-ulin-espresso">Jenis Kejadian *</label>
                            <select id="darurat-new-type" name="new_incident_type" data-searchable-select="Cari jenis kejadian..."
                                    class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-xs text-ulin-espresso">
                                <option value="Banjir / Genangan">Banjir / Genangan</option>
                                <option value="Kebakaran / Asap">Kebakaran / Asap</option>
                                <option value="Angin Kencang / Pohon Tumbang">Angin Kencang / Pohon Tumbang</option>
                                <option value="Gangguan Infrastruktur / Listrik">Gangguan Infrastruktur / Listrik</option>
                                <option value="Keadaan Darurat Medis">Keadaan Darurat Medis</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="darurat-new-desc" class="block text-xs font-semibold text-ulin-espresso">Kronologi Kejadian *</label>
                        <textarea id="darurat-new-desc" name="new_incident_description" rows="3" placeholder="Jelaskan kronologi dan kondisi terdampak di lokasi..."
                                  class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-xs text-ulin-espresso">{{ old('new_incident_description') }}</textarea>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label for="darurat-new-location" class="text-xs font-semibold text-ulin-espresso">Daerah Terdampak (Samarinda) *</label>
                            <button type="button" id="darurat-new-gps-btn" class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                <i class="fa-solid fa-location-crosshairs text-ulin-amber"></i> Gunakan GPS
                            </button>
                        </div>
                        <div class="flex gap-2">
                            <input id="darurat-new-map-search" type="text" placeholder="Cari jalan/kelurahan di Samarinda..."
                                   class="flex-1 rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                            <button type="button" id="darurat-new-map-search-btn" class="rounded-xl bg-ulin-sand px-3.5 py-2 text-xs font-semibold text-ulin-espresso cursor-pointer">Cari</button>
                        </div>
                        <div id="darurat-new-map" class="h-[220px] w-full rounded-xl border border-ulin-border overflow-hidden"></div>
                        <input type="hidden" id="darurat-new-lat" name="new_incident_lat" value="{{ old('new_incident_lat') }}">
                        <input type="hidden" id="darurat-new-lng" name="new_incident_lng" value="{{ old('new_incident_lng') }}">
                        <input id="darurat-new-location" type="text" name="new_incident_location" value="{{ old('new_incident_location') }}" placeholder="Klik peta untuk mengisi daerah terdampak di Samarinda"
                               class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                        <p id="darurat-new-summary-place" class="text-[11px] text-ulin-muted">Klik peta untuk menandai titik kejadian baru.</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="darurat-new-file" class="block text-xs font-semibold text-ulin-espresso">Bukti Pendukung Kejadian (Opsional · JPG/PNG/WEBP/PDF maks 5MB)</label>
                        <input id="darurat-new-file" type="file" name="report_attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs text-ulin-muted">
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end border-t border-ulin-border">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-red-600 hover:bg-red-700 px-6 py-3 text-xs sm:text-sm font-semibold text-[#FAF6F0] shadow-md cursor-pointer">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Kirim Pengajuan Darurat</span>
                    </button>
                </div>
            </section>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modeRadios = document.querySelectorAll('input[name="incident_mode"]');
    const existingWrap = document.getElementById('darurat-existing-wrap');
    const newWrap = document.getElementById('darurat-new-wrap');
    let existingMapCtrl = null;
    let newMapCtrl = null;

    const syncMode = () => {
        const mode = document.querySelector('input[name="incident_mode"]:checked')?.value || 'existing';
        existingWrap?.classList.toggle('hidden', mode !== 'existing');
        newWrap?.classList.toggle('hidden', mode !== 'new');
        if (mode === 'existing') setTimeout(() => existingMapCtrl?.invalidateSize(), 120);
        if (mode === 'new') setTimeout(() => newMapCtrl?.invalidateSize(), 120);
    };

    modeRadios.forEach((r) => r.addEventListener('change', syncMode));
    syncMode();

    if (window.UlinMaps) {
        window.UlinMaps.createPickerMap({
            mapId: 'darurat-map',
            latId: 'darurat-lat',
            lngId: 'darurat-lng',
            locId: 'darurat-location',
            summaryId: 'darurat-summary-place',
            gpsBtnId: 'darurat-gps-btn',
            searchInputId: 'darurat-map-search',
            searchBtnId: 'darurat-map-search-btn',
        }).then((c) => { existingMapCtrl = c; });

        window.UlinMaps.createPickerMap({
            mapId: 'darurat-new-map',
            latId: 'darurat-new-lat',
            lngId: 'darurat-new-lng',
            locId: 'darurat-new-location',
            summaryId: 'darurat-new-summary-place',
            gpsBtnId: 'darurat-new-gps-btn',
            searchInputId: 'darurat-new-map-search',
            searchBtnId: 'darurat-new-map-search-btn',
        }).then((c) => { newMapCtrl = c; });
    }
});
</script>
@endpush
@endsection
