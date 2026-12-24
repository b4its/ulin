<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\EmergencyRequest;
use App\Models\RoleNotification;

class UlinWorkflowStore
{
    public static function ensureSeeded(): void
    {
        if (EmergencyRequest::query()->count() === 0) {
            foreach (UlinDummyData::requests() as $item) {
                $stage = match ($item['code']) {
                    'UL-0151' => 'pimpinan',
                    'UL-0150' => 'tindak_lanjut',
                    default => 'selesai',
                };
                $handler = match ($item['code']) {
                    'UL-0151' => 'Ibu Ratna · Pimpinan',
                    'UL-0150' => 'Arif Wibowo · Petugas lapangan',
                    default => 'Selesai (Terkonfirmasi)',
                };

                EmergencyRequest::query()->create([
                    'code' => $item['code'],
                    'title' => $item['title'],
                    'unit' => $item['unit'],
                    'location' => $item['location'],
                    'priority' => $item['priority'],
                    'priority_detail' => $item['priority_detail'],
                    'deadline' => $item['deadline'],
                    'remaining' => $item['remaining'],
                    'status' => $item['status'],
                    'status_tone' => $item['status_tone'],
                    'stage' => $stage,
                    'current_handler' => $handler,
                    'requester' => 'Dina Pratiwi',
                    'proof_file' => $item['code'] === 'UL-0149' ? 'bukti-pemenuhan-UL-0149.pdf' : null,
                    'description' => $item['description'],
                    'needs' => $item['needs'],
                    'needs_short' => $item['needs_short'],
                    'field_tasks' => $item['field_tasks'],
                    'lat' => $item['lat'],
                    'lng' => $item['lng'],
                    'last_note' => $item['last_note'],
                ]);
            }
        }

        if (AuditLog::query()->count() === 0) {
            foreach (UlinDummyData::auditLogs() as $log) {
                AuditLog::query()->create([
                    'reference' => $log['reference'],
                    'activity' => $log['activity'],
                    'actor' => $log['actor'],
                    'note' => $log['note'],
                    'category' => $log['category'],
                    'logged_time' => $log['time'],
                ]);
            }
        }

        if (RoleNotification::query()->count() === 0) {
            $now = now();
            $initial = [
                ['role_key' => 'pemohon', 'title' => 'UL-0151 diteruskan ke Pimpinan', 'detail' => 'Permohonan Ruang aman berfilter udara sedang ditinjau Ibu Ratna.', 'created_at' => $now->copy()->subMinutes(2)],
                ['role_key' => 'pemohon', 'title' => 'UL-0150 dalam pelaksanaan', 'detail' => 'Petugas lapangan Arif Wibowo sedang menyiapkan distribusi masker.', 'created_at' => $now->copy()->subHour()],
                ['role_key' => 'pemohon', 'title' => 'UL-0149 selesai & terdokumentasi', 'detail' => 'Pemurnian udara ruang laboratorium telah dikonfirmasi.', 'created_at' => $now->copy()->subDays(3)],
                ['role_key' => 'verifikator', 'title' => 'UL-0151 telah terverifikasi', 'detail' => 'Berkas unit sarana sudah diteruskan ke Kepala Unit.', 'created_at' => $now->copy()->subMinutes(30)],
                ['role_key' => 'kepala_unit', 'title' => 'UL-0151 disetujui tingkat 1', 'detail' => 'Menunggu keputusan akhir dari Pimpinan.', 'created_at' => $now->copy()->subMinutes(15)],
                ['role_key' => 'pimpinan', 'title' => 'UL-0151 menunggu keputusan Anda', 'detail' => 'Ruang aman berfilter udara · Kritis, sisa 3 jam.', 'created_at' => $now->copy()->subMinutes(2)],
                ['role_key' => 'pimpinan', 'title' => 'UL-0149 selesai & terdokumentasi', 'detail' => 'Bukti pemenuhan telah diunggah oleh Arif Wibowo.', 'created_at' => $now->copy()->subDays(3)],
                ['role_key' => 'petugas', 'title' => 'UL-0150 siap dilaksanakan', 'detail' => 'Posko oksigen & masker medis telah disetujui Pimpinan.', 'created_at' => $now->copy()->subHour()],
            ];

            foreach ($initial as $row) {
                $notif = new RoleNotification([
                    'role_key' => $row['role_key'],
                    'title' => $row['title'],
                    'detail' => $row['detail'],
                ]);
                $notif->created_at = $row['created_at'];
                $notif->updated_at = $row['created_at'];
                $notif->save();
            }
        }
    }

