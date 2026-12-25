@extends('layouts.panel')

@section('title', 'Verifikasi & Triase · ULin')
@section('header_kicker', 'OPERASIONAL POSKO')
@section('header_title', 'Verifikasi & Triase')
@section('header_subtitle', 'Verifikasi kebenaran laporan kejadian baru, cegah duplikasi insiden, minta kelengkapan informasi, dan teruskan ke unit.')

@section('content')
<div class="space-y-5">
    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('panel.verifikasi-triase', ['tab' => 'laporan']) }}" class="rounded-xl border border-ulin-border bg-ulin-card p-3.5 hover:border-ulin-amber">
            <p class="text-[10px] font-bold uppercase text-[#B54708]">Laporan Baru</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-[#B54708]">{{ $counts['pending_reports'] }}</p>
        </a>
        <a href="{{ route('panel.verifikasi-triase', ['tab' => 'butuh_info']) }}" class="rounded-xl border border-ulin-border bg-ulin-card p-3.5 hover:border-ulin-amber">
            <p class="text-[10px] font-bold uppercase text-ulin-muted">Butuh Info Tambahan</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-ulin-espresso">{{ $counts['needs_info'] }}</p>
        </a>
        <a href="{{ route('panel.verifikasi-triase', ['tab' => 'triase']) }}" class="rounded-xl border border-ulin-border bg-ulin-card p-3.5 hover:border-ulin-amber">
            <p class="text-[10px] font-bold uppercase text-[#175CD3]">Antrean Triase</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-[#175CD3]">{{ $counts['triage_queue'] }}</p>
        </a>
        <div class="rounded-xl border border-ulin-border bg-ulin-card p-3.5">
            <p class="text-[10px] font-bold uppercase text-ulin-amber">Pengalihan Unit</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-ulin-amber">{{ $counts['reassignments'] }}</p>
        </div>
    </div>

    {{-- Workspace Tabs --}}
    <div class="flex flex-wrap gap-2">
        @foreach ([
            'semua' => 'Semua Antrean',
            'laporan' => 'Laporan Baru (' . $counts['pending_reports'] . ')',
            'butuh_info' => 'Butuh Informasi (' . $counts['needs_info'] . ')',
            'triase' => 'Triase Tiket (' . $counts['triage_queue'] . ')',
        ] as $tKey => $tLabel)
            <a href="{{ route('panel.verifikasi-triase', ['tab' => $tKey]) }}"
               class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $tab === $tKey ? 'bg-ulin-amber text-[#FAF6F0]' : 'border border-ulin-border bg-ulin-card text-ulin-espresso hover:border-ulin-amber' }}">
                {{ $tLabel }}
            </a>
        @endforeach
    </div>

    {{-- Section 1: Laporan Kejadian Baru (Verifikasi Awal) --}}
    @if ($tab !== 'triase')
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            <div class="xl:col-span-5 rounded-2xl border border-ulin-border bg-ulin-card p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-ulin-espresso">Daftar Laporan Kejadian</h2>
                    <input type="text" data-ulin-search="verif-reports" placeholder="Cari laporan..." class="w-40 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1 text-xs">
                </div>
                <div class="space-y-2.5" data-ulin-list="verif-reports" data-per-page="4">
                    @forelse ($reports as $rep)
                        @php
                            $stEnum = \App\Enums\IncidentReportStatus::tryFrom($rep->status);
                            $dups = $duplicateMatches[$rep->id] ?? collect();
                        @endphp
                        <a data-ulin-item href="{{ route('panel.verifikasi-triase', ['tab' => $tab, 'report' => $rep->report_code]) }}"
                           class="block rounded-xl border p-3.5 transition {{ $selectedReport && $selectedReport->id === $rep->id ? 'border-ulin-amber bg-ulin-amber/5' : 'border-ulin-border bg-ulin-cream/50 hover:border-ulin-amber' }}">
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <span class="font-mono text-xs font-bold text-ulin-amber">{{ $rep->report_code }}</span>
                                <div class="flex flex-wrap items-center gap-1">
                                    @include('panel.partials.consideration-badge', [
                                        'needsConsideration' => $rep->needs_consideration,
                                        'aiReviewStatus' => $rep->ai_review_status,
                                        'aiReviewNote' => $rep->ai_review_note,
                                        'workflowStatus' => $rep->status,
                                    ])
                                    <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ $stEnum?->badgeClass() ?? '' }}">{{ $stEnum?->label() ?? $rep->status }}</span>
                                </div>
                            </div>
                            <p class="mt-1 text-xs font-bold text-ulin-espresso">{{ $rep->title }}</p>
                            <p class="mt-0.5 text-[11px] text-ulin-muted">{{ $rep->incident_type }} · {{ $rep->affected_location }}</p>
                            @if ($dups->isNotEmpty())
                                <p class="mt-1 text-[10px] font-semibold text-[#B54708]"><i class="fa-solid fa-clone mr-1"></i> {{ $dups->count() }} potensi kejadian terkait ditemukan</p>
                            @endif
                        </a>
                    @empty
                        <p class="text-xs text-ulin-muted py-6 text-center">Belum ada laporan kejadian pada filter ini.</p>
                    @endforelse
                </div>
            </div>

            <div class="xl:col-span-7 rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-4">
                @if ($selectedReport)
                    @php
                        $repEnum = \App\Enums\IncidentReportStatus::tryFrom($selectedReport->status);
                        $repDups = $duplicateMatches[$selectedReport->id] ?? collect();
                    @endphp
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-ulin-border pb-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-ulin-amber">{{ $selectedReport->report_code }}</span>
                                <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ $repEnum?->badgeClass() ?? '' }}">{{ $repEnum?->label() ?? $selectedReport->status }}</span>
                                @include('panel.partials.consideration-badge', [
                                    'needsConsideration' => $selectedReport->needs_consideration,
                                    'aiReviewStatus' => $selectedReport->ai_review_status,
                                    'aiReviewNote' => $selectedReport->ai_review_note,
                                    'workflowStatus' => $selectedReport->status,
                                    'entityType' => 'report',
                                    'entityCode' => $selectedReport->report_code,
                                ])
                            </div>
                            <h3 class="mt-1 text-base font-bold text-ulin-espresso">{{ $selectedReport->title }}</h3>
                            <p class="text-xs text-ulin-muted">Pelapor: {{ $selectedReport->reporter?->name }} ({{ $selectedReport->reporter?->unit }}) · Kejadian: {{ $selectedReport->occurred_at?->format('d M Y H:i') ?? '-' }}</p>
                        </div>
                        @if ($selectedReport->supporting_attachment)
                            <button type="button"
                                    onclick="window.openUlinDocPreview('{{ \App\Services\FileStorageService::reportAttachmentUrl($selectedReport) }}', '{{ $selectedReport->supporting_original_name ?: 'Bukti Laporan' }}')"
                                    class="rounded-lg bg-ulin-amber px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                                <i class="fa-solid fa-eye mr-1"></i> Pratinjau Bukti
                            </button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                            <p class="text-[10px] font-bold uppercase text-ulin-muted">Jenis Kejadian</p>
                            <p class="mt-0.5 font-semibold">{{ $selectedReport->incident_type }}</p>
                        </div>
                        <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                            <p class="text-[10px] font-bold uppercase text-ulin-muted">Lokasi Terdampak</p>
                            <p class="mt-0.5 font-semibold">{{ $selectedReport->affected_location }}</p>
                        </div>
                        <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                            <p class="text-[10px] font-bold uppercase text-ulin-muted">Cakupan &amp; Estimasi</p>
                            <p class="mt-0.5 font-semibold">{{ $selectedReport->impact_scope ?: '-' }} {{ $selectedReport->estimated_affected_count ? "({$selectedReport->estimated_affected_count} terdampak)" : '' }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-ulin-border p-3.5 text-xs space-y-1">
                        <p class="text-[10px] font-bold uppercase text-ulin-muted">Deskripsi Kejadian</p>
                        <p class="text-ulin-espresso leading-relaxed">{{ $selectedReport->description }}</p>
                        @if ($selectedReport->tickets->isNotEmpty())
                            <p class="pt-2 text-[11px] font-semibold text-ulin-amber">
                                Permohonan terkait:
                                @foreach ($selectedReport->tickets as $rt)
                                    <a href="{{ route('panel.pelacakan.detail', $rt->ticket_code) }}" class="underline mr-2">{{ $rt->ticket_code }} ({{ $rt->title }})</a>
                                @endforeach
                            </p>
                        @endif
                    </div>

                    @if ($selectedReport->ai_review_note || $selectedReport->ai_suggested_severity)
                        @php
                            $repSariSev = $selectedReport->ai_suggested_severity ?: 'HIGH';
                            $repSariSevLabel = \App\Support\UlinPrdService::humanUrgency($repSariSev);
                            $repSariStatus = $selectedReport->ai_suggestion_status ?: 'PENDING';
                        @endphp
                        <div class="rounded-xl border {{ $selectedReport->needs_consideration ? 'border-orange-300/80 bg-orange-50/80 text-orange-900 dark:border-orange-500/40 dark:bg-orange-500/15 dark:text-orange-200' : 'border-emerald-300/70 bg-emerald-50/70 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200' }} p-3.5 text-xs space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold"><i class="fa-solid fa-robot mr-1"></i> Penilaian &amp; Saran Sementara AI Sari</p>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($repSariSev) }}">Saran Status: {{ $repSariSevLabel }}</span>
                                    @if ($repSariStatus === 'ACCEPTED')
                                        <span class="rounded bg-emerald-600/20 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:text-emerald-200">Disetujui Posko</span>
                                    @elseif ($repSariStatus === 'REJECTED')
                                        <span class="rounded bg-rose-600/20 px-2 py-0.5 text-[10px] font-bold text-rose-800 dark:text-rose-200">Ditolak Posko</span>
                                    @endif
                                    <button type="button" data-sari-audit-fetch="report:{{ $selectedReport->report_code }}"
                                            class="inline-flex items-center gap-1 rounded-md bg-ulin-espresso dark:bg-ulin-amber px-2 py-0.5 text-[10px] font-bold text-[#FAF6F0] hover:bg-ulin-amber cursor-pointer">
                                        <i class="fa-solid fa-magnifying-glass-chart"></i> Pratinjau Audit Sari
                                    </button>
                                </div>
                            </div>
                            <p>{{ $selectedReport->ai_review_note }}</p>
                            @if (in_array($selectedReport->status, ['PENDING_VERIFICATION', 'NEEDS_INFORMATION'], true))
                                <form method="POST" action="{{ route('panel.verifikasi-triase.sari-decision') }}" class="flex flex-wrap items-center gap-2 pt-1">
                                    @csrf
                                    <input type="hidden" name="target_type" value="report">
                                    <input type="hidden" name="code" value="{{ $selectedReport->report_code }}">
                                    <button type="submit" name="decision" value="ACCEPT"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#067647] px-3 py-1.5 text-[11px] font-semibold text-white hover:opacity-90 cursor-pointer">
                                        <i class="fa-solid fa-check"></i> Setujui &amp; Terapkan Saran Sari ({{ $repSariSevLabel }})
                                    </button>
                                    <button type="submit" name="decision" value="REJECT"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-400 bg-rose-600/15 px-3 py-1.5 text-[11px] font-semibold text-rose-800 dark:text-rose-200 hover:bg-rose-600/25 cursor-pointer">
                                        <i class="fa-solid fa-xmark"></i> Tolak Saran Sari (Isi Manual)
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    @if ($repDups->isNotEmpty())
                        <div class="rounded-xl border border-amber-300 bg-amber-50/80 p-3.5 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200 space-y-1">
                            <p class="font-bold"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Kemungkinan Insiden / Laporan Terkait</p>
                            <div class="space-y-1" data-ulin-list="verif-report-dups" data-per-page="4">
                            @foreach ($repDups as $dup)
                                <p data-ulin-item>• [{{ $dup['kind'] }}] <strong>{{ $dup['code'] }}</strong> — {{ $dup['title'] }} ({{ $dup['status'] }})</p>
                            @endforeach
                            </div>
                        </div>
                    @endif

                    @if (in_array($selectedReport->status, ['PENDING_VERIFICATION', 'NEEDS_INFORMATION'], true))
                        <form method="POST" action="{{ route('panel.verifikasi-triase.verify-report', $selectedReport->report_code) }}" enctype="multipart/form-data" class="space-y-3 border-t border-ulin-border pt-4 text-xs">
                            @csrf
                            <p class="font-bold uppercase tracking-wider text-ulin-espresso">Keputusan Verifikasi Awal Operator Posko</p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1 block font-semibold">Keputusan *</label>
                                    <select name="decision" id="verif-decision-select" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2">
                                        <option value="VALIDATE_NEW_INCIDENT">1. Validasi &amp; Buat Insiden Baru</option>
                                        <option value="LINK_EXISTING_INCIDENT">2. Hubungkan ke Insiden Aktif</option>
                                        <option value="REQUEST_INFO">3. Minta Kelengkapan Informasi</option>
                                        <option value="MARK_INVALID">4. Nyatakan Tidak Valid</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block font-semibold">Metode Pemeriksaan *</label>
                                    <select name="verification_method" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2">
                                        <option value="Pengecekan Lapangan">Pengecekan Lapangan</option>
                                        <option value="Konfirmasi Unit / Kampus">Konfirmasi Unit / Kampus</option>
                                        <option value="Pemeriksaan Dokumen & Foto">Pemeriksaan Dokumen &amp; Foto</option>
                                        <option value="Sumber Resmi Instansi">Sumber Resmi Instansi</option>
                                    </select>
                                </div>
                            </div>

                            <div id="verif-new-incident-box" class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                                <div>
                                    <label for="verif-incident-title" class="mb-1 block font-semibold">Nama Insiden Resmi *</label>
                                    <input id="verif-incident-title" type="text" name="incident_title" required value="{{ $selectedReport->title }}" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                                </div>
                                <div>
                                    <label class="mb-1 block font-semibold">Penetapan Status Keparahan oleh Posko</label>
                                    <select name="severity_level" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                                        @php $defaultRepSev = $selectedReport->ai_suggested_severity ?: 'HIGH'; @endphp
                                        @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $sev)
                                            <option value="{{ $sev }}" @selected($sev === $defaultRepSev)>{{ \App\Support\UlinPrdService::humanUrgency($sev) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <label class="sm:col-span-2 inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="broadcast_incident" value="1" class="rounded border-ulin-border">
                                    <span>Kirim siaran notifikasi insiden aktif ke seluruh pengguna setelah divalidasi</span>
                                </label>
                            </div>

                            <div id="verif-existing-incident-box" data-ulin-conditional-hidden="1" class="hidden rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                                <label for="verif-existing-incident-id" class="mb-1 block font-semibold">Pilih Insiden Aktif Tujuan *</label>
                                <select id="verif-existing-incident-id" name="existing_incident_id" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                                    <option value="">-- Pilih Insiden Aktif --</option>
                                    @foreach ($activeIncidents as $inc)
                                        <option value="{{ $inc->id }}"
                                                data-bento-title="{{ $inc->code ?: "INC-{$inc->id}" }} — {{ $inc->title }}"
                                                data-bento-label="{{ \App\Support\UlinPrdService::incidentStatusLabel($inc->status) }}"
                                                data-bento-class="{{ \App\Support\UlinPrdService::incidentStatusBadgeClass($inc->status) }}">
                                            {{ $inc->code ?: "INC-{$inc->id}" }} — {{ $inc->title }} ({{ \App\Support\UlinPrdService::incidentStatusLabel($inc->status) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="verif-notes-input" class="mb-1 block font-semibold">Catatan / Alasan Pemeriksaan (Wajib untuk Minta Info atau Tidak Valid)</label>
                                <textarea id="verif-notes-input" name="verification_notes" rows="2" placeholder="Tuliskan hasil verifikasi, informasi yang kurang, atau alasan keputusan..."
                                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2"></textarea>
                            </div>

                            @if ($selectedReport->tickets->isEmpty())
                                <div id="verif-auto-ticket-box" class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3 space-y-2.5">
                                    <label class="inline-flex items-start gap-2 cursor-pointer font-semibold text-ulin-espresso">
                                        <input type="checkbox" name="auto_create_ticket" value="1" checked class="mt-0.5 rounded border-ulin-border">
                                        <span>Sekaligus buat permohonan layanan &amp; teruskan ke Persetujuan Tahap 1 setelah laporan divalidasi</span>
                                    </label>
                                    <div>
                                        <label for="verif-service-cat" class="mb-1 block font-semibold text-ulin-muted">Kategori Layanan &amp; Unit Tujuan</label>
                                        <select id="verif-service-cat" name="service_category_id" class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-1.5">
                                            @foreach ($categories as $cat)
                                                <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->defaultUnit?->name }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endif

                            <div>
                                <label class="mb-1 block font-semibold">Bukti Verifikasi Posko (Opsional, JPG/PNG/PDF)</label>
                                <input type="file" name="verification_evidence" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs">
                            </div>

                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-ulin-amber px-5 py-2.5 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber-hover cursor-pointer">
                                <i class="fa-solid fa-check-double"></i> Simpan Keputusan Verifikasi
                            </button>
                        </form>
                    @else
                        <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 text-xs space-y-1">
                            <p class="font-bold text-ulin-espresso">Hasil Verifikasi Tercatat</p>
                            <p>Pemeriksa: {{ $selectedReport->verifier?->name ?? '-' }} · {{ $selectedReport->verified_at?->format('d M Y H:i') ?? '-' }} ({{ $selectedReport->verification_method }})</p>
                            <p class="text-ulin-muted">{{ $selectedReport->verification_notes }}</p>
                        </div>
                    @endif
                @else
                    <p class="py-12 text-center text-xs text-ulin-muted">Pilih laporan kejadian di sebelah kiri untuk melakukan pemeriksaan.</p>
                @endif
            </div>
        </div>
    @endif

    {{-- Section 2: Antrean Triase & Pengalihan Unit --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-ulin-espresso">Antrean Triase &amp; Pengalihan Unit</h2>
                <p class="text-xs text-ulin-muted">Tetapkan urgensi final, unit tujuan, atau proses pengajuan pengalihan unit dari petugas.</p>
            </div>
            <div class="relative w-full sm:w-56">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
                <input type="text" data-ulin-search="verif-open-tickets" placeholder="Cari tiket triase..."
                       class="w-full rounded-xl border border-ulin-border bg-ulin-cream pl-8 pr-3 py-1.5 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-ulin-border text-left text-xs">
                <thead class="bg-ulin-cream/80 text-[10px] font-bold uppercase tracking-wider text-ulin-muted">
                    <tr>
                        <th class="px-3 py-2.5">Kode Tiket</th>
                        <th class="px-3 py-2.5">Permohonan</th>
                        <th class="px-3 py-2.5">Konteks Kejadian</th>
                        <th class="px-3 py-2.5">Saran Sementara (Sari)</th>
                        <th class="px-3 py-2.5">Penetapan Operator Posko</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ulin-border/70" data-ulin-list="verif-open-tickets" data-per-page="4">
                    @forelse ($openTickets as $ot)
                        <tr data-ulin-item>
                            <td class="px-3 py-3 font-mono font-bold text-ulin-amber whitespace-nowrap">
                                <button type="button" onclick="window.openUlinDrawer('{{ $ot->ticket_code }}')" class="hover:underline cursor-pointer">{{ $ot->ticket_code }}</button>
                            </td>
                            <td class="px-3 py-3">
                                <p class="font-semibold text-ulin-espresso">{{ $ot->title }}</p>
                                <p class="text-[11px] text-ulin-muted">{{ $ot->requester?->name }} · {{ $ot->location }}</p>
                            </td>
                            <td class="px-3 py-3 text-[11px]">
                                @if ($ot->incident)
                                    <span class="font-semibold text-ulin-espresso">{{ $ot->incident->title }}</span>
                                    <span class="ml-1 inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::incidentStatusBadgeClass($ot->incident->status) }}">
                                        {{ \App\Support\UlinPrdService::incidentStatusLabel($ot->incident->status) }}
                                    </span>
                                @elseif ($ot->incidentReport)
                                    <span class="font-semibold text-[#B54708]">Laporan {{ $ot->incidentReport->report_code }} ({{ $ot->incidentReport->status }})</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                @php $sariUrg = $ot->ai_suggested_urgency ?: $ot->urgency_level; @endphp
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($sariUrg) }}">Sari: {{ \App\Support\UlinPrdService::humanUrgency($sariUrg) }}</span>
                                    @if ($ot->ai_suggestion_status === 'REJECTED')
                                        <span class="rounded bg-rose-600/20 px-2 py-0.5 text-[10px] font-bold text-rose-800 dark:text-rose-200">Saran Ditolak</span>
                                    @elseif ($ot->ai_suggestion_status === 'ACCEPTED')
                                        <span class="rounded bg-emerald-600/20 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:text-emerald-200">Disetujui</span>
                                    @endif
                                    @include('panel.partials.consideration-badge', [
                                        'needsConsideration' => $ot->needs_consideration,
                                        'aiReviewStatus' => $ot->ai_review_status,
                                        'aiReviewNote' => $ot->ai_review_note,
                                        'workflowStatus' => $ot->status,
                                        'entityType' => 'ticket',
                                        'entityCode' => $ot->ticket_code,
                                    ])
                                    <button type="button" data-sari-audit-fetch="ticket:{{ $ot->ticket_code }}"
                                            class="inline-flex items-center gap-1 rounded border border-ulin-border bg-ulin-cream px-2 py-0.5 text-[10px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                        <i class="fa-solid fa-magnifying-glass-chart text-ulin-amber"></i> Rincian Audit
                                    </button>
                                </div>
                            </td>
                            <td class="px-3 py-3">
                                @if ($ot->reassignment_status === 'PENDING')
                                    <form method="POST" action="{{ route('panel.verifikasi-triase.reassign', $ot->ticket_code) }}" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        <span class="text-[11px] text-[#B54708] font-semibold">Alih ke {{ $ot->reassignmentTargetUnit?->name }}:</span>
                                        <button type="submit" name="approve" value="1" class="rounded-lg bg-[#067647] px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer">Setujui</button>
                                        <button type="submit" name="approve" value="0" class="rounded-lg bg-[#B42318] px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer">Tolak</button>
                                    </form>
                                @elseif ($ot->incidentReport && in_array($ot->incidentReport->status, ['PENDING_VERIFICATION', 'NEEDS_INFORMATION'], true))
                                    <a href="{{ route('panel.verifikasi-triase', ['report' => $ot->incidentReport->report_code]) }}" class="text-[11px] font-semibold text-ulin-amber hover:underline">
                                        Verifikasi Laporan Dulu →
                                    </a>
                                @else
                                    <form method="POST" action="{{ route('panel.persetujuan.triage') }}" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        <input type="hidden" name="ticket_code" value="{{ $ot->ticket_code }}">
                                        <select name="urgency_level" class="rounded-lg border border-ulin-border bg-ulin-cream px-2 py-1 text-[11px]">
                                            @foreach (['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'] as $urg)
                                                <option value="{{ $urg }}" @selected(($ot->ai_suggested_urgency ?: $ot->urgency_level) === $urg)>{{ \App\Support\UlinPrdService::humanUrgency($urg) }}</option>
                                            @endforeach
                                        </select>
                                        <select name="assigned_unit_id" class="rounded-lg border border-ulin-border bg-ulin-cream px-2 py-1 text-[11px]">
                                            @foreach ($units as $u)
                                                <option value="{{ $u->id }}" @selected($ot->assigned_unit_id === $u->id)>{{ $u->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" name="triage_action" value="ACCEPT_SARI" class="rounded-lg bg-[#067647] px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer" title="Otomatis mengikuti saran AI Sari ({{ \App\Support\UlinPrdService::humanUrgency($ot->ai_suggested_urgency ?: $ot->urgency_level) }})">
                                            <i class="fa-solid fa-check mr-0.5"></i> Setujui Saran Sari
                                        </button>
                                        <button type="submit" name="triage_action" value="REJECT_SARI" class="rounded-lg bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer" title="Tolak saran AI Sari dan tetapkan pilihan manual Anda">
                                            Tolak Saran &amp; Tetapkan Manual
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-6 text-center text-ulin-muted">Belum ada permohonan yang menunggu triase Posko.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('verif-decision-select');
    const newBox = document.getElementById('verif-new-incident-box');
    const existBox = document.getElementById('verif-existing-incident-box');
    const incTitle = document.getElementById('verif-incident-title');
    const existSelect = document.getElementById('verif-existing-incident-id');
    const notesInput = document.getElementById('verif-notes-input');
    const autoTicketBox = document.getElementById('verif-auto-ticket-box');
    const syncBoxes = () => {
        if (!sel) return;
        const val = sel.value;
        const isNew = val === 'VALIDATE_NEW_INCIDENT';
        const isLink = val === 'LINK_EXISTING_INCIDENT';
        const needsNotes = (val === 'REQUEST_INFO' || val === 'MARK_INVALID');
        if (newBox) {
            newBox.classList.toggle('hidden', !isNew);
            newBox.setAttribute('data-ulin-conditional-hidden', isNew ? '0' : '1');
        }
        if (existBox) {
            existBox.classList.toggle('hidden', !isLink);
            existBox.setAttribute('data-ulin-conditional-hidden', isLink ? '0' : '1');
        }
        if (autoTicketBox) {
            const showAutoTicket = isNew || isLink;
            autoTicketBox.classList.toggle('hidden', !showAutoTicket);
            autoTicketBox.setAttribute('data-ulin-conditional-hidden', showAutoTicket ? '0' : '1');
        }
        if (incTitle) incTitle.required = isNew;
        if (existSelect) existSelect.required = isLink;
        if (notesInput) notesInput.required = needsNotes;
    };
    sel?.addEventListener('change', syncBoxes);
    syncBoxes();
});
</script>
@endpush
@endsection
