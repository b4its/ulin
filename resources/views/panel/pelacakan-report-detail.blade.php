@extends('layouts.panel')

@section('title', "Detail Laporan {$report->report_code} · ULin")
@section('header_kicker', 'DETAIL LAPORAN KEJADIAN')
@section('header_title', "{$report->report_code} — {$report->title}")
@section('header_subtitle', "{$report->incident_type} · {$report->affected_location}")

@section('content')
@php
    $repEnum = \App\Enums\IncidentReportStatus::tryFrom((string) $report->status);
    $isRejected = $report->status === \App\Enums\IncidentReportStatus::Invalid->value;
    $isVerified = in_array($report->status, [\App\Enums\IncidentReportStatus::Verified->value, \App\Enums\IncidentReportStatus::Linked->value], true);
    $needsInfo = $report->status === \App\Enums\IncidentReportStatus::NeedsInformation->value;
    $srTone = match ($statusReason['tone'] ?? 'info') {
        'danger' => 'border-rose-300 bg-rose-50/90 text-rose-900 dark:border-rose-500/50 dark:bg-rose-500/15 dark:text-rose-200',
        'warning' => 'border-amber-300 bg-amber-50/90 text-amber-900 dark:border-amber-500/50 dark:bg-amber-500/15 dark:text-amber-200',
        'success' => 'border-emerald-300 bg-emerald-50/80 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200',
        default => 'border-ulin-border bg-ulin-cream/70 text-ulin-espresso',
    };
    $attUrl = \App\Services\FileStorageService::reportAttachmentUrl($report);
    $attName = $report->supporting_original_name ?: ($report->supporting_attachment ? basename($report->supporting_attachment) : null);
    $isAttImage = $report->supporting_attachment && preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', (string) $report->supporting_attachment);
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('panel.pelacakan') }}" class="inline-flex items-center gap-1.5 rounded-full border border-ulin-border bg-ulin-card px-4 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Pelacakan
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-sari-audit-fetch="report:{{ $report->report_code }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-ulin-espresso dark:bg-ulin-amber px-4 py-2 text-xs font-semibold text-[#FAF6F0] hover:bg-ulin-amber cursor-pointer">
                <i class="fa-solid fa-magnifying-glass-chart"></i> Pratinjau Audit AI Sari
            </button>
            @if ($isVerified && $report->incident)
                <a href="{{ route('panel.pengajuan') }}" class="inline-flex items-center gap-1.5 rounded-full bg-ulin-amber px-4 py-2 text-xs font-semibold text-white hover:bg-ulin-amber-hover">
                    <i class="fa-solid fa-plus"></i> Ajukan Bantuan pada Insiden Ini
                </a>
            @endif
        </div>
    </div>

    {{-- Top Summary Card --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-4 shadow-2xs">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-sm font-bold text-ulin-amber">{{ $report->report_code }}</span>
                    <span class="rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $repEnum ? $repEnum->badgeClass() : 'bg-ulin-sand text-ulin-espresso' }}">
                        {{ $repEnum ? $repEnum->label() : $report->status }}
                    </span>
                    <span class="rounded-md bg-ulin-sand px-2.5 py-0.5 text-xs font-semibold text-ulin-espresso">{{ $report->incident_type }}</span>
                    @include('panel.partials.consideration-badge', [
                        'needsConsideration' => $report->needs_consideration,
                        'aiReviewStatus' => $report->ai_review_status,
                        'aiReviewNote' => $report->ai_review_note,
                        'workflowStatus' => $report->status,
                        'entityType' => 'report',
                        'entityCode' => $report->report_code,
                    ])
                </div>
                <h2 class="font-editorial text-xl text-ulin-espresso">{{ $report->title }}</h2>
                <p class="text-xs text-ulin-muted">
                    Pelapor: <strong class="text-ulin-espresso">{{ $report->reporter?->name ?? '-' }}</strong>
                    · Lokasi: <strong class="text-ulin-espresso">{{ $report->affected_location }}</strong>
                    · Dikirim: {{ $report->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H.i') }} WIB
                </p>
            </div>
        </div>

        {{-- Status & Responsible Role Reason Box --}}
        <div class="rounded-xl border px-4 py-3 text-xs space-y-1.5 {{ $srTone }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold text-sm">
                    <i class="fa-solid {{ $isRejected ? 'fa-circle-xmark' : ($needsInfo ? 'fa-triangle-exclamation' : ($isVerified ? 'fa-circle-check' : 'fa-hourglass-half')) }} mr-1"></i>
                    {{ $statusReason['headline'] }}
                </span>
                @if (! empty($statusReason['timestamp']))
                    <span class="text-[11px] opacity-80">{{ $statusReason['timestamp'] }}</span>
                @endif
            </div>
            <p class="leading-relaxed">
                <strong>Penanggung Jawab:</strong> {{ $statusReason['actor_name'] }} ({{ $statusReason['actor_role'] }})
            </p>
            <p class="leading-relaxed">
                <strong>Alasan / Penjelasan Status:</strong> {{ $statusReason['reason'] }}
            </p>
        </div>

        {{-- Progress Steps --}}
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 pt-2 border-t border-ulin-border text-xs font-semibold">
            <div class="flex items-center gap-2 rounded-xl border border-emerald-300/70 bg-emerald-50 text-[#067647] dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200 px-3 py-2">
                <span class="w-5 h-5 rounded-full bg-[#067647] text-white flex items-center justify-center text-[10px]"><i class="fa-solid fa-check"></i></span>
                <span>Laporan Dikirim</span>
            </div>
            <div class="flex items-center gap-2 rounded-xl border border-emerald-300/70 bg-emerald-50 text-[#067647] dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200 px-3 py-2">
                <span class="w-5 h-5 rounded-full bg-[#067647] text-white flex items-center justify-center text-[10px]"><i class="fa-solid fa-check"></i></span>
                <span>Audit Awal AI Sari</span>
            </div>
            <div class="flex items-center gap-2 rounded-xl border px-3 py-2 {{ $isRejected ? 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-200' : ($isVerified ? 'border-emerald-300/70 bg-emerald-50 text-[#067647] dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200' : 'border-ulin-amber bg-ulin-amber/10 text-ulin-amber') }}">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] {{ $isRejected ? 'bg-rose-600 text-white' : ($isVerified ? 'bg-[#067647] text-white' : 'bg-ulin-amber text-white') }}">
                    <i class="fa-solid {{ $isRejected ? 'fa-xmark' : ($isVerified ? 'fa-check' : 'fa-clock') }}"></i>
                </span>
                <span>{{ $isRejected ? 'Ditolak Posko' : ($isVerified ? 'Terverifikasi Posko' : 'Verifikasi Posko') }}</span>
            </div>
            <div class="flex items-center gap-2 rounded-xl border px-3 py-2 {{ $isVerified ? 'border-emerald-300/70 bg-emerald-50 text-[#067647] dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200' : 'border-ulin-border bg-ulin-cream/60 text-ulin-muted' }}">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] {{ $isVerified ? 'bg-[#067647] text-white' : 'bg-ulin-sand text-ulin-muted' }}">
                    <i class="fa-solid {{ $isVerified ? 'fa-check' : 'fa-shield-halved' }}"></i>
                </span>
                <span>{{ $isVerified ? ($report->incident?->code ?? 'Insiden Aktif') : 'Penetapan Insiden' }}</span>
            </div>
        </div>
    </div>

    {{-- Detail Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 text-xs">
        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-amber">Informasi Kejadian &amp; Dampak</h3>
            <p class="text-sm text-ulin-espresso leading-relaxed">{{ $report->description }}</p>
            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-ulin-border/70">
                <div>
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Cakupan Dampak</span>
                    <span class="font-semibold text-ulin-espresso">{{ $report->impact_scope ?: 'Wilayah sekitar lokasi laporan' }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Estimasi Terdampak</span>
                    <span class="font-semibold text-ulin-espresso">{{ $report->estimated_affected_count ? $report->estimated_affected_count . ' orang/unit' : 'Belum diperkirakan' }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Saran Keparahan AI Sari</span>
                    <span class="font-semibold text-ulin-espresso">{{ $report->ai_suggested_severity ? \App\Support\UlinPrdService::humanUrgency($report->ai_suggested_severity) : '-' }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Koordinat Lokasi</span>
                    <span class="font-mono text-ulin-espresso">{{ ($report->lat && $report->lng) ? number_format((float) $report->lat, 5) . ', ' . number_format((float) $report->lng, 5) : 'Mengikuti alamat teks' }}</span>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-amber">Lampiran Bukti &amp; Hasil Pemeriksaan AI Sari</h3>
            @if ($attUrl)
                <div class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-ulin-espresso truncate"><i class="fa-solid fa-paperclip mr-1 text-ulin-amber"></i> {{ $attName }}</span>
                        <a href="{{ $attUrl }}" target="_blank" rel="noopener" class="font-semibold text-ulin-amber hover:underline shrink-0">Buka Berkas →</a>
                    </div>
                    @if ($isAttImage)
                        <img src="{{ $attUrl }}" alt="Bukti {{ $report->report_code }}" class="max-h-56 w-full rounded-lg object-contain bg-black/5">
                    @endif
                </div>
            @else
                <p class="text-ulin-muted">Tidak ada lampiran berkas yang diunggah pada laporan ini.</p>
            @endif

            @if ($report->ai_review_note)
                <div class="rounded-xl border border-ulin-border bg-ulin-cream/55 p-3 space-y-1">
                    <p class="font-bold text-ulin-espresso"><i class="fa-solid fa-robot mr-1 text-ulin-amber"></i> Catatan AI Sari</p>
                    <p class="text-ulin-espresso/85 leading-relaxed">{{ $report->ai_review_note }}</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Audit Trail Timeline --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-ulin-amber">
                <i class="fa-solid fa-timeline mr-1"></i> Riwayat Keputusan &amp; Audit Role Penanggung Jawab
            </h3>
            @if (\App\Support\UlinAuthService::canAccess(\App\Support\UlinAuthService::activeUser()['role_key'] ?? 'pemohon', 'audit'))
                <a href="{{ route('panel.audit-trail', ['q' => $report->report_code]) }}" class="font-semibold text-ulin-amber hover:underline">
                    Lihat di Audit Trail Sistem →
                </a>
            @endif
        </div>

        <div class="space-y-3" data-ulin-list="report-audit-logs" data-per-page="4">
        @forelse ($auditLogs as $log)
            <div data-ulin-item class="rounded-xl border border-ulin-border bg-ulin-cream/50 p-3.5 space-y-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-ulin-espresso">{{ \App\Support\UlinPrdService::sanitizeInformativeText((string) $log->activity) }}</span>
                    <span class="text-[11px] text-ulin-muted tabular-nums">
                        {{ ($log->occurred_at ?? $log->created_at)?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H.i') }} WIB
                    </span>
                </div>
                <p class="text-ulin-espresso/85">
                    <strong>Oleh:</strong> {{ $log->actor ?: 'Sistem' }} ({{ $log->actor_role ?: 'Operasional' }})
                </p>
                <p class="text-ulin-muted">{{ \App\Support\UlinPrdService::sanitizeInformativeText((string) $log->note) }}</p>
                @if ($log->reason)
                    <p class="rounded-lg bg-ulin-sand/70 px-2.5 py-1.5 text-ulin-espresso">
                        <strong>Alasan / Catatan Role:</strong> {{ \App\Support\UlinPrdService::sanitizeInformativeText((string) $log->reason) }}
                    </p>
                @endif
            </div>
        @empty
            <p class="text-ulin-muted">Belum ada catatan log tambahan untuk laporan ini.</p>
        @endforelse
        </div>
    </div>
</div>
@endsection