    /**
     * Informational role-specific notifications from real DB (max 5 records, within 2 weeks).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function notificationsForRole(string $roleKey): array
    {
        self::ensureSeeded();
        $now = time();
        $twoWeeksAgo = now()->subDays(14);

        return RoleNotification::query()
            ->where('role_key', $roleKey)
            ->where('created_at', '>=', $twoWeeksAgo)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (RoleNotification $n) use ($now): array {
                $ts = $n->created_at?->timestamp ?? $now;

                return [
                    'id' => $n->id,
                    'title' => $n->title,
                    'detail' => $n->detail,
                    'timestamp' => $ts,
                    'time' => self::formatRelativeTimeId($ts, $now),
                ];
            })
            ->all();
    }

    public static function formatRelativeTimeId(int $timestamp, ?int $now = null): string
    {
        $diff = max(1, ($now ?? time()) - $timestamp);

        if ($diff < 60) {
            return "{$diff} detik yang lalu";
        }
        if ($diff < 3600) {
            $minutes = intdiv($diff, 60);

            return "{$minutes} menit yang lalu";
        }
        if ($diff < 86400) {
            $hours = intdiv($diff, 3600);

            return "{$hours} jam yang lalu";
        }

        $days = min(14, intdiv($diff, 86400));

        return "{$days} hari yang lalu";
    }

    private static function pushNotification(string $roleKey, string $title, string $detail): void
    {
        self::ensureSeeded();
        RoleNotification::query()->create([
            'role_key' => $roleKey,
            'title' => $title,
            'detail' => $detail,
        ]);
    }

    /**
     * Broadcast a custom notification to selected target roles (e.g., by Pimpinan).
     *
     * @param  array<int, string>  $targetRoles
     * @param  array<string, string>  $actor
     */
    public static function broadcastNotification(string $title, string $detail, array $targetRoles, array $actor): void
    {
        $validRoles = array_keys(UlinAuthService::roleDefinitions());
        $targets = array_values(array_intersect($targetRoles, $validRoles));

        if ($targets === []) {
            $targets = $validRoles;
        }

        foreach ($targets as $roleKey) {
            self::pushNotification($roleKey, $title, $detail);
        }

        $targetLabels = implode(', ', array_map(
            fn (string $r): string => UlinAuthService::roleDefinitions()[$r]['label'] ?? $r,
            $targets
        ));

        self::recordAudit('INFO', 'Siaran notifikasi', $actor['name'], "{$title} (Target: {$targetLabels})", 'notifikasi');
    }

    /**
     * Get all requests from real DB.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allRequests(): array
    {
        self::ensureSeeded();

        return EmergencyRequest::query()
            ->orderByDesc('code')
            ->get()
            ->map(fn (EmergencyRequest $r): array => self::formatRequest($r))
            ->all();
    }

    /**
     * Get all audit logs from real DB.
     *
     * @return array<int, array<string, string>>
     */
    public static function allAudits(): array
    {
        self::ensureSeeded();

        return AuditLog::query()
            ->orderByDesc('id')
            ->get()
            ->map(fn (AuditLog $a): array => [
                'time' => $a->logged_time,
                'reference' => $a->reference,
                'activity' => $a->activity,
                'actor' => $a->actor,
                'note' => $a->note,
                'category' => $a->category,
            ])
            ->all();
    }

