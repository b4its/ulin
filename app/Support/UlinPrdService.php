<?php

namespace App\Support;

use App\Enums\TicketSubStatus;
use App\Models\ApprovalMatrix;
use App\Models\Incident;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\TicketEvidence;
use App\Models\TicketLog;
use App\Models\Unit;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\SlaService;
use App\Services\TicketWorkflowService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class UlinPrdService
{
    public const STATUS_LABELS = [
        'OPEN' => 'Menunggu Triase',
        'IN_APPROVAL' => 'Dalam Persetujuan',
        'QUEUED' => 'Siap Dikerjakan Unit',
        'IN_PROGRESS' => 'Sedang Dikerjakan',
        'VERIFICATION' => 'Menunggu Konfirmasi',
        'CLOSED' => 'Selesai',
        'REJECTED' => 'Ditolak',
        'CANCELLED' => 'Dibatalkan',
        'DRAFT' => 'Draf',
        'SUBMITTED' => 'Baru Diajukan',
        'TRIAGE' => 'Pemeriksaan Posko',
        'PENDING_APPROVAL_L1' => 'Menunggu Kepala Unit',
        'PENDING_APPROVAL_L2' => 'Menunggu Pimpinan',
        'NEEDS_REVISION' => 'Perlu Revisi',
        'APPROVED' => 'Disetujui Unit',
        'RESOLVED' => 'Menunggu Konfirmasi',
        'REOPENED' => 'Dikembalikan ke Petugas',
    ];

    public const ACTION_LABELS = [
        'SUBMIT' => 'Pengajuan Dikirim',
        'AUTO_ROUTE' => 'Diteruskan ke Unit',
        'TRIAGE_OVERRIDE' => 'Triase & Penyesuaian Unit',
        'TRIAGE_APPROVE' => 'Triase Posko Disetujui & Diteruskan',
        'APPROVE_TRIAGE' => 'Triase Posko Disetujui & Diteruskan',
        'VERIFIED_NEW_INCIDENT' => 'Laporan Diverifikasi & Insiden Ditetapkan',
        'LINKED_EXISTING_INCIDENT' => 'Laporan Dihubungkan ke Insiden Aktif',
        'REQUEST_ADDITIONAL_INFO' => 'Diminta Kelengkapan Informasi',
        'REPORT_INVALID' => 'Laporan Dinyatakan Tidak Valid',
        'APPROVE_L1' => 'Disetujui Kepala Unit (Tahap 1)',
        'APPROVE_L2' => 'Disetujui Pimpinan (Tahap 2)',
        'REQUEST_REVISION' => 'Diminta Revisi',
        'RESUBMIT_REVISION' => 'Revisi Dikirim Ulang',
        'REJECT' => 'Ditolak',
        'AUTO_ESCALATED' => 'Eskalasi Darurat Otomatis',
        'ESCALATION_OVERRIDE' => 'Disetujui via Eskalasi Darurat Pimpinan',
        'ASSIGN_EXECUTOR' => 'Petugas Lapangan Ditugaskan',
        'START_EXECUTION' => 'Mulai Dikerjakan',
        'PROGRESS_UPDATE' => 'Pembaruan Progres Pelaksanaan',
        'REPORT_BLOCKER' => 'Kendala Pelaksanaan Dilaporkan',
        'REQUEST_REASSIGNMENT' => 'Permintaan Pengalihan Unit',
        'APPROVE_REASSIGNMENT' => 'Pengalihan Unit Disetujui',
        'REJECT_REASSIGNMENT' => 'Pengalihan Unit Ditolak',
        'RESOLVE' => 'Bukti Penyelesaian Diunggah',
        'CONFIRM_CLOSE' => 'Dikonfirmasi Selesai oleh Pemohon',
        'REOPEN' => 'Dikembalikan untuk Perbaikan',
        'REOPEN_CLOSED' => 'Dibuka Kembali',
        'AUTO_CLOSE_48H' => 'Ditutup Otomatis Sistem (48 Jam)',
    ];

    public const URGENCY_WEIGHT = [
        'CRITICAL' => 1,
        'HIGH' => 2,
        'MEDIUM' => 3,
        'LOW' => 4,
    ];

    public const URGENCY_LABELS = [
        'CRITICAL' => 'Kritis',
        'HIGH' => 'Tinggi',
        'MEDIUM' => 'Sedang',
        'LOW' => 'Rendah',
    ];

    public static function humanStatus(string $status, int $approvalStep = 1, bool $needsRevision = false, ?string $subStatus = null): string
    {
        if ($subStatus) {
            $enum = TicketSubStatus::tryFrom($subStatus);
            if ($enum && in_array($status, ['OPEN', 'IN_APPROVAL', 'IN_PROGRESS', 'QUEUED', 'VERIFICATION'], true)) {
                return $enum->label();
            }
        }

        if ($status === 'IN_APPROVAL') {
            if ($needsRevision) {
                return "Perlu Revisi (Tahap {$approvalStep})";
            }

            return $approvalStep === 2 ? 'Persetujuan Pimpinan (Tahap 2)' : 'Persetujuan Kepala Unit (Tahap 1)';
        }

        return self::STATUS_LABELS[$status] ?? $status;
    }

    public static function humanUrgency(string $urgency): string
    {
        return self::URGENCY_LABELS[strtoupper($urgency)] ?? $urgency;
    }

    /**
     * Sanitize any user-facing notification, log, or message string so abbreviations
     * (SLA, L1, L2), percentages/formulas (>= 75%, 50%), and raw priority codes are never shown.
     */
    public static function sanitizeInformativeText(?string $text): string
    {
        $value = trim((string) $text);
        if ($value === '') {
            return '';
        }

        $replacements = [
            '/\bPeringatan\s+(?:SLA|Batas\s+Waktu\s+Layanan)\s*(?:>=|≥|>)?\s*75%?\s*:/iu' => 'Peringatan Mendekati Batas Waktu Layanan:',
            '/\bPeringatan\s+SLA\s*:/iu' => 'Peringatan Mendekati Batas Waktu Layanan:',
            '/\bSLA\s+Terlewati\s*:/iu' => 'Batas Waktu Layanan Terlewati:',
            '/\bbatas\s+waktu\s+SLA\b/iu' => 'batas waktu penyelesaian layanan',
            '/\bSistem\s+SLA\b/iu' => 'Sistem Pemantauan Batas Waktu Layanan',
            '/\bmelewati\s*(?:>=|≥|>)?\s*50%\s*batas\s+waktu\s+respon(?:\s+SLA)?\b/iu' => 'melewati ambang batas waktu respon cepat',
            '/(?:>=|≥|>)?\s*50%\s*(?:SLA|batas\s+waktu\s+SLA|batas\s+waktu)/iu' => 'ambang batas waktu penyelesaian layanan',
            '/(?:\b(?:SLA|Batas\s+Waktu\s+Layanan)\s+)?(?:>=|≥|>)\s*75%\s*(?:SLA|batas\s+waktu(?:\s+layanan)?)?/iu' => 'Mendekati Batas Waktu Layanan',
            '/\bSLA\b/u' => 'Batas Waktu Layanan',
            '/\bDisetujui\s+L1\b/iu' => 'Disetujui Kepala Unit (Tahap 1)',
            '/\bDisetujui\s+L2\b/iu' => 'Disetujui Pimpinan (Tahap 2)',
            '/\bL1\b/u' => 'Kepala Unit (Tahap 1)',
            '/\bL2\b/u' => 'Pimpinan (Tahap 2)',
            '/\bprioritas\s+CRITICAL\b/iu' => 'prioritas Kritis',
            '/\bprioritas\s+HIGH\b/iu' => 'prioritas Tinggi',
            '/\bprioritas\s+MEDIUM\b/iu' => 'prioritas Sedang',
            '/\bprioritas\s+LOW\b/iu' => 'prioritas Rendah',
            '/\bUrgensi\s*:\s*CRITICAL\b/iu' => 'Urgensi: Kritis',
            '/\bUrgensi\s*:\s*HIGH\b/iu' => 'Urgensi: Tinggi',
            '/\bUrgensi\s*:\s*MEDIUM\b/iu' => 'Urgensi: Sedang',
            '/\bUrgensi\s*:\s*LOW\b/iu' => 'Urgensi: Rendah',
            '/\bSiaga\s+Insiden\s+CRITICAL\b/iu' => 'Siaga Insiden Kritis',
            '/\bSiaga\s+Insiden\s+HIGH\b/iu' => 'Siaga Insiden Tinggi',
            '/\bSiaga\s+Insiden\s+MEDIUM\b/iu' => 'Siaga Insiden Sedang',
            '/\bSiaga\s+Insiden\s+LOW\b/iu' => 'Siaga Insiden Rendah',
            '/\(CRITICAL\)/u' => '(Kritis)',
            '/\(HIGH\)/u' => '(Tinggi)',
            '/\(MEDIUM\)/u' => '(Sedang)',
            '/\(LOW\)/u' => '(Rendah)',
            '/\boverride\b/iu' => 'percepatan penanganan',
        ];

        $cleaned = preg_replace(array_keys($replacements), array_values($replacements), $value) ?? $value;

        return trim(preg_replace('/\s{2,}/', ' ', $cleaned) ?? $cleaned);
    }

    /**
     * Canonical incident types shared across landing page Laporkan, Panel Pengajuan, and Asisten Chat.
     *
     * @return array<int, string>
     */
    public static function incidentTypes(): array
    {
        return [
            'Banjir / Genangan',
            'Kebakaran / Kabut Asap',
            'Gempa Bumi',
            'Angin Kencang / Pohon Tumbang',
            'Gangguan Infrastruktur / Listrik',
            'Gangguan Operasional',
            'Keadaan Darurat Medis',
            'Lainnya',
        ];
    }

    public static function resolveIncidentType(?string $selected, ?string $custom = null): string
    {
        $cleanSelected = trim((string) $selected);
        $cleanCustom = trim((string) $custom);
        if (strcasecmp($cleanSelected, 'Lainnya') === 0 && $cleanCustom !== '') {
            return $cleanCustom;
        }

        return $cleanSelected !== '' ? $cleanSelected : 'Lainnya';
    }

    public static function incidentStatusLabel(string $status): string
    {
        return match (strtoupper(trim($status))) {
            'ACTIVE' => 'Siaga Aktif',
            'MONITORING' => 'Dalam Pemantauan',
            'CLOSED' => 'Selesai / Ditutup',
            'PENDING_VERIFICATION' => 'Menunggu Verifikasi Posko',
            'NEEDS_INFORMATION' => 'Perlu Informasi Tambahan',
            'VERIFIED' => 'Terverifikasi (Insiden Resmi)',
            'LINKED' => 'Terhubung ke Insiden Aktif',
            'INVALID', 'REJECTED' => 'Ditolak / Tidak Valid',
            default => ucwords(strtolower(str_replace('_', ' ', $status))),
        };
    }

    public static function incidentStatusBadgeClass(string $status): string
    {
        return match (strtoupper(trim($status))) {
            'ACTIVE', 'INVALID', 'REJECTED' => 'border border-rose-300/80 bg-rose-500/15 text-rose-800 dark:border-rose-500/35 dark:bg-rose-500/20 dark:text-rose-200',
            'MONITORING', 'PENDING_VERIFICATION', 'NEEDS_INFORMATION' => 'border border-amber-300/80 bg-amber-500/15 text-amber-800 dark:border-amber-500/35 dark:bg-amber-500/20 dark:text-amber-200',
            'CLOSED', 'VERIFIED' => 'border border-emerald-300/80 bg-emerald-500/15 text-emerald-800 dark:border-emerald-500/35 dark:bg-emerald-500/20 dark:text-emerald-200',
            'LINKED' => 'border border-sky-300/80 bg-sky-500/15 text-sky-800 dark:border-sky-500/35 dark:bg-sky-500/20 dark:text-sky-200',
            default => 'border border-ulin-border bg-ulin-sand text-ulin-espresso',
        };
    }

    public static function humanAction(string $action): string
    {
        $key = strtoupper(trim($action));

        return self::ACTION_LABELS[$key] ?? ucwords(strtolower(str_replace('_', ' ', $action)));
    }

    public static function statusBadgeClass(string $status, bool $needsRevision = false): string
    {
        if ($needsRevision) {
            return 'border border-amber-300/70 bg-amber-500/15 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200';
        }

        return match ($status) {
            'OPEN' => 'border border-ulin-border bg-ulin-sand/70 text-ulin-espresso',
            'IN_APPROVAL' => 'border border-sky-300/70 bg-sky-500/12 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/20 dark:text-sky-200',
            'QUEUED' => 'border border-indigo-300/70 bg-indigo-500/12 text-indigo-800 dark:border-indigo-500/30 dark:bg-indigo-500/20 dark:text-indigo-200',
            'IN_PROGRESS' => 'border border-amber-300/70 bg-amber-500/15 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200',
            'VERIFICATION' => 'border border-emerald-300/70 bg-emerald-500/12 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/20 dark:text-emerald-200',
            'CLOSED' => 'border border-emerald-400/60 bg-emerald-600/15 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/20 dark:text-emerald-200',
            'REJECTED', 'CANCELLED' => 'border border-rose-300/70 bg-rose-500/15 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-200',
            default => 'border border-ulin-border bg-ulin-sand/70 text-ulin-espresso',
        };
    }

    public static function urgencyBadgeClass(string $urgency): string
    {
        return match (strtoupper($urgency)) {
            'CRITICAL' => 'border border-rose-300/70 bg-rose-500/15 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-200',
            'HIGH' => 'border border-amber-300/70 bg-amber-500/15 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-200',
            'MEDIUM' => 'border border-sky-300/70 bg-sky-500/12 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/20 dark:text-sky-200',
            default => 'border border-ulin-border bg-ulin-sand/70 text-ulin-espresso',
        };
    }

    /**
     * Returns unified badge metadata for AI Sari document check / consideration status.
     *
     * @return array{label: string, class: string, icon: string}|null
     */
    public static function considerationBadgeMeta(bool $needsConsideration, ?string $aiReviewStatus = null, ?string $workflowStatus = null): ?array
    {
        if (in_array((string) $workflowStatus, ['CLOSED', 'REJECTED', 'INVALID', 'VERIFIED', 'LINKED'], true)) {
            return null;
        }

        if ($needsConsideration) {
            return [
                'label' => 'Perlu Dipertimbangkan',
                'class' => 'border border-orange-300/80 bg-orange-500/15 text-orange-800 dark:border-orange-500/40 dark:bg-orange-500/20 dark:text-orange-200',
                'icon' => 'fa-solid fa-triangle-exclamation',
            ];
        }

        if ($aiReviewStatus === 'SESUAI') {
            return [
                'label' => 'Lolos Cek AI Sari',
                'class' => 'border border-emerald-300/80 bg-emerald-500/15 text-emerald-800 dark:border-emerald-500/40 dark:bg-emerald-500/20 dark:text-emerald-200',
                'icon' => 'fa-solid fa-robot',
            ];
        }

        return null;
    }

    /**
     * Seed baseline master data & demo tickets ONLY when auto_seed is enabled or $force = true.
     */
    public static function ensureSeeded(bool $force = false): void
    {
        if ($force) {
            try {
                Cache::forget('ulin:prd_seeded:v1');
                Cache::forget('ulin:auth_seeded:v1');
            } catch (\Throwable) {
                // ignore cache clear failure
            }
        } elseif (! app()->runningUnitTests()) {
            try {
                if (Cache::get('ulin:prd_seeded:v1') === true) {
                    return;
                }
            } catch (\Throwable) {
                // fallback to DB check
            }
        }

        UlinAuthService::ensureSeeded($force);

        if (Unit::query()->count() === 0) {
            $units = [
                ['code' => 'AKD', 'name' => 'Unit Akademik / SDM', 'description' => 'Dispensasi akademik, presensi, dan penyesuaian kerja saat darurat.'],
                ['code' => 'KES', 'name' => 'Unit Kesehatan & Logistik', 'description' => 'Masker N95, P3K, oksigen portabel, dan logistik kesehatan.'],
                ['code' => 'SAR', 'name' => 'Bagian Sarana & Prasarana', 'description' => 'Ruang aman ber-AC/air purifier, posko darurat, dan fasilitas gedung.'],
                ['code' => 'POS', 'name' => 'Pusat Kendali & Operasional', 'description' => 'Koordinator triase insiden, pemantauan batas waktu layanan, dan eskalasi lintas unit.'],
            ];
            foreach ($units as $u) {
                Unit::query()->create($u);
            }
        }

        if (ServiceCategory::query()->count() === 0) {
            $unitMap = Unit::query()->pluck('id', 'code');
            $categories = [
                [
                    'name' => 'Dispensasi Akademik / Kerja',
                    'default_unit_id' => $unitMap['AKD'],
                    'description' => 'Permohonan dispensasi kuliah, ujian, atau penyesuaian jam kerja.',
                    'is_active' => true,
                ],
                [
                    'name' => 'Kebutuhan Logistik & Kesehatan',
                    'default_unit_id' => $unitMap['KES'],
                    'description' => 'Permintaan masker N95, oksigen, obat-obatan, dan P3K.',
                    'is_active' => true,
                ],
                [
                    'name' => 'Penyediaan Fasilitas & Ruang Aman',
                    'default_unit_id' => $unitMap['SAR'],
                    'description' => 'Ruang aman ber-AC/air purifier, tenda posko, atau fasilitas.',
                    'is_active' => true,
                ],
            ];
            foreach ($categories as $cat) {
                ServiceCategory::query()->create($cat);
            }
        }

        if (ApprovalMatrix::query()->count() === 0) {
            $slaDefaults = [
                'CRITICAL' => [2, 6],
                'HIGH' => [4, 24],
                'MEDIUM' => [12, 48],
                'LOW' => [24, 72],
            ];

            foreach (ServiceCategory::query()->get() as $category) {
                $isDispensasi = str_contains(strtolower($category->name), 'dispensasi');
                foreach ($slaDefaults as $urgency => [$respHours, $resHours]) {
                    $requireL2 = ! $isDispensasi || in_array($urgency, ['HIGH', 'CRITICAL'], true);
                    ApprovalMatrix::query()->create([
                        'service_category_id' => $category->id,
                        'urgency_level' => $urgency,
                        'require_l1' => true,
                        'require_l2' => $requireL2,
                        'sla_response_hours' => $respHours,
                        'sla_resolution_hours' => $resHours,
                        'fast_track_critical' => $urgency === 'CRITICAL',
                    ]);
                }
            }
        }

        if (! $force && ! config('ulin.auto_seed', false)) {
            if (! app()->runningUnitTests()) {
                try {
                    Cache::put('ulin:prd_seeded:v1', true, 300);
                } catch (\Throwable) {
                    // ignore cache write failure
                }
            }

            return;
        }

        $unitMap = Unit::query()->pluck('id', 'code');
        $userUnitMap = [
            'pemohon' => $unitMap['SAR'] ?? null,
            'verifikator' => $unitMap['POS'] ?? null,
            'kepala_unit' => $unitMap['SAR'] ?? null,
            'pimpinan' => $unitMap['POS'] ?? null,
            'petugas' => $unitMap['SAR'] ?? null,
        ];
        foreach ($userUnitMap as $roleKey => $unitId) {
            if ($unitId) {
                User::query()->where('role_key', $roleKey)->whereNull('unit_id')->update(['unit_id' => $unitId]);
            }
        }

        if (Incident::query()->count() === 0) {
            $dispatcher = User::query()->where('role_key', 'verifikator')->first() ?? User::query()->first();
            Incident::query()->create([
                'code' => 'INC-2026-0001',
                'title' => 'Kabut Asap Lintas Wilayah Kota Samarinda 2026',
                'type' => 'Kabut Asap',
                'severity_level' => 'CRITICAL',
                'status' => 'ACTIVE',
                'description' => 'Kualitas udara memburuk (ISPU > 250) di Kota Samarinda. Seluruh unit layanan diaktifkan untuk dispensasi, masker N95, dan ruang aman.',
                'affected_area' => 'Seluruh Wilayah Kota Samarinda',
                'started_at' => now()->subHours(18),
                'created_by' => $dispatcher?->id,
                'pic_user_id' => $dispatcher?->id,
            ]);
            Incident::query()->create([
                'code' => 'INC-2026-0002',
                'title' => 'Siaga Banjir & Genangan Samarinda Utara',
                'type' => 'Banjir',
                'severity_level' => 'HIGH',
                'status' => 'MONITORING',
                'description' => 'Pemantauan debit air Sungai Karang Mumus di area Samarinda Utara dan Sungai Pinang.',
                'affected_area' => 'Kec. Samarinda Utara & Sungai Pinang',
                'started_at' => now()->subDays(2),
                'created_by' => $dispatcher?->id,
                'pic_user_id' => $dispatcher?->id,
            ]);
        }

        if (Ticket::query()->count() === 0) {
            self::seedInitialTickets();
        }
    }

    private static function seedInitialTickets(): void
    {
        $incident = Incident::query()->where('status', 'ACTIVE')->first() ?? Incident::query()->first();
        $pemohon = User::query()->where('role_key', 'pemohon')->first() ?? User::query()->first();
        $kepalaUnit = User::query()->where('role_key', 'kepala_unit')->first() ?? $pemohon;
        $pimpinan = User::query()->where('role_key', 'pimpinan')->first() ?? $pemohon;
        $petugas = User::query()->where('role_key', 'petugas')->first() ?? $pemohon;

        $catFasilitas = ServiceCategory::query()->where('name', 'like', '%Fasilitas%')->first() ?? ServiceCategory::query()->first();
        $catLogistik = ServiceCategory::query()->where('name', 'like', '%Logistik%')->first() ?? $catFasilitas;

        if (! $incident || ! $pemohon || ! $catFasilitas) {
            return;
        }

        // 1. ULIN-2026-0001 -> IN_APPROVAL (Step L2, Critical)
        $t1 = Ticket::query()->create([
            'ticket_code' => 'ULIN-2026-0001',
            'incident_id' => $incident->id,
            'requester_id' => $pemohon->id,
            'service_category_id' => $catFasilitas->id,
            'assigned_unit_id' => $catFasilitas->default_unit_id,
            'title' => 'Ruang aman berfilter udara untuk mahasiswa terdampak asap',
            'description' => 'Permintaan penyediaan ruang aman kapasitas 60 orang beserta 3 unit air purifier di Posko Samarinda Ulu.',
            'location' => 'Jl. Kusuma Bangsa, Kec. Samarinda Ulu, Samarinda',
            'urgency_level' => 'CRITICAL',
            'proposed_urgency' => 'CRITICAL',
            'status' => 'IN_APPROVAL',
            'sub_status' => TicketSubStatus::WaitingL2Approval->value,
            'approval_step' => 2,
            'sla_response_due_at' => now()->addHour(),
            'sla_due_at' => now()->addHours(3),
            'lat' => -0.4718,
            'lng' => 117.1412,
            'location_confirmed' => true,
        ]);
        TicketApproval::query()->create([
            'ticket_id' => $t1->id,
            'level' => 1,
            'round' => 1,
            'approver_id' => $kepalaUnit->id,
            'unit_id' => $catFasilitas->default_unit_id,
            'decision' => 'APPROVED',
            'note' => 'Ruang A-204 dan 3 unit purifier tersedia.',
            'decided_at' => now()->subMinutes(25),
        ]);
        TicketApproval::query()->create([
            'ticket_id' => $t1->id,
            'level' => 2,
            'round' => 1,
            'unit_id' => $catFasilitas->default_unit_id,
            'decision' => 'PENDING',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t1->id,
            'actor_id' => $pemohon->id,
            'actor_role' => 'Pemohon',
            'from_status' => null,
            'to_status' => 'OPEN',
            'action' => 'SUBMIT',
            'note' => 'Permohonan ruang aman diajukan.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t1->id,
            'actor_id' => $kepalaUnit->id,
            'actor_role' => 'Kepala Unit (Tahap 1)',
            'from_status' => 'IN_APPROVAL',
            'to_status' => 'IN_APPROVAL',
            'action' => 'APPROVE_L1',
            'note' => 'Disetujui Kepala Unit (Tahap 1), diteruskan ke Pimpinan (Tahap 2).',
        ]);

        // 2. ULIN-2026-0002 -> IN_PROGRESS (High, claimed by Executor)
        $t2 = Ticket::query()->create([
            'ticket_code' => 'ULIN-2026-0002',
            'incident_id' => $incident->id,
            'requester_id' => $pemohon->id,
            'service_category_id' => $catLogistik->id,
            'assigned_unit_id' => $catLogistik->default_unit_id,
            'assigned_executor_id' => $petugas->id,
            'title' => 'Posko oksigen dan distribusi 300 masker N95',
            'description' => 'Permohonan distribusi 300 masker N95 dan 2 tabung oksigen portabel di selasar Fakultas Teknik.',
            'location' => 'Selasar Fakultas Teknik',
            'urgency_level' => 'HIGH',
            'proposed_urgency' => 'HIGH',
            'status' => 'IN_PROGRESS',
            'sub_status' => TicketSubStatus::InExecution->value,
            'approval_step' => 2,
            'sla_response_due_at' => now()->subHours(2),
            'sla_due_at' => now()->addHours(10),
            'started_at' => now()->subHour(),
            'lat' => -0.4975,
            'lng' => 117.1445,
            'location_confirmed' => true,
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t2->id,
            'actor_id' => $pimpinan->id,
            'actor_role' => 'Pimpinan (Tahap 2)',
            'from_status' => 'IN_APPROVAL',
            'to_status' => 'QUEUED',
            'action' => 'APPROVE_L2',
            'note' => 'Disetujui Pimpinan untuk distribusi logistik.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t2->id,
            'actor_id' => $petugas->id,
            'actor_role' => 'Petugas Lapangan',
            'from_status' => 'QUEUED',
            'to_status' => 'IN_PROGRESS',
            'action' => 'START_EXECUTION',
            'note' => 'Petugas menuju lokasi pengiriman masker.',
        ]);

        // 3. ULIN-2026-0003 -> CLOSED (Medium)
        $t3 = Ticket::query()->create([
            'ticket_code' => 'ULIN-2026-0003',
            'incident_id' => $incident->id,
            'requester_id' => $pemohon->id,
            'service_category_id' => $catFasilitas->id,
            'assigned_unit_id' => $catFasilitas->default_unit_id,
            'assigned_executor_id' => $petugas->id,
            'title' => 'Pemurnian udara ruang laboratorium terpadu',
            'description' => 'Pemasangan penyaring udara HEPA dan penyegelan ventilasi laboratorium terpadu.',
            'location' => 'Laboratorium Terpadu, Lantai 3',
            'urgency_level' => 'MEDIUM',
            'proposed_urgency' => 'MEDIUM',
            'status' => 'CLOSED',
            'approval_step' => 2,
            'sla_response_due_at' => now()->subHours(12),
            'sla_due_at' => now()->addHours(12),
            'started_at' => now()->subHours(5),
            'resolved_at' => now()->subHours(3),
            'closed_at' => now()->subHours(1),
            'confirmation_type' => 'USER_CONFIRMED',
            'lat' => -0.5045,
            'lng' => 117.1632,
            'location_confirmed' => true,
        ]);
        TicketEvidence::query()->create([
            'ticket_id' => $t3->id,
            'uploaded_by' => $petugas->id,
            'file_path' => 'samples/sample-hepa-lab.pdf',
            'original_name' => 'sample-hepa-lab.pdf',
            'file_type' => 'pdf',
            'version' => 1,
            'notes' => '2 unit HEPA terpasang dan diuji dengan indeks PM2.5 normal.',
            'realization_at' => now()->subHours(3),
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t3->id,
            'actor_id' => $petugas->id,
            'actor_role' => 'Petugas Lapangan',
            'from_status' => 'IN_PROGRESS',
            'to_status' => 'VERIFICATION',
            'action' => 'RESOLVE',
            'note' => 'Bukti pemenuhan telah diunggah.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t3->id,
            'actor_id' => $pemohon->id,
            'actor_role' => 'Pemohon',
            'from_status' => 'VERIFICATION',
            'to_status' => 'CLOSED',
            'action' => 'CONFIRM_CLOSE',
            'note' => 'Pemohon mengonfirmasi layanan selesai dengan baik.',
        ]);

        if (! app()->runningUnitTests()) {
            try {
                Cache::put('ulin:prd_seeded:v1', true, 300);
            } catch (\Throwable) {
                // ignore cache write failure
            }
        }
    }

    public static function nextTicketCode(): string
    {
        return TicketWorkflowService::nextTicketCodeLocked();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $actor
     */
    public static function createTicket(array $data, array $actor): Ticket
    {
        self::ensureSeeded();

        return TicketWorkflowService::createTicket($data, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $actor
     */
    public static function resubmitRevision(Ticket $ticket, array $data, array $actor): Ticket
    {
        return TicketWorkflowService::resubmitRevision($ticket, $data, $actor);
    }

    /**
     * @param  array<string, mixed>  $actor
     */
    public static function triageTicket(Ticket $ticket, string $urgencyLevel, int $unitId, ?string $note, array $actor): Ticket
    {
        return TicketWorkflowService::triageTicket($ticket, $urgencyLevel, $unitId, $note, $actor);
    }

    /**
     * @param  array<string, mixed>  $actor
     */
    public static function decideApproval(Ticket $ticket, string $action, ?string $note, array $actor): Ticket
    {
        return TicketWorkflowService::decideApproval($ticket, $action, $note, $actor);
    }

    /**
     * @param  array<string, mixed>  $actor
     */
    public static function startExecution(Ticket $ticket, ?string $note, array $actor): Ticket
    {
        return TicketWorkflowService::startExecution($ticket, $note, $actor);
    }

    /**
     * @param  array<string, mixed>  $actor
     */
    public static function resolveWithEvidence(Ticket $ticket, ?string $filePath, ?string $fileType, ?string $notes, array $actor): Ticket
    {
        $files = $filePath ? [['path' => $filePath, 'original_name' => basename($filePath), 'file_type' => $fileType ?: 'file']] : [];

        return TicketWorkflowService::resolveWithEvidences($ticket, $files, $notes, $actor);
    }

    /**
     * @param  array<string, mixed>  $actor
     */
    public static function requesterConfirmOrReopen(Ticket $ticket, string $action, ?string $note, array $actor): Ticket
    {
        return TicketWorkflowService::requesterConfirmOrReopen($ticket, $action, $note, $actor);
    }

    /**
     * Priority Queue sorting: CRITICAL -> HIGH -> MEDIUM -> LOW, breached SLA first, earliest due date, oldest age.
     *
     * @param  Collection<int, Ticket>  $tickets
     * @return Collection<int, Ticket>
     */
    public static function sortPriorityQueue(Collection $tickets): Collection
    {
        return $tickets->sort(function (Ticket $a, Ticket $b): int {
            $wA = self::URGENCY_WEIGHT[$a->urgency_level] ?? 99;
            $wB = self::URGENCY_WEIGHT[$b->urgency_level] ?? 99;
            if ($wA !== $wB) {
                return $wA <=> $wB;
            }

            if ((bool) $a->is_sla_breached !== (bool) $b->is_sla_breached) {
                return $a->is_sla_breached ? -1 : 1;
            }

            $dueA = $a->sla_due_at?->timestamp ?? PHP_INT_MAX;
            $dueB = $b->sla_due_at?->timestamp ?? PHP_INT_MAX;
            if ($dueA !== $dueB) {
                return $dueA <=> $dueB;
            }

            return $a->id <=> $b->id;
        })->values();
    }

    /**
     * @return array<string, mixed>
     */
    public static function slaMeta(Ticket $ticket): array
    {
        return SlaService::evaluate($ticket, true);
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    public static function logTicket(Ticket $ticket, ?int $actorId, ?string $fromStatus, string $toStatus, string $action, ?string $note): void
    {
        TicketWorkflowService::logTicket($ticket, $actorId, null, $fromStatus, $toStatus, $action, $note);
    }

    public static function notifyUser(int $userId, string $type, string $title, string $message, ?int $ticketId = null, ?int $incidentId = null): void
    {
        NotificationService::sendPersonal($userId, $type, $title, $message, $ticketId, $incidentId);
    }

    public static function notifyRole(string $roleKey, string $type, string $title, string $message, ?int $ticketId = null, ?int $incidentId = null, ?int $unitId = null): void
    {
        NotificationService::sendToRole($roleKey, $type, $title, $message, $ticketId, $incidentId, $unitId);
    }

    public static function autoCloseStaleResolved(): int
    {
        return SlaService::autoCloseStaleResolved();
    }

    public static function broadcastIncident(Incident $incident, ?User $actor = null): void
    {
        NotificationService::broadcastIncident($incident);
    }
}
