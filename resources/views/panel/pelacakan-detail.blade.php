@extends('layouts.panel')

@section('title', "Detail {$ticket->ticket_code} · ULin")
@section('header_kicker', 'DETAIL PERMOHONAN LAYANAN')
@section('header_title', "{$ticket->ticket_code} — {$ticket->title}")
@section('header_subtitle', ($ticket->incident?->title ?? ($ticket->incidentReport ? "Laporan {$ticket->incidentReport->report_code}" : 'Permohonan Layanan')) . ' · ' . ($ticket->serviceCategory?->name ?? 'Layanan'))

@section('content')
@php
    $isVerified = $ticket->incident !== null && ($ticket->incidentReport === null || in_array($ticket->incidentReport->status, ['VERIFIED', 'LINKED'], true));
    $hasApproved = in_array($ticket->status, ['QUEUED', 'IN_PROGRESS', 'VERIFICATION', 'CLOSED'], true);
    $hasAssigned = $ticket->assigned_executor_id !== null || in_array($ticket->status, ['IN_PROGRESS', 'VERIFICATION', 'CLOSED'], true);
    $hasWorked = in_array($ticket->status, ['IN_PROGRESS', 'VERIFICATION', 'CLOSED'], true);
    $hasResolved = in_array($ticket->status, ['VERIFICATION', 'CLOSED'], true);
    $isClosed = $ticket->status === 'CLOSED';
    $isRejected = in_array($ticket->status, ['REJECTED', 'CANCELLED'], true);

    $trackerSteps = [
        ['label' => 'Diajukan', 'done' => true, 'active' => $ticket->status === 'OPEN' && ! $isVerified],
        ['label' => 'Diverifikasi', 'done' => $isVerified && $ticket->status !== 'OPEN', 'active' => $ticket->status === 'OPEN' && $isVerified],
        ['label' => 'Disetujui', 'done' => $hasApproved, 'active' => $ticket->status === 'IN_APPROVAL'],
        ['label' => 'Ditugaskan', 'done' => $hasAssigned && $ticket->status !== 'QUEUED', 'active' => $ticket->status === 'QUEUED'],
        ['label' => 'Dikerjakan', 'done' => $hasResolved, 'active' => $ticket->status === 'IN_PROGRESS'],
        ['label' => 'Konfirmasi', 'done' => $isClosed, 'active' => $ticket->status === 'VERIFICATION'],
        ['label' => 'Selesai', 'done' => $isClosed, 'active' => false],
    ];

    $waitingText = match ($ticket->status) {
        'OPEN' => $ticket->incidentReport && $ticket->incidentReport->status === 'PENDING_VERIFICATION'
            ? 'Menunggu verifikasi kejadian oleh Operator Posko'
            : 'Menunggu triase Operator Posko',
        'IN_APPROVAL' => $ticket->needs_revision
            ? 'Menunggu perbaikan dari Pemohon'
            : ($ticket->approval_step === 2 ? 'Menunggu keputusan Pimpinan (Tahap 2)' : 'Menunggu persetujuan Kepala Unit (Tahap 1)'),
        'QUEUED' => 'Menunggu penugasan atau klaim oleh Petugas Lapangan',
        'IN_PROGRESS' => 'Sedang dikerjakan oleh Petugas Lapangan',
        'VERIFICATION' => 'Menunggu konfirmasi hasil oleh Pemohon',
        'CLOSED' => $ticket->confirmation_type === 'AUTO_CLOSED' ? 'Ditutup otomatis oleh sistem (48 jam)' : 'Dikonfirmasi selesai oleh Pemohon',
        'REJECTED' => 'Permohonan ditolak',
        default => '-',
    };
@endphp

