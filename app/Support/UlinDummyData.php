<?php

namespace App\Support;

class UlinDummyData
{
    /**
     * Demo user profiles matching the 4+ roles in the Ulin workflow.
     *
     * @return array<string, array<string, string>>
     */
    public static function users(): array
    {
        return [
            'pimpinan' => [
                'name' => 'Ibu Ratna',
                'role' => 'Pimpinan',
                'email' => 'ratna@kampus.ac.id',
                'initials' => 'Pp',
            ],
            'pemohon' => [
                'name' => 'Dina Pratiwi',
                'role' => 'Pemohon',
                'email' => 'dina@kampus.ac.id',
                'initials' => 'Pm',
            ],
            'verifikator' => [
                'name' => 'Rina Mahendra',
                'role' => 'Verifikator',
                'email' => 'rina@kampus.ac.id',
                'initials' => 'Vr',
            ],
            'kepala_unit' => [
                'name' => 'Bapak Satria',
                'role' => 'Kepala Unit',
                'email' => 'satria@kampus.ac.id',
                'initials' => 'Ku',
            ],
            'petugas' => [
                'name' => 'Arif Wibowo',
                'role' => 'Petugas lapangan',
                'email' => 'arif@kampus.ac.id',
                'initials' => 'Pt',
            ],
        ];
    }

    /**
     * Resolve active demo user from session or fallback.
     *
     * @return array<string, string>
     */
    public static function activeUser(?string $roleKey = null): array
    {
        $users = self::users();
        $key = $roleKey ?? session('ulin_role', 'pimpinan');

        return $users[$key] ?? $users['pimpinan'];
    }

    /**
     * Dashboard KPI summary cards.
     *
     * @return array<int, array<string, string>>
     */
    public static function dashboardKpis(): array
    {
        return [
            ['value' => '126', 'label' => 'Total pengajuan', 'accent' => 'bg-ulin-espresso'],
            ['value' => '38', 'label' => 'Dalam proses', 'accent' => 'bg-ulin-gold'],
            ['value' => '11', 'label' => 'Menunggu persetujuan', 'accent' => 'bg-ulin-amber', 'highlight' => 'true'],
            ['value' => '77', 'label' => 'Sudah selesai', 'accent' => 'bg-ulin-espresso'],
        ];
    }

