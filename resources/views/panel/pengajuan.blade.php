@extends('layouts.panel')

@section('title', 'Pengajuan Layanan Darurat · ULin')
@section('header_kicker', 'LAYANAN PEMOHON')
@section('header_title', $editTicket ? "Perbaiki Permohonan {$editTicket->ticket_code}" : 'Ajukan Layanan Darurat')
@section('header_subtitle', 'Lengkapi tiga langkah pengajuan secara terstruktur. Draf dapat disimpan sewaktu-waktu.')

@section('content')
@php
    $draftPayload = $draft?->payload ?? [];
    $initStep = $editTicket ? 2 : (int) ($draft?->step ?? 1);
@endphp
<div class="space-y-6">
    @if ($editTicket)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50/80 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <div>
                <p class="font-bold"><i class="fa-solid fa-rotate-left mr-1"></i> Mode Perbaikan In-Place ({{ $editTicket->ticket_code }})</p>
                <p class="mt-0.5">{{ $editTicket->revision_note ?: 'Silakan lengkapi atau perbaiki rincian permohonan Anda lalu kirim ulang.' }}</p>
            </div>
            <a href="{{ route('panel.pengajuan') }}" class="rounded-lg border border-amber-400 dark:border-amber-500/40 bg-white/80 dark:bg-amber-950/60 px-3 py-1.5 font-semibold text-amber-900 dark:text-amber-200 hover:bg-white dark:hover:bg-amber-950">
                Buat Pengajuan Baru
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <div class="xl:col-span-8">
            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-2xs sm:p-6">
                <form method="POST"
                      id="pengajuan-wizard-form"
                      action="{{ $editTicket ? route('panel.pengajuan.update', $editTicket->ticket_code) : route('panel.pengajuan.store') }}"
                      enctype="multipart/form-data"
                      class="space-y-5">
                    @csrf
                    @if ($editTicket)
                        @method('PUT')
                    @endif

                    {{-- 3-Step Indicator --}}
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 border-b border-ulin-border pb-4">
                        @foreach ([
                            1 => ['icon' => 'fa-shield-halved', 'title' => '1. Informasi Insiden'],
                            2 => ['icon' => 'fa-file-lines', 'title' => '2. Kebutuhan Layanan'],
                            3 => ['icon' => 'fa-paperclip', 'title' => '3. Lampiran & Konfirmasi'],
                        ] as $stepNum => $stepMeta)
                            <button type="button"
                                    data-pengajuan-step="{{ $stepNum }}"
                                    class="pengajuan-step-btn flex items-center gap-2 rounded-xl border px-3.5 py-2.5 min-h-[44px] text-left text-xs font-semibold transition cursor-pointer {{ $stepNum === 1 ? 'border-ulin-amber bg-ulin-amber text-[#FAF6F0]' : 'border-ulin-border bg-ulin-cream/70 text-ulin-espresso hover:border-ulin-amber' }}">
                                <i class="fa-solid {{ $stepMeta['icon'] }}"></i>
                                <span class="truncate">{{ $stepMeta['title'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    {{-- ============================================================
                         STEP 1: INFORMASI INSIDEN
                         ============================================================ --}}
                    <div data-pengajuan-pane="1" class="space-y-4">
                        @if (! $editTicket)
                            <div class="rounded-xl border border-ulin-border bg-ulin-cream/65 p-4 space-y-3">
                                <p class="text-xs font-bold text-ulin-espresso">Apakah permohonan ini berkaitan dengan insiden yang sedang terjadi?</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs font-semibold">
                                    <label class="flex items-start gap-2.5 rounded-xl border border-ulin-border bg-ulin-card p-3 cursor-pointer hover:border-ulin-amber">
                                        <input type="radio" name="incident_mode" value="existing" @checked(old('incident_mode', $draftPayload['incident_mode'] ?? ($activeIncidents->isNotEmpty() ? 'existing' : 'new')) === 'existing') class="mt-0.5 h-4 w-4">
                                        <span>
                                            <span class="block font-bold text-ulin-espresso">A. Insiden yang Sedang Terjadi</span>
                                            <span class="block text-[11px] font-normal text-ulin-muted mt-0.5">Pilih kejadian resmi yang telah diverifikasi Posko.</span>
                                        </span>
                                    </label>
                                    <label class="flex items-start gap-2.5 rounded-xl border border-ulin-border bg-ulin-card p-3 cursor-pointer hover:border-ulin-amber">
                                        <input type="radio" name="incident_mode" value="new" @checked(old('incident_mode', $draftPayload['incident_mode'] ?? ($activeIncidents->isEmpty() ? 'new' : 'existing')) === 'new') class="mt-0.5 h-4 w-4">
                                        <span>
                                            <span class="block font-bold text-ulin-espresso">B. Laporkan Kejadian Baru</span>
                                            <span class="block text-[11px] font-normal text-ulin-muted mt-0.5">Fokus laporkan kejadian baru untuk diaudit Posko.</span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            {{-- Mode A: Verified Active Incidents (No other users' PII) --}}
                            <div id="pengajuan-existing-incident-wrap" class="space-y-3">
                                <label for="pengajuan-incident-id" class="block text-xs font-semibold text-ulin-espresso">Insiden yang Sedang Terjadi *</label>
                                <select id="pengajuan-incident-id" name="incident_id"
                                        class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                    @foreach ($activeIncidents as $inc)
                                        @php
                                            $firstReport = $inc->reports->first();
                                            $sourceLabel = $firstReport
                                                ? 'Dilaporkan oleh: ' . ($firstReport->reporter?->name ?? 'Pemohon') . ' (' . $firstReport->report_code . ')'
                                                : 'Ditetapkan oleh: ' . ($inc->creator?->name ?? 'Operator Posko') . ' (Posko)';
                                        @endphp
                                        <option value="{{ $inc->id }}"
                                                data-type="{{ $inc->type }}"
                                                data-area="{{ $inc->affected_area ?: 'Area Institusi' }}"
                                                data-started="{{ $inc->started_at?->format('d M Y H:i') ?? '-' }}"
                                                data-source="{{ $sourceLabel }}"
                                                data-desc="{{ $inc->description }}"
                                                @selected(old('incident_id', $draftPayload['incident_id'] ?? '') == $inc->id)>
                                            {{ $inc->title }} ({{ \App\Support\UlinPrdService::humanUrgency($inc->severity_level) }})
                                        </option>
                                    @endforeach
                                </select>
                                <div id="existing-incident-summary" class="rounded-xl border border-ulin-border bg-ulin-sand/50 p-3.5 text-xs space-y-1">
                                    <p class="font-bold text-ulin-espresso" id="inc-summary-meta">-</p>
                                    <p class="text-[11px] font-semibold text-ulin-amber" id="inc-summary-source">-</p>
                                    <p class="text-ulin-muted" id="inc-summary-desc">-</p>
                                </div>
                            </div>

                            {{-- Mode B: Report New Incident (Creates IncidentReport PENDING_VERIFICATION) --}}
                            <div id="pengajuan-new-incident-fields" class="hidden space-y-3 rounded-xl border border-ulin-border bg-ulin-cream/55 p-4">
                                <div class="rounded-lg border border-amber-300/70 bg-amber-50/70 px-3 py-2 text-[11px] text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                                    <i class="fa-solid fa-shield-halved mr-1"></i> Kejadian baru yang Anda laporkan berstatus <strong>Menunggu Verifikasi</strong> dan tidak langsung disiarkan hingga Operator Posko memvalidasinya.
                                </div>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Nama Kejadian Baru *</label>
                                        <input type="text" name="new_incident_title" id="new-incident-title-input"
                                               value="{{ old('new_incident_title', $draftPayload['new_incident_title'] ?? '') }}"
                                               placeholder="Contoh: Banjir Area Gedung Olahraga"
                                               class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Jenis Kejadian *</label>
                                        <select name="new_incident_type" id="pengajuan-new-incident-type" data-searchable-select="Cari jenis kejadian..." class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                            @foreach (\App\Support\UlinPrdService::incidentTypes() as $it)
                                                <option value="{{ $it }}" @selected(old('new_incident_type', $draftPayload['new_incident_type'] ?? '') === $it)>{{ $it }}</option>
                                            @endforeach
                                        </select>
                                        <div id="pengajuan-new-type-custom-wrap" class="mt-2 {{ old('new_incident_type', $draftPayload['new_incident_type'] ?? '') === 'Lainnya' ? '' : 'hidden' }}">
                                            <input type="text" name="new_incident_type_custom" id="pengajuan-new-type-custom"
                                                   value="{{ old('new_incident_type_custom', $draftPayload['new_incident_type_custom'] ?? '') }}"
                                                   placeholder="Sebutkan jenis kejadian lainnya..."
                                                   class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Waktu Kejadian</label>
                                        <input type="datetime-local" name="new_incident_occurred_at" value="{{ old('new_incident_occurred_at') }}"
                                               class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso">
                                    </div>
                                    <div>
                                        <label for="new-incident-location-input" class="mb-1 block text-xs font-semibold text-ulin-espresso">Daerah yang Terdampak *</label>
                                        <input type="text" name="new_incident_location" id="new-incident-location-input" readonly
                                               value="{{ old('new_incident_location', $draftPayload['new_incident_location'] ?? '') }}"
                                               placeholder="Klik untuk memilih lokasi pada peta..."
                                               title="Klik untuk mengarahkan ke peta lokasi kejadian"
                                               class="w-full rounded-xl border border-ulin-border bg-ulin-sand/45 px-3 py-2 text-xs text-ulin-espresso cursor-pointer focus:border-ulin-amber focus:outline-none">
                                    </div>
                                    <div id="pengajuan-new-map-wrap" class="sm:col-span-2 rounded-xl border border-ulin-border bg-ulin-card/80 p-3.5 space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <label class="text-xs font-semibold text-ulin-espresso">Lokasi Kejadian (Pilih pada Peta)</label>
                                            <button type="button" id="pengajuan-new-gps-btn"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                                <i class="fa-solid fa-location-crosshairs text-ulin-amber"></i> Gunakan Lokasi Saat Ini
                                            </button>
                                        </div>
                                        <div class="flex gap-2">
                                            <input type="text" id="pengajuan-new-map-search" placeholder="Cari lokasi di Kota Samarinda, Kalimantan Timur..."
                                                   class="flex-1 rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                            <button type="button" id="pengajuan-new-map-search-btn"
                                                    class="rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                                <i class="fa-solid fa-magnifying-glass mr-1"></i> Cari
                                            </button>
                                        </div>
                                        <div id="pengajuan-new-map" class="h-[200px] w-full rounded-xl border border-ulin-border overflow-hidden"></div>
                                        <input type="hidden" name="new_incident_lat" id="pengajuan-new-lat" value="{{ old('new_incident_lat', $draftPayload['new_incident_lat'] ?? '') }}">
                                        <input type="hidden" name="new_incident_lng" id="pengajuan-new-lng" value="{{ old('new_incident_lng', $draftPayload['new_incident_lng'] ?? '') }}">
                                        <div class="rounded-lg border border-ulin-border/70 bg-ulin-cream/70 px-3 py-2 text-[11px] text-ulin-espresso">
                                            <span class="font-bold text-ulin-amber"><i class="fa-solid fa-map-pin mr-1"></i>Lokasi Terpilih:</span>
                                            <span id="pengajuan-new-summary-place">{{ old('new_incident_location', $draftPayload['new_incident_location'] ?? 'Klik peta untuk menandai titik lokasi kejadian') }}</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Cakupan Dampak</label>
                                        <input type="text" name="impact_scope" value="{{ old('impact_scope', $draftPayload['impact_scope'] ?? '') }}"
                                               placeholder="Mis. 1 Gedung / 1 Fakultas / Lintas Area"
                                               class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Perkiraan Jumlah Terdampak</label>
                                        <input type="number" min="1" name="estimated_affected_count" value="{{ old('estimated_affected_count', $draftPayload['estimated_affected_count'] ?? '') }}"
                                               placeholder="Opsional (angka)"
                                               class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso">
                                    </div>
                                </div>
                                <div>
                                    <label for="new-incident-desc-input" class="mb-1 block text-xs font-semibold text-ulin-espresso">Deskripsi Kejadian *</label>
                                    <textarea id="new-incident-desc-input" name="new_incident_description" rows="2" placeholder="Ceritakan kronologi singkat kejadian yang terjadi..."
                                              class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso">{{ old('new_incident_description', $draftPayload['new_incident_description'] ?? '') }}</textarea>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Bukti Pendukung Kejadian (Opsional, JPG/PNG/PDF)</label>
                                    <input type="file" name="report_attachment" id="pengajuan-report-file-input" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs text-ulin-muted">
                                    <div id="pengajuan-report-file-preview" style="display: none;" class="mt-2 flex-wrap items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs">
                                        <span id="pengajuan-report-file-name" class="truncate font-semibold text-ulin-espresso min-w-0 flex-1"></span>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button" id="pengajuan-report-file-preview-btn" class="rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover cursor-pointer">
                                                <i class="fa-solid fa-eye mr-1"></i> Pratinjau
                                            </button>
                                            <button type="button" id="pengajuan-report-file-change-btn" class="rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                                <i class="fa-solid fa-arrows-rotate mr-1"></i> Ganti
                                            </button>
                                            <button type="button" id="pengajuan-report-file-remove-btn" class="rounded-lg border border-rose-300 dark:border-rose-500/40 px-2.5 py-1 text-[11px] font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 cursor-pointer">
                                                <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                                            </button>
                                        </div>
                                    </div>
                                    <div id="pengajuan-report-sari-slot" class="mt-2"></div>
                                </div>
                            </div>
                        @else
                            <div class="rounded-xl border border-ulin-border bg-ulin-cream/70 p-3.5 text-xs">
                                <p class="font-bold text-ulin-espresso">Konteks Kejadian:</p>
                                <p class="mt-0.5 text-ulin-muted">{{ $editTicket->incident?->title ?? ($editTicket->incidentReport ? "Laporan {$editTicket->incidentReport->report_code}: {$editTicket->incidentReport->title}" : '-') }}</p>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                            <button type="button" data-save-draft class="rounded-xl border border-ulin-border bg-ulin-sand/70 px-4 py-2.5 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                <i class="fa-regular fa-floppy-disk mr-1"></i> Simpan Draf
                            </button>
                            <button type="button" id="pengajuan-next-step2-btn" data-pengajuan-next="2"
                                    class="inline-flex items-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 min-h-[44px] text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                                <span>Lanjut ke Kebutuhan Layanan</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </button>
                            <button type="submit" id="pengajuan-submit-new-incident-btn"
                                    style="display: none;"
                                    class="inline-flex items-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 min-h-[44px] text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                                <i class="fa-solid fa-paper-plane"></i>
                                <span>Kirim Laporan Kejadian Baru</span>
                            </button>
                        </div>
                    </div>

                    {{-- ============================================================
                         STEP 2: KEBUTUHAN LAYANAN + DYNAMIC CATEGORY FIELDS + MAP
                         ============================================================ --}}
                    <div data-pengajuan-pane="2" class="hidden space-y-4">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Kategori Layanan *</label>
                                <select name="service_category_id" required id="service-category-select"
                                        class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}"
                                                data-name="{{ strtolower($cat->name) }}"
                                                data-unit="{{ $cat->defaultUnit?->name }}"
                                                @selected(($editTicket?->service_category_id ?? old('service_category_id', $draftPayload['service_category_id'] ?? '')) == $cat->id)>
                                            {{ $cat->name }} · {{ $cat->defaultUnit?->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Penetapan Status &amp; Urgensi</label>
                                <div class="rounded-xl border border-ulin-border bg-ulin-sand/45 px-3.5 py-2.5 text-[11px] text-ulin-espresso">
                                    <span class="font-bold text-ulin-amber"><i class="fa-solid fa-robot mr-1"></i> Disarankan Asisten Sari · Ditetapkan Operator Posko</span>
                                    <p class="mt-0.5 text-ulin-muted">Anda tidak perlu menentukan status (Kritis/Tinggi/dll.). Asisten Sari memberi penilaian awal saat unggah/simpan dan Operator Posko menetapkan status resminya.</p>
                                </div>
                                @if (! $editTicket)
                                    <input type="hidden" name="needs_triage" value="1">
                                @endif
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Judul Permohonan *</label>
                            <input type="text" name="title" id="pengajuan-title" required
                                   value="{{ old('title', $editTicket?->title ?? ($draftPayload['title'] ?? '')) }}"
                                   placeholder="Contoh: Dispensasi Kuliah Terdampak Kabut Asap"
                                   class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-sm text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Jumlah Kebutuhan</label>
                                <input type="text" name="quantity" value="{{ old('quantity', $editTicket?->quantity ?? ($draftPayload['quantity'] ?? '')) }}"
                                       placeholder="Mis. 150 / 1 ruang"
                                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Satuan</label>
                                <input type="text" name="unit_measure" value="{{ old('unit_measure', $editTicket?->unit_measure ?? ($draftPayload['unit_measure'] ?? '')) }}"
                                       placeholder="Pcs / Orang / Ruang / Hari"
                                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Waktu Dibutuhkan</label>
                                <input type="datetime-local" name="needed_at" value="{{ old('needed_at', $editTicket?->needed_at?->format('Y-m-d\TH:i')) }}"
                                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                            </div>
                        </div>

                        {{-- Dynamic Category-Specific Fields --}}
                        @php $dyn = old('dynamic_fields', $editTicket?->dynamic_fields ?? ($draftPayload['dynamic_fields'] ?? [])); @endphp
                        <div id="dynamic-category-box" class="rounded-xl border border-ulin-border bg-ulin-sand/45 p-4 space-y-3">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber" id="dynamic-category-heading">Informasi Tambahan Kategori</p>

                            <div data-dyn-group="dispensasi" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div>
                                    <label class="mb-1 block font-semibold">NIM / NIP / Identitas Akademik</label>
                                    <input type="text" name="dynamic_fields[academic_id]" value="{{ $dyn['academic_id'] ?? '' }}" placeholder="Contoh: 13522001 / Fakultas" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                                </div>
                                <div>
                                    <label class="mb-1 block font-semibold">Periode Dispensasi</label>
                                    <input type="text" name="dynamic_fields[dispensation_period]" value="{{ $dyn['dispensation_period'] ?? '' }}" placeholder="Mis. 24–28 Des 2026" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block font-semibold">Kegiatan / Mata Kuliah Terdampak</label>
                                    <input type="text" name="dynamic_fields[affected_activity]" value="{{ $dyn['affected_activity'] ?? '' }}" placeholder="Contoh: Praktikum & Kuliah Luring" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                                </div>
                            </div>

                            <div data-dyn-group="logistik" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div>
                                    <label class="mb-1 block font-semibold">Jenis Barang / Logistik</label>
                                    <input type="text" name="dynamic_fields[item_type]" value="{{ $dyn['item_type'] ?? '' }}" placeholder="Contoh: Masker N95, Tabung Oksigen" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                                </div>
                                <div>
                                    <label class="mb-1 block font-semibold">Titik Distribusi / Penerima</label>
                                    <input type="text" name="dynamic_fields[distribution_point]" value="{{ $dyn['distribution_point'] ?? '' }}" placeholder="Contoh: Posko Kesehatan Gedung B" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                                </div>
                            </div>

                            <div data-dyn-group="fasilitas" class="hidden grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                <div>
                                    <label class="mb-1 block font-semibold">Jenis Fasilitas</label>
                                    <input type="text" name="dynamic_fields[facility_type]" value="{{ $dyn['facility_type'] ?? '' }}" placeholder="Contoh: Ruang Aman Berfilter" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                                </div>
                                <div>
                                    <label class="mb-1 block font-semibold">Kapasitas Dibutuhkan</label>
                                    <input type="text" name="dynamic_fields[capacity]" value="{{ $dyn['capacity'] ?? '' }}" placeholder="Mis. 50 orang" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                                </div>
                                <div>
                                    <label class="mb-1 block font-semibold">Durasi Penggunaan</label>
                                    <input type="text" name="dynamic_fields[duration]" value="{{ $dyn['duration'] ?? '' }}" placeholder="Mis. 3 hari" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2">
                                </div>
                            </div>
                        </div>

                        {{-- Interactive Leaflet Map & Manual Location Picker --}}
                        <div class="rounded-2xl border border-ulin-border bg-ulin-cream/55 p-4 space-y-3">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <label class="block text-xs font-bold text-ulin-espresso">Lokasi Layanan &amp; Titik Peta *</label>
                                    <p class="text-[11px] text-ulin-muted">Isi nama lokasi secara manual atau pilih titik pada peta / GPS. Koordinat hanya disimpan jika Anda tentukan.</p>
                                </div>
                                <button type="button" id="pengajuan-gps-btn"
                                        class="inline-flex items-center gap-1.5 shrink-0 rounded-xl bg-ulin-espresso dark:bg-ulin-amber px-3 py-2 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover transition-colors cursor-pointer">
                                    <i class="fa-solid fa-location-crosshairs"></i>
                                    <span>Gunakan Lokasi Saya</span>
                                </button>
                            </div>

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <input type="text" id="pengajuan-map-search" placeholder="Cari lokasi di Kota Samarinda, Kalimantan Timur..."
                                       class="flex-1 rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                                <button type="button" id="pengajuan-map-search-btn"
                                        class="rounded-xl border border-ulin-border bg-ulin-card px-3.5 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Cari di Peta
                                </button>
                            </div>

                            <div id="pengajuan-map" class="h-[220px] sm:h-[250px] w-full rounded-xl border border-ulin-border overflow-hidden"></div>

                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-ulin-espresso">Nama Tempat / Alamat Lengkap *</label>
                                <input type="text" name="location" id="pengajuan-location-input" required readonly
                                       value="{{ old('location', $editTicket?->location ?? ($draftPayload['location'] ?? '')) }}"
                                       placeholder="Otomatis terisi saat memilih titik pada peta"
                                       onclick="document.getElementById('pengajuan-map')?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                                       class="w-full rounded-xl border border-ulin-border bg-ulin-sand/50 px-3 py-2 text-xs text-ulin-espresso cursor-pointer focus:border-ulin-amber focus:outline-none">
                            </div>
                            <input type="hidden" name="lat" id="pengajuan-lat" value="{{ old('lat', $editTicket?->lat ?? ($draftPayload['lat'] ?? '')) }}">
                            <input type="hidden" name="lng" id="pengajuan-lng" value="{{ old('lng', $editTicket?->lng ?? ($draftPayload['lng'] ?? '')) }}">

                            <div id="pengajuan-location-summary" class="rounded-lg border border-ulin-border/70 bg-ulin-card px-3 py-2 text-[11px] text-ulin-espresso">
                                <span class="font-bold text-ulin-amber"><i class="fa-solid fa-map-pin mr-1"></i>Lokasi:</span>
                                <span id="pengajuan-summary-place">{{ old('location', $editTicket?->location ?: 'Isi alamat atau pilih titik pada peta') }}</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Alasan Kebutuhan</label>
                                <textarea name="reason" rows="3" placeholder="Jelaskan dampak langsung yang mendasari kebutuhan layanan ini..."
                                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">{{ old('reason', $editTicket?->reason ?? ($draftPayload['reason'] ?? '')) }}</textarea>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Rincian Kebutuhan &amp; Kondisi *</label>
                                <textarea name="description" id="pengajuan-description" rows="3" required
                                          placeholder="Jelaskan spesifikasi, kondisi di lapangan, dan kontak penanggung jawab..."
                                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3.5 py-2.5 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">{{ old('description', $editTicket?->description ?? ($draftPayload['description'] ?? '')) }}</textarea>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                            <button type="button" data-pengajuan-prev="1"
                                    class="inline-flex items-center gap-2 rounded-xl border border-ulin-border px-4 py-2.5 min-h-[44px] text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand/60 cursor-pointer">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Sebelumnya</span>
                            </button>
                            <div class="flex items-center gap-2">
                                <button type="button" data-save-draft class="rounded-xl border border-ulin-border bg-ulin-sand/70 px-4 py-2.5 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                    <i class="fa-regular fa-floppy-disk mr-1"></i> Simpan Draf
                                </button>
                                <button type="button" data-pengajuan-next="3"
                                        class="inline-flex items-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 min-h-[44px] text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                                    <span>Tinjau &amp; Lampiran</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- ============================================================
                         STEP 3: LAMPIRAN, RINGKASAN & KONFIRMASI
                         ============================================================ --}}
                    <div data-pengajuan-pane="3" class="hidden space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Lampiran Pendukung (Gambar JPG/PNG/WEBP atau PDF, maks 5MB)</label>
                            <input type="file" name="supporting_attachment" id="pengajuan-file-input" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                   class="w-full rounded-xl border border-dashed border-ulin-border bg-ulin-cream px-3.5 py-2 text-xs text-ulin-muted file:mr-3 file:rounded-lg file:border-0 file:bg-ulin-amber file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                            <div id="pengajuan-file-preview" style="display: none;" class="mt-2 flex-wrap items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/70 px-3 py-2 text-xs">
                                <span id="pengajuan-file-name" class="truncate font-semibold text-ulin-espresso min-w-0 flex-1"></span>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" id="pengajuan-file-preview-btn" class="rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover cursor-pointer">
                                        <i class="fa-solid fa-eye mr-1"></i> Pratinjau
                                    </button>
                                    <button type="button" id="pengajuan-file-change-btn" class="rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                        <i class="fa-solid fa-arrows-rotate mr-1"></i> Ganti
                                    </button>
                                    <button type="button" id="pengajuan-file-remove-btn" class="rounded-lg border border-rose-300 dark:border-rose-500/40 px-2.5 py-1 text-[11px] font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 cursor-pointer">
                                        <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Penilaian & Saran Asisten Sari (Otomatis saat Upload / Simpan Draf) --}}
                        <div id="pengajuan-sari-box" class="rounded-xl border border-ulin-border bg-ulin-cream/70 p-4 text-xs space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-ulin-espresso"><i class="fa-solid fa-robot text-ulin-amber mr-1"></i> Partisipasi Penilaian Asisten Sari</p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span id="pengajuan-sari-badge" class="hidden rounded px-2 py-0.5 text-[10px] font-bold"></span>
                                    <button type="button" id="pengajuan-sari-preview-btn"
                                            class="hidden rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber cursor-pointer">
                                        <i class="fa-solid fa-magnifying-glass-chart mr-1"></i> Pratinjau Audit Sari
                                    </button>
                                    <button type="button" id="pengajuan-sari-assess-btn"
                                            class="rounded-lg border border-ulin-amber/50 bg-ulin-card px-2.5 py-1 text-[11px] font-semibold text-ulin-amber hover:bg-ulin-amber hover:text-white cursor-pointer">
                                        <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Nilai Isi &amp; Berkas
                                    </button>
                                </div>
                            </div>
                            <p id="pengajuan-sari-note" class="text-ulin-muted">Saat Anda mengunggah bukti atau menyimpan draf, Asisten Sari ikut memeriksa kebenaran isi serta memberi saran status sementara untuk Operator Posko.</p>
                            <div id="pengajuan-sari-actions" class="hidden flex-wrap items-center gap-2 pt-1">
                                <button type="button" id="pengajuan-sari-accept-btn" class="rounded-lg bg-[#067647] px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer">
                                    <i class="fa-solid fa-check mr-1"></i> Setujui Penilaian Sari
                                </button>
                                <button type="button" id="pengajuan-sari-reject-btn" class="rounded-lg border border-rose-300 dark:border-rose-500/40 px-2.5 py-1 text-[11px] font-semibold text-rose-700 dark:text-rose-300 cursor-pointer">
                                    <i class="fa-solid fa-xmark mr-1"></i> Tolak Saran Sari
                                </button>
                                <span id="pengajuan-sari-decision-label" class="text-[11px] font-semibold text-ulin-muted"></span>
                            </div>
                        </div>

                        {{-- Ringkasan Seluruh Isian --}}
                        <div class="rounded-xl border border-ulin-border bg-ulin-cream/65 p-4 text-xs space-y-2">
                            <p class="font-bold uppercase tracking-wider text-ulin-amber">Ringkasan Pengajuan</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <p><span class="text-ulin-muted">Judul:</span> <strong id="summary-title">-</strong></p>
                                <p><span class="text-ulin-muted">Kategori:</span> <strong id="summary-category">-</strong></p>
                                <p><span class="text-ulin-muted">Penetapan Status:</span> <strong id="summary-urgency">Saran AI Sari · Ditetapkan Operator Posko</strong></p>
                                <p><span class="text-ulin-muted">Lokasi:</span> <strong id="summary-location">-</strong></p>
                            </div>
                            <p><span class="text-ulin-muted">Rincian:</span> <span id="summary-description">-</span></p>
                        </div>

                        <div class="space-y-2 text-xs">
                            <label class="flex items-start gap-2 text-ulin-espresso cursor-pointer">
                                <input type="checkbox" name="location_confirmed" value="1" checked class="mt-0.5 h-4 w-4 rounded border-ulin-border text-ulin-amber">
                                <span>Saya mengonfirmasi alamat dan titik lokasi layanan di atas sudah sesuai.</span>
                            </label>
                            <label class="flex items-start gap-2 text-ulin-espresso cursor-pointer">
                                <input type="checkbox" id="truth-declaration" required checked class="mt-0.5 h-4 w-4 rounded border-ulin-border text-ulin-amber">
                                <span>Saya menyatakan informasi dan kebutuhan yang diajukan adalah benar sesuai kondisi darurat di lapangan.</span>
                            </label>
                        </div>

                        <div class="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center sm:justify-between">
                            <button type="button" data-pengajuan-prev="2"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-ulin-border px-4 py-2.5 min-h-[44px] text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand/60 cursor-pointer">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Sebelumnya</span>
                            </button>
                            <button type="submit" id="pengajuan-submit-btn"
                                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 min-h-[44px] text-sm font-semibold text-[#FAF6F0] shadow-xs transition hover:bg-ulin-amber-hover cursor-pointer disabled:opacity-60">
                                <i class="fa-solid fa-paper-plane" id="pengajuan-submit-icon"></i>
                                <span id="pengajuan-submit-label">{{ $editTicket ? 'Kirim Ulang Perbaikan (Tahap L' . $editTicket->approval_step . ')' : 'Kirim Permohonan Sekarang' }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Right Sidebar: Draf Tersimpan & Daftar Revisi --}}
        <div class="xl:col-span-4 space-y-4">
            @if ($draft && ! $editTicket)
                <div class="rounded-2xl border border-ulin-amber/40 bg-ulin-card p-5 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-ulin-amber"><i class="fa-solid fa-file-pen mr-1"></i> Draf Tersimpan</span>
                        <span class="text-[11px] text-ulin-muted">{{ $draft->updated_at?->diffForHumans() }}</span>
                    </div>
                    <p class="text-ulin-espresso font-semibold">{{ $draftPayload['title'] ?? 'Draf Pengajuan Layanan' }}</p>
                    <form method="POST" action="{{ route('panel.pengajuan.draft.clear') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-[11px] font-semibold text-[#B42318] hover:underline cursor-pointer">Hapus Draf</button>
                    </form>
                </div>
            @endif

            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 shadow-2xs space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="flex items-center gap-2 text-sm font-bold text-ulin-espresso">
                        <i class="fa-solid fa-pen-to-square text-ulin-amber"></i>
                        Perlu Revisi / Kelengkapan ({{ $revisions->count() }})
                    </h2>
                    <input type="text" data-ulin-search="pengajuan-revisions" placeholder="Cari revisi..."
                           class="w-full sm:w-40 rounded-lg border border-ulin-border bg-ulin-cream/80 px-2.5 py-1 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                </div>
                <p class="text-xs text-ulin-muted">Perbaiki permohonan langsung pada tiket yang sama tanpa membuat pengajuan duplikat.</p>

                <div class="space-y-2.5" data-ulin-list="pengajuan-revisions" data-per-page="4">
                    @forelse ($revisions as $d)
                        <a href="{{ route('panel.pengajuan', ['edit' => $d->ticket_code]) }}"
                           data-ulin-item
                           class="block rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 transition hover:border-ulin-amber">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-bold tabular-nums text-ulin-amber">{{ $d->ticket_code }}</span>
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Perlu Perbaikan</span>
                            </div>
                            <p class="mt-1 text-xs font-bold text-ulin-espresso">{{ $d->title }}</p>
                            <p class="mt-0.5 text-[11px] text-ulin-muted">{{ $d->revision_note }}</p>
                        </a>
                    @empty
                        <p class="rounded-xl bg-ulin-cream p-3 text-xs text-ulin-muted">Belum ada permohonan yang memerlukan perbaikan.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-3" id="pengajuan-my-reports-section">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-editorial text-lg text-ulin-espresso flex items-center gap-2">
                        <i class="fa-solid fa-bullhorn text-ulin-amber"></i>
                        Riwayat Laporan Insiden Anda ({{ ($myIncidentReports ?? collect())->count() }})
                    </h2>
                    @if (($myIncidentReports ?? collect())->count() > 0)
                        <input type="text" data-ulin-search="pengajuan-my-reports" placeholder="Cari laporan..."
                               class="w-full sm:w-40 rounded-lg border border-ulin-border bg-ulin-cream/80 px-2.5 py-1 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                    @endif
                </div>
                <p class="text-xs text-ulin-muted">Pantau status audit dan sumber insiden dari kejadian yang pernah Anda laporkan. Klik laporan untuk membuka detail lengkap di Pelacakan.</p>
                <div class="space-y-2.5" data-ulin-list="pengajuan-my-reports" data-per-page="4">
                    @forelse ($myIncidentReports ?? collect() as $rep)
                        @php $reportDetailUrl = route('panel.pelacakan.detail', $rep->report_code); @endphp
                        <div data-ulin-item
                             data-card-href="{{ $reportDetailUrl }}"
                             class="group rounded-xl border border-ulin-border bg-ulin-cream/65 hover:border-ulin-amber hover:bg-ulin-card transition-colors p-3.5 space-y-1.5 text-xs cursor-pointer">
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <a href="{{ $reportDetailUrl }}" class="font-mono font-bold text-ulin-amber group-hover:underline">
                                    {{ $rep->report_code }}
                                </a>
                                <div class="flex flex-wrap items-center gap-1">
                                    @include('panel.partials.consideration-badge', [
                                        'needsConsideration' => $rep->needs_consideration,
                                        'aiReviewStatus' => $rep->ai_review_status,
                                        'aiReviewNote' => $rep->ai_review_note,
                                        'workflowStatus' => $rep->status,
                                        'entityType' => 'report',
                                        'entityCode' => $rep->report_code,
                                    ])
                                    <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::incidentStatusBadgeClass($rep->status) }}">
                                        {{ \App\Support\UlinPrdService::incidentStatusLabel($rep->status) }}
                                    </span>
                                </div>
                            </div>
                            @if ($rep->ai_review_note)
                                <div class="flex flex-wrap items-start justify-between gap-1.5">
                                    <p class="text-[11px] flex-1 {{ $rep->needs_consideration ? 'text-orange-800 dark:text-orange-300' : 'text-emerald-700 dark:text-emerald-300' }}">
                                        <i class="fa-solid fa-robot mr-1"></i>{{ $rep->ai_review_note }}
                                    </p>
                                    <button type="button" data-sari-audit-fetch="report:{{ $rep->report_code }}"
                                            class="shrink-0 text-[11px] font-semibold text-ulin-amber hover:underline cursor-pointer">
                                        Pratinjau Audit →
                                    </button>
                                </div>
                            @endif
                            <p class="font-semibold text-ulin-espresso group-hover:text-ulin-amber transition-colors">{{ $rep->title }}</p>
                            <p class="text-[11px] text-ulin-muted">{{ $rep->incident_type }} · {{ $rep->affected_location }}</p>
                            @if ($rep->incident)
                                <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                    <i class="fa-solid fa-circle-check mr-1"></i>Insiden Resmi: {{ $rep->incident->code ?: "INC-{$rep->incident->id}" }} — {{ $rep->incident->title }}
                                </p>
                            @endif
                            @if ($rep->verification_notes || $rep->info_request_note || $rep->invalid_reason)
                                <p class="text-[11px] text-ulin-muted italic">
                                    Catatan Audit ({{ $rep->verifier?->name ?? 'Petugas' }}): {{ $rep->verification_notes ?: ($rep->info_request_note ?: $rep->invalid_reason) }}
                                </p>
                            @endif
                            <div class="pt-1 border-t border-ulin-border/50 flex items-center justify-between gap-2 text-[11px]">
                                <span class="text-ulin-muted">
                                    {{ $rep->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H.i') }} WIB
                                </span>
                                <a href="{{ $reportDetailUrl }}" class="font-semibold text-ulin-amber group-hover:underline inline-flex items-center gap-1">
                                    <span>Lihat di Pelacakan</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl bg-ulin-cream p-3 text-xs text-ulin-muted">Anda belum pernah melaporkan kejadian darurat baru.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @if ($canViewConsideration ?? false)
        {{-- Antrean Perlu Dipertimbangkan AI Sari (Khusus Role Peninjau / Unit / Posko / Admin) --}}
        <div id="pengajuan-consideration-queue-section">
            @include('panel.partials.consideration-queue', [
                'items' => $considerationItems ?? collect(),
                'stats' => $considerationStats ?? ['tickets' => 0, 'reports' => 0, 'total' => 0],
                'listId' => 'pengajuan-pertimbangan',
                'heading' => 'Antrean "Perlu Dipertimbangkan" (AI Sari)',
                'subheading' => 'Daftar pengajuan dan laporan terkait peran Anda yang ditandai Perlu Dipertimbangkan oleh AI Sari. Klik "Lihat Data Lengkap" untuk melihat seluruh rincian datanya.',
            ])
        </div>
    @endif
</div>

{{-- Modal Pratinjau Data Sebelum Kirim Permohonan --}}
<div id="pengajuan-preview-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pengajuan-preview-title"
     style="display: none;"
     class="fixed inset-0 z-[9998] items-center justify-center p-4 sm:p-6 bg-black/60 backdrop-blur-xs overflow-y-auto">
    <div class="w-full max-w-xl max-h-[88vh] my-auto rounded-2xl border border-ulin-border bg-ulin-card shadow-2xl flex flex-col overflow-hidden">
        <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between gap-3 border-b border-white/10 shrink-0">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-widest text-[#D4AD7A]">Konfirmasi Pengajuan</p>
                <h2 id="pengajuan-preview-title" class="font-editorial text-lg sm:text-xl text-[#FAF6F0]">Pratinjau Data Permohonan</h2>
            </div>
            <button type="button" id="pengajuan-preview-close" aria-label="Tutup pratinjau"
                    class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center text-[#FAF6F0]/80 hover:text-[#FAF6F0] cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="p-5 space-y-3.5 overflow-y-auto text-xs">
            <p id="pengajuan-preview-subtitle" class="text-ulin-muted">Periksa kembali ringkasan data Anda sebelum dikirim ke sistem:</p>

            <div class="rounded-xl border border-ulin-border bg-ulin-cream/65 p-4 space-y-2.5">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start">
                    <span id="preview-val-incident-label" class="sm:col-span-4 font-semibold text-ulin-muted">Nama Kejadian / Insiden</span>
                    <span id="preview-val-incident" class="sm:col-span-8 font-bold text-ulin-espresso break-words">-</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5">
                    <span class="sm:col-span-4 font-semibold text-ulin-muted">Jenis Kejadian</span>
                    <span id="preview-val-incident-type" class="sm:col-span-8 font-semibold text-ulin-espresso break-words">-</span>
                </div>
                <div class="preview-new-incident-row grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5" style="display: none;">
                    <span class="sm:col-span-4 font-semibold text-ulin-muted">Waktu &amp; Lokasi Kejadian</span>
                    <span id="preview-val-new-meta" class="sm:col-span-8 text-ulin-espresso break-words">-</span>
                </div>
                <div class="preview-new-incident-row grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5" style="display: none;">
                    <span class="sm:col-span-4 font-semibold text-ulin-muted">Dampak &amp; Estimasi</span>
                    <span id="preview-val-new-impact" class="sm:col-span-8 text-ulin-espresso break-words">-</span>
                </div>
                <div class="preview-service-row grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5">
                    <span class="sm:col-span-4 font-semibold text-ulin-muted">Kategori Layanan</span>
                    <span id="preview-val-category" class="sm:col-span-8 font-semibold text-ulin-espresso break-words">-</span>
                </div>
                <div class="preview-service-row grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5">
                    <span class="sm:col-span-4 font-semibold text-ulin-muted">Penetapan Status</span>
                    <span id="preview-val-urgency" class="sm:col-span-8 font-bold text-ulin-amber">Saran Awal AI Sari (Ditetapkan Operator Posko)</span>
                </div>
                <div class="preview-service-row grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5">
                    <span class="sm:col-span-4 font-semibold text-ulin-muted">Judul Permohonan</span>
                    <span id="preview-val-title" class="sm:col-span-8 font-bold text-ulin-espresso break-words">-</span>
                </div>
                <div class="preview-service-row grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5">
                    <span class="sm:col-span-4 font-semibold text-ulin-muted">Jumlah &amp; Target Waktu</span>
                    <span id="preview-val-qty" class="sm:col-span-8 text-ulin-espresso break-words">-</span>
                </div>
                <div class="preview-service-row grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5">
                    <span class="sm:col-span-4 font-semibold text-ulin-muted">Lokasi</span>
                    <span id="preview-val-location" class="sm:col-span-8 text-ulin-espresso break-words">-</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5">
                    <span id="preview-val-desc-label" class="sm:col-span-4 font-semibold text-ulin-muted">Deskripsi</span>
                    <span id="preview-val-desc" class="sm:col-span-8 text-ulin-espresso whitespace-pre-line break-words">-</span>
                </div>
                <div id="preview-file-trigger-row" class="grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3 items-start border-t border-ulin-border/60 pt-2.5 rounded-lg transition-colors">
                    <span class="sm:col-span-4 font-semibold text-ulin-muted">Lampiran Bukti</span>
                    <div class="sm:col-span-8 flex flex-wrap items-center justify-between gap-2">
                        <span id="preview-val-file" class="text-ulin-espresso break-all">-</span>
                        <button type="button" id="preview-val-file-btn" style="display: none;"
                                class="shrink-0 rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover cursor-pointer">
                            <i class="fa-solid fa-eye-slash mr-1"></i> Sembunyikan
                        </button>
                    </div>
                </div>
                <div id="pengajuan-preview-doc-wrap" style="display: none;" class="border-t border-ulin-border/60 pt-2.5">
                    <div id="pengajuan-preview-doc-body" class="rounded-lg border border-ulin-border bg-ulin-card overflow-hidden"></div>
                </div>
                <div id="pengajuan-preview-sari-wrap" style="display: none;" class="border-t border-ulin-border/60 pt-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-ulin-espresso"><i class="fa-solid fa-robot text-ulin-amber mr-1"></i> Transparansi Hasil Cek AI Sari</span>
                        <button type="button" id="pengajuan-preview-sari-btn"
                                class="rounded-lg bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                            <i class="fa-solid fa-magnifying-glass-chart mr-1"></i> Pratinjau Audit Sari
                        </button>
                    </div>
                    <p id="pengajuan-preview-sari-note" class="mt-1 text-[11px] text-ulin-muted leading-relaxed">-</p>
                </div>
            </div>

            <div id="pengajuan-preview-map-wrap" style="display: none;" class="rounded-xl border border-ulin-border bg-ulin-cream/55 p-3 space-y-2">
                <p class="text-[11px] font-bold text-ulin-espresso"><i class="fa-solid fa-map-location-dot mr-1 text-ulin-amber"></i> Titik Lokasi pada Peta</p>
                <div id="pengajuan-preview-map" class="ulin-leaflet-modal-map h-[170px] w-full rounded-lg border border-ulin-border overflow-hidden"></div>
            </div>
        </div>

        <div class="px-5 py-3.5 border-t border-ulin-border bg-ulin-cream/50 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 shrink-0">
            <button type="button" id="pengajuan-preview-cancel"
                    class="rounded-xl border border-ulin-border bg-ulin-card px-4 py-2.5 text-xs font-semibold text-ulin-espresso hover:bg-ulin-sand/60 cursor-pointer">
                Periksa Kembali
            </button>
            <button type="button" id="pengajuan-preview-confirm"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                <i class="fa-solid fa-paper-plane"></i>
                <span id="pengajuan-preview-confirm-label">Ya, Kirim Permohonan</span>
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const form = document.getElementById('pengajuan-wizard-form');
    const submitBtn = document.getElementById('pengajuan-submit-btn');
    const submitIcon = document.getElementById('pengajuan-submit-icon');
    const submitLabel = document.getElementById('pengajuan-submit-label');
    const previewModal = document.getElementById('pengajuan-preview-modal');
    const previewClose = document.getElementById('pengajuan-preview-close');
    const previewCancel = document.getElementById('pengajuan-preview-cancel');
    const previewConfirm = document.getElementById('pengajuan-preview-confirm');

    if (previewModal && previewModal.parentElement !== document.body) {
        document.body.appendChild(previewModal);
    }

    let previewModalDocUrl = null;
    const closePreviewModal = () => {
        if (previewModal) previewModal.style.display = 'none';
        document.body.classList.remove('overflow-hidden');
        if (previewModalDocUrl) {
            URL.revokeObjectURL(previewModalDocUrl);
            previewModalDocUrl = null;
        }
        const docBody = document.getElementById('pengajuan-preview-doc-body');
        const docWrap = document.getElementById('pengajuan-preview-doc-wrap');
        if (docBody) docBody.innerHTML = '';
        if (docWrap) docWrap.style.display = 'none';
    };

    const openPreviewModal = () => {
        if (!form || !previewModal) return;

        const incMode = document.querySelector('input[name="incident_mode"]:checked')?.value || 'existing';
        document.querySelectorAll('.preview-service-row').forEach((row) => {
            row.style.display = incMode === 'new' ? 'none' : '';
        });
        document.querySelectorAll('.preview-new-incident-row').forEach((row) => {
            row.style.display = incMode === 'new' ? '' : 'none';
        });

        const titleEl = document.getElementById('pengajuan-preview-title');
        const confirmLabelEl = document.getElementById('pengajuan-preview-confirm-label');
        const descLabelEl = document.getElementById('preview-val-desc-label');

        let incText = '-';
        const previewFileBtn = document.getElementById('preview-val-file-btn');
        let activePreviewFile = null;
        if (incMode === 'new') {
            if (titleEl) titleEl.textContent = 'Pratinjau Laporan Kejadian Baru';
            if (confirmLabelEl) confirmLabelEl.textContent = 'Ya, Kirim Laporan Kejadian';
            if (descLabelEl) descLabelEl.textContent = 'Deskripsi Kejadian';

            const newTitle = document.getElementById('new-incident-title-input')?.value?.trim() || 'Kejadian Baru';
            const rawNewType = form.querySelector('[name="new_incident_type"]')?.value || '-';
            const customNewType = document.getElementById('pengajuan-new-type-custom')?.value?.trim() || '';
            const newType = rawNewType === 'Lainnya' && customNewType ? `Lainnya (${customNewType})` : rawNewType;
            const newAt = form.querySelector('[name="new_incident_occurred_at"]')?.value?.trim() || '';
            const newLoc = form.querySelector('[name="new_incident_location"]')?.value?.trim() || 'Area Kampus';
            const scope = form.querySelector('[name="impact_scope"]')?.value?.trim() || '';
            const count = form.querySelector('[name="estimated_affected_count"]')?.value?.trim() || '';
            const newDesc = form.querySelector('[name="new_incident_description"]')?.value?.trim() || '-';
            const repFile = document.getElementById('pengajuan-report-file-input')?.files?.[0] || null;
            activePreviewFile = repFile;

            incText = newTitle;
            document.getElementById('preview-val-incident-type').textContent = newType;
            document.getElementById('preview-val-new-meta').textContent = `${newAt ? newAt.replace('T', ' ') + ' · ' : ''}${newLoc}`;
            document.getElementById('preview-val-new-impact').textContent = [scope || null, count ? `Perkiraan ${count} orang terdampak` : null].filter(Boolean).join(' · ') || 'Tidak ditentukan';
            document.getElementById('preview-val-desc').textContent = newDesc;
            document.getElementById('preview-val-file').textContent = repFile ? `${repFile.name} (${Math.max(1, Math.round(repFile.size / 1024))} KB)` : 'Tidak ada lampiran kejadian';
        } else {
            if (titleEl) titleEl.textContent = 'Pratinjau Data Permohonan';
            if (confirmLabelEl) confirmLabelEl.textContent = 'Ya, Kirim Permohonan';
            if (descLabelEl) descLabelEl.textContent = 'Deskripsi Kebutuhan';

            const incSel = document.getElementById('pengajuan-incident-id');
            const incOpt = incSel?.selectedOptions?.[0];
            incText = incOpt?.textContent?.trim() || 'Insiden yang Sedang Terjadi';
            document.getElementById('preview-val-incident-type').textContent = incOpt?.dataset?.type || '-';
            const descVal = document.getElementById('pengajuan-description')?.value?.trim() || '-';
            const fileObj = document.getElementById('pengajuan-file-input')?.files?.[0] || null;
            activePreviewFile = fileObj;
            document.getElementById('preview-val-desc').textContent = descVal;
            document.getElementById('preview-val-file').textContent = fileObj ? `${fileObj.name} (${Math.max(1, Math.round(fileObj.size / 1024))} KB)` : 'Tidak ada lampiran baru';
        }

        const docWrap = document.getElementById('pengajuan-preview-doc-wrap');
        const docBody = document.getElementById('pengajuan-preview-doc-body');
        const previewFileRow = document.getElementById('preview-file-trigger-row');
        const previewFileNameEl = document.getElementById('preview-val-file');
        if (previewModalDocUrl) {
            URL.revokeObjectURL(previewModalDocUrl);
            previewModalDocUrl = null;
        }
        if (docBody) docBody.innerHTML = '';
        if (activePreviewFile && docWrap && docBody) {
            previewModalDocUrl = URL.createObjectURL(activePreviewFile);
            const isPdf = activePreviewFile.type === 'application/pdf' || /\.pdf$/i.test(activePreviewFile.name);
            if (isPdf) {
                const frame = document.createElement('iframe');
                frame.src = previewModalDocUrl;
                frame.title = activePreviewFile.name;
                frame.className = 'w-full h-[260px] bg-white';
                docBody.appendChild(frame);
            } else {
                const img = document.createElement('img');
                img.src = previewModalDocUrl;
                img.alt = activePreviewFile.name;
                img.className = 'w-full max-h-[260px] object-contain bg-black/5 mx-auto';
                docBody.appendChild(img);
            }
            const togglePengajuanDoc = () => {
                const isHidden = docWrap.style.display === 'none';
                docWrap.style.display = isHidden ? 'block' : 'none';
                if (previewFileBtn) {
                    previewFileBtn.innerHTML = isHidden
                        ? '<i class="fa-solid fa-eye-slash mr-1"></i> Sembunyikan'
                        : '<i class="fa-solid fa-eye mr-1"></i> Lihat Dokumen';
                }
            };
            docWrap.style.display = 'block';
            previewFileRow?.classList.add('cursor-pointer', 'hover:bg-ulin-sand/40');
            if (previewFileRow) previewFileRow.onclick = togglePengajuanDoc;
            previewFileNameEl?.classList.add('cursor-pointer', 'underline', 'decoration-ulin-amber/60');
            if (previewFileBtn) {
                previewFileBtn.style.display = 'inline-flex';
                previewFileBtn.innerHTML = '<i class="fa-solid fa-eye-slash mr-1"></i> Sembunyikan';
                previewFileBtn.onclick = (evt) => {
                    evt.stopPropagation();
                    togglePengajuanDoc();
                };
            }
        } else {
            if (docWrap) docWrap.style.display = 'none';
            if (previewFileRow) {
                previewFileRow.classList.remove('cursor-pointer', 'hover:bg-ulin-sand/40');
                previewFileRow.onclick = null;
            }
            previewFileNameEl?.classList.remove('cursor-pointer', 'underline', 'decoration-ulin-amber/60');
            if (previewFileBtn) previewFileBtn.style.display = 'none';
        }

        const catSel = document.getElementById('service-category-select');
        const titleVal = document.getElementById('pengajuan-title')?.value?.trim() || '-';
        const qtyVal = form.querySelector('[name="quantity"]')?.value?.trim() || '';
        const unitVal = form.querySelector('[name="unit_measure"]')?.value?.trim() || '';
        const neededVal = form.querySelector('[name="needed_at"]')?.value?.trim() || '';
        const locVal = document.getElementById('pengajuan-location-input')?.value?.trim() || '-';
        const activeLat = incMode === 'new'
            ? document.getElementById('pengajuan-new-lat')?.value?.trim()
            : document.getElementById('pengajuan-lat')?.value?.trim();
        const activeLng = incMode === 'new'
            ? document.getElementById('pengajuan-new-lng')?.value?.trim()
            : document.getElementById('pengajuan-lng')?.value?.trim();

        document.getElementById('preview-val-incident').textContent = incText;
        document.getElementById('preview-val-category').textContent = catSel?.selectedOptions?.[0]?.textContent?.trim() || '-';
        document.getElementById('preview-val-urgency').textContent = window.__ulinLastSariLabel
            ? `Saran AI Sari: ${window.__ulinLastSariLabel} (Ditetapkan Operator Posko)`
            : 'Saran Awal AI Sari · Ditetapkan Operator Posko';
        document.getElementById('preview-val-title').textContent = titleVal;
        document.getElementById('preview-val-qty').textContent = [
            qtyVal ? `${qtyVal}${unitVal ? ` ${unitVal}` : ''}` : null,
            neededVal ? `Target: ${neededVal.replace('T', ' ')}` : null,
        ].filter(Boolean).join(' · ') || 'Tidak ditentukan';
        document.getElementById('preview-val-location').textContent = locVal;

        const pSariWrap = document.getElementById('pengajuan-preview-sari-wrap');
        const pSariNote = document.getElementById('pengajuan-preview-sari-note');
        const pSariBtn = document.getElementById('pengajuan-preview-sari-btn');
        if (pSariWrap && pSariNote) {
            pSariWrap.style.display = 'block';
            if (window.__ulinLastSariAudit) {
                pSariNote.textContent = window.__ulinLastSariAudit.summary || '-';
                if (pSariBtn) pSariBtn.style.display = 'inline-flex';
            } else {
                pSariNote.textContent = 'AI Sari sedang memeriksa kelengkapan isi & kesesuaian berkas bukti Anda...';
                if (pSariBtn) pSariBtn.style.display = 'none';
                runLiveSariAssessment(activePreviewFile).then(() => {
                    if (window.__ulinLastSariAudit) {
                        pSariNote.textContent = window.__ulinLastSariAudit.summary || '-';
                        if (pSariBtn) pSariBtn.style.display = 'inline-flex';
                    }
                });
            }
        }

        previewModal.style.display = 'flex';
        document.body.classList.add('overflow-hidden');

        const previewMapWrap = document.getElementById('pengajuan-preview-map-wrap');
        const previewMapEl = document.getElementById('pengajuan-preview-map');
        const pLat = parseFloat(activeLat || '');
        const pLng = parseFloat(activeLng || '');
        if (previewMapWrap && previewMapEl && window.UlinMaps && !Number.isNaN(pLat) && !Number.isNaN(pLng)) {
            previewMapWrap.style.display = 'block';
            window.UlinMaps.renderStaticPinMap(previewMapEl, pLat, pLng, window.__ulinPreviewMap || null, 15)
                .then((ctrl) => { window.__ulinPreviewMap = ctrl; });
        } else if (previewMapWrap) {
            previewMapWrap.style.display = 'none';
        }
    };

    previewClose?.addEventListener('click', closePreviewModal);
    previewCancel?.addEventListener('click', closePreviewModal);
    previewModal?.addEventListener('click', (e) => {
        if (e.target === previewModal) closePreviewModal();
    });

    previewConfirm?.addEventListener('click', () => {
        if (!form) return;
        form.dataset.previewConfirmed = '1';
        closePreviewModal();
        if (submitBtn) {
            submitBtn.dataset.submitting = '1';
            submitBtn.disabled = true;
            if (submitIcon) submitIcon.className = 'fa-solid fa-spinner fa-spin';
            if (submitLabel) submitLabel.textContent = 'Mengirim permohonan...';
        }
        form.submit();
    });

    // Show preview modal before final submit & prevent double submit
    form?.addEventListener('submit', (e) => {
        if (submitBtn?.dataset.submitting === '1') {
            e.preventDefault();
            return;
        }
        if (form.dataset.previewConfirmed !== '1') {
            e.preventDefault();
            const res = window.ulinValidateFormFields ? window.ulinValidateFormFields(form) : { valid: form.reportValidity() };
            if (res.valid) {
                openPreviewModal();
            }
            return;
        }
        if (submitBtn) {
            submitBtn.dataset.submitting = '1';
            submitBtn.disabled = true;
            if (submitIcon) submitIcon.className = 'fa-solid fa-spinner fa-spin';
            if (submitLabel) submitLabel.textContent = 'Mengirim permohonan...';
        }
    });

    // Incident summary preview (Mode A)
    const incSelect = document.getElementById('pengajuan-incident-id');
    const syncIncidentSummary = () => {
        const opt = incSelect?.selectedOptions?.[0];
        if (!opt) return;
        const metaEl = document.getElementById('inc-summary-meta');
        const sourceEl = document.getElementById('inc-summary-source');
        const descEl = document.getElementById('inc-summary-desc');
        if (metaEl) metaEl.textContent = `${opt.dataset.type || '-'} · Wilayah: ${opt.dataset.area || '-'} · Mulai: ${opt.dataset.started || '-'}`;
        if (sourceEl) sourceEl.textContent = opt.dataset.source || '-';
        if (descEl) descEl.textContent = opt.dataset.desc || '-';
    };
    incSelect?.addEventListener('change', syncIncidentSummary);
    syncIncidentSummary();

    // Dynamic category fields
    const catSelect = document.getElementById('service-category-select');
    const syncDynamicCategory = () => {
        const opt = catSelect?.selectedOptions?.[0];
        const name = (opt?.dataset?.name || opt?.textContent || '').toLowerCase();
        const groups = document.querySelectorAll('[data-dyn-group]');
        groups.forEach((g) => g.classList.add('hidden'));
        let activeKey = 'fasilitas';
        if (name.includes('dispensasi') || name.includes('akademik')) activeKey = 'dispensasi';
        else if (name.includes('logistik') || name.includes('kesehatan') || name.includes('masker')) activeKey = 'logistik';
        document.querySelector(`[data-dyn-group="${activeKey}"]`)?.classList.remove('hidden');
    };
    catSelect?.addEventListener('change', syncDynamicCategory);
    syncDynamicCategory();

    // Shared File Preview, Replace & Remove helper (for both supporting_attachment & report_attachment)
    const bindUlinFilePreview = (inputId, boxId, nameId, previewBtnId, changeBtnId, removeBtnId) => {
        const fileInput = document.getElementById(inputId);
        const fileBox = document.getElementById(boxId);
        const fileName = document.getElementById(nameId);
        const previewBtn = document.getElementById(previewBtnId);
        const changeBtn = document.getElementById(changeBtnId);
        const removeBtn = document.getElementById(removeBtnId);
        let fileObjUrl = null;

        const clearFile = () => {
            if (fileObjUrl) {
                URL.revokeObjectURL(fileObjUrl);
                fileObjUrl = null;
            }
            if (fileInput) fileInput.value = '';
            if (fileName) fileName.textContent = '';
            if (fileBox) {
                fileBox.style.display = 'none';
                fileBox.classList.add('hidden');
            }
        };

        fileInput?.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            if (!file) {
                clearFile();
                return;
            }
            const allowedExt = /\.(jpe?g|png|webp|pdf)$/i;
            if (!allowedExt.test(file.name)) {
                clearFile();
                window.ulinToast?.('Lampiran harus berupa foto atau dokumen PDF.');
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                clearFile();
                window.ulinToast?.('Ukuran lampiran terlalu besar. Maksimal 5 MB.');
                return;
            }
            if (fileObjUrl) URL.revokeObjectURL(fileObjUrl);
            fileObjUrl = URL.createObjectURL(file);
            if (fileName) fileName.textContent = `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
            if (fileBox) {
                fileBox.style.display = 'flex';
                fileBox.classList.remove('hidden');
            }
        });

        previewBtn?.addEventListener('click', () => {
            if (fileObjUrl) window.openUlinDocPreview?.(fileObjUrl, fileName?.textContent || '');
        });

        changeBtn?.addEventListener('click', () => {
            fileInput?.click();
        });

        removeBtn?.addEventListener('click', () => {
            clearFile();
            window.ulinToast?.('Lampiran dihapus.');
        });
    };

    bindUlinFilePreview('pengajuan-file-input', 'pengajuan-file-preview', 'pengajuan-file-name', 'pengajuan-file-preview-btn', 'pengajuan-file-change-btn', 'pengajuan-file-remove-btn');
    bindUlinFilePreview('pengajuan-report-file-input', 'pengajuan-report-file-preview', 'pengajuan-report-file-name', 'pengajuan-report-file-preview-btn', 'pengajuan-report-file-change-btn', 'pengajuan-report-file-remove-btn');

    // Multi-step navigation & summary population
    const stepBtns = document.querySelectorAll('.pengajuan-step-btn');
    const stepPanes = document.querySelectorAll('[data-pengajuan-pane]');
    let currentStep = {{ $initStep }};
    let pengajuanMap = null;

    const refreshStep3Summary = () => {
        document.getElementById('summary-title').textContent = document.getElementById('pengajuan-title')?.value || '-';
        document.getElementById('summary-category').textContent = catSelect?.selectedOptions?.[0]?.textContent?.trim() || '-';
        document.getElementById('summary-urgency').textContent = window.__ulinLastSariLabel
            ? `Saran AI Sari: ${window.__ulinLastSariLabel} (Ditetapkan Operator Posko)`
            : 'Saran AI Sari · Ditetapkan Operator Posko';
        document.getElementById('summary-location').textContent = document.getElementById('pengajuan-location-input')?.value || '-';
        document.getElementById('summary-description').textContent = document.getElementById('pengajuan-description')?.value || '-';
    };

    const renderSariAssessment = (data) => {
        if (!data) return;
        const badge = document.getElementById('pengajuan-sari-badge');
        const noteEl = document.getElementById('pengajuan-sari-note');
        const actions = document.getElementById('pengajuan-sari-actions');
        const decLabel = document.getElementById('pengajuan-sari-decision-label');
        window.__ulinLastSariLabel = data.suggested_urgency_label || null;
        if (data.audit_preview) {
            window.__ulinLastSariAudit = data.audit_preview;
        }
        document.getElementById('pengajuan-sari-preview-btn')?.classList.toggle('hidden', !window.__ulinLastSariAudit);

        if (badge) {
            badge.classList.remove('hidden', 'bg-emerald-500/15', 'text-emerald-800', 'bg-amber-500/15', 'text-amber-800');
            badge.classList.add(
                data.content_valid && !data.needs_consideration ? 'bg-emerald-500/15' : 'bg-amber-500/15',
                data.content_valid && !data.needs_consideration ? 'text-emerald-800' : 'text-amber-800'
            );
            badge.textContent = `Saran Awal: ${data.suggested_urgency_label || 'Sedang'} · ${data.content_valid && !data.needs_consideration ? 'Bukti & Isi Sesuai' : 'Perlu Pertimbangan'}`;
        }
        if (noteEl) noteEl.textContent = data.review_note || 'Penilaian selesai.';
        if (actions) {
            actions.classList.remove('hidden');
            actions.classList.add('flex');
        }
        if (decLabel) decLabel.textContent = '';

        const incMode = document.querySelector('input[name="incident_mode"]:checked')?.value || 'existing';
        const reportSlot = document.getElementById('pengajuan-report-sari-slot');
        if (incMode === 'new' && reportSlot) {
            reportSlot.innerHTML = `<div class="rounded-xl border border-ulin-border bg-ulin-card p-3 text-xs space-y-1.5"><div class="flex flex-wrap items-center justify-between gap-2"><p class="font-bold text-ulin-espresso"><i class="fa-solid fa-robot text-ulin-amber mr-1"></i> Penilaian AI Sari (Saran Status: ${data.suggested_urgency_label || 'Sedang'})</p><button type="button" id="pengajuan-report-sari-preview-btn" class="rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] cursor-pointer"><i class="fa-solid fa-magnifying-glass-chart mr-1"></i> Pratinjau Audit Sari</button></div><p class="text-ulin-muted"></p></div>`;
            reportSlot.querySelector('p.text-ulin-muted').textContent = data.review_note || '';
            document.getElementById('pengajuan-report-sari-preview-btn')?.addEventListener('click', openPengajuanSariDrawer);
        }
        window.ulinToast?.(`Pemeriksaan Sari: ${data.content_valid && !data.needs_consideration ? 'Sesuai' : 'Perlu ditinjau'} · Saran urgensi: ${data.suggested_urgency_label || 'Sedang'}`);
        refreshStep3Summary();
    };

    let pengajuanSariBlobUrl = null;
    const openPengajuanSariDrawer = () => {
        if (window.__ulinLastSariAudit) {
            window.openUlinSariAuditPreview?.(window.__ulinLastSariAudit, pengajuanSariBlobUrl);
        }
    };
    document.getElementById('pengajuan-sari-preview-btn')?.addEventListener('click', openPengajuanSariDrawer);
    document.getElementById('pengajuan-preview-sari-btn')?.addEventListener('click', openPengajuanSariDrawer);

    const runLiveSariAssessment = async (fileObj = null) => {
        const incMode = document.querySelector('input[name="incident_mode"]:checked')?.value || 'existing';
        const fd = new FormData();
        if (incMode !== 'new') {
            fd.append('incident_id', document.getElementById('pengajuan-incident-id')?.value || '');
        } else {
            fd.append('new_incident_title', document.getElementById('new-incident-title-input')?.value || '');
        }
        fd.append('title', incMode === 'new'
            ? (document.getElementById('new-incident-title-input')?.value || '')
            : (document.getElementById('pengajuan-title')?.value || ''));
        fd.append('service_category_id', catSelect?.value || '');
        fd.append('new_incident_type', document.getElementById('pengajuan-new-incident-type')?.value || '');
        fd.append('location', incMode === 'new'
            ? (document.getElementById('new-incident-location-input')?.value || '')
            : (document.getElementById('pengajuan-location-input')?.value || ''));
        fd.append('lat', incMode === 'new'
            ? (document.getElementById('pengajuan-new-lat')?.value || '')
            : (document.getElementById('pengajuan-lat')?.value || ''));
        fd.append('lng', incMode === 'new'
            ? (document.getElementById('pengajuan-new-lng')?.value || '')
            : (document.getElementById('pengajuan-lng')?.value || ''));
        fd.append('description', incMode === 'new'
            ? (document.getElementById('new-incident-desc-input')?.value || '')
            : (document.getElementById('pengajuan-description')?.value || ''));
        const activeFile = fileObj || (incMode === 'new'
            ? document.getElementById('pengajuan-report-file-input')?.files?.[0]
            : document.getElementById('pengajuan-file-input')?.files?.[0]);
        if (pengajuanSariBlobUrl) {
            URL.revokeObjectURL(pengajuanSariBlobUrl);
            pengajuanSariBlobUrl = null;
        }
        if (activeFile) {
            fd.append('attachment', activeFile);
            pengajuanSariBlobUrl = URL.createObjectURL(activeFile);
        }

        try {
            const res = await fetch('{{ route('api.sari.assess') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: fd,
            });
            if (res.ok) {
                const json = await res.json();
                renderSariAssessment(json);
            }
        } catch {
            // ignore transient errors during typing/upload preview
        }
    };

    document.getElementById('pengajuan-sari-assess-btn')?.addEventListener('click', () => runLiveSariAssessment());
    document.getElementById('pengajuan-file-input')?.addEventListener('change', (e) => {
        if (e.target?.files?.[0]) runLiveSariAssessment(e.target.files[0]);
    });
    document.getElementById('pengajuan-report-file-input')?.addEventListener('change', (e) => {
        if (e.target?.files?.[0]) runLiveSariAssessment(e.target.files[0]);
    });
    document.getElementById('pengajuan-sari-accept-btn')?.addEventListener('click', () => {
        const lbl = document.getElementById('pengajuan-sari-decision-label');
        if (lbl) lbl.textContent = 'Penilaian Asisten Sari diterima untuk diteruskan ke Operator Posko.';
    });
    document.getElementById('pengajuan-sari-reject-btn')?.addEventListener('click', () => {
        const lbl = document.getElementById('pengajuan-sari-decision-label');
        if (lbl) lbl.textContent = 'Saran Asisten Sari ditolak; silakan perbaiki isi/berkas sebelum dikirim.';
    });

    function goToStep(step) {
        currentStep = Number(step);
        stepPanes.forEach((p) => p.classList.toggle('hidden', p.getAttribute('data-pengajuan-pane') !== String(step)));
        stepBtns.forEach((b) => {
            const active = b.getAttribute('data-pengajuan-step') === String(step);
            b.classList.toggle('border-ulin-amber', active);
            b.classList.toggle('bg-ulin-amber', active);
            b.classList.toggle('text-[#FAF6F0]', active);
            b.classList.toggle('border-ulin-border', !active);
            b.classList.toggle('bg-ulin-cream/70', !active);
            b.classList.toggle('text-ulin-espresso', !active);
        });
        if (currentStep === 2 && pengajuanMap) {
            setTimeout(() => pengajuanMap.invalidateSize(), 60);
        }
        if (currentStep === 3) {
            refreshStep3Summary();
        }
    }
    window.__ulinPengajuanGoStep = goToStep;

    function validatePane(paneNum) {
        const pane = document.querySelector(`[data-pengajuan-pane="${paneNum}"]`);
        if (!pane) return true;
        if (window.ulinValidateFormFields) {
            return window.ulinValidateFormFields(form, pane).valid;
        }
        const fields = pane.querySelectorAll('input[required], select[required], textarea[required]');
        for (const f of fields) {
            if (!f.disabled && (!String(f.value || '').trim() || !f.checkValidity())) {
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

    // Server-side draft saving
    document.querySelectorAll('[data-save-draft]').forEach((saveBtn) => {
        saveBtn.addEventListener('click', async () => {
            const fd = new FormData(form);
            const payload = {};
            for (const [k, v] of fd.entries()) {
                if (typeof v === 'string' && k !== '_token' && k !== '_method') {
                    payload[k] = v;
                }
            }
            const res = await fetch('{{ route('panel.pengajuan.draft.save') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ step: currentStep, payload }),
            });
            if (res.ok) {
                const data = await res.json();
                const hasSelectedFile = Boolean(
                    document.getElementById('pengajuan-file-input')?.files?.length ||
                    document.getElementById('pengajuan-report-file-input')?.files?.length
                );
                if (hasSelectedFile) {
                    await runLiveSariAssessment();
                } else if (data.sari_assessment) {
                    renderSariAssessment(data.sari_assessment);
                }
                window.ulinToast?.(data.message || 'Draf pengajuan tersimpan.');
            }
        });
    });

    // Toggle Mode A (Permohonan Terkait Insiden) / Mode B (Fokus Laporkan Kejadian Baru)
    const newIncBox = document.getElementById('pengajuan-new-incident-fields');
    const existingIncWrap = document.getElementById('pengajuan-existing-incident-wrap');
    const newIncTitle = document.getElementById('new-incident-title-input');
    const newIncLocRequired = document.getElementById('new-incident-location-input');
    const newIncDescRequired = document.getElementById('new-incident-desc-input');
    const nextStep2Btn = document.getElementById('pengajuan-next-step2-btn');
    const submitNewIncBtn = document.getElementById('pengajuan-submit-new-incident-btn');
    const serviceReqIds = ['service-category-select', 'pengajuan-title', 'pengajuan-location-input', 'pengajuan-description'];

    const newIncTypeSel = document.getElementById('pengajuan-new-incident-type');
    const newIncTypeCustomWrap = document.getElementById('pengajuan-new-type-custom-wrap');
    const syncPengajuanNewTypeCustom = () => {
        if (!newIncTypeSel || !newIncTypeCustomWrap) return;
        newIncTypeCustomWrap.classList.toggle('hidden', newIncTypeSel.value !== 'Lainnya');
    };
    newIncTypeSel?.addEventListener('change', syncPengajuanNewTypeCustom);
    syncPengajuanNewTypeCustom();

    const syncIncidentMode = () => {
        const checked = document.querySelector('input[name="incident_mode"]:checked');
        const isNew = checked?.value === 'new';
        newIncBox?.classList.toggle('hidden', !isNew);
        existingIncWrap?.classList.toggle('hidden', isNew);
        if (newIncTitle) newIncTitle.required = isNew;
        if (newIncLocRequired) newIncLocRequired.required = isNew;
        if (newIncDescRequired) newIncDescRequired.required = isNew;

        document.querySelectorAll('[data-pengajuan-step="2"], [data-pengajuan-step="3"]').forEach((btn) => {
            btn.style.display = isNew ? 'none' : '';
        });
        if (nextStep2Btn) nextStep2Btn.style.display = isNew ? 'none' : 'inline-flex';
        if (submitNewIncBtn) submitNewIncBtn.style.display = isNew ? 'inline-flex' : 'none';

        serviceReqIds.forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.required = !isNew;
        });

        if (isNew && currentStep !== 1) {
            goToStep(1);
        }
    };
    document.querySelectorAll('input[name="incident_mode"]').forEach((radio) => radio.addEventListener('change', syncIncidentMode));
    syncIncidentMode();

    // Shared Leaflet OpenStreetMap Picker (no coordinates displayed in UI)
    const initUlinPickerMap = (opts) => window.UlinMaps?.createPickerMap(opts) || null;

    initUlinPickerMap({
        mapId: 'pengajuan-map',
        latId: 'pengajuan-lat',
        lngId: 'pengajuan-lng',
        locId: 'pengajuan-location-input',
        summaryId: 'pengajuan-summary-place',
        gpsBtnId: 'pengajuan-gps-btn',
        searchInputId: 'pengajuan-map-search',
        searchBtnId: 'pengajuan-map-search-btn',
    })?.then((ctrl) => { pengajuanMap = ctrl; });

    initUlinPickerMap({
        mapId: 'pengajuan-new-map',
        latId: 'pengajuan-new-lat',
        lngId: 'pengajuan-new-lng',
        locId: 'new-incident-location-input',
        summaryId: 'pengajuan-new-summary-place',
        gpsBtnId: 'pengajuan-new-gps-btn',
        searchInputId: 'pengajuan-new-map-search',
        searchBtnId: 'pengajuan-new-map-search-btn',
    });

    const newIncLocInput = document.getElementById('new-incident-location-input');
    const newIncMapWrap = document.getElementById('pengajuan-new-map-wrap');
    newIncLocInput?.addEventListener('click', () => {
        newIncMapWrap?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => document.getElementById('pengajuan-new-map-search')?.focus({ preventScroll: true }), 300);
    });

    goToStep(currentStep);
});
</script>
@endpush