<div class="space-y-5">
    {{-- Top Summary Header Card --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-card p-5 space-y-4 shadow-2xs">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-sm font-bold text-ulin-amber">{{ $ticket->ticket_code }}</span>
                    <span class="rounded-md px-2.5 py-0.5 text-xs font-bold {{ \App\Support\UlinPrdService::urgencyBadgeClass($ticket->urgency_level) }}">
                        {{ \App\Support\UlinPrdService::humanUrgency($ticket->urgency_level) }}
                    </span>
                    <span class="rounded-md px-2.5 py-0.5 text-xs font-semibold {{ \App\Support\UlinPrdService::statusBadgeClass($ticket->status, (bool) $ticket->needs_revision) }}">
                        {{ \App\Support\UlinPrdService::humanStatus($ticket->status, (int) $ticket->approval_step, (bool) $ticket->needs_revision, $ticket->sub_status) }}
                    </span>
                    @if ($ticket->is_escalated)
                        <span class="rounded-md bg-[#B42318] px-2.5 py-0.5 text-xs font-bold text-white">Eskalasi Darurat</span>
                    @endif
                    @include('panel.partials.consideration-badge', [
                        'needsConsideration' => $ticket->needs_consideration,
                        'aiReviewStatus' => $ticket->ai_review_status,
                        'aiReviewNote' => $ticket->ai_review_note,
                        'workflowStatus' => $ticket->status,
                        'entityType' => 'ticket',
                        'entityCode' => $ticket->ticket_code,
                    ])
                </div>
                <p class="text-xs text-ulin-muted">
                    Insiden: <strong class="text-ulin-espresso">{{ $ticket->incident?->title ?? ($ticket->incidentReport ? "Laporan {$ticket->incidentReport->report_code} ({$ticket->incidentReport->status})" : '-') }}</strong>
                    · Diperbarui: {{ $ticket->updated_at?->diffForHumans() }}
                </p>
                @if ($ticket->ai_review_note || $ticket->ai_suggested_urgency)
                    <div class="mt-2 rounded-xl border {{ $ticket->needs_consideration ? 'border-orange-300/80 bg-orange-50/80 text-orange-900 dark:border-orange-500/40 dark:bg-orange-500/15 dark:text-orange-200' : 'border-emerald-300/70 bg-emerald-50/70 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200' }} px-3 py-2.5 text-xs space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold"><i class="fa-solid fa-robot mr-1"></i> Pemeriksaan AI Sari</span>
                            <button type="button" data-sari-audit-fetch="ticket:{{ $ticket->ticket_code }}"
                                    class="inline-flex items-center gap-1 rounded-lg bg-ulin-espresso dark:bg-ulin-amber px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] hover:bg-ulin-amber cursor-pointer">
                                <i class="fa-solid fa-magnifying-glass-chart"></i> Pratinjau Audit Sari
                            </button>
                        </div>
                        <p class="leading-relaxed">{{ $ticket->ai_review_note ?: 'Pemeriksaan awal AI Sari tersedia untuk ditinjau.' }}</p>
                    </div>
                @endif
                @if (! empty($statusReason))
                    @php
                        $srTone = match ($statusReason['tone'] ?? 'info') {
                            'danger' => 'border-rose-300 bg-rose-50/90 text-rose-900 dark:border-rose-500/50 dark:bg-rose-500/15 dark:text-rose-200',
                            'warning' => 'border-amber-300 bg-amber-50/90 text-amber-900 dark:border-amber-500/50 dark:bg-amber-500/15 dark:text-amber-200',
                            'success' => 'border-emerald-300 bg-emerald-50/80 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200',
                            default => 'border-ulin-border bg-ulin-cream/70 text-ulin-espresso',
                        };
                    @endphp
                    <div class="mt-2 rounded-xl border px-3.5 py-2.5 text-xs space-y-1 {{ $srTone }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold">
                                <i class="fa-solid {{ ($statusReason['tone'] ?? '') === 'danger' ? 'fa-circle-xmark' : (($statusReason['tone'] ?? '') === 'warning' ? 'fa-triangle-exclamation' : 'fa-circle-check') }} mr-1"></i>
                                {{ $statusReason['headline'] }}
                            </span>
                            @if (! empty($statusReason['timestamp']))
                                <span class="text-[11px] opacity-80">{{ $statusReason['timestamp'] }}</span>
                            @endif
                        </div>
                        <p class="leading-relaxed">
                            <strong>Penanggung Jawab:</strong> {{ $statusReason['actor_name'] }} ({{ $statusReason['actor_role'] }}) — {{ $statusReason['reason'] }}
                        </p>
                    </div>
                @endif
            </div>

            <div class="text-left sm:text-right text-xs">
                <p class="text-[10px] font-bold uppercase tracking-wider text-ulin-muted">Sisa Waktu Target Layanan</p>
                <p class="mt-0.5 text-sm font-bold tabular-nums {{ $sla['breached'] ? 'text-[#B42318]' : ($sla['warning'] ? 'text-[#B54708]' : 'text-[#067647]') }}">
                    {{ $sla['label'] }}
                </p>
                <p class="text-[11px] text-ulin-muted">Tenggat: {{ $sla['due_formatted'] ?? '-' }}</p>
            </div>
        </div>

        {{-- 7-Stage Visual Progress Tracker --}}
        @if (! $isRejected)
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7 pt-2 border-t border-ulin-border">
                @foreach ($trackerSteps as $idx => $st)
                    <div class="flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold {{ $st['active'] ? 'border-ulin-amber bg-ulin-amber/10 text-ulin-amber' : ($st['done'] ? 'border-emerald-300/70 bg-emerald-50 text-[#067647] dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200' : 'border-ulin-border bg-ulin-cream/60 text-ulin-muted') }}">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 {{ $st['active'] ? 'bg-ulin-amber text-white' : ($st['done'] ? 'bg-[#067647] text-white' : 'bg-ulin-sand text-ulin-muted') }}">
                            @if ($st['done']) <i class="fa-solid fa-check"></i> @else {{ $idx + 1 }} @endif
                        </span>
                        <span class="truncate">{{ $st['label'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Audit Insiden / Verifikasi Kejadian untuk Petugas & Pemohon --}}
        @php
            $incStatusRaw = $ticket->incident?->status ?? ($ticket->incidentReport?->status ?? null);
            $incReport = $ticket->incidentReport ?? $ticket->incident?->reports?->first();
            $incSourceText = $incReport
                ? 'Dilaporkan Pemohon: ' . ($incReport->reporter?->name ?? 'Pemohon') . ' (' . $incReport->report_code . ')'
                : 'Ditetapkan Posko: ' . ($ticket->incident?->creator?->name ?? 'Operator Posko');
        @endphp
        <div class="rounded-xl border border-ulin-border bg-ulin-cream/55 p-4 space-y-2 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-bold uppercase tracking-wider text-ulin-amber text-[11px]">
                    <i class="fa-solid fa-clipboard-check mr-1"></i> Audit Insiden &amp; Verifikasi Kejadian
                </p>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="rounded-md bg-ulin-sand px-2.5 py-0.5 font-mono text-[11px] font-bold text-ulin-espresso">
                        {{ $ticket->incident?->code ?? ($ticket->incidentReport?->report_code ?? '-') }}
                    </span>
                    @if ($incStatusRaw)
                        <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ \App\Support\UlinPrdService::incidentStatusBadgeClass($incStatusRaw) }}">
                            {{ \App\Support\UlinPrdService::incidentStatusLabel($incStatusRaw) }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-1">
                <div>
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Kejadian / Insiden</span>
                    <span class="font-semibold text-ulin-espresso">{{ $ticket->incident?->title ?? ($ticket->incidentReport?->title ?? '-') }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Sumber Insiden</span>
                    <span class="font-semibold text-ulin-espresso">{{ $incSourceText }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Verifikator / Penanggung Jawab</span>
                    <span class="font-semibold text-ulin-espresso">{{ $ticket->incidentReport?->verifier?->name ?? ($ticket->incident?->pic?->name ?? 'Operator Posko') }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase text-ulin-muted block">Wilayah &amp; Catatan Audit</span>
                    <span class="text-ulin-espresso">{{ $ticket->incident?->affected_area ?? ($ticket->incidentReport?->affected_location ?? '-') }} — {{ $ticket->incidentReport?->verification_notes ?? ($ticket->incident?->description ?? '-') }}</span>
                </div>
            </div>
        </div>

        {{-- Key Operational Context --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-ulin-border text-xs">
            <div>
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Penanggung Jawab Saat Ini</p>
                <p class="mt-0.5 font-semibold text-ulin-espresso">
                    {{ $ticket->assignedExecutor?->name ? "{$ticket->assignedExecutor->name} · " : '' }}{{ $ticket->assignedUnit?->name ?? 'Operator Posko' }}
                </p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Status Tahap Saat Ini</p>
                <p class="mt-0.5 font-semibold text-ulin-espresso">{{ $waitingText }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-ulin-muted">Aksi yang Diperlukan</p>
                <p class="mt-0.5 font-semibold text-ulin-amber">
                    @if ($ticket->needs_revision && (int) $ticket->requester_id === (int) $user['id'])
                        <a href="{{ route('panel.pengajuan', ['edit' => $ticket->ticket_code]) }}" class="underline">Perbaiki &amp; Kirim Ulang Permohonan →</a>
                    @elseif ($ticket->status === 'VERIFICATION' && (int) $ticket->requester_id === (int) $user['id'])
                        Konfirmasi Selesai atau Ajukan Perbaikan di bawah
                    @else
                        Pantau progres atau tambahkan pesan komunikasi
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- 5 Detail Tabs --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-card shadow-2xs overflow-hidden">
        <div class="flex flex-wrap border-b border-ulin-border bg-ulin-cream/60 px-4 text-xs font-semibold">
            @foreach ([
                'ringkasan' => ['icon' => 'fa-file-lines', 'label' => 'Ringkasan'],
                'riwayat' => ['icon' => 'fa-timeline', 'label' => 'Riwayat Proses (' . $ticket->logs->count() . ')'],
                'persetujuan' => ['icon' => 'fa-stamp', 'label' => 'Persetujuan (' . $ticket->approvals->count() . ')'],
                'bukti' => ['icon' => 'fa-paperclip', 'label' => 'Lampiran & Bukti (' . $ticket->evidences->count() . ')'],
                'komunikasi' => ['icon' => 'fa-comments', 'label' => 'Komunikasi'],
            ] as $tabKey => $tabMeta)
                <button type="button"
                        data-detail-tab="{{ $tabKey }}"
                        class="detail-tab-btn inline-flex items-center gap-1.5 border-b-2 px-4 py-3 cursor-pointer {{ $tabKey === 'ringkasan' ? 'border-ulin-amber text-ulin-amber' : 'border-transparent text-ulin-muted hover:text-ulin-espresso' }}">
                    <i class="fa-solid {{ $tabMeta['icon'] }}"></i>
                    <span>{{ $tabMeta['label'] }}</span>
                </button>
            @endforeach
        </div>

        <div class="p-5 text-xs space-y-5">
            {{-- Tab 1: Ringkasan --}}
            <div data-detail-pane="ringkasan" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-xl border border-ulin-border bg-ulin-cream/50 p-4 space-y-2">
                        <p class="text-[10px] font-bold uppercase text-ulin-muted">Deskripsi Kebutuhan</p>
                        <p class="text-sm text-ulin-espresso leading-relaxed">{{ $ticket->description }}</p>
                        @if ($ticket->reason)
                            <p class="text-ulin-muted pt-1"><strong>Alasan:</strong> {{ $ticket->reason }}</p>
                        @endif
                        @if ($ticket->quantity)
                            <p class="text-ulin-muted"><strong>Jumlah:</strong> {{ $ticket->quantity }} {{ $ticket->unit_measure }}</p>
                        @endif
                    </div>

                    <div class="rounded-xl border border-ulin-border bg-ulin-cream/50 p-4 space-y-2">
                        <p class="text-[10px] font-bold uppercase text-ulin-muted">Informasi Pemohon &amp; Lokasi</p>
                        <p><strong>Pemohon:</strong> {{ $ticket->requester?->name ?? '-' }} ({{ $ticket->requester?->unit ?? '-' }})</p>
                        <p><strong>Lokasi:</strong> {{ $ticket->location }}</p>
                        @if ($ticket->lat && $ticket->lng)
                            <p class="font-mono text-[11px] text-ulin-muted">Koordinat: {{ number_format((float) $ticket->lat, 6) }}, {{ number_format((float) $ticket->lng, 6) }}</p>
                        @endif
                        @if (! empty($ticket->dynamic_fields))
                            <div class="pt-2 border-t border-ulin-border/70 space-y-1">
                                <p class="text-[10px] font-bold uppercase text-ulin-amber">Detail Khusus Kategori</p>
                                @foreach ($ticket->dynamic_fields as $k => $v)
                                    @if ($v)
                                        <p><span class="text-ulin-muted">{{ ucwords(str_replace('_', ' ', $k)) }}:</span> {{ $v }}</p>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                @if ($ticket->needs_revision && (int) $ticket->requester_id === (int) $user['id'])
                    <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                        <p class="font-bold">Revisi / Kelengkapan Diminta (Tahap L{{ $ticket->approval_step }}): {{ $ticket->revision_note }}</p>
                        <a href="{{ route('panel.pengajuan', ['edit' => $ticket->ticket_code]) }}" class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-ulin-amber px-3.5 py-2 font-semibold text-white">
                            <i class="fa-solid fa-pen-to-square"></i> Perbaiki &amp; Kirim Ulang
                        </a>
                    </div>
                @endif

                @if ($ticket->status === 'VERIFICATION' && ((int) $ticket->requester_id === (int) $user['id'] || in_array(\App\Support\UlinAuthService::canonicalRole($user['role_key']), ['approver_l2', 'super_admin'], true)))
                    <div class="rounded-xl border border-emerald-300/70 bg-emerald-50/50 dark:bg-emerald-500/10 p-4 space-y-3">
                        <p class="font-bold text-[#067647]">Verifikasi Akhir oleh Pemohon</p>
                        <p class="text-ulin-muted">Petugas telah mengunggah bukti pelaksanaan. Pastikan hasil sesuai kebutuhan Anda sebelum mengonfirmasi selesai.</p>
                        <form method="POST" action="{{ route('panel.pelacakan.confirm', $ticket->ticket_code) }}" class="space-y-3">
                            @csrf
                            <label for="confirm-reopen-note" class="sr-only">Catatan Konfirmasi atau Alasan Sanggahan</label>
                            <textarea id="confirm-reopen-note" name="note" rows="2" data-field-label="Alasan Sanggahan" placeholder="Catatan konfirmasi atau alasan wajib jika hasil belum sesuai..."
                                      class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2 text-xs text-ulin-espresso"></textarea>
                            <div class="flex flex-col gap-2.5 sm:flex-row">
                                <button type="submit" name="action" value="CONFIRM_CLOSE"
                                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-[#067647] px-4 py-2.5 min-h-[44px] text-xs font-semibold text-white hover:opacity-90 cursor-pointer">
                                    <i class="fa-solid fa-circle-check"></i> Konfirmasi Selesai
                                </button>
                                <button type="submit" name="action" value="REQUEST_REOPEN"
                                        data-requires-field="note"
                                        data-requires-message="Alasan wajib diisi sebelum mengembalikan hasil pelaksanaan ke petugas."
                                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-[#B42318] px-4 py-2.5 min-h-[44px] text-xs font-semibold text-white hover:opacity-90 cursor-pointer">
                                    <i class="fa-solid fa-rotate-left"></i> Belum Sesuai
                                </button>
                            </div>
                        </form>
                    </div>
                @elseif ($ticket->status === 'CLOSED')
                    <details class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-4">
                        <summary class="cursor-pointer font-semibold text-ulin-espresso">Butuh Pembukaan Kembali Tiket? (Memerlukan Alasan)</summary>
                        <form method="POST" action="{{ route('panel.pelacakan.confirm', $ticket->ticket_code) }}" class="mt-3 space-y-2.5">
                            @csrf
                            <input type="hidden" name="action" value="REOPEN_CLOSED">
                            <textarea name="note" rows="2" required placeholder="Alasan wajib pembukaan kembali tiket..." class="w-full rounded-lg border border-ulin-border bg-ulin-card px-3 py-2 text-xs"></textarea>
                            <button type="submit" class="rounded-lg bg-[#B54708] px-4 py-2 text-xs font-semibold text-white cursor-pointer">Ajukan Pembukaan Kembali</button>
                        </form>
                    </details>
                @endif
            </div>

            {{-- Tab 2: Riwayat Proses --}}
            <div data-detail-pane="riwayat" class="hidden space-y-3">
                <div class="space-y-3" data-ulin-list="detail-logs" data-per-page="4">
                @foreach ($ticket->logs as $log)
                    <div data-ulin-item class="border-l-2 border-ulin-border pl-3.5">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-bold text-ulin-espresso">{{ \App\Support\UlinPrdService::humanAction($log->action) }}</span>
                            <span class="tabular-nums text-ulin-muted">{{ $log->created_at?->format('d M Y H:i') }}</span>
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                            <span class="rounded-md bg-orange-100 px-2 py-0.5 text-orange-700">{{ $log->from_status ? \App\Support\UlinPrdService::statusLabel($log->from_status) : 'Baru' }}</span>
                            <i class="fa-solid fa-arrow-right text-[10px] text-ulin-muted"></i>
                            <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-emerald-700">{{ \App\Support\UlinPrdService::statusLabel($log->to_status) }}</span>
                        </div>
                        <p class="mt-1 text-ulin-espresso">{{ $log->note }}</p>
                        <p class="text-[10px] text-ulin-muted">Oleh: {{ $log->actor?->name ?? 'Sistem' }} ({{ $log->actor_role ?: 'Sistem' }})</p>
                    </div>
                @endforeach
                </div>
            </div>

            {{-- Tab 3: Persetujuan --}}
            <div data-detail-pane="persetujuan" class="hidden space-y-2.5">
                <div class="space-y-2.5" data-ulin-list="detail-approvals" data-per-page="4">
                @forelse ($ticket->approvals as $ap)
                    <div data-ulin-item class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3.5 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-ulin-espresso">Tahap {{ $ap->level }} (Putaran {{ $ap->round ?? 1 }}) — {{ $ap->decision }}</p>
                            <p class="text-ulin-muted">{{ $ap->note ?: 'Menunggu keputusan' }}</p>
                            <p class="text-[10px] text-ulin-muted">Penyetuju: {{ $ap->approver?->name ?? 'Menunggu' }} · {{ $ap->decided_at?->format('d M Y H:i') ?? '-' }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-ulin-muted">Belum ada catatan persetujuan pada tiket ini.</p>
                @endforelse
                </div>
            </div>

            {{-- Tab 4: Lampiran & Bukti --}}
            <div data-detail-pane="bukti" class="hidden space-y-3">
                @if ($ticket->supporting_attachment)
                    @php
                        $attUrl = \App\Services\FileStorageService::attachmentUrl($ticket);
                        $attName = $ticket->supporting_original_name ?: basename($ticket->supporting_attachment);
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-ulin-border bg-ulin-cream/80 px-4 py-3">
                        <div>
                            <p class="font-bold text-ulin-espresso">Lampiran Pendukung Pemohon</p>
                            <p class="text-ulin-muted">{{ $attName }}</p>
                        </div>
                        <button type="button" onclick="window.openUlinDocPreview('{{ $attUrl }}', @js($attName))"
                                class="rounded-lg bg-ulin-amber px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                            <i class="fa-solid fa-eye mr-1"></i> Pratinjau Dokumen
                        </button>
                    </div>
                @endif

                <div class="space-y-3" data-ulin-list="detail-evidences" data-per-page="4">
                @forelse ($ticket->evidences as $ev)
                    @php
                        $evUrl = \App\Services\FileStorageService::evidenceUrl($ev, $ticket);
                        $evName = $ev->original_name ?: basename($ev->file_path);
                    @endphp
                    <div data-ulin-item class="flex flex-col gap-2 rounded-xl border border-ulin-border bg-ulin-cream/80 p-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-1">
                            <p class="font-bold text-ulin-espresso">Bukti v{{ $ev->version ?? 1 }} · {{ $evName }}</p>
                            <p class="text-ulin-muted">{{ $ev->notes }}</p>
                            <p class="text-[11px] text-ulin-muted">{{ $ev->uploader?->name ?? 'Petugas' }} · {{ $ev->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <button type="button" onclick="window.openUlinDocPreview('{{ $evUrl }}', @js($evName))"
                                class="shrink-0 rounded-lg bg-ulin-amber px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                            <i class="fa-solid fa-eye mr-1"></i> Pratinjau Dokumen
                        </button>
                    </div>
                @empty
                    <p class="text-ulin-muted">Belum ada bukti penyelesaian yang diunggah.</p>
                @endforelse
                </div>
            </div>

            {{-- Tab 5: Komunikasi --}}
            <div data-detail-pane="komunikasi" class="hidden space-y-4">
                <form method="POST" action="{{ route('panel.pelacakan.comment', $ticket->ticket_code) }}" class="space-y-2.5">
                    @csrf
                    <label class="block font-semibold text-ulin-espresso">Kirim Catatan / Klarifikasi</label>
                    <textarea name="message" rows="2" required placeholder="Tuliskan pesan atau klarifikasi terkait permohonan ini..." class="w-full rounded-xl border border-ulin-border bg-ulin-cream px-3 py-2 text-xs"></textarea>
                    <button type="submit" class="rounded-lg bg-ulin-amber px-4 py-2 text-xs font-semibold text-white cursor-pointer">Kirim Pesan</button>
                </form>

                <div class="space-y-2.5 pt-2 border-t border-ulin-border" data-ulin-list="detail-comms" data-per-page="4">
                    @forelse ($ticket->logs->where('action', 'COMMUNICATION') as $comm)
                        <div data-ulin-item class="rounded-xl border border-ulin-border bg-ulin-cream/60 p-3">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold">{{ $comm->actor?->name ?? 'Pengguna' }} ({{ $comm->actor_role }})</span>
                                <span class="text-ulin-muted">{{ $comm->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            <p class="mt-1 text-ulin-espresso">{{ $comm->note }}</p>
                        </div>
                    @empty
                        <p class="text-ulin-muted">Belum ada catatan komunikasi pada tiket ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabBtns = document.querySelectorAll('.detail-tab-btn');
    const tabPanes = document.querySelectorAll('[data-detail-pane]');
    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-detail-tab');
            tabBtns.forEach((b) => {
                const active = b.getAttribute('data-detail-tab') === target;
                b.classList.toggle('border-ulin-amber', active);
                b.classList.toggle('text-ulin-amber', active);
                b.classList.toggle('border-transparent', !active);
                b.classList.toggle('text-ulin-muted', !active);
            });
            tabPanes.forEach((p) => {
                const isShow = p.getAttribute('data-detail-pane') === target;
                p.classList.toggle('hidden', !isShow);
                if (isShow) {
                    p.querySelectorAll('[data-ulin-list]').forEach((listEl) => {
                        listEl.dispatchEvent(new CustomEvent('ulin:list-refresh', { detail: { keepPage: true } }));
                    });
                }
            });
        });
    });
});
</script>
@endpush
@endsection
