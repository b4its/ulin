<?php

namespace App\Support;

class UlinWorkflowStore
{
    private const SESSION_REQUESTS_KEY = 'ulin_workflow_requests';

    private const SESSION_AUDIT_KEY = 'ulin_workflow_audits';

    private const SESSION_NOTIF_KEY = 'ulin_role_notifications';

    /**
     * Informational role-specific notifications (max 5 records, within 2 weeks).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function notificationsForRole(string $roleKey): array
    {
        $now = time();

        if (! session()->has(self::SESSION_NOTIF_KEY)) {
            $seeded = [
                'pemohon' => [
                    ['title' => 'UL-0151 diteruskan ke Pimpinan', 'detail' => 'Permohonan Ruang aman berfilter udara sedang ditinjau Ibu Ratna.', 'timestamp' => $now - 120],
                    ['title' => 'UL-0150 dalam pelaksanaan', 'detail' => 'Petugas lapangan Arif Wibowo sedang menyiapkan distribusi masker.', 'timestamp' => $now - 3600],
                    ['title' => 'UL-0149 selesai & terdokumentasi', 'detail' => 'Pemurnian udara ruang laboratorium telah dikonfirmasi.', 'timestamp' => $now - (3 * 86400)],
                ],
                'verifikator' => [
                    ['title' => 'UL-0151 telah terverifikasi', 'detail' => 'Berkas unit sarana sudah diteruskan ke Kepala Unit.', 'timestamp' => $now - 1800],
                ],
                'kepala_unit' => [
                    ['title' => 'UL-0151 disetujui tingkat 1', 'detail' => 'Menunggu keputusan akhir dari Pimpinan.', 'timestamp' => $now - 900],
                ],
                'pimpinan' => [
                    ['title' => 'UL-0151 menunggu keputusan Anda', 'detail' => 'Ruang aman berfilter udara · Kritis, sisa 3 jam.', 'timestamp' => $now - 120],
                    ['title' => 'UL-0149 selesai & terdokumentasi', 'detail' => 'Bukti pemenuhan telah diunggah oleh Arif Wibowo.', 'timestamp' => $now - (3 * 86400)],
                ],
                'petugas' => [
                    ['title' => 'UL-0150 siap dilaksanakan', 'detail' => 'Posko oksigen & masker medis telah disetujui Pimpinan.', 'timestamp' => $now - 3600],
                ],
            ];
            session([self::SESSION_NOTIF_KEY => $seeded]);
        }

        $all = session(self::SESSION_NOTIF_KEY, []);
        $list = $all[$roleKey] ?? [];
        $twoWeeksAgo = $now - (14 * 86400);

        $filtered = array_values(array_filter(
            $list,
            fn (array $item): bool => (int) ($item['timestamp'] ?? $now) >= $twoWeeksAgo
        ));

        $limited = array_slice($filtered, 0, 5);

        return array_map(function (array $item) use ($now): array {
            $ts = (int) ($item['timestamp'] ?? $now);
            $item['timestamp'] = $ts;
            $item['time'] = self::formatRelativeTimeId($ts, $now);

            return $item;
        }, $limited);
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
        // Ensure seeded before pushing
        self::notificationsForRole($roleKey);
        $all = session(self::SESSION_NOTIF_KEY, []);
        $list = $all[$roleKey] ?? [];
        array_unshift($list, [
            'title' => $title,
            'detail' => $detail,
            'timestamp' => time(),
        ]);
        $all[$roleKey] = array_slice($list, 0, 5);
        session([self::SESSION_NOTIF_KEY => $all]);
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
     * Get all requests from session store (initialized from dummy seed).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allRequests(): array
    {
        if (! session()->has(self::SESSION_REQUESTS_KEY)) {
            $seeded = array_map(function (array $item): array {
                $item['stage'] = match ($item['code']) {
                    'UL-0151' => 'pimpinan',
                    'UL-0150' => 'tindak_lanjut',
                    default => 'selesai',
                };
                $item['current_handler'] = match ($item['code']) {
                    'UL-0151' => 'Ibu Ratna · Pimpinan',
                    'UL-0150' => 'Arif Wibowo · Petugas lapangan',
                    default => 'Selesai (Terkonfirmasi)',
                };
                $item['proof_file'] = $item['code'] === 'UL-0149' ? 'bukti-pemenuhan-UL-0149.pdf' : null;
                $item['requester'] = 'Dina Pratiwi';

                return $item;
            }, UlinDummyData::requests());

            session([self::SESSION_REQUESTS_KEY => $seeded]);
        }

        return session(self::SESSION_REQUESTS_KEY, []);
    }

    /**
     * Get all audit logs from session store.
     *
     * @return array<int, array<string, string>>
     */
    public static function allAudits(): array
    {
        if (! session()->has(self::SESSION_AUDIT_KEY)) {
            session([self::SESSION_AUDIT_KEY => UlinDummyData::auditLogs()]);
        }

        return session(self::SESSION_AUDIT_KEY, []);
    }