    /**
     * Find a request by code.
     *
     * @return array<string, mixed>
     */
    public static function findRequest(?string $code = null): array
    {
        self::ensureSeeded();
        if (! $code) {
            $first = EmergencyRequest::query()->orderByDesc('code')->first();

            return self::formatRequest($first);
        }

        $normalized = strtoupper(trim($code));
        if ($normalized === 'RG-0151') {
            $normalized = 'UL-0151';
        }

        $found = EmergencyRequest::query()->where('code', $normalized)->first()
            ?? EmergencyRequest::query()->orderByDesc('code')->first();

        return self::formatRequest($found);
    }

    /**
     * Create a new emergency request in real DB and route it to Verifikator.
     *
     * @param  array<string, string>  $data
     * @param  array<string, string>  $actor
     * @return array<string, mixed>
     */
    public static function createRequest(array $data, array $actor): array
    {
        self::ensureSeeded();
        $nextNumber = 151 + EmergencyRequest::query()->count();
        $code = 'UL-0'.$nextNumber;

        $priorityLabel = str_contains($data['priority'], 'Kritis')
            ? 'Kritis'
            : (str_contains($data['priority'], 'Tinggi') ? 'Tinggi' : 'Sedang');

        $record = EmergencyRequest::query()->create([
            'code' => $code,
            'title' => $data['title'],
            'unit' => $data['unit'],
            'location' => $data['location'],
            'priority' => $priorityLabel,
            'priority_detail' => $data['priority'],
            'deadline' => $data['deadline'],
            'remaining' => "{$priorityLabel}, baru diajukan",
            'status' => 'Menunggu verifikasi',
            'status_tone' => 'gold',
            'stage' => 'verifikasi',
            'current_handler' => 'Rina Mahendra · Verifikator',
            'requester' => $actor['name'],
            'proof_file' => null,
            'description' => $data['description'],
            'needs' => [$data['description']],
            'needs_short' => [$data['title']],
            'field_tasks' => [
                'Koordinasi lokasi di '.$data['location'],
                'Pemenuhan kebutuhan sesuai rincian permohonan',
            ],
            'lat' => -0.5022,
            'lng' => 117.1515,
            'last_note' => 'Permohonan baru diajukan oleh '.$actor['name'].'. Menunggu verifikasi kelengkapan.',
        ]);

        self::recordAudit($code, 'Diajukan', $actor['name'], "Permohonan baru dari {$data['unit']}: {$data['title']}.", 'pengajuan');
        self::pushNotification('verifikator', "Permohonan baru {$code}", "{$data['title']} dari {$data['unit']} menunggu verifikasi.");
        self::pushNotification('pemohon', "Pengajuan {$code} terkirim", 'Permohonan Anda diteruskan ke Rina Mahendra (Verifikator).');

        return self::formatRequest($record);
    }

