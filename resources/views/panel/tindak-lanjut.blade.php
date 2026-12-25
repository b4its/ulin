@extends('layouts.panel')

@section('title', 'Tindak Lanjut · Papan Kerja Petugas')
@section('header_kicker', 'OPERASIONAL PETUGAS')
@section('header_title', 'Ruang Kerja Tindak Lanjut')
@section('header_subtitle', 'Ambil tugas unit Anda, laporkan progres atau hambatan, ajukan pengalihan bila perlu, dan unggah bukti penyelesaian.')

@section('content')
@php
    $activeTab = ($tab ?? 'tugas') === 'audit_insiden' ? 'audit_insiden' : 'tugas';
    $pendingCnt = $pendingReportsCount ?? 0;
@endphp
<div class="space-y-6">
    {{-- Horizontal Tab Bar: Papan Tugas Layanan vs Audit Insiden Baru Pemohon --}}
    <nav aria-label="Navigasi ruang kerja tindak lanjut" class="flex items-center gap-1 border-b border-ulin-border overflow-x-auto">
        <a href="{{ route('panel.tindak-lanjut', ['tab' => 'tugas']) }}"
           class="inline-flex items-center gap-2 whitespace-nowrap px-4 py-2.5 text-xs transition-colors rounded-t-xl border-b-2 -mb-px {{ $activeTab === 'tugas' ? 'border-ulin-amber bg-ulin-amber/10 text-ulin-amber font-bold' : 'border-transparent text-ulin-muted hover:text-ulin-espresso hover:bg-ulin-sand/50 font-semibold' }}">
            <i class="fa-solid fa-list-check text-[12px]"></i>
            <span>Papan Tugas Lapangan</span>
        </a>
        <a href="{{ route('panel.tindak-lanjut', ['tab' => 'audit_insiden']) }}"
           class="inline-flex items-center gap-2 whitespace-nowrap px-4 py-2.5 text-xs transition-colors rounded-t-xl border-b-2 -mb-px {{ $activeTab === 'audit_insiden' ? 'border-ulin-amber bg-ulin-amber/10 text-ulin-amber font-bold' : 'border-transparent text-ulin-muted hover:text-ulin-espresso hover:bg-ulin-sand/50 font-semibold' }}">
            <i class="fa-solid fa-shield-halved text-[12px]"></i>
            <span>Audit Insiden Baru Pemohon</span>
            @if ($pendingCnt > 0)
                <span class="rounded-full bg-[#B42318] px-2 py-0.5 text-[10px] font-bold tabular-nums text-[#FAF6F0]">{{ $pendingCnt }}</span>
            @endif
        </a>
    </nav>

    @if ($activeTab === 'audit_insiden')
        {{-- Audit Insiden Baru Diajukan Pemohon --}}
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 sm:p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-editorial text-xl text-ulin-espresso">Audit Insiden Baru yang Diajukan Pemohon</h2>
                    <p class="text-xs text-ulin-muted mt-0.5">Periksa kebenaran laporan kejadian dari pemohon. Jika valid, aktifkan menjadi Insiden Resmi agar dapat dipilih oleh seluruh pemohon untuk mengajukan bantuan.</p>
                </div>
                <div class="relative w-full sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
                    <input type="text" data-ulin-search="tindak-audit-reports" placeholder="Cari kode laporan, judul, pelapor..."
                           class="w-full rounded-xl border border-ulin-border bg-ulin-cream pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
                </div>
            </div>

            <div class="divide-y divide-ulin-border text-xs" data-ulin-list="tindak-audit-reports" data-per-page="4">
                @forelse ($incidentReports ?? collect() as $rep)
                    @php
                        $isPendingAudit = in_array($rep->status, ['PENDING_VERIFICATION', 'NEEDS_INFORMATION'], true);
                    @endphp
                    <div data-ulin-item class="py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-bold tabular-nums text-ulin-amber">{{ $rep->report_code }}</span>
                                <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::incidentStatusBadgeClass($rep->status) }}">
                                    {{ \App\Support\UlinPrdService::incidentStatusLabel($rep->status) }}
                                </span>
                                <span class="rounded-md bg-ulin-sand px-2 py-0.5 text-[10px] font-semibold text-ulin-espresso">{{ $rep->incident_type }}</span>
                                @include('panel.partials.consideration-badge', [
                                    'needsConsideration' => $rep->needs_consideration,
                                    'aiReviewStatus' => $rep->ai_review_status,
                                    'aiReviewNote' => $rep->ai_review_note,
                                    'workflowStatus' => $rep->status,
                                    'entityType' => 'report',
                                    'entityCode' => $rep->report_code,
                                ])
                                <span class="text-[11px] tabular-nums text-ulin-muted">
                                    {{ ($rep->occurred_at ?? $rep->created_at)?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }} WIB
                                </span>
                            </div>
                            <p class="text-sm font-bold text-ulin-espresso">{{ $rep->title }}</p>
                            <p class="text-xs text-ulin-muted leading-relaxed">{{ $rep->description }}</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-4 gap-y-1 text-[11px] text-ulin-muted pt-0.5">
                                <span><i class="fa-solid fa-user mr-1 text-ulin-amber"></i>Pelapor: <strong class="text-ulin-espresso">{{ $rep->reporter?->name ?? 'Pemohon' }}</strong>@if ($rep->reporter?->unit) ({{ $rep->reporter->unit }}) @endif</span>
                                <span><i class="fa-solid fa-location-dot mr-1 text-ulin-amber"></i>Daerah: <strong class="text-ulin-espresso">{{ $rep->affected_location }}</strong></span>
                                <span><i class="fa-solid fa-layer-group mr-1 text-ulin-amber"></i>Cakupan: <strong class="text-ulin-espresso">{{ $rep->impact_scope ?: '-' }}</strong></span>
                                <span><i class="fa-solid fa-users mr-1 text-ulin-amber"></i>Perkiraan Terdampak: <strong class="text-ulin-espresso">{{ $rep->estimated_affected_count ? $rep->estimated_affected_count . ' orang' : '-' }}</strong></span>
                                <span><i class="fa-solid fa-clock mr-1 text-ulin-amber"></i>Dilaporkan: <strong class="text-ulin-espresso">{{ $rep->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') ?? '-' }} WIB</strong></span>
                                @if ($rep->reporter?->email)
                                    <span><i class="fa-solid fa-envelope mr-1 text-ulin-amber"></i>Kontak: <strong class="text-ulin-espresso">{{ $rep->reporter->email }}</strong></span>
                                @endif
                            </div>
                            @if ($rep->verifier || $rep->verification_notes || $rep->info_request_note || $rep->invalid_reason)
                                <p class="text-[11px] text-ulin-muted bg-ulin-cream/70 rounded-lg px-2.5 py-1.5 border border-ulin-border/60">
                                    <i class="fa-solid fa-clipboard-check mr-1 text-ulin-amber"></i>
                                    <strong>Audit Sebelumnya</strong> ({{ $rep->verifier?->name ?? 'Petugas' }}@if ($rep->verified_at) · {{ $rep->verified_at->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB @endif):
                                    {{ $rep->verification_notes ?: ($rep->info_request_note ?: ($rep->invalid_reason ?: $rep->verification_method)) }}
                                </p>
                            @endif
                            @if ($rep->incident)
                                <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                    <i class="fa-solid fa-circle-check mr-1"></i>Terhubung ke Insiden Resmi: {{ $rep->incident->code ?: "INC-{$rep->incident->id}" }} — {{ $rep->incident->title }} ({{ \App\Support\UlinPrdService::incidentStatusLabel($rep->incident->status) }})
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button"
                                    data-sari-audit-fetch="report:{{ $rep->report_code }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                <i class="fa-solid fa-robot text-ulin-amber"></i> Audit AI Sari
                            </button>
                            @if ($rep->supporting_attachment)
                                <button type="button"
                                        onclick="window.openUlinDocPreview?.('{{ route('panel.files.report-attachment', $rep->report_code) }}', '{{ addslashes($rep->supporting_original_name ?? 'Bukti Kejadian') }}')"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                    <i class="fa-solid fa-eye text-ulin-amber"></i> Lihat Bukti
                                </button>
                            @endif
                            <button type="button"
                                    data-tindak-audit-open
                                    data-action="{{ route('panel.tindak-lanjut.audit-incident', $rep->report_code) }}"
                                    data-code="{{ $rep->report_code }}"
                                    data-title="{{ $rep->title }}"
                                    data-type="{{ $rep->incident_type }}"
                                    data-location="{{ $rep->affected_location }}"
                                    data-scope="{{ $rep->impact_scope ?: '-' }}"
                                    data-count="{{ $rep->estimated_affected_count ? $rep->estimated_affected_count . ' orang' : '-' }}"
                                    data-occurred="{{ ($rep->occurred_at ?? $rep->created_at)?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') ?? '-' }} WIB"
                                    data-created="{{ $rep->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') ?? '-' }} WIB"
                                    data-reporter="{{ $rep->reporter?->name ?? 'Pemohon' }}"
                                    data-reporter-unit="{{ $rep->reporter?->unit ?? '-' }}"
                                    data-reporter-email="{{ $rep->reporter?->email ?? '-' }}"
                                    data-lat="{{ $rep->lat ?? '' }}"
                                    data-lng="{{ $rep->lng ?? '' }}"
                                    data-attachment-url="{{ $rep->supporting_attachment ? route('panel.files.report-attachment', $rep->report_code) : '' }}"
                                    data-attachment-name="{{ $rep->supporting_original_name ?? 'Bukti Kejadian' }}"
                                    data-verifier="{{ $rep->verifier?->name ?? '' }}"
                                    data-verified-at="{{ $rep->verified_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') ? $rep->verified_at->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') . ' WIB' : '' }}"
                                    data-method="{{ $rep->verification_method ?? '' }}"
                                    data-audit-note="{{ $rep->verification_notes ?: ($rep->info_request_note ?: ($rep->invalid_reason ?? '')) }}"
                                    data-desc="{{ $rep->description }}"
                                    data-status="{{ \App\Support\UlinPrdService::incidentStatusLabel($rep->status) }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-semibold cursor-pointer {{ $isPendingAudit ? 'bg-ulin-amber text-[#FAF6F0] hover:bg-ulin-amber-hover' : 'border border-ulin-border bg-ulin-cream text-ulin-espresso hover:border-ulin-amber' }}">
                                <i class="fa-solid fa-gavel"></i> {{ $isPendingAudit ? 'Audit Kejadian' : 'Tinjau Ulang Audit' }}
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-ulin-muted">
                        Belum ada laporan insiden baru dari pemohon yang perlu diaudit.
                    </div>
                @endforelse
            </div>
        </div>
    @else
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="relative w-full sm:w-80">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ulin-muted"></i>
            <input type="text" data-ulin-search="kanban-queued,kanban-ready,kanban-progress,kanban-verify,kanban-fix" placeholder="Cari tiket tindak lanjut..."
                   class="w-full rounded-xl border border-ulin-border bg-ulin-card pl-8 pr-3 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none">
        </div>
    </div>

    {{-- 5-Column Kanban Board --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
        @php
            $kanbanCols = [
                ['title' => 'Menunggu Penugasan', 'dot' => 'bg-slate-500', 'items' => $waitingAssignment, 'action' => 'claim', 'list_id' => 'kanban-queued'],
                ['title' => 'Siap Dikerjakan', 'dot' => 'bg-[#175CD3]', 'items' => $readyToWork, 'action' => 'claim', 'list_id' => 'kanban-ready'],
                ['title' => 'Sedang Dikerjakan', 'dot' => 'bg-ulin-amber', 'items' => $inProgressTickets, 'action' => 'resolve', 'list_id' => 'kanban-progress'],
                ['title' => 'Menunggu Konfirmasi', 'dot' => 'bg-[#067647]', 'items' => $verificationTickets, 'action' => 'view', 'list_id' => 'kanban-verify'],
                ['title' => 'Perlu Perbaikan', 'dot' => 'bg-[#B42318]', 'items' => $needsFixTickets, 'action' => 'resolve', 'list_id' => 'kanban-fix'],
            ];
        @endphp

        @foreach ($kanbanCols as $col)
            <div class="rounded-xl border border-ulin-border bg-ulin-cream/80 p-3 space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h2 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-ulin-espresso">
                        <span class="h-2 w-2 rounded-full {{ $col['dot'] }}"></span> {{ $col['title'] }}
                    </h2>
                    <span class="rounded bg-ulin-card px-2 py-0.5 text-[11px] font-bold tabular-nums text-ulin-espresso border border-ulin-border">{{ $col['items']->count() }}</span>
                </div>

                <div class="space-y-2.5" data-ulin-list="{{ $col['list_id'] }}" data-per-page="4">
                    @forelse ($col['items'] as $t)
                        @php $sla = \App\Support\UlinPrdService::slaMeta($t); @endphp
                        <div data-ulin-item class="rounded-xl border border-ulin-border bg-ulin-card p-3 shadow-2xs space-y-2">
                            <div class="flex items-center justify-between gap-1.5">
                                <button type="button" onclick="window.openUlinDrawer('{{ $t->ticket_code }}')" class="font-mono text-[11px] font-bold tabular-nums text-ulin-amber hover:underline cursor-pointer">
                                    {{ $t->ticket_code }}
                                </button>
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($t->urgency_level) }}">{{ \App\Support\UlinPrdService::humanUrgency($t->urgency_level) }}</span>
                            </div>
                            <p class="text-xs font-bold text-ulin-espresso leading-snug">{{ $t->title }}</p>
                            <p class="text-[11px] text-ulin-muted"><i class="fa-solid fa-triangle-exclamation mr-1"></i>{{ $t->incident?->title ?? '-' }}</p>
                            <p class="text-[11px] text-ulin-muted"><i class="fa-solid fa-location-dot mr-1"></i>{{ $t->location }}</p>
                            <p class="text-[11px] text-ulin-muted"><i class="fa-solid fa-building mr-1"></i>{{ $t->assignedUnit?->name }}</p>
                            @if ($t->assignedExecutor)
                                <p class="text-[11px] text-ulin-espresso font-semibold"><i class="fa-solid fa-user-check mr-1 text-ulin-amber"></i>{{ $t->assignedExecutor->name }}</p>
                            @endif
                            @if ($t->is_blocked)
                                <p class="rounded bg-[#B42318]/10 px-2 py-1 text-[10px] font-semibold text-[#B42318]">Kendala: {{ $t->blocked_reason }}</p>
                            @endif

                            <div class="flex items-center justify-between pt-2 border-t border-ulin-border/70">
                                <span class="text-[10px] font-semibold tabular-nums {{ $sla['breached'] ? 'text-[#B42318]' : 'text-[#067647]' }}">{{ $sla['label'] }}</span>
                                @if ($col['action'] === 'claim')
                                    <button type="button" onclick="claimKanbanTicket('{{ $t->ticket_code }}')"
                                            class="inline-flex items-center gap-1 rounded-lg bg-[#175CD3] px-2.5 py-1 text-[11px] font-semibold text-white hover:opacity-90 cursor-pointer">
                                        <i class="fa-solid fa-play"></i> Ambil &amp; Mulai
                                    </button>
                                @elseif ($col['action'] === 'resolve')
                                    <button type="button" onclick="openProofGateModal('{{ $t->ticket_code }}', @js($t->title))"
                                            class="inline-flex items-center gap-1 rounded-lg bg-[#067647] px-2.5 py-1 text-[11px] font-semibold text-white hover:opacity-90 cursor-pointer">
                                        <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Hasil
                                    </button>
                                @else
                                    <button type="button" onclick="window.openUlinDrawer('{{ $t->ticket_code }}')"
                                            class="text-[11px] font-semibold text-ulin-amber hover:underline cursor-pointer">
                                        Detail
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-ulin-border p-4 text-center text-[11px] text-ulin-muted">Kosong</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    {{-- Bottom Workspace: Progres / Kendala / Pengalihan + Panel Bukti Penyelesaian --}}
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        {{-- Progress, Blocker & Reassignment --}}
        <div class="xl:col-span-5 rounded-xl border border-ulin-border bg-ulin-card p-5 space-y-4">
            <h2 class="text-sm font-bold text-ulin-espresso flex items-center gap-2">
                <i class="fa-solid fa-list-check text-ulin-amber"></i> Pembaruan Progres &amp; Kendala
            </h2>
            <form method="POST" action="{{ route('panel.tindak-lanjut.progress') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="mb-1 block font-semibold">Kode Tiket *</label>
                    <input type="text" name="ticket_code" id="progress-ticket-code" value="{{ $selected?->ticket_code }}" required class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Jenis Catatan *</label>
                    <select name="mode" class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
                        <option value="PROGRESS">Pembaruan Progres Pelaksanaan</option>
                        <option value="BLOCKER">Laporkan Kendala / Hambatan</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Catatan *</label>
                    <textarea name="note" rows="2" required placeholder="Tuliskan progres atau hambatan di lapangan..." class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2"></textarea>
                </div>
                <button type="submit" class="w-full rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-4 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber dark:hover:bg-ulin-amber-hover cursor-pointer">
                    Simpan Pembaruan
                </button>
            </form>

            <div class="border-t border-ulin-border pt-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-muted mb-2">Minta Pengalihan Unit</h3>
                <form method="POST" action="{{ route('panel.tindak-lanjut.reassign') }}" class="space-y-2.5 text-xs">
                    @csrf
                    <input type="hidden" name="ticket_code" id="reassign-ticket-code" value="{{ $selected?->ticket_code }}">
                    <select name="target_unit_id" required class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
                        @foreach ($units as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="reason" required placeholder="Alasan pengalihan unit (wajib)..." class="w-full rounded-lg border border-ulin-border bg-ulin-cream px-3 py-2">
                    <button type="submit" class="w-full rounded-lg border border-ulin-border bg-ulin-sand/70 px-3 py-2 font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                        Ajukan Pengalihan Unit
                    </button>
                </form>
            </div>
        </div>

        {{-- Interactive Multi-File Proof Gate --}}
        <div id="proof-gate-section" class="xl:col-span-7 rounded-xl border border-ulin-border bg-ulin-card p-5 space-y-4">
            <div>
                <h2 class="flex items-center gap-2 text-sm font-bold text-ulin-espresso">
                    <i class="fa-solid fa-shield-check text-[#067647]"></i>
                    Panel Unggah Bukti Penyelesaian
                </h2>
                <p id="proof-gate-subtitle" class="text-xs text-ulin-muted">
                    {{ $selected ? "Tiket aktif: {$selected->ticket_code} — {$selected->title}" : 'Pilih tiket pada kolom Sedang Dikerjakan untuk mengunggah bukti.' }}
                </p>
            </div>

            <form method="POST" action="{{ route('panel.tindak-lanjut.complete') }}" enctype="multipart/form-data" id="proof-gate-form" class="space-y-4">
                @csrf
                <input type="hidden" name="ticket_code" id="proof-ticket-code" value="{{ $selected?->ticket_code }}">

                <label id="proof-dropzone"
                       class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-ulin-border bg-ulin-cream/80 p-6 text-center transition hover:border-ulin-amber cursor-pointer">
                    <i class="fa-solid fa-cloud-arrow-up text-2xl text-ulin-muted"></i>
                    <p class="mt-2 text-xs font-semibold text-ulin-espresso">Pilih satu atau beberapa file bukti (maks. 5 file)</p>
                    <p class="mt-0.5 text-[11px] text-ulin-muted">Gambar (JPG, PNG, WEBP) atau Dokumen PDF (Maks. 5MB per file)</p>
                    <input type="file" name="proof_files[]" id="proof-file-input" multiple required data-field-label="File Bukti Penyelesaian" accept=".jpg,.jpeg,.png,.webp,.pdf" class="sr-only">
                </label>
                <p id="proof-type-error" class="hidden text-xs font-semibold text-[#B42318]"></p>
                <div id="proof-preview-box" class="hidden flex flex-wrap items-center gap-3 rounded-lg border border-ulin-border bg-ulin-cream/80 p-3">
                    <img id="proof-thumb" src="" alt="Preview" class="hidden h-12 w-12 rounded object-cover">
                    <span id="proof-pdf-icon" class="hidden h-12 w-12 rounded bg-rose-50 text-rose-600 flex items-center justify-center"><i class="fa-solid fa-file-pdf text-xl"></i></span>
                    <div class="text-left">
                        <p id="proof-file-name" class="text-xs font-bold text-ulin-espresso"></p>
                        <p class="text-[10px] text-[#067647] font-semibold">File siap diunggah</p>
                    </div>
                    <button type="button" id="proof-instant-preview-btn" class="ml-auto rounded-lg bg-ulin-amber px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-ulin-amber-hover cursor-pointer">
                        <i class="fa-solid fa-eye mr-1"></i> Pratinjau Dokumen
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ulin-espresso">Waktu Pelaksanaan Realisasi</label>
                        <input type="datetime-local" name="realization_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border border-ulin-border bg-ulin-cream/80 px-3 py-2 text-xs text-ulin-espresso">
                    </div>
                </div>

                <div>
                    <label for="proof-notes-input" class="mb-1 block text-xs font-semibold text-ulin-espresso">Catatan Realisasi Lapangan *</label>
                    <textarea name="notes" id="proof-notes-input" required rows="2" placeholder="Tuliskan detail realisasi penyelesaian di lapangan..."
                              class="w-full rounded-lg border border-ulin-border bg-ulin-cream/80 px-3.5 py-2 text-xs text-ulin-espresso focus:border-ulin-amber focus:outline-none"></textarea>
                </div>

                <button type="submit" id="proof-submit-btn"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#067647] px-5 py-2.5 min-h-[44px] text-xs font-semibold text-white transition hover:opacity-90 cursor-pointer">
                    <i class="fa-solid fa-check-double"></i>
                    Kirim Bukti &amp; Ajukan Konfirmasi Pemohon
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
const csrfTokenKanban = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

async function claimKanbanTicket(code) {
    const res = await fetch('{{ route('panel.tindak-lanjut.start') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfTokenKanban },
        body: JSON.stringify({ ticket_code: code })
    });
    if (res.ok) {
        window.location.href = '{{ route('panel.tindak-lanjut') }}?kode=' + encodeURIComponent(code);
    } else {
        const data = await res.json().catch(() => ({}));
        window.ulinToast?.(data.message || 'Tugas ini belum dapat diambil saat ini.');
    }
}

function openProofGateModal(code, title) {
    document.getElementById('proof-ticket-code').value = code;
    const prog = document.getElementById('progress-ticket-code');
    const reas = document.getElementById('reassign-ticket-code');
    if (prog) prog.value = code;
    if (reas) reas.value = code;
    document.getElementById('proof-gate-subtitle').textContent = `Tiket aktif: ${code} — ${title}`;
    document.getElementById('proof-gate-section').scrollIntoView({ behavior: 'smooth' });
}

document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.getElementById('proof-file-input');
    const notesInput = document.getElementById('proof-notes-input');
    const submitBtn = document.getElementById('proof-submit-btn');
    const previewBox = document.getElementById('proof-preview-box');
    const thumb = document.getElementById('proof-thumb');
    const pdfIcon = document.getElementById('proof-pdf-icon');
    const fileNameEl = document.getElementById('proof-file-name');
    const typeErrorEl = document.getElementById('proof-type-error');
    const instantPreviewBtn = document.getElementById('proof-instant-preview-btn');
    let objUrl = null;
    let fileValid = false;

    const syncSubmitState = () => {
        if (!submitBtn) return;
        const ready = fileValid && (notesInput?.value || '').trim().length > 0;
        submitBtn.classList.toggle('opacity-75', !ready);
    };
    const proofForm = document.getElementById('proof-gate-form');
    proofForm?.addEventListener('submit', (ev) => {
        const tc = document.getElementById('proof-ticket-code')?.value?.trim();
        if (!tc) {
            ev.preventDefault();
            ev.stopImmediatePropagation();
            const subEl = document.getElementById('proof-gate-subtitle');
            window.ulinToast?.('Pilih tugas yang sedang Anda kerjakan terlebih dahulu sebelum mengunggah bukti selesai.');
            subEl?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    fileInput?.addEventListener('change', () => {
        const files = Array.from(fileInput.files || []);
        typeErrorEl?.classList.add('hidden');
        fileValid = false;
        if (files.length === 0) {
            previewBox?.classList.add('hidden');
            syncSubmitState();
            return;
        }
        const allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        for (const f of files) {
            const ext = (f.name.split('.').pop() || '').toLowerCase();
            if (!allowed.includes(ext)) {
                if (typeErrorEl) {
                    typeErrorEl.textContent = 'Format file tidak didukung. Gunakan Gambar (JPG/PNG/WEBP) atau Dokumen PDF.';
                    typeErrorEl.classList.remove('hidden');
                }
                previewBox?.classList.add('hidden');
                syncSubmitState();
                return;
            }
        }
        fileValid = true;
        const first = files[0];
        if (objUrl) URL.revokeObjectURL(objUrl);
        objUrl = URL.createObjectURL(first);
        if (fileNameEl) fileNameEl.textContent = files.length > 1 ? `${first.name} (+${files.length - 1} file lainnya)` : first.name;
        const isPdf = first.name.toLowerCase().endsWith('.pdf');
        thumb?.classList.toggle('hidden', isPdf);
        pdfIcon?.classList.toggle('hidden', !isPdf);
        if (!isPdf && thumb) thumb.src = objUrl;
        previewBox?.classList.remove('hidden');
        syncSubmitState();
    });

    instantPreviewBtn?.addEventListener('click', () => {
        if (objUrl) window.openUlinDocPreview(objUrl, fileNameEl?.textContent || 'Bukti');
    });
    notesInput?.addEventListener('input', syncSubmitState);
});
</script>
@endpush

    @endif
</div>

@if ($activeTab === 'audit_insiden')
    {{-- Right Slide-Over Drawer: Audit Insiden Baru Pemohon --}}
    <div id="tindak-audit-backdrop" class="hidden fixed inset-0 z-[9995] bg-black/50 backdrop-blur-[1px]"></div>
    <aside id="tindak-audit-drawer" role="dialog" aria-modal="true" aria-labelledby="tindak-audit-title"
           class="fixed inset-y-0 right-0 z-[9996] w-full max-w-lg translate-x-full bg-ulin-card border-l border-ulin-border shadow-2xl transition-transform duration-200 flex flex-col">
        <div class="px-5 py-4 bg-[#2E1E16] dark:bg-[#140E0A] text-[#FAF6F0] flex items-center justify-between shrink-0">
            <div>
                <p class="text-[10px] uppercase tracking-widest text-[#D4AD7A] font-semibold">Audit Insiden Pemohon</p>
                <h3 id="tindak-audit-title" class="font-editorial text-xl">Audit Kejadian Baru</h3>
            </div>
            <button type="button" id="tindak-audit-close" class="w-8 h-8 rounded-full hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="Tutup panel audit insiden">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="tindak-audit-form" method="POST" action="" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
            @csrf
            <div class="rounded-xl border border-ulin-border bg-ulin-cream/70 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span id="ta-info-code" class="font-mono font-bold text-ulin-amber">-</span>
                    <span id="ta-info-status" class="rounded bg-ulin-sand px-2 py-0.5 text-[10px] font-bold text-ulin-espresso">-</span>
                </div>
                <div>
                    <p id="ta-info-title" class="text-sm font-bold text-ulin-espresso">-</p>
                    <p id="ta-info-meta" class="text-[11px] text-ulin-muted mt-0.5">-</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-ulin-border/60 text-[11px]">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-ulin-muted block">Pelapor &amp; Unit</span>
                        <span id="ta-info-reporter" class="font-semibold text-ulin-espresso">-</span>
                        <span id="ta-info-reporter-email" class="block text-ulin-muted">-</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-ulin-muted block">Waktu Kejadian / Lapor</span>
                        <span id="ta-info-occurred" class="font-semibold text-ulin-espresso block">-</span>
                        <span id="ta-info-created" class="text-ulin-muted block">-</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-ulin-muted block">Daerah &amp; Cakupan Dampak</span>
                        <span id="ta-info-location" class="font-semibold text-ulin-espresso block">-</span>
                        <span id="ta-info-scope" class="text-ulin-muted block">-</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-ulin-muted block">Perkiraan Terdampak</span>
                        <span id="ta-info-count" class="font-semibold text-ulin-espresso">-</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-ulin-border/60">
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block mb-1">Kronologi / Deskripsi Kejadian</span>
                    <p id="ta-info-desc" class="text-xs text-ulin-espresso leading-relaxed whitespace-pre-line">-</p>
                </div>

                <div id="ta-map-wrap" class="hidden pt-2 border-t border-ulin-border/60 space-y-1.5">
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Titik Lokasi Kejadian (Samarinda)</span>
                    <div id="ta-map" class="h-[160px] w-full rounded-lg border border-ulin-border overflow-hidden"></div>
                </div>

                <div id="ta-evidence-wrap" class="pt-2 border-t border-ulin-border/60 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-ulin-muted block">Bukti File Kejadian (Pertimbangan Audit)</span>
                            <span class="text-[11px] font-semibold text-ulin-espresso truncate block" id="ta-evidence-name">Belum ada file bukti</span>
                        </div>
                        <div id="ta-evidence-actions" class="hidden flex items-center gap-1.5 shrink-0">
                            <button type="button" id="ta-evidence-preview-btn"
                                    class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                                <i class="fa-solid fa-expand text-ulin-amber"></i> Perbesar
                            </button>
                            <a id="ta-evidence-download-link" href="#"
                               class="inline-flex items-center gap-1 rounded-lg border border-ulin-border bg-ulin-card px-2.5 py-1.5 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber">
                                <i class="fa-solid fa-download text-ulin-amber"></i> Unduh
                            </a>
                        </div>
                    </div>
                    <div id="ta-evidence-inline" class="hidden"></div>
                    <p id="ta-evidence-empty" class="text-[11px] italic text-ulin-muted">Pemohon tidak melampirkan file bukti pendukung.</p>
                </div>

                <div id="ta-prev-audit-wrap" class="hidden pt-2 border-t border-ulin-border/60 text-[11px] space-y-0.5">
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Riwayat Audit Sebelumnya</span>
                    <p id="ta-prev-audit-meta" class="font-semibold text-ulin-espresso">-</p>
                    <p id="ta-prev-audit-note" class="text-ulin-muted">-</p>
                </div>
            </div>

            <div class="space-y-1">
                <label for="ta-decision" class="block font-semibold text-ulin-espresso">Keputusan Audit *</label>
                <select id="ta-decision" name="decision" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                    <option value="VALIDATE_NEW_INCIDENT">Valid — Aktifkan sebagai Insiden Resmi (Dapat Dipilih Pemohon)</option>
                    <option value="LINK_EXISTING_INCIDENT">Gabungkan ke Insiden Aktif yang Sudah Ada</option>
                    <option value="REQUEST_INFO">Minta Kelengkapan Informasi ke Pemohon</option>
                    <option value="MARK_INVALID">Tolak / Tandai Laporan Tidak Valid</option>
                </select>
            </div>

            <div id="ta-new-incident-wrap" class="space-y-3 rounded-xl border border-ulin-border bg-ulin-cream/45 p-3.5">
                <div class="space-y-1">
                    <label for="ta-inc-title" class="block font-semibold text-ulin-espresso">Judul Insiden Resmi *</label>
                    <input id="ta-inc-title" type="text" name="incident_title" required class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso">
                </div>
                <div class="space-y-1">
                    <label for="ta-severity" class="block font-semibold text-ulin-espresso">Tingkat Kegawatan Insiden *</label>
                    <select id="ta-severity" name="severity_level" class="w-full rounded-xl border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso">
                        <option value="CRITICAL">Kritis</option>
                        <option value="HIGH" selected>Tinggi</option>
                        <option value="MEDIUM">Sedang</option>
                        <option value="LOW">Rendah</option>
                    </select>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-ulin-espresso cursor-pointer">
                    <input type="checkbox" name="broadcast_incident" value="1" checked class="w-4 h-4 rounded border-ulin-border text-ulin-amber">
                    <span>Siarkan insiden aktif ini kepada seluruh pemohon untuk pengajuan bantuan</span>
                </label>
            </div>

            <div id="ta-link-incident-wrap" data-ulin-conditional-hidden="1" class="hidden space-y-1">
                <label for="ta-existing-inc" class="block font-semibold text-ulin-espresso">Pilih Insiden Aktif Tujuan *</label>
                <select id="ta-existing-inc" name="existing_incident_id" class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                    <option value="">-- Pilih insiden aktif --</option>
                    @foreach ($activeIncidents ?? collect() as $inc)
                        <option value="{{ $inc->id }}">{{ $inc->code ?: "INC-{$inc->id}" }} — {{ $inc->title }} ({{ \App\Support\UlinPrdService::incidentStatusLabel($inc->status) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1">
                <label for="ta-method" class="block font-semibold text-ulin-espresso">Metode Audit / Pemeriksaan *</label>
                <select id="ta-method" name="verification_method" required class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso">
                    <option value="Pemeriksaan Lapangan Petugas">Pemeriksaan Lapangan Petugas</option>
                    <option value="Telepon / Radio Posko">Telepon / Radio Posko</option>
                    <option value="Verifikasi Bukti Foto & Dokumen">Verifikasi Bukti Foto &amp; Dokumen</option>
                    <option value="Koordinasi Lintas Unit Kerja">Koordinasi Lintas Unit Kerja</option>
                </select>
            </div>

            <div class="space-y-1">
                <label for="ta-notes" class="block font-semibold text-ulin-espresso">Catatan / Hasil Audit</label>
                <textarea id="ta-notes" name="verification_notes" rows="3" placeholder="Tuliskan hasil verifikasi di lapangan atau alasan keputusan audit..."
                          class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs text-ulin-espresso"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-3 border-t border-ulin-border/60">
                <button type="button" id="tindak-audit-cancel" class="px-4 py-2 rounded-full border border-ulin-border text-xs font-semibold text-ulin-espresso cursor-pointer">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover text-[#FAF6F0] text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-check-double"></i><span>Simpan Hasil Audit</span>
                </button>
            </div>
        </form>
    </aside>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const drawer = document.getElementById('tindak-audit-drawer');
            const backdrop = document.getElementById('tindak-audit-backdrop');
            const form = document.getElementById('tindak-audit-form');
            const decisionSel = document.getElementById('ta-decision');
            const newWrap = document.getElementById('ta-new-incident-wrap');
            const linkWrap = document.getElementById('ta-link-incident-wrap');
            const incTitleInput = document.getElementById('ta-inc-title');
            const existingIncSelect = document.getElementById('ta-existing-inc');
            const notesInput = document.getElementById('ta-notes');

            const syncDecisionFields = () => {
                const val = decisionSel?.value || 'VALIDATE_NEW_INCIDENT';
                const isNew = (val === 'VALIDATE_NEW_INCIDENT');
                const isLink = (val === 'LINK_EXISTING_INCIDENT');
                if (newWrap) {
                    newWrap.classList.toggle('hidden', !isNew);
                    newWrap.setAttribute('data-ulin-conditional-hidden', isNew ? '0' : '1');
                }
                if (linkWrap) {
                    linkWrap.classList.toggle('hidden', !isLink);
                    linkWrap.setAttribute('data-ulin-conditional-hidden', isLink ? '0' : '1');
                }
                if (incTitleInput) incTitleInput.required = isNew;
                if (existingIncSelect) existingIncSelect.required = isLink;
                if (notesInput) notesInput.required = (val === 'REQUEST_INFO' || val === 'MARK_INVALID');
            };

            const closeDrawer = () => {
                backdrop?.classList.add('hidden');
                drawer?.classList.add('translate-x-full');
            };

            let taMap = null;
            let taMarker = null;
            let currentEvidenceUrl = '';
            let currentEvidenceName = '';

            document.getElementById('ta-evidence-preview-btn')?.addEventListener('click', () => {
                if (currentEvidenceUrl) {
                    window.openUlinDocPreview?.(currentEvidenceUrl, currentEvidenceName || 'Bukti Kejadian');
                }
            });

            document.querySelectorAll('[data-tindak-audit-open]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!form || !drawer) return;
                    form.setAttribute('action', btn.getAttribute('data-action') || '');
                    document.getElementById('ta-info-code').textContent = btn.getAttribute('data-code') || '-';
                    document.getElementById('ta-info-status').textContent = btn.getAttribute('data-status') || '-';
                    document.getElementById('ta-info-title').textContent = btn.getAttribute('data-title') || '-';
                    document.getElementById('ta-info-meta').textContent = `${btn.getAttribute('data-type') || '-'} · ${btn.getAttribute('data-location') || '-'}`;

                    const repName = btn.getAttribute('data-reporter') || 'Pemohon';
                    const repUnit = btn.getAttribute('data-reporter-unit') || '-';
                    document.getElementById('ta-info-reporter').textContent = `${repName} (${repUnit})`;
                    document.getElementById('ta-info-reporter-email').textContent = btn.getAttribute('data-reporter-email') || '-';
                    document.getElementById('ta-info-occurred').textContent = `Kejadian: ${btn.getAttribute('data-occurred') || '-'}`;
                    document.getElementById('ta-info-created').textContent = `Dilaporkan: ${btn.getAttribute('data-created') || '-'}`;
                    document.getElementById('ta-info-location').textContent = btn.getAttribute('data-location') || '-';
                    document.getElementById('ta-info-scope').textContent = `Cakupan: ${btn.getAttribute('data-scope') || '-'}`;
                    document.getElementById('ta-info-count').textContent = btn.getAttribute('data-count') || '-';
                    document.getElementById('ta-info-desc').textContent = btn.getAttribute('data-desc') || '-';

                    currentEvidenceUrl = btn.getAttribute('data-attachment-url') || '';
                    currentEvidenceName = btn.getAttribute('data-attachment-name') || 'Bukti Kejadian';
                    const evNameEl = document.getElementById('ta-evidence-name');
                    const evActionsEl = document.getElementById('ta-evidence-actions');
                    const evDownloadEl = document.getElementById('ta-evidence-download-link');
                    const evInlineEl = document.getElementById('ta-evidence-inline');
                    const evEmptyEl = document.getElementById('ta-evidence-empty');
                    if (evNameEl) evNameEl.textContent = currentEvidenceUrl ? currentEvidenceName : 'Tidak ada lampiran';
                    evActionsEl?.classList.toggle('hidden', !currentEvidenceUrl);
                    evEmptyEl?.classList.toggle('hidden', !!currentEvidenceUrl);
                    if (evDownloadEl) {
                        evDownloadEl.setAttribute('href', currentEvidenceUrl ? `${currentEvidenceUrl}?download=1` : '#');
                    }
                    if (evInlineEl) {
                        evInlineEl.innerHTML = '';
                        if (currentEvidenceUrl) {
                            evInlineEl.classList.remove('hidden');
                            const isPdf = /\.pdf(\?|$)/i.test(currentEvidenceName);
                            if (isPdf) {
                                const iframe = document.createElement('iframe');
                                iframe.src = currentEvidenceUrl;
                                iframe.title = currentEvidenceName;
                                iframe.className = 'w-full h-56 rounded-lg border border-ulin-border bg-white';
                                evInlineEl.appendChild(iframe);
                            } else {
                                const img = document.createElement('img');
                                img.src = currentEvidenceUrl;
                                img.alt = currentEvidenceName;
                                img.className = 'w-full max-h-56 object-contain rounded-lg border border-ulin-border bg-ulin-card';
                                evInlineEl.appendChild(img);
                            }
                        } else {
                            evInlineEl.classList.add('hidden');
                        }
                    }

                    const verifier = btn.getAttribute('data-verifier') || '';
                    const verifiedAt = btn.getAttribute('data-verified-at') || '';
                    const method = btn.getAttribute('data-method') || '';
                    const auditNote = btn.getAttribute('data-audit-note') || '';
                    const prevWrap = document.getElementById('ta-prev-audit-wrap');
                    if (prevWrap) {
                        const hasPrev = !!(verifier || auditNote || method);
                        prevWrap.classList.toggle('hidden', !hasPrev);
                        if (hasPrev) {
                            document.getElementById('ta-prev-audit-meta').textContent = [verifier || 'Petugas', verifiedAt, method].filter(Boolean).join(' · ');
                            document.getElementById('ta-prev-audit-note').textContent = auditNote || '-';
                        }
                    }

                    if (incTitleInput) incTitleInput.value = btn.getAttribute('data-title') || '';
                    if (notesInput) notesInput.value = '';
                    syncDecisionFields();
                    backdrop?.classList.remove('hidden');
                    drawer.classList.remove('translate-x-full');

                    const lat = parseFloat(btn.getAttribute('data-lat') || '');
                    const lng = parseFloat(btn.getAttribute('data-lng') || '');
                    const mapWrap = document.getElementById('ta-map-wrap');
                    const mapEl = document.getElementById('ta-map');
                    if (mapWrap && mapEl) {
                        const hasCoords = Number.isFinite(lat) && Number.isFinite(lng);
                        mapWrap.classList.toggle('hidden', !hasCoords);
                        if (hasCoords && window.UlinMaps) {
                            setTimeout(() => {
                                window.UlinMaps.renderStaticPinMap(mapEl, lat, lng, taMap, 15).then((ctrl) => {
                                    taMap = ctrl;
                                });
                            }, 220);
                        }
                    }
                });
            });

            decisionSel?.addEventListener('change', syncDecisionFields);
            document.getElementById('tindak-audit-close')?.addEventListener('click', closeDrawer);
            document.getElementById('tindak-audit-cancel')?.addEventListener('click', closeDrawer);
            backdrop?.addEventListener('click', closeDrawer);
        });
    </script>
    @endpush
@endif
@endsection