    /**
     * Find a request by code.
     *
     * @return array<string, mixed>
     */
    public static function findRequest(?string $code = null): array
    {
        $requests = self::allRequests();
        if (! $code) {
            return $requests[0];
        }

        $normalized = strtoupper(trim($code));
        if ($normalized === 'RG-0151') {
            $normalized = 'UL-0151';
        }

        foreach ($requests as $item) {
            if ($item['code'] === $normalized) {
                return $item;
            }
        }

        return $requests[0];
    }

    /**
     * Create a new emergency request from Pemohon and route it to Verifikator.
     *
     * @param  array<string, string>  $data
     * @return array<string, mixed>
     */
    public static function createRequest(array $data, array $actor): array
    {
        $requests = self::allRequests();
        $nextNumber = 151 + count($requests);
        $code = 'UL-0'.$nextNumber;

        $priorityLabel = str_contains($data['priority'], 'Kritis')
            ? 'Kritis'
            : (str_contains($data['priority'], 'Tinggi') ? 'Tinggi' : 'Sedang');

        $newRequest = [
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
            'lat' => -6.8922,
            'lng' => 107.6115,
            'last_note' => 'Permohonan baru diajukan oleh '.$actor['name'].'. Menunggu verifikasi kelengkapan.',
            'progress' => self::buildProgress('verifikasi', null),
        ];

        array_unshift($requests, $newRequest);
        session([self::SESSION_REQUESTS_KEY => $requests]);

        self::recordAudit($code, 'Diajukan', $actor['name'], "Permohonan baru dari {$data['unit']}: {$data['title']}.", 'pengajuan');
        self::pushNotification('verifikator', "Permohonan baru {$code}", "{$data['title']} dari {$data['unit']} menunggu verifikasi.");
        self::pushNotification('pemohon', "Pengajuan {$code} terkirim", 'Permohonan Anda diteruskan ke Rina Mahendra (Verifikator).');

        return $newRequest;
    }

    /**
     * Advance approval workflow stage and update current handler & audit trail.
     */
    public static function applyDecision(string $code, string $decision, ?string $note, array $actor): array
    {
        $requests = self::allRequests();
        $target = null;

        foreach ($requests as &$item) {
            if ($item['code'] !== $code) {
                continue;
            }

            if ($decision === 'verifikasi') {
                $item['stage'] = 'tingkat1';
                $item['status'] = 'Menunggu persetujuan tingkat 1';
                $item['current_handler'] = 'Bapak Satria · Kepala Unit';
                $item['last_note'] = $note ?: 'Kelengkapan berkas dan lokasi diverifikasi oleh '.$actor['name'].'.';
                $item['progress'] = self::buildProgress('tingkat1', $item['proof_file']);
                self::recordAudit($code, 'Verifikasi', $actor['name'], $item['last_note'], 'verifikasi');
                self::pushNotification('kepala_unit', "{$code} menunggu persetujuan tingkat 1", "Telah diverifikasi oleh {$actor['name']}.");
                self::pushNotification('pemohon', "{$code} lolos verifikasi", 'Permohonan Anda sedang ditinjau Kepala Unit.');
            } elseif ($decision === 'tingkat1') {
                $item['stage'] = 'pimpinan';
                $item['status'] = 'Menunggu keputusan pimpinan';
                $item['current_handler'] = 'Ibu Ratna · Pimpinan';
                $item['last_note'] = $note ?: 'Kesiapan ruang dan stok disetujui tingkat 1 oleh '.$actor['name'].'.';
                $item['progress'] = self::buildProgress('pimpinan', $item['proof_file']);
                self::recordAudit($code, 'Persetujuan tingkat 1', $actor['name'], $item['last_note'], 'persetujuan');
                self::pushNotification('pimpinan', "{$code} menunggu keputusan Anda", "Disetujui tingkat 1 oleh {$actor['name']}.");
                self::pushNotification('pemohon', "{$code} disetujui tingkat 1", 'Permohonan diteruskan ke Pimpinan untuk keputusan akhir.');
            } elseif ($decision === 'setujui') {
                $item['stage'] = 'tindak_lanjut';
                $item['status'] = 'Dalam pelaksanaan';
                $item['current_handler'] = 'Arif Wibowo · Petugas lapangan';
                $item['last_note'] = $note ?: 'Disetujui oleh '.$actor['name'].'. Diteruskan ke petugas lapangan.';
                $item['progress'] = self::buildProgress('tindak_lanjut', $item['proof_file']);
                self::recordAudit($code, 'Keputusan pimpinan (Disetujui)', $actor['name'], $item['last_note'], 'keputusan');
                self::pushNotification('petugas', "{$code} siap dilaksanakan", "Disetujui oleh {$actor['name']}. Silakan unggah bukti pemenuhan.");
                self::pushNotification('pemohon', "{$code} disetujui Pimpinan", 'Petugas lapangan akan segera melaksanakan permohonan Anda.');
            } elseif ($decision === 'revisi') {
                $item['stage'] = 'revisi';
                $item['status'] = 'Perlu revisi pemohon';
                $item['current_handler'] = $item['requester'].' · Pemohon';
                $item['last_note'] = $note ?: 'Diminta revisi oleh '.$actor['name'].'.';
                $item['progress'] = self::buildProgress('verifikasi', $item['proof_file']);
                self::recordAudit($code, 'Permintaan revisi', $actor['name'], $item['last_note'], 'keputusan');
                self::pushNotification('pemohon', "{$code} memerlukan revisi", $item['last_note']);
            } elseif ($decision === 'tolak') {
                $item['stage'] = 'ditolak';
                $item['status'] = 'Ditolak';
                $item['current_handler'] = 'Ditutup (Ditolak)';
                $item['last_note'] = $note ?: 'Ditolak oleh '.$actor['name'].'.';
                $item['progress'] = self::buildProgress('ditolak', $item['proof_file']);
                self::recordAudit($code, 'Permohonan ditolak', $actor['name'], $item['last_note'], 'keputusan');
                self::pushNotification('pemohon', "{$code} ditolak", $item['last_note']);
            }

            $target = $item;
            break;
        }

        session([self::SESSION_REQUESTS_KEY => $requests]);

        return $target ?? $requests[0];
    }