    /**
     * Advance approval workflow stage in real DB.
     */
    public static function applyDecision(string $code, string $decision, ?string $note, array $actor): array
    {
        self::ensureSeeded();
        $item = EmergencyRequest::query()->where('code', $code)->firstOrFail();

        if ($decision === 'verifikasi') {
            $item->stage = 'tingkat1';
            $item->status = 'Menunggu persetujuan tingkat 1';
            $item->current_handler = 'Bapak Satria · Kepala Unit';
            $item->last_note = $note ?: 'Kelengkapan berkas dan lokasi diverifikasi oleh '.$actor['name'].'.';
            self::recordAudit($code, 'Verifikasi', $actor['name'], $item->last_note, 'verifikasi');
            self::pushNotification('kepala_unit', "{$code} menunggu persetujuan tingkat 1", "Telah diverifikasi oleh {$actor['name']}.");
            self::pushNotification('pemohon', "{$code} lolos verifikasi", 'Permohonan Anda sedang ditinjau Kepala Unit.');
        } elseif ($decision === 'tingkat1') {
            $item->stage = 'pimpinan';
            $item->status = 'Menunggu keputusan pimpinan';
            $item->current_handler = 'Ibu Ratna · Pimpinan';
            $item->last_note = $note ?: 'Kesiapan ruang dan stok disetujui tingkat 1 oleh '.$actor['name'].'.';
            self::recordAudit($code, 'Persetujuan tingkat 1', $actor['name'], $item->last_note, 'persetujuan');
            self::pushNotification('pimpinan', "{$code} menunggu keputusan Anda", "Disetujui tingkat 1 oleh {$actor['name']}.");
            self::pushNotification('pemohon', "{$code} disetujui tingkat 1", 'Permohonan diteruskan ke Pimpinan untuk keputusan akhir.');
        } elseif ($decision === 'setujui') {
            $item->stage = 'tindak_lanjut';
            $item->status = 'Dalam pelaksanaan';
            $item->current_handler = 'Arif Wibowo · Petugas lapangan';
            $item->last_note = $note ?: 'Disetujui oleh '.$actor['name'].'. Diteruskan ke petugas lapangan.';
            self::recordAudit($code, 'Keputusan pimpinan (Disetujui)', $actor['name'], $item->last_note, 'keputusan');
            self::pushNotification('petugas', "{$code} siap dilaksanakan", "Disetujui oleh {$actor['name']}. Silakan unggah bukti pemenuhan.");
            self::pushNotification('pemohon', "{$code} disetujui Pimpinan", 'Petugas lapangan akan segera melaksanakan permohonan Anda.');
        } elseif ($decision === 'revisi') {
            $item->stage = 'revisi';
            $item->status = 'Perlu revisi pemohon';
            $item->current_handler = $item->requester.' · Pemohon';
            $item->last_note = $note ?: 'Diminta revisi oleh '.$actor['name'].'.';
            self::recordAudit($code, 'Permintaan revisi', $actor['name'], $item->last_note, 'keputusan');
            self::pushNotification('pemohon', "{$code} memerlukan revisi", $item->last_note);
        } elseif ($decision === 'tolak') {
            $item->stage = 'ditolak';
            $item->status = 'Ditolak';
            $item->current_handler = 'Ditutup (Ditolak)';
            $item->last_note = $note ?: 'Ditolak oleh '.$actor['name'].'.';
            self::recordAudit($code, 'Permohonan ditolak', $actor['name'], $item->last_note, 'keputusan');
            self::pushNotification('pemohon', "{$code} ditolak", $item->last_note);
        }

        $item->save();

        return self::formatRequest($item);
    }

    /**
     * Save proof of completion in real DB and mark request as completed.
     */
    public static function completeFollowUp(string $code, string $proofFileName, array $actor): array
    {
        self::ensureSeeded();
        $item = EmergencyRequest::query()->where('code', $code)->firstOrFail();

        $item->stage = 'selesai';
        $item->status = 'Selesai';
        $item->current_handler = 'Selesai (Terkonfirmasi)';
        $item->proof_file = $proofFileName;
        $item->last_note = "Bukti pemenuhan ({$proofFileName}) diunggah dan dikonfirmasi selesai oleh {$actor['name']}.";
        $item->save();

        self::recordAudit($code, 'Unggah bukti & Selesai', $actor['name'], $item->last_note, 'bukti');
        self::pushNotification('pemohon', "{$code} telah selesai", "Bukti pemenuhan ({$proofFileName}) telah diunggah oleh {$actor['name']}.");
        self::pushNotification('pimpinan', "{$code} selesai dilaksanakan", "Petugas {$actor['name']} mengunggah bukti {$proofFileName}.");

        return self::formatRequest($item);
    }

