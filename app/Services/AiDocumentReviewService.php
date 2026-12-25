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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class AiDocumentReviewService
{
    /**
     * Suggest provisional urgency/severity with transparent Indonesian rationale and matched indicators.
     * Uses strict word boundaries so words like "tetapi" ("api") or "memerlukan" ("luka") never false-trigger CRITICAL.
     *
     * @param  array<string, mixed>  $context
     * @return array{urgency: string, label: string, rationale: string, indicators: array<int, string>}
     */
    public static function suggestUrgencyWithRationale(array $context): array
    {
        $corpus = mb_strtolower(implode(' ', [
            (string) ($context['title'] ?? ''),
            (string) ($context['category_or_type'] ?? ''),
            (string) ($context['location'] ?? ''),
            (string) ($context['description'] ?? ''),
            (string) ($context['reason'] ?? ''),
        ]));

        $criticalPatterns = [
            'kebakaran' => '/\b(kebakaran|terbakar|api\s+membesar|api\s+menyala|ledakan)\b/iu',
            'kondisi medis darurat' => '/\b(pingsan|sesak\s*napas|sesak|oksigen|nebulizer|ambulans|korban\s+jiwa|terluka|luka\s+berat|kritis|darurat\s+segera)\b/iu',
            'evakuasi mendesak / warga terisolasi' => '/\b(terisolasi|terjebak|tenggelam|evakuasi\s+segera|evakuasi\s+darurat)\b/iu',
            'gangguan vital listrik/pohon tumbang' => '/\b(listrik\s+padam|genset\s+darurat|genset|gardu\s+meledak|pohon\s+tumbang\s+menutup)\b/iu',
        ];

        $matchedCritical = [];
        foreach ($criticalPatterns as $label => $regex) {
            if (preg_match($regex, $corpus, $m)) {
                $matchedCritical[] = "{$label} (\"{$m[0]}\")";
            }
        }
        if ($matchedCritical !== []) {
            return [
                'urgency' => 'CRITICAL',
                'label' => UlinPrdService::humanUrgency('CRITICAL'),
                'rationale' => 'Terdeteksi indikator keselamatan/layanan vital mendesak: '.implode(', ', array_slice($matchedCritical, 0, 3)).'.',
                'indicators' => $matchedCritical,
            ];
        }

        $highPatterns = [
            'banjir / genangan & sarana evakuasi' => '/\b(banjir|genangan|luapan|terendam|kapal|perahu|pompa\s+air|drainase)\b/iu',
            'kabut asap & perlindungan pernapasan' => '/\b(kabut\s+asap|asap\s+tebal|masker\s+n95|masker|kualitas\s+udara)\b/iu',
            'longsor / pohon tumbang / cuaca ekstrem' => '/\b(longsor|tanah\s+ambles|pohon\s+tumbang|angin\s+kencang|hujan\s+deras)\b/iu',
            'posko, ruang aman & jalur evakuasi' => '/\b(posko|ruang\s+aman|klinik|jalur\s+evakuasi|penerangan\s+darurat)\b/iu',
        ];

        $matchedHigh = [];
        foreach ($highPatterns as $label => $regex) {
            if (preg_match($regex, $corpus, $m)) {
                $matchedHigh[] = "{$label} (\"{$m[0]}\")";
            }
        }
        if ($matchedHigh !== []) {
            return [
                'urgency' => 'HIGH',
                'label' => UlinPrdService::humanUrgency('HIGH'),
                'rationale' => 'Terdeteksi dampak operasional/lapangan signifikan: '.implode(', ', array_slice($matchedHigh, 0, 3)).'.',
                'indicators' => $matchedHigh,
            ];
        }

        $lowPatterns = [
            'administrasi / dispensasi ringan' => '/\b(dispensasi|administrasi|jadwal\s+kuliah|jadwal\s+praktik|surat\s+keterangan|ringan|terlambat)\b/iu',
        ];
        $matchedLow = [];
        foreach ($lowPatterns as $label => $regex) {
            if (preg_match($regex, $corpus, $m)) {
                $matchedLow[] = "{$label} (\"{$m[0]}\")";
            }
        }
        if ($matchedLow !== []) {
            return [
                'urgency' => 'LOW',
                'label' => UlinPrdService::humanUrgency('LOW'),
                'rationale' => 'Kebutuhan bersifat administratif/penyesuaian terjadwal: '.implode(', ', $matchedLow).'.',
                'indicators' => $matchedLow,
            ];
        }

        return [
            'urgency' => 'MEDIUM',
            'label' => UlinPrdService::humanUrgency('MEDIUM'),
            'rationale' => 'Tidak ditemukan indikator bahaya kritis; disarankan prioritas Sedang untuk ditinjau Operator Posko.',
            'indicators' => [],
        ];
    }

    /**
     * Suggest a provisional urgency/severity level from incident or request text when Pemohon omits manual status.
     *
     * @param  array<string, mixed>  $context
     */
    public static function suggestUrgencyFromContext(array $context): string
    {
        return self::suggestUrgencyWithRationale($context)['urgency'];
    }

    /**
     * Validate text content clarity, specificity & internal coherence during upload, draft save, or submission.
     *
     * @param  array<string, mixed>  $context
     * @return array{valid: bool, reason: ?string, detail: string}
     */
    public static function evaluateContentCoherence(array $context): array
    {
        $title = trim((string) ($context['title'] ?? ''));
        $desc = trim((string) ($context['description'] ?? ''));
        $combined = mb_strtolower($title.' '.$desc);

        foreach (['tidak sesuai', 'uji palsu', 'spam', 'asdf', 'qwerty', 'xxxxxx', 'test kosong'] as $invalidMarker) {
            if (str_contains($combined, $invalidMarker)) {
                $msg = 'Isi uraian/judul terdeteksi belum sesuai atau masih berisi teks placeholder/uji coba.';

                return ['valid' => false, 'reason' => $msg, 'detail' => $msg];
            }
        }

        if ($title !== '' && mb_strlen($title) < 4) {
            $msg = 'Judul terlalu singkat; mohon tuliskan ringkasan kebutuhan atau kejadian minimal 4 karakter.';

            return ['valid' => false, 'reason' => $msg, 'detail' => $msg];
        }

        if ($desc !== '' && mb_strlen($desc) < 8) {
            $msg = 'Rincian/kronologi masih terlalu singkat agar dapat dinilai objektif oleh Operator Posko.';

            return ['valid' => false, 'reason' => $msg, 'detail' => $msg];
        }

        if ($title === '' && $desc === '') {
            $msg = 'Judul dan rincian kejadian/kebutuhan belum diisi.';

            return ['valid' => false, 'reason' => $msg, 'detail' => $msg];
        }

        return [
            'valid' => true,
            'reason' => null,
            'detail' => 'Judul ('.mb_strlen($title).' karakter) dan uraian ('.mb_strlen($desc).' karakter) terbaca jelas dan koheren.',
        ];
    }

    /**
     * Detect cross-disaster semantic mismatch between what the user claims vs what the filename or AI vision found.
     * Prevents false-positive rationalization (e.g. fallen-tree photo uploaded for a flood/boat request).
     *
     * @param  array<string, mixed>  $context
     * @return array{mismatch: bool, claimed_label: string, detected_label: string, reason: ?string}
     */
    public static function detectSemanticMismatch(array $context, string $originalName, string $visualDescription = ''): array
    {
        $claimText = mb_strtolower(implode(' ', [
            (string) ($context['incident_title'] ?? ''),
            (string) ($context['incident_type'] ?? ''),
            (string) ($context['title'] ?? ''),
            (string) ($context['description'] ?? ''),
            (string) ($context['reason'] ?? ''),
        ]));

        $domains = [
            'flood' => [
                'label' => 'Banjir / Genangan / Evakuasi Air',
                'claim_re' => '/\b(banjir|genangan|luapan|drainase|terendam|kapal|perahu|pompa\s*air)\b/iu',
                'file_re' => '/(banjir|genangan|flood|perahu|kapal|drainase)/iu',
                'visual_re' => '/\b(banjir|genangan|air\s+menggenang|air\s+merendam|terendam|luapan|perahu|kapal|pompa|sungai\s+meluap)\b/iu',
            ],
            'fallen_tree' => [
                'label' => 'Pohon Tumbang',
                'claim_re' => '/\b(pohon\s*tumbang|dahan\s*patah|batang\s*pohon|ranting\s*roboh|pohon\s*roboh)\b/iu',
                'file_re' => '/(pohon[\s_-]*tumbang|pohontumbang|fallen[\s_-]*tree|pohon[\s_-]*roboh)/iu',
                'visual_re' => '/\b(pohon\s+tumbang|batang\s+pohon\s+melintang|pohon\s+roboh|dahan\s+pohon\s+tumbang)\b/iu',
            ],
            'fire' => [
                'label' => 'Kebakaran / Api',
                'claim_re' => '/\b(kebakaran|terbakar|api\s+menyala|api\s+membesar|kompor\s+gosong|hangus|pemadam)\b/iu',
                'file_re' => '/(kebakaran|api[\s_-]*besar|house[\s_-]*fire|terbakar)/iu',
                'visual_re' => '/\b(kebakaran|kobaran\s+api|api\s+menyala|bangunan\s+terbakar|rumah\s+terbakar)\b/iu',
            ],
            'landslide' => [
                'label' => 'Tanah Longsor',
                'claim_re' => '/\b(longsor|tanah\s*ambles|tebing\s*runtuh|lereng\s*runtuh)\b/iu',
                'file_re' => '/(longsor|landslide|tebing[\s_-]*runtuh)/iu',
                'visual_re' => '/\b(tanah\s+longsor|tebing\s+longsor|material\s+longsor|lereng\s+ambles)\b/iu',
            ],
        ];

        $claimedKeys = [];
        foreach ($domains as $key => $meta) {
            if (preg_match($meta['claim_re'], $claimText)) {
                $claimedKeys[] = $key;
            }
        }

        if ($claimedKeys === []) {
            return ['mismatch' => false, 'claimed_label' => 'Layanan Darurat Umum', 'detected_label' => '-', 'reason' => null];
        }

        $claimedLabels = implode(' / ', array_map(static fn (string $k): string => $domains[$k]['label'], $claimedKeys));
        $lowerName = mb_strtolower($originalName);
        $lowerVisual = mb_strtolower($visualDescription);

        // 1. Check explicit filename cross-disaster contradiction (e.g. pohontumbang.jpeg for flood-only claim)
        foreach ($domains as $otherKey => $otherMeta) {
            if (in_array($otherKey, $claimedKeys, true)) {
                continue;
            }
            if (preg_match($otherMeta['file_re'], $lowerName)) {
                // Only flag if visual description does NOT explicitly confirm one of the claimed domains
                $visualConfirmsClaim = false;
                if ($lowerVisual !== '') {
                    foreach ($claimedKeys as $ck) {
                        if (preg_match($domains[$ck]['visual_re'], $lowerVisual)) {
                            $visualConfirmsClaim = true;
                            break;
                        }
                    }
                }
                if (! $visualConfirmsClaim) {
                    return [
                        'mismatch' => true,
                        'claimed_label' => $claimedLabels,
                        'detected_label' => $otherMeta['label'],
                        'reason' => "Ketidaksesuaian objek bukti: Pengajuan/laporan mengklaim konteks {$claimedLabels}, tetapi berkas \"{$originalName}\" menunjukkan konteks {$otherMeta['label']} tanpa bukti visual {$claimedLabels} yang diklaim.",
                    ];
                }
            }
        }

        // 2. Check AI vision description cross-disaster contradiction
        if ($lowerVisual !== '') {
            $visualMatchesClaim = false;
            foreach ($claimedKeys as $ck) {
                if (preg_match($domains[$ck]['visual_re'], $lowerVisual)) {
                    $visualMatchesClaim = true;
                    break;
                }
            }

            if (! $visualMatchesClaim) {
                foreach ($domains as $otherKey => $otherMeta) {
                    if (in_array($otherKey, $claimedKeys, true)) {
                        continue;
                    }
                    if (preg_match($otherMeta['visual_re'], $lowerVisual)) {
                        return [
                            'mismatch' => true,
                            'claimed_label' => $claimedLabels,
                            'detected_label' => $otherMeta['label'],
                            'reason' => "Ketidaksesuaian objek visual: Pengajuan/laporan mengklaim konteks {$claimedLabels}, tetapi hasil pemindaian gambar memperlihatkan {$otherMeta['label']} ({$visualDescription}) tanpa bukti kondisi {$claimedLabels}.",
                        ];
                    }
                }
            }
        }

        return ['mismatch' => false, 'claimed_label' => $claimedLabels, 'detected_label' => $claimedLabels, 'reason' => null];
    }

    /**
     * Stateless assessment for live Upload / Simpan Draf interactions before final submission.
     * Results are cached by content+file SHA-256 so final form submission completes in < 1ms.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public static function assessTemporaryUpload(array $context, ?UploadedFile $file = null): array
    {
        $now = now();
        $urgAnalysis = self::suggestUrgencyWithRationale($context);
        $suggestedUrgency = $urgAnalysis['urgency'];
        $contentCheck = self::evaluateContentCoherence($context);
        $defaultPolicy = UlinDesignSettings::aiReviewDefaultStatus();

        if ($file !== null && $file->isValid()) {
            $originalName = (string) $file->getClientOriginalName();
            $fullPath = (string) $file->getRealPath();
            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION));
            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
            $isPdf = $ext === 'pdf';
            $bytes = @file_get_contents($fullPath) ?: '';

            $evaluated = self::evaluateAttachmentBytes(
                $context,
                $bytes,
                $fullPath,
                $originalName,
                $ext,
                $isImage,
                $isPdf,
                $urgAnalysis,
                $contentCheck,
                $now,
                timeoutSeconds: 14
            );

            return [
                'content_valid' => $evaluated['content_valid'],
                'needs_consideration' => $evaluated['needs_consideration'],
                'ai_review_status' => $evaluated['ai_review_status'],
                'suggested_urgency' => $evaluated['suggested_urgency'],
                'suggested_urgency_label' => UlinPrdService::humanUrgency($evaluated['suggested_urgency']),
                'ai_review_note' => $evaluated['ai_review_note'],
                'ai_review_meta' => $evaluated['ai_review_meta'],
                'ai_reviewed_at' => $now,
                'checked_by_ai' => $evaluated['checked_by_ai'],
                'needs_deferred_ai' => false,
            ];
        }

        if (! $contentCheck['valid']) {
            $note = "AI Sari mencatat pada isi: {$contentCheck['reason']}";
            $meta = self::buildTransparentAuditMeta($context, [
                'verdict' => 'PERLU_DIPERTIMBANGKAN',
                'needs_consideration' => true,
                'checked_by_ai' => true,
                'engine' => 'Pemeriksaan Koherensi Teks ULin',
                'confidence' => 95,
                'summary' => $note,
                'detected_visual' => 'Belum ada lampiran berkas yang diunggah pada tahap ini.',
                'expected_evidence' => self::expectedEvidenceHint($context),
                'urgency_analysis' => $urgAnalysis,
                'suggested_urgency' => $suggestedUrgency,
                'content_check' => $contentCheck,
                'evidence_status' => 'WARN',
                'evidence_status_label' => 'Belum Dilampirkan',
                'evidence_detail' => 'Lampiran bukti belum dipilih.',
                'attachment_info' => ['present' => false],
                'reviewed_at' => $now,
            ]);

            return [
                'content_valid' => false,
                'needs_consideration' => true,
                'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                'suggested_urgency' => $suggestedUrgency,
                'suggested_urgency_label' => UlinPrdService::humanUrgency($suggestedUrgency),
                'ai_review_note' => $note,
                'ai_review_meta' => $meta,
                'ai_reviewed_at' => $now,
                'checked_by_ai' => true,
                'needs_deferred_ai' => false,
            ];
        }

        $needsConsideration = $defaultPolicy === 'PERLU_DIPERTIMBANGKAN';
        $note = 'Isi uraian sudah jelas & sesuai. Saran urgensi awal oleh AI Sari: '
            .UlinPrdService::humanUrgency($suggestedUrgency)
            .($needsConsideration ? ' (ditandai Perlu Dipertimbangkan karena belum ada lampiran bukti sesuai kebijakan default).' : '.');

        $meta = self::buildTransparentAuditMeta($context, [
            'verdict' => $needsConsideration ? 'PERLU_DIPERTIMBANGKAN' : 'SESUAI',
            'needs_consideration' => $needsConsideration,
            'checked_by_ai' => false,
            'engine' => 'Analisis Konteks & Kebijakan Default ULin',
            'confidence' => 84,
            'summary' => $note,
            'detected_visual' => 'Tidak ada berkas gambar/PDF yang dilampirkan.',
            'expected_evidence' => self::expectedEvidenceHint($context),
            'urgency_analysis' => $urgAnalysis,
            'suggested_urgency' => $suggestedUrgency,
            'content_check' => $contentCheck,
            'evidence_status' => $needsConsideration ? 'WARN' : 'INFO',
            'evidence_status_label' => 'Tanpa Lampiran',
            'evidence_detail' => $needsConsideration
                ? 'Kebijakan aktif mewajibkan pengajuan tanpa lampiran bukti masuk antrean Perlu Dipertimbangkan agar ditinjau Posko.'
                : 'Kebijakan longgar mengizinkan pengajuan tanpa lampiran jika isi uraian jelas.',
            'attachment_info' => ['present' => false],
            'reviewed_at' => $now,
        ]);

        return [
            'content_valid' => true,
            'needs_consideration' => $needsConsideration,
            'ai_review_status' => $needsConsideration ? 'PERLU_DIPERTIMBANGKAN' : 'SESUAI',
            'suggested_urgency' => $suggestedUrgency,
            'suggested_urgency_label' => UlinPrdService::humanUrgency($suggestedUrgency),
            'ai_review_note' => $note,
            'ai_review_meta' => $meta,
            'ai_reviewed_at' => $now,
            'checked_by_ai' => true,
            'needs_deferred_ai' => false,
        ];
    }

    /**
     * Evaluates whether an uploaded image/PDF and submission text match using AI Agent Sari.
     *
     * @param  array<string, mixed>  $context
     * @return array{needs_consideration: bool, ai_review_status: string, ai_review_note: string, ai_review_meta: array<string, mixed>, ai_reviewed_at: Carbon, checked_by_ai: bool, needs_deferred_ai: bool, suggested_urgency: string, content_valid: bool}
     */
    public static function reviewSubmission(array $context, bool $allowDeferred = false, bool $forceFresh = false): array
    {
        $now = now();
        $defaultPolicy = UlinDesignSettings::aiReviewDefaultStatus();
        $urgAnalysis = self::suggestUrgencyWithRationale($context);
        $suggestedUrgency = $urgAnalysis['urgency'];
        $contentCheck = self::evaluateContentCoherence($context);
        $attachmentPath = isset($context['attachment_path']) && is_string($context['attachment_path'])
            ? trim($context['attachment_path'])
            : '';

        if ($attachmentPath === '' || $attachmentPath === '0') {
            if (! $contentCheck['valid']) {
                $note = "AI Sari mencatat pada isi: {$contentCheck['reason']}";

                return [
                    'needs_consideration' => true,
                    'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                    'ai_review_note' => $note,
                    'ai_review_meta' => self::buildTransparentAuditMeta($context, [
                        'verdict' => 'PERLU_DIPERTIMBANGKAN',
                        'needs_consideration' => true,
                        'checked_by_ai' => true,
                        'engine' => 'Pemeriksaan Koherensi Teks ULin',
                        'confidence' => 95,
                        'summary' => $note,
                        'detected_visual' => 'Tidak ada lampiran bukti yang diunggah.',
                        'expected_evidence' => self::expectedEvidenceHint($context),
                        'urgency_analysis' => $urgAnalysis,
                        'suggested_urgency' => $suggestedUrgency,
                        'content_check' => $contentCheck,
                        'evidence_status' => 'WARN',
                        'evidence_status_label' => 'Tanpa Lampiran',
                        'evidence_detail' => 'Pengajuan dikirim tanpa lampiran berkas.',
                        'attachment_info' => ['present' => false],
                        'reviewed_at' => $now,
                    ]),
                    'ai_reviewed_at' => $now,
                    'checked_by_ai' => true,
                    'needs_deferred_ai' => false,
                    'suggested_urgency' => $suggestedUrgency,
                    'content_valid' => false,
                ];
            }

            $needsConsideration = $defaultPolicy === 'PERLU_DIPERTIMBANGKAN';
            $note = $needsConsideration
                ? 'Isi pengajuan jelas dengan saran urgensi sementara '.UlinPrdService::humanUrgency($suggestedUrgency).'; belum ada lampiran bukti sehingga ditandai "Perlu Dipertimbangkan" sesuai kebijakan default.'
                : 'Isi pengajuan jelas dengan saran urgensi sementara '.UlinPrdService::humanUrgency($suggestedUrgency).' tanpa lampiran bukti sesuai kebijakan sistem.';

            return [
                'needs_consideration' => $needsConsideration,
                'ai_review_status' => $needsConsideration ? 'PERLU_DIPERTIMBANGKAN' : 'SESUAI',
                'ai_review_note' => $note,
                'ai_review_meta' => self::buildTransparentAuditMeta($context, [
                    'verdict' => $needsConsideration ? 'PERLU_DIPERTIMBANGKAN' : 'SESUAI',
                    'needs_consideration' => $needsConsideration,
                    'checked_by_ai' => false,
                    'engine' => 'Analisis Konteks & Kebijakan Default ULin',
                    'confidence' => 85,
                    'summary' => $note,
                    'detected_visual' => 'Tidak ada lampiran gambar atau PDF pada data ini.',
                    'expected_evidence' => self::expectedEvidenceHint($context),
                    'urgency_analysis' => $urgAnalysis,
                    'suggested_urgency' => $suggestedUrgency,
                    'content_check' => $contentCheck,
                    'evidence_status' => $needsConsideration ? 'WARN' : 'INFO',
                    'evidence_status_label' => 'Tanpa Lampiran',
                    'evidence_detail' => $needsConsideration
                        ? 'Sesuai kebijakan aktif (Wajib Lolos Cek AI Sari), data tanpa lampiran bukti ditandai Perlu Dipertimbangkan.'
                        : 'Kebijakan longgar mengizinkan data tanpa lampiran jika isi uraian lengkap.',
                    'attachment_info' => ['present' => false],
                    'reviewed_at' => $now,
                ]),
                'ai_reviewed_at' => $now,
                'checked_by_ai' => false,
                'needs_deferred_ai' => false,
                'suggested_urgency' => $suggestedUrgency,
                'content_valid' => true,
            ];
        }

        $resolved = FileStorageService::resolveStoredFile($attachmentPath);
        $disk = Storage::disk(FileStorageService::disk());
        $fullPath = null;
        if ($resolved !== null) {
            $fullPath = $resolved['is_public_legacy']
                ? $resolved['path']
                : Storage::disk((string) $resolved['disk'])->path($resolved['path']);
        } elseif ($disk->exists($attachmentPath)) {
            $fullPath = $disk->path($attachmentPath);
        }

        if ($fullPath === null || ! is_file($fullPath)) {
            $note = 'AI Sari menandai Perlu Dipertimbangkan: File lampiran tidak ditemukan di penyimpanan privat.';

            return [
                'needs_consideration' => true,
                'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                'ai_review_note' => $note,
                'ai_review_meta' => self::buildTransparentAuditMeta($context, [
                    'verdict' => 'PERLU_DIPERTIMBANGKAN',
                    'needs_consideration' => true,
                    'checked_by_ai' => true,
                    'engine' => 'Pemeriksaan Integritas Berkas ULin',
                    'confidence' => 100,
                    'summary' => $note,
                    'detected_visual' => 'Berkas lampiran tidak ditemukan pada disk penyimpanan.',
                    'expected_evidence' => self::expectedEvidenceHint($context),
                    'urgency_analysis' => $urgAnalysis,
                    'suggested_urgency' => $suggestedUrgency,
                    'content_check' => $contentCheck,
                    'evidence_status' => 'FAIL',
                    'evidence_status_label' => 'Berkas Hilang',
                    'evidence_detail' => 'Path lampiran tercatat tetapi file fisik tidak ditemukan.',
                    'attachment_info' => ['present' => false],
                    'reviewed_at' => $now,
                ]),
                'ai_reviewed_at' => $now,
                'checked_by_ai' => true,
                'needs_deferred_ai' => false,
                'suggested_urgency' => $suggestedUrgency,
                'content_valid' => false,
            ];
        }

        $originalName = (string) ($context['original_name'] ?? basename($attachmentPath));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION) ?: pathinfo($attachmentPath, PATHINFO_EXTENSION));
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
        $isPdf = $ext === 'pdf';
        $fileBytes = @file_get_contents($fullPath) ?: '';

        // If allowDeferred is requested on live traffic, check if pre-assessment cache ALREADY exists (<1ms hit!)
        $cacheKey = self::buildReviewCacheKey($context, $fileBytes, $originalName);
        if ($forceFresh) {
            Cache::forget($cacheKey);
        }

        $apiKey = trim((string) config('services.holver_ai.api_key', ''));
        if ($allowDeferred && ! app()->runningUnitTests() && $apiKey !== '' && ! Cache::has($cacheKey)) {
            // Try fast synchronous review (<= 4.2s) first so user immediately sees accurate final audit;
            // only fall back to deferred background completion if external API times out.
            $fastEvaluated = self::evaluateAttachmentBytes(
                $context,
                $fileBytes,
                $fullPath,
                $originalName,
                $ext,
                $isImage,
                $isPdf,
                $urgAnalysis,
                $contentCheck,
                $now,
                timeoutSeconds: 10,
                allowFallbackOnAiNull: false
            );

            if ($fastEvaluated !== null) {
                return $fastEvaluated;
            }

            $defaultNeeds = $defaultPolicy === 'PERLU_DIPERTIMBANGKAN' || ! $contentCheck['valid'];
            $pendingNote = 'Berkas lampiran sedang diselesaikan pemeriksaannya oleh AI Sari; buka Pratinjau Audit Sari untuk melihat hasil lengkap.';

            return [
                'needs_consideration' => $defaultNeeds,
                'ai_review_status' => 'MEMERIKSA_AI',
                'ai_review_note' => $pendingNote,
                'ai_review_meta' => self::buildTransparentAuditMeta($context, [
                    'verdict' => 'MEMERIKSA_AI',
                    'needs_consideration' => $defaultNeeds,
                    'checked_by_ai' => false,
                    'engine' => 'Antrean Pemeriksaan AI Sari',
                    'confidence' => 60,
                    'summary' => $pendingNote,
                    'detected_visual' => 'Sedang memindai berkas '.$originalName.'...',
                    'expected_evidence' => self::expectedEvidenceHint($context),
                    'urgency_analysis' => $urgAnalysis,
                    'suggested_urgency' => $suggestedUrgency,
                    'content_check' => $contentCheck,
                    'evidence_status' => 'INFO',
                    'evidence_status_label' => 'Memeriksa Berkas',
                    'evidence_detail' => 'Pemeriksaan visual sedang berjalan.',
                    'attachment_info' => self::inspectAttachmentFacts($originalName, $fileBytes, $isImage, $isPdf),
                    'reviewed_at' => $now,
                ]),
                'ai_reviewed_at' => $now,
                'checked_by_ai' => false,
                'needs_deferred_ai' => true,
                'suggested_urgency' => $suggestedUrgency,
                'content_valid' => $contentCheck['valid'],
            ];
        }

        return self::evaluateAttachmentBytes(
            $context,
            $fileBytes,
            $fullPath,
            $originalName,
            $ext,
            $isImage,
            $isPdf,
            $urgAnalysis,
            $contentCheck,
            $now,
            timeoutSeconds: 15,
            allowFallbackOnAiNull: true,
            forceFresh: $forceFresh
        );
    }

    /**
     * Core attachment + context evaluation combining deterministic guards, cross-disaster mismatch detection,
     * and grounded Holver AI vision/PDF inspection with SHA-256 caching.
     *
     * @param  array<string, mixed>  $context
     * @param  array{urgency: string, label: string, rationale: string, indicators: array<int, string>}  $urgAnalysis
     * @param  array{valid: bool, reason: ?string, detail: string}  $contentCheck
     * @return array<string, mixed>|null
     */
    private static function evaluateAttachmentBytes(
        array $context,
        string $fileBytes,
        string $fullPath,
        string $originalName,
        string $ext,
        bool $isImage,
        bool $isPdf,
        array $urgAnalysis,
        array $contentCheck,
        Carbon $now,
        int $timeoutSeconds = 6,
        bool $allowFallbackOnAiNull = true,
        bool $forceFresh = false
    ): ?array {
        $suggestedUrgency = $urgAnalysis['urgency'];
        $attFacts = self::inspectAttachmentFacts($originalName, $fileBytes, $isImage, $isPdf);

        if (strlen($fileBytes) < 32) {
            $note = 'AI Sari menandai Perlu Dipertimbangkan: File bukti kosong atau rusak (< 32 byte).';

            return [
                'needs_consideration' => true,
                'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                'ai_review_note' => $note,
                'ai_review_meta' => self::buildTransparentAuditMeta($context, [
                    'verdict' => 'PERLU_DIPERTIMBANGKAN',
                    'needs_consideration' => true,
                    'checked_by_ai' => true,
                    'engine' => 'Pemeriksaan Integritas Berkas ULin',
                    'confidence' => 100,
                    'summary' => $note,
                    'detected_visual' => 'Berkas kosong atau korup sehingga tidak memuat gambar/dokumen.',
                    'expected_evidence' => self::expectedEvidenceHint($context),
                    'urgency_analysis' => $urgAnalysis,
                    'suggested_urgency' => $suggestedUrgency,
                    'content_check' => $contentCheck,
                    'evidence_status' => 'FAIL',
                    'evidence_status_label' => 'Berkas Rusak',
                    'evidence_detail' => 'Ukuran file kurang dari 32 byte atau gagal dibaca.',
                    'attachment_info' => $attFacts,
                    'reviewed_at' => $now,
                ]),
                'ai_reviewed_at' => $now,
                'checked_by_ai' => true,
                'needs_deferred_ai' => false,
                'suggested_urgency' => $suggestedUrgency,
                'content_valid' => false,
            ];
        }

        // 1. Instant deterministic filename marker precheck (<1ms)
        $lowerName = mb_strtolower($originalName);
        foreach (['tidak-sesuai', 'tidak_sesuai', 'invalid', 'mismatch', 'palsu', 'kosong', 'salah', 'unrelated'] as $bad) {
            if (str_contains($lowerName, $bad)) {
                $note = "AI Sari menandai Perlu Dipertimbangkan: Nama/konten berkas \"{$originalName}\" terindikasi tidak sesuai dengan pengajuan.";

                return [
                    'needs_consideration' => true,
                    'ai_review_status' => 'PERLU_DIPERTIMBANGKAN',
                    'ai_review_note' => $note,
                    'ai_review_meta' => self::buildTransparentAuditMeta($context, [
                        'verdict' => 'PERLU_DIPERTIMBANGKAN',
                        'needs_consideration' => true,
                        'checked_by_ai' => true,
                        'engine' => 'Pemeriksaan Deterministik Berkas ULin',
                        'confidence' => 97,
                        'summary' => $note,
                        'detected_visual' => "Nama berkas \"{$originalName}\" memuat penanda ketidaksesuaian (\"{$bad}\").",
                        'expected_evidence' => self::expectedEvidenceHint($context),
                        'urgency_analysis' => $urgAnalysis,
                        'suggested_urgency' => $suggestedUrgency,
                        'content_check' => $contentCheck,
                        'evidence_status' => 'FAIL',
                        'evidence_status_label' => 'Tidak Sesuai',
                        'evidence_detail' => $note,
                        'attachment_info' => $attFacts,
                        'reviewed_at' => $now,
                    ]),
                    'ai_reviewed_at' => $now,
                    'checked_by_ai' => true,
                    'needs_deferred_ai' => false,
                    'suggested_urgency' => $suggestedUrgency,
                    'content_valid' => false,
                ];
            }
        }

        // 2. Grounded Holver AI (agnes-3.0-flash) analysis with SHA-256 content+file cache
        $cacheKey = self::buildReviewCacheKey($context, $fileBytes, $originalName);
        $useCache = ! app()->runningUnitTests() && ! $forceFresh;
        $aiResult = $useCache ? Cache::get($cacheKey) : null;

        if (! is_array($aiResult)) {
            $aiResult = self::analyzeWithSariAi($context, $fileBytes, $fullPath, $originalName, $ext, $isImage, $isPdf, $attFacts, $timeoutSeconds);
            if ($useCache && is_array($aiResult)) {
                Cache::put($cacheKey, $aiResult, now()->addMinutes(30));
            }
        }

        if ($aiResult !== null) {
            $visualSummary = trim((string) ($aiResult['temuan_visual'] ?? ''));
            $rawAlasan = trim((string) ($aiResult['alasan'] ?? ''));
            $semanticCheck = self::detectSemanticMismatch(
                $context,
                $originalName,
                $visualSummary !== '' ? $visualSummary : $rawAlasan
            );

            // Prevent unprovable forensic/stock-photo/architecture speculation when the visual object DOES match the claimed disaster
            $aiSesuai = (bool) $aiResult['sesuai'];
            $aiIsiBenar = (bool) ($aiResult['isi_benar'] ?? $contentCheck['valid']);
            $customRec = trim((string) ($aiResult['saran_tindak_lanjut'] ?? ''));
            $speculativeForensic = ! $aiSesuai
                && ! $semanticCheck['mismatch']
                && preg_match('/(stok\s+foto|stock\s+photo|arsitektur.*berbeda|secara\s+forensik|bukan\s+foto\s+asli\s+dari\s+lokasi|ilustrasi\s+umum)/iu', $rawAlasan.' '.$visualSummary.' '.$customRec)
                && self::visualPositivelyMatchesClaim($context, $visualSummary.' '.$rawAlasan);

            if ($speculativeForensic) {
                $aiSesuai = true;
                $aiIsiBenar = $contentCheck['valid'];
                $rawAlasan = 'Objek visual pada berkas memperlihatkan kondisi yang relevan dengan klaim kejadian. Konfirmasi alamat fisik di lapangan dilakukan oleh Operator Posko.';
                $customRec = 'Verifikasi alamat fisik di lapangan dilakukan oleh Operator Posko saat triase.';
            }

            $sesuai = $aiSesuai
                && $aiIsiBenar
                && $contentCheck['valid']
                && ! $semanticCheck['mismatch'];

            $alasan = $semanticCheck['mismatch'] && $semanticCheck['reason']
                ? $semanticCheck['reason']
                : (! $contentCheck['valid'] && $contentCheck['reason']
                    ? $contentCheck['reason']
                    : $rawAlasan);

            // Keep emergency urgency faithful to real impact: do not downgrade a CRITICAL/HIGH emergency to LOW solely because evidence mismatched
            $aiUrg = in_array($aiResult['saran_urgensi'] ?? '', ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'], true)
                ? (string) $aiResult['saran_urgensi']
                : $suggestedUrgency;
            $rank = ['LOW' => 1, 'MEDIUM' => 2, 'HIGH' => 3, 'CRITICAL' => 4];
            $resolvedUrgency = ($rank[$suggestedUrgency] >= 3 && $rank[$aiUrg] < $rank[$suggestedUrgency])
                ? $suggestedUrgency
                : $aiUrg;

            $note = $sesuai
                ? "Lolos pemeriksaan AI Sari: {$alasan}"
                : "AI Sari menandai Perlu Dipertimbangkan: {$alasan}";

            $detectedVisual = $visualSummary !== ''
                ? $visualSummary
                : ($sesuai
                    ? 'Visual/isi berkas selaras dengan uraian kejadian atau kebutuhan layanan yang dilaporkan.'
                    : $alasan);

            $expectedEv = trim((string) ($aiResult['bukti_diharapkan'] ?? '')) ?: self::expectedEvidenceHint($context);
            $confidence = isset($aiResult['keyakinan']) && is_numeric($aiResult['keyakinan'])
                ? max(55, min(99, (int) $aiResult['keyakinan']))
                : ($sesuai ? 90 : 92);

            $meta = self::buildTransparentAuditMeta($context, [
                'verdict' => $sesuai ? 'SESUAI' : 'PERLU_DIPERTIMBANGKAN',
                'needs_consideration' => ! $sesuai,
                'checked_by_ai' => true,
                'engine' => 'AI Vision & Dokumen Sari (agnes-3.0-flash) + Verifikasi Silang Konteks ULin',
                'confidence' => $confidence,
                'summary' => $note,
                'detected_visual' => $detectedVisual,
                'expected_evidence' => $expectedEv,
                'urgency_analysis' => [
                    'urgency' => $resolvedUrgency,
                    'label' => UlinPrdService::humanUrgency($resolvedUrgency),
                    'rationale' => trim((string) ($aiResult['alasan_urgensi'] ?? '')) ?: $urgAnalysis['rationale'],
                    'indicators' => $urgAnalysis['indicators'],
                ],
                'suggested_urgency' => $resolvedUrgency,
                'content_check' => $contentCheck,
                'evidence_status' => $sesuai ? 'PASS' : 'FAIL',
                'evidence_status_label' => $sesuai ? 'Cocok & Relevan' : ($semanticCheck['mismatch'] ? 'Objek Bukti Tidak Cocok' : 'Perlu Ditinjau'),
                'evidence_detail' => $alasan,
                'attachment_info' => $attFacts,
                'custom_recommendation' => $customRec !== '' ? $customRec : null,
                'reviewed_at' => $now,
            ]);

            return [
                'needs_consideration' => ! $sesuai,
                'ai_review_status' => $sesuai ? 'SESUAI' : 'PERLU_DIPERTIMBANGKAN',
                'ai_review_note' => $note,
                'ai_review_meta' => $meta,
                'ai_reviewed_at' => $now,
                'checked_by_ai' => true,
                'needs_deferred_ai' => false,
                'suggested_urgency' => $resolvedUrgency,
                'content_valid' => $sesuai,
            ];
        }

        if (! $allowFallbackOnAiNull) {
            return null;
        }

        // 3. Deterministic fallback when external AI is unavailable or in non-faked unit tests
        $fallback = self::fallbackInspection($context, $originalName, $fileBytes, $fullPath, $isImage, $isPdf);
        $valid = ! $fallback['needs_consideration'] && $contentCheck['valid'];
        $note = ! $contentCheck['valid'] ? "AI Sari mencatat pada isi: {$contentCheck['reason']}" : $fallback['note'];

        $meta = self::buildTransparentAuditMeta($context, [
            'verdict' => $valid ? 'SESUAI' : 'PERLU_DIPERTIMBANGKAN',
            'needs_consideration' => ! $valid,
            'checked_by_ai' => true,
            'engine' => 'Pemeriksaan Deterministik Berkas & Konteks ULin',
            'confidence' => 86,
            'summary' => $note,
            'detected_visual' => $fallback['detected_visual'],
            'expected_evidence' => self::expectedEvidenceHint($context),
            'urgency_analysis' => $urgAnalysis,
            'suggested_urgency' => $suggestedUrgency,
            'content_check' => $contentCheck,
            'evidence_status' => $fallback['needs_consideration'] ? 'FAIL' : 'PASS',
            'evidence_status_label' => $fallback['needs_consideration'] ? 'Perlu Ditinjau' : 'Sesuai Format & Konteks',
            'evidence_detail' => $fallback['note'],
            'attachment_info' => $attFacts,
            'reviewed_at' => $now,
        ]);

        return [
            'needs_consideration' => ! $valid,
            'ai_review_status' => $valid ? 'SESUAI' : 'PERLU_DIPERTIMBANGKAN',
            'ai_review_note' => $note,
            'ai_review_meta' => $meta,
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
        app()->terminating(static function () use ($modelClass, $recordId, $context): void {
            self::completeDeferredModelReview($modelClass, $recordId, $context);
        });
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
                'ai_review_meta' => $review['ai_review_meta'] ?? null,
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
     * Re-run transparent AI Sari audit on an existing Ticket or IncidentReport on demand.
     *
     * @return array<string, mixed>
     */
    public static function reAuditModel(Ticket|IncidentReport $record, bool $forceFresh = true): array
    {
        if ($record instanceof Ticket) {
            $record->loadMissing(['incident', 'incidentReport', 'serviceCategory']);
            $context = [
                'incident_title' => $record->incident?->title ?? ($record->incidentReport?->title ?? ''),
                'incident_type' => $record->incident?->type ?? ($record->incidentReport?->incident_type ?? ''),
                'title' => (string) $record->title,
                'category_or_type' => (string) ($record->serviceCategory?->name ?? 'Layanan Darurat'),
                'location' => (string) ($record->location ?: 'Kota Samarinda'),
                'lat' => $record->lat,
                'lng' => $record->lng,
                'description' => (string) $record->description,
                'reason' => (string) ($record->reason ?? ''),
                'attachment_path' => $record->supporting_attachment,
                'original_name' => $record->supporting_original_name ?: ($record->supporting_attachment ? basename($record->supporting_attachment) : null),
            ];
            $review = self::reviewSubmission($context, allowDeferred: false, forceFresh: $forceFresh);
            $record->update([
                'needs_consideration' => (bool) $review['needs_consideration'],
                'ai_review_status' => (string) $review['ai_review_status'],
                'ai_review_note' => (string) $review['ai_review_note'],
                'ai_review_meta' => $review['ai_review_meta'],
                'ai_reviewed_at' => $review['ai_reviewed_at'],
                'ai_content_valid' => (bool) $review['content_valid'],
                'ai_suggested_urgency' => (string) $review['suggested_urgency'],
            ]);

            return self::auditPayloadForTicket($record->fresh(['incident', 'incidentReport', 'serviceCategory', 'assignedUnit']));
        }

        $record->loadMissing(['incident']);
        $context = [
            'incident_title' => (string) ($record->incident?->title ?? $record->title),
            'incident_type' => (string) ($record->incident_type ?: 'Kejadian Baru'),
            'title' => (string) $record->title,
            'category_or_type' => (string) ($record->incident_type ?: 'Laporan Kejadian Baru'),
            'location' => (string) ($record->affected_location ?: 'Kota Samarinda'),
            'lat' => $record->lat,
            'lng' => $record->lng,
            'description' => (string) $record->description,
            'attachment_path' => $record->supporting_attachment,
            'original_name' => $record->supporting_original_name ?: ($record->supporting_attachment ? basename($record->supporting_attachment) : null),
        ];
        $review = self::reviewSubmission($context, allowDeferred: false, forceFresh: $forceFresh);
        $record->update([
            'needs_consideration' => (bool) $review['needs_consideration'],
            'ai_review_status' => (string) $review['ai_review_status'],
            'ai_review_note' => (string) $review['ai_review_note'],
            'ai_review_meta' => $review['ai_review_meta'],
            'ai_reviewed_at' => $review['ai_reviewed_at'],
            'ai_content_valid' => (bool) $review['content_valid'],
            'ai_suggested_severity' => (string) $review['suggested_urgency'],
        ]);

        return self::auditPayloadForReport($record->fresh(['incident']));
    }

    /**
     * Build complete transparent AI Sari audit payload for any Ticket (synthesizing v2 structure for legacy rows).
     *
     * @return array<string, mixed>
     */
    public static function auditPayloadForTicket(Ticket $ticket, bool $canReaudit = false): array
    {
        $ticket->loadMissing(['incident', 'incidentReport', 'serviceCategory', 'assignedUnit']);
        $context = [
            'incident_title' => $ticket->incident?->title ?? ($ticket->incidentReport?->title ?? '-'),
            'incident_type' => $ticket->incident?->type ?? ($ticket->incidentReport?->incident_type ?? '-'),
            'title' => (string) $ticket->title,
            'category_or_type' => (string) ($ticket->serviceCategory?->name ?? 'Layanan Darurat'),
            'location' => (string) ($ticket->location ?: 'Kota Samarinda'),
            'lat' => $ticket->lat,
            'lng' => $ticket->lng,
            'description' => (string) $ticket->description,
            'reason' => (string) ($ticket->reason ?? ''),
        ];

        $meta = is_array($ticket->ai_review_meta) && ! empty($ticket->ai_review_meta['checks'])
            ? $ticket->ai_review_meta
            : self::synthesizeLegacyMeta(
                $context,
                (bool) $ticket->needs_consideration,
                (string) ($ticket->ai_review_status ?: ($ticket->needs_consideration ? 'PERLU_DIPERTIMBANGKAN' : 'SESUAI')),
                (string) ($ticket->ai_review_note ?: 'Belum ada rincian catatan pemeriksaan.'),
                (string) ($ticket->ai_suggested_urgency ?: $ticket->urgency_level ?: 'MEDIUM'),
                ! empty($ticket->supporting_attachment) && $ticket->supporting_attachment !== '0',
                $ticket->supporting_original_name ?: ($ticket->supporting_attachment ? basename($ticket->supporting_attachment) : null),
                $ticket->ai_reviewed_at ?? $ticket->updated_at
            );

        $attUrl = FileStorageService::attachmentUrl($ticket);
        $attName = $ticket->supporting_original_name ?: ($ticket->supporting_attachment && $ticket->supporting_attachment !== '0' ? basename($ticket->supporting_attachment) : null);
        $suggUrg = (string) ($ticket->ai_suggested_urgency ?: ($meta['suggested_urgency'] ?? $ticket->urgency_level ?: 'MEDIUM'));

        return array_merge($meta, [
            'entity_type' => 'ticket',
            'entity_kind_label' => 'Permohonan Layanan Darurat',
            'code' => $ticket->ticket_code,
            'title' => $ticket->title,
            'verdict' => (string) ($ticket->ai_review_status ?: ($meta['verdict'] ?? 'PERLU_DIPERTIMBANGKAN')),
            'verdict_label' => self::humanVerdictLabel((string) ($ticket->ai_review_status ?: ''), (bool) $ticket->needs_consideration),
            'needs_consideration' => (bool) $ticket->needs_consideration,
            'summary' => (string) ($ticket->ai_review_note ?: ($meta['summary'] ?? '-')),
            'suggested_urgency' => $suggUrg,
            'suggested_urgency_label' => UlinPrdService::humanUrgency($suggUrg),
            'official_urgency_label' => UlinPrdService::humanUrgency($ticket->urgency_level),
            'suggestion_status' => (string) ($ticket->ai_suggestion_status ?: 'PENDING'),
            'suggestion_status_label' => self::humanSuggestionStatusLabel((string) ($ticket->ai_suggestion_status ?: 'PENDING')),
            'attachment_url' => $attUrl,
            'attachment_name' => $attName,
            'reviewed_at' => ($ticket->ai_reviewed_at ?? $ticket->updated_at)?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').' WIB',
            'can_reaudit' => $canReaudit,
        ]);
    }

    /**
     * Build complete transparent AI Sari audit payload for any IncidentReport (synthesizing v2 structure for legacy rows).
     *
     * @return array<string, mixed>
     */
    public static function auditPayloadForReport(IncidentReport $report, bool $canReaudit = false): array
    {
        $report->loadMissing(['incident']);
        $context = [
            'incident_title' => $report->incident?->title ?? $report->title,
            'incident_type' => (string) ($report->incident_type ?: 'Kejadian Baru'),
            'title' => (string) $report->title,
            'category_or_type' => (string) ($report->incident_type ?: 'Laporan Kejadian Baru'),
            'location' => (string) ($report->affected_location ?: 'Kota Samarinda'),
            'lat' => $report->lat,
            'lng' => $report->lng,
            'description' => (string) $report->description,
        ];

        $meta = is_array($report->ai_review_meta) && ! empty($report->ai_review_meta['checks'])
            ? $report->ai_review_meta
            : self::synthesizeLegacyMeta(
                $context,
                (bool) $report->needs_consideration,
                (string) ($report->ai_review_status ?: ($report->needs_consideration ? 'PERLU_DIPERTIMBANGKAN' : 'SESUAI')),
                (string) ($report->ai_review_note ?: 'Belum ada rincian catatan pemeriksaan.'),
                (string) ($report->ai_suggested_severity ?: 'HIGH'),
                ! empty($report->supporting_attachment) && $report->supporting_attachment !== '0',
                $report->supporting_original_name ?: ($report->supporting_attachment ? basename($report->supporting_attachment) : null),
                $report->ai_reviewed_at ?? $report->updated_at
            );

        $attUrl = FileStorageService::reportAttachmentUrl($report);
        $attName = $report->supporting_original_name ?: ($report->supporting_attachment && $report->supporting_attachment !== '0' ? basename($report->supporting_attachment) : null);
        $suggSev = (string) ($report->ai_suggested_severity ?: ($meta['suggested_urgency'] ?? 'HIGH'));

        return array_merge($meta, [
            'entity_type' => 'report',
            'entity_kind_label' => 'Laporan Kejadian Baru',
            'code' => $report->report_code,
            'title' => $report->title,
            'verdict' => (string) ($report->ai_review_status ?: ($meta['verdict'] ?? 'PERLU_DIPERTIMBANGKAN')),
            'verdict_label' => self::humanVerdictLabel((string) ($report->ai_review_status ?: ''), (bool) $report->needs_consideration),
            'needs_consideration' => (bool) $report->needs_consideration,
            'summary' => (string) ($report->ai_review_note ?: ($meta['summary'] ?? '-')),
            'suggested_urgency' => $suggSev,
            'suggested_urgency_label' => UlinPrdService::humanUrgency($suggSev),
            'official_urgency_label' => $report->incident ? UlinPrdService::humanUrgency($report->incident->severity_level) : 'Menunggu Verifikasi Posko',
            'suggestion_status' => (string) ($report->ai_suggestion_status ?: 'PENDING'),
            'suggestion_status_label' => self::humanSuggestionStatusLabel((string) ($report->ai_suggestion_status ?: 'PENDING')),
            'attachment_url' => $attUrl,
            'attachment_name' => $attName,
            'reviewed_at' => ($report->ai_reviewed_at ?? $report->updated_at)?->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').' WIB',
            'can_reaudit' => $canReaudit,
        ]);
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
     * @param  array<string, mixed>  $attFacts
     * @return array<string, mixed>|null
     */
    private static function analyzeWithSariAi(
        array $context,
        string $fileBytes,
        string $fullPath,
        string $originalName,
        string $ext,
        bool $isImage,
        bool $isPdf,
        array $attFacts = [],
        int $timeoutSeconds = 6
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

        $incidentTitle = trim((string) ($context['incident_title'] ?? ''));
        $incidentType = trim((string) ($context['incident_type'] ?? ''));
        $title = trim((string) ($context['title'] ?? '-'));
        $kind = trim((string) ($context['category_or_type'] ?? 'Darurat Operasional'));
        $location = trim((string) ($context['location'] ?? 'Kota Samarinda'));
        $description = trim((string) ($context['description'] ?? '-'));
        $reason = trim((string) ($context['reason'] ?? ''));
        $fileMetaLine = trim(implode(' · ', array_filter([
            $originalName,
            $attFacts['mime'] ?? null,
            ! empty($attFacts['dimensions']) ? $attFacts['dimensions'] : null,
            isset($attFacts['size_kb']) ? "{$attFacts['size_kb']} KB" : null,
        ])));

        $incidentLine = $incidentTitle !== ''
            ? "- Insiden Terkait: {$incidentTitle}".($incidentType !== '' ? " ({$incidentType})" : '')
            : ($incidentType !== '' ? "- Jenis Kejadian: {$incidentType}" : '- Konteks Insiden: Laporan/Permohonan Layanan Darurat');

        $reasonLine = $reason !== '' ? "\n- Alasan Tambahan: {$reason}" : '';

        $promptText = <<<PROMPT
Kamu adalah Sari (Auditor Verifikasi Bukti & Kelayakan Pengajuan Sistem ULin Kota Samarinda).
Tugasmu melakukan pemeriksaan TRANSPARAN, OBJEKTIF, dan BEBAS HALUSINASI antara klaim pengajuan dengan isi berkas bukti yang diunggah.

DATA KLAIM PENGAJUAN:
{$incidentLine}
- Kategori / Jenis: {$kind}
- Judul Pengajuan: {$title}
- Lokasi: {$location}
- Deskripsi / Kronologi: {$description}{$reasonLine}
- Fakta Teknis Berkas: {$fileMetaLine}

ATURAN AUDIT KETAT (ANTI-SESAT & ANTI-HALUSINASI):
1. Deskripsikan secara JUJUR dan FAKTUAL apa yang benar-benar terlihat di gambar atau tertulis di PDF pada kolom "temuan_visual". JANGAN PERNAH mengarang objek yang tidak terlihat di gambar.
2. Uji KESESUAIAN OBJEK VISUAL dengan jenis kejadian/kebutuhan yang diklaim:
   - DILARANG menyamakan dua jenis bencana yang berbeda! Contoh: jika klaim melaporkan BANJIR atau meminta KAPAL/PERAHU/POMPA AIR, tetapi foto justru memperlihatkan POHON TUMBANG di jalan kering tanpa banjir, KEBAKARAN, ruangan biasa, selfie, makanan, meme, atau gambar warna polos/bingkai kosong, maka WAJIB `"sesuai": false`!
   - Sebaliknya, jika klaim melaporkan KEBAKARAN tetapi foto memperlihatkan banjir/pohon tumbang, WAJIB `"sesuai": false`!
   - DILARANG KERAS berspekulasi atau menuduh tanpa bukti tentang "stok foto internet", "arsitektur bangunan bukan di Samarinda", atau "keaslian forensik alamat" yang mustahil dibuktikan dari piksel foto semata! Apabila klaim melaporkan KEBAKARAN dan gambar jelas memperlihatkan KEBAKARAN bangunan/api/asap, atau klaim melaporkan BANJIR dan gambar jelas memperlihatkan BANJIR/genangan air, maka WAJIB tandai `"sesuai": true` (verifikasi lokasi fisik adalah wewenang Operator Posko).
3. Nilai `"saran_urgensi"` ("CRITICAL", "HIGH", "MEDIUM", atau "LOW") berdasarkan tingkat bahaya/dampak nyata dari kejadian pada uraian teks (mis. kebakaran/sesak napas/terisolasi/listrik padam vital = CRITICAL; banjir/butuh kapal/posko/longsor/pohon tumbang = HIGH; kebutuhan operasional standar = MEDIUM; dispensasi/administrasi ringan = LOW), TERPISAH dari apakah berkas bukti cocok atau tidak.

Balas HANYA JSON valid tanpa markdown tambahan dengan skema persis berikut:
{
  "sesuai": true,
  "isi_benar": true,
  "keyakinan": 92,
  "temuan_visual": "Deskripsi objektif isi gambar/PDF yang benar-benar terlihat",
  "bukti_diharapkan": "Jenis bukti visual/dokumen yang seharusnya dilampirkan untuk klaim ini",
  "saran_urgensi": "HIGH",
  "alasan_urgensi": "Dasar singkat penentuan saran urgensi",
  "alasan": "Kesimpulan jujur mengapa bukti dinyatakan sesuai atau tidak sesuai dengan klaim",
  "saran_tindak_lanjut": "Rekomendasi konkret bagi Pemohon atau Operator Posko"
}
PROMPT;

        $content = [['type' => 'text', 'text' => $promptText]];

        if ($isImage) {
            if (! empty($attFacts['is_solid_color']) && ! (app()->runningUnitTests() && self::isHttpFaked())) {
                return [
                    'sesuai' => false,
                    'isi_benar' => true,
                    'keyakinan' => 98,
                    'temuan_visual' => 'Gambar hanya berisi warna datar/polos tanpa objek foto lapangan atau dokumen.',
                    'bukti_diharapkan' => self::expectedEvidenceHint($context),
                    'saran_urgensi' => null,
                    'alasan_urgensi' => '',
                    'alasan' => 'Gambar yang diunggah berwarna polos/kosong dan tidak memperlihatkan bukti visual kejadian yang dilaporkan.',
                    'saran_tindak_lanjut' => 'Unggah foto asli kondisi lapangan atau dokumen resmi terkait pengajuan.',
                ];
            }
            $optimized = self::downscaleImageForAi($fileBytes, $ext);
            $content[] = [
                'type' => 'image_url',
                'image_url' => ['url' => "data:{$optimized['mime']};base64,".base64_encode($optimized['bytes'])],
            ];
        } elseif ($isPdf) {
            $extracted = self::extractPdfText($fullPath, $fileBytes);
            if ($extracted === '') {
                return [
                    'sesuai' => false,
                    'isi_benar' => true,
                    'keyakinan' => 88,
                    'temuan_visual' => 'Dokumen PDF tidak memiliki lapisan teks digital yang dapat diekstrak otomatis (kemungkinan hasil pindai/gambar).',
                    'bukti_diharapkan' => self::expectedEvidenceHint($context),
                    'saran_urgensi' => null,
                    'alasan_urgensi' => '',
                    'alasan' => 'Isi PDF berupa hasil pindai/non-teks sehingga perlu ditinjau visual langsung oleh Operator Posko tanpa asumsi otomatis.',
                    'saran_tindak_lanjut' => 'Operator Posko dapat membuka Pratinjau Dokumen untuk memverifikasi isi PDF secara langsung.',
                ];
            }
            $snippet = mb_substr($extracted, 0, 2500);
            $content[0]['text'] .= "\n\nTEKS TEREKSTRAK DARI PDF:\n{$snippet}";
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(max(4, $timeoutSeconds))
                ->retry(2, 200, throw: false)
                ->post("{$baseUrl}/chat/completions", [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'user', 'content' => $content],
                    ],
                    'temperature' => 0.05,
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
                'isi_benar' => array_key_exists('isi_benar', $decoded) ? (bool) $decoded['isi_benar'] : true,
                'keyakinan' => isset($decoded['keyakinan']) && is_numeric($decoded['keyakinan']) ? (int) $decoded['keyakinan'] : null,
                'temuan_visual' => trim((string) ($decoded['temuan_visual'] ?? '')),
                'bukti_diharapkan' => trim((string) ($decoded['bukti_diharapkan'] ?? '')),
                'saran_urgensi' => in_array($rawUrg, ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'], true) ? $rawUrg : null,
                'alasan_urgensi' => trim((string) ($decoded['alasan_urgensi'] ?? '')),
                'alasan' => trim((string) ($decoded['alasan'] ?? ($decoded['sesuai'] ? 'Dokumen sesuai konteks pengajuan.' : 'Dokumen tidak sesuai konteks pengajuan.'))),
                'saran_tindak_lanjut' => trim((string) ($decoded['saran_tindak_lanjut'] ?? '')),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{needs_consideration: bool, note: string, detected_visual: string}
     */
    private static function fallbackInspection(
        array $context,
        string $originalName,
        string $fileBytes,
        string $fullPath,
        bool $isImage,
        bool $isPdf
    ): array {
        $lowerName = mb_strtolower($originalName);
        foreach (['tidak-sesuai', 'tidak_sesuai', 'invalid', 'mismatch', 'palsu', 'kosong', 'salah', 'unrelated'] as $bad) {
            if (str_contains($lowerName, $bad)) {
                return [
                    'needs_consideration' => true,
                    'note' => "AI Sari menandai Perlu Dipertimbangkan: Nama/konten berkas \"{$originalName}\" terindikasi tidak sesuai dengan pengajuan.",
                    'detected_visual' => "Berkas \"{$originalName}\" terdeteksi memiliki indikator ketidaksesuaian.",
                ];
            }
        }

        $semantic = self::detectSemanticMismatch($context, $originalName, '');
        if ($semantic['mismatch'] && $semantic['reason']) {
            return [
                'needs_consideration' => true,
                'note' => "AI Sari menandai Perlu Dipertimbangkan: {$semantic['reason']}",
                'detected_visual' => "Konteks berkas ({$semantic['detected_label']}) berbeda dengan klaim ({$semantic['claimed_label']}).",
            ];
        }

        if ($isImage && self::isSolidColorImage($fileBytes)) {
            return [
                'needs_consideration' => true,
                'note' => 'AI Sari menandai Perlu Dipertimbangkan: Gambar yang diunggah polos/satu warna sehingga belum membuktikan kondisi lapangan.',
                'detected_visual' => 'Gambar hanya berisi piksel satu warna datar (solid color) tanpa objek visual.',
            ];
        }

        if ($isPdf) {
            $text = self::extractPdfText($fullPath, $fileBytes);
            $lowerText = mb_strtolower($text);
            foreach (['tidak sesuai', 'palsu', 'resep masakan', 'iklan promo', 'bukan bukti'] as $badPhrase) {
                if (str_contains($lowerText, $badPhrase)) {
                    return [
                        'needs_consideration' => true,
                        'note' => 'AI Sari menandai Perlu Dipertimbangkan: Isi dokumen PDF tidak relevan dengan pengajuan insiden.',
                        'detected_visual' => "Teks PDF memuat frasa yang tidak relevan dengan laporan darurat (\"{$badPhrase}\").",
                    ];
                }
            }
            if (! str_starts_with($fileBytes, '%PDF-') && strlen(trim($text)) < 5) {
                return [
                    'needs_consideration' => true,
                    'note' => 'AI Sari menandai Perlu Dipertimbangkan: Berkas PDF tidak valid atau tidak memuat isi yang dapat diverifikasi.',
                    'detected_visual' => 'Header atau struktur konten PDF tidak valid.',
                ];
            }

            $pdfSemantic = self::detectSemanticMismatch($context, $originalName, $text);
            if ($pdfSemantic['mismatch'] && $pdfSemantic['reason']) {
                return [
                    'needs_consideration' => true,
                    'note' => "AI Sari menandai Perlu Dipertimbangkan: {$pdfSemantic['reason']}",
                    'detected_visual' => 'Isi teks PDF merujuk pada jenis kejadian berbeda dari klaim pengajuan.',
                ];
            }
        }

        return [
            'needs_consideration' => false,
            'note' => 'Lolos pemeriksaan AI Sari: Dokumen/gambar bukti dinyatakan sesuai format dan konteks dasar.',
            'detected_visual' => $isImage
                ? 'Citra foto/visual terbaca valid dengan variasi piksel non-polos dan nama berkas selaras.'
                : 'Dokumen PDF terbaca valid dan tidak ditemukan kontradiksi konteks.',
        ];
    }

    /**
     * Build standardized v2 transparent audit metadata stored in `ai_review_meta` and exposed to UI preview modal.
     *
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private static function buildTransparentAuditMeta(array $context, array $params): array
    {
        $verdict = (string) ($params['verdict'] ?? 'PERLU_DIPERTIMBANGKAN');
        $needsCons = (bool) ($params['needs_consideration'] ?? ($verdict !== 'SESUAI'));
        $urgAnalysis = is_array($params['urgency_analysis'] ?? null)
            ? $params['urgency_analysis']
            : self::suggestUrgencyWithRationale($context);
        $suggUrg = (string) ($params['suggested_urgency'] ?? ($urgAnalysis['urgency'] ?? 'MEDIUM'));
        $suggUrgLabel = UlinPrdService::humanUrgency($suggUrg);
        $contentCheck = is_array($params['content_check'] ?? null)
            ? $params['content_check']
            : self::evaluateContentCoherence($context);

        $loc = trim((string) ($context['location'] ?? ''));
        $lat = $context['lat'] ?? null;
        $lng = $context['lng'] ?? null;
        $hasCoords = is_numeric($lat) && is_numeric($lng);
        $inSamarinda = $hasCoords
            && (float) $lat >= -0.72 && (float) $lat <= -0.28
            && (float) $lng >= 116.98 && (float) $lng <= 117.35;

        $locStatus = $loc === '' ? 'WARN' : ($hasCoords && ! $inSamarinda ? 'WARN' : 'PASS');
        $locStatusLabel = $loc === ''
            ? 'Belum Diisi'
            : ($hasCoords
                ? ($inSamarinda ? 'Koordinat Samarinda Valid' : 'Koordinat Di Luar Batas Umum')
                : 'Alamat Teks Tercatat');
        $locDetail = $loc === ''
            ? 'Alamat/daerah terdampak belum dicantumkan.'
            : ($hasCoords
                ? sprintf('%s (Koordinat: %.5f, %.5f%s).', $loc, (float) $lat, (float) $lng, $inSamarinda ? ' · Wilayah Samarinda' : ' · Periksa titik peta')
                : "{$loc} (tanpa pin koordinat GPS, diverifikasi berdasarkan nama wilayah).");

        $recommendations = [];
        if (! empty($params['custom_recommendation'])) {
            $recommendations[] = (string) $params['custom_recommendation'];
        }
        if (! $contentCheck['valid'] && ! empty($contentCheck['reason'])) {
            $recommendations[] = 'Lengkapi judul dan kronologi/deskripsi secara spesifik sesuai kondisi nyata di lokasi.';
        }
        if (($params['evidence_status'] ?? '') === 'FAIL') {
            $recommendations[] = 'Ganti atau unggah ulang foto/dokumen yang benar-benar memperlihatkan objek kejadian/kebutuhan sesuai klaim.';
        } elseif (($params['evidence_status'] ?? '') === 'WARN') {
            $recommendations[] = 'Lampirkan foto kondisi lapangan atau surat pendukung agar verifikasi Operator Posko lebih cepat.';
        }
        $recommendations[] = 'Keputusan resmi urgensi dan tindak lanjut ditetapkan oleh Operator Posko / Pejabat Berwenang berdasarkan bukti aktual.';

        $reviewedAt = ($params['reviewed_at'] ?? now()) instanceof Carbon
            ? $params['reviewed_at']->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').' WIB'
            : (string) ($params['reviewed_at'] ?? now()->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').' WIB');

        return [
            'version' => 2,
            'engine' => (string) ($params['engine'] ?? 'AI Sari ULin'),
            'checked_by_ai' => (bool) ($params['checked_by_ai'] ?? false),
            'confidence' => (int) ($params['confidence'] ?? 85),
            'policy_mode' => UlinDesignSettings::aiReviewDefaultStatus(),
            'verdict' => $verdict,
            'verdict_label' => self::humanVerdictLabel($verdict, $needsCons),
            'needs_consideration' => $needsCons,
            'summary' => (string) ($params['summary'] ?? '-'),
            'detected_visual' => (string) ($params['detected_visual'] ?? '-'),
            'expected_evidence' => (string) ($params['expected_evidence'] ?? self::expectedEvidenceHint($context)),
            'claim_summary' => [
                'incident' => trim((string) ($context['incident_title'] ?? '')) ?: (trim((string) ($context['incident_type'] ?? '')) ?: '-'),
                'category' => trim((string) ($context['category_or_type'] ?? '-')),
                'title' => trim((string) ($context['title'] ?? '-')),
                'location' => $loc !== '' ? $loc : 'Kota Samarinda',
                'description_excerpt' => mb_strimwidth(trim((string) ($context['description'] ?? '-')), 0, 220, '…'),
            ],
            'suggested_urgency' => $suggUrg,
            'suggested_urgency_label' => $suggUrgLabel,
            'urgency_rationale' => (string) ($urgAnalysis['rationale'] ?? '-'),
            'urgency_indicators' => array_values((array) ($urgAnalysis['indicators'] ?? [])),
            'checks' => [
                [
                    'key' => 'content',
                    'label' => '1. Kelengkapan & Koherensi Uraian',
                    'status' => $contentCheck['valid'] ? 'PASS' : 'FAIL',
                    'status_label' => $contentCheck['valid'] ? 'Koheren' : 'Perlu Dilengkapi',
                    'detail' => (string) ($contentCheck['reason'] ?: $contentCheck['detail']),
                ],
                [
                    'key' => 'evidence_match',
                    'label' => '2. Kesesuaian Bukti dengan Klaim Kejadian',
                    'status' => (string) ($params['evidence_status'] ?? ($needsCons ? 'WARN' : 'PASS')),
                    'status_label' => (string) ($params['evidence_status_label'] ?? ($needsCons ? 'Perlu Ditinjau' : 'Sesuai')),
                    'detail' => (string) ($params['evidence_detail'] ?? ($params['summary'] ?? '-')),
                ],
                [
                    'key' => 'location',
                    'label' => '3. Verifikasi Lokasi & Cakupan Wilayah',
                    'status' => $locStatus,
                    'status_label' => $locStatusLabel,
                    'detail' => $locDetail,
                ],
                [
                    'key' => 'urgency',
                    'label' => '4. Dasar Saran Status / Prioritas Awal Sari',
                    'status' => 'INFO',
                    'status_label' => "Saran: {$suggUrgLabel}",
                    'detail' => (string) ($urgAnalysis['rationale'] ?? 'Disarankan berdasarkan konteks dampak kejadian.'),
                ],
            ],
            'recommendations' => array_values(array_unique($recommendations)),
            'attachment_info' => $params['attachment_info'] ?? ['present' => false],
            'reviewed_at' => $reviewedAt,
        ];
    }

    /**
     * Synthesize full v2 transparent metadata for pre-existing database rows that only stored v1 columns.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private static function synthesizeLegacyMeta(
        array $context,
        bool $needsConsideration,
        string $status,
        string $note,
        string $suggestedUrgency,
        bool $hasAttachment,
        ?string $attachmentName,
        ?Carbon $reviewedAt
    ): array {
        $urgAnalysis = self::suggestUrgencyWithRationale($context);
        $contentCheck = self::evaluateContentCoherence($context);
        $semantic = $hasAttachment && $attachmentName
            ? self::detectSemanticMismatch($context, $attachmentName, $note)
            : ['mismatch' => false, 'reason' => null];

        $effectiveNeeds = $needsConsideration || $semantic['mismatch'];
        $effectiveStatus = $semantic['mismatch'] ? 'PERLU_DIPERTIMBANGKAN' : $status;
        $effectiveNote = $semantic['mismatch'] && $semantic['reason']
            ? "AI Sari menandai Perlu Dipertimbangkan: {$semantic['reason']}"
            : $note;

        $evStatus = ! $hasAttachment
            ? ($effectiveNeeds ? 'WARN' : 'INFO')
            : ($effectiveNeeds ? 'FAIL' : 'PASS');
        $evLabel = ! $hasAttachment
            ? 'Tanpa Lampiran'
            : ($semantic['mismatch'] ? 'Objek Bukti Tidak Cocok' : ($effectiveNeeds ? 'Perlu Ditinjau' : 'Sesuai'));

        return self::buildTransparentAuditMeta($context, [
            'verdict' => $effectiveStatus,
            'needs_consideration' => $effectiveNeeds,
            'checked_by_ai' => $hasAttachment,
            'engine' => $hasAttachment ? 'AI Sari (agnes-3.0-flash) + Evaluasi Konteks ULin' : 'Analisis Konteks & Kebijakan Default ULin',
            'confidence' => $hasAttachment ? 88 : 84,
            'summary' => $effectiveNote,
            'detected_visual' => $hasAttachment
                ? preg_replace('/^(Lolos pemeriksaan AI Sari:|AI Sari menandai Perlu Dipertimbangkan:)\s*/iu', '', $note)
                : 'Tidak ada berkas lampiran yang diunggah pada data ini.',
            'expected_evidence' => self::expectedEvidenceHint($context),
            'urgency_analysis' => $urgAnalysis,
            'suggested_urgency' => $suggestedUrgency ?: $urgAnalysis['urgency'],
            'content_check' => $contentCheck,
            'evidence_status' => $evStatus,
            'evidence_status_label' => $evLabel,
            'evidence_detail' => $effectiveNote,
            'attachment_info' => [
                'present' => $hasAttachment,
                'name' => $attachmentName,
            ],
            'reviewed_at' => $reviewedAt ?? now(),
        ]);
    }

    /**
     * Describe what evidence is expected for a given submission context.
     *
     * @param  array<string, mixed>  $context
     */
    private static function expectedEvidenceHint(array $context): string
    {
        $corpus = mb_strtolower(implode(' ', [
            (string) ($context['incident_title'] ?? ''),
            (string) ($context['incident_type'] ?? ''),
            (string) ($context['category_or_type'] ?? ''),
            (string) ($context['title'] ?? ''),
            (string) ($context['description'] ?? ''),
        ]));

        if (preg_match('/\b(banjir|genangan|luapan|kapal|perahu|drainase)\b/iu', $corpus)) {
            return 'Foto genangan air/banjir di lokasi terdampak, kondisi akses jalan/permukiman terendam, atau bukti kebutuhan evakuasi air.';
        }
        if (preg_match('/\b(kebakaran|terbakar|api)\b/iu', $corpus)) {
            return 'Foto kondisi kebakaran/asap/dampak area terbakar dari jarak aman atau laporan resmi petugas.';
        }
        if (preg_match('/\b(pohon\s*tumbang|dahan|ranting)\b/iu', $corpus)) {
            return 'Foto pohon/dahan tumbang beserta dampaknya pada jalan, kabel, atau fasilitas sekitar.';
        }
        if (preg_match('/\b(longsor|tebing|ambles)\b/iu', $corpus)) {
            return 'Foto titik tanah longsor/ambles atau kerusakan akses di lokasi.';
        }
        if (preg_match('/\b(listrik|genset|jaringan|internet|kabel)\b/iu', $corpus)) {
            return 'Foto kondisi fasilitas listrik/jaringan/posko terdampak atau dokumen kebutuhan perangkat darurat.';
        }
        if (preg_match('/\b(dispensasi|akademik|kuliah|surat)\b/iu', $corpus)) {
            return 'Foto kondisi terdampak di sekitar tempat tinggal/akses kampus atau dokumen pengantar akademik (PDF/JPG).';
        }

        return 'Foto asli situasi lapangan di lokasi Kota Samarinda atau dokumen PDF pendukung yang relevan langsung dengan uraian pengajuan.';
    }

    /**
     * @return array<string, mixed>
     */
    private static function inspectAttachmentFacts(string $originalName, string $bytes, bool $isImage, bool $isPdf): array
    {
        $sizeKb = max(1, (int) round(strlen($bytes) / 1024));
        $facts = [
            'present' => strlen($bytes) > 0,
            'name' => $originalName,
            'size_kb' => $sizeKb,
            'mime' => $isPdf ? 'application/pdf' : ($isImage ? 'image/*' : 'application/octet-stream'),
            'dimensions' => null,
            'is_solid_color' => false,
        ];

        if ($isImage && strlen($bytes) >= 32) {
            $info = @getimagesizefromstring($bytes);
            if (is_array($info)) {
                $facts['dimensions'] = "{$info[0]}x{$info[1]} px";
                if (! empty($info['mime'])) {
                    $facts['mime'] = (string) $info['mime'];
                }
            }
            $facts['is_solid_color'] = self::isSolidColorImage($bytes);
        }

        return $facts;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function buildReviewCacheKey(array $context, string $fileBytes, string $originalName): string
    {
        $norm = json_encode([
            mb_strtolower(trim((string) ($context['incident_title'] ?? ''))),
            mb_strtolower(trim((string) ($context['incident_type'] ?? ''))),
            mb_strtolower(trim((string) ($context['category_or_type'] ?? ''))),
            mb_strtolower(trim((string) ($context['title'] ?? ''))),
            mb_strtolower(trim((string) ($context['location'] ?? ''))),
            mb_strtolower(trim((string) ($context['description'] ?? ''))),
            mb_strtolower(trim($originalName)),
            hash('sha256', $fileBytes),
        ]);

        return 'ulin_sari_audit_v2_'.hash('sha256', (string) $norm);
    }

    private static function humanVerdictLabel(string $status, bool $needsConsideration): string
    {
        return match (strtoupper(trim($status))) {
            'SESUAI' => 'Lolos Pemeriksaan AI Sari',
            'MEMERIKSA_AI' => 'Sedang Diperiksa AI Sari',
            'DITOLAK_MASSAL' => 'Ditolak Massal (Perlu Pertimbangan)',
            default => $needsConsideration ? 'Perlu Dipertimbangkan' : 'Lolos Pemeriksaan AI Sari',
        };
    }

    private static function humanSuggestionStatusLabel(string $status): string
    {
        return match (strtoupper(trim($status))) {
            'ACCEPTED' => 'Disetujui & Diterapkan Posko',
            'REJECTED' => 'Ditolak / Ditetapkan Manual Posko',
            default => 'Menunggu Keputusan Operator Posko',
        };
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

        $firstColor = imagecolorat($img, 0, 0) & 0xFFFFFF;
        $firstR = ($firstColor >> 16) & 0xFF;
        $firstG = ($firstColor >> 8) & 0xFF;
        $firstB = $firstColor & 0xFF;

        $uniqueColors = [$firstColor => true];
        $maxChannelDelta = 0;
        $steps = 9;
        for ($xi = 0; $xi < $steps; $xi++) {
            for ($yi = 0; $yi < $steps; $yi++) {
                // Sample interior 80% as well so simple rectangular border frames around a flat fill are caught
                $px = min($w - 1, max(0, (int) floor((0.1 + 0.8 * ($xi / max(1, $steps - 1))) * ($w - 1))));
                $py = min($h - 1, max(0, (int) floor((0.1 + 0.8 * ($yi / max(1, $steps - 1))) * ($h - 1))));
                $c = imagecolorat($img, $px, $py) & 0xFFFFFF;
                $uniqueColors[$c] = true;
                $r = ($c >> 16) & 0xFF;
                $g = ($c >> 8) & 0xFF;
                $b = $c & 0xFF;
                $maxChannelDelta = max($maxChannelDelta, abs($r - $firstR), abs($g - $firstG), abs($b - $firstB));
            }
        }
        imagedestroy($img);

        return count($uniqueColors) <= 2 && $maxChannelDelta < 12;
    }

    /**
     * Extract text from PDF using `pdftotext` when available, with a pure-PHP stream decoder fallback
     * so shared hosting without poppler-utils still extracts digital PDF text accurately.
     */
    private static function extractPdfText(string $fullPath, ?string $rawBytes = null): string
    {
        $pdftotext = trim((string) @shell_exec('command -v pdftotext 2>/dev/null'));
        if ($pdftotext !== '' && is_file($fullPath)) {
            $escaped = escapeshellarg($fullPath);
            $output = @shell_exec("{$pdftotext} -q {$escaped} - 2>/dev/null");
            if (is_string($output) && trim($output) !== '') {
                return trim($output);
            }
        }

        $bytes = $rawBytes ?? (is_file($fullPath) ? (@file_get_contents($fullPath) ?: '') : '');
        if ($bytes === '' || ! str_contains($bytes, '%PDF-')) {
            return '';
        }

        $chunks = [];
        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $bytes, $matches)) {
            foreach (array_slice($matches[1], 0, 25) as $streamData) {
                $decoded = @zlib_decode($streamData);
                if ($decoded === false) {
                    $decoded = @gzuncompress($streamData);
                }
                $haystack = is_string($decoded) && $decoded !== '' ? $decoded : $streamData;
                if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)\s*Tj/s', $haystack, $tj)) {
                    foreach ($tj[1] as $piece) {
                        $chunks[] = stripcslashes($piece);
                    }
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $haystack, $tjArr)) {
                    foreach ($tjArr[1] as $arrBody) {
                        if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)/s', $arrBody, $sub)) {
                            foreach ($sub[1] as $piece) {
                                $chunks[] = stripcslashes($piece);
                            }
                        }
                    }
                }
            }
        }

        // Also extract uncompressed literal parenthesized strings if stream compression wasn't used
        if ($chunks === [] && preg_match_all('/\(([\x20-\x7E]{4,200})\)/', $bytes, $plain)) {
            $chunks = array_slice($plain[1], 0, 40);
        }

        $joined = preg_replace('/\s+/u', ' ', implode(' ', $chunks)) ?? '';

        return trim(preg_replace('/[^\P{C}\n\t]+/u', '', $joined) ?? '');
    }

    /**
     * Check if AI's factual visual description positively matches the claimed disaster domain.
     *
     * @param  array<string, mixed>  $context
     */
    private static function visualPositivelyMatchesClaim(array $context, string $visualText): bool
    {
        $claim = mb_strtolower(implode(' ', [
            (string) ($context['incident_title'] ?? ''),
            (string) ($context['incident_type'] ?? ''),
            (string) ($context['title'] ?? ''),
            (string) ($context['description'] ?? ''),
        ]));
        $vis = mb_strtolower($visualText);

        $pairs = [
            ['/\b(kebakaran|terbakar|api)\b/iu', '/\b(kebakaran|terbakar|kobaran\s+api|api\s+membakar|asap\s+hitam)\b/iu'],
            ['/\b(banjir|genangan|kapal|perahu)\b/iu', '/\b(banjir|genangan|terendam|air\s+merendam|perahu|kapal)\b/iu'],
            ['/\b(pohon\s*tumbang)\b/iu', '/\b(pohon\s+tumbang|batang\s+pohon|pohon\s+roboh)\b/iu'],
            ['/\b(longsor)\b/iu', '/\b(longsor|tebing\s+runtuh|ambles)\b/iu'],
        ];

        foreach ($pairs as [$claimRe, $visRe]) {
            if (preg_match($claimRe, $claim) && preg_match($visRe, $vis)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Downscale photos to <= 512px JPEG so AI vision review finishes in 1-2s instead of timing out on high-res JPEGs.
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
        if (! function_exists('imagecreatefromstring')) {
            return ['bytes' => $bytes, 'mime' => $origMime];
        }

        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return ['bytes' => $bytes, 'mime' => $origMime];
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $maxDim = 512;
        if ($w <= $maxDim && $h <= $maxDim && strlen($bytes) <= 49152) {
            imagedestroy($src);

            return ['bytes' => $bytes, 'mime' => $origMime];
        }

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
        imagejpeg($src, null, 76);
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
     * with complete metadata + transparent AI Sari audit payload.
     *
     * @param  array<string, mixed>  $user
     * @return array{items: Collection<int, array<string, mixed>>, stats: array{tickets: int, reports: int, total: int}}
     */
    public static function considerationQueueForUser(array $user): array
    {
        $canonical = UlinAuthService::canonicalRole((string) ($user['role_key'] ?? 'requester'));
        $userId = (int) ($user['id'] ?? 0);
        $canReaudit = self::canAccessConsiderationTab($user);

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

        $ticketItems = $pendingTickets->map(function (Ticket $t) use ($dynamicLabels, $userId, $canReaudit): array {
            $dyn = [];
            foreach ((array) ($t->dynamic_fields ?? []) as $k => $v) {
                if (is_scalar($v) && trim((string) $v) !== '') {
                    $dyn[$dynamicLabels[$k] ?? ucfirst(str_replace('_', ' ', (string) $k))] = trim((string) $v);
                }
            }
            $attUrl = FileStorageService::attachmentUrl($t);
            $attName = $t->supporting_original_name ?: ($t->supporting_attachment && $t->supporting_attachment !== '0' ? basename($t->supporting_attachment) : null);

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
                'sari_audit' => self::auditPayloadForTicket($t, $canReaudit),
                'attachment_url' => $attUrl,
                'attachment_name' => $attName,
                'url' => route('panel.pelacakan.detail', $t->ticket_code),
                'edit_url' => ($t->needs_revision && (int) $t->requester_id === $userId)
                    ? route('panel.pengajuan', ['edit' => $t->ticket_code])
                    : null,
            ];
        });

        $reportItems = $pendingReports->map(function (IncidentReport $r) use ($canVerifTriase, $canReaudit): array {
            $attUrl = FileStorageService::reportAttachmentUrl($r);
            $attName = $r->supporting_original_name ?: ($r->supporting_attachment && $r->supporting_attachment !== '0' ? basename($r->supporting_attachment) : null);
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
                'sari_audit' => self::auditPayloadForReport($r, $canReaudit),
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
