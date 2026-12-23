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
        'DRAFT' => 'Draf',
        'SUBMITTED' => 'Diajukan',
        'TRIAGE' => 'Triase Posko',
        'PENDING_APPROVAL_L1' => 'Menunggu Approval L1',
        'PENDING_APPROVAL_L2' => 'Menunggu Approval L2',
        'NEEDS_REVISION' => 'Perlu Revisi',
        'REJECTED' => 'Ditolak',
        'APPROVED' => 'Disetujui (Siap Eksekusi)',
        'IN_PROGRESS' => 'Dalam Pelaksanaan',
        'RESOLVED' => 'Selesai Dieksekusi',
        'CLOSED' => 'Ditutup (Terkonfirmasi)',
        'REOPENED' => 'Dibuka Kembali',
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

    public static function ensureSeeded(): void
    {
        UlinAuthService::ensureSeeded();

        if (Unit::query()->count() === 0) {
            $units = [
                ['code' => 'AKD', 'name' => 'Unit Akademik / SDM', 'description' => 'Menangani dispensasi akademik, presensi, dan penyesuaian kerja saat darurat.'],
                ['code' => 'KES', 'name' => 'Unit Kesehatan & Logistik', 'description' => 'Menangani masker N95, P3K, oksigen portabel, dan logistik kesehatan.'],
                ['code' => 'SAR', 'name' => 'Bagian Sarana & Prasarana', 'description' => 'Menangani ruang aman ber-AC/air purifier, posko darurat, dan fasilitas gedung.'],
                ['code' => 'POS', 'name' => 'Pusat Kendali & Operasional', 'description' => 'Koordinator triase insiden, pemantauan SLA, dan eskalasi lintas unit.'],
            ];
            foreach ($units as $u) {
                Unit::query()->create($u);
            }
        }

        $unitMap = Unit::query()->pluck('id', 'code');

        // Link seeded users to units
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
                    'description' => 'Permohonan dispensasi kuliah, ujian, atau penyesuaian jam kerja akibat kondisi darurat.',
                    'is_active' => true,
                ],
                [
                    'name' => 'Kebutuhan Logistik & Kesehatan',
                    'default_unit_id' => $unitMap['KES'],
                    'description' => 'Permintaan masker N95, tabung oksigen, obat-obatan, P3K, dan air minum bersih.',
                    'is_active' => true,
                ],
                [
                    'name' => 'Penyediaan Fasilitas & Ruang Aman',
                    'default_unit_id' => $unitMap['SAR'],
                    'description' => 'Penyediaan ruang aman ber-AC/air purifier, tenda posko, genset, atau evakuasi.',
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
        $verifikator = User::query()->where('role_key', 'verifikator')->first() ?? $pemohon;
        $kepalaUnit = User::query()->where('role_key', 'kepala_unit')->first() ?? $pemohon;
        $pimpinan = User::query()->where('role_key', 'pimpinan')->first() ?? $pemohon;
        $petugas = User::query()->where('role_key', 'petugas')->first() ?? $pemohon;

        $catFasilitas = ServiceCategory::query()->where('name', 'like', '%Fasilitas%')->first() ?? ServiceCategory::query()->first();
        $catLogistik = ServiceCategory::query()->where('name', 'like', '%Logistik%')->first() ?? $catFasilitas;

        // 1. ULIN-2026-0001 -> PENDING_APPROVAL_L2 (Critical)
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
            'status' => 'PENDING_APPROVAL_L2',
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
            'to_status' => 'SUBMITTED',
            'action' => 'SUBMIT',
            'note' => 'Permohonan ruang aman diajukan.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t1->id,
            'actor_id' => $kepalaUnit->id,
            'from_status' => 'PENDING_APPROVAL_L1',
            'to_status' => 'PENDING_APPROVAL_L2',
            'action' => 'APPROVE_L1',
            'note' => 'Disetujui tingkat 1, diteruskan ke Pimpinan.',
        ]);

        // 2. ULIN-2026-0002 -> IN_PROGRESS (High)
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
            'sla_response_due_at' => now()->subHours(2),
            'sla_due_at' => now()->addHours(10),
            'lat' => -6.8898,
            'lng' => 107.6122,
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t2->id,
            'actor_id' => $pimpinan->id,
            'from_status' => 'PENDING_APPROVAL_L2',
            'to_status' => 'APPROVED',
            'action' => 'APPROVE_L2',
            'note' => 'Disetujui Pimpinan untuk distribusi logistik.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t2->id,
            'actor_id' => $petugas->id,
            'from_status' => 'APPROVED',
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
            'file_path' => 'uploads/evidences/sample-hepa-lab.pdf',
            'file_type' => 'pdf',
            'notes' => '2 unit HEPA terpasang dan diuji dengan indeks PM2.5 normal.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t3->id,
            'actor_id' => $petugas->id,
            'from_status' => 'IN_PROGRESS',
            'to_status' => 'RESOLVED',
            'action' => 'RESOLVE',
            'note' => 'Bukti pemenuhan telah diunggah.',
        ]);
        TicketLog::query()->create([
            'ticket_id' => $t3->id,
            'actor_id' => $pemohon->id,
            'from_status' => 'RESOLVED',
            'to_status' => 'CLOSED',
            'action' => 'CONFIRM_CLOSE',
            'note' => 'Pemohon mengonfirmasi layanan selesai dengan baik.',
        ]);
    }

    /**
     * Generate next unique ticket code: ULIN-YYYY-XXXX.
     */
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
     * Create or save a draft ticket with automatic unit routing and SLA calculation.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $actor
     */
    public static function createTicket(array $data, array $actor, bool $isDraft = false): Ticket
    {
        self::ensureSeeded();

        $incident = Incident::query()->findOrFail($data['incident_id']);
        if (! $isDraft && $incident->status !== 'ACTIVE') {
            throw ValidationException::withMessages([
                'incident_id' => 'Pengajuan baru hanya dapat dikirim pada insiden berstatus ACTIVE.',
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

        $initialStatus = $isDraft ? 'DRAFT' : 'PENDING_APPROVAL_L1';
        if (! $isDraft && ! empty($data['needs_triage'])) {
            $initialStatus = 'TRIAGE';
        }

        return DB::transaction(function () use ($data, $actor, $incident, $category, $urgency, $responseHours, $resolutionHours, $initialStatus, $isDraft, $matrix): Ticket {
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
                'status' => $isDraft ? 'DRAFT' : 'SUBMITTED',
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
                $isDraft ? 'DRAFT' : 'SUBMITTED',
                $isDraft ? 'SAVE_DRAFT' : 'SUBMIT',
                $isDraft ? 'Tiket disimpan sebagai draf.' : "Tiket diajukan ke {$category->defaultUnit?->name} ({$urgency})."
            );

            if (! $isDraft) {
                $ticket->update(['status' => $initialStatus]);
                self::logTicket(
                    $ticket,
                    (int) $actor['id'],
                    'SUBMITTED',
                    $initialStatus,
                    'AUTO_ROUTE',
                    "Auto-routing ke {$category->defaultUnit?->name}. SLA selesai {$resolutionHours} jam."
                );

                if ($initialStatus === 'PENDING_APPROVAL_L1') {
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
                        "Tiket baru {$ticket->ticket_code} menunggu Approval L1",
                        "{$ticket->title} ({$urgency}) perlu ditinjau.",
                        $ticket->id,
                        $incident->id,
                        $ticket->assigned_unit_id
                    );
                } else {
                    self::notifyRole(
                        'verifikator',
                        'TRIAGE_QUEUE',
                        "Tiket {$ticket->ticket_code} masuk antrean Triase",
                        "{$ticket->title} menunggu validasi Dispatcher.",
                        $ticket->id,
                        $incident->id
                    );
                }

                self::notifyUser(
                    (int) $actor['id'],
                    'STATUS_CHANGED',
                    "Pengajuan {$ticket->ticket_code} terkirim",
                    'Status saat ini: '.self::statusLabel($initialStatus),
                    $ticket->id,
                    $incident->id
                );
            }

            return $ticket->fresh();
        });
    }

    /**
     * Edit an existing ticket (only allowed in DRAFT or NEEDS_REVISION by its requester).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $actor
     */
    public static function updateDraftOrRevisionTicket(Ticket $ticket, array $data, array $actor, bool $resubmit = true): Ticket
    {
        if ((int) $ticket->requester_id !== (int) $actor['id']) {
            throw new AccessDeniedHttpException('Anda tidak berhak mengubah tiket milik pemohon lain.');
        }

        if (! in_array($ticket->status, ['DRAFT', 'NEEDS_REVISION'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Tiket hanya dapat diedit saat status DRAFT atau NEEDS_REVISION.',
            ]);
        }

        $fromStatus = $ticket->status;
        $category = ServiceCategory::query()->findOrFail($data['service_category_id']);
        $urgency = strtoupper((string) ($data['urgency_level'] ?? $ticket->urgency_level));

        $ticket->update([
            'service_category_id' => $category->id,
            'assigned_unit_id' => $category->default_unit_id,
            'title' => $data['title'],
            'description' => $data['description'],
            'location' => $data['location'],
            'urgency_level' => $urgency,
            'supporting_attachment' => $data['supporting_attachment'] ?? $ticket->supporting_attachment,
        ]);

        if ($resubmit) {
            $nextStatus = 'PENDING_APPROVAL_L1';
            $ticket->update(['status' => $nextStatus]);
            self::logTicket(
                $ticket,
                (int) $actor['id'],
                $fromStatus,
                $nextStatus,
                'RESUBMIT',
                'Pemohon memperbarui data dan mengirim ulang permohonan.'
            );
            self::notifyRole(
                'kepala_unit',
                'APPROVAL_QUEUE',
                "Revisi selesai: {$ticket->ticket_code}",
                "{$ticket->title} dikirim ulang oleh pemohon.",
                $ticket->id,
                $ticket->incident_id,
                $ticket->assigned_unit_id
            );
        } else {
            self::logTicket($ticket, (int) $actor['id'], $fromStatus, $fromStatus, 'UPDATE_DRAFT', 'Draf diperbarui.');
        }

        return $ticket->fresh();
    }

    /**
     * Dispatcher triage: override urgency and/or re-route unit, then send to L1.
     *
     * @param  array<string, string>  $actor
     */
    public static function triageTicket(Ticket $ticket, string $urgencyLevel, int $unitId, ?string $note, array $actor): Ticket
    {
        if (! in_array($actor['role_key'], ['verifikator', 'pimpinan'], true)) {
            throw new AccessDeniedHttpException('Hanya Dispatcher atau Pimpinan yang dapat melakukan triase.');
        }

        $urgency = strtoupper($urgencyLevel);
        $matrix = ApprovalMatrix::query()
            ->where('service_category_id', $ticket->service_category_id)
            ->where('urgency_level', $urgency)
            ->first();

        $fromStatus = $ticket->status;
        $toStatus = in_array($fromStatus, ['SUBMITTED', 'TRIAGE'], true) ? 'PENDING_APPROVAL_L1' : $fromStatus;

        $ticket->update([
            'urgency_level' => $urgency,
            'assigned_unit_id' => $unitId,
            'sla_due_at' => $ticket->created_at->copy()->addHours($matrix?->sla_resolution_hours ?? 24),
            'status' => $toStatus,
        ]);

        $unitName = Unit::query()->find($unitId)?->name ?? '-';
        self::logTicket(
            $ticket,
            (int) $actor['id'],
            $fromStatus,
            $toStatus,
            'TRIAGE_OVERRIDE',
            trim(($note ? $note.' · ' : '')."Urgensi: {$urgency}, Unit tujuan: {$unitName}.")
        );

        TicketApproval::query()->firstOrCreate(
            ['ticket_id' => $ticket->id, 'level' => 1],
            ['decision' => 'PENDING']
        );

        self::notifyUser(
            $ticket->requester_id,
            'STATUS_CHANGED',
            "Triase selesai untuk {$ticket->ticket_code}",
            "Dialihkan ke {$unitName} dengan prioritas {$urgency}.",
            $ticket->id,
            $ticket->incident_id
        );

        return $ticket->fresh();
    }

    /**
     * L1 / L2 Approval decision with strict role & level isolation and mandatory notes for reject/revision.
     *
     * @param  array<string, string>  $actor
     */
    public static function decideApproval(Ticket $ticket, string $action, ?string $note, array $actor): Ticket
    {
        $action = strtoupper($action);
        $cleanNote = trim((string) $note);

        if (in_array($action, ['REJECT', 'REQUEST_REVISION'], true) && $cleanNote === '') {
            throw ValidationException::withMessages([
                'note' => 'Alasan atau catatan wajib diisi untuk aksi penolakan atau permintaan revisi.',
            ]);
        }

        $role = $actor['role_key'];
        $fromStatus = $ticket->status;

        if ($fromStatus === 'PENDING_APPROVAL_L1') {
            if (! in_array($role, ['kepala_unit', 'pimpinan'], true)) {
                throw new AccessDeniedHttpException('Hanya Approver L1 (Kepala Unit) yang berwenang memproses tahap L1.');
            }
            $level = 1;
        } elseif ($fromStatus === 'PENDING_APPROVAL_L2') {
            if ($role !== 'pimpinan') {
                throw new AccessDeniedHttpException('Approver L1 tidak berwenang menyetujui tahap L2 (khusus Pimpinan).');
            }
            $level = 2;
        } else {
            throw ValidationException::withMessages([
                'status' => "Tiket {$ticket->ticket_code} tidak sedang berada di antrean persetujuan.",
            ]);
        }

        $matrix = ApprovalMatrix::query()
            ->where('service_category_id', $ticket->service_category_id)
            ->where('urgency_level', $ticket->urgency_level)
            ->first();

        if ($action === 'APPROVE') {
            $nextStatus = ($level === 1 && ($matrix?->require_l2 ?? false))
                ? 'PENDING_APPROVAL_L2'
                : 'APPROVED';

            TicketApproval::query()->updateOrCreate(
                ['ticket_id' => $ticket->id, 'level' => $level],
                [
                    'approver_id' => (int) $actor['id'],
                    'decision' => 'APPROVED',
                    'note' => $cleanNote ?: "Disetujui level {$level} oleh {$actor['name']}.",
                    'decided_at' => now(),
                ]
            );

            $ticket->update(['status' => $nextStatus]);
            self::logTicket($ticket, (int) $actor['id'], $fromStatus, $nextStatus, "APPROVE_L{$level}", $cleanNote ?: "Disetujui oleh {$actor['name']}.");

            if ($nextStatus === 'PENDING_APPROVAL_L2') {
                TicketApproval::query()->firstOrCreate(['ticket_id' => $ticket->id, 'level' => 2], ['decision' => 'PENDING']);
                self::notifyRole('pimpinan', 'APPROVAL_QUEUE', "{$ticket->ticket_code} menunggu Approval L2", "{$ticket->title} ({$ticket->urgency_level}).", $ticket->id, $ticket->incident_id);
            } else {
                self::notifyRole('petugas', 'EXECUTOR_QUEUE', "{$ticket->ticket_code} siap dieksekusi", "{$ticket->title} telah disetujui penuh.", $ticket->id, $ticket->incident_id, $ticket->assigned_unit_id);
            }

            self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} disetujui L{$level}", 'Status: '.self::statusLabel($nextStatus), $ticket->id, $ticket->incident_id);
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
            $ticket->update(['status' => 'NEEDS_REVISION']);
            self::logTicket($ticket, (int) $actor['id'], $fromStatus, 'NEEDS_REVISION', 'REQUEST_REVISION', $cleanNote);
            self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} perlu revisi", $cleanNote, $ticket->id, $ticket->incident_id);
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
            $ticket->update(['status' => 'REJECTED']);
            self::logTicket($ticket, (int) $actor['id'], $fromStatus, 'REJECTED', 'REJECT', $cleanNote);
            self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} ditolak", $cleanNote, $ticket->id, $ticket->incident_id);
        } else {
            throw ValidationException::withMessages(['action' => 'Aksi persetujuan tidak valid.']);
        }

        return $ticket->fresh();
    }

    /**
     * Executor claims / starts execution (APPROVED / REOPENED -> IN_PROGRESS).
     *
     * @param  array<string, string>  $actor
     */
    public static function startExecution(Ticket $ticket, ?string $note, array $actor): Ticket
    {
        if (! in_array($actor['role_key'], ['petugas', 'pimpinan'], true)) {
            throw new AccessDeniedHttpException('Hanya Executor yang dapat memulai pelaksanaan tiket.');
        }

        if (! in_array($ticket->status, ['APPROVED', 'REOPENED'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Tiket harus berstatus APPROVED atau REOPENED sebelum dikerjakan.',
            ]);
        }

        $fromStatus = $ticket->status;
        $ticket->update([
            'status' => 'IN_PROGRESS',
            'assigned_executor_id' => (int) $actor['id'],
        ]);

        self::logTicket($ticket, (int) $actor['id'], $fromStatus, 'IN_PROGRESS', 'START_EXECUTION', trim((string) $note) ?: "Eksekusi dimulai oleh {$actor['name']}.");
        self::notifyUser($ticket->requester_id, 'STATUS_CHANGED', "{$ticket->ticket_code} sedang dikerjakan", "Petugas {$actor['name']} sedang mengeksekusi permohonan Anda.", $ticket->id, $ticket->incident_id);

        return $ticket->fresh();
    }

    /**
     * Executor completes execution with mandatory Proof of Completion (HTTP 422 if missing).
     *
     * @param  array<string, string>  $actor
     */
    public static function resolveWithEvidence(Ticket $ticket, ?string $filePath, ?string $fileType, ?string $notes, array $actor): Ticket
    {
        if (! in_array($actor['role_key'], ['petugas', 'pimpinan'], true)) {
            throw new AccessDeniedHttpException('Hanya Executor yang dapat menyelesaikan tiket.');
        }

        if (! in_array($ticket->status, ['APPROVED', 'IN_PROGRESS', 'REOPENED'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Tiket tidak berada pada tahap pelaksanaan.',
            ]);
        }

        $cleanNotes = trim((string) $notes);
        if (empty($filePath) || $cleanNotes === '') {
            throw ValidationException::withMessages([
                'proof_file' => 'Bukti penyelesaian (JPG/PNG/PDF) dan catatan realisasi wajib dilampirkan sebelum mengubah status menjadi RESOLVED.',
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
            'status' => 'RESOLVED',
            'assigned_executor_id' => $ticket->assigned_executor_id ?: (int) $actor['id'],
            'resolved_at' => $now,
            'is_sla_breached' => $isBreached,
        ]);

        self::logTicket($ticket, (int) $actor['id'], $fromStatus, 'RESOLVED', 'RESOLVE', "Bukti diunggah: {$cleanNotes}");
        self::notifyUser($ticket->requester_id, 'PROOF_UPLOADED', "{$ticket->ticket_code} selesai dieksekusi", 'Bukti penyelesaian telah diunggah. Silakan konfirmasi penutupan atau ajukan reopen.', $ticket->id, $ticket->incident_id);
        self::notifyRole('pimpinan', 'STATUS_CHANGED', "{$ticket->ticket_code} berstatus RESOLVED", "Diselesaikan oleh {$actor['name']}.", $ticket->id, $ticket->incident_id);

        return $ticket->fresh();
    }

    /**
     * Requester confirms completion (CLOSED) or requests reopen (REOPENED -> IN_PROGRESS).
     *
     * @param  array<string, string>  $actor
     */
    public static function requesterConfirmOrReopen(Ticket $ticket, string $action, ?string $note, array $actor): Ticket
    {
        if ((int) $ticket->requester_id !== (int) $actor['id'] && $actor['role_key'] !== 'pimpinan') {
            throw new AccessDeniedHttpException('Hanya pemohon pemilik tiket yang dapat mengonfirmasi atau membuka kembali tiket.');
        }

        if ($ticket->status !== 'RESOLVED') {
            throw ValidationException::withMessages([
                'status' => 'Konfirmasi atau reopen hanya dapat dilakukan pada tiket berstatus RESOLVED.',
            ]);
        }

        $action = strtoupper($action);
        $cleanNote = trim((string) $note);

        if ($action === 'CONFIRM_CLOSE') {
            $ticket->update([
                'status' => 'CLOSED',
                'closed_at' => now(),
            ]);
            self::logTicket($ticket, (int) $actor['id'], 'RESOLVED', 'CLOSED', 'CONFIRM_CLOSE', $cleanNote ?: 'Pemohon mengonfirmasi penyelesaian sudah sesuai.');

            return $ticket->fresh();
        }

        if ($action === 'REQUEST_REOPEN') {
            if ($cleanNote === '') {
                throw ValidationException::withMessages([
                    'note' => 'Alasan penolakan bukti wajib diisi saat mengajukan pembukaan kembali (REOPEN).',
                ]);
            }

            $ticket->update(['status' => 'REOPENED']);
            self::logTicket($ticket, (int) $actor['id'], 'RESOLVED', 'REOPENED', 'REQUEST_REOPEN', $cleanNote);

            $ticket->update(['status' => 'IN_PROGRESS']);
            self::logTicket($ticket, (int) $actor['id'], 'REOPENED', 'IN_PROGRESS', 'AUTO_RETURN_EXECUTION', 'Tiket dikembalikan ke Executor untuk tindak lanjut ulang.');

            self::notifyRole('petugas', 'EXECUTOR_QUEUE', "{$ticket->ticket_code} dibuka kembali (REOPENED)", $cleanNote, $ticket->id, $ticket->incident_id, $ticket->assigned_unit_id);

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
     * Compute SLA state (warning >= 75% elapsed, or breached) and trigger warning notification once.
     *
     * @return array<string, mixed>
     */
    public static function slaMeta(Ticket $ticket): array
    {
        if (! $ticket->sla_due_at || ! $ticket->created_at) {
            return ['percent' => 0, 'warning' => false, 'breached' => false, 'label' => 'Terjadwal'];
        }

        $isTerminal = in_array($ticket->status, ['RESOLVED', 'CLOSED', 'REJECTED'], true);
        $now = now();
        $totalSeconds = max(1, $ticket->created_at->diffInSeconds($ticket->sla_due_at, false));
        $elapsedSeconds = max(0, $ticket->created_at->diffInSeconds($now, false));
        $percent = (int) min(100, round(($elapsedSeconds / $totalSeconds) * 100));
        $breached = $ticket->is_sla_breached || (! $isTerminal && $now->greaterThan($ticket->sla_due_at));
        $warning = ! $breached && ! $isTerminal && $percent >= 75;

        if (! $isTerminal && $breached && ! $ticket->is_sla_breached) {
            $ticket->update(['is_sla_breached' => true]);
        }

        if ($warning && ! $ticket->sla_warning_sent) {
            $ticket->update(['sla_warning_sent' => true]);
            self::notifyRole('verifikator', 'SLA_WARNING', "Peringatan SLA >= 75%: {$ticket->ticket_code}", "{$ticket->title} mendekati batas waktu SLA.", $ticket->id, $ticket->incident_id);
        }

        $remainingLabel = $breached
            ? 'Melewati SLA'
            : ($isTerminal ? 'Selesai dalam SLA' : 'Sisa '.self::formatRemainingShort($now, $ticket->sla_due_at));

        return [
            'percent' => $percent,
            'warning' => $warning,
            'breached' => $breached,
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

    /**
     * Auto-close RESOLVED tickets that have been waiting without complaint for >= 48 hours.
     */
    public static function autoCloseStaleResolved(): int
    {
        $cutoff = now()->subHours(48);
        $stale = Ticket::query()
            ->where('status', 'RESOLVED')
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
                'RESOLVED',
                'CLOSED',
                'AUTO_CLOSE_48H',
                'Tiket ditutup otomatis oleh sistem setelah 48 jam berstatus RESOLVED tanpa komplain.'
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