    /**
     * Compute dynamic dashboard KPI counts from real DB.
     *
     * @return array<int, array<string, string>>
     */
    public static function dashboardKpis(): array
    {
        self::ensureSeeded();
        $total = EmergencyRequest::query()->count();
        $inProgress = EmergencyRequest::query()->whereIn('stage', ['verifikasi', 'tingkat1', 'tindak_lanjut'])->count();
        $waitingApproval = EmergencyRequest::query()->where('stage', 'pimpinan')->count();
        $completed = EmergencyRequest::query()->where('stage', 'selesai')->count();

        return [
            ['value' => (string) $total, 'label' => 'Total pengajuan', 'accent' => 'bg-ulin-espresso'],
            ['value' => (string) $inProgress, 'label' => 'Dalam proses', 'accent' => 'bg-ulin-gold'],
            ['value' => (string) $waitingApproval, 'label' => 'Menunggu persetujuan', 'accent' => 'bg-ulin-amber', 'highlight' => 'true'],
            ['value' => (string) $completed, 'label' => 'Sudah selesai', 'accent' => 'bg-ulin-espresso'],
        ];
    }

    public static function reset(): void
    {
        EmergencyRequest::query()->delete();
        AuditLog::query()->delete();
        RoleNotification::query()->delete();
        self::ensureSeeded();
    }

    private static function recordAudit(string $code, string $activity, string $actor, string $note, string $category): void
    {
        AuditLog::query()->create([
            'reference' => $code,
            'activity' => $activity,
            'actor' => $actor,
            'note' => $note,
            'category' => $category,
            'logged_time' => now('Asia/Jakarta')->format('H.i'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function formatRequest(EmergencyRequest $r): array
    {
        return [
            'code' => $r->code,
            'title' => $r->title,
            'unit' => $r->unit,
            'location' => $r->location,
            'priority' => $r->priority,
            'priority_detail' => $r->priority_detail,
            'deadline' => $r->deadline,
            'remaining' => $r->remaining,
            'status' => $r->status,
            'status_tone' => $r->status_tone,
            'stage' => $r->stage,
            'current_handler' => $r->current_handler,
            'requester' => $r->requester,
            'proof_file' => $r->proof_file,
            'description' => $r->description,
            'needs' => $r->needs ?? [],
            'needs_short' => $r->needs_short ?? [],
            'field_tasks' => $r->field_tasks ?? [],
            'lat' => $r->lat,
            'lng' => $r->lng,
            'last_note' => $r->last_note ?? '',
            'progress' => self::buildProgress($r->stage, $r->proof_file),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function buildProgress(string $stage, ?string $proofFile): array
    {
        $order = ['diajukan' => 0, 'verifikasi' => 1, 'tingkat1' => 2, 'pimpinan' => 3, 'tindak_lanjut' => 4, 'selesai' => 5];
        $idx = $order[$stage] ?? 1;

        return [
            ['title' => 'Diajukan', 'subtitle' => 'Permohonan diterima', 'done' => $idx > 0, 'active' => $idx === 0],
            ['title' => 'Verifikasi', 'subtitle' => 'Kelengkapan & urgensi diperiksa', 'done' => $idx > 1, 'active' => $idx === 1],
            ['title' => 'Persetujuan tingkat 1', 'subtitle' => 'Kepala Unit meninjau kesiapan', 'done' => $idx > 2, 'active' => $idx === 2],
            ['title' => 'Keputusan pimpinan', 'subtitle' => 'Keputusan akhir dicatat', 'done' => $idx > 3, 'active' => $idx === 3],
            ['title' => 'Unggah bukti', 'subtitle' => $proofFile ?: 'Dokumentasi pelaksanaan', 'done' => $idx > 4, 'active' => $idx === 4],
            ['title' => 'Selesai', 'subtitle' => 'Pemenuhan dikonfirmasi', 'done' => $idx >= 5, 'active' => false],
        ];
    }
}
