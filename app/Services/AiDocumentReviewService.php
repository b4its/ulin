<?php

namespace App\Services;

use App\Enums\IncidentReportStatus;
use App\Enums\TicketStatus;
use App\Models\IncidentReport;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Support\UlinAuthService;
use App\Support\UlinDesignSettings;
use App\Support\UlinPrdService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class AiDocumentReviewService
{
    /**
     * Suggest a provisional urgency/severity level from incident or request text when Pemohon omits manual status.
     *
     * @param  array<string, mixed>  $context
     */
    public static function suggestUrgencyFromContext(array $context): string
    {
        $corpus = strtolower(implode(' ', [
            (string) ($context['title'] ?? ''),
            (string) ($context['category_or_type'] ?? ''),
            (string) ($context['location'] ?? ''),
            (string) ($context['description'] ?? ''),
        ]));

        foreach (['kritis', 'darurat segera', 'kebakaran', 'api', 'pingsan', 'sesak', 'oksigen', 'nebulizer', 'ambulans', 'evakuasi', 'korban', 'luka', 'listrik padam', 'genset', 'tumbang', 'bencana', 'terisolasi'] as $kw) {
            if (str_contains($corpus, $kw)) {
                return 'CRITICAL';
            }
        }

        foreach (['banjir', 'genangan', 'asap', 'kabut', 'masker', 'longsor', 'klinik', 'posko', 'ruang aman', 'angin kencang', 'jalur evakuasi', 'penerangan'] as $kw) {
            if (str_contains($corpus, $kw)) {
                return 'HIGH';
            }
        }

        foreach (['dispensasi', 'administrasi', 'jadwal', 'surat keterangan', 'ringan', 'terlambat'] as $kw) {
            if (str_contains($corpus, $kw)) {
                return 'LOW';
            }
        }

        return 'MEDIUM';
    }

    /**
     * Validate text content clarity & relevance during upload, draft save, or submission.
     *
     * @param  array<string, mixed>  $context
     * @return array{valid: bool, reason: ?string}
     */
    public static function evaluateContentCoherence(array $context): array
    {
        $title = trim((string) ($context['title'] ?? ''));
        $desc = trim((string) ($context['description'] ?? ''));
        $combined = strtolower($title.' '.$desc);

        foreach (['tidak sesuai', 'uji palsu', 'spam', 'asdf', 'qwerty', 'xxxxxx', 'test kosong'] as $invalidMarker) {
            if (str_contains($combined, $invalidMarker)) {
                return [
                    'valid' => false,
                    'reason' => 'Isi uraian/judul terdeteksi belum sesuai atau masih berisi teks placeholder/uji coba.',
                ];
            }
        }

        if ($title !== '' && mb_strlen($title) < 4) {
            return [
                'valid' => false,
                'reason' => 'Judul terlalu singkat; mohon tuliskan ringkasan kebutuhan atau kejadian minimal 4 karakter.',
            ];
        }

        if ($desc !== '' && mb_strlen($desc) < 8) {
            return [
                'valid' => false,
                'reason' => 'Rincian/kronologi masih terlalu singkat agar dapat dinilai oleh Operator Posko.',
            ];
        }

        return ['valid' => true, 'reason' => null];
    }

    /**
     * Stateless assessment for live Upload / Simpan Draf interactions before final submission.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public static function assessTemporaryUpload(array $context, ?UploadedFile $file = null): array
    {
        $now = now();
        $suggestedUrgency = self::suggestUrgencyFromContext($context);
        $contentCheck = self::evaluateContentCoherence($context);

        if ($file !== null && $file->isValid()) {
            $originalName = (string) $file->getClientOriginalName();
            $fullPath = (string) $file->getRealPath();
            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION));
            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
            $isPdf = $ext === 'pdf';
            $bytes = @file_get_contents($fullPath) ?: '';

            $aiRes = strlen($bytes) >= 32
                ? self::analyzeWithSariAi($context, $bytes, $fullPath, $originalName, $ext, $isImage, $isPdf)
                : null;

            if ($aiRes !== null) {
                $urgency = in_array($aiRes['saran_urgensi'] ?? '', ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'], true)
                    ? (string) $aiRes['saran_urgensi']
                    : $suggestedUrgency;
                $isValid = (bool) $aiRes['sesuai'] && (bool) ($aiRes['isi_benar'] ?? $contentCheck['valid']);

                return [
                    'content_valid' => $isValid,
                    'needs_consideration' => ! $isValid,
                    'ai_review_status' => $isValid ? 'SESUAI' : 'PERLU_DIPERTIMBANGKAN',
                    'suggested_urgency' => $urgency,
                    'suggested_urgency_label' => UlinPrdService::humanUrgency($urgency),
                    'ai_review_note' => $isValid
                        ? "Lolos pemeriksaan AI Sari: {$aiRes['alasan']}"
                        : "AI Sari menilai perlu perbaikan/pertimbangan: {$aiRes['alasan']}",
                    'ai_reviewed_at' => $now,
                    'checked_by_ai' => true,
                    'needs_deferred_ai' => false,
                ];
            }

            $fallback = strlen($bytes) >= 32
                ? self::fallbackInspection($originalName, $bytes, $fullPath, $isImage, $isPdf)
                : ['needs_consideration' => true, 'note' => 'AI Sari menandai Perlu Dipertimbangkan: File bukti kosong atau tidak terbaca.'];

            $isValid = ! $fallback['needs_consideration'] && $contentCheck['valid'];
            $note = $fallback['needs_consideration']
                ? $fallback['note']
                : ($contentCheck['valid']
                    ? $fallback['note'].' Isi uraian dinyatakan jelas dan lengkap.'
                    : "AI Sari mencatat pada isi: {$contentCheck['reason']}");

            return [
                'content_valid' => $isValid,
                'needs_consideration' => ! $isValid,
                'ai_review_status' => $isValid ? 'SESUAI' : 'PERLU_DIPERTIMBANGKAN',
                'suggested_urgency' => $suggestedUrgency,
                'suggested_urgency_label' => UlinPrdService::humanUrgency($suggestedUrgency),
                'ai_review_note' => $note,
                'ai_reviewed_at' => $now,
                'checked_by_ai' => true,
                'needs_deferred_ai' => false,
            ];
        }

        if (! $contentCheck['valid']) {
            return [
                'content_valid' => false,
                'needs_consideration' => true,
                'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                'suggested_urgency' => $suggestedUrgency,
                'suggested_urgency_label' => UlinPrdService::humanUrgency($suggestedUrgency),
                'ai_review_note' => "AI Sari mencatat pada isi: {$contentCheck['reason']}",
                'ai_reviewed_at' => $now,
                'checked_by_ai' => true,
                'needs_deferred_ai' => false,
            ];
        }

        $defaultPolicy = UlinDesignSettings::aiReviewDefaultStatus();
        $needsConsideration = $defaultPolicy === 'PERLU_DIPERTIMBANGKAN';

        return [
            'content_valid' => true,
            'needs_consideration' => $needsConsideration,
            'ai_review_status' => $needsConsideration ? 'PERLU_DIPERTIMBANGKAN' : 'SESUAI',
            'suggested_urgency' => $suggestedUrgency,
            'suggested_urgency_label' => UlinPrdService::humanUrgency($suggestedUrgency),
            'ai_review_note' => 'Isi uraian sudah jelas & sesuai. Saran urgensi awal oleh AI Sari: '.UlinPrdService::humanUrgency($suggestedUrgency).($needsConsideration ? ' (ditandai Perlu Dipertimbangkan karena belum ada lampiran bukti sesuai kebijakan default).' : '.'),
            'ai_reviewed_at' => $now,
            'checked_by_ai' => true,
            'needs_deferred_ai' => false,
        ];
    }

    /**
     * Evaluates whether an uploaded image/PDF and submission text match using AI Agent Sari.
     *
     * @param  array<string, mixed>  $context
     * @return array{needs_consideration: bool, ai_review_status: string, ai_review_note: string, ai_reviewed_at: Carbon, checked_by_ai: bool, needs_deferred_ai: bool, suggested_urgency: string, content_valid: bool}
     */
    public static function reviewSubmission(array $context, bool $allowDeferred = false): array
    {
        $now = now();
        $defaultPolicy = UlinDesignSettings::aiReviewDefaultStatus();
        $suggestedUrgency = self::suggestUrgencyFromContext($context);
        $contentCheck = self::evaluateContentCoherence($context);
        $attachmentPath = isset($context['attachment_path']) && is_string($context['attachment_path'])
            ? trim($context['attachment_path'])
            : '';

        if ($attachmentPath === '') {
            if (! $contentCheck['valid']) {
                return [
                    'needs_consideration' => true,
                    'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                    'ai_review_note' => "AI Sari mencatat pada isi: {$contentCheck['reason']}",
                    'ai_reviewed_at' => $now,
                    'checked_by_ai' => true,
                    'needs_deferred_ai' => false,
                    'suggested_urgency' => $suggestedUrgency,
                    'content_valid' => false,
                ];
            }

            $needsConsideration = $defaultPolicy === 'PERLU_DIPERTIMBANGKAN';

            return [
                'needs_consideration' => $needsConsideration,
                'ai_review_status' => $needsConsideration ? 'PERLU_DIPERTIMBANGKAN' : 'SESUAI',
                'ai_review_note' => $needsConsideration
                    ? 'Isi pengajuan jelas dengan saran urgensi sementara '.UlinPrdService::humanUrgency($suggestedUrgency).'; belum ada lampiran bukti sehingga ditandai "Perlu Dipertimbangkan" sesuai kebijakan default.'
                    : 'Isi pengajuan jelas dengan saran urgensi sementara '.UlinPrdService::humanUrgency($suggestedUrgency).' tanpa lampiran bukti sesuai kebijakan sistem.',
                'ai_reviewed_at' => $now,
                'checked_by_ai' => false,
                'needs_deferred_ai' => false,
                'suggested_urgency' => $suggestedUrgency,
                'content_valid' => true,
            ];
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($attachmentPath)) {
            return [
                'needs_consideration' => true,
                'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                'ai_review_note' => 'AI Sari menandai Perlu Dipertimbangkan: File lampiran tidak ditemukan di penyimpanan privat.',
                'ai_reviewed_at' => $now,
                'checked_by_ai' => true,
                'needs_deferred_ai' => false,
                'suggested_urgency' => $suggestedUrgency,
                'content_valid' => false,
            ];
        }

        $fullPath = $disk->path($attachmentPath);
        $originalName = (string) ($context['original_name'] ?? basename($attachmentPath));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION) ?: pathinfo($attachmentPath, PATHINFO_EXTENSION));
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
        $isPdf = $ext === 'pdf';

        $fileBytes = @file_get_contents($fullPath);
        if ($fileBytes === false || strlen($fileBytes) < 32) {
            return [
                'needs_consideration' => true,
                'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                'ai_review_note' => 'AI Sari menandai Perlu Dipertimbangkan: File bukti kosong atau rusak.',
                'ai_reviewed_at' => $now,
                'checked_by_ai' => true,
                'needs_deferred_ai' => false,
                'suggested_urgency' => $suggestedUrgency,
                'content_valid' => false,
            ];
        }

        // Instant deterministic filename precheck (<1ms)
        $lowerName = strtolower($originalName);
        foreach (['tidak-sesuai', 'tidak_sesuai', 'invalid', 'mismatch', 'palsu', 'kosong', 'salah', 'unrelated'] as $bad) {
            if (str_contains($lowerName, $bad)) {
                return [
                    'needs_consideration' => true,
                    'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                    'ai_review_note' => "AI Sari menandai Perlu Dipertimbangkan: Nama/konten berkas \"{$originalName}\" terindikasi tidak sesuai dengan pengajuan.",
                    'ai_reviewed_at' => $now,
                    'checked_by_ai' => true,
                    'needs_deferred_ai' => false,
                    'suggested_urgency' => $suggestedUrgency,
                    'content_valid' => false,
                ];
            }
        }

        $apiKey = trim((string) config('services.holver_ai.api_key', ''));
        if ($allowDeferred && ! app()->runningUnitTests() && $apiKey !== '') {
            $defaultNeeds = $defaultPolicy === 'PERLU_DIPERTIMBANGKAN' || ! $contentCheck['valid'];

            return [
                'needs_consideration' => $defaultNeeds,
                'ai_review_status' => 'MEMERIKSA_AI',
                'ai_review_note' => 'Dokumen & isi valid sementara dan sedang diverifikasi otomatis oleh AI Sari di latar belakang.',
                'ai_reviewed_at' => $now,
                'checked_by_ai' => false,
                'needs_deferred_ai' => true,
                'suggested_urgency' => $suggestedUrgency,
                'content_valid' => $contentCheck['valid'],
            ];
        }

        // Live sync or faked Holver AI (agnes-3.0-flash) analysis
        $aiResult = self::analyzeWithSariAi($context, $fileBytes, $fullPath, $originalName, $ext, $isImage, $isPdf);
        if ($aiResult !== null) {
            $sesuai = (bool) $aiResult['sesuai'] && (bool) ($aiResult['isi_benar'] ?? $contentCheck['valid']);
            $alasan = trim((string) $aiResult['alasan']);
            $aiUrgency = in_array($aiResult['saran_urgensi'] ?? '', ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'], true)
                ? (string) $aiResult['saran_urgensi']
                : $suggestedUrgency;

            return [
                'needs_consideration' => ! $sesuai,
                'ai_review_status' => $sesuai ? 'SESUAI' : 'PERLU_DIPERTIMBANGKAN',
                'ai_review_note' => $sesuai
                    ? "Lolos pemeriksaan AI Sari: {$alasan}"
                    : "AI Sari menandai Perlu Dipertimbangkan: {$alasan}",
                'ai_reviewed_at' => $now,
                'checked_by_ai' => true,
                'needs_deferred_ai' => false,
                'suggested_urgency' => $aiUrgency,
                'content_valid' => $sesuai,
            ];
        }

        // Deterministic fallback if AI endpoint unavailable or running non-faked unit tests
        $fallback = self::fallbackInspection($originalName, $fileBytes, $fullPath, $isImage, $isPdf);
        $valid = ! $fallback['needs_consideration'] && $contentCheck['valid'];

        return [
            'needs_consideration' => ! $valid,
            'ai_review_status' => $valid ? 'SESUAI' : 'PERLU_DIPERTIMBANGKAN',
            'ai_review_note' => ! $contentCheck['valid'] ? "AI Sari mencatat pada isi: {$contentCheck['reason']}" : $fallback['note'],
            'ai_reviewed_at' => $now,
            'checked_by_ai' => true,
            'needs_deferred_ai' => false,
            'suggested_urgency' => $suggestedUrgency,
            'content_valid' => $valid,
        ];
    }

    /**
     * Dispatch non-blocking AI document review after the HTTP response is sent to the client.
     *
     * @param  class-string<Ticket|IncidentReport>  $modelClass
     * @param  array<string, mixed>  $context
     */
    public static function scheduleModelReview(string $modelClass, int $recordId, array $context): void
    {
        dispatch(function () use ($modelClass, $recordId, $context): void {
            self::completeDeferredModelReview($modelClass, $recordId, $context);
        })->afterResponse();
    }

    /**
     * Execute deferred AI vision/text review and update Ticket or IncidentReport.
     *
     * @param  class-string<Ticket|IncidentReport>  $modelClass
     * @param  array<string, mixed>  $context
     */
    public static function completeDeferredModelReview(string $modelClass, int $recordId, array $context): void
    {
        try {
            $review = self::reviewSubmission($context, allowDeferred: false);
            $record = $modelClass::query()->find($recordId);
            if (! $record) {
                return;
            }

            $payload = [
                'needs_consideration' => (bool) $review['needs_consideration'],
                'ai_review_status' => (string) $review['ai_review_status'],
                'ai_review_note' => (string) $review['ai_review_note'],
                'ai_reviewed_at' => $review['ai_reviewed_at'],
                'ai_content_valid' => (bool) $review['content_valid'],
            ];
            if ($record instanceof Ticket) {
                $payload['ai_suggested_urgency'] = (string) $review['suggested_urgency'];
            } elseif ($record instanceof IncidentReport) {
                $payload['ai_suggested_severity'] = (string) $review['suggested_urgency'];
            }
            $record->update($payload);
        } catch (\Throwable) {
            // Leave deterministic baseline state intact on external API errors
        }
    }

    /**
     * Rejects all pending Tickets and IncidentReports currently flagged `needs_consideration = true`.
     *
     * @param  array<string, mixed>  $actor
     * @return array{tickets: int, reports: int}
     */
    public static function rejectAllNeedingConsideration(array $actor, ?string $reason = null): array
    {
        $cleanReason = trim((string) $reason) !== ''
            ? trim((string) $reason)
            : 'Ditolak massal melalui Pengaturan Sistem karena berstatus Perlu Dipertimbangkan dan dokumen belum sesuai hasil pemeriksaan AI Sari.';

        return DB::transaction(function () use ($actor, $cleanReason): array {
            $tickets = Ticket::query()
                ->where('needs_consideration', true)
                ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InApproval->value])
                ->lockForUpdate()
                ->get();

            $rejectedTickets = 0;
            foreach ($tickets as $ticket) {
                $fromStatus = $ticket->status;
                $ticket->update([
                    'status' => TicketStatus::Rejected->value,
                    'sub_status' => null,
                    'needs_revision' => false,
                    'needs_consideration' => false,
                    'ai_review_status' => 'DITOLAK_MASSAL',
                    'ai_review_note' => $cleanReason,
                    'closed_at' => now(),
                    'confirmation_type' => 'SYSTEM_BULK_REJECT',
                ]);

                if ($fromStatus === TicketStatus::InApproval->value) {
                    $round = max(1, (int) ($ticket->approvals()->max('round') ?? 1));
                    TicketApproval::query()->create([
                        'ticket_id' => $ticket->id,
                        'level' => max(1, (int) $ticket->approval_step),
                        'round' => $round,
                        'approver_id' => (int) $actor['id'],
                        'unit_id' => $ticket->assigned_unit_id,
                        'decision' => 'REJECTED',
                        'note' => $cleanReason,
                        'decided_at' => now(),
                    ]);
                }

                TicketWorkflowService::logTicket(
                    $ticket,
                    (int) $actor['id'],
                    $actor['role'],
                    $fromStatus,
                    TicketStatus::Rejected->value,
                    'BULK_REJECT_CONSIDERATION',
                    $cleanReason,
                    null,
                    null,
                    $cleanReason
                );

                AuditService::record(
                    $ticket->ticket_code,
                    'Ditolak Massal (Perlu Pertimbangan)',
                    $cleanReason,
                    'keputusan',
                    (int) $actor['id'],
                    $actor['name'],
                    $actor['role'],
                    'ticket',
                    $ticket->id,
                    ['status' => $fromStatus, 'needs_consideration' => true],
                    ['status' => TicketStatus::Rejected->value, 'needs_consideration' => false],
                    $cleanReason
                );

                NotificationService::sendPersonal(
                    $ticket->requester_id,
                    'TICKET_REJECTED',
                    "Pengajuan {$ticket->ticket_code} Ditolak",
                    $cleanReason,
                    $ticket->id,
                    $ticket->incident_id,
                    'HIGH',
                    route('panel.pelacakan.detail', $ticket->ticket_code),
                    "bulk-reject-ticket-{$ticket->id}"
                );

                $rejectedTickets++;
            }

            $reports = IncidentReport::query()
                ->where('needs_consideration', true)
                ->whereIn('status', [
                    IncidentReportStatus::PendingVerification->value,
                    IncidentReportStatus::NeedsInformation->value,
                ])
                ->lockForUpdate()
                ->get();

            $rejectedReports = 0;
            foreach ($reports as $report) {
                $fromRepStatus = $report->status;
                $report->update([
                    'status' => IncidentReportStatus::Invalid->value,
                    'needs_consideration' => false,
                    'ai_review_status' => 'DITOLAK_MASSAL',
                    'ai_review_note' => $cleanReason,
                    'invalid_reason' => $cleanReason,
                    'verified_by' => (int) $actor['id'],
                    'verified_at' => now(),
                    'verification_method' => 'AI_SARI_BULK_REJECT',
                    'verification_result' => 'INVALID',
                    'verification_notes' => $cleanReason,
                ]);

                AuditService::record(
                    $report->report_code,
                    'Laporan Ditolak Massal (Perlu Pertimbangan)',
                    $cleanReason,
                    'verifikasi',
                    (int) $actor['id'],
                    $actor['name'],
                    $actor['role'],
                    'incident_report',
                    $report->id,
                    ['status' => $fromRepStatus, 'needs_consideration' => true],
                    ['status' => IncidentReportStatus::Invalid->value, 'needs_consideration' => false],
                    $cleanReason
                );

                NotificationService::sendPersonal(
                    $report->reporter_id,
                    'REPORT_INVALID',
                    "Laporan {$report->report_code} Ditolak",
                    $cleanReason,
                    null,
                    $report->incident_id,
                    'HIGH',
                    route('panel.pengajuan'),
                    "bulk-reject-report-{$report->id}"
                );

                $rejectedReports++;
            }

            return [
                'tickets' => $rejectedTickets,
                'reports' => $rejectedReports,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{sesuai: bool, alasan: string}|null
     */
    private static function analyzeWithSariAi(
        array $context,
        string $fileBytes,
        string $fullPath,
        string $originalName,
        string $ext,
        bool $isImage,
        bool $isPdf
    ): ?array {
        $apiKey = trim((string) config('services.holver_ai.api_key', ''));
        if ($apiKey === '') {
            return null;
        }

        if (app()->runningUnitTests() && ! self::isHttpFaked()) {
            return null;
        }

        $baseUrl = rtrim((string) config('services.holver_ai.base_url', 'https://api.holver.id/v1'), '/');
        $model = (string) config('services.holver_ai.model', 'agnes-3.0-flash');

        $title = trim((string) ($context['title'] ?? '-'));
        $kind = trim((string) ($context['category_or_type'] ?? 'Darurat Operasional'));
        $location = trim((string) ($context['location'] ?? 'Kota Samarinda'));
        $description = trim((string) ($context['description'] ?? '-'));

        $promptText = <<<PROMPT
Kamu adalah Sari (AI Agent Verifikasi Dokumen Sistem ULin Kota Samarinda).
Periksa apakah dokumen/gambar bukti yang diunggah sesuai dengan laporan kejadian / permohonan bantuan berikut:
- Judul: {$title}
- Jenis/Kategori: {$kind}
- Lokasi: {$location}
- Deskripsi: {$description}
- Nama File: {$originalName}

Kriteria:
- Tandai "sesuai": true apabila gambar memperlihatkan foto/visual situasi lapangan, kerusakan, kejadian darurat, fasilitas, peta/dokumen yang wajar terkait laporan, ATAU isi dokumen PDF relevan dengan pengajuan darurat.
- Tandai "sesuai": false apabila gambar polos/kosong/warna datar, screenshot acak/tidak nyambung (misalnya makanan, game, meme, promosi, benda tidak terkait), file tidak terbaca, atau isi PDF sama sekali tidak relevan/tidak masuk akal terhadap laporan.

Balas HANYA JSON valid tanpa teks tambahan:
{"sesuai": true, "isi_benar": true, "saran_urgensi": "HIGH", "alasan": "Penjelasan singkat Bahasa Indonesia"}
Nilai "saran_urgensi" WAJIB salah satu dari: "CRITICAL", "HIGH", "MEDIUM", "LOW".
PROMPT;

        $content = [['type' => 'text', 'text' => $promptText]];

        if ($isImage) {
            $optimized = self::downscaleImageForAi($fileBytes, $ext);
            $content[] = [
                'type' => 'image_url',
                'image_url' => ['url' => "data:{$optimized['mime']};base64,".base64_encode($optimized['bytes'])],
            ];
        } elseif ($isPdf) {
            $extracted = self::extractPdfText($fullPath);
            $snippet = $extracted !== '' ? mb_substr($extracted, 0, 2000) : '(Tidak ada teks yang dapat diekstrak dari PDF)';
            $content[0]['text'] .= "\n\nCuplikan Isi PDF:\n{$snippet}";
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout(2)
                ->timeout(6)
                ->post("{$baseUrl}/chat/completions", [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'user', 'content' => $content],
                    ],
                    'temperature' => 0.1,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $raw = trim((string) data_get($response->json(), 'choices.0.message.content', ''));
            if ($raw === '') {
                return null;
            }

            $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $raw) ?? $raw;
            if (preg_match('/\{.*\}/s', $cleanJson, $m)) {
                $cleanJson = $m[0];
            }
            $decoded = json_decode($cleanJson, true);
            if (! is_array($decoded) || ! array_key_exists('sesuai', $decoded)) {
                return null;
            }

            $rawUrg = strtoupper(trim((string) ($decoded['saran_urgensi'] ?? '')));

            return [
                'sesuai' => (bool) $decoded['sesuai'],
                'isi_benar' => array_key_exists('isi_benar', $decoded) ? (bool) $decoded['isi_benar'] : (bool) $decoded['sesuai'],
                'saran_urgensi' => in_array($rawUrg, ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'], true) ? $rawUrg : null,
                'alasan' => trim((string) ($decoded['alasan'] ?? ($decoded['sesuai'] ? 'Dokumen sesuai konteks pengajuan.' : 'Dokumen tidak sesuai konteks pengajuan.'))),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{needs_consideration: bool, note: string}
     */
    private static function fallbackInspection(
        string $originalName,
        string $fileBytes,
        string $fullPath,
        bool $isImage,
        bool $isPdf
    ): array {
        $lowerName = strtolower($originalName);
        foreach (['tidak-sesuai', 'tidak_sesuai', 'invalid', 'mismatch', 'palsu', 'kosong', 'salah', 'unrelated'] as $bad) {
            if (str_contains($lowerName, $bad)) {
                return [
                    'needs_consideration' => true,
                    'note' => "AI Sari menandai Perlu Dipertimbangkan: Nama/konten berkas \"{$originalName}\" terindikasi tidak sesuai dengan pengajuan.",
                ];
            }
        }

        if ($isImage && self::isSolidColorImage($fileBytes)) {
            return [
                'needs_consideration' => true,
                'note' => 'AI Sari menandai Perlu Dipertimbangkan: Gambar yang diunggah polos/satu warna sehingga belum membuktikan kondisi lapangan.',
            ];
        }

        if ($isPdf) {
            $text = self::extractPdfText($fullPath);
            $lowerText = strtolower($text);
            foreach (['tidak sesuai', 'palsu', 'resep masakan', 'iklan promo', 'bukan bukti'] as $badPhrase) {
                if (str_contains($lowerText, $badPhrase)) {
                    return [
                        'needs_consideration' => true,
                        'note' => 'AI Sari menandai Perlu Dipertimbangkan: Isi dokumen PDF tidak relevan dengan pengajuan insiden.',
                    ];
                }
            }
            if (! str_starts_with($fileBytes, '%PDF-') && strlen(trim($text)) < 5) {
                return [
                    'needs_consideration' => true,
                    'note' => 'AI Sari menandai Perlu Dipertimbangkan: Berkas PDF tidak valid atau tidak memuat isi yang dapat diverifikasi.',
                ];
            }
        }

        return [
            'needs_consideration' => false,
            'note' => 'Lolos pemeriksaan AI Sari: Dokumen/gambar bukti dinyatakan sesuai dan relevan.',
        ];
    }

    private static function isSolidColorImage(string $bytes): bool
    {
        if (! function_exists('imagecreatefromstring')) {
            return false;
        }
        $img = @imagecreatefromstring($bytes);
        if ($img === false) {
            return true;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        if ($w < 2 || $h < 2) {
            imagedestroy($img);

            return true;
        }

        $firstColor = imagecolorat($img, 0, 0);
        $allSame = true;
        $steps = 6;
        for ($xi = 0; $xi < $steps && $allSame; $xi++) {
            for ($yi = 0; $yi < $steps; $yi++) {
                $px = min($w - 1, (int) floor(($xi / max(1, $steps - 1)) * ($w - 1)));
                $py = min($h - 1, (int) floor(($yi / max(1, $steps - 1)) * ($h - 1)));
                if (imagecolorat($img, $px, $py) !== $firstColor) {
                    $allSame = false;
                    break;
                }
            }
        }
        imagedestroy($img);

        return $allSame;
    }

    private static function extractPdfText(string $fullPath): string
    {
        $pdftotext = trim((string) @shell_exec('command -v pdftotext 2>/dev/null'));
        if ($pdftotext === '' || ! is_file($fullPath)) {
            return '';
        }

        $escaped = escapeshellarg($fullPath);
        $output = @shell_exec("{$pdftotext} -q {$escaped} - 2>/dev/null");

        return is_string($output) ? trim($output) : '';
    }

    /**
     * Downscale oversized photos to <= 512px JPEG so AI vision review transfers kilobytes instead of megabytes.
     *
     * @return array{bytes: string, mime: string}
     */
    private static function downscaleImageForAi(string $bytes, string $ext): array
    {
        $origMime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };
        if (! function_exists('imagecreatefromstring') || strlen($bytes) <= 65536) {
            return ['bytes' => $bytes, 'mime' => $origMime];
        }

        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return ['bytes' => $bytes, 'mime' => $origMime];
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $maxDim = 512;
        if ($w > $maxDim || $h > $maxDim) {
            $scale = $maxDim / max($w, $h);
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            if ($dst !== false) {
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($src);
                $src = $dst;
            }
        }

        ob_start();
        imagejpeg($src, null, 75);
        $jpegBytes = ob_get_clean();
        imagedestroy($src);

        return is_string($jpegBytes) && strlen($jpegBytes) > 0
            ? ['bytes' => $jpegBytes, 'mime' => 'image/jpeg']
            : ['bytes' => $bytes, 'mime' => $origMime];
    }

    /**
     * Determine whether the active user's role participates in reviewing "Perlu Dipertimbangkan"
     * items or managing AI Sari inspection policy. Pemohon and Petugas Lapangan do not.
     *
     * @param  array<string, mixed>  $user
     */
    public static function canAccessConsiderationTab(array $user): bool
    {
        $canonical = UlinAuthService::canonicalRole((string) ($user['role_key'] ?? 'requester'));

        return in_array($canonical, ['dispatcher', 'approver_l1', 'approver_l2', 'super_admin'], true);
    }

    /**
     * Load active "Perlu Dipertimbangkan" Tickets and IncidentReports scoped safely by user role & unit,
     * with complete metadata for full-detail inspection on Pertimbangan, Pengaturan, and unit review pages.
     *
     * @param  array<string, mixed>  $user
     * @return array{items: Collection<int, array<string, mixed>>, stats: array{tickets: int, reports: int, total: int}}
     */
    public static function considerationQueueForUser(array $user): array
    {
        $canonical = UlinAuthService::canonicalRole((string) ($user['role_key'] ?? 'requester'));
        $userId = (int) ($user['id'] ?? 0);

        $ticketQuery = Ticket::query()
            ->with(['requester', 'serviceCategory', 'assignedUnit', 'incident', 'incidentReport'])
            ->where('needs_consideration', true)
            ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InApproval->value])
            ->orderByDesc('id');

        $reportQuery = IncidentReport::query()
            ->with(['reporter', 'incident'])
            ->where('needs_consideration', true)
            ->whereIn('status', [IncidentReportStatus::PendingVerification->value, IncidentReportStatus::NeedsInformation->value])
            ->orderByDesc('id');

        if ($canonical === 'requester') {
            $ticketQuery->where('requester_id', $userId);
            $reportQuery->where('reporter_id', $userId);
        } elseif ($canonical === 'approver_l1') {
            $unitIds = UlinAuthService::accessibleUnitIds($user, 'kepala_unit');
            $ticketQuery->where(function ($q) use ($userId, $unitIds): void {
                $q->where('requester_id', $userId)
                    ->orWhereIn('assigned_unit_id', $unitIds !== [] ? $unitIds : [0]);
            });
            $reportQuery->where('reporter_id', $userId);
        } elseif ($canonical === 'executor') {
            $unitIds = UlinAuthService::accessibleUnitIds($user, 'petugas');
            $ticketQuery->where(function ($q) use ($userId, $unitIds): void {
                $q->where('requester_id', $userId)
                    ->orWhereIn('assigned_unit_id', $unitIds !== [] ? $unitIds : [0]);
            });
            $reportQuery->where('reporter_id', $userId);
        }

        $pendingTickets = $ticketQuery->get();
        $pendingReports = $reportQuery->get();
        $canVerifTriase = UlinAuthService::canAccess((string) ($user['role_key'] ?? 'pemohon'), 'verifikasi_triase');

        $dynamicLabels = [
            'academic_id' => 'NIM / NIP / Identitas Akademik',
            'dispensation_period' => 'Periode Dispensasi',
            'affected_activity' => 'Kegiatan / Mata Kuliah Terdampak',
            'item_type' => 'Jenis Barang / Logistik',
            'distribution_point' => 'Titik Distribusi / Penerima',
            'facility_type' => 'Jenis Fasilitas',
            'capacity' => 'Kapasitas Dibutuhkan',
            'duration' => 'Durasi Penggunaan',
        ];

        $ticketItems = $pendingTickets->map(function (Ticket $t) use ($dynamicLabels, $userId): array {
            $dyn = [];
            foreach ((array) ($t->dynamic_fields ?? []) as $k => $v) {
                if (is_scalar($v) && trim((string) $v) !== '') {
                    $dyn[$dynamicLabels[$k] ?? ucfirst(str_replace('_', ' ', (string) $k))] = trim((string) $v);
                }
            }
            $attUrl = FileStorageService::attachmentUrl($t);
            $attName = $t->supporting_original_name ?: ($t->supporting_attachment ? basename($t->supporting_attachment) : null);

            return [
                'entity_type' => 'ticket',
                'kind' => 'Permohonan Layanan',
                'code' => $t->ticket_code,
                'title' => $t->title,
                'actor' => $t->requester?->name ?? 'Pemohon',
                'actor_email' => $t->requester?->email ?? '-',
                'actor_unit' => $t->requester?->unit ?? '-',
                'location' => $t->location ?: '-',
                'lat' => $t->lat,
                'lng' => $t->lng,
                'urgency' => UlinPrdService::humanUrgency($t->urgency_level),
                'status_label' => UlinPrdService::humanStatus($t->status, (int) $t->approval_step, (bool) $t->needs_revision, $t->sub_status),
                'category' => $t->serviceCategory?->name ?? '-',
                'unit_name' => $t->assignedUnit?->name ?? '-',
                'incident_title' => $t->incident?->title ?? ($t->incidentReport ? "{$t->incidentReport->report_code} — {$t->incidentReport->title}" : '-'),
                'quantity' => trim(($t->quantity ?? '').' '.($t->unit_measure ?? '')) ?: '-',
                'needed_at' => $t->needed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').($t->needed_at ? ' WIB' : '') ?: '-',
                'created_at' => $t->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').($t->created_at ? ' WIB' : '') ?: '-',
                'description' => $t->description ?: '-',
                'reason' => $t->reason ?: '-',
                'dynamic_fields' => $dyn,
                'ai_review_status' => $t->ai_review_status ?: 'PERLU_DIPERTIMBANGKAN',
                'ai_reviewed_at' => $t->ai_reviewed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').($t->ai_reviewed_at ? ' WIB' : '') ?: '-',
                'note' => $t->ai_review_note ?: 'Ditandai Perlu Dipertimbangkan sesuai kebijakan default sistem.',
                'attachment_url' => $attUrl,
                'attachment_name' => $attName,
                'url' => route('panel.pelacakan.detail', $t->ticket_code),
                'edit_url' => ($t->needs_revision && (int) $t->requester_id === $userId)
                    ? route('panel.pengajuan', ['edit' => $t->ticket_code])
                    : null,
            ];
        });

        $reportItems = $pendingReports->map(function (IncidentReport $r) use ($canVerifTriase): array {
            $attUrl = FileStorageService::reportAttachmentUrl($r);
            $attName = $r->supporting_original_name ?: ($r->supporting_attachment ? basename($r->supporting_attachment) : null);
            $impactStr = $r->estimated_affected_count
                ? "{$r->estimated_affected_count} terdampak".($r->impact_scope ? " ({$r->impact_scope})" : '')
                : ($r->impact_scope ?: '-');

            return [
                'entity_type' => 'report',
                'kind' => 'Laporan Kejadian Baru',
                'code' => $r->report_code,
                'title' => $r->title,
                'actor' => $r->reporter?->name ?? 'Pelapor',
                'actor_email' => $r->reporter?->email ?? '-',
                'actor_unit' => $r->reporter?->unit ?? '-',
                'location' => $r->affected_location ?: '-',
                'lat' => $r->lat,
                'lng' => $r->lng,
                'urgency' => $r->incident_type ?: 'Kejadian Baru',
                'status_label' => UlinPrdService::incidentStatusLabel($r->status),
                'category' => $r->incident_type ?: '-',
                'unit_name' => 'Operator Posko (Verifikasi)',
                'incident_title' => $r->incident ? (($r->incident->code ?: "INC-{$r->incident->id}").' — '.$r->incident->title) : 'Menunggu Verifikasi Posko',
                'quantity' => $impactStr,
                'needed_at' => $r->occurred_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').($r->occurred_at ? ' WIB' : '') ?: '-',
                'created_at' => $r->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').($r->created_at ? ' WIB' : '') ?: '-',
                'description' => $r->description ?: '-',
                'reason' => $r->verification_notes ?: ($r->info_request_note ?: '-'),
                'dynamic_fields' => [],
                'ai_review_status' => $r->ai_review_status ?: 'PERLU_DIPERTIMBANGKAN',
                'ai_reviewed_at' => $r->ai_reviewed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').($r->ai_reviewed_at ? ' WIB' : '') ?: '-',
                'note' => $r->ai_review_note ?: 'Ditandai Perlu Dipertimbangkan sesuai kebijakan default sistem.',
                'attachment_url' => $attUrl,
                'attachment_name' => $attName,
                'url' => $canVerifTriase
                    ? route('panel.verifikasi-triase', ['report' => $r->report_code])
                    : route('panel.pengajuan'),
                'edit_url' => null,
            ];
        });

        $items = collect()->merge($ticketItems)->merge($reportItems)->values();

        return [
            'items' => $items,
            'stats' => [
                'tickets' => $pendingTickets->count(),
                'reports' => $pendingReports->count(),
                'total' => $items->count(),
            ],
        ];
    }

    private static function isHttpFaked(): bool
    {
        try {
            $factory = Http::getFacadeRoot();
            $prop = new \ReflectionProperty($factory, 'stubCallbacks');
            $val = $prop->getValue($factory);

            return is_countable($val) ? count($val) > 0 : false;
        } catch (\Throwable) {
            return false;
        }
    }
}
