<?php

namespace App\Console\Commands;

use App\Enums\IncidentReportStatus;
use App\Enums\TicketStatus;
use App\Enums\TicketSubStatus;
use App\Models\ApprovalMatrix;
use App\Models\AuditLog;
use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\TicketApproval;
use App\Models\TicketDraft;
use App\Models\TicketEvidence;
use App\Models\TicketLog;
use App\Models\UlinNotification;
use App\Models\Unit;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Support\UlinPrdService;
use Illuminate\Console\Command;

class SeedHighTrafficCommand extends Command
{
    protected $signature = 'ulin:seed-traffic {--fresh : Bersihkan seluruh data operasional & notifikasi (kecuali akun pengguna) sebelum seeding ulang}';

    protected $description = 'Seed realistic high-traffic ULin emergency workflow data for Kota Samarinda matching exact business logic and state machine.';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            $this->purgeOperationalDataKeepingAccounts();
        }

        UlinPrdService::ensureSeeded(force: true);

        $this->seedExtraUnitsAndCategories();
        $this->seedExtraIncidentsAndReports();
        $this->seedHighTrafficTickets();
        $this->seedNotifications();

        $this->info('High-traffic ULin data seeded successfully.');

        return self::SUCCESS;
    }

    private function purgeOperationalDataKeepingAccounts(): void
    {
        AuditLog::query()->delete();
        TicketEvidence::query()->delete();
        TicketLog::query()->delete();
        TicketApproval::query()->delete();
        TicketDraft::query()->delete();
        UlinNotification::query()->delete();
        Ticket::query()->delete();
        IncidentReport::query()->delete();
        Incident::query()->delete();
    }

    private function seedExtraUnitsAndCategories(): void
    {
        $extraUnits = [
            ['code' => 'TIK', 'name' => 'Unit Teknologi Informasi & Jaringan', 'description' => 'Pemulihan jaringan darurat, server layanan, dan komunikasi posko Samarinda.'],
            ['code' => 'K3L', 'name' => 'Unit K3L & Keamanan Wilayah', 'description' => 'Keselamatan fasilitas publik, jalur evakuasi, dan pengamanan area terdampak di Samarinda.'],
            ['code' => 'KEU', 'name' => 'Unit Logistik Konsumsi & Anggaran Darurat', 'description' => 'Pengadaan konsumsi posko, air bersih, dan bantuan darurat cepat warga Samarinda.'],
        ];

        foreach ($extraUnits as $u) {
            Unit::query()->firstOrCreate(['code' => $u['code']], [
                'name' => $u['name'],
                'description' => $u['description'],
                'is_active' => true,
            ]);
        }

        $unitMap = Unit::query()->pluck('id', 'code');
        $extraCategories = [
            [
                'name' => 'Pemulihan Jaringan & Akses Daring',
                'default_unit_id' => $unitMap['TIK'],
                'description' => 'Dukungan koneksi internet posko, perangkat perkuliahan darurat, dan listrik cadangan.',
            ],
            [
                'name' => 'Pengamanan Area & Jalur Evakuasi',
                'default_unit_id' => $unitMap['K3L'],
                'description' => 'Penutupan zona rawan, pemasangan rambu evakuasi, dan pemeriksaan keselamatan.',
            ],
            [
                'name' => 'Bantuan Konsumsi & Air Bersih Posko',
                'default_unit_id' => $unitMap['KEU'],
                'description' => 'Distribusi makanan siap saji, air minum, dan perlengkapan dasar warga terdampak.',
            ],
        ];

        $slaDefaults = [
            'CRITICAL' => [2, 6],
            'HIGH' => [4, 24],
            'MEDIUM' => [12, 48],
            'LOW' => [24, 72],
        ];

        foreach ($extraCategories as $catData) {
            $cat = ServiceCategory::query()->firstOrCreate(['name' => $catData['name']], [
                'default_unit_id' => $catData['default_unit_id'],
                'description' => $catData['description'],
                'is_active' => true,
            ]);

            foreach ($slaDefaults as $urgency => [$resp, $res]) {
                ApprovalMatrix::query()->firstOrCreate(
                    ['service_category_id' => $cat->id, 'urgency_level' => $urgency],
                    [
                        'require_l1' => true,
                        'require_l2' => in_array($urgency, ['CRITICAL', 'HIGH'], true),
                        'sla_response_hours' => $resp,
                        'sla_resolution_hours' => $res,
                        'fast_track_critical' => $urgency === 'CRITICAL',
                    ]
                );
            }
        }
    }

    private function seedExtraIncidentsAndReports(): void
    {
        $dispatcher = User::query()->where('role_key', 'verifikator')->first() ?? User::query()->first();
        $pemohon = User::query()->where('role_key', 'pemohon')->first() ?? $dispatcher;

        $incidents = [
            [
                'code' => 'INC-2026-0003',
                'title' => 'Gangguan Listrik & Jaringan Posko Sempaja Selatan',
                'type' => 'Gangguan Infrastruktur',
                'severity_level' => 'HIGH',
                'status' => 'ACTIVE',
                'description' => 'Trafo distribusi wilayah Sempaja Selatan mengalami gangguan akibat hujan deras; posko genset dan jaringan darurat diaktifkan.',
                'affected_area' => 'Sempaja Selatan, Kec. Samarinda Utara',
                'started_at' => now()->subHours(10),
            ],
            [
                'code' => 'INC-2026-0004',
                'title' => 'Pemantauan Tanah Longsor Ringan Jl. P. Suryanata',
                'type' => 'Longsor / Infrastruktur',
                'severity_level' => 'MEDIUM',
                'status' => 'MONITORING',
                'description' => 'Pemeriksaan berkala tebing jalan dan jalur evakuasi warga pasca-hujan lebat di Samarinda Ulu.',
                'affected_area' => 'Air Putih, Kec. Samarinda Ulu',
                'started_at' => now()->subDays(3),
            ],
            [
                'code' => 'INC-2026-0005',
                'title' => 'Simulasi Tanggap Darurat Kebakaran Kota Samarinda',
                'type' => 'Kebakaran',
                'severity_level' => 'LOW',
                'status' => 'CLOSED',
                'description' => 'Penanganan insiden uji coba selesai seluruhnya dengan audit hydrant lengkap di Kecamatan Samarinda Kota.',
                'affected_area' => 'Bugis, Kec. Samarinda Kota',
                'started_at' => now()->subDays(10),
                'ended_at' => now()->subDays(9),
            ],
        ];

        foreach ($incidents as $inc) {
            Incident::query()->firstOrCreate(['code' => $inc['code']], array_merge($inc, [
                'created_by' => $dispatcher?->id,
                'pic_user_id' => $dispatcher?->id,
            ]));
        }

        $activeInc = Incident::query()->where('code', 'INC-2026-0001')->first();
        $infraInc = Incident::query()->where('code', 'INC-2026-0003')->first();

        $reports = [
            [
                'report_code' => 'REP-2026-0001',
                'reporter_id' => $pemohon?->id,
                'incident_id' => $activeInc?->id,
                'title' => 'Asap tebal masuk ke ruang layanan publik Gunung Kelua',
                'incident_type' => 'Kabut Asap',
                'occurred_at' => now()->subHours(8),
                'affected_location' => 'Jl. Pramuka, Gunung Kelua, Kec. Samarinda Ulu, Samarinda',
                'impact_scope' => 'Kawasan Gunung Kelua',
                'estimated_affected_count' => 85,
                'lat' => -0.4648,
                'lng' => 117.1524,
                'description' => 'Indeks PM2.5 meningkat drastis di kawasan Gunung Kelua, warga dan mahasiswa membutuhkan evakuasi ke ruang berfilter.',
                'status' => IncidentReportStatus::Linked->value,
                'verified_by' => $dispatcher?->id,
                'verified_at' => now()->subHours(7),
                'verification_method' => 'Pantauan sensor kualitas udara & laporan petugas posko',
                'verification_result' => 'Terkonfirmasi terdampak kabut asap',
                'verification_notes' => 'Digabungkan ke insiden aktif Kabut Asap Lintas Wilayah Kota Samarinda.',
            ],
            [
                'report_code' => 'REP-2026-0002',
                'reporter_id' => $pemohon?->id,
                'title' => 'Genangan air setinggi 45cm di Jl. Jakarta Loa Bakung',
                'incident_type' => 'Banjir',
                'occurred_at' => now()->subMinutes(40),
                'affected_location' => 'Jl. Jakarta, Loa Bakung, Kec. Sungai Kunjang, Samarinda',
                'impact_scope' => 'Permukiman & jalan utama',
                'estimated_affected_count' => 45,
                'lat' => -0.5218,
                'lng' => 117.0885,
                'description' => 'Saluran drainase tersumbat sehingga air mulai menggenangi akses jalan dan rumah warga.',
                'status' => IncidentReportStatus::PendingVerification->value,
            ],
            [
                'report_code' => 'REP-2026-0003',
                'reporter_id' => $pemohon?->id,
                'incident_id' => $infraInc?->id,
                'title' => 'Panel listrik cadangan Posko Sempaja Selatan mengeluarkan bau hangus',
                'incident_type' => 'Gangguan Infrastruktur',
                'occurred_at' => now()->subHours(6),
                'affected_location' => 'Jl. Wahid Hasyim, Sempaja Selatan, Kec. Samarinda Utara, Samarinda',
                'impact_scope' => 'Posko & jaringan sekitar',
                'estimated_affected_count' => 120,
                'lat' => -0.4435,
                'lng' => 117.1568,
                'description' => 'Tercium bau kabel panas setelah pemindahan beban ke genset darurat.',
                'status' => IncidentReportStatus::Verified->value,
                'verified_by' => $dispatcher?->id,
                'verified_at' => now()->subHours(5),
                'verification_method' => 'Pemeriksaan fisik teknisi jaga',
                'verification_result' => 'Valid dan perlu pemindahan beban',
                'verification_notes' => 'Diverifikasi dan ditautkan ke insiden infrastruktur Sempaja Selatan.',
            ],
            [
                'report_code' => 'REP-2026-0004',
                'reporter_id' => $pemohon?->id,
                'title' => 'Asap tebal di kawasan Handil Bakti Palaran',
                'incident_type' => 'Kabut Asap',
                'occurred_at' => now()->subHours(3),
                'affected_location' => 'Handil Bakti, Kec. Palaran, Samarinda',
                'impact_scope' => 'Kawasan Handil Bakti',
                'estimated_affected_count' => 28,
                'lat' => -0.5785,
                'lng' => 117.1795,
                'description' => 'Mohon klarifikasi titik sumber asap di sekitar jalur utama Handil Bakti.',
                'status' => IncidentReportStatus::NeedsInformation->value,
                'verified_by' => $dispatcher?->id,
                'verified_at' => now()->subHours(2),
                'info_request_note' => 'Mohon unggah foto kondisi terkini dan perkiraan titik sumber asap.',
            ],
            [
                'report_code' => 'REP-2026-0005',
                'reporter_id' => $pemohon?->id,
                'title' => 'Laporan uji coba duplikat sensor posko Sambutan',
                'incident_type' => 'Lainnya',
                'occurred_at' => now()->subDays(1),
                'affected_location' => 'Sambutan, Kec. Sambutan, Samarinda',
                'impact_scope' => 'Pos pantau Sambutan',
                'estimated_affected_count' => 0,
                'lat' => -0.5315,
                'lng' => 117.2185,
                'description' => 'Uji coba rutin alarm pos pantau.',
                'status' => IncidentReportStatus::Invalid->value,
                'verified_by' => $dispatcher?->id,
                'verified_at' => now()->subDays(1),
                'invalid_reason' => 'Bukan insiden darurat (alarm uji rutin terjadwal).',
            ],
        ];

        foreach ($reports as $rep) {
            IncidentReport::query()->firstOrCreate(['report_code' => $rep['report_code']], $rep);
        }
    }

    private function seedHighTrafficTickets(): void
    {
        $incSmog = Incident::query()->where('code', 'INC-2026-0001')->first();
        $incFlood = Incident::query()->where('code', 'INC-2026-0002')->first() ?? $incSmog;
        $incInfra = Incident::query()->where('code', 'INC-2026-0003')->first() ?? $incSmog;

        $pemohon = User::query()->where('role_key', 'pemohon')->first() ?? User::query()->first();
        $verifikator = User::query()->where('role_key', 'verifikator')->first() ?? $pemohon;
        $kepalaUnit = User::query()->where('role_key', 'kepala_unit')->first() ?? $pemohon;
        $pimpinan = User::query()->where('role_key', 'pimpinan')->first() ?? $pemohon;
        $petugas = User::query()->where('role_key', 'petugas')->first() ?? $pemohon;

        $cats = ServiceCategory::query()->get()->keyBy('name');
        $catAkd = $cats->first(fn ($c) => str_contains(strtolower($c->name), 'dispensasi')) ?? $cats->first();
        $catKes = $cats->first(fn ($c) => str_contains(strtolower($c->name), 'logistik & kesehatan')) ?? $cats->first();
        $catSar = $cats->first(fn ($c) => str_contains(strtolower($c->name), 'fasilitas')) ?? $cats->first();
        $catTik = $cats->first(fn ($c) => str_contains(strtolower($c->name), 'jaringan')) ?? $catSar;
        $catK3l = $cats->first(fn ($c) => str_contains(strtolower($c->name), 'evakuasi')) ?? $catSar;
        $catKeu = $cats->first(fn ($c) => str_contains(strtolower($c->name), 'konsumsi')) ?? $catKes;

        $scenarios = [
            [
                'code' => 'ULIN-2026-0004',
                'incident' => $incSmog,
                'cat' => $catKes,
                'title' => 'Tambahan 500 masker N95 dan nebulizer untuk klinik kampus',
                'desc' => 'Kunjungan mahasiswa dengan gangguan pernapasan meningkat 3x lipat sejak pagi.',
                'location' => 'Air Putih, Kec. Samarinda Ulu, Samarinda',
                'urgency' => 'CRITICAL',
                'status' => TicketStatus::InApproval->value,
                'sub_status' => TicketSubStatus::EmergencyEscalated->value,
                'step' => 1,
                'escalated' => true,
                'needs_revision' => false,
                'resp_due' => now()->subMinutes(45),
                'sla_due' => now()->addHours(2),
                'lat' => -0.4832,
                'lng' => 117.1258,
            ],
            [
                'code' => 'ULIN-2026-0005',
                'incident' => $incSmog,
                'cat' => $catSar,
                'title' => 'Penyediaan 2 unit air purifier di Ruang Baca Perpustakaan',
                'desc' => 'Ruang baca menampung 85 mahasiswa yang menunggu jadwal ujian.',
                'location' => 'Gunung Kelua, Kec. Samarinda Ulu, Samarinda',
                'urgency' => 'HIGH',
                'status' => TicketStatus::Open->value,
                'sub_status' => TicketSubStatus::WaitingTriage->value,
                'step' => 0,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->addHours(3),
                'sla_due' => now()->addHours(20),
                'lat' => -0.4648,
                'lng' => 117.1524,
            ],
            [
                'code' => 'ULIN-2026-0006',
                'incident' => $incInfra,
                'cat' => $catTik,
                'title' => 'Genset cadangan dan router darurat untuk Posko Sempaja Selatan',
                'desc' => 'Menjaga server ujian tetap aktif selama pemulihan trafo sektor barat.',
                'location' => 'Sempaja Selatan, Kec. Samarinda Utara, Samarinda',
                'urgency' => 'CRITICAL',
                'status' => TicketStatus::Queued->value,
                'sub_status' => TicketSubStatus::WaitingAssignment->value,
                'step' => 2,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->subHours(1),
                'sla_due' => now()->addHours(4),
                'lat' => -0.4435,
                'lng' => 117.1568,
            ],
            [
                'code' => 'ULIN-2026-0007',
                'incident' => $incSmog,
                'cat' => $catAkd,
                'title' => 'Dispensasi praktikum lapangan Prodi Biologi terdampak kabut',
                'desc' => 'Pengalihan 42 mahasiswa praktikum lapangan ke modul simulasi dalam ruang.',
                'location' => 'Lempake, Kec. Samarinda Utara, Samarinda',
                'urgency' => 'MEDIUM',
                'status' => TicketStatus::InApproval->value,
                'sub_status' => TicketSubStatus::WaitingL1Approval->value,
                'step' => 1,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->addHours(8),
                'sla_due' => now()->addHours(40),
                'lat' => -0.3982,
                'lng' => 117.1845,
            ],
            [
                'code' => 'ULIN-2026-0008',
                'incident' => $incFlood,
                'cat' => $catK3l,
                'title' => 'Pemasangan barikade dan pompa portabel area Parkir Timur',
                'desc' => 'Mencegah kendaraan dan pejalan kaki melintas di area genangan listrik.',
                'location' => 'Sungai Siring, Kec. Samarinda Utara, Samarinda',
                'urgency' => 'HIGH',
                'status' => TicketStatus::InProgress->value,
                'sub_status' => TicketSubStatus::InExecution->value,
                'step' => 2,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->subHours(3),
                'sla_due' => now()->addHours(14),
                'lat' => -0.3695,
                'lng' => 117.2412,
                'executor' => $petugas->id,
            ],
            [
                'code' => 'ULIN-2026-0009',
                'incident' => $incSmog,
                'cat' => $catKeu,
                'title' => 'Distribusi 200 paket air minum & suplemen untuk posko mahasiswa',
                'desc' => 'Kebutuhan konsumsi relawan dan mahasiswa yang bertahan di ruang aman.',
                'location' => 'Loa Bakung, Kec. Sungai Kunjang, Samarinda',
                'urgency' => 'MEDIUM',
                'status' => TicketStatus::Verification->value,
                'sub_status' => TicketSubStatus::WaitingConfirmation->value,
                'step' => 2,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->subHours(8),
                'sla_due' => now()->addHours(18),
                'lat' => -0.5218,
                'lng' => 117.0885,
                'executor' => $petugas->id,
                'evidence' => '200 dus air minum dan vitamin C sudah diterima koordinator posko Karang Asam Ilir.',
            ],
            [
                'code' => 'ULIN-2026-0010',
                'incident' => $incSmog,
                'cat' => $catAkd,
                'title' => 'Penyesuaian jadwal bimbingan skripsi bagi mahasiswa asma',
                'desc' => 'Permintaan sesi konsultasi daring selama status siaga kabut asap aktif.',
                'location' => 'Karang Asam Ilir, Kec. Sungai Kunjang, Samarinda',
                'urgency' => 'LOW',
                'status' => TicketStatus::Closed->value,
                'sub_status' => null,
                'step' => 1,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->subHours(20),
                'sla_due' => now()->addHours(36),
                'lat' => -0.5092,
                'lng' => 117.1134,
                'executor' => $petugas->id,
                'evidence' => 'Surat dispensasi bimbingan daring resmi telah diterbitkan dan diunggah.',
                'closed' => true,
            ],
            [
                'code' => 'ULIN-2026-0011',
                'incident' => $incFlood,
                'cat' => $catSar,
                'title' => 'Perbaikan atap bocor di Posko Pengungsian Mugirejo',
                'desc' => 'Memerlukan konfirmasi jumlah kamar terdampak sebelum persetujuan material.',
                'location' => 'Mugirejo, Kec. Sungai Pinang, Samarinda',
                'urgency' => 'MEDIUM',
                'status' => TicketStatus::InApproval->value,
                'sub_status' => TicketSubStatus::NeedsRevision->value,
                'step' => 1,
                'escalated' => false,
                'needs_revision' => true,
                'resp_due' => now()->addHours(6),
                'sla_due' => now()->addHours(30),
                'lat' => -0.4565,
                'lng' => 117.1872,
            ],
            [
                'code' => 'ULIN-2026-0012',
                'incident' => $incInfra,
                'cat' => $catTik,
                'title' => 'Penarikan kabel LAN sementara ke posko kesehatan lapangan',
                'desc' => 'Agar pencatatan pasien darurat langsung terhubung ke sistem pusat.',
                'location' => 'Temindung Permai, Kec. Sungai Pinang, Samarinda',
                'urgency' => 'HIGH',
                'status' => TicketStatus::Queued->value,
                'sub_status' => TicketSubStatus::WaitingAssignment->value,
                'step' => 2,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->subMinutes(40),
                'sla_due' => now()->addHours(16),
                'lat' => -0.4788,
                'lng' => 117.1695,
            ],
            [
                'code' => 'ULIN-2026-0013',
                'incident' => $incSmog,
                'cat' => $catKes,
                'title' => 'Pengadaan 100 unit inhaler cadangan tanpa surat rekomendasi medis',
                'desc' => 'Pengajuan obat keras tanpa lampiran kebutuhan medis resmi unit kesehatan.',
                'location' => 'Makroman, Kec. Sambutan, Samarinda',
                'urgency' => 'LOW',
                'status' => TicketStatus::Rejected->value,
                'sub_status' => null,
                'step' => 1,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->subHours(10),
                'sla_due' => now()->subHours(2),
                'lat' => -0.5315,
                'lng' => 117.2185,
                'rejection' => 'Obat resep hanya dapat diajukan melalui Unit Kesehatan & Logistik Samarinda.',
            ],
            [
                'code' => 'ULIN-2026-0014',
                'incident' => $incSmog,
                'cat' => $catK3l,
                'title' => 'Penempatan petugas pemantau kualitas udara di 4 gerbang kampus',
                'desc' => 'Membagikan masker kepada pengendara motor yang baru tiba di kampus.',
                'location' => 'Baqa, Kec. Samarinda Seberang, Samarinda',
                'urgency' => 'HIGH',
                'status' => TicketStatus::Verification->value,
                'sub_status' => TicketSubStatus::WaitingConfirmation->value,
                'step' => 2,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->subHours(6),
                'sla_due' => now()->addHours(11),
                'lat' => -0.5285,
                'lng' => 117.1435,
                'executor' => $petugas->id,
                'evidence' => 'Pos pantau 4 gerbang aktif sejak pukul 07.00 WIB dengan stok masker 400 pcs.',
            ],
            [
                'code' => 'ULIN-2026-0015',
                'incident' => $incInfra,
                'cat' => $catSar,
                'title' => 'Penerangan darurat jalur evakuasi Rapak Dalam Samarinda',
                'desc' => 'Lampu darurat diperlukan saat perpindahan jalur listrik utama ke genset.',
                'location' => 'Rapak Dalam, Kec. Loa Janan Ilir & Palaran, Samarinda',
                'urgency' => 'HIGH',
                'status' => TicketStatus::InProgress->value,
                'sub_status' => TicketSubStatus::ReturnedForFix->value,
                'step' => 2,
                'escalated' => false,
                'needs_revision' => false,
                'resp_due' => now()->subHours(4),
                'sla_due' => now()->addHours(9),
                'lat' => -0.5562,
                'lng' => 117.1218,
                'executor' => $petugas->id,
            ],
        ];

        foreach ($scenarios as $s) {
            if (Ticket::query()->where('ticket_code', $s['code'])->exists()) {
                continue;
            }

            $ticket = Ticket::query()->create([
                'ticket_code' => $s['code'],
                'incident_id' => $s['incident']?->id,
                'requester_id' => $pemohon->id,
                'service_category_id' => $s['cat']->id,
                'assigned_unit_id' => $s['cat']->default_unit_id,
                'assigned_executor_id' => $s['executor'] ?? null,
                'title' => $s['title'],
                'description' => $s['desc'],
                'location' => $s['location'],
                'urgency_level' => $s['urgency'],
                'proposed_urgency' => $s['urgency'],
                'status' => $s['status'],
                'sub_status' => $s['sub_status'],
                'approval_step' => $s['step'],
                'needs_revision' => $s['needs_revision'],
                'is_escalated' => $s['escalated'],
                'escalated_at' => $s['escalated'] ? now()->subMinutes(15) : null,
                'sla_response_due_at' => $s['resp_due'],
                'sla_due_at' => $s['sla_due'],
                'started_at' => isset($s['executor']) ? now()->subHours(2) : null,
                'resolved_at' => isset($s['evidence']) ? now()->subHour() : null,
                'closed_at' => ! empty($s['closed']) ? now()->subMinutes(30) : null,
                'confirmation_type' => ! empty($s['closed']) ? 'USER_CONFIRMED' : null,
                'rejection_reason' => $s['rejection'] ?? null,
                'lat' => $s['lat'],
                'lng' => $s['lng'],
                'location_confirmed' => true,
            ]);

            TicketLog::query()->create([
                'ticket_id' => $ticket->id,
                'actor_id' => $pemohon->id,
                'actor_role' => 'Pemohon',
                'from_status' => null,
                'to_status' => TicketStatus::Open->value,
                'action' => 'SUBMIT',
                'note' => 'Permohonan layanan darurat diajukan melalui panel pemohon.',
            ]);

            if ($s['step'] >= 1) {
                TicketApproval::query()->create([
                    'ticket_id' => $ticket->id,
                    'level' => 1,
                    'round' => 1,
                    'approver_id' => $s['step'] >= 2 || $s['status'] === TicketStatus::Rejected->value ? $kepalaUnit->id : null,
                    'unit_id' => $ticket->assigned_unit_id,
                    'decision' => $s['status'] === TicketStatus::Rejected->value
                        ? 'REJECTED'
                        : ($s['step'] >= 2 || in_array($s['status'], [TicketStatus::Queued->value, TicketStatus::InProgress->value, TicketStatus::Verification->value, TicketStatus::Closed->value], true) ? 'APPROVED' : 'PENDING'),
                    'note' => $s['rejection'] ?? 'Verifikasi teknis unit selesai.',
                    'decided_at' => $s['step'] >= 2 ? now()->subHours(3) : null,
                ]);
            }

            if ($s['step'] >= 2) {
                $l2Done = in_array($s['status'], [TicketStatus::Queued->value, TicketStatus::InProgress->value, TicketStatus::Verification->value, TicketStatus::Closed->value], true);
                TicketApproval::query()->create([
                    'ticket_id' => $ticket->id,
                    'level' => 2,
                    'round' => 1,
                    'approver_id' => $l2Done ? $pimpinan->id : null,
                    'unit_id' => $ticket->assigned_unit_id,
                    'decision' => $l2Done ? 'APPROVED' : 'PENDING',
                    'note' => $l2Done ? 'Disetujui untuk eksekusi unit pelaksana.' : null,
                    'decided_at' => $l2Done ? now()->subHours(2) : null,
                ]);

                TicketLog::query()->create([
                    'ticket_id' => $ticket->id,
                    'actor_id' => $verifikator->id,
                    'actor_role' => 'Operator Posko',
                    'from_status' => TicketStatus::Open->value,
                    'to_status' => TicketStatus::InApproval->value,
                    'action' => 'TRIAGE_APPROVE',
                    'note' => 'Triase urgensi dan unit tujuan tervalidasi.',
                ]);
            }

            if (! empty($s['evidence'])) {
                TicketEvidence::query()->create([
                    'ticket_id' => $ticket->id,
                    'uploaded_by' => $petugas->id,
                    'file_path' => 'samples/sample-hepa-lab.pdf',
                    'original_name' => 'bukti-realisasi-'.$ticket->ticket_code.'.pdf',
                    'file_type' => 'pdf',
                    'version' => 1,
                    'notes' => $s['evidence'],
                    'realization_at' => now()->subHour(),
                ]);
            }

            AuditService::record(
                $ticket->ticket_code,
                'Aktivitas Tiket Darurat',
                $s['title'],
                'workflow',
                $pemohon->id,
                $pemohon->name,
                'Pemohon',
                'ticket',
                $ticket->id
            );
        }
    }

    private function seedNotifications(): void
    {
        $notifs = [
            [
                'dedup_key' => 'traffic-seed-eskalasi-0004',
                'role_key' => 'pimpinan',
                'type' => 'ESCALATION',
                'scope' => 'ROLE',
                'priority' => 'CRITICAL',
                'title' => 'Eskalasi Darurat: ULIN-2026-0004',
                'message' => 'Permohonan masker & nebulizer Posko Air Putih Samarinda Ulu melewati ambang batas waktu respon cepat dan dieskalasikan ke Pimpinan.',
                'action_url' => '/panel/persetujuan',
            ],
            [
                'dedup_key' => 'traffic-seed-triase-0005',
                'role_key' => 'verifikator',
                'type' => 'TRIAGE_REQUIRED',
                'scope' => 'ROLE',
                'priority' => 'HIGH',
                'title' => 'Antrean Triase & Laporan Banjir Loa Bakung',
                'message' => 'Laporan genangan Jl. Jakarta Loa Bakung (REP-2026-0002) dan tiket ULIN-2026-0005 menunggu verifikasi Posko.',
                'action_url' => '/panel/verifikasi-triase',
            ],
            [
                'dedup_key' => 'traffic-seed-exec-0006',
                'role_key' => 'petugas',
                'type' => 'QUEUED_TASK',
                'scope' => 'ROLE',
                'priority' => 'CRITICAL',
                'title' => 'Tugas Lapangan Samarinda Siap Dikerjakan',
                'message' => 'ULIN-2026-0006 (Genset Posko Sempaja Selatan) dan ULIN-2026-0012 (Mugirejo Sungai Pinang) menunggu eksekusi unit pelaksana.',
                'action_url' => '/panel/tindak-lanjut',
            ],
            [
                'dedup_key' => 'traffic-seed-confirm-0009',
                'role_key' => 'pemohon',
                'type' => 'PROOF_UPLOADED',
                'scope' => 'ROLE',
                'priority' => 'MEDIUM',
                'title' => 'Bukti Penyelesaian Siap Dikonfirmasi',
                'message' => 'Petugas telah mengunggah bukti realisasi untuk ULIN-2026-0009 (Karang Asam Ilir) & ULIN-2026-0014. Mohon periksa dan konfirmasi.',
                'action_url' => '/panel/pelacakan/ULIN-2026-0009',
            ],
        ];

        foreach ($notifs as $n) {
            $targetUserId = User::query()->where('role_key', $n['role_key'])->value('id')
                ?? User::query()->value('id');
            if ($targetUserId) {
                UlinNotification::query()->firstOrCreate(
                    ['dedup_key' => $n['dedup_key']],
                    array_merge($n, ['user_id' => $targetUserId])
                );
            }
        }

        NotificationService::syncFromExistingWorkflowData();
    }
}