    /**
     * Save proof of completion and mark request as completed.
     */
    public static function completeFollowUp(string $code, string $proofFileName, array $actor): array
    {
        $requests = self::allRequests();
        $target = null;

        foreach ($requests as &$item) {
            if ($item['code'] !== $code) {
                continue;
            }

            $item['stage'] = 'selesai';
            $item['status'] = 'Selesai';
            $item['current_handler'] = 'Selesai (Terkonfirmasi)';
            $item['proof_file'] = $proofFileName;
            $item['last_note'] = "Bukti pemenuhan ({$proofFileName}) diunggah dan dikonfirmasi selesai oleh {$actor['name']}.";
            $item['progress'] = self::buildProgress('selesai', $proofFileName);

            self::recordAudit($code, 'Unggah bukti & Selesai', $actor['name'], $item['last_note'], 'bukti');
            self::pushNotification('pemohon', "{$code} telah selesai", "Bukti pemenuhan ({$proofFileName}) telah diunggah oleh {$actor['name']}.");
            self::pushNotification('pimpinan', "{$code} selesai dilaksanakan", "Petugas {$actor['name']} mengunggah bukti {$proofFileName}.");
            $target = $item;
            break;
        }

        session([self::SESSION_REQUESTS_KEY => $requests]);

        return $target ?? $requests[0];
    }

    /**
     * Compute dynamic dashboard KPI counts from current workflow state.
     *
     * @return array<int, array<string, string>>
     */
    public static function dashboardKpis(): array
    {
        $requests = self::allRequests();
        $total = 123 + count($requests);
        $inProgress = 36 + count(array_filter($requests, fn (array $r): bool => in_array($r['stage'], ['verifikasi', 'tingkat1', 'tindak_lanjut'], true)));
        $waitingApproval = 10 + count(array_filter($requests, fn (array $r): bool => $r['stage'] === 'pimpinan'));
        $completed = 76 + count(array_filter($requests, fn (array $r): bool => $r['stage'] === 'selesai'));

        return [
            ['value' => (string) $total, 'label' => 'Total pengajuan', 'accent' => 'bg-ulin-espresso'],
            ['value' => (string) $inProgress, 'label' => 'Dalam proses', 'accent' => 'bg-ulin-gold'],
            ['value' => (string) $waitingApproval, 'label' => 'Menunggu persetujuan', 'accent' => 'bg-ulin-amber', 'highlight' => 'true'],
            ['value' => (string) $completed, 'label' => 'Sudah selesai', 'accent' => 'bg-ulin-espresso'],
        ];
    }

    public static function reset(): void
    {
        session()->forget([self::SESSION_REQUESTS_KEY, self::SESSION_AUDIT_KEY, self::SESSION_NOTIF_KEY]);
    }

    private static function recordAudit(string $code, string $activity, string $actor, string $note, string $category): void
    {
        $audits = self::allAudits();
        array_unshift($audits, [
            'time' => now('Asia/Jakarta')->format('H.i'),
            'reference' => $code,
            'activity' => $activity,
            'actor' => $actor,
            'note' => $note,
            'category' => $category,
        ]);
        session([self::SESSION_AUDIT_KEY => $audits]);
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
