<?php

namespace App\Support;

use App\Models\ApprovalMatrix;
use App\Models\Incident;
use App\Models\RoleNotification;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\TicketEvidence;
use App\Models\TicketLog;
use App\Models\UlinNotification;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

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
        'APPROVE_L1' => 'Disetujui Kepala Unit (Tahap 1)',
        'APPROVE_L2' => 'Disetujui Pimpinan (Tahap 2)',
        'REQUEST_REVISION' => 'Diminta Revisi',
        'RESUBMIT_REVISION' => 'Revisi Dikirim Ulang',
        'REJECT' => 'Ditolak',
        'AUTO_ESCALATED' => 'Eskalasi Darurat Otomatis',
        'ESCALATION_OVERRIDE' => 'Disetujui via Eskalasi Darurat Pimpinan',
        'START_EXECUTION' => 'Mulai Dikerjakan',
        'RESOLVE' => 'Bukti Penyelesaian Diunggah',
        'CONFIRM_CLOSE' => 'Dikonfirmasi Selesai',
        'REOPEN' => 'Dikembalikan untuk Perbaikan',
        'AUTO_CLOSE_48H' => 'Ditutup Otomatis (48 Jam)',
    ];

    public static function humanStatus(string $status, int $approvalStep = 1, bool $needsRevision = false): string
    {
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

    public static function humanAction(string $action): string
    {
        return self::ACTION_LABELS[strtoupper($action)] ?? $action;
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
            'REJECTED' => 'border border-rose-300/70 bg-rose-500/15 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-200',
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

    public static function ensureSeeded(): void
    {
        UlinAuthService::ensureSeeded();

        if (Unit::query()->count() === 0) {
            $units = [
                ['code' => 'AKD', 'name' => 'Unit Akademik / SDM', 'description' => 'Dispensasi akademik, presensi, dan penyesuaian kerja saat darurat.'],
                ['code' => 'KES', 'name' => 'Unit Kesehatan & Logistik', 'description' => 'Masker N95, P3K, oksigen portabel, dan logistik kesehatan.'],
                ['code' => 'SAR', 'name' => 'Bagian Sarana & Prasarana', 'description' => 'Ruang aman ber-AC/air purifier, posko darurat, dan fasilitas gedung.'],
                ['code' => 'POS', 'name' => 'Pusat Kendali & Operasional', 'description' => 'Koordinator triase insiden, pemantauan SLA, dan eskalasi lintas unit.'],
            ];
            foreach ($units as $u) {
                Unit::query()->create($u);
            }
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

        if (ServiceCategory::query()->count() === 0) {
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
                    ]);
                }
            }
        }

        if (Incident::query()->count() === 0) {
            $dispatcher = User::query()->where('role_key', 'verifikator')->first() ?? User::query()->first();
            Incident::query()->create([
                'title' => 'Kabut Asap Lintas Wilayah Kampus 2026',
                'type' => 'Kabut Asap',
                'severity_level' => 'CRITICAL',
                'status' => 'ACTIVE',
                'description' => 'Kualitas udara memburuk (ISPU > 250). Seluruh unit layanan diaktifkan untuk dispensasi, masker N95, dan ruang aman.',
                'started_at' => now()->subHours(18),
                'created_by' => $dispatcher?->id,
            ]);
            Incident::query()->create([
                'title' => 'Siaga Banjir & Genangan Zona Timur',
                'type' => 'Banjir',
                'severity_level' => 'HIGH',
                'status' => 'MONITORING',
                'description' => 'Pemantauan debit air di area parkiran timur dan akses laboratorium dasar.',
                'started_at' => now()->subDays(2),
                'created_by' => $dispatcher?->id,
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

        // 1. ULIN-2026-0001 -> IN_APPROVAL (Step L2, Critical)
        $t1 = Ticket::query()->create([
            'ticket_code' => 'ULIN-2026-0001',
            'incident_id' => $incident->id,
            'requester_id' => $pemohon->id,
            'service_category_id' => $catFasilitas->id,
            'assigned_unit_id' => $catFasilitas->default_unit_id,
            'title' => 'Ruang aman berfilter udara untuk mahasiswa terdampak asap',
            'description' => 'Permintaan penyediaan ruang aman kapasitas 60 orang beserta 3 unit air purifier di Gedung Kuliah A.',
            'location' => 'Gedung Kuliah A, Lantai 2',
            'urgency_level' => 'CRITICAL',
            'status' => 'IN_APPROVAL',
            'approval_step' => 2,
            'sla_response_due_at' => now()->addHour(),
            'sla_due_at' => now()->addHours(3),
            'lat' => -6.8915,
            'lng' => 107.6107,
        ]);
        TicketApproval::query()->create([
            'ticket_id' => $t1->id,
            'level' => 1,
            'approver_id' => $kepalaUnit->id,
            'decision' => 'APPROVED',
            'note' => 'Ruang A-204 dan 3 unit purifier tersedia.',
            'decided_at' => now()->subMinutes(25),
        ]);
        TicketApproval::query()->create([
            'ticket_id' => $t1->id,
            'level' => 2,
            'decision' => 'PENDING',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t1->id,
            'actor_id' => $pemohon->id,
            'from_status' => null,
            'to_status' => 'OPEN',
            'action' => 'SUBMIT',
            'note' => 'Permohonan ruang aman diajukan.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t1->id,
            'actor_id' => $kepalaUnit->id,
            'from_status' => 'IN_APPROVAL',
            'to_status' => 'IN_APPROVAL',
            'action' => 'APPROVE_L1',
            'note' => 'Disetujui L1, diteruskan ke Approver L2.',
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
            'status' => 'IN_PROGRESS',
            'approval_step' => 2,
            'sla_response_due_at' => now()->subHours(2),
            'sla_due_at' => now()->addHours(10),
            'lat' => -6.8898,
            'lng' => 107.6122,
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t2->id,
            'actor_id' => $pimpinan->id,
            'from_status' => 'IN_APPROVAL',
            'to_status' => 'QUEUED',
            'action' => 'APPROVE_L2',
            'note' => 'Disetujui Pimpinan untuk distribusi logistik.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t2->id,
            'actor_id' => $petugas->id,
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
            'status' => 'CLOSED',
            'approval_step' => 2,
            'sla_response_due_at' => now()->subHours(12),
            'sla_due_at' => now()->addHours(12),
            'resolved_at' => now()->subHours(3),
            'closed_at' => now()->subHours(1),
            'lat' => -6.8931,
            'lng' => 107.6089,
        ]);
        TicketEvidence::query()->create([
            'ticket_id' => $t3->id,
            'uploaded_by' => $petugas->id,
            'file_path' => 'samples/sample-hepa-lab.pdf',
            'file_type' => 'pdf',
            'notes' => '2 unit HEPA terpasang dan diuji dengan indeks PM2.5 normal.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t3->id,
            'actor_id' => $petugas->id,
            'from_status' => 'IN_PROGRESS',
            'to_status' => 'VERIFICATION',
            'action' => 'RESOLVE',
            'note' => 'Bukti pemenuhan telah diunggah.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t3->id,
            'actor_id' => $pemohon->id,
            'from_status' => 'VERIFICATION',
            'to_status' => 'CLOSED',
            'action' => 'CONFIRM_CLOSE',
            'note' => 'Pemohon mengonfirmasi layanan selesai dengan baik.',
        ]);
    }

    public static function nextTicketCode(): string
    {
        $year = now()->format('Y');
        $count = Ticket::query()->count() + 1;

        do {
            $code = sprintf('ULIN-%s-%04d', $year, $count);
            $exists = Ticket::query()->where('ticket_code', $code)->exists();
            $count++;
        } while ($exists);

        return $code;
    }

    /**
     * Create a ticket in OPEN -> IN_APPROVAL (or stay OPEN if triage requested).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $actor
     */
    public static function createTicket(array $data, array $actor): Ticket
    {
        self::ensureSeeded();

        $incident = Incident::query()->findOrFail($data['incident_id']);
        if (! in_array($incident->status, ['ACTIVE', 'MONITORING'], true)) {
            throw ValidationException::withMessages([
                'incident_id' => 'Pengajuan baru tidak dapat dikirim pada insiden yang sudah ditutup (CLOSED).',
            ]);
        }

        $category = ServiceCategory::query()->findOrFail($data['service_category_id']);
        $urgency = strtoupper((string) ($data['urgency_level'] ?? 'MEDIUM'));
        $matrix = ApprovalMatrix::query()
            ->where('service_category_id', $category->id)
            ->where('urgency_level', $urgency)
            ->first();

        $responseHours = $matrix?->sla_response_hours ?? 12;
        $resolutionHours = $matrix?->sla_resolution_hours ?? 48;
        $stayOpen = ! empty($data['needs_triage']) || $incident->status === 'MONITORING';
        $nextStatus = $stayOpen ? 'OPEN' : 'IN_APPROVAL';

        return DB::transaction(function () use ($data, $actor, $incident, $category, $urgency, $responseHours, $resolutionHours, $nextStatus, $stayOpen, $matrix): Ticket {
            $ticket = Ticket::query()->create([
                'ticket_code' => self::nextTicketCode(),
                'incident_id' => $incident->id,
                'requester_id' => (int) $actor['id'],
                'service_category_id' => $category->id,
                'assigned_unit_id' => $category->default_unit_id,
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'],
                'urgency_level' => $urgency,
                'status' => 'OPEN',
                'approval_step' => 1,
                'needs_revision' => false,
                'supporting_attachment' => $data['supporting_attachment'] ?? null,
                'sla_response_due_at' => now()->addHours($responseHours),
                'sla_due_at' => now()->addHours($resolutionHours),
                'lat' => (float) ($data['lat'] ?? -6.8920),
                'lng' => (float) ($data['lng'] ?? 107.6112),
            ]);

            self::logTicket(
                $ticket,
                (int) $actor['id'],
                null,
                'OPEN',
                'SUBMIT',
                "Tiket diajukan ke {$category->defaultUnit?->name} ({$urgency})."
            );

            if (! $stayOpen) {
                $ticket->update(['status' => $nextStatus]);
                self::logTicket(
                    $ticket,
                    (int) $actor['id'],
                    'OPEN',
                    'IN_APPROVAL',
                    'AUTO_ROUTE',
                    "Auto-routing ke {$category->defaultUnit?->name}. SLA selesai {$resolutionHours} jam."
                );

                TicketApproval::query()->create([
                    'ticket_id' => $ticket->id,
                    'level' => 1,
                    'decision' => 'PENDING',
                ]);
                if ($matrix?->require_l2) {
                    TicketApproval::query()->create([
                        'ticket_id' => $ticket->id,
                        'level' => 2,
                        'decision' => 'PENDING',
                    ]);
                }

                self::notifyRole(
                    'kepala_unit',
                    'APPROVAL_QUEUE',
                    "Tiket {$ticket->ticket_code} menunggu Approval L1",
                    "{$ticket->title} ({$urgency}) perlu ditinjau.",
                    $ticket->id,
                    $incident->id,
                    $ticket->assigned_unit_id
                );
            } else {
                self::notifyRole(
                    'verifikator',
                    'TRIAGE_QUEUE',
                    "Tiket {$ticket->ticket_code} masuk antrean OPEN (Triase)",
                    "{$ticket->title} menunggu validasi Dispatcher.",
                    $ticket->id,
                    $incident->id
                );
            }

            self::notifyUser(
                (int) $actor['id'],
                'STATUS_CHANGED',
                "Pengajuan {$ticket->ticket_code} terkirim",
                'Status saat ini: '.self::statusLabel($nextStatus),
                $ticket->id,
                $incident->id
            );

            return $ticket->fresh();
        });
    }

    /**
     * In-place revision edit by Requester without resetting approval_step progress.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $actor
     */
    public static function resubmitRevision(Ticket $ticket, array $data, array $actor): Ticket
    {
        if ((int) $ticket->requester_id !== (int) $actor['id']) {
            throw new AccessDeniedHttpException('Anda tidak berhak mengubah tiket milik pemohon lain.');
        }

        if (! $ticket->needs_revision) {
            throw ValidationException::withMessages([
                'status' => 'Tiket ini tidak sedang dalam status revisi.',
            ]);
        }

        $category = ServiceCategory::query()->findOrFail($data['service_category_id']);
        $urgency = strtoupper((string) ($data['urgency_level'] ?? $ticket->urgency_level));

        $ticket->update([
            'service_category_id' => $category->id,
            'assigned_unit_id' => $category->default_unit_id,
            'title' => $data['title'],
            'description' => $data['description'],
            'location' => $data['location'],
            'lat' => isset($data['lat']) ? (float) $data['lat'] : $ticket->lat,
            'lng' => isset($data['lng']) ? (float) $data['lng'] : $ticket->lng,
            'urgency_level' => $urgency,
            'needs_revision' => false,
            'revision_note' => null,
            'supporting_attachment' => $data['supporting_attachment'] ?? $ticket->supporting_attachment,
        ]);

        self::logTicket(
            $ticket,
            (int) $actor['id'],
            $ticket->status,
            $ticket->status,
            'RESUBMIT_REVISION',
            "Revisi selesai dikirim ulang oleh pemohon (tetap di step L{$ticket->approval_step})."
        );

        $targetRole = $ticket->approval_step === 2 ? 'pimpinan' : 'kepala_unit';
        self::notifyRole(
            $targetRole,
            'APPROVAL_QUEUE',
            "Revisi selesai: {$ticket->ticket_code}",
            "{$ticket->title} dikirim ulang oleh pemohon.",
            $ticket->id,
            $ticket->incident_id,
            $ticket->assigned_unit_id
        );

        return $ticket->fresh();
    }

    /**
     * Dispatcher triage: override urgency and/or re-route unit anytime on OPEN / IN_APPROVAL.
     *
     * @param  array<string, string>  $actor
     */
    public static function triageTicket(Ticket $ticket, string $urgencyLevel, int $unitId, ?string $note, array $actor): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if (! in_array($canonical, ['dispatcher', 'approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Hanya Dispatcher atau Pimpinan yang dapat melakukan triase.');
        }

        $urgency = strtoupper($urgencyLevel);
        $matrix = ApprovalMatrix::query()
            ->where('service_category_id', $ticket->service_category_id)
            ->where('urgency_level', $urgency)
            ->first();

        $fromStatus = $ticket->status;
        $toStatus = $fromStatus === 'OPEN' ? 'IN_APPROVAL' : $fromStatus;

        $incidentActivated = false;
        if ($ticket->incident && $ticket->incident->status === 'MONITORING') {
            $ticket->incident->update(['status' => 'ACTIVE']);
            self::broadcastIncident($ticket->incident, User::query()->find((int) $actor['id']));
            $incidentActivated = true;
        }

        $ticket->update([
            'urgency_level' => $urgency,
            'assigned_unit_id' => $unitId,
            'sla_response_due_at' => ($ticket->created_at ?? now())->copy()->addHours($matrix?->sla_response_hours ?? 4),
            'sla_due_at' => ($ticket->created_at ?? now())->copy()->addHours($matrix?->sla_resolution_hours ?? 24),
            'status' => $toStatus,
        ]);

        $unitName = Unit::query()->find($unitId)?->name ?? '-';
        $activationNote = $incidentActivated ? 'Insiden ditetapkan AKTIF oleh Operator Posko · ' : '';
        self::logTicket(
            $ticket,
            (int) $actor['id'],
            $fromStatus,
            $toStatus,
            'TRIAGE_OVERRIDE',
            trim($activationNote.($note ? $note.' · ' : '')."Urgensi: {$urgency}, Unit tujuan: {$unitName}.")
        );

        TicketApproval::query()->firstOrCreate(
            ['ticket_id' => $ticket->id, 'level' => 1],
            ['decision' => 'PENDING']
        );
        if ($matrix?->require_l2) {
            TicketApproval::query()->firstOrCreate(
                ['ticket_id' => $ticket->id, 'level' => 2],
                ['decision' => 'PENDING']
            );
        }

        self::notifyUser(
            $ticket->requester_id,
            'STATUS_CHANGED',
            "Triase diperbarui untuk {$ticket->ticket_code}",
            "Dialihkan ke {$unitName} dengan prioritas {$urgency}.",
            $ticket->id,
            $ticket->incident_id
        );

        return $ticket->fresh();
    }

    /**
     * L1 / L2 Approval decision with strict role & level isolation, in-place revision, and Escalation Override.
     *
     * @param  array<string, string>  $actor
     */
    public static function decideApproval(Ticket $ticket, string $action, ?string $note, array $actor): Ticket
    {
        $action = strtoupper($action);
        $cleanNote = trim((string) $note);
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);

        if (in_array($action, ['REJECT', 'REQUEST_REVISION', 'ESCALATION_OVERRIDE'], true) && $cleanNote === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan atau alasan wajib diisi untuk aksi penolakan, permintaan revisi, atau eskalasi override.',
            ]);
        }

        if ($ticket->status !== 'IN_APPROVAL') {
            throw ValidationException::withMessages([
                'status' => "Tiket {$ticket->ticket_code} tidak berada pada tahap IN_APPROVAL.",
            ]);
        }

        // Escalation Override by Approver L2 / Super Admin
        if ($action === 'ESCALATION_OVERRIDE') {
            if (! in_array($canonical, ['approver_l2', 'super_admin'], true)) {
                throw new AccessDeniedHttpException('Hanya Approver L2 atau Super Admin yang dapat melakukan Escalation Override.');
            }
            if (! $ticket->is_escalated) {
                throw ValidationException::withMessages([
                    'status' => 'Tiket ini belum berstatus ESCALATED.',
                ]);
            }

            $ticket->update([
                'status' => 'QUEUED',
                'needs_revision' => false,
                'approval_step' => 2,
            ]);

            TicketApproval::query()->updateOrCreate(
                ['ticket_id' => $ticket->id, 'level' => 2],
                [
                    'approver_id' => (int) $actor['id'],
                    'decision' => 'APPROVED',
                    'note' => "ESCALATION OVERRIDE: {$cleanNote}",
                    'decided_at' => now(),
                ]
            );

            self::logTicket($ticket, (int) $actor['id'], 'IN_APPROVAL', 'QUEUED', 'ESCALATION_OVERRIDE', $cleanNote);
            self::notifyRole('petugas', 'EXECUTOR_QUEUE', "{$ticket->ticket_code} siap dieksekusi (Eskalasi L2)", $cleanNote, $ticket->id, $ticket->incident_id, $ticket->assigned_unit_id);
            self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} disetujui via Eskalasi L2", $cleanNote, $ticket->id, $ticket->incident_id);

            return $ticket->fresh();
        }

        $level = (int) $ticket->approval_step;
        if ($level === 1) {
            if (! in_array($canonical, ['approver_l1', 'approver_l2', 'super_admin'], true)) {
                throw new AccessDeniedHttpException('Hanya Approver L1 yang berwenang memproses tahap L1.');
            }
        } elseif ($level === 2) {
            if (! in_array($canonical, ['approver_l2', 'super_admin'], true)) {
                throw new AccessDeniedHttpException('Approver L1 tidak berwenang menyetujui tahap L2.');
            }
        }

        $matrix = ApprovalMatrix::query()
            ->where('service_category_id', $ticket->service_category_id)
            ->where('urgency_level', $ticket->urgency_level)
            ->first();

        if ($action === 'APPROVE') {
            TicketApproval::query()->updateOrCreate(
                ['ticket_id' => $ticket->id, 'level' => $level],
                [
                    'approver_id' => (int) $actor['id'],
                    'decision' => 'APPROVED',
                    'note' => $cleanNote ?: "Disetujui level {$level} oleh {$actor['name']}.",
                    'decided_at' => now(),
                ]
            );

            if ($level === 1 && ($matrix?->require_l2 ?? false)) {
                $ticket->update([
                    'status' => 'IN_APPROVAL',
                    'approval_step' => 2,
                    'needs_revision' => false,
                ]);
                TicketApproval::query()->firstOrCreate(['ticket_id' => $ticket->id, 'level' => 2], ['decision' => 'PENDING']);
                self::logTicket($ticket, (int) $actor['id'], 'IN_APPROVAL', 'IN_APPROVAL', 'APPROVE_L1', $cleanNote ?: "Disetujui L1 oleh {$actor['name']}, lanjut L2.");
                self::notifyRole('pimpinan', 'APPROVAL_QUEUE', "{$ticket->ticket_code} menunggu Approval L2", "{$ticket->title} ({$ticket->urgency_level}).", $ticket->id, $ticket->incident_id);
                self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} disetujui L1", 'Diteruskan ke Approver L2.', $ticket->id, $ticket->incident_id);
            } else {
                $ticket->update([
                    'status' => 'QUEUED',
                    'needs_revision' => false,
                ]);
                self::logTicket($ticket, (int) $actor['id'], 'IN_APPROVAL', 'QUEUED', "APPROVE_L{$level}", $cleanNote ?: "Disetujui penuh oleh {$actor['name']}, masuk antrean unit.");
                self::notifyRole('petugas', 'EXECUTOR_QUEUE', "{$ticket->ticket_code} masuk antrean unit", "{$ticket->title} siap diklaim Executor.", $ticket->id, $ticket->incident_id, $ticket->assigned_unit_id);
                self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} disetujui penuh", 'Tiket masuk antrean unit pelaksana (QUEUED).', $ticket->id, $ticket->incident_id);
            }
        } elseif ($action === 'REQUEST_REVISION') {
            TicketApproval::query()->updateOrCreate(
                ['ticket_id' => $ticket->id, 'level' => $level],
                [
                    'approver_id' => (int) $actor['id'],
                    'decision' => 'REVISION',
                    'note' => $cleanNote,
                    'decided_at' => now(),
                ]
            );
            $ticket->update([
                'needs_revision' => true,
                'revision_note' => $cleanNote,
            ]);
            self::logTicket($ticket, (int) $actor['id'], 'IN_APPROVAL', 'IN_APPROVAL', 'REQUEST_REVISION', $cleanNote);
            self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} perlu revisi (Step L{$level})", $cleanNote, $ticket->id, $ticket->incident_id);
        } elseif ($action === 'REJECT') {
            TicketApproval::query()->updateOrCreate(
                ['ticket_id' => $ticket->id, 'level' => $level],
                [
                    'approver_id' => (int) $actor['id'],
                    'decision' => 'REJECTED',
                    'note' => $cleanNote,
                    'decided_at' => now(),
                ]
            );
            $ticket->update([
                'status' => 'REJECTED',
                'needs_revision' => false,
            ]);
            self::logTicket($ticket, (int) $actor['id'], 'IN_APPROVAL', 'REJECTED', 'REJECT', $cleanNote);
            self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} ditolak", $cleanNote, $ticket->id, $ticket->incident_id);
        } else {
            throw ValidationException::withMessages(['action' => 'Aksi persetujuan tidak valid.']);
        }

        return $ticket->fresh();
    }

    /**
     * Executor claims & starts ticket (QUEUED -> IN_PROGRESS).
     *
     * @param  array<string, string>  $actor
     */
    public static function startExecution(Ticket $ticket, ?string $note, array $actor): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if (! in_array($canonical, ['executor', 'approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Hanya Executor yang dapat mengklaim tiket unit.');
        }

        if ($ticket->status !== 'QUEUED') {
            throw ValidationException::withMessages([
                'status' => 'Tiket harus berstatus QUEUED sebelum diklaim Executor.',
            ]);
        }

        $ticket->update([
            'status' => 'IN_PROGRESS',
            'assigned_executor_id' => (int) $actor['id'],
        ]);

        self::logTicket($ticket, (int) $actor['id'], 'QUEUED', 'IN_PROGRESS', 'START_EXECUTION', trim((string) $note) ?: "Diklaim dan dikerjakan oleh {$actor['name']}.");
        self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} sedang dikerjakan", "Executor {$actor['name']} telah mengklaim dan mengerjakan permohonan Anda.", $ticket->id, $ticket->incident_id);

        return $ticket->fresh();
    }

    /**
     * Executor submits completion proof -> VERIFICATION (HTTP 422 if proof missing).
     *
     * @param  array<string, string>  $actor
     */
    public static function resolveWithEvidence(Ticket $ticket, ?string $filePath, ?string $fileType, ?string $notes, array $actor): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if (! in_array($canonical, ['executor', 'approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Hanya Executor yang dapat menyelesaikan tiket.');
        }

        if (! in_array($ticket->status, ['QUEUED', 'IN_PROGRESS'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Tiket tidak berada pada tahap pelaksanaan.',
            ]);
        }

        $cleanNotes = trim((string) $notes);
        if (empty($filePath) || $cleanNotes === '') {
            throw ValidationException::withMessages([
                'proof_file' => 'Bukti penyelesaian (JPG/PNG/PDF) dan catatan realisasi wajib dilampirkan sebelum mengirim ke tahap VERIFICATION.',
            ]);
        }

        $fromStatus = $ticket->status;

        TicketEvidence::query()->create([
            'ticket_id' => $ticket->id,
            'uploaded_by' => (int) $actor['id'],
            'file_path' => $filePath,
            'file_type' => $fileType ?: 'file',
            'notes' => $cleanNotes,
        ]);

        $now = now();
        $isBreached = $ticket->sla_due_at ? $now->greaterThan($ticket->sla_due_at) : false;

        $ticket->update([
            'status' => 'VERIFICATION',
            'assigned_executor_id' => $ticket->assigned_executor_id ?: (int) $actor['id'],
            'resolved_at' => $now,
            'is_sla_breached' => $isBreached,
        ]);

        self::logTicket($ticket, (int) $actor['id'], $fromStatus, 'VERIFICATION', 'RESOLVE', "Bukti diunggah: {$cleanNotes}");
        self::notifyUser($ticket->requester_id, 'PROOF_UPLOADED', "{$ticket->ticket_code} menunggu konfirmasi Anda", 'Bukti penyelesaian telah diunggah. Silakan Konfirmasi Selesai atau ajukan Belum Sesuai.', $ticket->id, $ticket->incident_id);

        return $ticket->fresh();
    }

    /**
     * Requester confirms completion (CLOSED) or disputes back to IN_PROGRESS (REOPEN, mandatory note).
     *
     * @param  array<string, string>  $actor
     */
    public static function requesterConfirmOrReopen(Ticket $ticket, string $action, ?string $note, array $actor): Ticket
    {
        $canonical = UlinAuthService::canonicalRole($actor['role_key']);
        if ((int) $ticket->requester_id !== (int) $actor['id'] && ! in_array($canonical, ['approver_l2', 'super_admin'], true)) {
            throw new AccessDeniedHttpException('Hanya pemohon pemilik tiket yang dapat mengonfirmasi atau menyanggah hasil.');
        }

        if ($ticket->status !== 'VERIFICATION') {
            throw ValidationException::withMessages([
                'status' => 'Konfirmasi atau sanggahan hanya dapat dilakukan pada tiket berstatus VERIFICATION.',
            ]);
        }

        $action = strtoupper($action);
        $cleanNote = trim((string) $note);

        if ($action === 'CONFIRM_CLOSE') {
            $ticket->update([
                'status' => 'CLOSED',
                'closed_at' => now(),
            ]);
            self::logTicket($ticket, (int) $actor['id'], 'VERIFICATION', 'CLOSED', 'CONFIRM_CLOSE', $cleanNote ?: 'Pemohon mengonfirmasi penyelesaian sudah sesuai.');

            return $ticket->fresh();
        }

        if ($action === 'REQUEST_REOPEN') {
            if ($cleanNote === '') {
                throw ValidationException::withMessages([
                    'note' => 'Alasan sanggahan wajib diisi saat mengembalikan tiket ke pelaksana.',
                ]);
            }

            $ticket->update(['status' => 'IN_PROGRESS']);
            self::logTicket($ticket, (int) $actor['id'], 'VERIFICATION', 'IN_PROGRESS', 'REOPEN', $cleanNote);

            self::notifyRole('petugas', 'EXECUTOR_QUEUE', "{$ticket->ticket_code} disanggah pemohon (IN_PROGRESS)", $cleanNote, $ticket->id, $ticket->incident_id, $ticket->assigned_unit_id);

            return $ticket->fresh();
        }

        throw ValidationException::withMessages(['action' => 'Aksi tidak dikenali.']);
    }

    /**
     * Priority Queue sorting: CRITICAL -> HIGH -> MEDIUM -> LOW, then earliest sla_due_at.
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

            $dueA = $a->sla_due_at?->timestamp ?? PHP_INT_MAX;
            $dueB = $b->sla_due_at?->timestamp ?? PHP_INT_MAX;
            if ($dueA !== $dueB) {
                return $dueA <=> $dueB;
            }

            return $a->id <=> $b->id;
        })->values();
    }

    /**
     * Evaluate SLA (warning >= 75% elapsed, breach) AND auto-escalation for CRITICAL tickets > 50% response SLA without L1 decision.
     *
     * @return array<string, mixed>
     */
    public static function slaMeta(Ticket $ticket): array
    {
        if (! $ticket->sla_due_at || ! $ticket->created_at) {
            return ['percent' => 0, 'warning' => false, 'breached' => false, 'escalated' => (bool) $ticket->is_escalated, 'label' => 'Terjadwal'];
        }

        $isTerminal = in_array($ticket->status, ['VERIFICATION', 'CLOSED', 'REJECTED'], true);
        $now = now();
        $totalSeconds = max(1, $ticket->created_at->diffInSeconds($ticket->sla_due_at, false));
        $elapsedSeconds = max(0, $ticket->created_at->diffInSeconds($now, false));
        $percent = (int) min(100, round(($elapsedSeconds / $totalSeconds) * 100));
        $breached = $ticket->is_sla_breached || (! $isTerminal && $now->greaterThan($ticket->sla_due_at));
        $warning = ! $breached && ! $isTerminal && $percent >= 75;

        if (! $isTerminal && $breached && ! $ticket->is_sla_breached) {
            $ticket->update(['is_sla_breached' => true]);
        }

        // Emergency Escalation: CRITICAL & IN_APPROVAL step 1 & > 50% response SLA elapsed
        if (
            $ticket->urgency_level === 'CRITICAL'
            && $ticket->status === 'IN_APPROVAL'
            && (int) $ticket->approval_step === 1
            && ! $ticket->is_escalated
            && $ticket->sla_response_due_at
        ) {
            $respTotal = max(1, $ticket->created_at->diffInSeconds($ticket->sla_response_due_at, false));
            $respElapsed = max(0, $ticket->created_at->diffInSeconds($now, false));
            if ($respElapsed >= ($respTotal * 0.5)) {
                $ticket->update([
                    'is_escalated' => true,
                    'escalated_at' => $now,
                ]);
                self::logTicket(
                    $ticket,
                    null,
                    'IN_APPROVAL',
                    'IN_APPROVAL',
                    'AUTO_ESCALATED',
                    'Tiket CRITICAL melewati 50% SLA respon tanpa keputusan L1; otomatis ditandai ESCALATED untuk override L2.'
                );
                self::notifyRole('pimpinan', 'ESCALATED', "ESKALASI DARURAT: {$ticket->ticket_code}", 'Tiket CRITICAL melewati 50% SLA respon L1 dan siap di-override.', $ticket->id, $ticket->incident_id);
            }
        }

        if ($warning && ! $ticket->sla_warning_sent) {
            $ticket->update(['sla_warning_sent' => true]);
            self::notifyRole('verifikator', 'SLA_WARNING', "Peringatan SLA >= 75%: {$ticket->ticket_code}", "{$ticket->title} mendekati batas waktu SLA.", $ticket->id, $ticket->incident_id);
        }

        $remainingLabel = $breached
            ? 'Melewati Batas Waktu'
            : ($isTerminal ? 'Selesai Tepat Waktu' : 'Sisa '.self::formatRemainingShort($now, $ticket->sla_due_at));

        return [
            'percent' => $percent,
            'warning' => $warning,
            'breached' => $breached,
            'escalated' => (bool) $ticket->is_escalated,
            'label' => $remainingLabel,
        ];
    }

    private static function formatRemainingShort(Carbon $from, Carbon $to): string
    {
        $minutes = max(1, (int) $from->diffInMinutes($to));
        if ($minutes < 60) {
            return "{$minutes} menit";
        }
        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return "{$hours} jam";
        }
        $days = intdiv($hours, 24);

        return "{$days} hari";
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    public static function logTicket(Ticket $ticket, ?int $actorId, ?string $fromStatus, string $toStatus, string $action, ?string $note): void
    {
        TicketLog::query()->create([
            'ticket_id' => $ticket->id,
            'actor_id' => $actorId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'action' => $action,
            'note' => $note,
        ]);
    }

    public static function notifyUser(int $userId, string $type, string $title, string $message, ?int $ticketId = null, ?int $incidentId = null): void
    {
        UlinNotification::query()->create([
            'user_id' => $userId,
            'ticket_id' => $ticketId,
            'incident_id' => $incidentId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);

        $user = User::query()->find($userId);
        if ($user) {
            RoleNotification::query()->create([
                'role_key' => $user->role_key,
                'title' => $title,
                'detail' => $message,
            ]);
        }
    }

    public static function notifyRole(string $roleKey, string $type, string $title, string $message, ?int $ticketId = null, ?int $incidentId = null, ?int $unitId = null): void
    {
        $query = User::query()->where('role_key', $roleKey);
        if ($unitId !== null && in_array($roleKey, ['kepala_unit', 'petugas'], true)) {
            $unitUsers = (clone $query)->where('unit_id', $unitId)->get();
            $users = $unitUsers->isNotEmpty() ? $unitUsers : $query->get();
        } else {
            $users = $query->get();
        }

        foreach ($users as $user) {
            UlinNotification::query()->create([
                'user_id' => $user->id,
                'ticket_id' => $ticketId,
                'incident_id' => $incidentId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
            ]);
        }

        RoleNotification::query()->create([
            'role_key' => $roleKey,
            'title' => $title,
            'detail' => $message,
        ]);
    }

    public static function autoCloseStaleResolved(): int
    {
        $cutoff = now()->subHours(48);
        $stale = Ticket::query()
            ->where('status', 'VERIFICATION')
            ->whereNotNull('resolved_at')
            ->get()
            ->filter(fn (Ticket $t): bool => $t->resolved_at !== null && $t->resolved_at->lessThanOrEqualTo($cutoff));

        foreach ($stale as $ticket) {
            $ticket->update([
                'status' => 'CLOSED',
                'closed_at' => now(),
            ]);
            self::logTicket(
                $ticket,
                null,
                'VERIFICATION',
                'CLOSED',
                'AUTO_CLOSE_48H',
                'Tiket ditutup otomatis oleh sistem setelah 48 jam berstatus VERIFICATION tanpa sanggahan.'
            );
            self::notifyUser(
                $ticket->requester_id,
                'STATUS_CHANGED',
                "{$ticket->ticket_code} ditutup otomatis",
                'Tiket dikonfirmasi selesai otomatis setelah 48 jam tanpa komplain.',
                $ticket->id,
                $ticket->incident_id
            );
        }

        return $stale->count();
    }

    public static function broadcastIncident(Incident $incident, ?User $actor = null): void
    {
        $title = "Siaga Insiden {$incident->severity_level}: {$incident->title}";
        $message = "{$incident->type} — {$incident->description}";

        foreach (User::query()->get() as $user) {
            UlinNotification::query()->create([
                'user_id' => $user->id,
                'incident_id' => $incident->id,
                'type' => 'INCIDENT_BROADCAST',
                'title' => $title,
                'message' => $message,
            ]);
        }

        foreach (array_keys(UlinAuthService::roleDefinitions()) as $roleKey) {
            RoleNotification::query()->create([
                'role_key' => $roleKey,
                'title' => $title,
                'detail' => $message,
            ]);
        }
    }
}
