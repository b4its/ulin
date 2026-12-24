@extends('layouts.panel')

@section('title', 'Pengajuan Layanan Darurat')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-ulin-amber">Layanan Pemohon</p>
            <h1 class="mt-1 font-editorial text-2xl text-ulin-espresso dark:text-ulin-espresso sm:text-3xl">
                {{ $editTicket ? "Edit Permohonan {$editTicket->ticket_code}" : 'Ajukan Layanan Darurat' }}
            </h1>
            <p class="mt-1 text-sm text-ulin-muted dark:text-ulin-espresso/70">Pilih insiden aktif dan kategori layanan. Sistem otomatis mengarahkan permohonan ke unit terkait dan menghitung target batas waktu layanan.</p>
        </div>
        @if ($editTicket)
            <a href="{{ route('panel.pengajuan') }}" class="inline-flex items-center gap-2 rounded-xl border border-ulin-border px-3.5 py-2 text-xs font-semibold text-ulin-espresso hover:bg-ulin-cream dark:border-white/15 dark:text-ulin-espresso">
                <i class="fa-solid fa-plus"></i> Buat Pengajuan Baru
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <div class="xl:col-span-8">
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60 sm:p-6">
                    <form method="POST"
                          id="pengajuan-wizard-form"
                          action="{{ $editTicket ? route('panel.pengajuan.update', $editTicket->ticket_code) : route('panel.pengajuan.store') }}"
                          enctype="multipart/form-data"
                          class="space-y-5">
                        @csrf
                        @if ($editTicket)
                            @method('PUT')
                        @endif

                        {{-- Step-by-Step Indicator --}}
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 border-b border-ulin-border pb-4 dark:border-white/10">
                            @foreach ([
                                1 => ['icon' => 'fa-shield-halved', 'title' => '1. Insiden & Layanan'],
                                2 => ['icon' => 'fa-file-lines', 'title' => '2. Rincian & Lokasi'],
                                3 => ['icon' => 'fa-paperclip', 'title' => '3. Lampiran & Kirim'],
                            ] as $stepNum => $stepMeta)
                                <button type="button"
                                        data-pengajuan-step="{{ $stepNum }}"
                                        class="pengajuan-step-btn flex items-center gap-2 rounded-xl border px-3 py-2 text-left text-xs font-semibold transition cursor-pointer {{ $stepNum === 1 ? 'border-ulin-amber bg-ulin-amber text-white' : 'border-ulin-border bg-ulin-cream/70 text-ulin-espresso hover:border-ulin-amber dark:border-white/10 dark:bg-ulin-sand/50' }}">
                                    <i class="fa-solid {{ $stepMeta['icon'] }}"></i>
                                    <span class="truncate">{{ $stepMeta['title'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        {{-- Step 1: Insiden & Layanan --}}
                        <div data-pengajuan-pane="1" class="space-y-4">
                            @if (! $editTicket)
                                <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 space-y-3 dark:border-white/10 dark:bg-ulin-sand/40">
                                    <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-ulin-espresso">
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="radio" name="incident_mode" value="existing" @checked($activeIncidents->isNotEmpty()) class="h-4 w-4">
                                            <span>Pilih Event Insiden Aktif</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="radio" name="incident_mode" value="new" @checked($activeIncidents->isEmpty()) class="h-4 w-4">
                                            <span>Laporkan Insiden Baru (Ditetapkan Operator Posko)</span>
                                        </label>
                                    </div>

                                    <div id="pengajuan-new-incident-fields" class="{{ $activeIncidents->isEmpty() ? '' : 'hidden' }} grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Nama Kejadian / Insiden Baru *</label>
                                            <input type="text" name="new_incident_title" id="new-incident-title-input"
                                                   placeholder="Contoh: Banjir Area Fakultas Teknik"
                                                   class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Jenis Darurat</label>
                                            <select name="new_incident_type" class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                                @foreach (['Kabut Asap', 'Banjir', 'Gempa Bumi', 'Kebakaran', 'Gangguan Operasional'] as $it)
                                                    <option value="{{ $it }}">{{ $it }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div id="pengajuan-existing-incident-wrap" class="{{ $activeIncidents->isEmpty() && ! $editTicket ? 'hidden' : '' }}">
                                    <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Event Insiden Aktif *</label>
                                    <select name="incident_id" @disabled((bool) $editTicket)
                                            class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                        @foreach ($activeIncidents as $inc)
                                            <option value="{{ $inc->id }}" @selected(($editTicket?->incident_id ?? old('incident_id')) == $inc->id)>
                                                {{ $inc->title }} ({{ $inc->status === 'MONITORING' ? 'Usulan Pemohon · Menunggu Penetapan' : $inc->severity_level }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Kategori Layanan *</label>
                                    <select name="service_category_id" required id="service-category-select"
                                            class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat->id }}"
                                                    data-unit="{{ $cat->defaultUnit?->name }}"
                                                    @selected(($editTicket?->service_category_id ?? old('service_category_id')) == $cat->id)>
                                                {{ $cat->name }} · {{ $cat->defaultUnit?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Tingkat Urgensi *</label>
                                <select name="urgency_level" required
                                        class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                                    @foreach (['CRITICAL' => 'Kritis', 'HIGH' => 'Tinggi', 'MEDIUM' => 'Sedang', 'LOW' => 'Rendah'] as $key => $label)
                                        <option value="{{ $key }}" @selected(($editTicket?->urgency_level ?? old('urgency_level', 'HIGH')) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="button" data-pengajuan-next="2"
                                        class="inline-flex items-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 text-xs font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                                    <span>Lanjut ke Rincian</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Step 2: Rincian & Lokasi --}}
                        <div data-pengajuan-pane="2" class="hidden space-y-4">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Judul Permohonan *</label>
                                <input type="text" name="title" required
                                       value="{{ old('title', $editTicket?->title) }}"
                                       placeholder="Contoh: Dispensasi Kuliah Terdampak Kabut Asap"
                                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">
                            </div>

                            {{-- Interactive Leaflet Map & Coordinates Picker --}}
                            <div class="rounded-2xl border border-ulin-border bg-ulin-cream/55 p-4 space-y-3 dark:border-white/10 dark:bg-ulin-sand/40">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <label class="block text-xs font-bold text-ulin-espresso">Lokasi Kejadian / Titik Koordinat Peta *</label>
                                        <p class="text-[11px] text-ulin-muted">Klik peta, geser pin, cari nama tempat, atau gunakan GPS untuk mengisi nama tempat &amp; koordinat akurat.</p>
                                    </div>
                                    <button type="button" id="pengajuan-gps-btn"
                                            class="inline-flex items-center gap-1.5 shrink-0 rounded-xl bg-ulin-espresso px-3 py-1.5 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber transition-colors cursor-pointer">
                                        <i class="fa-solid fa-location-crosshairs"></i>
                                        <span>Gunakan Lokasi Saya</span>
                                    </button>
                                </div>

                                <div class="flex flex-col gap-2 sm:flex-row">
                                    <input type="text" id="pengajuan-map-search" placeholder="Cari nama gedung, jalan, atau lokasi di peta..."
                                           class="flex-1 rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                    <button type="button" id="pengajuan-map-search-btn"
                                            class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                        <i class="fa-solid fa-magnifying-glass mr-1"></i> Cari di Peta
                                    </button>
                                </div>

                                <div id="pengajuan-map" class="ulin-leaflet-map h-[230px] sm:h-[260px] w-full rounded-xl border border-ulin-border overflow-hidden"></div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                                    <div class="sm:col-span-6">
                                        <label class="mb-1 block text-[11px] font-semibold text-ulin-espresso">Nama Tempat / Alamat Lengkap *</label>
                                        <input type="text" name="location" id="pengajuan-location-input" required
                                               value="{{ old('location', $editTicket?->location) }}"
                                               placeholder="Contoh: Gedung Kuliah A, Jl. Ganesha No. 10"
                                               class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="mb-1 block text-[11px] font-semibold text-ulin-espresso">Latitude (Garis Lintang)</label>
                                        <input type="number" step="0.000001" name="lat" id="pengajuan-lat"
                                               value="{{ old('lat', $editTicket?->lat ?? '-6.891500') }}"
                                               class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 font-mono text-xs tabular-nums text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="mb-1 block text-[11px] font-semibold text-ulin-espresso">Longitude (Garis Bujur)</label>
                                        <input type="number" step="0.000001" name="lng" id="pengajuan-lng"
                                               value="{{ old('lng', $editTicket?->lng ?? '107.610700') }}"
                                               class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 font-mono text-xs tabular-nums text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                    </div>
                                </div>

                                <div id="pengajuan-location-summary" class="rounded-lg border border-ulin-border/70 bg-ulin-card px-3 py-2 text-[11px] text-ulin-espresso">
                                    <span class="font-bold text-ulin-amber"><i class="fa-solid fa-map-pin mr-1"></i>Titik Terpilih:</span>
                                    <span id="pengajuan-summary-place">{{ old('location', $editTicket?->location ?: 'Klik peta atau cari lokasi untuk menentukan titik') }}</span>
                                    <span class="mx-1.5 text-ulin-muted">·</span>
                                    <span id="pengajuan-summary-coords" class="font-mono tabular-nums text-ulin-muted">{{ old('lat', $editTicket?->lat ?? '-6.891500') }}, {{ old('lng', $editTicket?->lng ?? '107.610700') }}</span>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Rincian Kebutuhan &amp; Kondisi Terdampak *</label>
                                <textarea name="description" rows="4" required
                                          placeholder="Jelaskan jumlah kebutuhan, dampak darurat, dan kontak penanggung jawab di lokasi..."
                                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none dark:border-white/15 dark:bg-ulin-sand dark:text-ulin-espresso">{{ old('description', $editTicket?->description) }}</textarea>
                            </div>

                            <div class="flex items-center justify-between gap-3 pt-2">
                                <button type="button" data-pengajuan-prev="1"
                                        class="inline-flex items-center gap-2 rounded-xl border border-ulin-border px-4 py-2.5 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand/60 cursor-pointer">
                                    <i class="fa-solid fa-arrow-left"></i>
                                    <span>Sebelumnya</span>
                                </button>
                                <button type="button" data-pengajuan-next="3"
                                        class="inline-flex items-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 text-xs font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                                    <span>Lanjut ke Lampiran</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Step 3: Lampiran & Kirim --}}
                        <div data-pengajuan-pane="3" class="hidden space-y-4">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso dark:text-ulin-espresso">Lampiran Kondisi Terdampak (Hanya Gambar JPG/PNG/WEBP atau Dokumen PDF, maks 5MB)</label>
                                <input type="file" name="supporting_attachment" id="pengajuan-file-input" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                       class="w-full rounded-xl border border-dashed border-ulin-border bg-ulin-cream px-3.5 py-2 text-xs text-ulin-muted file:mr-3 file:rounded-lg file:border-0 file:bg-ulin-amber file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white dark:border-white/20 dark:bg-ulin-sand dark:text-ulin-espresso/75">
                                <div id="pengajuan-file-preview" class="hidden mt-2 flex items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/70 px-3 py-2 text-xs dark:border-white/10 dark:bg-ulin-sand/50">
                                    <span id="pengajuan-file-name" class="truncate font-semibold text-ulin-espresso"></span>
                                    <button type="button" id="pengajuan-file-preview-btn" class="shrink-0 rounded-lg bg-ulin-espresso px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-ulin-amber cursor-pointer">
                                        <i class="fa-solid fa-eye mr-1"></i> Pratinjau
                                    </button>
                                </div>
                            </div>

                            <label class="flex items-center gap-2 text-xs text-ulin-muted dark:text-ulin-espresso/75">
                                <input type="checkbox" name="needs_triage" value="1" class="h-4 w-4 rounded border-ulin-border text-ulin-amber">
                                Minta validasi Dispatcher (Triase Posko) sebelum masuk antrean unit
                            </label>

                            <div class="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                                <button type="button" data-pengajuan-prev="2"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-ulin-border px-4 py-2.5 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand/60 cursor-pointer">
                                    <i class="fa-solid fa-arrow-left"></i>
                                    <span>Sebelumnya</span>
                                </button>
                                <button type="submit"
                                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-ulin-amber-hover cursor-pointer">
                                    <i class="fa-solid fa-paper-plane"></i>
                                    {{ $editTicket ? 'Kirim Ulang Revisi (Step L' . $editTicket->approval_step . ')' : 'Kirim Permohonan Sekarang' }}
                                </button>
                            </div>
                        </div>
                    </form>
            </div>
        </div>

        {{-- Daftar Revisi In-Place Pemohon --}}
        <div class="xl:col-span-4 space-y-4">
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-sm dark:border-white/10 dark:bg-ulin-sand/60">
                <h2 class="flex items-center gap-2 text-sm font-bold text-ulin-espresso dark:text-ulin-espresso">
                    <i class="fa-solid fa-pen-to-square text-ulin-amber"></i>
                    Perlu Revisi ({{ $revisions->count() }})
                </h2>
                <p class="mt-1 text-xs text-ulin-muted dark:text-ulin-espresso/65">Tiket yang diminta revisi dapat diperbaiki in-place tanpa mengulang progres persetujuan.</p>

                <div class="mt-4 space-y-3">
                    @forelse ($revisions as $d)
                        <a href="{{ route('panel.pengajuan', ['edit' => $d->ticket_code]) }}"
                           class="block rounded-xl border border-ulin-border/80 bg-ulin-cream/60 p-3.5 transition hover:border-ulin-amber dark:border-white/10 dark:bg-ulin-sand/50">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-bold tabular-nums text-ulin-amber">{{ $d->ticket_code }}</span>
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">REVISI L{{ $d->approval_step }}</span>
                            </div>
                            <p class="mt-1 text-sm font-semibold text-ulin-espresso dark:text-ulin-espresso">{{ $d->title }}</p>
                            <p class="mt-0.5 text-[11px] text-ulin-muted dark:text-ulin-espresso/65">{{ $d->revision_note }}</p>
                        </a>
                    @empty
                        <p class="rounded-xl bg-ulin-cream p-3 text-xs text-ulin-muted dark:bg-ulin-card/5 dark:text-ulin-espresso/60">Belum ada tiket yang memerlukan revisi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('pengajuan-file-input');
    const box = document.getElementById('pengajuan-file-preview');
    const nameEl = document.getElementById('pengajuan-file-name');
    const btn = document.getElementById('pengajuan-file-preview-btn');
    let objUrl = null;

    input?.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) { box?.classList.add('hidden'); return; }
        if (objUrl) URL.revokeObjectURL(objUrl);
        objUrl = URL.createObjectURL(file);
        if (nameEl) nameEl.textContent = file.name;
        box?.classList.remove('hidden');
    });

    btn?.addEventListener('click', () => {
        if (objUrl) window.openUlinDocPreview(objUrl, nameEl?.textContent || '');
    });

    const stepBtns = document.querySelectorAll('.pengajuan-step-btn');
    const stepPanes = document.querySelectorAll('[data-pengajuan-pane]');
    let pengajuanMap = null;
    function goToStep(step) {
        stepPanes.forEach((p) => p.classList.toggle('hidden', p.getAttribute('data-pengajuan-pane') !== String(step)));
        stepBtns.forEach((b) => {
            const active = b.getAttribute('data-pengajuan-step') === String(step);
            b.classList.toggle('border-ulin-amber', active);
            b.classList.toggle('bg-ulin-amber', active);
            b.classList.toggle('text-white', active);
            b.classList.toggle('border-ulin-border', !active);
            b.classList.toggle('bg-ulin-cream/70', !active);
            b.classList.toggle('text-ulin-espresso', !active);
        });
        if (String(step) === '2' && pengajuanMap) {
            setTimeout(() => pengajuanMap.invalidateSize(), 60);
        }
    }

    // Leaflet OpenStreetMap Location Picker
    const mapEl = document.getElementById('pengajuan-map');
    const latInput = document.getElementById('pengajuan-lat');
    const lngInput = document.getElementById('pengajuan-lng');
    const locInput = document.getElementById('pengajuan-location-input');
    const summaryPlace = document.getElementById('pengajuan-summary-place');
    const summaryCoords = document.getElementById('pengajuan-summary-coords');
    const gpsBtn = document.getElementById('pengajuan-gps-btn');
    const searchInput = document.getElementById('pengajuan-map-search');
    const searchBtn = document.getElementById('pengajuan-map-search-btn');

    if (mapEl && typeof window.L !== 'undefined') {
        const initLat = parseFloat(latInput?.value || '-6.891500') || -6.891500;
        const initLng = parseFloat(lngInput?.value || '107.610700') || 107.610700;

        pengajuanMap = window.L.map(mapEl).setView([initLat, initLng], 16);
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(pengajuanMap);

        const marker = window.L.marker([initLat, initLng], { draggable: true }).addTo(pengajuanMap);

        const updateSummary = (placeText, latVal, lngVal) => {
            if (summaryPlace && placeText) summaryPlace.textContent = placeText;
            if (summaryCoords) summaryCoords.textContent = `${latVal.toFixed(6)}, ${lngVal.toFixed(6)}`;
        };

        const reverseGeocode = async (latVal, lngVal) => {
            updateSummary('Mencari nama tempat...', latVal, lngVal);
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(latVal)}&lon=${encodeURIComponent(lngVal)}&accept-language=id`);
                if (res.ok) {
                    const data = await res.json();
                    const place = data.name || data.address?.building || data.address?.amenity || data.address?.road || '';
                    const full = data.display_name || place || `${latVal.toFixed(6)}, ${lngVal.toFixed(6)}`;
                    if (locInput) locInput.value = full;
                    updateSummary(full, latVal, lngVal);
                    marker.bindPopup(`<div style="font-family:'Josefin Sans',sans-serif;font-size:12px;"><strong>${full}</strong><br><code>${latVal.toFixed(6)}, ${lngVal.toFixed(6)}</code></div>`).openPopup();
                    return;
                }
            } catch (e) { /* fallback below */ }
            const fallback = locInput?.value || `Titik Koordinat (${latVal.toFixed(6)}, ${lngVal.toFixed(6)})`;
            updateSummary(fallback, latVal, lngVal);
        };

        const setPoint = (latVal, lngVal, doReverse = true) => {
            const latFixed = Number(latVal.toFixed(6));
            const lngFixed = Number(lngVal.toFixed(6));
            if (latInput) latInput.value = latFixed.toFixed(6);
            if (lngInput) lngInput.value = lngFixed.toFixed(6);
            marker.setLatLng([latFixed, lngFixed]);
            pengajuanMap.panTo([latFixed, lngFixed]);
            if (doReverse) {
                reverseGeocode(latFixed, lngFixed);
            } else {
                updateSummary(locInput?.value || 'Titik kustom', latFixed, lngFixed);
            }
        };

        pengajuanMap.on('click', (e) => setPoint(e.latlng.lat, e.latlng.lng, true));
        marker.on('dragend', () => {
            const pos = marker.getLatLng();
            setPoint(pos.lat, pos.lng, true);
        });

        [latInput, lngInput].forEach((inp) => {
            inp?.addEventListener('change', () => {
                const lt = parseFloat(latInput.value);
                const lg = parseFloat(lngInput.value);
                if (!Number.isNaN(lt) && !Number.isNaN(lg) && lt >= -90 && lt <= 90 && lg >= -180 && lg <= 180) {
                    setPoint(lt, lg, true);
                }
            });
        });

        locInput?.addEventListener('input', () => {
            if (summaryPlace) summaryPlace.textContent = locInput.value || '-';
        });

        gpsBtn?.addEventListener('click', () => {
            if (!navigator.geolocation) {
                window.ulinToast?.('Browser Anda tidak mendukung GPS.', true);
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => setPoint(pos.coords.latitude, pos.coords.longitude, true),
                () => window.ulinToast?.('Izin lokasi ditolak atau tidak tersedia.', true),
                { enableHighAccuracy: true, timeout: 8000 }
            );
        });

        const searchPlace = async () => {
            const q = searchInput?.value?.trim();
            if (!q) return;
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=${encodeURIComponent(q)}&accept-language=id`);
                if (res.ok) {
                    const list = await res.json();
                    if (list.length > 0) {
                        const hit = list[0];
                        const lt = parseFloat(hit.lat);
                        const lg = parseFloat(hit.lon);
                        if (locInput) locInput.value = hit.display_name || q;
                        pengajuanMap.setView([lt, lg], 17);
                        setPoint(lt, lg, false);
                        updateSummary(hit.display_name || q, lt, lg);
                    } else {
                        window.ulinToast?.('Lokasi tidak ditemukan di peta.', true);
                    }
                }
            } catch (e) {
                window.ulinToast?.('Gagal mencari lokasi di peta.', true);
            }
        };

        searchBtn?.addEventListener('click', searchPlace);
        searchInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchPlace();
            }
        });
    }

    function validatePane(paneNum) {
        const pane = document.querySelector(`[data-pengajuan-pane="${paneNum}"]`);
        if (!pane) return true;
        const fields = pane.querySelectorAll('input[required], select[required], textarea[required]');
        for (const f of fields) {
            if (!f.disabled && !f.checkValidity()) {
                f.reportValidity();
                return false;
            }
        }
        return true;
    }

    stepBtns.forEach((b) => b.addEventListener('click', () => goToStep(b.getAttribute('data-pengajuan-step'))));
    document.querySelectorAll('[data-pengajuan-next]').forEach((b) => {
        b.addEventListener('click', () => {
            const target = Number(b.getAttribute('data-pengajuan-next'));
            if (validatePane(target - 1)) goToStep(target);
        });
    });
    document.querySelectorAll('[data-pengajuan-prev]').forEach((b) => {
        b.addEventListener('click', () => goToStep(b.getAttribute('data-pengajuan-prev')));
    });

    const newIncBox = document.getElementById('pengajuan-new-incident-fields');
    const existingIncWrap = document.getElementById('pengajuan-existing-incident-wrap');
    const newIncTitle = document.getElementById('new-incident-title-input');
    document.querySelectorAll('input[name="incident_mode"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const isNew = radio.value === 'new' && radio.checked;
            newIncBox?.classList.toggle('hidden', !isNew);
            existingIncWrap?.classList.toggle('hidden', isNew);
            if (newIncTitle) newIncTitle.required = isNew;
        });
    });
});
</script>
@endpush
