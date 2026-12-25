@if ($errors->any())
    <div class="rounded-xl border border-red-300 bg-red-50 dark:bg-red-950/30 p-4 text-xs text-red-800 dark:text-red-200 space-y-1">
        <p class="font-bold"><i class="fa-solid fa-circle-exclamation mr-1"></i> Data belum lengkap, klik untuk menuju kolom:</p>
        <ul class="space-y-1">
            @foreach ($errors->messages() as $errField => $errMsgs)
                @foreach ($errMsgs as $errMsg)
                    <li>
                        <button type="button" data-ulin-jump-error="{{ $errField }}" class="text-left underline decoration-red-400 hover:text-ulin-espresso cursor-pointer">
                            <i class="fa-solid fa-arrow-right text-[10px] mr-1"></i>{{ $errMsg }}
                        </button>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif

<form id="laporkan-public-form" method="POST" action="{{ route('public.darurat.store') }}" enctype="multipart/form-data" class="space-y-4">
    @csrf

    @if (! ($activeUser ?? null))
        <section class="rounded-2xl border border-ulin-border bg-ulin-cream/70 p-4 space-y-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-amber flex items-center gap-1.5">
                <i class="fa-solid fa-user-plus"></i>
                <span>Informasi Pelapor (Akun Pemohon Otomatis)</span>
            </h3>
            <div class="space-y-1">
                <label for="darurat-guest-name" class="block text-xs font-semibold text-ulin-espresso">Nama Lengkap Anda *</label>
                <input id="darurat-guest-name" type="text" name="guest_name" required value="{{ old('guest_name') }}"
                       placeholder="Contoh: Budi Santoso"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2 text-xs sm:text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                <p class="text-[11px] text-ulin-muted">Email, kata sandi, dan akun ber-role <strong>Pemohon</strong> dibuat otomatis setelah Anda mengirim pengajuan.</p>
            </div>
        </section>
    @else
        <section class="rounded-2xl border border-ulin-border bg-ulin-cream/70 px-4 py-2.5 text-xs flex flex-wrap items-center justify-between gap-2">
            <span>Masuk sebagai <strong>{{ $activeUser['name'] }}</strong> ({{ $activeUser['role'] }})</span>
            <span class="text-ulin-muted">{{ $activeUser['email'] }}</span>
        </section>
    @endif

    {{-- Step Indicators --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 border-b border-ulin-border pb-3 text-xs font-semibold">
        <button type="button" data-laporkan-step-btn="1" class="laporkan-step-tab rounded-xl px-3 py-2 text-left bg-ulin-amber text-[#FAF6F0] cursor-pointer">
            1. Informasi Insiden
        </button>
        <button type="button" data-laporkan-step-btn="2" class="laporkan-step-tab rounded-xl px-3 py-2 text-left bg-ulin-sand/70 text-ulin-espresso cursor-pointer">
            2. Kebutuhan Layanan
        </button>
        <button type="button" data-laporkan-step-btn="3" class="laporkan-step-tab rounded-xl px-3 py-2 text-left bg-ulin-sand/70 text-ulin-espresso cursor-pointer">
            3. Lokasi &amp; Lampiran
        </button>
    </div>

    {{-- Step 1: Mode & Incident --}}
    <div data-laporkan-step-panel="1" class="space-y-4">
        <p class="text-xs font-bold uppercase tracking-wider text-ulin-muted">Apakah permohonan ini berkaitan dengan insiden yang sedang terjadi? *</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <label class="flex items-start gap-2.5 rounded-xl border border-ulin-border bg-ulin-cream/60 p-3 cursor-pointer hover:border-ulin-amber">
                <input type="radio" name="incident_mode" value="existing" {{ old('incident_mode', 'existing') === 'existing' ? 'checked' : '' }} class="mt-0.5 text-ulin-amber">
                <span class="text-xs">
                    <strong class="block text-ulin-espresso">A. Insiden yang Sedang Terjadi</strong>
                    <span class="text-ulin-muted">Pilih kejadian resmi yang telah diverifikasi Posko.</span>
                </span>
            </label>
            <label class="flex items-start gap-2.5 rounded-xl border border-ulin-border bg-ulin-cream/60 p-3 cursor-pointer hover:border-ulin-amber">
                <input type="radio" name="incident_mode" value="new" {{ old('incident_mode') === 'new' ? 'checked' : '' }} class="mt-0.5 text-ulin-amber">
                <span class="text-xs">
                    <strong class="block text-ulin-espresso">B. Laporkan Kejadian Baru</strong>
                    <span class="text-ulin-muted">Fokus laporkan kejadian baru untuk diaudit Posko.</span>
                </span>
            </label>
        </div>

        <div id="darurat-existing-step1" class="space-y-3">
            <div class="space-y-1">
                <label for="darurat-incident-id" class="block text-xs font-semibold text-ulin-espresso">Insiden yang Sedang Terjadi *</label>
                <select id="darurat-incident-id" name="incident_id" data-searchable-select="Cari insiden aktif..."
                        class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                    @foreach ($activeIncidents as $inc)
                        @php
                            $firstReport = $inc->reports->first();
                            $sourceLabel = $firstReport
                                ? 'Dilaporkan oleh: ' . ($firstReport->reporter?->name ?? 'Pemohon') . ' (' . $firstReport->report_code . ')'
                                : 'Ditetapkan oleh: ' . ($inc->creator?->name ?? 'Operator Posko') . ' (Posko)';
                        @endphp
                        <option value="{{ $inc->id }}"
                                data-meta="{{ $inc->type }} · Wilayah: {{ $inc->affected_area ?: 'Kota Samarinda' }}"
                                data-source="{{ $sourceLabel }}"
                                data-desc="{{ $inc->description }}"
                                @selected(old('incident_id') == $inc->id)>
                            {{ $inc->title }} ({{ \App\Support\UlinPrdService::humanUrgency($inc->severity_level) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="rounded-xl border border-ulin-border bg-ulin-sand/50 p-3 text-xs space-y-1">
                <p class="font-bold text-ulin-espresso" id="darurat-inc-meta">-</p>
                <p class="text-[11px] font-semibold text-ulin-amber" id="darurat-inc-source">-</p>
                <p class="text-ulin-muted" id="darurat-inc-desc">-</p>
            </div>
            <div class="flex justify-end">
                <button type="button" data-laporkan-goto="2" class="rounded-full bg-ulin-amber hover:bg-ulin-amber-hover px-5 py-2 text-xs font-semibold text-[#FAF6F0] cursor-pointer">
                    Lanjut ke Kebutuhan Layanan <i class="fa-solid fa-arrow-right ml-1"></i>
                </button>
            </div>
        </div>

        <div id="darurat-new-wrap" class="hidden space-y-3">
            <div class="rounded-lg border border-amber-300/70 bg-amber-50/70 px-3 py-2 text-[11px] text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                <i class="fa-solid fa-shield-halved mr-1"></i> Kejadian baru yang Anda laporkan berstatus <strong>Menunggu Verifikasi</strong> dan tidak langsung disiarkan hingga Operator Posko memvalidasinya.
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label for="darurat-new-title" class="block text-xs font-semibold text-ulin-espresso">Nama Kejadian Baru *</label>
                    <input id="darurat-new-title" type="text" name="new_incident_title" value="{{ old('new_incident_title') }}" placeholder="Contoh: Banjir Jl. Antasari Samarinda"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                </div>
                <div class="space-y-1">
                    <label for="darurat-new-type" class="block text-xs font-semibold text-ulin-espresso">Jenis Kejadian *</label>
                    <select id="darurat-new-type" name="new_incident_type" data-searchable-select="Cari jenis kejadian..."
                            class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                        @foreach (\App\Support\UlinPrdService::incidentTypes() as $it)
                            <option value="{{ $it }}" @selected(old('new_incident_type') === $it)>{{ $it }}</option>
                        @endforeach
                    </select>
                    <div id="darurat-new-type-custom-wrap" class="pt-1 {{ old('new_incident_type') === 'Lainnya' ? '' : 'hidden' }}">
                        <input id="darurat-new-type-custom" type="text" name="new_incident_type_custom" value="{{ old('new_incident_type_custom') }}"
                               placeholder="Sebutkan jenis kejadian lainnya..."
                               class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                    </div>
                </div>
                <div class="space-y-1">
                    <label for="darurat-new-occurred-at" class="block text-xs font-semibold text-ulin-espresso">Waktu Kejadian</label>
                    <input id="darurat-new-occurred-at" type="datetime-local" name="new_incident_occurred_at" value="{{ old('new_incident_occurred_at') }}"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                </div>
                <div class="space-y-1">
                    <label for="darurat-new-scope" class="block text-xs font-semibold text-ulin-espresso">Cakupan Dampak</label>
                    <input id="darurat-new-scope" type="text" name="impact_scope" value="{{ old('impact_scope') }}" placeholder="Mis. 1 Gedung / 1 Fakultas / Lintas Area"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                </div>
                <div class="space-y-1 sm:col-span-2">
                    <label for="darurat-new-count" class="block text-xs font-semibold text-ulin-espresso">Perkiraan Jumlah Terdampak</label>
                    <input id="darurat-new-count" type="number" min="1" name="estimated_affected_count" value="{{ old('estimated_affected_count') }}" placeholder="Opsional (angka)"
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                </div>
            </div>
            <div class="space-y-1">
                <label for="darurat-new-desc" class="block text-xs font-semibold text-ulin-espresso">Deskripsi &amp; Kronologi Kejadian *</label>
                <textarea id="darurat-new-desc" name="new_incident_description" rows="2" placeholder="Ceritakan kronologi singkat kejadian yang terjadi..."
                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">{{ old('new_incident_description') }}</textarea>
            </div>
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="darurat-new-location" class="text-xs font-semibold text-ulin-espresso">Daerah yang Terdampak (Samarinda) *</label>
                    <button type="button" id="darurat-new-gps-btn" class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                        <i class="fa-solid fa-location-crosshairs text-ulin-amber"></i> Gunakan Lokasi Saya
                    </button>
                </div>
                <div class="flex gap-2">
                    <input id="darurat-new-map-search" type="text" placeholder="Cari lokasi di Kota Samarinda, Kalimantan Timur..."
                           class="flex-1 rounded-xl border border-ulin-border bg-ulin-cream px-3 py-1.5 text-xs text-ulin-espresso">
                    <button type="button" id="darurat-new-map-search-btn" class="rounded-xl bg-ulin-sand px-3 py-1.5 text-xs font-semibold text-ulin-espresso cursor-pointer">Cari</button>
                </div>
                <div id="darurat-new-map" class="h-[175px] w-full rounded-xl border border-ulin-border overflow-hidden"></div>
                <input type="hidden" id="darurat-new-lat" name="new_incident_lat" value="{{ old('new_incident_lat') }}">
                <input type="hidden" id="darurat-new-lng" name="new_incident_lng" value="{{ old('new_incident_lng') }}">
                <input id="darurat-new-location" type="text" name="new_incident_location" readonly value="{{ old('new_incident_location') }}"
                       placeholder="Otomatis terisi saat memilih titik pada peta"
                       onclick="document.getElementById('darurat-new-map')?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-sand/50 px-3 py-2 text-xs text-ulin-espresso cursor-pointer">
                <p id="darurat-new-summary-place" class="text-[11px] text-ulin-muted">Klik peta untuk menandai titik kejadian baru.</p>
            </div>
            <div class="space-y-1">
                <label for="darurat-new-file" class="block text-xs font-semibold text-ulin-espresso">Bukti Pendukung Kejadian (Opsional · JPG/PNG/WEBP/PDF maks 5MB)</label>
                <input id="darurat-new-file" type="file" name="report_attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs text-ulin-muted">
                <div id="darurat-new-file-preview" style="display: none;" class="mt-2 flex-wrap items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/70 px-3 py-2 text-xs">
                    <span id="darurat-new-file-name" class="truncate font-semibold text-ulin-espresso min-w-0 flex-1"></span>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" id="darurat-new-file-preview-btn" class="rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] cursor-pointer">
                            <i class="fa-solid fa-eye mr-1"></i> Pratinjau
                        </button>
                        <button type="button" id="darurat-new-file-change-btn" class="rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso cursor-pointer">
                            <i class="fa-solid fa-arrows-rotate mr-1"></i> Ganti
                        </button>
                        <button type="button" id="darurat-new-file-remove-btn" class="rounded-lg border border-rose-300 dark:border-rose-500/40 px-2.5 py-1 text-[11px] font-semibold text-rose-700 dark:text-rose-300 cursor-pointer">
                            <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                        </button>
                    </div>
                </div>
            </div>
            <div id="darurat-new-sari-slot"></div>
            <div class="flex justify-end pt-2 border-t border-ulin-border">
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover px-5 py-2.5 text-xs font-semibold text-[#FAF6F0] shadow-sm cursor-pointer">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Kirim Laporan Kejadian</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Step 2: Kebutuhan Layanan (Mode A) --}}
    <div data-laporkan-step-panel="2" class="hidden space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
                <label for="darurat-category-id" class="block text-xs font-semibold text-ulin-espresso">Kategori Layanan *</label>
                <select id="darurat-category-id" name="service_category_id" data-searchable-select="Cari kategori layanan..."
                        class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" data-name="{{ strtolower($cat->name) }}" @selected(old('service_category_id') == $cat->id)>{{ $cat->name }} · {{ $cat->defaultUnit?->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label class="block text-xs font-semibold text-ulin-espresso">Penetapan Status &amp; Urgensi</label>
                <div class="rounded-xl border border-ulin-border bg-ulin-sand/45 px-3 py-2 text-[11px] text-ulin-espresso">
                    <span class="font-bold text-ulin-amber"><i class="fa-solid fa-robot mr-1"></i> Disarankan Asisten Sari · Ditetapkan Operator Posko</span>
                    <p class="mt-0.5 text-ulin-muted">Pemohon tidak perlu mengisi status (Kritis/Tinggi/dll.). Operator Posko menetapkan keputusan resmi dengan pertimbangan Asisten Sari.</p>
                </div>
                <input type="hidden" name="needs_triage" value="1">
            </div>
        </div>
        <div class="space-y-1">
            <label for="darurat-title" class="block text-xs font-semibold text-ulin-espresso">Judul Permohonan *</label>
            <input id="darurat-title" type="text" name="title" required value="{{ old('title') }}" placeholder="Contoh: Dispensasi Kuliah Terdampak Kabut Asap"
                   class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="space-y-1">
                <label for="darurat-quantity" class="block text-xs font-semibold text-ulin-espresso">Jumlah Kebutuhan</label>
                <input id="darurat-quantity" type="text" name="quantity" value="{{ old('quantity') }}" placeholder="Mis. 150 / 1 ruang"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
            </div>
            <div class="space-y-1">
                <label for="darurat-unit-measure" class="block text-xs font-semibold text-ulin-espresso">Satuan</label>
                <input id="darurat-unit-measure" type="text" name="unit_measure" value="{{ old('unit_measure') }}" placeholder="Pcs / Orang / Ruang / Hari"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
            </div>
            <div class="space-y-1">
                <label for="darurat-needed-at" class="block text-xs font-semibold text-ulin-espresso">Waktu Dibutuhkan</label>
                <input id="darurat-needed-at" type="datetime-local" name="needed_at" value="{{ old('needed_at') }}"
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
            </div>
        </div>
        {{-- Dynamic Category-Specific Fields --}}
        <div class="rounded-xl border border-ulin-border bg-ulin-sand/45 p-3.5 space-y-2.5 text-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber">Informasi Tambahan Kategori</p>
            <div data-darurat-dyn="dispensasi" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="mb-1 block font-semibold">NIM / NIP / Identitas Akademik</label>
                    <input type="text" name="dynamic_fields[academic_id]" value="{{ old('dynamic_fields.academic_id') }}" placeholder="Contoh: 13522001 / Fakultas" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Periode Dispensasi</label>
                    <input type="text" name="dynamic_fields[dispensation_period]" value="{{ old('dynamic_fields.dispensation_period') }}" placeholder="Mis. 24–28 Des 2026" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block font-semibold">Kegiatan / Mata Kuliah Terdampak</label>
                    <input type="text" name="dynamic_fields[affected_activity]" value="{{ old('dynamic_fields.affected_activity') }}" placeholder="Contoh: Praktikum & Kuliah Luring" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                </div>
            </div>
            <div data-darurat-dyn="logistik" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="mb-1 block font-semibold">Jenis Barang / Logistik</label>
                    <input type="text" name="dynamic_fields[item_type]" value="{{ old('dynamic_fields.item_type') }}" placeholder="Contoh: Masker N95, Tabung Oksigen" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Titik Distribusi / Penerima</label>
                    <input type="text" name="dynamic_fields[distribution_point]" value="{{ old('dynamic_fields.distribution_point') }}" placeholder="Contoh: Posko Kesehatan Gedung B" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                </div>
            </div>
            <div data-darurat-dyn="fasilitas" class="hidden grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div>
                    <label class="mb-1 block font-semibold">Jenis Fasilitas</label>
                    <input type="text" name="dynamic_fields[facility_type]" value="{{ old('dynamic_fields.facility_type') }}" placeholder="Contoh: Ruang Aman Berfilter" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Kapasitas Dibutuhkan</label>
                    <input type="text" name="dynamic_fields[capacity]" value="{{ old('dynamic_fields.capacity') }}" placeholder="Mis. 50 orang" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Durasi Penggunaan</label>
                    <input type="text" name="dynamic_fields[duration]" value="{{ old('dynamic_fields.duration') }}" placeholder="Mis. 3 hari" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                </div>
            </div>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="space-y-1">
                <label for="darurat-reason" class="block text-xs font-semibold text-ulin-espresso">Alasan Kebutuhan</label>
                <textarea id="darurat-reason" name="reason" rows="2" placeholder="Jelaskan dampak langsung yang mendasari kebutuhan layanan..."
                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">{{ old('reason') }}</textarea>
            </div>
            <div class="space-y-1">
                <label for="darurat-desc" class="block text-xs font-semibold text-ulin-espresso">Rincian Kebutuhan &amp; Kondisi *</label>
                <textarea id="darurat-desc" name="description" rows="2" required placeholder="Jelaskan spesifikasi, kondisi di lokasi, dan bantuan yang dibutuhkan..."
                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">{{ old('description') }}</textarea>
            </div>
        </div>
        <div class="flex items-center justify-between pt-2">
            <button type="button" data-laporkan-goto="1" class="rounded-full border border-ulin-border px-4 py-2 text-xs font-semibold text-ulin-espresso cursor-pointer">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
            </button>
            <button type="button" data-laporkan-goto="3" class="rounded-full bg-ulin-amber hover:bg-ulin-amber-hover px-5 py-2 text-xs font-semibold text-[#FAF6F0] cursor-pointer">
                Lanjut ke Lokasi &amp; Lampiran <i class="fa-solid fa-arrow-right ml-1"></i>
            </button>
        </div>
    </div>

    {{-- Step 3: Lokasi Peta & Lampiran (Mode A) --}}
    <div data-laporkan-step-panel="3" class="hidden space-y-3">
        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label for="darurat-location" class="text-xs font-semibold text-ulin-espresso">Lokasi Layanan (Samarinda) *</label>
                <button type="button" id="darurat-gps-btn" class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                    <i class="fa-solid fa-location-crosshairs text-ulin-amber"></i> Gunakan Lokasi Saya
                </button>
            </div>
            <div class="flex gap-2">
                <input id="darurat-map-search" type="text" placeholder="Cari lokasi di Kota Samarinda, Kalimantan Timur..."
                       class="flex-1 rounded-xl border border-ulin-border bg-ulin-cream px-3 py-1.5 text-xs text-ulin-espresso">
                <button type="button" id="darurat-map-search-btn" class="rounded-xl bg-ulin-sand px-3 py-1.5 text-xs font-semibold text-ulin-espresso cursor-pointer">Cari</button>
            </div>
            <div id="darurat-map" class="h-[180px] w-full rounded-xl border border-ulin-border overflow-hidden"></div>
            <input type="hidden" id="darurat-lat" name="lat" value="{{ old('lat') }}">
            <input type="hidden" id="darurat-lng" name="lng" value="{{ old('lng') }}">
            <input id="darurat-location" type="text" name="location" readonly required value="{{ old('location') }}"
                   placeholder="Otomatis terisi saat memilih titik pada peta"
                   onclick="document.getElementById('darurat-map')?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                   class="w-full rounded-xl border border-ulin-border bg-ulin-sand/50 px-3 py-2 text-xs text-ulin-espresso cursor-pointer">
            <p id="darurat-summary-place" class="text-[11px] text-ulin-muted">Klik peta untuk menandai titik lokasi di Kota Samarinda.</p>
        </div>

        <div class="space-y-1">
            <label for="darurat-file" class="block text-xs font-semibold text-ulin-espresso">Lampiran Bukti (Opsional · JPG/PNG/WEBP/PDF maks 5MB)</label>
            <input id="darurat-file" type="file" name="supporting_attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs text-ulin-muted">
            <div id="darurat-file-preview" style="display: none;" class="mt-2 flex-wrap items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/70 px-3 py-2 text-xs">
                <span id="darurat-file-name" class="truncate font-semibold text-ulin-espresso min-w-0 flex-1"></span>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" id="darurat-file-preview-btn" class="rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] cursor-pointer">
                        <i class="fa-solid fa-eye mr-1"></i> Pratinjau
                    </button>
                    <button type="button" id="darurat-file-change-btn" class="rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso cursor-pointer">
                        <i class="fa-solid fa-arrows-rotate mr-1"></i> Ganti
                    </button>
                    <button type="button" id="darurat-file-remove-btn" class="rounded-lg border border-rose-300 dark:border-rose-500/40 px-2.5 py-1 text-[11px] font-semibold text-rose-700 dark:text-rose-300 cursor-pointer">
                        <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                    </button>
                </div>
            </div>
        </div>

        <div id="darurat-sari-box" class="rounded-xl border border-ulin-border bg-ulin-cream/70 p-3 text-xs space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold text-ulin-espresso"><i class="fa-solid fa-robot text-ulin-amber mr-1"></i> Penilaian Asisten Sari</span>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" id="darurat-sari-preview-btn" class="hidden rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass-chart mr-1"></i> Pratinjau Audit Sari
                    </button>
                    <button type="button" id="darurat-sari-assess-btn" class="rounded-lg border border-ulin-amber/50 bg-ulin-card px-2.5 py-1 text-[11px] font-semibold text-ulin-amber hover:bg-ulin-amber hover:text-white cursor-pointer">
                        <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Nilai Isi &amp; Berkas
                    </button>
                </div>
            </div>
            <p id="darurat-sari-note" class="text-[11px] text-ulin-muted">Saat Anda mengunggah bukti atau menekan tombol nilai, Asisten Sari memeriksa kesesuaian isi dan memberi saran urgensi awal bagi Operator Posko.</p>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-ulin-border">
            <button type="button" data-laporkan-goto="2" class="rounded-full border border-ulin-border px-4 py-2 text-xs font-semibold text-ulin-espresso cursor-pointer">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
            </button>
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover px-6 py-2.5 text-xs font-semibold text-[#FAF6F0] shadow-sm cursor-pointer">
                <i class="fa-solid fa-paper-plane"></i>
                <span>Kirim Pengajuan</span>
            </button>
        </div>
    </div>
</form>

@once
{{-- Modal Pratinjau Data Sebelum Kirim (Sama seperti halaman Pengajuan) --}}
<div id="laporkan-preview-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="laporkan-preview-title"
     class="hidden fixed inset-0 z-[9998] items-center justify-center p-4 bg-black/55 backdrop-blur-[1px]">
    <div class="w-full max-w-lg rounded-2xl border border-ulin-border bg-ulin-card shadow-2xl overflow-hidden flex flex-col max-h-[88dvh]">
        <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between gap-3 shrink-0">
            <div>
                <p class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Konfirmasi Pengiriman</p>
                <h3 id="laporkan-preview-title" class="font-editorial text-lg">Pratinjau Data Laporan Anda</h3>
            </div>
            <button type="button" id="laporkan-preview-close" class="w-8 h-8 rounded-full hover:bg-white/15 flex items-center justify-center cursor-pointer" aria-label="Tutup pratinjau">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-2.5 text-xs">
            <div class="flex justify-between gap-3 border-b border-ulin-border/60 pb-2">
                <span class="font-semibold text-ulin-muted">Pelapor</span>
                <span id="lp-val-reporter" class="font-bold text-ulin-espresso text-right">-</span>
            </div>
            <div class="flex justify-between gap-3 border-b border-ulin-border/60 pb-2">
                <span class="font-semibold text-ulin-muted">Jenis Pelaporan</span>
                <span id="lp-val-mode" class="font-bold text-ulin-espresso text-right">-</span>
            </div>
            <div id="lp-row-incident" class="flex justify-between gap-3 border-b border-ulin-border/60 pb-2">
                <span class="font-semibold text-ulin-muted">Insiden / Kejadian</span>
                <span id="lp-val-incident" class="font-semibold text-ulin-espresso text-right">-</span>
            </div>
            <div id="lp-row-type" class="hidden flex justify-between gap-3 border-b border-ulin-border/60 pb-2">
                <span class="font-semibold text-ulin-muted">Jenis Kejadian</span>
                <span id="lp-val-type" class="font-semibold text-ulin-espresso text-right">-</span>
            </div>
            <div id="lp-row-category" class="flex justify-between gap-3 border-b border-ulin-border/60 pb-2">
                <span class="font-semibold text-ulin-muted">Kategori &amp; Penetapan Status</span>
                <span id="lp-val-category" class="font-semibold text-ulin-espresso text-right">-</span>
            </div>
            <div id="lp-row-title" class="flex justify-between gap-3 border-b border-ulin-border/60 pb-2">
                <span class="font-semibold text-ulin-muted">Judul</span>
                <span id="lp-val-title" class="font-semibold text-ulin-espresso text-right">-</span>
            </div>
            <div id="lp-row-extra" class="flex justify-between gap-3 border-b border-ulin-border/60 pb-2">
                <span id="lp-val-extra-label" class="font-semibold text-ulin-muted">Jumlah / Target Waktu</span>
                <span id="lp-val-extra" class="font-semibold text-ulin-espresso text-right">-</span>
            </div>
            <div class="space-y-1 border-b border-ulin-border/60 pb-2">
                <span class="font-semibold text-ulin-muted block">Deskripsi / Kronologi</span>
                <p id="lp-val-desc" class="text-ulin-espresso leading-relaxed">-</p>
            </div>
            <div class="space-y-1 border-b border-ulin-border/60 pb-2">
                <span class="font-semibold text-ulin-muted block">Lokasi / Daerah Terdampak</span>
                <p id="lp-val-location" class="font-semibold text-ulin-espresso">-</p>
                <div id="laporkan-preview-map-wrap" class="hidden pt-1">
                    <div id="laporkan-preview-map" class="h-[150px] w-full rounded-lg border border-ulin-border overflow-hidden"></div>
                </div>
            </div>
            <div class="space-y-2 border-t border-ulin-border/60 pt-2">
                <div id="lp-file-trigger-row" class="flex flex-wrap items-center justify-between gap-2 rounded-lg transition-colors">
                    <span class="font-semibold text-ulin-muted">Lampiran Bukti</span>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <span id="lp-val-file" class="font-semibold text-ulin-espresso text-right break-all">-</span>
                        <button type="button" id="lp-val-file-btn" style="display: none;"
                                class="shrink-0 rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover cursor-pointer inline-flex items-center gap-1">
                            <i class="fa-solid fa-eye"></i> Lihat Dokumen
                        </button>
                    </div>
                </div>
                <div id="laporkan-preview-doc-wrap" style="display: none;" class="pt-1">
                    <div id="laporkan-preview-doc-body" class="rounded-lg border border-ulin-border bg-ulin-cream/40 overflow-hidden"></div>
                </div>
            </div>
            <div id="lp-row-sari-audit" class="hidden rounded-xl border border-ulin-border bg-ulin-cream/65 p-3 space-y-1.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-ulin-espresso"><i class="fa-solid fa-robot text-ulin-amber mr-1"></i> Transparansi Hasil Cek AI Sari</span>
                    <button type="button" id="lp-open-sari-audit-btn" class="rounded-lg bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass-chart mr-1"></i> Pratinjau Audit Sari
                    </button>
                </div>
                <p id="lp-val-sari-note" class="text-[11px] text-ulin-muted leading-relaxed">-</p>
            </div>
        </div>
        <div class="px-5 py-3.5 border-t border-ulin-border bg-ulin-cream/60 flex items-center justify-end gap-2.5 shrink-0">
            <button type="button" id="laporkan-preview-cancel" class="px-4 py-2 rounded-full border border-ulin-border text-xs font-semibold text-ulin-espresso cursor-pointer">
                Ubah Kembali
            </button>
            <button type="button" id="laporkan-preview-confirm" class="px-5 py-2 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5">
                <i class="fa-solid fa-check-double"></i>
                <span>Konfirmasi &amp; Kirim</span>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('laporkan-public-form');
    const modeRadios = document.querySelectorAll('input[name="incident_mode"]');
    const existingStep1 = document.getElementById('darurat-existing-step1');
    const newWrap = document.getElementById('darurat-new-wrap');
    const stepPanels = document.querySelectorAll('[data-laporkan-step-panel]');
    const stepBtns = document.querySelectorAll('[data-laporkan-step-btn]');
    const previewModal = document.getElementById('laporkan-preview-modal');
    const previewClose = document.getElementById('laporkan-preview-close');
    const previewCancel = document.getElementById('laporkan-preview-cancel');
    const previewConfirm = document.getElementById('laporkan-preview-confirm');
    let existingMapCtrl = null;
    let newMapCtrl = null;
    let previewMapCtrl = null;
    let currentStep = 1;

    const showStep = (step) => {
        currentStep = Number(step);
        stepPanels.forEach((p) => p.classList.toggle('hidden', Number(p.dataset.laporkanStepPanel) !== currentStep));
        stepBtns.forEach((b) => {
            const active = Number(b.dataset.laporkanStepBtn) === currentStep;
            b.classList.toggle('bg-ulin-amber', active);
            b.classList.toggle('text-[#FAF6F0]', active);
            b.classList.toggle('bg-ulin-sand/70', !active);
            b.classList.toggle('text-ulin-espresso', !active);
        });
        if (currentStep === 3) setTimeout(() => existingMapCtrl?.invalidateSize(), 120);
        if (currentStep === 1) setTimeout(() => newMapCtrl?.invalidateSize(), 120);
    };
    window.__ulinLaporkanGoStep = showStep;

    stepBtns.forEach((b) => b.addEventListener('click', () => showStep(b.dataset.laporkanStepBtn)));
    document.querySelectorAll('[data-laporkan-goto]').forEach((b) => b.addEventListener('click', () => {
        const targetStep = Number(b.dataset.laporkanGoto);
        if (targetStep > currentStep && window.ulinValidateFormFields) {
            const curPane = document.querySelector(`[data-laporkan-step-panel="${currentStep}"]`);
            if (curPane && !window.ulinValidateFormFields(form, curPane).valid) {
                return;
            }
        }
        showStep(targetStep);
    }));

    const syncMode = () => {
        const mode = document.querySelector('input[name="incident_mode"]:checked')?.value || 'existing';
        const isNew = mode === 'new';
        existingStep1?.classList.toggle('hidden', isNew);
        newWrap?.classList.toggle('hidden', !isNew);
        document.querySelectorAll('[data-laporkan-step-btn="2"], [data-laporkan-step-btn="3"]').forEach((btn) => {
            btn.classList.toggle('hidden', isNew);
        });
        ['darurat-new-title', 'darurat-new-desc', 'darurat-new-location'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.required = isNew;
        });
        ['darurat-title', 'darurat-desc', 'darurat-location'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.required = !isNew;
        });
        if (isNew) showStep(1);
        setTimeout(() => {
            existingMapCtrl?.invalidateSize();
            newMapCtrl?.invalidateSize();
        }, 140);
    };

    modeRadios.forEach((r) => r.addEventListener('change', syncMode));
    syncMode();

    const dNewTypeSel = document.getElementById('darurat-new-type');
    const dNewTypeCustomWrap = document.getElementById('darurat-new-type-custom-wrap');
    const syncDaruratNewType = () => {
        if (!dNewTypeSel || !dNewTypeCustomWrap) return;
        dNewTypeCustomWrap.classList.toggle('hidden', dNewTypeSel.value !== 'Lainnya');
    };
    dNewTypeSel?.addEventListener('change', syncDaruratNewType);
    syncDaruratNewType();

    const dCatSel = document.getElementById('darurat-category-id');
    const syncDaruratDyn = () => {
        const opt = dCatSel?.selectedOptions?.[0];
        const name = (opt?.dataset?.name || opt?.textContent || '').toLowerCase();
        document.querySelectorAll('[data-darurat-dyn]').forEach((g) => g.classList.add('hidden'));
        let activeKey = 'fasilitas';
        if (name.includes('dispensasi') || name.includes('akademik')) activeKey = 'dispensasi';
        else if (name.includes('logistik') || name.includes('kesehatan') || name.includes('masker')) activeKey = 'logistik';
        document.querySelector(`[data-darurat-dyn="${activeKey}"]`)?.classList.remove('hidden');
    };
    dCatSel?.addEventListener('change', syncDaruratDyn);
    syncDaruratDyn();

    const bindDaruratFilePreview = (inputId, boxId, nameId, previewBtnId, changeBtnId, removeBtnId) => {
        const fileInput = document.getElementById(inputId);
        const fileBox = document.getElementById(boxId);
        const fileName = document.getElementById(nameId);
        const previewBtn = document.getElementById(previewBtnId);
        const changeBtn = document.getElementById(changeBtnId);
        const removeBtn = document.getElementById(removeBtnId);
        let objUrl = null;
        const clearFile = () => {
            if (objUrl) { URL.revokeObjectURL(objUrl); objUrl = null; }
            if (fileInput) fileInput.value = '';
            if (fileName) fileName.textContent = '';
            if (fileBox) { fileBox.style.display = 'none'; fileBox.classList.add('hidden'); }
        };
        fileInput?.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            if (!file) { clearFile(); return; }
            if (!/\.(jpe?g|png|webp|pdf)$/i.test(file.name) || file.size > 5 * 1024 * 1024) {
                clearFile();
                window.ulinToast?.('File harus JPG/PNG/WEBP/PDF maksimal 5 MB.');
                return;
            }
            if (objUrl) URL.revokeObjectURL(objUrl);
            objUrl = URL.createObjectURL(file);
            if (fileName) fileName.textContent = `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
            if (fileBox) { fileBox.style.display = 'flex'; fileBox.classList.remove('hidden'); }
        });
        previewBtn?.addEventListener('click', () => { if (objUrl) window.openUlinDocPreview?.(objUrl, fileName?.textContent || ''); });
        changeBtn?.addEventListener('click', () => fileInput?.click());
        removeBtn?.addEventListener('click', () => { clearFile(); window.ulinToast?.('Lampiran file dihapus.'); });
    };
    bindDaruratFilePreview('darurat-file', 'darurat-file-preview', 'darurat-file-name', 'darurat-file-preview-btn', 'darurat-file-change-btn', 'darurat-file-remove-btn');
    bindDaruratFilePreview('darurat-new-file', 'darurat-new-file-preview', 'darurat-new-file-name', 'darurat-new-file-preview-btn', 'darurat-new-file-change-btn', 'darurat-new-file-remove-btn');

    const incSelect = document.getElementById('darurat-incident-id');
    const syncIncMeta = () => {
        const opt = incSelect?.selectedOptions?.[0];
        if (!opt) return;
        const m = document.getElementById('darurat-inc-meta');
        const s = document.getElementById('darurat-inc-source');
        const d = document.getElementById('darurat-inc-desc');
        if (m) m.textContent = opt.dataset.meta || '-';
        if (s) s.textContent = opt.dataset.source || '-';
        if (d) d.textContent = opt.dataset.desc || '-';
    };
    incSelect?.addEventListener('change', syncIncMeta);
    syncIncMeta();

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

    window.addEventListener('ulin:laporkan-modal-opened', () => {
        setTimeout(() => {
            existingMapCtrl?.invalidateSize();
            newMapCtrl?.invalidateSize();
        }, 220);
    });

    if (previewModal && previewModal.parentElement !== document.body) {
        document.body.appendChild(previewModal);
    }

    let previewDocUrl = null;
    const fileRowEl = document.getElementById('lp-file-trigger-row');
    const fileTextEl = document.getElementById('lp-val-file');
    const fileBtnEl = document.getElementById('lp-val-file-btn');
    const docWrapEl = document.getElementById('laporkan-preview-doc-wrap');
    const docBodyEl = document.getElementById('laporkan-preview-doc-body');

    const toggleDocPreview = () => {
        if (!docWrapEl || !fileBtnEl || !docBodyEl?.childElementCount) return;
        const willShow = docWrapEl.style.display === 'none' || docWrapEl.classList.contains('hidden');
        docWrapEl.classList.remove('hidden');
        docWrapEl.style.display = willShow ? 'block' : 'none';
        fileBtnEl.innerHTML = willShow
            ? '<i class="fa-solid fa-eye-slash"></i> Sembunyikan'
            : '<i class="fa-solid fa-eye"></i> Lihat Dokumen';
        if (willShow) {
            setTimeout(() => docWrapEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 50);
        }
    };

    const renderPreviewAttachment = (file) => {
        if (previewDocUrl) {
            URL.revokeObjectURL(previewDocUrl);
            previewDocUrl = null;
        }
        if (docBodyEl) docBodyEl.innerHTML = '';
        if (docWrapEl) docWrapEl.style.display = 'none';

        if (!file) {
            if (fileRowEl) {
                fileRowEl.classList.remove('cursor-pointer', 'hover:bg-ulin-sand/40', 'px-2', 'py-1', '-mx-2');
                fileRowEl.onclick = null;
            }
            if (fileTextEl) {
                fileTextEl.textContent = 'Tidak ada lampiran';
                fileTextEl.classList.remove('cursor-pointer', 'underline', 'decoration-ulin-amber/60', 'hover:text-ulin-amber');
                fileTextEl.onclick = null;
            }
            if (fileBtnEl) {
                fileBtnEl.style.display = 'none';
                fileBtnEl.onclick = null;
            }
            return;
        }

        const sizeKb = Math.max(1, Math.round(file.size / 1024));
        if (fileRowEl) {
            fileRowEl.classList.add('cursor-pointer', 'hover:bg-ulin-sand/40', 'px-2', 'py-1', '-mx-2');
            fileRowEl.onclick = toggleDocPreview;
        }
        if (fileTextEl) {
            fileTextEl.textContent = `${file.name} (${sizeKb} KB)`;
            fileTextEl.classList.add('cursor-pointer', 'underline', 'decoration-ulin-amber/60', 'hover:text-ulin-amber');
        }

        if (docBodyEl) {
            previewDocUrl = URL.createObjectURL(file);
            const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
            if (isPdf) {
                const frame = document.createElement('iframe');
                frame.src = previewModalDocUrlSafe(previewDocUrl);
                frame.title = file.name;
                frame.className = 'w-full h-[260px] bg-white';
                docBodyEl.appendChild(frame);
            } else {
                const img = document.createElement('img');
                img.src = previewDocUrl;
                img.alt = file.name;
                img.className = 'w-full max-h-[260px] object-contain bg-black/5 mx-auto';
                docBodyEl.appendChild(img);
            }
        }

        if (fileBtnEl) {
            fileBtnEl.style.display = 'inline-flex';
            fileBtnEl.innerHTML = '<i class="fa-solid fa-eye"></i> Lihat Dokumen';
            fileBtnEl.onclick = (evt) => {
                evt.stopPropagation();
                toggleDocPreview();
            };
        }
    };

    const previewModalDocUrlSafe = (url) => String(url || '');

    const closePreview = () => {
        previewModal?.classList.add('hidden');
        previewModal?.classList.remove('flex');
        if (previewDocUrl) {
            URL.revokeObjectURL(previewDocUrl);
            previewDocUrl = null;
        }
        if (docBodyEl) docBodyEl.innerHTML = '';
        if (docWrapEl) docWrapEl.style.display = 'none';
    };
    previewClose?.addEventListener('click', closePreview);
    previewCancel?.addEventListener('click', closePreview);
    previewModal?.addEventListener('click', (e) => {
        if (e.target === previewModal) closePreview();
    });

    previewConfirm?.addEventListener('click', () => {
        if (!form) return;
        form.dataset.confirmed = '1';
        closePreview();
        form.submit();
    });

    form?.addEventListener('submit', (e) => {
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();

        if (window.ulinValidateFormFields) {
            const check = window.ulinValidateFormFields(form);
            if (!check.valid) return;
        }

        const guestInput = document.getElementById('darurat-guest-name');
        const mode = document.querySelector('input[name="incident_mode"]:checked')?.value || 'existing';
        const reporterText = guestInput ? `${guestInput.value.trim()} (Akun Pemohon Otomatis)` : 'Akun Terdaftar';
        document.getElementById('lp-val-reporter').textContent = reporterText;

        let latVal = '';
        let lngVal = '';
        let selectedFile = null;

        if (mode === 'new') {
            const nTitle = document.getElementById('darurat-new-title')?.value?.trim() || '';
            const nDesc = document.getElementById('darurat-new-desc')?.value?.trim() || '';
            const nLoc = document.getElementById('darurat-new-location')?.value?.trim() || '';
            const rawType = document.getElementById('darurat-new-type')?.value || 'Lainnya';
            const customType = document.getElementById('darurat-new-type-custom')?.value?.trim() || '';
            const nType = rawType === 'Lainnya' && customType ? `Lainnya (${customType})` : rawType;
            const nAt = document.getElementById('darurat-new-occurred-at')?.value?.trim() || '';
            const nScope = document.getElementById('darurat-new-scope')?.value?.trim() || '';
            const nCount = document.getElementById('darurat-new-count')?.value?.trim() || '';
            if (!nTitle || !nDesc || !nLoc) {
                const missingEl = !nTitle
                    ? document.getElementById('darurat-new-title')
                    : (!nDesc ? document.getElementById('darurat-new-desc') : document.getElementById('darurat-new-location'));
                window.ulinFocusFieldError?.(missingEl, null, form);
                return;
            }
            latVal = document.getElementById('darurat-new-lat')?.value || '';
            lngVal = document.getElementById('darurat-new-lng')?.value || '';

            document.getElementById('lp-val-mode').textContent = 'B. Laporkan Kejadian Baru';
            document.getElementById('lp-row-incident').classList.add('hidden');
            document.getElementById('lp-row-category').classList.add('hidden');
            document.getElementById('lp-row-type').classList.remove('hidden');
            document.getElementById('lp-val-type').textContent = nType;
            document.getElementById('lp-val-title').textContent = nTitle;
            document.getElementById('lp-val-extra-label').textContent = 'Waktu & Dampak Kejadian';
            document.getElementById('lp-val-extra').textContent = [
                nAt ? nAt.replace('T', ' ') : null,
                nScope || null,
                nCount ? `${nCount} orang` : null,
            ].filter(Boolean).join(' · ') || '-';
            document.getElementById('lp-val-desc').textContent = nDesc;
            document.getElementById('lp-val-location').textContent = nLoc;
            selectedFile = document.getElementById('darurat-new-file')?.files?.[0] || null;
        } else {
            const titleVal = document.getElementById('darurat-title')?.value?.trim() || '';
            const descVal = document.getElementById('darurat-desc')?.value?.trim() || '';
            const locVal = document.getElementById('darurat-location')?.value?.trim() || '';
            const qtyVal = document.getElementById('darurat-quantity')?.value?.trim() || '';
            const unitVal = document.getElementById('darurat-unit-measure')?.value?.trim() || '';
            const neededVal = document.getElementById('darurat-needed-at')?.value?.trim() || '';
            if (!titleVal || !descVal || !locVal) {
                const missingEl = !titleVal
                    ? document.getElementById('darurat-title')
                    : (!descVal ? document.getElementById('darurat-desc') : document.getElementById('darurat-location'));
                window.ulinFocusFieldError?.(missingEl, null, form);
                return;
            }
            latVal = document.getElementById('darurat-lat')?.value || '';
            lngVal = document.getElementById('darurat-lng')?.value || '';

            const incText = incSelect?.selectedOptions?.[0]?.textContent?.trim() || '-';
            const catText = document.getElementById('darurat-category-id')?.selectedOptions?.[0]?.textContent?.trim() || '-';
            const urgText = window.__daruratSariLabel
                ? `Saran AI Sari: ${window.__daruratSariLabel} (Ditetapkan Operator Posko)`
                : 'Saran AI Sari · Ditetapkan Operator Posko';

            document.getElementById('lp-val-mode').textContent = 'A. Insiden yang Sedang Terjadi';
            document.getElementById('lp-row-incident').classList.remove('hidden');
            document.getElementById('lp-row-category').classList.remove('hidden');
            document.getElementById('lp-row-type').classList.add('hidden');
            document.getElementById('lp-val-incident').textContent = incText;
            document.getElementById('lp-val-category').textContent = `${catText} · ${urgText}`;
            document.getElementById('lp-val-title').textContent = titleVal;
            document.getElementById('lp-val-extra-label').textContent = 'Jumlah & Target Waktu';
            document.getElementById('lp-val-extra').textContent = [
                qtyVal ? `${qtyVal}${unitVal ? ` ${unitVal}` : ''}` : null,
                neededVal ? `Target: ${neededVal.replace('T', ' ')}` : null,
            ].filter(Boolean).join(' · ') || 'Tidak ditentukan';
            document.getElementById('lp-val-desc').textContent = descVal;
            document.getElementById('lp-val-location').textContent = locVal;
            selectedFile = document.getElementById('darurat-file')?.files?.[0] || null;
        }

        renderPreviewAttachment(selectedFile);

        const lpSariRow = document.getElementById('lp-row-sari-audit');
        const lpSariNote = document.getElementById('lp-val-sari-note');
        const lpSariBtn = document.getElementById('lp-open-sari-audit-btn');
        if (lpSariRow && lpSariNote) {
            lpSariRow.classList.remove('hidden');
            if (window.__daruratSariAudit) {
                lpSariNote.textContent = window.__daruratSariAudit.summary || '-';
                lpSariBtn?.classList.remove('hidden');
            } else {
                lpSariNote.textContent = 'AI Sari sedang memeriksa kelengkapan isi & kesesuaian berkas bukti Anda...';
                lpSariBtn?.classList.add('hidden');
                runDaruratSariAssessment(selectedFile).then(() => {
                    if (window.__daruratSariAudit) {
                        lpSariNote.textContent = window.__daruratSariAudit.summary || '-';
                        lpSariBtn?.classList.remove('hidden');
                    }
                });
            }
        }

        const pMapWrap = document.getElementById('laporkan-preview-map-wrap');
        const pMapEl = document.getElementById('laporkan-preview-map');
        const pLat = parseFloat(latVal);
        const pLng = parseFloat(lngVal);
        if (pMapWrap && pMapEl && window.UlinMaps && Number.isFinite(pLat) && Number.isFinite(pLng)) {
            pMapWrap.classList.remove('hidden');
            setTimeout(() => {
                window.UlinMaps.renderStaticPinMap(pMapEl, pLat, pLng, previewMapCtrl, 15).then((c) => {
                    previewMapCtrl = c;
                });
            }, 100);
        } else {
            pMapWrap?.classList.add('hidden');
        }

        previewModal?.classList.remove('hidden');
        previewModal?.classList.add('flex');
    });

    let daruratBlobUrl = null;
    const openDaruratAuditDrawer = () => {
        if (window.__daruratSariAudit) {
            window.openUlinSariAuditPreview?.(window.__daruratSariAudit, daruratBlobUrl);
        }
    };
    document.getElementById('darurat-sari-preview-btn')?.addEventListener('click', openDaruratAuditDrawer);
    document.getElementById('lp-open-sari-audit-btn')?.addEventListener('click', openDaruratAuditDrawer);

    const runDaruratSariAssessment = async (fileObj = null) => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const isNew = document.querySelector('input[name="incident_mode"]:checked')?.value === 'new';
        const fd = new FormData();
        if (!isNew) {
            fd.append('incident_id', document.getElementById('darurat-incident-id')?.value || '');
        } else {
            fd.append('new_incident_title', document.getElementById('darurat-new-title')?.value || '');
        }
        fd.append('title', isNew
            ? (document.getElementById('darurat-new-title')?.value || '')
            : (document.getElementById('darurat-title')?.value || ''));
        fd.append('service_category_id', document.getElementById('darurat-category-id')?.value || '');
        fd.append('new_incident_type', document.getElementById('darurat-new-type')?.value || '');
        fd.append('location', isNew
            ? (document.getElementById('darurat-new-location')?.value || '')
            : (document.getElementById('darurat-location')?.value || ''));
        fd.append('lat', isNew
            ? (document.getElementById('darurat-new-lat')?.value || '')
            : (document.getElementById('darurat-lat')?.value || ''));
        fd.append('lng', isNew
            ? (document.getElementById('darurat-new-lng')?.value || '')
            : (document.getElementById('darurat-lng')?.value || ''));
        fd.append('reason', document.getElementById('darurat-reason')?.value || '');
        fd.append('description', isNew
            ? (document.getElementById('darurat-new-desc')?.value || '')
            : (document.getElementById('darurat-desc')?.value || ''));
        const activeFile = fileObj || (isNew
            ? document.getElementById('darurat-new-file')?.files?.[0]
            : document.getElementById('darurat-file')?.files?.[0]);
        if (daruratBlobUrl) {
            URL.revokeObjectURL(daruratBlobUrl);
            daruratBlobUrl = null;
        }
        if (activeFile) {
            fd.append('attachment', activeFile);
            daruratBlobUrl = URL.createObjectURL(activeFile);
        }

        try {
            const res = await fetch('{{ route('api.sari.assess') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: fd,
            });
            if (!res.ok) return;
            const json = await res.json();
            window.__daruratSariLabel = json.suggested_urgency_label || null;
            window.__daruratSariAudit = json.audit_preview || null;
            const msg = `Saran Awal AI Sari: ${json.suggested_urgency_label || 'Sedang'} · ${json.review_note || ''}`;
            const noteEl = document.getElementById('darurat-sari-note');
            if (noteEl) noteEl.textContent = msg;
            document.getElementById('darurat-sari-preview-btn')?.classList.toggle('hidden', !window.__daruratSariAudit);
            const slot = document.getElementById('darurat-new-sari-slot');
            if (isNew && slot) {
                slot.innerHTML = `<div class="rounded-xl border border-ulin-border bg-ulin-cream/70 p-3 text-xs space-y-1.5"><div class="flex flex-wrap items-center justify-between gap-2"><p class="font-bold text-ulin-espresso"><i class="fa-solid fa-robot text-ulin-amber mr-1"></i> Penilaian AI Sari</p><button type="button" id="darurat-new-sari-preview-btn" class="rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] cursor-pointer"><i class="fa-solid fa-magnifying-glass-chart mr-1"></i> Pratinjau Audit Sari</button></div><p class="text-[11px] text-ulin-muted"></p></div>`;
                slot.querySelector('p.text-ulin-muted').textContent = msg;
                document.getElementById('darurat-new-sari-preview-btn')?.addEventListener('click', openDaruratAuditDrawer);
            }
        } catch {
            // ignore transient network errors
        }
    };

    document.getElementById('darurat-sari-assess-btn')?.addEventListener('click', () => runDaruratSariAssessment());
    document.getElementById('darurat-file')?.addEventListener('change', (e) => {
        if (e.target?.files?.[0]) runDaruratSariAssessment(e.target.files[0]);
    });
    document.getElementById('darurat-new-file')?.addEventListener('change', (e) => {
        if (e.target?.files?.[0]) runDaruratSariAssessment(e.target.files[0]);
    });
});
</script>
@endpush
@endonce
