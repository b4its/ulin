@php
    $isPanelView = (bool) ($inPanel ?? false);
    $isCompactGuide = (bool) ($compact ?? false);
    $activeUser = \App\Support\UlinAuthService::activeUser();
    $isAuth = $activeUser !== null;
    $activeRoleKey = (string) ($activeUser['role_key'] ?? '');
    $canonicalRole = $isAuth ? \App\Support\UlinAuthService::canonicalRole($activeRoleKey) : 'guest';
    $canOpenModule = static fn (string $module): bool => $isAuth && \App\Support\UlinAuthService::canAccess($activeRoleKey, $module);

    // Reusable granular step & section builders (every module & sub-feature covered without duplication)
    $stepsPeta = [
        [
            'title' => 'Amati Marker Getar Prioritas Bahaya di Kota Samarinda',
            'detail' => 'Buka Operasional -> Peta Respons untuk memantau seluruh titik permohonan darurat se-Kota Samarinda. Marker dengan tingkat bahaya lebih tinggi menampilkan getaran dan warna urgensi lebih cepat.',
            'trigger' => 'navigate',
            'url' => $canOpenModule('peta') ? route('panel.peta') : null,
            'selector' => '#ulin-response-map, main',
            'hint' => 'Anda berada di Peta Respons Samarinda. Klik penanda pada peta untuk melihat detail tiket dan tingkat bahayanya.',
        ],
        [
            'title' => 'Saring Peta berdasarkan Urgensi, Insiden & Status',
            'detail' => 'Gunakan dropdown Urgensi, Insiden, dan Status di atas peta untuk memfokuskan tampilan marker hanya pada insiden atau status tertentu.',
            'trigger' => 'navigate',
            'url' => $canOpenModule('peta') ? route('panel.peta') : null,
            'selector' => 'select[name="prioritas"], select[name="incident_id"]',
            'hint' => 'Gunakan dropdown filter Urgensi dan Insiden yang disorot untuk menyaring sebaran marker peta.',
        ],
        [
            'title' => 'Gunakan Mode Layar Penuh & Cari Kartu Lokasi Peta',
            'detail' => 'Klik tombol Layar Penuh di pojok kanan atas peta untuk pengamatan luas, atau cari alamat/kode di daftar kartu lokasi bawah dan klik Fokus di Peta.',
            'trigger' => 'navigate',
            'url' => $canOpenModule('peta') ? route('panel.peta') : null,
            'selector' => '[data-open-full-map], [data-ulin-search="peta-cards"]',
            'hint' => 'Contoh kata kunci "Samarinda" terisi di pencarian kartu lokasi. Klik tombol Layar Penuh untuk memperbesar peta.',
            'sample' => [
                'fields' => [
                    ['sel' => '[data-ulin-search="peta-cards"]', 'val' => 'Samarinda', 'onlyIfEmpty' => true],
                ],
            ],
        ],
    ];

    $stepPengajuanIncident = [
        'title' => 'Pilih Konteks Insiden (Mode A atau Kejadian Baru Mode B)',
        'detail' => 'Di Layanan -> Pengajuan, pilih A. Insiden yang Sedang Terjadi untuk mengajukan bantuan pada insiden aktif resmi, atau B. Laporkan Kejadian Baru untuk melaporkan peristiwa darurat baru agar diaudit Posko.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
        'selector' => '#pengajuan-incident-id',
        'hint' => 'Mode A otomatis dipilih dengan insiden aktif Samarinda. Ubah dropdown atau klik Mode B untuk melapor kejadian baru.',
        'sample' => [
            'checks' => [
                ['sel' => 'input[name="incident_mode"][value="existing"]', 'checked' => true],
            ],
        ],
    ];

    $stepPengajuanForm = [
        'title' => 'Isi Kategori, Urgensi, Field Dinamis & Rincian Kebutuhan',
        'detail' => 'Pada Langkah 2 Pengajuan, pilih Kategori Layanan (field dinamis menyesuaikan kategori terpilih), Urgensi, Judul, Jumlah & Satuan, Waktu Dibutuhkan, serta Alasan & Rincian.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
        'selector' => '#pengajuan-title, #service-category-select',
        'hint' => 'Contoh judul, jumlah, satuan, alasan, rincian, dan lokasi Samarinda telah diisikan pada Langkah 2.',
        'sample' => [
            'fields' => [
                ['sel' => '#pengajuan-title', 'val' => 'Permohonan Bantuan Pompa & Logistik Dapur Umum Sempaja', 'onlyIfEmpty' => true],
                ['sel' => 'input[name="quantity"]', 'val' => '50', 'onlyIfEmpty' => true],
                ['sel' => 'input[name="unit_measure"]', 'val' => 'Paket / Unit', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-lat', 'val' => '-0.4618', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-lng', 'val' => '117.1572', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-location-input', 'val' => 'Jl. Wahid Hasyim I, Sempaja Selatan, Kec. Samarinda Utara, Samarinda', 'onlyIfEmpty' => true],
                ['sel' => 'textarea[name="reason"]', 'val' => 'Ketinggian genangan meningkat di sekitar posko warga dan membutuhkan pasokan cepat.', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-description', 'val' => 'Membutuhkan 50 paket makanan siap saji, air mineral, dan perlengkapan sanitasi posko darurat.', 'onlyIfEmpty' => true],
            ],
            'textUpdates' => [
                ['sel' => '#pengajuan-summary-place', 'text' => 'Jl. Wahid Hasyim I, Sempaja Selatan, Kec. Samarinda Utara, Samarinda (Contoh Praktek)'],
            ],
        ],
    ];

    $stepPengajuanMap = [
        'title' => 'Tandai Titik Peta Kota Samarinda atau Gunakan GPS',
        'detail' => 'Cari nama jalan/kelurahan di kotak pencarian peta, klik langsung titik lokasi pada peta Samarinda, atau tekan Gunakan Lokasi Saya (GPS). Nama tempat terisi otomatis secara readonly tanpa menampilkan angka koordinat mentah.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
        'selector' => '#pengajuan-location-input, #pengajuan-gps-btn',
        'hint' => 'Kolom Nama Tempat terisi otomatis dari titik peta. Klik kolom atau peta untuk memindahkan lokasi.',
        'sample' => [
            'fields' => [
                ['sel' => '#pengajuan-map-search', 'val' => 'Sempaja Selatan, Samarinda', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-lat', 'val' => '-0.4618', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-lng', 'val' => '117.1572', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-location-input', 'val' => 'Jl. Wahid Hasyim I, Sempaja Selatan, Kec. Samarinda Utara, Samarinda', 'onlyIfEmpty' => true],
            ],
            'textUpdates' => [
                ['sel' => '#pengajuan-summary-place', 'text' => 'Jl. Wahid Hasyim I, Sempaja Selatan, Kec. Samarinda Utara, Samarinda (Contoh Praktek)'],
            ],
        ],
    ];

    $stepPengajuanPreview = [
        'title' => 'Unggah/Ganti/Hapus Lampiran, Simpan Draf & Cek AI Sari',
        'detail' => 'Pada Langkah 3, unggah bukti pendukung (tersedia tombol Pratinjau, Ganti, dan Hapus), klik Simpan Draf kapan saja bila belum selesai, lalu tekan Kirim Permohonan Sekarang untuk meninjau pratinjau lengkap sebelum pemeriksaan otomatis AI Sari.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
        'selector' => '#pengajuan-file-preview, #pengajuan-file-input, #pengajuan-submit-btn',
        'hint' => 'Contoh foto bukti praktek ("contoh-bukti-pengajuan-samarinda.png") terpasang siap di-Pratinjau, Ganti, atau Hapus.',
        'sample' => [
            'fields' => [
                ['sel' => '#pengajuan-title', 'val' => 'Permohonan Bantuan Pompa & Logistik Dapur Umum Sempaja', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-lat', 'val' => '-0.4618', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-lng', 'val' => '117.1572', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-location-input', 'val' => 'Jl. Wahid Hasyim I, Sempaja Selatan, Kec. Samarinda Utara, Samarinda', 'onlyIfEmpty' => true],
                ['sel' => '#pengajuan-description', 'val' => 'Membutuhkan 50 paket makanan siap saji, air mineral, dan perlengkapan sanitasi posko darurat.', 'onlyIfEmpty' => true],
            ],
            'sampleFile' => [
                'sel' => '#pengajuan-file-input',
                'filename' => 'contoh-bukti-pengajuan-samarinda.png',
                'caption' => 'Contoh Lampiran Pengajuan · Sempaja Samarinda',
            ],
        ],
    ];

    $stepPengajuanRevisi = [
        'title' => 'Perbaiki Tiket pada Panel Kanan "Perlu Revisi / Kelengkapan"',
        'detail' => 'Jika Kepala Unit/Pimpinan meminta revisi, cari tiket di panel kanan Perlu Revisi / Kelengkapan lalu klik kartunya untuk langsung memperbaiki data pada tiket yang sama tanpa membuat pengajuan duplikat.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
        'selector' => '[data-ulin-list="pengajuan-revisions"], [data-ulin-search="pengajuan-revisions"]',
        'hint' => 'Gunakan panel Perlu Revisi / Kelengkapan di sisi kanan untuk langsung memperbaiki tiket yang dikembalikan.',
    ];

    $stepPengajuanRiwayatLaporan = [
        'title' => 'Pantau Status Audit pada "Riwayat Laporan Insiden Anda"',
        'detail' => 'Setiap kejadian baru (Mode B) yang pernah Anda laporkan tampil pada panel kanan Riwayat Laporan Insiden Anda lengkap dengan status audit (Menunggu, Perlu Info Tambahan, Disahkan, atau Tidak Valid), catatan Posko, dan hasil cek AI Sari.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
        'selector' => '#pengajuan-my-reports-section, [data-ulin-search="pengajuan-my-reports"]',
        'hint' => 'Periksa status audit dan catatan Verifikator Posko pada daftar Riwayat Laporan Insiden Anda.',
    ];

    $stepsPelacakanFull = [
        [
            'title' => 'Cari Kode Tiket, Saring & Gunakan Paginasi Pelacakan',
            'detail' => 'Buka Layanan -> Pelacakan Permohonan. Ketik kode tiket ULIN atau judul pada kolom pencarian (daftar > 4 tiket otomatis memiliki paginasi).',
            'trigger' => 'navigate',
            'url' => $canOpenModule('pelacakan') ? route('panel.pelacakan') : null,
            'selector' => '[data-ulin-search="pelacakan-grid"], a[href*="/pelacakan/"]',
            'hint' => 'Contoh pencarian "ULIN-2026" diisikan pada kolom cari Pelacakan Permohonan.',
            'sample' => [
                'fields' => [
                    ['sel' => '[data-ulin-search="pelacakan-grid"]', 'val' => 'ULIN-2026', 'onlyIfEmpty' => true],
                ],
            ],
        ],
        [
            'title' => 'Periksa Progres 7 Tahap, Tab Ringkasan, Riwayat & Persetujuan',
            'detail' => 'Di halaman detail permohonan, pantau indikator 7 tahap serta berpindah antar tab Ringkasan, Riwayat, dan Persetujuan untuk melihat batas waktu layanan, sumber insiden, dan status persetujuan Tahap 1 maupun Tahap 2.',
            'trigger' => 'open_first_pelacakan',
            'detailTab' => 'ringkasan',
            'url' => $canOpenModule('pelacakan') ? route('panel.pelacakan') : null,
            'selector' => '[data-detail-tab="riwayat"], [data-detail-pane="ringkasan"]',
            'hint' => 'Anda diarahkan ke halaman detail tiket! Klik tab Ringkasan, Riwayat, atau Persetujuan untuk memeriksa jejak lengkapnya.',
        ],
        [
            'title' => 'Lihat Pratinjau Lampiran & Foto Realisasi di Tab "Bukti & Lampiran"',
            'detail' => 'Buka tab Bukti & Lampiran di detail tiket lalu tekan Lihat Dokumen untuk menampilkan lampiran awal Pemohon maupun foto/PDF bukti penyelesaian dari Petugas Lapangan.',
            'trigger' => 'open_first_pelacakan',
            'detailTab' => 'bukti',
            'url' => $canOpenModule('pelacakan') ? route('panel.pelacakan') : null,
            'selector' => '[data-detail-pane="bukti"] button[onclick*="openUlinDocPreview"], [data-detail-tab="bukti"]',
            'hint' => 'Tab Bukti & Lampiran telah dibuka. Klik tombol Lihat/Pratinjau untuk memeriksa dokumen pendukung.',
        ],
        [
            'title' => 'Kirim Pesan Komunikasi & Lakukan Konfirmasi Selesai / Perbaikan',
            'detail' => 'Gunakan tab Komunikasi untuk mengirim komentar antar Pemohon & Petugas. Saat status tiket Menunggu Konfirmasi Hasil, Pemohon dapat menekan Konfirmasi Selesai atau Ajukan Perbaikan (Reopen).',
            'trigger' => 'open_first_pelacakan',
            'detailTab' => 'komunikasi',
            'url' => $canOpenModule('pelacakan') ? route('panel.pelacakan') : null,
            'selector' => '[data-detail-pane="komunikasi"] textarea, [data-detail-tab="komunikasi"]',
            'hint' => 'Tab Komunikasi telah dibuka dan contoh pesan diisikan pada kolom komentar.',
            'sample' => [
                'fields' => [
                    ['sel' => '[data-detail-pane="komunikasi"] textarea[name="message"]', 'val' => 'Mohon informasi perkembangan penanganan di lokasi (Contoh Praktek).', 'onlyIfEmpty' => true],
                ],
            ],
        ],
    ];

    $stepsAuditFull = [
        [
            'title' => 'Filter Aktivitas Audit ("Semua" vs "Keputusan & Bukti")',
            'detail' => 'Di Pemantauan -> Audit Trail, gunakan tombol filter Keputusan & Bukti apabila hanya ingin meninjau penetapan persetujuan dan pengunggahan bukti realisasi, atau Semua untuk seluruh kejadian.',
            'trigger' => 'navigate',
            'url' => $canOpenModule('audit') ? route('panel.audit-trail') : null,
            'selector' => 'a[href*="keputusan_bukti"], main',
            'hint' => 'Klik chip filter Keputusan & Bukti untuk menyaring log audit khusus keputusan & bukti.',
        ],
        [
            'title' => 'Cari Log Aktivitas, Kode Tiket atau Nama Pelaku',
            'detail' => 'Ketik kode ULIN, judul aktivitas, atau nama petugas pada kolom pencarian Audit Trail lalu klik Cari. Data yang melebihi 4 baris otomatis menggunakan paginasi.',
            'trigger' => 'navigate',
            'url' => $canOpenModule('audit') ? route('panel.audit-trail') : null,
            'selector' => 'form input[name="q"], table, main',
            'hint' => 'Contoh kata kunci "ULIN" disiapkan pada kotak pencarian Audit Trail.',
            'sample' => [
                'fields' => [
                    ['sel' => 'form[action*="audit-trail"] input[name="q"]', 'val' => 'ULIN', 'onlyIfEmpty' => true],
                ],
            ],
        ],
        [
            'title' => 'Buka Laci Slide Detail Audit ("Dari -> Ke" & Insiden Terkait)',
            'detail' => 'Klik tombol Detail pada baris Audit Trail mana saja untuk membuka laci slide sebelah kanan yang memaparkan transisi status (Dari -> Ke), sumber modul, pelaku, insiden terkait, dan catatan lengkap.',
            'trigger' => 'open_audit_drawer',
            'url' => $canOpenModule('audit') ? route('panel.audit-trail') : null,
            'selector' => '#audit-modal-transition-wrap, #audit-detail-modal, [data-audit-detail]',
            'hint' => 'Laci slide detail Audit Trail sudah dibuka! Periksa sumber, transisi status, dan tautan insiden terkait di dalamnya.',
        ],
    ];

    $stepsLaporanExport = [
        [
            'title' => 'Filter Laporan Operasional berdasarkan Tanggal, Unit & Status',
            'detail' => 'Di Pemantauan -> Laporan, atur rentang tanggal Mulai & Sampai serta saringan Unit Kerja atau Status untuk meninjau ringkasan ketepatan batas waktu layanan.',
            'trigger' => 'navigate',
            'url' => $canOpenModule('laporan') ? route('panel.laporan') : null,
            'selector' => 'input[name="from"], input[name="to"], main',
            'hint' => 'Gunakan filter rentang tanggal di bagian atas halaman Laporan lalu tekan Terapkan.',
        ],
        [
            'title' => 'Unduh Rekap Resmi ke Format CSV Spreadsheet',
            'detail' => 'Setelah filter diterapkan, tekan tombol Ekspor CSV untuk mengunduh laporan terstruktur berisi kode permohonan, status, kategori, unit, lokasi, dan kepatuhan batas waktu layanan.',
            'trigger' => 'navigate',
            'url' => $canOpenModule('laporan') ? route('panel.laporan') : null,
            'selector' => 'a[href*="laporan/export"], main',
            'hint' => 'Klik tombol Ekspor CSV yang disorot untuk mengunduh rekap laporan resmi.',
        ],
    ];

    $stepsNotifDashboardProfil = [
        [
            'title' => 'Filter Riwayat Notifikasi (Kategori, Status Baca & Cari)',
            'detail' => 'Di Pemantauan -> Notifikasi, saring pemberitahuan berdasarkan Kategori (Personal, Unit, Siaran) maupun Status Baca (Belum Dibaca / Sudah Dibaca), atau cari teks notifikasi.',
            'trigger' => 'navigate',
            'url' => route('panel.notifikasi.riwayat'),
            'selector' => 'select[name="category"], select[name="read"], main',
            'hint' => 'Gunakan filter Kategori & Status Baca untuk menemukan pemberitahuan penting dengan cepat.',
        ],
        [
            'title' => 'Gunakan "Buka Objek", "Tandai Dibaca" & "Tandai Semua Dibaca"',
            'detail' => 'Pada tiap kartu notifikasi tersedia tombol Buka Objek untuk langsung menuju tiket/laporan terkait, Tandai Dibaca per item, serta Tandai Semua Dibaca di pojok kanan atas.',
            'trigger' => 'navigate',
            'url' => route('panel.notifikasi.riwayat'),
            'selector' => 'form[action*="read-all"], main',
            'hint' => 'Klik Tandai Semua Dibaca atau buka langsung objek tiket dari masing-masing baris notifikasi.',
        ],
        [
            'title' => 'Pantau Dashboard KPI, Filter Insiden, Laci Cepat & Export CSV',
            'detail' => 'Di Ringkasan -> Dashboard, pantau angka KPI, saring insiden aktif, cari antrean prioritas (klik baris untuk membuka Laci Inspeksi cepat), serta ekspor CSV Dashboard.',
            'trigger' => 'navigate',
            'url' => route('panel.dashboard'),
            'selector' => '[data-ulin-search="dashboard-pq"], a[href*="dashboard/export"], main',
            'hint' => 'Anda berada di Dashboard dengan contoh pencarian "ULIN-2026" pada antrean prioritas.',
            'sample' => [
                'fields' => [
                    ['sel' => '[data-ulin-search="dashboard-pq"]', 'val' => 'ULIN-2026', 'onlyIfEmpty' => true],
                ],
            ],
        ],
        [
            'title' => 'Perbarui Profil Akun, Unit Kerja & Kata Sandi Pribadi',
            'detail' => 'Klik nama Anda di sidebar/header untuk membuka Profil Akun. Anda dapat memperbarui nama lengkap, email, unit kerja, maupun mengganti kata sandi.',
            'trigger' => 'navigate',
            'url' => route('panel.profil'),
            'selector' => '#profil-name, main',
            'hint' => 'Anda berada di halaman Profil Akun. Isi kata sandi baru hanya bila ingin mengubahnya.',
        ],
        [
            'title' => 'Gunakan Lonceng Notifikasi Cepat & Tema Gelap/Terang Header',
            'detail' => 'Di bilah atas setiap halaman panel tersedia ikon Lonceng Notifikasi untuk mengintip notifikasi terbaru beserta tombol Tema (Bulan/Matahari) untuk beralih mode Gelap atau Terang.',
            'trigger' => 'navigate',
            'url' => route('panel.dashboard'),
            'selector' => 'header [data-theme-toggle], header, main',
            'hint' => 'Tombol di kanan atas header memungkinkan Anda berganti tema Gelap/Terang dan membuka notifikasi cepat kapan saja.',
        ],
    ];

    $sectionPeta = [
        'id' => 'operasional_peta',
        'module' => 'peta',
        'badge' => 'Operasional · Peta Respons',
        'title' => 'Peta Respons Samarinda, Filter Bahaya & Layar Penuh',
        'role' => 'Akses Peta Respons',
        'icon' => 'fa-solid fa-map-location-dot',
        'summary' => 'Pelajari seluruh fitur Peta Respons Kota Samarinda: getaran marker sesuai urgensi bahaya, filter multi-kriteria (Urgensi, Insiden, Status), Layar Penuh, serta pencarian & fokus kartu lokasi.',
        'target_label' => 'Buka Peta Respons',
        'target_url' => $canOpenModule('peta') ? route('panel.peta') : null,
        'open_laporkan' => false,
        'steps' => $stepsPeta,
        'sim' => [
            'question' => 'Simulasi Praktik: Apa makna animasi getaran marker yang berdenyut lebih cepat pada Peta Respons ULin?',
            'options' => [
                ['label' => 'Menandakan tingkat bahaya/urgensi insiden lebih tinggi agar mendapat prioritas penanganan segera.', 'correct' => true],
                ['label' => 'Menandakan koordinat peta gagal terhubung ke internet.', 'correct' => false],
            ],
            'feedback_ok' => 'Benar! Semakin tinggi tingkat bahaya, semakin cepat getaran penandanya pada Peta Respons.',
            'feedback_err' => 'Kurang tepat. Getaran cepat menunjukkan tingkat bahaya/urgensi tinggi sebagai sinyal prioritas.',
        ],
        'tips' => 'Pencarian dan marker peta otomatis dibatasi khusus wilayah Kota Samarinda, Kalimantan Timur agar seluruh koordinasi selalu akurat.',
    ];

    $sectionPelacakan = [
        'id' => 'pemohon_pelacakan',
        'module' => 'pelacakan',
        'badge' => 'Layanan · Pelacakan 7 Tahap & 5 Tab',
        'title' => 'Pelacakan Tiket, Detail 5 Tab, Bukti & Konfirmasi Akhir',
        'role' => 'Pemohon & Pemantau Tiket',
        'icon' => 'fa-solid fa-magnifying-glass-chart',
        'summary' => 'Kuasai seluruh fitur Pelacakan Permohonan hingga bagian terkecil: pencarian & paginasi, 7 tahap proses, 5 tab detail (Ringkasan, Riwayat, Persetujuan, Bukti & Lampiran, Komunikasi), pratinjau dokumen, dan konfirmasi hasil.',
        'target_label' => 'Buka Pelacakan Permohonan',
        'target_url' => $canOpenModule('pelacakan') ? route('panel.pelacakan') : null,
        'open_laporkan' => false,
        'steps' => $stepsPelacakanFull,
        'sim' => [
            'question' => 'Simulasi Praktik: Jika pekerjaan Petugas Lapangan sudah selesai namun Pemohon menemukan hasil di lapangan masih kurang, aksi mana yang dipilih pada detail tiket?',
            'options' => [
                ['label' => 'Pilih tombol "Ajukan Perbaikan" (Reopen) disertai alasan agar tiket kembali dikerjakan petugas.', 'correct' => true],
                ['label' => 'Buat akun Pemohon baru di halaman beranda.', 'correct' => false],
            ],
            'feedback_ok' => 'Tepat! Pemohon dapat mengajukan Pembukaan Kembali / Perbaikan langsung pada tiket tersebut.',
            'feedback_err' => 'Kurang tepat. Gunakan tombol Ajukan Perbaikan pada halaman detail tiket.',
        ],
        'tips' => 'Setiap file bukti realisasi dan lampiran awal dapat langsung dipratinjau pada tab Bukti & Lampiran tanpa mengunduh file keluar sistem.',
    ];

    $sectionAuditTrail = [
        'id' => 'pemantauan_audit',
        'module' => 'audit',
        'badge' => 'Pemantauan · Audit Trail & Detail',
        'title' => 'Audit Trail, Filter Keputusan & Laci Transisi Status',
        'role' => 'Pemantau Aktivitas Sistem',
        'icon' => 'fa-solid fa-list-check',
        'summary' => 'Pelajari cara menyaring catatan Audit Trail (Semua vs Keputusan & Bukti), mencari aktivitas/kode tiket, dan membuka laci slide detail transisi status Dari -> Ke.',
        'target_label' => 'Buka Audit Trail',
        'target_url' => $canOpenModule('audit') ? route('panel.audit-trail') : null,
        'open_laporkan' => false,
        'steps' => $stepsAuditFull,
        'sim' => [
            'question' => 'Simulasi Praktik: Bagaimana cara melihat perubahan status lengkap (Dari Status -> Ke Status) beserta catatan pelaku dari satu baris log Audit Trail?',
            'options' => [
                ['label' => 'Klik tombol "Detail" di baris log Audit Trail untuk membuka laci slide Audit di kanan.', 'correct' => true],
                ['label' => 'Lihat di footer halaman Beranda.', 'correct' => false],
            ],
            'feedback_ok' => 'Benar! Tombol Detail di setiap baris Audit Trail membuka laci kanan berisi transisi status dan tautan insiden terkait.',
            'feedback_err' => 'Kurang tepat. Gunakan tombol Detail pada tabel/kartu Audit Trail.',
        ],
        'tips' => 'Filter "Keputusan & Bukti" sangat membantu bila Anda ingin meninjau khusus momen persetujuan, penolakan, dan unggahan bukti lapangan.',
    ];

    $sectionAsisten = [
        'id' => 'asisten',
        'badge' => 'Peralatan ULin · AI Sari, TTS & Aksesibilitas',
        'title' => 'Asisten Chat Sari, Pemandu Chat, Suara TTS & Aksesibilitas',
        'role' => 'Seluruh Pengguna',
        'icon' => 'fa-solid fa-wand-magic-sparkles',
        'summary' => 'Pahami seluruh kapabilitas Peralatan ULin hingga ke detail terkecil: Chat AI Sari, dropdown Pertanyaan Cepat di samping kiri, klik item tugas untuk navigasi, unggah berkas & peta langsung di chat, copy Markdown, dan personalisasi TTS & Aksesibilitas per akun.',
        'target_label' => null,
        'target_url' => null,
        'open_laporkan' => false,
        'steps' => [
            [
                'title' => 'Gunakan Asisten Chat Sari, Pertanyaan Cepat & Salin Markdown',
                'detail' => 'Buka Peralatan ULin -> Asisten Chat ULin. Klik tombol Pertanyaan Cepat untuk membuka dropdown pertanyaan di sebelah kiri, ketik pertanyaan (placeholder "Tanyakan Sari.."), klik item tugas untuk berpindah halaman dengan konfirmasi, atau tekan ikon Salin pada balasan berformat Markdown.',
                'trigger' => 'open_asisten',
                'url' => null,
                'selector' => '#asisten-ulin-input, #asisten-quick-toggle',
                'hint' => 'Panel Asisten Sari sudah dibuka dan contoh pertanyaan ("Info insiden aktif di Samarinda hari ini") disiapkan di kolom ketik.',
                'sample' => [
                    'fields' => [
                        ['sel' => '#asisten-ulin-input', 'val' => 'Info insiden aktif di Samarinda hari ini', 'onlyIfEmpty' => true],
                    ],
                ],
            ],
            [
                'title' => 'Praktekkan Pemandu Pengajuan (Peta & Unggah Dokumen di Chat)',
                'detail' => 'Saat menanyakan cara pengajuan kepada Sari ("Saya ingin mengajukan bantuan"), asisten memandu langkah demi langkah sambil memunculkan pemilih peta Samarinda serta fitur unggah/pratinjau/ganti/hapus dokumen khusus mode pengajuan.',
                'trigger' => 'open_asisten',
                'url' => null,
                'selector' => '#asisten-quick-toggle, #asisten-ulin-input',
                'hint' => 'Klik Pertanyaan Cepat dan pilih topik Pengajuan, atau tanyakan langsung ke Sari di kolom bawah.',
                'sample' => [
                    'fields' => [
                        ['sel' => '#asisten-ulin-input', 'val' => 'Pandu saya mengajukan permohonan bantuan', 'onlyIfEmpty' => false],
                    ],
                ],
            ],
            [
                'title' => 'Atur Suara TTS, Pembaca Layar, Disleksia & AssistiveTouch',
                'detail' => 'Di Peralatan ULin -> Aksesibilitas, coba tombol Pembaca Layar (Bacakan Halaman), Select to Speak, ukuran font, kontras tinggi, mode Disleksia, Cursor Guide, dan AssistiveTouch. Pengaturan hanya memengaruhi akun Anda sendiri.',
                'trigger' => 'open_a11y',
                'url' => null,
                'selector' => '#ulin-a11y-speak',
                'hint' => 'Panel Aksesibilitas telah dibuka! Klik Bacakan Halaman untuk mendengarkan suara TTS secara langsung.',
            ],
        ],
        'sim' => [
            'question' => 'Simulasi Praktik: Apakah perubahan ukuran teks, kontras, dan suara TTS di panel Aksesibilitas memengaruhi akun pengguna lain?',
            'options' => [
                ['label' => 'Tidak; pengaturan aksesibilitas dipersonalisasi khusus per akun pengguna.', 'correct' => true],
                ['label' => 'Ya, langsung mengubah tampilan semua akun di server.', 'correct' => false],
            ],
            'feedback_ok' => 'Benar! Setiap perubahan aksesibilitas tersimpan khusus per akun masing-masing.',
            'feedback_err' => 'Kurang tepat. Aksesibilitas dipersonalisasi per akun sehingga tidak mengganggu akun lain.',
        ],
        'tips' => 'Peralatan ULin selalu tersedia di pojok kanan bawah dan tombol perluasan di sudut atas panel memungkinkan peralihan antara mode modal kecil & slide penuh.',
    ];

    $guideSections = [];

    if ($canonicalRole === 'guest') {
        $guideSections = [
            [
                'id' => 'tamu',
                'badge' => 'Pelaporan Publik & Cara Kerja',
                'title' => 'Simulasi Cara Kerja & Pelaporan Cepat ("Laporkan")',
                'role' => 'Masyarakat / Pengguna Baru (Tanpa Login)',
                'icon' => 'fa-solid fa-bullhorn',
                'summary' => 'Siapa pun di Kota Samarinda dapat menonton alur interaktif Cara Kerja ULin lalu langsung melaporkan kejadian atau mengajukan bantuan melalui tombol oranye Laporkan tanpa mendaftar terlebih dahulu.',
                'target_label' => 'Buka Formulir Laporkan',
                'target_url' => null,
                'open_laporkan' => true,
                'steps' => [
                    [
                        'title' => 'Putar Alur Interaktif "Cara Kerja" ULin',
                        'detail' => 'Pada hero halaman Beranda di sebelah tombol Laporkan, klik Cara Kerja untuk membuka pop-up animasi langkah demi langkah alur penanganan darurat di Kota Samarinda.',
                        'trigger' => 'focus_laporkan_btn',
                        'url' => route('home'),
                        'selector' => '[data-open-cara-kerja]',
                        'hint' => 'Klik tombol Cara Kerja yang disorot untuk melihat simulasi visual alur sistem dari awal sampai selesai.',
                    ],
                    [
                        'title' => 'Klik Tombol Oranye "Laporkan"',
                        'detail' => 'Pada halaman Beranda di pojok kanan atas atau hero utama, klik tombol oranye Laporkan untuk membuka panel pengisian di sisi kanan layar.',
                        'trigger' => 'focus_laporkan_btn',
                        'url' => route('home'),
                        'selector' => '[data-open-laporkan-modal]',
                        'hint' => 'Klik tombol oranye Laporkan yang disorot untuk membuka slide formulir pelaporan cepat.',
                    ],
                    [
                        'title' => 'Isi Nama Lengkap (Pembuatan Akun Pemohon Otomatis)',
                        'detail' => 'Ketik nama lengkap Anda pada kolom identitas. Email, kata sandi, dan akun Pemohon dibuatkan otomatis setelah laporan dikirim.',
                        'trigger' => 'open_laporkan',
                        'url' => route('home'),
                        'selector' => '#darurat-guest-name',
                        'hint' => 'Contoh nama pelapor otomatis diisikan ("Budi Santoso (Contoh Praktek)").',
                        'sample' => [
                            'fields' => [
                                ['sel' => '#darurat-guest-name', 'val' => 'Budi Santoso (Contoh Praktek)', 'onlyIfEmpty' => true],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Pilih Jenis Pelaporan (Mode A atau Mode B)',
                        'detail' => 'Pilih A. Insiden yang Sedang Terjadi untuk mengajukan bantuan pada bencana aktif resmi, atau B. Laporkan Kejadian Baru untuk melaporkan peristiwa baru agar diaudit Posko.',
                        'trigger' => 'open_laporkan',
                        'url' => route('home'),
                        'selector' => 'input[name="incident_mode"]',
                        'hint' => 'Mode A dipilih otomatis beserta contoh kebutuhan bantuan di Langkah 2.',
                        'sample' => [
                            'checks' => [
                                ['sel' => 'input[name="incident_mode"][value="existing"]', 'checked' => true],
                            ],
                            'fields' => [
                                ['sel' => '#darurat-guest-name', 'val' => 'Budi Santoso (Contoh Praktek)', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-title', 'val' => 'Butuh Pompa Air & Evakuasi Genangan Jl. P. Antasari', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-desc', 'val' => 'Genangan air hujan setinggi 60 cm menutup akses warga RT 12 Samarinda Ulu.', 'onlyIfEmpty' => true],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Tandai Peta Samarinda & Unggah Bukti',
                        'detail' => 'Klik titik di peta Kota Samarinda (alamat terisi otomatis, kolom teks bersifat readonly), lalu unggah foto JPG/PNG/WEBP atau dokumen PDF.',
                        'trigger' => 'open_laporkan',
                        'url' => route('home'),
                        'selector' => '#darurat-location, #darurat-new-location',
                        'hint' => 'Contoh lokasi Kota Samarinda ("Jl. P. Antasari, Kec. Samarinda Ulu") dan contoh file bukti praktek sudah diisikan.',
                        'sample' => [
                            'fields' => [
                                ['sel' => '#darurat-guest-name', 'val' => 'Budi Santoso (Contoh Praktek)', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-title', 'val' => 'Butuh Pompa Air & Evakuasi Genangan Jl. P. Antasari', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-desc', 'val' => 'Genangan air hujan setinggi 60 cm menutup akses warga RT 12 Samarinda Ulu.', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-map-search', 'val' => 'Jl. P. Antasari, Samarinda Ulu', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-lat', 'val' => '-0.4948', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-lng', 'val' => '117.1436', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-location', 'val' => 'Jl. P. Antasari, Kec. Samarinda Ulu, Kota Samarinda', 'onlyIfEmpty' => true],
                            ],
                            'textUpdates' => [
                                ['sel' => '#darurat-summary-place', 'text' => 'Jl. P. Antasari, Kec. Samarinda Ulu, Kota Samarinda (Contoh Titik Praktek)'],
                            ],
                            'sampleFile' => [
                                'sel' => '#darurat-file',
                                'filename' => 'contoh-bukti-banjir-samarinda.png',
                                'caption' => 'Contoh Bukti Lapangan · Jl. P. Antasari Samarinda',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Pratinjau Data & Klik "Lihat Dokumen" Sebelum Kirim',
                        'detail' => 'Klik tombol kirim untuk membuka modal Pratinjau Data Laporan Anda beserta peta koordinat & tombol Lihat Dokumen tepat di bawah lampiran bukti.',
                        'trigger' => 'open_laporkan',
                        'url' => route('home'),
                        'selector' => '#laporkan-public-form [data-laporkan-step-panel="3"] button[type="submit"], #laporkan-public-form #darurat-new-wrap button[type="submit"]',
                        'hint' => 'Seluruh isian contoh telah lengkap. Klik tombol kirim yang disorot ini untuk membuka modal Pratinjau Data.',
                        'sample' => [
                            'fields' => [
                                ['sel' => '#darurat-guest-name', 'val' => 'Budi Santoso (Contoh Praktek)', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-title', 'val' => 'Butuh Pompa Air & Evakuasi Genangan Jl. P. Antasari', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-desc', 'val' => 'Genangan air hujan setinggi 60 cm menutup akses warga RT 12 Samarinda Ulu.', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-lat', 'val' => '-0.4948', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-lng', 'val' => '117.1436', 'onlyIfEmpty' => true],
                                ['sel' => '#darurat-location', 'val' => 'Jl. P. Antasari, Kec. Samarinda Ulu, Kota Samarinda', 'onlyIfEmpty' => true],
                            ],
                            'sampleFile' => [
                                'sel' => '#darurat-file',
                                'filename' => 'contoh-bukti-banjir-samarinda.png',
                                'caption' => 'Contoh Bukti Lapangan · Jl. P. Antasari Samarinda',
                            ],
                        ],
                    ],
                ],
                'sim' => [
                    'question' => 'Simulasi Praktik: Jika terjadi banjir mendadak di Jl. P. Antasari Samarinda yang belum terdaftar di daftar insiden resmi, langkah yang benar adalah?',
                    'options' => [
                        ['label' => 'Pilih Mode B (Laporkan Kejadian Baru), tandai lokasi pada peta Samarinda, lampirkan foto banjir, lalu periksa pratinjau sebelum kirim.', 'correct' => true],
                        ['label' => 'Daftar akun secara manual dulu di menu Manajemen User sebelum bisa melapor.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Tepat! Tamu dapat langsung memakai Mode B lewat tombol oranye Laporkan dengan pembuatan akun Pemohon otomatis.',
                    'feedback_err' => 'Kurang tepat. Tamu belum login tidak perlu mendaftar manual; gunakan tombol Laporkan -> Mode B.',
                ],
                'tips' => 'Gunakan foto kondisi lapangan asli agar pemeriksaan otomatis Asisten AI Sari menyatakan dokumen sesuai dan tidak tertahan pada status Perlu Dipertimbangkan.',
            ],
            $sectionAsisten,
        ];
    } elseif ($canonicalRole === 'requester') {
        if ($canOpenModule('pengajuan')) {
            $guideSections[] = [
                'id' => 'pemohon',
                'badge' => 'Layanan · Pengajuan, Revisi & Laporan',
                'title' => 'Pengajuan Layanan, Peta, Revisi & Riwayat Insiden',
                'role' => 'Pemohon',
                'icon' => 'fa-solid fa-file-circle-plus',
                'summary' => 'Pelajari seluruh bagian di halaman Pengajuan: Mode A/B, field dinamis, peta Samarinda & GPS, lampiran (Pratinjau/Ganti/Hapus), Simpan Draf, panel Perlu Revisi, serta Riwayat Laporan Insiden.',
                'target_label' => 'Buka Modul Pengajuan',
                'target_url' => route('panel.pengajuan'),
                'open_laporkan' => false,
                'steps' => [
                    $stepPengajuanIncident,
                    $stepPengajuanForm,
                    $stepPengajuanMap,
                    $stepPengajuanPreview,
                    $stepPengajuanRevisi,
                    $stepPengajuanRiwayatLaporan,
                ],
                'sim' => [
                    'question' => 'Simulasi Praktik: Jika Anda mengunggah foto acak atau tidak relevan saat mengajukan bantuan banjir, apa yang dilakukan AI Sari?',
                    'options' => [
                        ['label' => 'Menandai pengajuan sebagai Perlu Dipertimbangkan dan menahannya di triase Posko agar ditinjau.', 'correct' => true],
                        ['label' => 'Langsung menyetujui tiket ke tahap Pimpinan secara otomatis.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Tepat! AI Sari menjaga kualitas berkas dengan menandai dokumen tidak sesuai sebagai Perlu Dipertimbangkan.',
                    'feedback_err' => 'Belum tepat. Dokumen yang tidak sesuai akan ditandai Perlu Dipertimbangkan oleh AI Sari.',
                ],
                'tips' => 'Pada kartu kanan halaman Pengajuan terdapat bagian Perlu Revisi untuk memperbaiki tiket tanpa membuat tiket duplikat.',
            ];
        }
        if ($canOpenModule('pelacakan')) {
            $guideSections[] = $sectionPelacakan;
        }
        if ($canOpenModule('peta')) {
            $guideSections[] = $sectionPeta;
        }
        if ($canOpenModule('audit')) {
            $guideSections[] = $sectionAuditTrail;
        }
        $guideSections[] = [
            'id' => 'pemantauan_notif',
            'badge' => 'Pemantauan · Notifikasi, Dashboard & Profil',
            'title' => 'Notifikasi Masuk, Dashboard Pemohon & Pengaturan Profil',
            'role' => 'Pemohon',
            'icon' => 'fa-solid fa-bell',
            'summary' => 'Kelola daftar Notifikasi (filter kategori/baca, Buka Objek, Tandai Dibaca), pantau ringkasan KPI & ekspor CSV di Dashboard, atur Profil & kata sandi, dan gunakan switcher Tema/Lonceng Header.',
            'target_label' => 'Buka Notifikasi',
            'target_url' => route('panel.notifikasi.riwayat'),
            'open_laporkan' => false,
            'steps' => $stepsNotifDashboardProfil,
            'sim' => [
                'question' => 'Simulasi Praktik: Di mana Pemohon dapat memfilter notifikasi yang belum dibaca sekaligus langsung membuka tiket terkaitnya?',
                'options' => [
                    ['label' => 'Di Pemantauan -> Notifikasi dengan memilih filter Status Baca lalu mengklik "Buka Objek" pada kartu.', 'correct' => true],
                    ['label' => 'Di menu Manajemen Akses Admin.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Halaman Notifikasi menyediakan filter status baca sekaligus tombol Buka Objek.',
                'feedback_err' => 'Kurang tepat. Buka Pemantauan -> Notifikasi lalu gunakan filter dan tombol Buka Objek.',
            ],
            'tips' => 'Gunakan tombol Tandai Semua Dibaca di halaman Notifikasi agar angka lencana lonceng di header selalu bersih.',
        ];
        $guideSections[] = $sectionAsisten;
    } elseif ($canonicalRole === 'dispatcher') {
        if ($canOpenModule('verifikasi_triase')) {
            $guideSections[] = [
                'id' => 'posko',
                'badge' => 'Operasional · Verifikasi Laporan',
                'title' => 'Verifikasi Kejadian Baru, Anti-Duplikasi & Siaran Resmi',
                'role' => 'Operator Posko / Verifikator',
                'icon' => 'fa-solid fa-clipboard-question',
                'summary' => 'Kuasai seluruh detail halaman Verifikasi & Triase bagian verifikasi: 4 tab filter antrean, lencana AI Sari & Pratinjau Bukti, deteksi Kemungkinan Insiden Terkait, 4 keputusan Posko, dan Siaran Insiden Resmi.',
                'target_label' => 'Buka Verifikasi Laporan',
                'target_url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                'open_laporkan' => false,
                'steps' => [
                    [
                        'title' => 'Saring 4 Tab Status & Cari Laporan Masuk',
                        'detail' => 'Buka Operasional -> Verifikasi & Triase. Gunakan tab Semua Antrean, Laporan Baru, Butuh Informasi, atau Triase Tiket beserta kotak pencarian laporan dan paginasi.',
                        'trigger' => 'navigate',
                        'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                        'selector' => '[data-ulin-search="verif-reports"], [data-ulin-list="verif-reports"]',
                        'hint' => 'Gunakan tab filter di atas dan pencarian daftar laporan untuk memilih kejadian masuk.',
                    ],
                    [
                        'title' => 'Periksa Lencana AI Sari, Bukti Foto & Peta Laporan',
                        'detail' => 'Pada kartu laporan terpilih, perhatikan lencana Lolos Cek AI Sari / Perlu Dipertimbangkan, klik tombol Pratinjau Dokumen untuk membaca foto/PDF warga, dan tinjau lokasi peta Samarinda.',
                        'trigger' => 'navigate',
                        'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                        'selector' => '[data-ulin-list="verif-reports"]',
                        'hint' => 'Pilih item laporan untuk membuka panel bukti pendukung, peta kejadian, dan status pemeriksaan AI Sari.',
                    ],
                    [
                        'title' => 'Cegah Duplikasi lewat "Kemungkinan Insiden Terkait"',
                        'detail' => 'Sebelum membuat insiden baru, periksa kotak peringatan Kemungkinan Insiden / Laporan Terkait agar kejadian banjir/asap di lokasi sama tidak dibuat ganda.',
                        'trigger' => 'navigate',
                        'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                        'selector' => '#verif-decision-select, [data-ulin-list="verif-reports"]',
                        'hint' => 'Jika sudah ada insiden aktif yang sama, ubah dropdown Keputusan ke "Hubungkan ke Insiden Aktif".',
                    ],
                    [
                        'title' => 'Tetapkan 4 Keputusan Verifikasi, Catatan & Bukti Posko',
                        'detail' => 'Pilih metode pemeriksaan, tentukan keputusan (Validasi Baru, Hubungkan Aktif, Minta Kelengkapan Info, atau Tidak Valid), sertakan catatan wajib/alasan dan unggah bukti Posko jika perlu.',
                        'trigger' => 'navigate',
                        'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                        'selector' => '#verif-decision-select, [data-ulin-list="verif-reports"]',
                        'hint' => 'Contoh catatan pemeriksaan Posko telah diisikan secara otomatis pada kolom catatan.',
                        'sample' => [
                            'fields' => [
                                ['sel' => '#verif-decision-select', 'val' => 'VALIDATE_NEW_INCIDENT'],
                                ['sel' => 'textarea[name="verification_notes"]', 'val' => 'Foto lapangan dan titik koordinat Samarinda terverifikasi sesuai laporan warga (Contoh Praktek).', 'onlyIfEmpty' => true],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Aktifkan Siaran Insiden Resmi ke Seluruh Pengguna',
                        'detail' => 'Centang opsi Kirim Siaran Notifikasi Insiden Aktif agar warga dan unit terkait langsung melihat insiden baru di formulir Pengajuan.',
                        'trigger' => 'navigate',
                        'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                        'selector' => 'input[name="broadcast_incident"], [data-ulin-list="verif-reports"]',
                        'hint' => 'Kotak centang siaran insiden aktif sudah dicentang sebagai contoh.',
                        'sample' => [
                            'checks' => [
                                ['sel' => 'input[name="broadcast_incident"]', 'checked' => true],
                            ],
                        ],
                    ],
                ],
                'sim' => [
                    'question' => 'Simulasi Praktik: Dua warga berbeda melaporkan banjir di lokasi & waktu yang sama. Keputusan Posko terbaik untuk laporan kedua adalah?',
                    'options' => [
                        ['label' => 'Pilih "Hubungkan ke Insiden Aktif" agar tidak terjadi duplikasi insiden resmi.', 'correct' => true],
                        ['label' => 'Buat dua insiden aktif baru yang identik untuk lokasi yang sama.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Tepat! Menghubungkan ke insiden aktif menjaga koordinasi terpusat dan bebas duplikat.',
                    'feedback_err' => 'Kurang tepat. Gunakan Hubungkan ke Insiden Aktif agar laporan terkait masuk ke insiden yang sama.',
                ],
                'tips' => 'Keputusan Request Info akan mengembalikan laporan ke pemohon agar melengkapi bukti tanpa menghapus riwayat tiket.',
            ];
            $triaseSteps = [
                [
                    'title' => 'Tinjau Antrean Tab "Triase Tiket" & Item Perlu Dipertimbangkan',
                    'detail' => 'Buka tab Triase Tiket di Verifikasi & Triase. Periksa tiket masuk termasuk permohonan yang ditandai Perlu Dipertimbangkan oleh AI Sari, sesuaikan tingkat urgensi final serta unit pelaksana, lalu klik Teruskan ke Persetujuan.',
                    'trigger' => 'navigate',
                    'url' => route('panel.verifikasi-triase', ['tab' => 'triase']),
                    'selector' => '[data-ulin-list="verif-open-tickets"], [data-ulin-search="verif-open-tickets"]',
                    'hint' => 'Cari tiket di kolom pencarian triase, atur urgensi & unit, lalu teruskan ke persetujuan.',
                ],
                [
                    'title' => 'Putuskan Permintaan Pengalihan Unit dari Petugas',
                    'detail' => 'Jika Petugas Lapangan mengajukan pengalihan bidang unit kerja, Operator Posko memutuskan persetujuan/penolakan pengalihan unit dari halaman Verifikasi & Triase.',
                    'trigger' => 'navigate',
                    'url' => route('panel.verifikasi-triase', ['tab' => 'triase']),
                    'selector' => '[data-ulin-list="verif-open-tickets"], main',
                    'hint' => 'Panel antrean pengalihan unit & triase tiket tampil di tab Triase Tiket.',
                ],
            ];
            if ($canOpenModule('persetujuan')) {
                $triaseSteps[] = [
                    'title' => 'Tindak Lanjuti Antrean Terbuka melalui Menu Persetujuan',
                    'detail' => 'Operator Posko juga dapat membuka Operasional -> Persetujuan untuk memeriksa tiket berstatus OPEN maupun membuka Laci Inspeksi kanan lengkap dengan riwayat & bukti.',
                    'trigger' => 'open_persetujuan_drawer',
                    'url' => route('panel.persetujuan'),
                    'selector' => '#drawer-actions-box, #ulin-inspection-drawer, [data-ticket-row]',
                    'hint' => 'Laci inspeksi terbuka untuk mengecek detail dan catatan tiket terbuka Posko.',
                ];
            }
            $guideSections[] = [
                'id' => 'posko_triase',
                'badge' => 'Operasional · Triase & Routing',
                'title' => 'Triase Tiket, Pengalihan Unit & Persetujuan Posko',
                'role' => 'Operator Posko / Verifikator',
                'icon' => 'fa-solid fa-route',
                'summary' => 'Kelola routing tiket masuk berdasarkan urgensi dan unit teknis, putuskan pengalihan unit dari lapangan, serta pantau antrean terbuka.',
                'target_label' => 'Buka Triase Tiket',
                'target_url' => route('panel.verifikasi-triase', ['tab' => 'triase']),
                'open_laporkan' => false,
                'steps' => $triaseSteps,
                'sim' => [
                    'question' => 'Simulasi Praktik: Apa fungsi utama tab Triase Tiket setelah Pemohon mengirim permohonan bantuan?',
                    'options' => [
                        ['label' => 'Meninjau kesesuaian urgensi/unit pelaksana (serta tiket Perlu Dipertimbangkan) sebelum meneruskan ke Persetujuan.', 'correct' => true],
                        ['label' => 'Menutup langsung tiket tanpa penanganan petugas.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Benar! Tab Triase Tiket memastikan urgensi dan unit pelaksana tepat sasaran.',
                    'feedback_err' => 'Kurang tepat. Gunakan tab Triase Tiket untuk validasi urgensi, routing unit, & pengalihan.',
                ],
                'tips' => 'Pada Dashboard, Operator Posko juga memiliki fitur Safe-Close Insiden dengan konfirmasi eksplisit bila masih ada tiket aktif.',
            ];
        }
        if ($canOpenModule('peta')) {
            $guideSections[] = $sectionPeta;
        }
        if ($canOpenModule('pelacakan')) {
            $guideSections[] = $sectionPelacakan;
        }
        $poskoLapAuditSteps = [];
        if ($canOpenModule('laporan')) {
            $poskoLapAuditSteps = array_merge($poskoLapAuditSteps, $stepsLaporanExport);
        }
        if ($canOpenModule('audit')) {
            $poskoLapAuditSteps = array_merge($poskoLapAuditSteps, $stepsAuditFull);
        }
        if ($poskoLapAuditSteps !== []) {
            $guideSections[] = [
                'id' => 'pemantauan_posko',
                'badge' => 'Pemantauan · Laporan CSV & Audit',
                'title' => 'Laporan Operasional, Ekspor CSV & Audit Trail Posko',
                'role' => 'Operator Posko / Verifikator',
                'icon' => 'fa-solid fa-chart-column',
                'summary' => 'Akses Laporan rekap tanggal/unit + ekspor CSV resmi, saring Audit Trail Keputusan & Bukti, dan buka Laci Detail Transisi Status.',
                'target_label' => 'Buka Laporan Posko',
                'target_url' => $canOpenModule('laporan') ? route('panel.laporan') : route('panel.audit-trail'),
                'open_laporkan' => false,
                'steps' => $poskoLapAuditSteps,
                'sim' => [
                    'question' => 'Simulasi Praktik: Sebelum menutup insiden resmi di Dashboard yang masih memiliki tiket aktif, apa yang harus ditetapkan Posko?',
                    'options' => [
                        ['label' => 'Menetapkan keputusan eksplisit penanganan tiket aktif terlebih dahulu agar tidak ada permohonan terbengkalai.', 'correct' => true],
                        ['label' => 'Menghapus file CSS di folder public.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Benar! Safe-close insiden memastikan tidak ada tiket darurat aktif yang terputus.',
                    'feedback_err' => 'Kurang tepat. Penutupan insiden memerlukan keputusan eksplisit bila masih ada tiket aktif.',
                ],
                'tips' => 'Pada menu Laporan, gunakan filter rentang tanggal sebelum menekan Ekspor CSV.',
            ];
        }
        $guideSections[] = [
            'id' => 'pemantauan_notif',
            'badge' => 'Pemantauan · Notifikasi, Dashboard & Profil',
            'title' => 'Notifikasi Posko, Dashboard Komando & Profil',
            'role' => 'Operator Posko / Verifikator',
            'icon' => 'fa-solid fa-bell',
            'summary' => 'Kelola Notifikasi Posko (filter kategori/baca, Tandai Semua Dibaca), Dashboard komando (filter insiden aktif & Safe-Close), Profil Akun, dan switcher tema header.',
            'target_label' => 'Buka Notifikasi',
            'target_url' => route('panel.notifikasi.riwayat'),
            'open_laporkan' => false,
            'steps' => $stepsNotifDashboardProfil,
            'sim' => [
                'question' => 'Simulasi Praktik: Bagaimana cara cepat mengintip notifikasi masuk terbaru saat sedang berada di halaman Dashboard atau Verifikasi?',
                'options' => [
                    ['label' => 'Klik ikon Lonceng di bilah atas (header) atau buka menu Pemantauan -> Notifikasi.', 'correct' => true],
                    ['label' => 'Logout lalu login ulang setiap menit.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Ikon Lonceng di header menampilkan notifikasi real-time tanpa meninggalkan halaman aktif.',
                'feedback_err' => 'Kurang tepat. Klik ikon Lonceng di header untuk melihat notifikasi cepat.',
            ],
            'tips' => 'Seluruh halaman CRUD dan antrean lebih dari 4 item dilengkapi paginasi otomatis.',
        ];
        $guideSections[] = $sectionAsisten;
    } elseif (in_array($canonicalRole, ['approver_l1', 'approver_l2'], true)) {
        if ($canOpenModule('persetujuan')) {
            $pimpinanSteps = [
                [
                    'title' => 'Gunakan 6 Chip Filter Prioritas & Pencarian Instan',
                    'detail' => 'Buka Operasional -> Persetujuan. Pilih chip Semua, Butuh Aksi Saya, Kritis, Mendekati Batas Waktu, Perlu Revisi, atau Eskalasi Darurat, serta cari kode tiket atau unit di kotak pencarian.',
                    'trigger' => 'navigate',
                    'url' => route('panel.persetujuan'),
                    'selector' => '#priority-instant-search, [data-filter-chip="needs_me"]',
                    'hint' => 'Contoh pencarian "ULIN-2026" terisi di kotak pencarian. Tekan chip "Butuh Aksi Saya" untuk menyaring tugas aktif Anda.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#priority-instant-search', 'val' => 'ULIN-2026', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Periksa 3 Tab Laci Inspeksi (Ringkasan, Bukti & Linimasa)',
                    'detail' => 'Klik baris tiket untuk membuka laci kanan lalu tinjau tab Ringkasan & Aksi (termasuk status AI Sari), tab Bukti & Lampiran (pratinjau dokumen), dan tab Linimasa Riwayat.',
                    'trigger' => 'open_persetujuan_drawer',
                    'url' => route('panel.persetujuan'),
                    'selector' => '[data-drawer-tab="evidences"], #ulin-inspection-drawer, [data-ticket-row]',
                    'hint' => 'Laci inspeksi telah dibuka! Coba klik tab Bukti & Lampiran atau Linimasa Riwayat di atas panel kanan.',
                ],
                [
                    'title' => 'Tetapkan Keputusan Persetujuan & Penugasan Petugas (Siap Dikerjakan)',
                    'detail' => 'Isi catatan pada kotak tindakan (wajib untuk Revisi, Tolak, Sanggah, & Eskalasi Darurat) lalu klik Setujui / Revisi / Tolak. Untuk permohonan Siap Dikerjakan, Kepala Unit menugaskan Petugas Lapangan di bawah tabel antrean.',
                    'trigger' => 'open_persetujuan_drawer',
                    'url' => route('panel.persetujuan'),
                    'selector' => '#drawer-actions-box, form[action*="persetujuan/assign"], [data-ticket-row]',
                    'hint' => 'Contoh catatan keputusan sudah diisikan di laci inspeksi.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#drawer-action-note', 'val' => 'Disetujui sesuai prioritas keselamatan warga Kota Samarinda (Contoh Praktek).', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
            ];
            if ($canOpenModule('tindak_lanjut')) {
                $pimpinanSteps[] = [
                    'title' => 'Awasi Papan Kanban Tindak Lanjut & Audit Insiden Baru Pemohon',
                    'detail' => 'Pimpinan berhak membuka Operasional -> Tindak Lanjut untuk memantau papan kerja petugas serta tab Audit Insiden Baru Pemohon.',
                    'trigger' => 'navigate',
                    'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                    'selector' => '#progress-ticket-code, main',
                    'hint' => 'Anda diarahkan ke ruang kerja Tindak Lanjut untuk pengawasan pelaksanaan unit.',
                ];
            }
            $guideSections[] = [
                'id' => 'pimpinan',
                'badge' => 'Operasional · Persetujuan & Penugasan',
                'title' => 'Filter Antrean, Laci Inspeksi 3 Tab, Keputusan & Penugasan',
                'role' => $canonicalRole === 'approver_l1' ? 'Kepala Unit (Tahap 1)' : 'Pimpinan (Tahap 2)',
                'icon' => 'fa-solid fa-check-double',
                'summary' => 'Pelajari seluruh fitur Persetujuan hingga bagian terkecilnya: 6 chip filter, Laci Inspeksi 3 tab (Ringkasan, Bukti, Linimasa), keputusan wajib catatan, penugasan Petugas, & eskalasi darurat.',
                'target_label' => 'Buka Antrean Persetujuan',
                'target_url' => route('panel.persetujuan'),
                'open_laporkan' => false,
                'steps' => $pimpinanSteps,
                'sim' => [
                    'question' => 'Simulasi Praktik: Sebelum menolak atau meminta revisi pada Laci Inspeksi Persetujuan, hal apa yang wajib diisi oleh Pimpinan/Kepala Unit?',
                    'options' => [
                        ['label' => 'Catatan atau alasan keputusan agar pemohon memahami hal yang perlu diperbaiki.', 'correct' => true],
                        ['label' => 'Dapat langsung menolak tanpa mengisi alasan apa pun.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Benar! Sistem mewajibkan catatan alasan pada aksi Tolak, Revisi, dan Sanggah demi transparansi.',
                    'feedback_err' => 'Kurang tepat. Penolakan dan permintaan revisi wajib disertai catatan alasan.',
                ],
                'tips' => 'Untuk urgensi Rendah pada kategori Dispensasi, persetujuan otomatis melompati Tahap 2 menuju penugasan unit setelah disetujui Kepala Unit.',
            ];
        }
        if ($canOpenModule('peta')) {
            $guideSections[] = $sectionPeta;
        }
        $layananPimpinanSteps = [];
        if ($canOpenModule('pengajuan')) {
            $layananPimpinanSteps[] = $stepPengajuanIncident;
            $layananPimpinanSteps[] = $stepPengajuanForm;
        }
        $layananPimpinanSteps = array_merge($layananPimpinanSteps, $stepsPelacakanFull);
        $guideSections[] = [
            'id' => 'layanan_pimpinan',
            'badge' => 'Layanan · Pengajuan & Pelacakan',
            'title' => 'Pengajuan Lintas Unit & Pelacakan 7 Tahap Lengkap',
            'role' => $canonicalRole === 'approver_l1' ? 'Kepala Unit (Tahap 1)' : 'Pimpinan (Tahap 2)',
            'icon' => 'fa-solid fa-layer-group',
            'summary' => 'Gunakan modul Layanan sesuai hak peran Anda: Pengajuan darurat lintas unit, Pelacakan 7 tahap, 5 tab detail, pratinjau dokumen, komunikasi komentar, & edit metadata Pimpinan.',
            'target_label' => 'Buka Pelacakan',
            'target_url' => route('panel.pelacakan'),
            'open_laporkan' => false,
            'steps' => $layananPimpinanSteps,
            'sim' => [
                'question' => 'Simulasi Praktik: Bagaimana cara meninjau kembali dokumen lampiran & bukti realisasi dari satu tiket di halaman Pelacakan?',
                'options' => [
                    ['label' => 'Buka detail tiket lalu pilih tab "Bukti & Lampiran" dan tekan tombol Lihat Dokumen.', 'correct' => true],
                    ['label' => 'Ubah password seluruh pemohon di Manajemen User.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Tab Bukti & Lampiran menyediakan pratinjau lengkap gambar dan PDF.',
                'feedback_err' => 'Kurang tepat. Buka detail tiket -> tab Bukti & Lampiran.',
            ],
            'tips' => 'Pada Pelacakan Permohonan, Pimpinan dapat mengedit judul/lokasi tiket strategis melalui laci edit kanan.',
        ];
        $pemantauanPimpinanSteps = [];
        if ($canOpenModule('laporan')) {
            $pemantauanPimpinanSteps = array_merge($pemantauanPimpinanSteps, $stepsLaporanExport);
        }
        if ($canOpenModule('audit')) {
            $pemantauanPimpinanSteps = array_merge($pemantauanPimpinanSteps, $stepsAuditFull);
        }
        if ($pemantauanPimpinanSteps !== []) {
            $guideSections[] = [
                'id' => 'pemantauan_laporan',
                'badge' => 'Pemantauan · Laporan CSV & Audit',
                'title' => 'Laporan Periode, Ekspor CSV & Audit Trail Detail',
                'role' => $canonicalRole === 'approver_l1' ? 'Kepala Unit (Tahap 1)' : 'Pimpinan (Tahap 2)',
                'icon' => 'fa-solid fa-chart-column',
                'summary' => 'Saring Laporan kinerja unit & ketepatan batas waktu berdasarkan tanggal/status, ekspor CSV resmi, serta periksa Audit Trail beserta laci slide transisi statusnya.',
                'target_label' => 'Buka Laporan',
                'target_url' => $canOpenModule('laporan') ? route('panel.laporan') : route('panel.audit-trail'),
                'open_laporkan' => false,
                'steps' => $pemantauanPimpinanSteps,
                'sim' => [
                    'question' => 'Simulasi Praktik: Fitur apa yang digunakan untuk mengunduh rekapitulasi tiket sesuai periode tanggal tertentu dalam format spreadsheet?',
                    'options' => [
                        ['label' => 'Menu Pemantauan -> Laporan -> filter tanggal lalu klik Ekspor CSV.', 'correct' => true],
                        ['label' => 'Klik tombol Laporkan di halaman login.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Benar! Halaman Laporan mendukung penyaringan rentang tanggal dan ekspor file CSV.',
                    'feedback_err' => 'Kurang tepat. Buka menu Pemantauan -> Laporan lalu tekan Ekspor CSV.',
                ],
                'tips' => 'Filter "Keputusan & Bukti" pada Audit Trail memudahkan pemeriksaan khusus keputusan persetujuan dan bukti lapangan.',
            ];
        }
        $guideSections[] = [
            'id' => 'pemantauan_notif',
            'badge' => 'Pemantauan · Notifikasi, Dashboard & Profil',
            'title' => 'Notifikasi Masuk, Dashboard Eksekutif & Profil',
            'role' => $canonicalRole === 'approver_l1' ? 'Kepala Unit (Tahap 1)' : 'Pimpinan (Tahap 2)',
            'icon' => 'fa-solid fa-bell',
            'summary' => 'Kelola Notifikasi keputusan & eskalasi (filter, Buka Objek, Tandai Semua Dibaca), pantau Dashboard eksekutif & export CSV, atur Profil, dan gunakan kontrol Header.',
            'target_label' => 'Buka Notifikasi',
            'target_url' => route('panel.notifikasi.riwayat'),
            'open_laporkan' => false,
            'steps' => $stepsNotifDashboardProfil,
            'sim' => [
                'question' => 'Simulasi Praktik: Bagaimana cara menandai seluruh notifikasi yang sudah dibaca dalam satu klik?',
                'options' => [
                    ['label' => 'Klik tombol "Tandai Semua Dibaca" di kanan atas halaman Pemantauan -> Notifikasi.', 'correct' => true],
                    ['label' => 'Hapus data unit kerja di Pengaturan Sistem.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Satu klik "Tandai Semua Dibaca" mereset seluruh notifikasi belum terbaca akun Anda.',
                'feedback_err' => 'Kurang tepat. Gunakan tombol Tandai Semua Dibaca pada halaman Notifikasi.',
            ],
            'tips' => 'Dari Dashboard, klik baris antrean prioritas mana saja untuk membuka laci inspeksi cepat tanpa berpindah halaman.',
        ];
        $guideSections[] = $sectionAsisten;
    } elseif ($canonicalRole === 'executor') {
        if ($canOpenModule('tindak_lanjut')) {
            $guideSections[] = [
                'id' => 'petugas',
                'badge' => 'Operasional · Kanban, Progres & Alih Unit',
                'title' => 'Papan Kanban Tugas, Progres/Kendala & Pengalihan Unit',
                'role' => 'Petugas Lapangan',
                'icon' => 'fa-solid fa-helmet-safety',
                'summary' => 'Pelajari detail ruang kerja Tindak Lanjut bagian eksekusi tugas: klaim tugas Kanban (Ambil & Mulai), form Pembaruan Progres vs Kendala, dan form Ajukan Pengalihan Unit ke Posko.',
                'target_label' => 'Buka Papan Tugas',
                'target_url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                'open_laporkan' => false,
                'steps' => [
                    [
                        'title' => 'Klaim & Mulai Tugas pada Papan Kanban 5 Kolom',
                        'detail' => 'Di Operasional -> Tindak Lanjut -> Papan Tugas Lapangan, lihat tiket pada kolom Siap Dikerjakan lalu klik Ambil & Mulai agar berpindah status menjadi Sedang Dikerjakan.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                        'selector' => 'button[onclick*="claimKanbanTicket"], #progress-ticket-code',
                        'hint' => 'Klik tombol Ambil & Mulai pada kartu tugas di kolom Siap Dikerjakan.',
                    ],
                    [
                        'title' => 'Catat Pembaruan Progres atau Laporkan Kendala Lapangan',
                        'detail' => 'Di panel Pembaruan Progres & Kendala, pilih Jenis Catatan (Pembaruan Progres atau Laporkan Kendala/Hambatan), tuliskan situasi terbaru di lapangan, lalu klik Simpan Pembaruan.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                        'selector' => '#progress-ticket-code, form[action*="tindak-lanjut/progress"]',
                        'hint' => 'Contoh catatan progres tim lapangan sudah diisikan otomatis pada kolom catatan.',
                        'sample' => [
                            'fields' => [
                                ['sel' => 'form[action*="tindak-lanjut/progress"] textarea[name="note"]', 'val' => 'Tim lapangan tiba di lokasi Samarinda, pemasangan pompa dan pengamanan perimeter berjalan lancar (Contoh Praktek).', 'onlyIfEmpty' => true],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Ajukan Pengalihan Unit Jika Butuh Bidang Kerja Lain',
                        'detail' => 'Pada form Minta Pengalihan Unit tepat di bawah form progres, pilih Unit Kerja Tujuan dan isi alasan wajib pengalihan, lalu kirim agar Operator Posko mengalihkan tiket.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                        'selector' => 'form[action*="tindak-lanjut/reassign"], #reassign-ticket-code',
                        'hint' => 'Contoh alasan pengalihan unit sudah disiapkan pada form Minta Pengalihan Unit.',
                        'sample' => [
                            'fields' => [
                                ['sel' => 'form[action*="tindak-lanjut/reassign"] input[name="reason"]', 'val' => 'Membutuhkan bantuan peralatan listrik dari Unit Sarana & Prasarana (Contoh Praktek).', 'onlyIfEmpty' => true],
                            ],
                        ],
                    ],
                ],
                'sim' => [
                    'question' => 'Simulasi Praktik: Jika di lokasi ternyata dibutuhkan tim kelistrikan dari unit lain di luar bidang Anda, langkah apa yang tepat di Tindak Lanjut?',
                    'options' => [
                        ['label' => 'Gunakan form "Minta Pengalihan Unit" dan isi alasan agar Posko meneruskan ke unit yang tepat.', 'correct' => true],
                        ['label' => 'Tutup tiket tanpa laporan kendala atau bukti.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Benar! Form Minta Pengalihan Unit meneruskan permintaan secara resmi ke Operator Posko.',
                    'feedback_err' => 'Kurang tepat. Gunakan form Minta Pengalihan Unit pada panel kiri bawah Tindak Lanjut.',
                ],
                'tips' => 'Klik Unggah Hasil pada kartu Kanban untuk langsung mengisi Kode Tiket ke panel Progres maupun panel Bukti Penyelesaian di bawahnya.',
            ];
            $guideSections[] = [
                'id' => 'petugas_bukti_audit',
                'badge' => 'Operasional · Bukti Realisasi & Audit',
                'title' => 'Unggah Bukti Wajib (Proof Gate) & Audit Insiden Baru Pemohon',
                'role' => 'Petugas Lapangan',
                'icon' => 'fa-solid fa-shield-check',
                'summary' => 'Pelajari aturan ketat unggah bukti realisasi lapangan (multi-file maks. 5 foto/PDF, Pratinjau Dokumen, waktu realisasi) serta penggunaan tab Audit Insiden Baru Pemohon.',
                'target_label' => 'Buka Bukti & Audit',
                'target_url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                'open_laporkan' => false,
                'steps' => [
                    [
                        'title' => 'Unggah Bukti Multi-File (Maks. 5 Foto/PDF) & Pratinjau Dokumen',
                        'detail' => 'Pada Panel Unggah Bukti Penyelesaian, unggah foto JPG/PNG/WEBP atau PDF hasil pekerjaan nyata lalu cek Pratinjau Dokumen. Sistem menolak file di luar format atau ukuran > 5MB.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                        'selector' => '#proof-dropzone, #proof-gate-section',
                        'hint' => 'Contoh foto bukti realisasi lapangan ("contoh-bukti-realisasi-samarinda.png") telah dilampirkan siap pratinjau.',
                        'sample' => [
                            'fields' => [
                                ['sel' => '#proof-notes-input', 'val' => 'Penanganan selesai, genangan air surut dan fasilitas kembali berfungsi normal (Contoh Praktek).', 'onlyIfEmpty' => true],
                            ],
                            'sampleFile' => [
                                'sel' => '#proof-file-input',
                                'filename' => 'contoh-bukti-realisasi-samarinda.png',
                                'caption' => 'Contoh Bukti Realisasi Lapangan · Samarinda',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Isi Waktu Realisasi & Catatan Lapangan (Wajib Proof Guardrail)',
                        'detail' => 'Lengkapi Waktu Pelaksanaan Realisasi dan Catatan Realisasi Lapangan sehingga tombol Kirim Bukti & Ajukan Konfirmasi Pemohon aktif (tanpa file & catatan tombol terkunci).',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                        'selector' => '#proof-notes-input, #proof-submit-btn',
                        'hint' => 'Contoh catatan realisasi sudah diisikan untuk mengaktifkan tombol kirim bukti penyelesaian.',
                        'sample' => [
                            'fields' => [
                                ['sel' => '#proof-notes-input', 'val' => 'Penanganan selesai, genangan air surut dan fasilitas kembali berfungsi normal (Contoh Praktek).', 'onlyIfEmpty' => true],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Tinjau Tab "Audit Insiden Baru Pemohon" (Bukti & Peta)',
                        'detail' => 'Buka tab Audit Insiden Baru Pemohon, cari kode laporan, buka detail slide audit untuk memeriksa lampiran file bukti serta lokasi peta Samarinda, lalu tetapkan hasil audit.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'audit_insiden']),
                        'selector' => '[data-tindak-audit-open], [data-ulin-list="tindak-audit-reports"]',
                        'hint' => 'Klik tombol detail pada laporan kejadian pemohon untuk memeriksa bukti foto dan lokasi petanya.',
                    ],
                ],
                'sim' => [
                    'question' => 'Simulasi Praktik: Apakah Petugas Lapangan dapat menyelesaikan tiket ke tahap konfirmasi pemohon tanpa mengunggah file foto/PDF bukti realisasi?',
                    'options' => [
                        ['label' => 'Tidak bisa; sistem mewajibkan minimal 1 file bukti penyelesaian dan catatan lapangan.', 'correct' => true],
                        ['label' => 'Bisa langsung selesai tanpa lampiran bukti.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Tepat! Proof Guardrail ULin memastikan setiap penyelesaian memiliki bukti dokumentasi nyata.',
                    'feedback_err' => 'Kurang tepat. Tanpa file bukti realisasi dan catatan, tombol kirim bukti tetap terkunci.',
                ],
                'tips' => 'Pada tab Audit Insiden Baru Pemohon, Petugas juga membantu memverifikasi laporan kejadian baru agar pemohon lain bisa memakainya sebagai referensi bantuan.',
            ];
        }
        if ($canOpenModule('peta')) {
            $guideSections[] = $sectionPeta;
        }
        $layananPetugasSteps = [];
        if ($canOpenModule('pengajuan')) {
            $layananPetugasSteps[] = $stepPengajuanIncident;
            $layananPetugasSteps[] = $stepPengajuanMap;
        }
        if ($canOpenModule('pelacakan')) {
            $layananPetugasSteps = array_merge($layananPetugasSteps, $stepsPelacakanFull);
        }
        $guideSections[] = [
            'id' => 'layanan_petugas',
            'badge' => 'Layanan · Pengajuan & Pelacakan',
            'title' => 'Pengajuan Lapangan, Detail 5 Tab & Komunikasi Tiket',
            'role' => 'Petugas Lapangan',
            'icon' => 'fa-solid fa-magnifying-glass-chart',
            'summary' => 'Ajukan kebutuhan logistik/kejadian langsung dari lapangan (Pengajuan), cari tiket unit di Pelacakan, periksa tab Bukti & Lampiran, serta balas pesan Pemohon.',
            'target_label' => 'Buka Pelacakan',
            'target_url' => route('panel.pelacakan'),
            'open_laporkan' => false,
            'steps' => $layananPetugasSteps,
            'sim' => [
                'question' => 'Simulasi Praktik: Saat bertugas di lapangan menemukan kebutuhan logistik tambahan atau kejadian baru, menu apa yang bisa dipakai Petugas?',
                'options' => [
                    ['label' => 'Menu Layanan -> Pengajuan untuk mengajukan kebutuhan layanan atau melaporkan kejadian baru.', 'correct' => true],
                    ['label' => 'Menu Manajemen Akses Admin.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Petugas Lapangan memiliki akses ke menu Pengajuan bila perlu melaporkan kejadian atau kebutuhan dari lapangan.',
                'feedback_err' => 'Kurang tepat. Gunakan menu Layanan -> Pengajuan.',
            ],
            'tips' => 'Gunakan tab Komunikasi pada detail tiket Pelacakan untuk berkoordinasi langsung dengan Pemohon di lokasi.',
        ];
        if ($canOpenModule('audit')) {
            $guideSections[] = $sectionAuditTrail;
        }
        $guideSections[] = [
            'id' => 'pemantauan_notif',
            'badge' => 'Pemantauan · Notifikasi, Dashboard & Profil',
            'title' => 'Notifikasi Penugasan, Dashboard Unit & Profil',
            'role' => 'Petugas Lapangan',
            'icon' => 'fa-solid fa-bell',
            'summary' => 'Pantau seluruh notifikasi penugasan baru atau sanggah revisi di Notifikasi, tinjau ringkasan tugas & ekspor CSV di Dashboard, serta kelola Profil & Tema Header.',
            'target_label' => 'Buka Notifikasi',
            'target_url' => route('panel.notifikasi.riwayat'),
            'open_laporkan' => false,
            'steps' => $stepsNotifDashboardProfil,
            'sim' => [
                'question' => 'Simulasi Praktik: Pemberitahuan penugasan baru atau permintaan perbaikan (Reopen) dari Pemohon muncul di halaman mana?',
                'options' => [
                    ['label' => 'Di ikon lonceng header dan halaman Pemantauan -> Notifikasi.', 'correct' => true],
                    ['label' => 'Di halaman lupa kata sandi.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Seluruh notifikasi penugasan dan revisi tercatat pada halaman Notifikasi.',
                'feedback_err' => 'Kurang tepat. Cek ikon lonceng atau menu Pemantauan -> Notifikasi.',
            ],
            'tips' => 'Cek Notifikasi secara berkala agar tiket perbaikan/reopen dapat segera ditindaklanjuti sebelum melewati batas waktu.',
        ];
        $guideSections[] = $sectionAsisten;
    } elseif ($canonicalRole === 'super_admin') {
        $guideSections[] = [
            'id' => 'admin',
            'module' => 'pengaturan',
            'badge' => 'Administrasi · Pengaturan (5 Tab)',
            'title' => 'Pengaturan AI Sari, Unit, Kategori, Batas Waktu & Suara TTS',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-sliders',
            'summary' => 'Pelajari seluruh 5 tab di Pengaturan Sistem hingga bagian terkecil: AI Sari & Pertimbangan (+ Tolak Semua), Unit Organisasi & Kategori Layanan (tambah/ubah lewat panel kanan, hapus modal tengah, paginasi), Kebijakan Operasional & Penjadwal, serta Tampilan & Suara TTS.',
            'target_label' => 'Buka Pengaturan Sistem',
            'target_url' => route('panel.pengaturan', ['tab' => 'pertimbangan']),
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Tab "AI Sari & Pertimbangan" (+ Tolak Semua Perlu Pertimbangan)',
                    'detail' => 'Atur kebijakan default pemeriksaan dokumen ("Perlu Dipertimbangkan" vs "Lolos Jika Tanpa Masalah"), pantau daftar tiket/laporan bertanda Perlu Dipertimbangkan, lalu gunakan tombol Tolak Semua yang Perlu Pertimbangan bila perlu penolakan massal.',
                    'trigger' => 'navigate',
                    'url' => route('panel.pengaturan', ['tab' => 'pertimbangan']),
                    'selector' => '#ai_review_default_status, #pengaturan-reject-all-consideration-btn',
                    'hint' => 'Anda berada di tab AI Sari & Pertimbangan. Coba tinjau kebijakan default dan daftar antrean tertahan.',
                ],
                [
                    'title' => 'Tab "Unit Organisasi" (Tambah/Edit Slide, Hapus Modal Tengah, Search & Paginasi)',
                    'detail' => 'Kelola unit kerja pelaksana ULin lengkap dengan kolom pencarian, tombol Tambah Unit / Edit melalui slide kanan, konfirmasi Hapus melalui modal tengah, serta paginasi > 4 item.',
                    'trigger' => 'navigate',
                    'url' => route('panel.pengaturan', ['tab' => 'unit']),
                    'selector' => '[data-ulin-search="pengaturan-units"], [data-pengaturan-unit-create], #pengaturan-section-tabs',
                    'hint' => 'Anda diarahkan ke tab Unit Organisasi. Contoh pencarian atau tombol Tambah Unit siap dicoba.',
                ],
                [
                    'title' => 'Tab "Kategori Layanan" (Hubungkan Kategori ke Unit Pelaksana Default)',
                    'detail' => 'Kelola jenis kategori layanan (mis. Sarana & Prasarana, Logistik, Dispensasi) beserta Unit Default tujuannya dengan pencarian, slide CRUD kanan, konfirmasi hapus tengah, & paginasi.',
                    'trigger' => 'navigate',
                    'url' => route('panel.pengaturan', ['tab' => 'kategori']),
                    'selector' => '[data-ulin-search="pengaturan-categories"], #pengaturan-section-tabs',
                    'hint' => 'Anda diarahkan ke tab Kategori Layanan untuk mengatur pemetaan kategori ke unit pelaksana.',
                ],
                [
                    'title' => 'Tab "Kebijakan & Penjadwal" (Zona Waktu & Penutupan Otomatis)',
                    'detail' => 'Atur zona waktu layanan instansi serta kebijakan penjadwal otomatis pengingat konfirmasi dan penutupan permohonan yang menunggu konfirmasi.',
                    'trigger' => 'navigate',
                    'url' => route('panel.pengaturan', ['tab' => 'operasional']),
                    'selector' => '#pengaturan-section-tabs, main',
                    'hint' => 'Anda diarahkan ke tab Kebijakan & Penjadwal.',
                ],
                [
                    'title' => 'Tab "Tampilan & Suara TTS" (Tema Default, Aksen & Uji Dengarkan TTS)',
                    'detail' => 'Sesuaikan tema default global, densitas tata letak, warna aksen, serta pilih pengisi suara & kecepatan TTS lalu tekan tombol Dengarkan sebelum menyimpan.',
                    'trigger' => 'navigate',
                    'url' => route('panel.pengaturan', ['tab' => 'tampilan']),
                    'selector' => '#pengaturan-section-tabs, main',
                    'hint' => 'Anda berada di tab Tampilan & Suara TTS.',
                ],
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Jika ingin menolak sekaligus semua pengajuan/laporan yang bertanda "Perlu Dipertimbangkan" oleh AI Sari, tab mana yang digunakan Admin?',
                'options' => [
                    ['label' => 'Pengaturan Sistem -> tab AI Sari & Pertimbangan -> tombol "Tolak Semua yang Perlu Pertimbangan".', 'correct' => true],
                    ['label' => 'Hapus akun Pemohon secara manual di Manajemen User.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Admin cukup memakai aksi massal pada tab AI Sari & Pertimbangan di Pengaturan Sistem.',
                'feedback_err' => 'Kurang tepat. Buka Pengaturan Sistem -> tab AI Sari & Pertimbangan.',
            ],
            'tips' => 'Pada seluruh dialog CRUD Admin, form Tambah/Edit muncul sebagai modal slide di sebelah kanan sedangkan konfirmasi Hapus muncul sebagai modal dialog di tengah.',
        ];
        $guideSections[] = [
            'id' => 'admin_users',
            'module' => 'users',
            'badge' => 'Administrasi · User & Hak Akses',
            'title' => 'Manajemen User CRUD & Matriks Hak Akses (RBAC)',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-users-gear',
            'summary' => 'Kelola akun pengguna sistem (pencarian, paginasi, Tambah/Edit slide kanan, Nonaktifkan/Aktifkan kembali, Reset Simulasi) serta atur Matriks Hak Akses Modul per Role.',
            'target_label' => 'Buka Manajemen User',
            'target_url' => route('panel.users'),
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Cari User, Paginasi & Tambah User Baru (Slide Kanan)',
                    'detail' => 'Buka Administrasi -> Manajemen User. Ketik nama/email di pencarian (paginasi otomatis > 4 akun), atau klik Tambah User Baru untuk membuka drawer form pembuatan akun di sisi kanan.',
                    'trigger' => 'navigate',
                    'url' => route('panel.users'),
                    'selector' => '#open-create-user-drawer, #user-search-input',
                    'hint' => 'Contoh kata kunci "Dina" terisi di pencarian user. Klik Tambah User Baru untuk membuka drawer slide kanan.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#user-search-input', 'val' => 'Dina', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Edit Role/Unit User, Nonaktifkan/Aktifkan & Reset Data Simulasi',
                    'detail' => 'Pada daftar user, gunakan tombol Edit Data untuk mengubah peran/unit di slide kanan, Nonaktifkan/Aktifkan kembali akun, atau Reset Akun Bawaan bila diperlukan saat simulasi.',
                    'trigger' => 'navigate',
                    'url' => route('panel.users'),
                    'selector' => '#user-list-container, main',
                    'hint' => 'Gunakan tombol aksi Edit atau Nonaktifkan di kanan masing-masing kartu pengguna.',
                ],
                [
                    'title' => 'Atur Matriks Hak Akses Modul per Role & Reset Matriks',
                    'detail' => 'Buka Administrasi -> Manajemen Akses. Centang/hapus centang izin akses modul per role (Pemohon, Operator Posko, Kepala Unit, Pimpinan, Petugas Lapangan), lalu Simpan atau Reset Matriks.',
                    'trigger' => 'navigate',
                    'url' => route('panel.manajemen-akses'),
                    'selector' => 'form button[type="submit"], main',
                    'hint' => 'Anda diarahkan ke halaman Manajemen Akses RBAC. Centang modul yang diizinkan lalu tekan Simpan.',
                ],
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Jika akun staf lapangan sementara dinonaktifkan lewat Manajemen User, apa dampaknya?',
                'options' => [
                    ['label' => 'Akun tersebut tidak dapat login kembali dan sesi aktifnya dihentikan sampai diaktifkan ulang.', 'correct' => true],
                    ['label' => 'Seluruh pengguna lain ikut ter-logout.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Menonaktifkan user langsung memblokir akses login akun tersebut dan dapat dipulihkan kapan saja dengan tombol Aktifkan.',
                'feedback_err' => 'Kurang tepat. Menonaktifkan hanya menghentikan akses akun bersangkutan.',
            ],
            'tips' => 'Perubahan di Manajemen Akses langsung memperbarui menu sidebar maupun daftar panduan tiap peran secara otomatis.',
        ];
        $guideSections[] = [
            'id' => 'pemantauan_admin',
            'badge' => 'Pemantauan · Siaran, Laporan & Audit',
            'title' => 'Notifikasi Per Role, Buat Siaran, Laporan CSV, Audit & Profil',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-bell',
            'summary' => 'Kelola Notifikasi Admin dengan pembagian filter per role, Buat Siaran/Edit Slide Kanan & Hapus Modal Tengah, rekap Laporan CSV, Laci Detail Audit Trail, serta Profil.',
            'target_label' => 'Buka Notifikasi Admin',
            'target_url' => route('panel.notifikasi.riwayat'),
            'open_laporkan' => false,
            'steps' => array_merge(
                [
                    [
                        'title' => 'Filter Notifikasi per Role & Buat Siaran (Slide Kanan)',
                        'detail' => 'Buka Pemantauan -> Notifikasi. Admin memiliki filter role penerima serta tombol Buat Notifikasi yang membuka drawer slide kanan lengkap dengan pilihan role target.',
                        'trigger' => 'navigate',
                        'url' => route('panel.notifikasi.riwayat'),
                        'selector' => '#open-create-notif-drawer, [data-ulin-search="admin-notif-list"]',
                        'hint' => 'Klik Buat Notifikasi untuk membuka panel slide kanan pengiriman pengumuman multi-role.',
                    ],
                    [
                        'title' => 'Edit/Hapus Siaran Notifikasi & Tandai Semua Dibaca',
                        'detail' => 'Admin dapat mengedit judul/isi siaran di drawer kanan, menghapus siaran lewat modal konfirmasi tengah, maupun memakai tombol Tandai Semua Dibaca.',
                        'trigger' => 'navigate',
                        'url' => route('panel.notifikasi.riwayat'),
                        'selector' => 'form[action*="read-all"], [data-ulin-search="admin-notif-list"]',
                        'hint' => 'Kelola siaran notifikasi atau klik Tandai Semua Dibaca pada bagian atas halaman.',
                    ],
                ],
                $stepsLaporanExport,
                $stepsAuditFull,
                [$stepsNotifDashboardProfil[3]]
            ),
            'sim' => [
                'question' => 'Simulasi Praktik: Bagaimana cara Admin mengirim pengumuman darurat hanya kepada Operator Posko & Kepala Unit tanpa membuka halaman terpisah?',
                'options' => [
                    ['label' => 'Klik tombol "Buat Notifikasi" di halaman Notifikasi untuk membuka drawer slide kanan dan centang role target.', 'correct' => true],
                    ['label' => 'Kirim melalui form edit profil pengguna.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Halaman Notifikasi terintegrasi dengan modal slide kanan Buat Notifikasi multi-role.',
                'feedback_err' => 'Kurang tepat. Gunakan tombol Buat Notifikasi di halaman Notifikasi.',
            ],
            'tips' => 'Log Audit Trail Admin juga mencatat aksi perubahan kebijakan AI Sari, reset user simulasi, maupun penyiaran insiden.',
        ];
        $guideSections[] = [
            'id' => 'operasional_admin',
            'badge' => 'Operasional Lintas Tahap',
            'title' => 'Supervisi Verifikasi, Persetujuan, Tindak Lanjut & Peta',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-sitemap',
            'summary' => 'Supervisi menyeluruh pada semua ruang kerja Operasional: Verifikasi Laporan & Triase, Persetujuan & Laci Inspeksi, Tindak Lanjut Kanban & Audit Insiden Baru, serta Peta Respons.',
            'target_label' => 'Buka Verifikasi & Triase',
            'target_url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
            'open_laporkan' => false,
            'steps' => array_merge(
                [
                    [
                        'title' => 'Supervisi Verifikasi Laporan & Tab Triase Posko',
                        'detail' => 'Buka Operasional -> Verifikasi & Triase untuk memeriksa antrean laporan warga masuk, pencegahan duplikasi insiden, dan tab Triase Tiket ke unit.',
                        'trigger' => 'navigate',
                        'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                        'selector' => '[data-ulin-list="verif-reports"], main',
                        'hint' => 'Anda diarahkan ke Verifikasi & Triase Posko.',
                    ],
                    [
                        'title' => 'Supervisi Antrean Persetujuan, 6 Chip Filter & Laci Inspeksi',
                        'detail' => 'Buka Operasional -> Persetujuan untuk meninjau tiket kritikal, membuka laci inspeksi kanan 3 tab, dan mengawasi tiket yang mengalami eskalasi darurat.',
                        'trigger' => 'open_persetujuan_drawer',
                        'url' => route('panel.persetujuan'),
                        'selector' => '#drawer-actions-box, #ulin-inspection-drawer, [data-ticket-row]',
                        'hint' => 'Laci inspeksi terbuka agar Anda dapat memantau dokumen dan linimasa tiket.',
                    ],
                    [
                        'title' => 'Supervisi Papan Kanban Tindak Lanjut & Audit Insiden Baru',
                        'detail' => 'Buka Operasional -> Tindak Lanjut untuk mengecek progres petugas, lampiran bukti Proof Gate, dan tab Audit Insiden Baru Pemohon.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                        'selector' => '#progress-ticket-code, #proof-gate-section, main',
                        'hint' => 'Anda berada di ruang kerja Tindak Lanjut.',
                    ],
                ],
                $stepsPeta
            ),
            'sim' => [
                'question' => 'Simulasi Praktik: Jika ada permohonan darurat berprioritas tinggi yang belum diputuskan dan naik ke eskalasi darurat agar segera ditangani Pimpinan, modul mana yang diperiksa Admin?',
                'options' => [
                    ['label' => 'Operasional -> Persetujuan (filter Eskalasi Darurat) dan Peta Respons.', 'correct' => true],
                    ['label' => 'Halaman Login publik.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Filter Eskalasi Darurat di Persetujuan dan penanda bergetar cepat di Peta Respons langsung menampilkan prioritas kritis.',
                'feedback_err' => 'Kurang tepat. Pantau melalui menu Persetujuan dan Peta Respons.',
            ],
            'tips' => 'Admin dapat memanfaatkan tombol Layar Penuh di Peta Respons saat rapat komando situasi genting di Kota Samarinda.',
        ];
        $guideSections[] = [
            'id' => 'layanan_admin',
            'badge' => 'Ringkasan & Layanan',
            'title' => 'Dashboard Eksekutif, Pengajuan Lengkap & Pelacakan 5 Tab',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-house',
            'summary' => 'Akses seluruh fitur Ringkasan & Layanan: Dashboard komando + export CSV, modul Pengajuan lengkap (Mode A/B, peta, lampiran, revisi, riwayat laporan), dan Pelacakan 7 tahap + edit/hapus pengawasan.',
            'target_label' => 'Buka Dashboard',
            'target_url' => route('panel.dashboard'),
            'open_laporkan' => false,
            'steps' => array_merge(
                [$stepsNotifDashboardProfil[2], $stepPengajuanIncident, $stepPengajuanForm, $stepPengajuanPreview],
                $stepsPelacakanFull
            ),
            'sim' => [
                'question' => 'Simulasi Praktik: Di mana ringkasan KPI eksekutif beserta tombol ekspor cepat CSV utama sistem ULin berada?',
                'options' => [
                    ['label' => 'Di menu Ringkasan -> Dashboard.', 'correct' => true],
                    ['label' => 'Di halaman Ganti Kata Sandi.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Dashboard menampilkan KPI komando, daftar antrean prioritas, insiden aktif, dan ekspor CSV.',
                'feedback_err' => 'Kurang tepat. Buka menu Ringkasan -> Dashboard.',
            ],
            'tips' => 'Dari Dashboard maupun Pelacakan, Admin dapat mengklik tiket untuk meninjau, mengedit metadata, atau mengaudit riwayat secara lengkap.',
        ];
        $guideSections[] = $sectionAsisten;
    } else {
        $guideSections = [$sectionAsisten];
    }

    $activeRoleDisplay = (string) ($activeUser['role'] ?? 'Masyarakat / Tamu');
    $activeUserName = (string) ($activeUser['name'] ?? 'Pengunjung');

    $allRoleTourSteps = [];
    if ($isAuth) {
        $allRoleTourSteps[] = [
            'key' => '__welcome__:' . ($activeRoleKey ?: 'user'),
            'badge' => 'Panduan Otomatis · Peran ' . $activeRoleDisplay,
            'title' => "Selamat Datang, {$activeUserName} ({$activeRoleDisplay})",
            'hint' => "Panduan interaktif ini memandu & mempraktekkan seluruh fitur yang sesuai untuk peran {$activeRoleDisplay} secara bertahap. Klik 'Selesai & Lanjut →' untuk mulai mempraktekkan setiap modul, atau klik 'Lewati' untuk mematikannya.",
            'trigger' => 'stay',
            'detailTab' => null,
            'url' => null,
            'selector' => '#main-content header, #ulin-page-ready h1, #mobile-sidebar-toggle, #sidebar-profile-toggle, #main-content',
            'sample' => null,
        ];
    }
    foreach ($guideSections as $sec) {
        foreach (array_values($sec['steps']) as $sIdx => $st) {
            $allRoleTourSteps[] = [
                'key' => "{$sec['id']}:{$sIdx}",
                'badge' => $sec['badge'].' · Langkah '.($sIdx + 1).'/'.count($sec['steps']),
                'title' => $st['title'],
                'hint' => $st['hint'],
                'trigger' => $st['trigger'],
                'detailTab' => $st['detailTab'] ?? null,
                'url' => $st['url'],
                'selector' => $st['selector'],
                'sample' => $st['sample'] ?? null,
            ];
        }
    }
@endphp

@once
    <script id="ulin-role-full-tour-data" type="application/json">@json($allRoleTourSteps)</script>
@endonce

<div class="{{ $isCompactGuide ? 'space-y-4' : 'space-y-6' }}" data-panduan-root>
    @if (! $isCompactGuide)
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="max-w-2xl space-y-2">
                <p class="text-xs uppercase tracking-widest text-ulin-amber font-semibold">
                    <i class="fa-solid fa-book-open mr-1.5"></i>Panduan &amp; Tutorial Penggunaan Sistem
                </p>
                <h2 class="font-editorial text-3xl sm:text-4xl text-ulin-espresso">
                    Langkah demi langkah menggunakan ULin dengan benar.
                </h2>
                <p class="text-sm text-ulin-muted leading-relaxed">
                    Pilih peran atau bagian di bawah ini, lalu tekan <strong>Praktekkan</strong> di setiap langkah untuk langsung mempraktekkan pada layar asli maupun simulasi interaktif.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" data-panduan-show-all
                        class="inline-flex items-center gap-1.5 rounded-full border border-ulin-border bg-ulin-card px-4 py-2 text-xs font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                    <i class="fa-solid fa-layer-group text-ulin-amber"></i>
                    <span>Tampilkan Semua Bagian</span>
                </button>
                <button type="button" data-panduan-speak-active
                        class="inline-flex items-center gap-1.5 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover px-4 py-2 text-xs font-semibold text-[#FAF6F0] cursor-pointer">
                    <i class="fa-solid fa-volume-high"></i>
                    <span>Bacakan Bagian Ini</span>
                </button>
            </div>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-[11px] text-ulin-muted leading-snug">Pilih bagian lalu klik <strong>Praktekkan</strong> untuk langsung mencoba setiap langkah.</p>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" data-panduan-show-all
                        class="inline-flex items-center gap-1 rounded-full border border-ulin-border bg-ulin-cream px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-ulin-amber cursor-pointer">
                    <i class="fa-solid fa-layer-group text-ulin-amber text-[10px]"></i>
                    <span>Semua Bagian</span>
                </button>
                <button type="button" data-panduan-speak-active
                        class="inline-flex items-center gap-1 rounded-full bg-ulin-amber hover:bg-ulin-amber-hover px-2.5 py-1 text-[11px] font-semibold text-[#FAF6F0] cursor-pointer">
                    <i class="fa-solid fa-volume-high text-[10px]"></i>
                    <span>Suara</span>
                </button>
            </div>
        </div>
    @endif

    {{-- Live Practice Progress & Auto-Start Control Strip --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-cream/70 {{ $isCompactGuide ? 'p-3' : 'p-4' }} space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-bold text-ulin-espresso flex items-center gap-1.5">
                <i class="fa-solid fa-graduation-cap text-ulin-amber"></i>
                <span data-panduan-progress-text>Progres Praktek: 0 / {{ collect($guideSections)->sum(fn (array $s): int => count($s['steps'])) }} Langkah selesai</span>
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-panduan-start-all
                        class="inline-flex items-center gap-1 rounded-full bg-emerald-700 hover:bg-emerald-800 px-3 py-1 text-[11px] font-semibold text-white transition-colors cursor-pointer">
                    <i class="fa-solid fa-play text-[9px]"></i>
                    <span>Praktekkan Keseluruhan</span>
                </button>
                <button type="button" data-panduan-reset-progress
                        class="text-[11px] font-semibold text-ulin-muted hover:text-ulin-amber cursor-pointer">
                    <i class="fa-solid fa-rotate-left mr-1"></i>Reset Progres
                </button>
            </div>
        </div>
        <div class="h-2 rounded-full bg-ulin-sand overflow-hidden">
            <div data-panduan-progress-fill class="h-full rounded-full bg-emerald-600 transition-all duration-300" style="width: 0%"></div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1.5 border-t border-ulin-border/60 text-[11px]">
            <div class="min-w-0">
                <p class="font-semibold text-ulin-espresso">Praktek Otomatis Saat Membuka Sistem</p>
                <p class="text-[10px] text-ulin-muted">Otomatis memandu seluruh fitur sesuai akun &amp; peran ({{ $activeRoleDisplay }}) hingga Anda melewatinya atau mematikannya di sini.</p>
            </div>
            <button type="button"
                    role="switch"
                    aria-checked="true"
                    data-panduan-auto-toggle
                    class="inline-flex items-center gap-2 rounded-full border border-ulin-border bg-ulin-card px-3 py-1.5 text-[11px] font-bold text-ulin-espresso hover:border-ulin-amber transition-colors cursor-pointer shrink-0">
                <span data-panduan-auto-dot class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                <span data-panduan-auto-label>Aktif</span>
            </button>
        </div>
    </div>

    {{-- Section Selector Navigation --}}
    <div role="tablist" aria-label="Pilih bagian panduan ULin" class="flex flex-wrap items-center gap-1.5 pb-1">
        @foreach ($guideSections as $gIdx => $sec)
            <button type="button"
                    role="tab"
                    data-panduan-tab="{{ $sec['id'] }}"
                    aria-selected="{{ $gIdx === 0 ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1.5 rounded-xl {{ $isCompactGuide ? 'px-2.5 py-1.5 text-[11px]' : 'px-3.5 py-2.5 text-xs whitespace-nowrap' }} font-semibold transition cursor-pointer {{ $gIdx === 0 ? 'bg-ulin-amber text-[#FAF6F0] shadow-xs' : 'border border-ulin-border bg-ulin-card text-ulin-espresso hover:border-ulin-amber' }}">
                <i class="{{ $sec['icon'] }}"></i>
                <span>{{ $sec['badge'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Tutorial Cards per Section --}}
    <div class="{{ $isCompactGuide ? 'space-y-3' : 'space-y-5' }}">
        @foreach ($guideSections as $gIdx => $sec)
            @php
                $tourStepsPayload = collect($sec['steps'])->values()->map(fn (array $st, int $idx): array => [
                    'key' => "{$sec['id']}:{$idx}",
                    'badge' => $sec['badge'].' · Langkah '.($idx + 1).'/'.count($sec['steps']),
                    'title' => $st['title'],
                    'hint' => $st['hint'],
                    'trigger' => $st['trigger'],
                    'detailTab' => $st['detailTab'] ?? null,
                    'url' => $st['url'],
                    'selector' => $st['selector'],
                    'sample' => $st['sample'] ?? null,
                ])->all();
            @endphp
            <article data-panduan-panel="{{ $sec['id'] }}"
                     data-panduan-tour='@json($tourStepsPayload)'
                     class="{{ $gIdx === 0 ? '' : 'hidden' }} {{ $isCompactGuide ? 'rounded-2xl border border-ulin-border bg-ulin-cream/40 p-3.5 space-y-3.5' : 'rounded-3xl border border-ulin-border bg-ulin-card p-5 sm:p-8 shadow-2xs space-y-6' }}">
                <div class="flex flex-col {{ $isCompactGuide ? 'gap-2.5 pb-3' : 'md:flex-row md:items-center justify-between gap-4 pb-5' }} border-b border-ulin-border">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 rounded-full bg-ulin-amber/15 px-2.5 py-0.5 text-[10px] font-bold text-ulin-amber">
                                <i class="{{ $sec['icon'] }}"></i> {{ $sec['badge'] }}
                            </span>
                            <span class="rounded-full border border-ulin-border bg-ulin-cream px-2.5 py-0.5 text-[10px] font-semibold text-ulin-espresso">
                                Peran: {{ $sec['role'] }}
                            </span>
                        </div>
                        <h3 class="font-editorial {{ $isCompactGuide ? 'text-lg' : 'text-2xl sm:text-3xl' }} text-ulin-espresso">{{ $sec['title'] }}</h3>
                        <p class="{{ $isCompactGuide ? 'text-[11px]' : 'text-xs sm:text-sm' }} text-ulin-muted leading-relaxed max-w-3xl">{{ $sec['summary'] }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                                data-panduan-start-section="{{ $sec['id'] }}"
                                class="inline-flex items-center justify-center gap-1.5 rounded-full bg-emerald-700 hover:bg-emerald-800 {{ $isCompactGuide ? 'px-3.5 py-1.5 text-[11px]' : 'px-4 py-2.5 text-xs' }} font-semibold text-white transition-colors cursor-pointer">
                            <i class="fa-solid fa-play text-[10px]"></i>
                            <span>Mulai Praktek Bagian Ini</span>
                        </button>
                        @if (! empty($sec['open_laporkan']))
                            <button type="button" data-open-laporkan-modal
                                    class="inline-flex items-center justify-center gap-2 rounded-full border border-orange-500 bg-orange-500/10 hover:bg-orange-500 {{ $isCompactGuide ? 'px-3.5 py-1.5 text-[11px]' : 'px-5 py-2.5 text-xs' }} font-semibold text-orange-600 dark:text-orange-400 hover:text-[#FAF6F0] transition-colors cursor-pointer">
                                <i class="fa-solid fa-bullhorn"></i>
                                <span>{{ $sec['target_label'] }}</span>
                            </button>
                        @elseif (! empty($sec['target_url']))
                            <a href="{{ $sec['target_url'] }}"
                               class="inline-flex items-center justify-center gap-2 rounded-full bg-[#2E1E16] dark:bg-ulin-amber {{ $isCompactGuide ? 'px-3.5 py-1.5 text-[11px]' : 'px-5 py-2.5 text-xs' }} font-semibold text-[#FAF6F0] hover:opacity-90 transition-opacity">
                                <span>{{ $sec['target_label'] }}</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Step by Step Interactive Checklist + Live Practice Action --}}
                <ol class="grid grid-cols-1 {{ $isCompactGuide ? 'gap-2.5' : 'md:grid-cols-2 gap-4' }}">
                    @foreach ($sec['steps'] as $sIdx => $step)
                        @php $stepKey = "{$sec['id']}:{$sIdx}"; @endphp
                        <li data-panduan-step-key="{{ $stepKey }}"
                            class="rounded-2xl border border-ulin-border {{ $isCompactGuide ? 'bg-ulin-card p-3 gap-2.5' : 'bg-ulin-cream/70 p-4 sm:p-5 gap-3.5' }} flex flex-col justify-between {{ ! $isCompactGuide && $loop->last && count($sec['steps']) % 2 === 1 ? 'md:col-span-2' : '' }}">
                            <div class="flex items-start gap-3">
                                <span data-panduan-step-badge class="{{ $isCompactGuide ? 'w-6 h-6 text-[11px]' : 'w-8 h-8 text-xs' }} rounded-full bg-ulin-amber text-[#FAF6F0] font-bold flex items-center justify-center shrink-0 tabular-nums transition-colors">
                                    {{ $sIdx + 1 }}
                                </span>
                                <div class="space-y-1 min-w-0">
                                    <h4 class="{{ $isCompactGuide ? 'text-xs' : 'text-sm' }} font-bold text-ulin-espresso">Langkah {{ $sIdx + 1 }}: {{ $step['title'] }}</h4>
                                    <p class="{{ $isCompactGuide ? 'text-[11px]' : 'text-xs' }} text-ulin-muted leading-relaxed">{{ $step['detail'] }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-ulin-border/70">
                                <button type="button"
                                        data-panduan-check="{{ $stepKey }}"
                                        aria-pressed="false"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-ulin-border bg-ulin-cream px-2.5 py-1 text-[11px] font-semibold text-ulin-espresso hover:border-emerald-600 cursor-pointer">
                                    <i class="fa-regular fa-circle-check text-ulin-muted"></i>
                                    <span>Tandai Selesai</span>
                                </button>
                                <button type="button"
                                        data-panduan-practice="{{ $sec['id'] }}"
                                        data-panduan-step-index="{{ $sIdx }}"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-ulin-amber/15 hover:bg-ulin-amber text-ulin-amber hover:text-[#FAF6F0] px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                                    <i class="fa-solid fa-hand-pointer text-[10px]"></i>
                                    <span>Praktekkan</span>
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ol>

                {{-- Interactive Hands-on Scenario Practice Exercise (Safe Sandbox for Every User) --}}
                @if (! empty($sec['sim']))
                    <div data-panduan-sim="{{ $sec['id'] }}"
                         class="rounded-2xl border border-ulin-border bg-ulin-card {{ $isCompactGuide ? 'p-3' : 'p-4' }} space-y-2.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-ulin-amber flex items-center gap-1.5">
                            <i class="fa-solid fa-flask"></i> Latihan Praktek Interaktif ({{ $sec['badge'] }})
                        </p>
                        <p class="{{ $isCompactGuide ? 'text-[11px]' : 'text-xs' }} font-semibold text-ulin-espresso leading-relaxed">{{ $sec['sim']['question'] }}</p>
                        <div class="grid grid-cols-1 {{ $isCompactGuide ? 'gap-2' : 'sm:grid-cols-2 gap-2.5' }}">
                            @foreach ($sec['sim']['options'] as $oIdx => $opt)
                                <button type="button"
                                        data-panduan-sim-opt
                                        data-correct="{{ $opt['correct'] ? '1' : '0' }}"
                                        data-feedback="{{ $opt['correct'] ? $sec['sim']['feedback_ok'] : $sec['sim']['feedback_err'] }}"
                                        class="rounded-xl border border-ulin-border bg-ulin-cream/70 hover:border-ulin-amber p-2.5 text-left {{ $isCompactGuide ? 'text-[11px]' : 'text-xs' }} text-ulin-espresso leading-relaxed transition-colors cursor-pointer">
                                    <span class="font-bold text-ulin-amber mr-1">{{ chr(65 + $oIdx) }}.</span> {{ $opt['label'] }}
                                </button>
                            @endforeach
                        </div>
                        <p data-panduan-sim-feedback class="hidden rounded-xl px-3 py-2 text-[11px] font-semibold"></p>
                    </div>
                @endif

                <div class="rounded-2xl border border-amber-300/70 bg-amber-50/70 dark:border-amber-500/35 dark:bg-amber-500/10 {{ $isCompactGuide ? 'p-3 text-[11px]' : 'p-4 text-xs' }} flex items-start gap-2.5 text-amber-950 dark:text-amber-200">
                    <i class="fa-solid fa-lightbulb text-ulin-amber mt-0.5 shrink-0"></i>
                    <p><strong>Catatan Penting:</strong> {{ $sec['tips'] }}</p>
                </div>
            </article>
        @endforeach
    </div>
</div>

@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const accountScope = (window.ULIN_ACCOUNT_SCOPE && String(window.ULIN_ACCOUNT_SCOPE).trim()) || 'guest';
    const progressKey = `ulin-panduan-progress:${accountScope}`;
    let completedSteps = {};
    try {
        completedSteps = JSON.parse(localStorage.getItem(progressKey) || '{}') || {};
    } catch {
        completedSteps = {};
    }

    const totalUniqueSteps = new Set(
        Array.from(document.querySelectorAll('[data-panduan-step-key]')).map((el) => el.getAttribute('data-panduan-step-key'))
    ).size;

    const syncProgressUi = () => {
        const doneCount = Object.keys(completedSteps).filter((k) => completedSteps[k]).length;
        const pct = totalUniqueSteps > 0 ? Math.min(100, Math.round((doneCount / totalUniqueSteps) * 100)) : 0;

        document.querySelectorAll('[data-panduan-progress-text]').forEach((el) => {
            el.textContent = `Progres Praktek: ${doneCount} / ${totalUniqueSteps} Langkah selesai (${pct}%)`;
        });
        document.querySelectorAll('[data-panduan-progress-fill]').forEach((el) => {
            el.style.width = `${pct}%`;
        });
        document.querySelectorAll('[data-panduan-step-key]').forEach((li) => {
            const key = li.getAttribute('data-panduan-step-key');
            const isDone = Boolean(completedSteps[key]);
            li.classList.toggle('border-emerald-500/60', isDone);
            li.classList.toggle('bg-emerald-50/50', isDone);
            li.classList.toggle('dark:bg-emerald-500/10', isDone);

            const badge = li.querySelector('[data-panduan-step-badge]');
            if (badge) {
                badge.classList.toggle('bg-emerald-600', isDone);
                badge.classList.toggle('bg-ulin-amber', !isDone);
            }

            const btn = li.querySelector('[data-panduan-check]');
            if (btn) {
                btn.setAttribute('aria-pressed', isDone ? 'true' : 'false');
                btn.innerHTML = isDone
                    ? '<i class="fa-solid fa-circle-check text-emerald-600"></i><span>Selesai</span>'
                    : '<i class="fa-regular fa-circle-check text-ulin-muted"></i><span>Tandai Selesai</span>';
            }
        });
    };

    window.ulinMarkPanduanStep = (stepKey, done = true) => {
        if (!stepKey) return;
        completedSteps[stepKey] = Boolean(done);
        localStorage.setItem(progressKey, JSON.stringify(completedSteps));
        syncProgressUi();
    };

    document.querySelectorAll('[data-panduan-root]').forEach((root) => {
        const tabs = Array.from(root.querySelectorAll('[data-panduan-tab]'));
        const panels = Array.from(root.querySelectorAll('[data-panduan-panel]'));
        const showAllBtn = root.querySelector('[data-panduan-show-all]');
        const speakBtn = root.querySelector('[data-panduan-speak-active]');
        const resetBtn = root.querySelector('[data-panduan-reset-progress]');
        let showingAll = false;

        const activateTab = (id) => {
            showingAll = false;
            if (showAllBtn) showAllBtn.querySelector('span').textContent = showAllBtn.textContent.includes('Tampilkan') ? 'Tampilkan Semua Bagian' : 'Semua Bagian';
            tabs.forEach((t) => {
                const on = t.getAttribute('data-panduan-tab') === id;
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.classList.toggle('bg-ulin-amber', on);
                t.classList.toggle('text-[#FAF6F0]', on);
                t.classList.toggle('shadow-xs', on);
                t.classList.toggle('border', !on);
                t.classList.toggle('border-ulin-border', !on);
                t.classList.toggle('bg-ulin-card', !on);
                t.classList.toggle('text-ulin-espresso', !on);
            });
            panels.forEach((p) => {
                p.classList.toggle('hidden', p.getAttribute('data-panduan-panel') !== id);
            });
        };

        tabs.forEach((t) => t.addEventListener('click', () => activateTab(t.getAttribute('data-panduan-tab'))));

        showAllBtn?.addEventListener('click', () => {
            showingAll = !showingAll;
            if (showingAll) {
                panels.forEach((p) => p.classList.remove('hidden'));
                tabs.forEach((t) => {
                    t.setAttribute('aria-selected', 'true');
                    t.classList.add('bg-ulin-amber', 'text-[#FAF6F0]');
                    t.classList.remove('border', 'border-ulin-border', 'bg-ulin-card', 'text-ulin-espresso');
                });
                showAllBtn.querySelector('span').textContent = 'Ringkas Per Bagian';
            } else {
                activateTab(tabs[0]?.getAttribute('data-panduan-tab') || 'tamu');
            }
        });

        speakBtn?.addEventListener('click', () => {
            const visiblePanels = panels.filter((p) => !p.classList.contains('hidden'));
            const textToRead = visiblePanels.map((p) => {
                const heading = p.querySelector('h3')?.textContent?.trim() || '';
                const summary = p.querySelector('p')?.textContent?.trim() || '';
                const steps = Array.from(p.querySelectorAll('ol li h4, ol li p')).map((el) => el.textContent?.replace(/\s+/g, ' ').trim()).join('. ');
                return `${heading}. ${summary}. ${steps}`;
            }).join(' ');
            if (textToRead && typeof window.ulinSpeakText === 'function') {
                window.ulinSpeakText(textToRead, null, { force: true, priority: true });
            }
        });

        resetBtn?.addEventListener('click', () => {
            completedSteps = {};
            localStorage.removeItem(progressKey);
            syncProgressUi();
            window.ulinToast?.('Progres praktek panduan diatur ulang.');
        });

        root.querySelectorAll('[data-panduan-check]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-panduan-check');
                window.ulinMarkPanduanStep(key, !completedSteps[key]);
            });
        });

        const launchTourFromSection = (sectionId, stepIdx = 0) => {
            const panelEl = root.querySelector(`[data-panduan-panel="${sectionId}"]`);
            if (!panelEl) return;
            try {
                const steps = JSON.parse(panelEl.getAttribute('data-panduan-tour') || '[]');
                if (steps.length && typeof window.ulinStartPractice === 'function') {
                    window.ulinStartPractice(sectionId, Number(stepIdx) || 0, steps);
                }
            } catch { /* ignore */ }
        };

        root.querySelectorAll('[data-panduan-start-section]').forEach((btn) => {
            btn.addEventListener('click', () => {
                launchTourFromSection(btn.getAttribute('data-panduan-start-section'), 0);
            });
        });

        root.querySelectorAll('[data-panduan-practice]').forEach((btn) => {
            btn.addEventListener('click', () => {
                launchTourFromSection(btn.getAttribute('data-panduan-practice'), btn.getAttribute('data-panduan-step-index') || 0);
            });
        });

        // Interactive practice quiz per section
        root.querySelectorAll('[data-panduan-sim]').forEach((simBox) => {
            const simId = simBox.getAttribute('data-panduan-sim');
            const feedbackEl = simBox.querySelector('[data-panduan-sim-feedback]');
            const opts = Array.from(simBox.querySelectorAll('[data-panduan-sim-opt]'));
            opts.forEach((optBtn) => {
                optBtn.addEventListener('click', () => {
                    const isCorrect = optBtn.getAttribute('data-correct') === '1';
                    const msg = optBtn.getAttribute('data-feedback') || '';
                    opts.forEach((b) => {
                        b.classList.remove('border-emerald-500', 'bg-emerald-50/70', 'dark:bg-emerald-500/15', 'border-orange-500', 'bg-orange-50/70');
                    });
                    optBtn.classList.add(
                        isCorrect ? 'border-emerald-500' : 'border-orange-500',
                        isCorrect ? 'bg-emerald-50/70' : 'bg-orange-50/70'
                    );
                    if (isCorrect) optBtn.classList.add('dark:bg-emerald-500/15');
                    if (feedbackEl) {
                        feedbackEl.textContent = msg;
                        feedbackEl.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'dark:bg-emerald-500/15', 'dark:text-emerald-200', 'bg-orange-50', 'text-orange-800', 'dark:bg-orange-500/15', 'dark:text-orange-200');
                        if (isCorrect) {
                            feedbackEl.classList.add('bg-emerald-50', 'text-emerald-800', 'dark:bg-emerald-500/15', 'dark:text-emerald-200');
                            window.ulinMarkPanduanStep(`${simId}:0`, true);
                        } else {
                            feedbackEl.classList.add('bg-orange-50', 'text-orange-800', 'dark:bg-orange-500/15', 'dark:text-orange-200');
                        }
                    }
                });
            });
        });
    });

    syncProgressUi();
});
</script>
@endpush
@endonce