    /**
     * Emergency requests dummy dataset.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function requests(): array
    {
        return [
            [
                'code' => 'UL-0151',
                'title' => 'Ruang aman berfilter udara',
                'unit' => 'Unit Sarana dan Prasarana',
                'location' => 'Gedung Rektorat',
                'priority' => 'Kritis',
                'priority_detail' => 'Kritis · Tanggap darurat',
                'deadline' => '15 Desember 2026 · 13.30 WIB',
                'remaining' => 'Kritis, sisa 3 jam',
                'status' => 'Menunggu keputusan pimpinan',
                'status_tone' => 'gold',
                'description' => 'Penambahan 2 ruang aman berfilter HEPA dan 200 masker N95 diperlukan untuk 120 mahasiswa dan staf yang terdampak kabut asap berat.',
                'needs' => [
                    '2 ruang aman berfilter HEPA · Ruang B-201 dan B-203',
                    '200 masker N95 · Posko Rektorat',
                    '120 mahasiswa dan staf terdampak',
                ],
                'needs_short' => [
                    '2 ruang aman berfilter HEPA',
                    '200 masker N95',
                ],
                'field_tasks' => [
                    'Menyiapkan ruang B-201 dan B-203 dengan filter HEPA',
                    'Mendistribusikan 200 masker N95 di Posko Rektorat',
                ],
                'lat' => -6.8915,
                'lng' => 107.6107,
                'last_note' => 'Belum ada catatan keputusan akhir.',
                'progress' => [
                    ['title' => 'Diajukan', 'subtitle' => 'Permohonan diterima', 'done' => true, 'active' => false],
                    ['title' => 'Verifikasi', 'subtitle' => 'Kelengkapan diperiksa', 'done' => true, 'active' => false],
                    ['title' => 'Persetujuan tingkat 1', 'subtitle' => 'Kepala Unit meninjau', 'done' => true, 'active' => false],
                    ['title' => 'Keputusan pimpinan', 'subtitle' => 'Keputusan akhir dicatat', 'done' => false, 'active' => true],
                    ['title' => 'Unggah bukti', 'subtitle' => 'Dokumentasi pelaksanaan', 'done' => false, 'active' => false],
                    ['title' => 'Selesai', 'subtitle' => 'Pemenuhan dikonfirmasi', 'done' => false, 'active' => false],
                ],
            ],
            [
                'code' => 'UL-0150',
                'title' => 'Posko oksigen & masker medis',
                'unit' => 'Unit Kesehatan Kampus',
                'location' => 'Klinik & Asrama Timur',
                'priority' => 'Tinggi',
                'priority_detail' => 'Tinggi · Prioritas utama',
                'deadline' => '15 Desember 2026 · 16.00 WIB',
                'remaining' => 'Tinggi, sisa 6 jam',
                'status' => 'Dalam pelaksanaan',
                'status_tone' => 'amber',
                'description' => 'Penyediaan 10 tabung oksigen portabel dan 350 masker N95 untuk layanan triase pernapasan di area asrama mahasiswa.',
                'needs' => [
                    '10 tabung oksigen portabel · Klinik Utama',
                    '350 masker N95 · Asrama Timur',
                    '85 penghuni asrama berisiko tinggi',
                ],
                'needs_short' => [
                    '10 tabung oksigen portabel',
                    '350 masker N95',
                ],
                'field_tasks' => [
                    'Memeriksa tekanan dan regulator 10 tabung oksigen',
                    'Menyiapkan posko triase di lobi Asrama Timur',
                ],
                'lat' => -6.8938,
                'lng' => 107.6069,
                'last_note' => 'Disetujui pimpinan. Petugas lapangan sedang menyiapkan distribusi.',
                'progress' => [
                    ['title' => 'Diajukan', 'subtitle' => 'Permohonan diterima', 'done' => true, 'active' => false],
                    ['title' => 'Verifikasi', 'subtitle' => 'Kelengkapan diperiksa', 'done' => true, 'active' => false],
                    ['title' => 'Persetujuan tingkat 1', 'subtitle' => 'Kepala Unit meninjau', 'done' => true, 'active' => false],
                    ['title' => 'Keputusan pimpinan', 'subtitle' => 'Disetujui Ibu Ratna', 'done' => true, 'active' => false],
                    ['title' => 'Unggah bukti', 'subtitle' => 'Dokumentasi pelaksanaan', 'done' => false, 'active' => true],
                    ['title' => 'Selesai', 'subtitle' => 'Pemenuhan dikonfirmasi', 'done' => false, 'active' => false],
                ],
            ],
            [
                'code' => 'UL-0149',
                'title' => 'Pemurnian udara ruang laboratorium',
                'unit' => 'Fakultas Teknik & Sains',
                'location' => 'Gedung Laboratorium Terpadu',
                'priority' => 'Sedang',
                'priority_detail' => 'Sedang · Pemeliharaan darurat',
                'deadline' => '16 Desember 2026 · 09.00 WIB',
                'remaining' => 'Sedang, sisa 18 jam',
                'status' => 'Selesai',
                'status_tone' => 'espresso',
                'description' => 'Penggantian 6 unit filter HVAC dan pemasangan penyekat pintu kedap asap pada ruang server dan laboratorium kimia.',
                'needs' => [
                    '6 unit filter HEPA HVAC · Lantai 2 & 3',
                    'Penyekat pintu kedap asap · 4 ruang',
                ],
                'needs_short' => [
                    '6 unit filter HEPA HVAC',
                    'Penyekat pintu kedap asap',
                ],
                'field_tasks' => [
                    'Pemasangan 6 filter HVAC selesai',
                    'Uji kualitas udara dalam ruangan normal (AQI 32)',
                ],
                'lat' => -6.8904,
                'lng' => 107.6145,
                'last_note' => 'Bukti pemenuhan telah diverifikasi dan permohonan ditutup.',
                'progress' => [
                    ['title' => 'Diajukan', 'subtitle' => 'Permohonan diterima', 'done' => true, 'active' => false],
                    ['title' => 'Verifikasi', 'subtitle' => 'Kelengkapan diperiksa', 'done' => true, 'active' => false],
                    ['title' => 'Persetujuan tingkat 1', 'subtitle' => 'Kepala Unit meninjau', 'done' => true, 'active' => false],
                    ['title' => 'Keputusan pimpinan', 'subtitle' => 'Disetujui Ibu Ratna', 'done' => true, 'active' => false],
                    ['title' => 'Unggah bukti', 'subtitle' => 'bukti-pemenuhan-UL-0149.pdf', 'done' => true, 'active' => false],
                    ['title' => 'Selesai', 'subtitle' => 'Pemenuhan dikonfirmasi', 'done' => true, 'active' => false],
                ],
            ],
        ];
    }

    /**
     * Find a request by code, defaulting to UL-0151.
     *
     * @return array<string, mixed>
     */
    public static function findRequest(?string $code = null): array
    {
        $requests = self::requests();
        if (! $code) {
            return $requests[0];
        }

        $normalized = strtoupper(trim($code));
        // Support RG-0151 alias if typed from reference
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
     * Audit trail entries.
     *
     * @return array<int, array<string, string>>
     */
    public static function auditLogs(): array
    {
        return [
            [
                'time' => '08.30',
                'reference' => 'UL-0151',
                'activity' => 'Diajukan',
                'actor' => 'Dina Pratiwi',
                'note' => 'Permohonan darurat diterima.',
                'category' => 'pengajuan',
            ],
            [
                'time' => '09.05',
                'reference' => 'UL-0151',
                'activity' => 'Verifikasi',
                'actor' => 'Rina Mahendra',
                'note' => 'Lokasi dan kebutuhan terverifikasi.',
                'category' => 'verifikasi',
            ],
            [
                'time' => '09.40',
                'reference' => 'UL-0151',
                'activity' => 'Persetujuan tingkat 1',
                'actor' => 'Bapak Satria',
                'note' => 'Ruang dan stok tersedia.',
                'category' => 'persetujuan',
            ],
            [
                'time' => '10.15',
                'reference' => 'UL-0150',
                'activity' => 'Keputusan pimpinan',
                'actor' => 'Ibu Ratna',
                'note' => 'Disetujui untuk distribusi segera di Asrama Timur.',
                'category' => 'keputusan',
            ],
            [
                'time' => '11.20',
                'reference' => 'UL-0149',
                'activity' => 'Unggah bukti pemenuhan',
                'actor' => 'Arif Wibowo',
                'note' => 'Berita acara & foto uji kualitas udara tersimpan (bukti-pemenuhan-UL-0149.pdf).',
                'category' => 'bukti',
            ],
        ];
    }
}
