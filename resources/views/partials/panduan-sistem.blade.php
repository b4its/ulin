@php
    $isPanelView = (bool) ($inPanel ?? false);
    $isCompactGuide = (bool) ($compact ?? false);
    $activeUser = \App\Support\UlinAuthService::activeUser();
    $isAuth = $activeUser !== null;
    $activeRoleKey = (string) ($activeUser['role_key'] ?? '');
    $canonicalRole = $isAuth ? \App\Support\UlinAuthService::canonicalRole($activeRoleKey) : 'guest';
    $canOpenModule = static fn (string $module): bool => $isAuth && \App\Support\UlinAuthService::canAccess($activeRoleKey, $module);

    // Reusable step definitions across sidebar groups (ensures zero missing features & zero drift)
    $stepsPeta = [
        [
            'title' => 'Pantau Sebaran Darurat & Tingkat Bahaya di Kota Samarinda',
            'detail' => 'Buka menu Operasional -> Peta Respons untuk melihat sebaran marker darurat di wilayah Kota Samarinda. Marker dengan tingkat bahaya lebih tinggi menampilkan animasi getaran dan warna prioritas lebih mencolok.',
            'trigger' => 'navigate',
            'url' => $canOpenModule('peta') ? route('panel.peta') : null,
            'selector' => '#ulin-response-map, main',
            'hint' => 'Anda telah diarahkan ke Peta Respons Kota Samarinda. Klik titik marker untuk melihat detail permohonan & lokasi.',
        ],
        [
            'title' => 'Saring Lokasi, Cek Daftar & Buka Mode Layar Penuh',
            'detail' => 'Gunakan pencarian pada daftar kartu lokasi di bawah peta untuk menyaring permohonan, klik Fokus di Peta untuk menyorot titiknya, atau tekan tombol Layar Penuh untuk memantau peta secara luas.',
            'trigger' => 'navigate',
            'url' => $canOpenModule('peta') ? route('panel.peta') : null,
            'selector' => '[data-ulin-search="peta-cards"], #ulin-response-map',
            'hint' => 'Contoh kata kunci "Samarinda" diisikan otomatis di pencarian lokasi peta.',
            'sample' => [
                'fields' => [
                    ['sel' => '[data-ulin-search="peta-cards"]', 'val' => 'Samarinda', 'onlyIfEmpty' => true],
                ],
            ],
        ],
    ];

    $stepDashboard = [
        'title' => 'Pantau Ringkasan KPI, Insiden Aktif & Ekspor Data CSV',
        'detail' => 'Di menu Ringkasan -> Dashboard, tinjau kartu indikator aktif, filter insiden yang sedang berlangsung, cari antrean prioritas, serta unduh rekapan data CSV jika diperlukan.',
        'trigger' => 'navigate',
        'url' => route('panel.dashboard'),
        'selector' => '[data-ulin-search="dashboard-pq"], a[href*="dashboard/export"], main',
        'hint' => 'Anda berada di Dashboard. Contoh pencarian "ULIN-2026" diisikan pada kotak cari antrean cepat.',
        'sample' => [
            'fields' => [
                ['sel' => '[data-ulin-search="dashboard-pq"]', 'val' => 'ULIN-2026', 'onlyIfEmpty' => true],
            ],
        ],
    ];

    $stepPengajuanIncident = [
        'title' => 'Pilih Konteks Insiden (Mode A atau Kejadian Baru Mode B)',
        'detail' => 'Di menu Layanan -> Pengajuan, pilih A. Insiden yang Sedang Terjadi bila bencana resmi sudah aktif, atau pilih B. Laporkan Kejadian Baru untuk melaporkan peristiwa darurat baru agar diaudit Posko.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
        'selector' => '#pengajuan-incident-id',
        'hint' => 'Insiden aktif Samarinda otomatis dipilih sebagai contoh. Ubah dropdown atau pilih Mode B untuk kejadian baru.',
        'sample' => [
            'checks' => [
                ['sel' => 'input[name="incident_mode"][value="existing"]', 'checked' => true],
            ],
        ],
    ];

    $stepPengajuanForm = [
        'title' => 'Isi Kategori Layanan, Urgensi, Lokasi Peta & Rincian',
        'detail' => 'Pada Langkah 2 Pengajuan, pilih kategori layanan & tingkat urgensi, isi judul serta jumlah kebutuhan, lalu klik peta Kota Samarinda atau gunakan GPS agar alamat terisi otomatis.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
        'selector' => '#pengajuan-title, #service-category-select',
        'hint' => 'Contoh judul, jumlah, rincian, dan lokasi Jl. Wahid Hasyim I Sempaja Selatan sudah diisikan secara otomatis.',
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

    $stepPengajuanPreview = [
        'title' => 'Unggah/Pratinjau Dokumen, Simpan Draf & Cek AI Sari',
        'detail' => 'Unggah foto/PDF bukti pendukung (tersedia tombol Pratinjau, Ganti, dan Hapus), simpan draf sewaktu-waktu, lalu tekan Kirim Permohonan Sekarang. AI Sari memeriksa dokumen dan menampilkan modal pratinjau sebelum terkirim.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
        'selector' => '#pengajuan-file-preview, #pengajuan-file-input, #pengajuan-submit-btn',
        'hint' => 'Contoh lampiran foto praktek ("contoh-bukti-pengajuan-samarinda.png") dan Ringkasan Pengajuan sudah terisi. Klik Pratinjau untuk melihat dokumen.',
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

    $stepPelacakanList = [
        'title' => 'Pantau Progres 7 Tahap, Revisi & Hasil Cek AI Sari',
        'detail' => 'Buka Layanan -> Pelacakan Permohonan. Gunakan kotak pencarian untuk memfilter kode tiket, lalu klik kartu tiket untuk melihat linimasa 7 tahap, komentar, lencana Lolos Cek AI Sari / Perlu Dipertimbangkan, serta aksi Konfirmasi Selesai atau Perbaikan.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('pelacakan') ? route('panel.pelacakan') : null,
        'selector' => '[data-ulin-search="pelacakan-grid"], a[href*="/pelacakan/"]',
        'hint' => 'Contoh kata kunci "ULIN-2026" diisikan pada pencarian pelacakan. Klik salah satu kartu tiket untuk membuka detail 7 tahap.',
        'sample' => [
            'fields' => [
                ['sel' => '[data-ulin-search="pelacakan-grid"]', 'val' => 'ULIN-2026', 'onlyIfEmpty' => true],
            ],
        ],
    ];

    $stepLaporanExport = [
        'title' => 'Filter Laporan Operasional & Unduh Ekspor CSV',
        'detail' => 'Di menu Pemantauan -> Laporan, atur rentang tanggal, unit, atau status lalu klik Terapkan untuk melihat ringkasan kinerja SLA, serta klik Ekspor CSV untuk mengunduh laporan resmi.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('laporan') ? route('panel.laporan') : null,
        'selector' => 'a[href*="laporan/export"], main',
        'hint' => 'Anda telah diarahkan ke halaman Laporan. Gunakan filter tanggal/unit atau tekan Ekspor CSV.',
    ];

    $stepAuditTrail = [
        'title' => 'Tinjau Riwayat Perubahan Lengkap di Audit Trail',
        'detail' => 'Buka Pemantauan -> Audit Trail untuk memeriksa seluruh riwayat aktivitas secara kronologis: waktu perubahan status, siapa pelakunya, catatan verifikasi/revisi, dan insiden terkait.',
        'trigger' => 'navigate',
        'url' => $canOpenModule('audit') ? route('panel.audit-trail') : null,
        'selector' => 'table, main',
        'hint' => 'Seluruh catatan aktivitas tercatat transparan pada halaman Audit Trail. Klik baris log untuk membuka detailnya.',
    ];

    $stepNotifikasiPribadi = [
        'title' => 'Periksa Riwayat Notifikasi Masuk & Tandai Dibaca',
        'detail' => 'Buka Pemantauan -> Notifikasi (atau ikon lonceng di header) untuk membaca peringatan status tiket, eskalasi, revisi, dan siaran insiden aktif. Tekan Tandai Semua Dibaca untuk merapikan kotak masuk Anda.',
        'trigger' => 'navigate',
        'url' => route('panel.notifikasi.riwayat'),
        'selector' => 'form[action*="read-all"], [data-ulin-list], main',
        'hint' => 'Anda berada di halaman Notifikasi. Anda dapat membaca rincian pemberitahuan dan menandainya telah dibaca.',
    ];

    $stepProfilAkun = [
        'title' => 'Kelola Profil Akun & Kata Sandi Pribadi',
        'detail' => 'Klik kartu nama Anda di kiri bawah sidebar atau kanan atas header untuk membuka halaman Profil. Anda dapat memperbarui nama tampilan, unit kerja, maupun mengganti kata sandi.',
        'trigger' => 'navigate',
        'url' => route('panel.profil'),
        'selector' => '#profil-name, main',
        'hint' => 'Anda telah diarahkan ke halaman Profil Akun.',
    ];

    $sectionPeta = [
        'id' => 'operasional_peta',
        'module' => 'peta',
        'badge' => 'Operasional · Peta Respons',
        'title' => 'Pemantauan Sebaran Peta Respons Kota Samarinda',
        'role' => 'Akses Peta Respons',
        'icon' => 'fa-solid fa-map-location-dot',
        'summary' => 'Pantau seluruh titik permohonan darurat se-Kota Samarinda pada peta interaktif dengan getaran marker sesuai tingkat bahaya serta dukungan mode layar penuh.',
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
        'tips' => 'Seluruh marker dan pencarian peta dibatasi khusus di wilayah Kota Samarinda, Kalimantan Timur agar koordinasi selalu fokus.',
    ];

    $sectionAsisten = [
        'id' => 'asisten',
        'badge' => 'Peralatan ULin · AI & Suara',
        'title' => 'Asisten Chat Sari, Suara TTS & Aksesibilitas',
        'role' => 'Seluruh Pengguna',
        'icon' => 'fa-solid fa-wand-magic-sparkles',
        'summary' => 'Manfaatkan Asisten Chat Sari (dengan pertanyaan cepat & navigasi halaman otomatis), pembaca layar suara TTS, dan personalisasi tampilan aksesibilitas per akun.',
        'target_label' => null,
        'target_url' => null,
        'open_laporkan' => false,
        'steps' => [
            [
                'title' => 'Gunakan Asisten Chat Sari (Pertanyaan Cepat & Navigasi)',
                'detail' => 'Klik Peralatan ULin -> Asisten Chat ULin. Gunakan Pertanyaan Cepat di sisi kiri panel atau ketik pertanyaan terkait tugas, insiden aktif, maupun perintah berpindah halaman ("Buka peta respons"). Klik item tugas untuk langsung menuju halamannya.',
                'trigger' => 'open_asisten',
                'url' => null,
                'selector' => '#asisten-ulin-input, #asisten-quick-toggle',
                'hint' => 'Panel Asisten Sari sudah dibuka beserta contoh pertanyaan ("Info insiden aktif di Samarinda hari ini") pada kolom ketik.',
                'sample' => [
                    'fields' => [
                        ['sel' => '#asisten-ulin-input', 'val' => 'Info insiden aktif di Samarinda hari ini', 'onlyIfEmpty' => true],
                    ],
                ],
            ],
            [
                'title' => 'Aktifkan Suara TTS & Aksesibilitas Khusus Akun Anda',
                'detail' => 'Di Peralatan ULin -> Aksesibilitas, nyalakan Text-to-Speech, Pembaca Layar (Bacakan Halaman), Select to Speak, atau atur ukuran huruf & kontras. Seluruh setelan ini tersimpan pribadi per akun.',
                'trigger' => 'open_a11y',
                'url' => null,
                'selector' => '#ulin-a11y-speak',
                'hint' => 'Panel Aksesibilitas sudah dibuka! Coba klik tombol Bacakan Halaman yang disorot untuk mendengarkan pembaca layar TTS.',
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
        'tips' => 'Peralatan ULin tersedia konsisten di pojok kanan bawah baik di halaman Beranda maupun di seluruh halaman Panel.',
    ];

    // Assemble complete role-specific sections leaving ZERO sidebar modules or features out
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
        $layananSteps = [];
        if ($canOpenModule('pengajuan')) {
            $layananSteps = array_merge($layananSteps, [$stepPengajuanIncident, $stepPengajuanForm, $stepPengajuanPreview]);
        }
        if ($canOpenModule('pelacakan')) {
            $layananSteps[] = $stepPelacakanList;
        }
        if ($layananSteps !== []) {
            $guideSections[] = [
                'id' => 'pemohon',
                'badge' => 'Layanan · Pengajuan & Pelacakan',
                'title' => 'Pengajuan Layanan, Cek AI Sari, Revisi & Pelacakan 7 Tahap',
                'role' => 'Pemohon',
                'icon' => 'fa-solid fa-file-circle-plus',
                'summary' => 'Kelola pengajuan darurat Mode A & Mode B, unggah & pratinjau berkas dengan verifikasi otomatis AI Sari, tanggapi Perlu Revisi, pantau Riwayat Laporan Insiden, dan konfirmasi penyelesaian 7 tahap.',
                'target_label' => 'Buka Modul Pengajuan',
                'target_url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : route('panel.pelacakan'),
                'open_laporkan' => false,
                'steps' => $layananSteps,
                'sim' => [
                    'question' => 'Simulasi Praktik: Jika Anda mengunggah foto acak atau tidak relevan saat mengajukan bantuan banjir, apa yang dilakukan AI Sari?',
                    'options' => [
                        ['label' => 'Menandai pengajuan sebagai Perlu Dipertimbangkan dan menahannya di triase Posko agar ditinjau.', 'correct' => true],
                        ['label' => 'Langsung menyetujui tiket ke tahap Pimpinan secara otomatis.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Tepat! AI Sari menjaga kualitas berkas dengan menandai dokumen tidak sesuai sebagai Perlu Dipertimbangkan.',
                    'feedback_err' => 'Belum tepat. Dokumen yang tidak sesuai akan ditandai Perlu Dipertimbangkan oleh AI Sari.',
                ],
                'tips' => 'Pada kartu kanan halaman Pengajuan terdapat bagian Perlu Revisi untuk memperbaiki tiket tanpa membuat tiket baru, serta Riwayat Laporan Insiden Anda.',
            ];
        }
        if ($canOpenModule('peta')) {
            $guideSections[] = $sectionPeta;
        }
        $monitoringSteps = [];
        if ($canOpenModule('audit')) {
            $monitoringSteps[] = $stepAuditTrail;
        }
        $monitoringSteps[] = $stepNotifikasiPribadi;
        $monitoringSteps[] = $stepDashboard;
        $monitoringSteps[] = $stepProfilAkun;
        $guideSections[] = [
            'id' => 'pemantauan_pemohon',
            'badge' => 'Pemantauan, Ringkasan & Profil',
            'title' => 'Dashboard, Audit Trail, Notifikasi & Profil Pemohon',
            'role' => 'Pemohon',
            'icon' => 'fa-solid fa-bell',
            'summary' => 'Lengkapi pemantauan permohonan Anda lewat Ringkasan Dashboard, rekam jejak transparan pada Audit Trail, daftar Notifikasi masuk, serta pengaturan Profil & kata sandi.',
            'target_label' => 'Buka Audit Trail',
            'target_url' => $canOpenModule('audit') ? route('panel.audit-trail') : route('panel.notifikasi.riwayat'),
            'open_laporkan' => false,
            'steps' => $monitoringSteps,
            'sim' => [
                'question' => 'Simulasi Praktik: Di mana Pemohon dapat melihat catatan kronologis perubahan status beserta petugas yang memproses tiketnya?',
                'options' => [
                    ['label' => 'Di menu Pemantauan -> Audit Trail maupun tab Linimasa pada detail tiket.', 'correct' => true],
                    ['label' => 'Hanya bisa dilihat oleh Admin Sistem di Pengaturan.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Pemohon dapat memantau jejak status permohonannya secara transparan pada menu Audit Trail.',
                'feedback_err' => 'Kurang tepat. Menu Audit Trail di kelompok Pemantauan terbuka untuk memantau riwayat status permohonan Anda.',
            ],
            'tips' => 'Gunakan tombol Tandai Semua Dibaca di halaman Notifikasi untuk menjaga daftar peringatan terbaru Anda tetap ringkas.',
        ];
        $guideSections[] = $sectionAsisten;
    } elseif ($canonicalRole === 'dispatcher') {
        if ($canOpenModule('verifikasi_triase')) {
            $poskoSteps = [
                [
                    'title' => 'Tinjau Antrean Laporan Baru & Status AI Sari',
                    'detail' => 'Buka Operasional -> Verifikasi & Triase. Periksa laporan warga masuk, lencana Perlu Dipertimbangkan / Lolos Cek AI Sari, peta lokasi, serta klik Pratinjau Bukti untuk memeriksa dokumen.',
                    'trigger' => 'navigate',
                    'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                    'selector' => '[data-ulin-list="verif-reports"]',
                    'hint' => 'Pilih laporan dari daftar ini untuk melihat bukti foto, peta kejadian, dan hasil pemeriksaan AI Sari.',
                ],
                [
                    'title' => 'Cegah Duplikasi & Tetapkan Keputusan Verifikasi',
                    'detail' => 'Periksa Kemungkinan Insiden Terkait lalu pilih keputusan: Validasi & Buat Insiden Baru, Hubungkan ke Insiden Aktif, Minta Kelengkapan Informasi, atau Nyatakan Tidak Valid.',
                    'trigger' => 'navigate',
                    'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                    'selector' => '#verif-decision-select, [data-ulin-list="verif-reports"]',
                    'hint' => 'Contoh catatan verifikasi Posko telah diisikan. Ubah dropdown Keputusan untuk memilih tindakan verifikasi.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#verif-decision-select', 'val' => 'VALIDATE_NEW_INCIDENT'],
                            ['sel' => 'textarea[name="verification_notes"]', 'val' => 'Foto lapangan dan titik koordinat Samarinda terverifikasi sesuai laporan warga (Contoh Praktek).', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Aktifkan Siaran Insiden Resmi',
                    'detail' => 'Centang opsi siaran notifikasi saat memvalidasi kejadian baru agar seluruh pemohon di Samarinda dapat mengajukan bantuan di bawah insiden resmi tersebut.',
                    'trigger' => 'navigate',
                    'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                    'selector' => 'input[name="broadcast_incident"], [data-ulin-list="verif-reports"]',
                    'hint' => 'Opsi siaran insiden aktif sudah dicentang sebagai contoh sebelum menyimpan keputusan verifikasi.',
                    'sample' => [
                        'checks' => [
                            ['sel' => 'input[name="broadcast_incident"]', 'checked' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Triase Tiket, Routing Unit & Putuskan Pengalihan Unit',
                    'detail' => 'Pindah ke tab Triase Tiket untuk meninjau permohonan yang tertahan (termasuk tiket bertanda Perlu Dipertimbangkan), sesuaikan urgensi & unit pelaksana, serta tindak lanjuti pengajuan pengalihan unit.',
                    'trigger' => 'navigate',
                    'url' => route('panel.verifikasi-triase', ['tab' => 'triase']),
                    'selector' => '[data-ulin-list="verif-open-tickets"]',
                    'hint' => 'Tentukan urgensi final & unit tujuan lalu klik Teruskan ke Persetujuan.',
                ],
            ];
            if ($canOpenModule('persetujuan')) {
                $poskoSteps[] = [
                    'title' => 'Tindak Lanjuti Antrean Terbuka di Menu Persetujuan',
                    'detail' => 'Pada menu Operasional -> Persetujuan, Operator Posko juga dapat membuka laci inspeksi tiket terbuka yang belum diteruskan ke persetujuan unit.',
                    'trigger' => 'navigate',
                    'url' => route('panel.persetujuan'),
                    'selector' => '[data-ticket-row], table',
                    'hint' => 'Anda diarahkan ke halaman Persetujuan. Klik baris tiket untuk meninjau statusnya di laci inspeksi.',
                ];
            }
            $guideSections[] = [
                'id' => 'posko',
                'badge' => 'Operasional · Verifikasi & Triase',
                'title' => 'Audit Kejadian Baru, Triase Tiket & Routing Unit',
                'role' => 'Operator Posko / Verifikator',
                'icon' => 'fa-solid fa-clipboard-question',
                'summary' => 'Kelola verifikasi laporan warga masuk, cegah duplikasi insiden, siarkan insiden resmi, lakukan triase urgensi/unit, dan awasi antrean terbuka Posko.',
                'target_label' => 'Buka Verifikasi & Triase',
                'target_url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                'open_laporkan' => false,
                'steps' => $poskoSteps,
                'sim' => [
                    'question' => 'Simulasi Praktik: Dua warga berbeda melaporkan banjir di lokasi & waktu yang sama. Keputusan Posko terbaik untuk laporan kedua adalah?',
                    'options' => [
                        ['label' => 'Pilih "Hubungkan ke Insiden Aktif" agar tidak terjadi duplikasi insiden resmi.', 'correct' => true],
                        ['label' => 'Buat dua insiden aktif baru yang identik untuk lokasi yang sama.', 'correct' => false],
                    ],
                    'feedback_ok' => 'Tepat! Menghubungkan ke insiden aktif menjaga koordinasi terpusat dan bebas duplikat.',
                    'feedback_err' => 'Kurang tepat. Gunakan Hubungkan ke Insiden Aktif agar laporan terkait masuk ke insiden yang sama.',
                ],
                'tips' => 'Keputusan Request Info akan mengembalikan laporan ke pemohon agar melengkapi bukti tanpa menghapus riwayat atau membuat tiket ganda.',
            ];
        }
        if ($canOpenModule('peta')) {
            $guideSections[] = $sectionPeta;
        }
        $poskoMonitorSteps = [$stepDashboard];
        if ($canOpenModule('pelacakan')) {
            $poskoMonitorSteps[] = $stepPelacakanList;
        }
        if ($canOpenModule('laporan')) {
            $poskoMonitorSteps[] = $stepLaporanExport;
        }
        if ($canOpenModule('audit')) {
            $poskoMonitorSteps[] = $stepAuditTrail;
        }
        $poskoMonitorSteps[] = $stepNotifikasiPribadi;
        $poskoMonitorSteps[] = $stepProfilAkun;
        $guideSections[] = [
            'id' => 'pemantauan_posko',
            'badge' => 'Ringkasan, Pelacakan & Pemantauan',
            'title' => 'Dashboard, Pelacakan, Laporan CSV, Audit & Notifikasi',
            'role' => 'Operator Posko / Verifikator',
            'icon' => 'fa-solid fa-chart-column',
            'summary' => 'Akses seluruh modul pendukung Posko: Dashboard komando & tutup insiden, Pelacakan 7 tahap tiket, Laporan analitik + CSV, Audit Trail, Notifikasi, dan Profil.',
            'target_label' => 'Buka Laporan Posko',
            'target_url' => $canOpenModule('laporan') ? route('panel.laporan') : route('panel.dashboard'),
            'open_laporkan' => false,
            'steps' => $poskoMonitorSteps,
            'sim' => [
                'question' => 'Simulasi Praktik: Sebelum menutup insiden resmi di Dashboard yang masih memiliki tiket aktif, apa yang harus ditetapkan Posko?',
                'options' => [
                    ['label' => 'Menetapkan keputusan eksplisit penanganan tiket aktif terlebih dahulu agar tidak ada permohonan terbengkalai.', 'correct' => true],
                    ['label' => 'Menghapus database SQLite di server.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Safe-close insiden memastikan tidak ada tiket darurat aktif yang terputus tanpa keputusan.',
                'feedback_err' => 'Kurang tepat. Penutupan insiden memerlukan keputusan eksplisit bila masih ada tiket aktif.',
            ],
            'tips' => 'Pada menu Laporan, Operator Posko dapat mengekspor rekap CSV sesuai rentang tanggal dan unit kerja untuk laporan pimpinan.',
        ];
        $guideSections[] = $sectionAsisten;
    } elseif (in_array($canonicalRole, ['approver_l1', 'approver_l2'], true)) {
        if ($canOpenModule('persetujuan')) {
            $pimpinanSteps = [
                [
                    'title' => 'Filter Antrean Prioritas & Eskalasi Darurat',
                    'detail' => 'Buka Operasional -> Persetujuan dan gunakan chip filter (Butuh Aksi Saya, Kritis, Mendekati Batas Waktu, Perlu Revisi, Eskalasi Darurat) atau kolom pencarian kode tiket.',
                    'trigger' => 'navigate',
                    'url' => route('panel.persetujuan'),
                    'selector' => '#priority-instant-search, [data-filter-chip="needs_me"]',
                    'hint' => 'Contoh pencarian "ULIN-2026" diisikan pada kotak cari; gunakan chip Butuh Aksi Saya untuk menyaring antrean tahap Anda.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#priority-instant-search', 'val' => 'ULIN-2026', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Buka Laci Inspeksi & Periksa Audit Insiden / AI Sari',
                    'detail' => 'Klik baris tiket untuk membuka laci inspeksi kanan. Periksa tab Ringkasan & Aksi, peringatan AI Sari, tab Bukti & Lampiran, serta Linimasa Riwayat.',
                    'trigger' => 'navigate',
                    'url' => route('panel.persetujuan'),
                    'selector' => '[data-ticket-row], table',
                    'hint' => 'Klik baris tabel untuk meninjau berkas serta sumber insiden dalam laci inspeksi kanan.',
                ],
                [
                    'title' => 'Tetapkan Keputusan Persetujuan L1/L2 & Penugasan Petugas',
                    'detail' => 'Di laci inspeksi, isi catatan alasan (wajib untuk Revisi/Tolak) lalu tekan Setujui, Minta Revisi, atau Tolak. Pada tiket berstatus Siap Ditugaskan, Kepala Unit dapat langsung menugaskan Petugas Lapangan.',
                    'trigger' => 'open_persetujuan_drawer',
                    'url' => route('panel.persetujuan'),
                    'selector' => '#drawer-actions-box, #ulin-inspection-drawer, [data-ticket-row]',
                    'hint' => 'Laci inspeksi terbuka beserta contoh catatan keputusan. Anda bisa langsung melihat tombol keputusan tahap Anda.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#drawer-action-note', 'val' => 'Disetujui sesuai prioritas keselamatan warga Kota Samarinda (Contoh Praktek).', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
            ];
            if ($canOpenModule('tindak_lanjut')) {
                $pimpinanSteps[] = [
                    'title' => 'Awasi Papan Kanban Tindak Lanjut & Audit Insiden Baru',
                    'detail' => 'Pimpinan dapat membuka menu Operasional -> Tindak Lanjut untuk memantau pelaksanaan tim lapangan dan meninjau tab Audit Insiden Baru Pemohon.',
                    'trigger' => 'navigate',
                    'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                    'selector' => '#progress-ticket-code, main',
                    'hint' => 'Anda diarahkan ke ruang kerja Tindak Lanjut untuk memantau eksekusi lapangan.',
                ];
            }
            $guideSections[] = [
                'id' => 'pimpinan',
                'badge' => 'Operasional · Persetujuan & Pengawasan',
                'title' => 'Persetujuan Berjenjang, Penugasan & Supervisi Lapangan',
                'role' => $canonicalRole === 'approver_l1' ? 'Kepala Unit (Tahap 1)' : 'Pimpinan (Tahap 2)',
                'icon' => 'fa-solid fa-check-double',
                'summary' => 'Tinjau kelayakan teknis dan kebijakan melalui laci inspeksi kanan, tugaskan petugas unit, serta awasi eskalasi dan tindak lanjut sesuai wewenang Anda.',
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
        $layananPimpinanSteps = [$stepDashboard];
        if ($canOpenModule('pengajuan')) {
            $layananPimpinanSteps[] = $stepPengajuanIncident;
        }
        if ($canOpenModule('pelacakan')) {
            $layananPimpinanSteps[] = $stepPelacakanList;
        }
        $guideSections[] = [
            'id' => 'layanan_pimpinan',
            'badge' => 'Ringkasan & Layanan',
            'title' => 'Dashboard, Pengajuan Unit & Pelacakan 7 Tahap',
            'role' => $canonicalRole === 'approver_l1' ? 'Kepala Unit (Tahap 1)' : 'Pimpinan (Tahap 2)',
            'icon' => 'fa-solid fa-layer-group',
            'summary' => 'Pantau KPI eksekutif & ekspor data di Dashboard, ajukan permohonan darurat lintas unit bila berhak, dan lacak status 7 tahap seluruh permohonan.',
            'target_label' => 'Buka Pelacakan',
            'target_url' => route('panel.pelacakan'),
            'open_laporkan' => false,
            'steps' => $layananPimpinanSteps,
            'sim' => [
                'question' => 'Simulasi Praktik: Bagaimana cara cepat mencari satu tiket tertentu sekaligus memantau 7 tahapnya?',
                'options' => [
                    ['label' => 'Buka menu Pelacakan Permohonan lalu ketik kode ULIN pada kolom pencarian.', 'correct' => true],
                    ['label' => 'Ubah password seluruh pemohon di Manajemen User.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Pelacakan Permohonan menyediakan pencarian instan serta rincian 7 tahap.',
                'feedback_err' => 'Kurang tepat. Gunakan kolom pencarian di Pelacakan Permohonan.',
            ],
            'tips' => 'Pada Pelacakan Permohonan, Pimpinan juga memiliki tombol edit metadata judul/lokasi tiket apabila diperlukan penyesuaian.',
        ];
        $monitoringPimpinan = [];
        if ($canOpenModule('laporan')) {
            $monitoringPimpinan[] = $stepLaporanExport;
        }
        if ($canOpenModule('audit')) {
            $monitoringPimpinan[] = $stepAuditTrail;
        }
        $monitoringPimpinan[] = $stepNotifikasiPribadi;
        $monitoringPimpinan[] = $stepProfilAkun;
        $guideSections[] = [
            'id' => 'pemantauan_pimpinan',
            'badge' => 'Pemantauan & Profil',
            'title' => 'Laporan CSV, Audit Trail, Notifikasi & Profil',
            'role' => $canonicalRole === 'approver_l1' ? 'Kepala Unit (Tahap 1)' : 'Pimpinan (Tahap 2)',
            'icon' => 'fa-solid fa-chart-column',
            'summary' => 'Akses seluruh laporan operasional & ekspor CSV, periksa jejak Audit Trail lintas tahapan, baca notifikasi keputusan & eskalasi, serta atur profil akun.',
            'target_label' => 'Buka Laporan',
            'target_url' => $canOpenModule('laporan') ? route('panel.laporan') : route('panel.notifikasi.riwayat'),
            'open_laporkan' => false,
            'steps' => $monitoringPimpinan,
            'sim' => [
                'question' => 'Simulasi Praktik: Fitur apa yang digunakan untuk mengunduh rekapitulasi tiket sesuai periode tanggal tertentu dalam format spreadsheet?',
                'options' => [
                    ['label' => 'Menu Pemantauan -> Laporan -> filter tanggal lalu klik Ekspor CSV.', 'correct' => true],
                    ['label' => 'Klik tombol Laporkan di halaman login.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Halaman Laporan mendukung penyaringan rentang tanggal dan ekspor file CSV.',
                'feedback_err' => 'Kurang tepat. Buka menu Pemantauan -> Laporan lalu tekan Ekspor CSV.',
            ],
            'tips' => 'Aktifkan notifikasi lonceng di header untuk segera mengetahui tiket kritis yang mengalami eskalasi ke tahap Anda.',
        ];
        $guideSections[] = $sectionAsisten;
    } elseif ($canonicalRole === 'executor') {
        if ($canOpenModule('tindak_lanjut')) {
            $guideSections[] = [
                'id' => 'petugas',
                'badge' => 'Operasional · Tindak Lanjut & Audit',
                'title' => 'Kanban Tugas, Bukti Realisasi & Audit Insiden Pemohon',
                'role' => 'Petugas Lapangan',
                'icon' => 'fa-solid fa-helmet-safety',
                'summary' => 'Kelola papan tugas Kanban unit kerja, laporkan progres/kendala atau ajukan pengalihan unit, unggah bukti realisasi wajib (Proof Guardrail), serta bantu audit laporan kejadian baru pemohon.',
                'target_label' => 'Buka Tindak Lanjut',
                'target_url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                'open_laporkan' => false,
                'steps' => [
                    [
                        'title' => 'Ambil & Mulai Tugas pada Papan Kanban',
                        'detail' => 'Di menu Operasional -> Tindak Lanjut, buka kolom Siap Dikerjakan (atau Menunggu Penugasan) lalu klik Ambil & Mulai pada tiket unit Anda agar berpindah ke Sedang Dikerjakan.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                        'selector' => 'button[onclick*="claimKanbanTicket"], #progress-ticket-code',
                        'hint' => 'Klik tombol Ambil & Mulai pada kartu tiket unit Anda di papan Kanban.',
                    ],
                    [
                        'title' => 'Catat Progres, Kendala, atau Ajukan Pengalihan Unit',
                        'detail' => 'Gunakan panel Pembaruan Progres & Kendala untuk mencatat kondisi lapangan berkala, atau ajukan Pengalihan Unit ke Posko apabila penanganan membutuhkan bidang kerja lain.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                        'selector' => '#progress-ticket-code',
                        'hint' => 'Contoh catatan progres tim lapangan sudah diisikan secara otomatis pada panel ini.',
                        'sample' => [
                            'fields' => [
                                ['sel' => 'form[action*="tindak-lanjut/progress"] textarea[name="note"]', 'val' => 'Tim lapangan tiba di lokasi Samarinda, pemasangan pompa dan pengamanan perimeter berjalan lancar (Contoh Praktek).', 'onlyIfEmpty' => true],
                            ],
                        ],
                    ],
                    [
                        'title' => 'Unggah Bukti Penyelesaian (Syarat Wajib Proof Guardrail)',
                        'detail' => 'Klik Unggah Hasil pada kartu tiket, lampirkan maksimal 5 file foto/PDF bukti realisasi, isi waktu pelaksanaan serta catatan lapangan, lalu klik Kirim Bukti & Ajukan Konfirmasi Pemohon.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                        'selector' => '#proof-gate-section',
                        'hint' => 'Contoh file foto realisasi dan catatan lapangan sudah disiapkan pada panel bukti agar tombol kirim aktif.',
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
                        'title' => 'Bantu Audit Tab "Audit Insiden Baru Pemohon"',
                        'detail' => 'Buka tab Audit Insiden Baru Pemohon untuk meninjau laporan warga lengkap dengan lampiran bukti serta peta lokasi sebelum disahkan menjadi insiden resmi.',
                        'trigger' => 'navigate',
                        'url' => route('panel.tindak-lanjut', ['tab' => 'audit_insiden']),
                        'selector' => '[data-tindak-audit-open], [data-ulin-list="tindak-audit-reports"]',
                        'hint' => 'Klik detail laporan pemohon untuk memeriksa bukti pendukung dan lokasi peta Samarinda.',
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
                'tips' => 'Pastikan foto/PDF bukti terlihat jelas agar Pemohon mudah memverifikasi hasil dan tidak mengajukan sanggah/perbaikan ulang.',
            ];
        }
        if ($canOpenModule('peta')) {
            $guideSections[] = $sectionPeta;
        }
        $layananPetugasSteps = [$stepDashboard];
        if ($canOpenModule('pengajuan')) {
            $layananPetugasSteps[] = $stepPengajuanIncident;
        }
        if ($canOpenModule('pelacakan')) {
            $layananPetugasSteps[] = $stepPelacakanList;
        }
        $guideSections[] = [
            'id' => 'layanan_petugas',
            'badge' => 'Ringkasan & Layanan',
            'title' => 'Dashboard, Pengajuan Lapangan & Pelacakan Komentar',
            'role' => 'Petugas Lapangan',
            'icon' => 'fa-solid fa-magnifying-glass-chart',
            'summary' => 'Pantau daftar tugas di Dashboard, ajukan permohonan darurat langsung saat bertugas di lapangan, serta jawab komentar Pemohon pada halaman Pelacakan 7 tahap.',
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
            'tips' => 'Gunakan kolom komentar di detail tiket Pelacakan bila butuh menanyakan patokan lokasi tambahan kepada Pemohon.',
        ];
        $monitoringPetugas = [];
        if ($canOpenModule('audit')) {
            $monitoringPetugas[] = $stepAuditTrail;
        }
        $monitoringPetugas[] = $stepNotifikasiPribadi;
        $monitoringPetugas[] = $stepProfilAkun;
        $guideSections[] = [
            'id' => 'pemantauan_petugas',
            'badge' => 'Pemantauan & Profil',
            'title' => 'Audit Trail, Notifikasi Tugas & Profil Akun',
            'role' => 'Petugas Lapangan',
            'icon' => 'fa-solid fa-list-check',
            'summary' => 'Periksa riwayat Audit Trail, baca notifikasi penugasan baru maupun permintaan perbaikan di Notifikasi, serta kelola profil Anda.',
            'target_label' => 'Buka Notifikasi',
            'target_url' => route('panel.notifikasi.riwayat'),
            'open_laporkan' => false,
            'steps' => $monitoringPetugas,
            'sim' => [
                'question' => 'Simulasi Praktik: Pemberitahuan penugasan baru atau sanggah revisi dari Pemohon muncul di halaman mana?',
                'options' => [
                    ['label' => 'Di ikon lonceng header dan halaman Pemantauan -> Notifikasi.', 'correct' => true],
                    ['label' => 'Di halaman lupa kata sandi.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Seluruh notifikasi penugasan dan revisi tercatat pada halaman Notifikasi.',
                'feedback_err' => 'Kurang tepat. Cek ikon lonceng atau menu Pemantauan -> Notifikasi.',
            ],
            'tips' => 'Selalu cek tab Notifikasi secara berkala agar tiket perbaikan/reopen langsung ditindaklanjuti sebelum melewati batas waktu.',
        ];
        $guideSections[] = $sectionAsisten;
    } elseif ($canonicalRole === 'super_admin') {
        $adminCoreSteps = [
            [
                'title' => 'Kelola Kebijakan "Perlu Dipertimbangkan" (AI Sari)',
                'detail' => 'Buka Administrasi -> Pengaturan Sistem -> tab AI Sari & Pertimbangan. Atur status default pemeriksaan dokumen dan gunakan tombol Tolak Semua yang Perlu Pertimbangan bila perlu membersihkan antrean serentak.',
                'trigger' => 'navigate',
                'url' => route('panel.pengaturan', ['tab' => 'pertimbangan']),
                'selector' => '#ai_review_default_status, #pengaturan-reject-all-consideration-btn',
                'hint' => 'Anda telah diarahkan ke tab AI Sari & Pertimbangan untuk mengatur kebijakan pemeriksaan dokumen.',
            ],
            [
                'title' => 'Kelola Unit, Kategori Layanan, Kebijakan SLA & Suara TTS',
                'detail' => 'Gunakan tab Unit Organisasi & Kategori Layanan (CRUD slide kanan, pencarian, paginasi > 4 baris), Kebijakan & Penjadwal SLA, serta tab Tampilan & Suara untuk menguji & menyimpan suara TTS global.',
                'trigger' => 'navigate',
                'url' => route('panel.pengaturan', ['tab' => 'unit']),
                'selector' => '#pengaturan-section-tabs',
                'hint' => 'Beralih antar tab Pengaturan Sistem di atas untuk mengelola Unit, Kategori, Kebijakan, atau Suara TTS.',
            ],
            [
                'title' => 'Kelola Akun User (CRUD Slide Kanan, Pencarian & Status)',
                'detail' => 'Buka Administrasi -> Manajemen User untuk menambah akun baru, mengedit peran/unit melalui laci kanan, menonaktifkan/mengaktifkan kembali user, atau mereset data simulasi.',
                'trigger' => 'navigate',
                'url' => route('panel.users'),
                'selector' => '#open-create-user-drawer, #user-search-input',
                'hint' => 'Anda berada di Manajemen User dengan contoh kata kunci "Dina" di pencarian user.',
                'sample' => [
                    'fields' => [
                        ['sel' => '#user-search-input', 'val' => 'Dina', 'onlyIfEmpty' => true],
                    ],
                ],
            ],
            [
                'title' => 'Atur Matriks Hak Akses Modul per Role',
                'detail' => 'Buka Administrasi -> Manajemen Akses untuk mengaktifkan/menonaktifkan akses modul per peran (Pemohon, Operator Posko, Kepala Unit, Pimpinan, Petugas Lapangan) atau mereset matriks default.',
                'trigger' => 'navigate',
                'url' => route('panel.manajemen-akses'),
                'selector' => 'form button[type="submit"], main',
                'hint' => 'Anda telah diarahkan ke Manajemen Akses RBAC. Centang modul lalu klik Simpan Matriks Akses.',
            ],
        ];
        $guideSections[] = [
            'id' => 'admin',
            'module' => 'pengaturan',
            'badge' => 'Administrasi Sistem',
            'title' => 'Pengaturan AI Sari, Unit, Kategori, User & Hak Akses',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-sliders',
            'summary' => 'Kendali penuh administrasi sistem ULin: kebijakan penolakan AI Sari, unit organisasi & kategori layanan, SLA & suara TTS, Manajemen User, serta Manajemen Akses RBAC.',
            'target_label' => 'Buka Pengaturan Sistem',
            'target_url' => route('panel.pengaturan', ['tab' => 'pertimbangan']),
            'open_laporkan' => false,
            'steps' => $adminCoreSteps,
            'sim' => [
                'question' => 'Simulasi Praktik: Jika ingin menolak sekaligus semua pengajuan/laporan yang bertanda "Perlu Dipertimbangkan" oleh AI Sari, menu mana yang digunakan Admin?',
                'options' => [
                    ['label' => 'Pengaturan Sistem -> tab AI Sari & Pertimbangan -> tombol "Tolak Semua yang Perlu Pertimbangan".', 'correct' => true],
                    ['label' => 'Hapus akun Pemohon secara manual di Manajemen User.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Admin cukup memakai aksi massal pada tab AI Sari & Pertimbangan di Pengaturan Sistem.',
                'feedback_err' => 'Kurang tepat. Buka Pengaturan Sistem -> tab AI Sari & Pertimbangan.',
            ],
            'tips' => 'Pada tab Tampilan & Suara di Pengaturan Sistem, Admin dapat menguji pengisi suara TTS menggunakan tombol Dengarkan sebelum menyimpannya.',
        ];
        $guideSections[] = [
            'id' => 'pemantauan_admin',
            'badge' => 'Pemantauan & Siaran Notifikasi',
            'title' => 'Notifikasi Multi-Role, Laporan CSV, Audit Trail & Profil',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-bell',
            'summary' => 'Kelola siaran notifikasi per role (tombol Buat Notifikasi slide kanan), pantau analitik Laporan & ekspor CSV, periksa seluruh Audit Trail sistem, serta kelola Profil.',
            'target_label' => 'Buka Notifikasi & Siaran',
            'target_url' => route('panel.notifikasi.riwayat'),
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Kelola & Buat Siaran Notifikasi Per Role (Slide Kanan)',
                    'detail' => 'Buka Pemantauan -> Notifikasi. Admin dapat menyaring notifikasi berdasarkan role maupun menekan tombol Buat Notifikasi untuk membuka panel slide kanan dan menyiarkan informasi penting ke target role tertentu.',
                    'trigger' => 'navigate',
                    'url' => route('panel.notifikasi.riwayat'),
                    'selector' => '#open-create-notif-drawer, [data-ulin-search="admin-notif-list"], main',
                    'hint' => 'Anda berada di halaman Notifikasi. Klik Buat Notifikasi Baru untuk membuka slide siaran multi-role di kanan.',
                ],
                $stepLaporanExport,
                $stepAuditTrail,
                $stepProfilAkun,
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Bagaimana cara Admin mengirim pengumuman darurat hanya kepada Operator Posko & Kepala Unit tanpa membuka halaman terpisah?',
                'options' => [
                    ['label' => 'Klik tombol "Buat Notifikasi" di halaman Notifikasi untuk membuka drawer slide kanan dan centang role target.', 'correct' => true],
                    ['label' => 'Kirim melalui form edit profil pengguna.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Halaman Notifikasi terintegrasi dengan modal slide kanan Buat Notifikasi multi-role.',
                'feedback_err' => 'Kurang tepat. Gunakan tombol Buat Notifikasi di pojok kanan halaman Notifikasi.',
            ],
            'tips' => 'Seluruh aksi CRUD Admin pada halaman Notifikasi, User, Unit, dan Kategori menggunakan slide kanan untuk Buat/Edit dan modal konfirmasi tengah untuk Hapus.',
        ];
        $guideSections[] = [
            'id' => 'operasional_admin',
            'badge' => 'Operasional Lintas Tahap',
            'title' => 'Supervisi Verifikasi, Persetujuan, Tindak Lanjut & Peta',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-sitemap',
            'summary' => 'Sebagai pengendali penuh sistem, Admin dapat masuk ke seluruh ruang kerja operasional: Verifikasi & Triase, Persetujuan, Tindak Lanjut Kanban/Audit, dan Peta Respons.',
            'target_label' => 'Buka Verifikasi & Triase',
            'target_url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Supervisi Verifikasi Laporan & Triase Posko',
                    'detail' => 'Buka Operasional -> Verifikasi & Triase untuk memantau antrean laporan warga, duplikasi insiden, dan triase ke unit teknis.',
                    'trigger' => 'navigate',
                    'url' => route('panel.verifikasi-triase', ['tab' => 'semua']),
                    'selector' => '[data-ulin-list="verif-reports"], main',
                    'hint' => 'Anda berada di ruang Verifikasi & Triase Posko.',
                ],
                [
                    'title' => 'Supervisi Persetujuan L1/L2 & Eskalasi Darurat',
                    'detail' => 'Buka Operasional -> Persetujuan untuk memeriksa antrean prioritas, membuka laci inspeksi tiket, dan mengawasi tiket eskalasi.',
                    'trigger' => 'open_persetujuan_drawer',
                    'url' => route('panel.persetujuan'),
                    'selector' => '#drawer-actions-box, #ulin-inspection-drawer, [data-ticket-row]',
                    'hint' => 'Laci inspeksi terbuka untuk membantu supervisi keputusan persetujuan dan batas waktu SLA.',
                ],
                [
                    'title' => 'Supervisi Tindak Lanjut Kanban & Audit Insiden Baru',
                    'detail' => 'Buka Operasional -> Tindak Lanjut untuk mengecek progres pekerjaan lapangan, bukti realisasi, dan audit insiden baru dari pemohon.',
                    'trigger' => 'navigate',
                    'url' => route('panel.tindak-lanjut', ['tab' => 'tugas']),
                    'selector' => '#progress-ticket-code, main',
                    'hint' => 'Anda berada di papan kerja Tindak Lanjut.',
                ],
                $stepsPeta[0],
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Jika ada tiket eskalasi darurat yang melewati 50% batas waktu respons dan butuh intervensi cepat, modul mana yang diperiksa Admin?',
                'options' => [
                    ['label' => 'Operasional -> Persetujuan (filter Eskalasi Darurat) dan Peta Respons.', 'correct' => true],
                    ['label' => 'Halaman Login publik.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Filter Eskalasi Darurat di Persetujuan dan penanda bergetar cepat di Peta Respons langsung menampilkan prioritas kritis.',
                'feedback_err' => 'Kurang tepat. Pantau melalui menu Persetujuan dan Peta Respons.',
            ],
            'tips' => 'Perubahan pada Manajemen Akses langsung memengaruhi menu Operasional dan Pengawasan yang muncul untuk setiap peran.',
        ];
        $guideSections[] = [
            'id' => 'layanan_admin',
            'badge' => 'Ringkasan & Layanan',
            'title' => 'Dashboard Eksekutif, Pengajuan & Pelacakan 7 Tahap',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-house',
            'summary' => 'Akses seluruh modul Ringkasan & Layanan: Dashboard eksekutif beserta ekspor CSV, simulasi atau pengajuan resmi di menu Pengajuan, dan pelacakan 7 tahap.',
            'target_label' => 'Buka Dashboard',
            'target_url' => route('panel.dashboard'),
            'open_laporkan' => false,
            'steps' => [
                $stepDashboard,
                $stepPengajuanIncident,
                $stepPelacakanList,
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Di mana ringkasan KPI eksekutif beserta tombol ekspor cepat CSV utama sistem ULin berada?',
                'options' => [
                    ['label' => 'Di menu Ringkasan -> Dashboard.', 'correct' => true],
                    ['label' => 'Di halaman Ganti Kata Sandi.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Dashboard menampilkan KPI komando, daftar antrean prioritas, insiden aktif, dan ekspor CSV.',
                'feedback_err' => 'Kurang tepat. Buka menu Ringkasan -> Dashboard.',
            ],
            'tips' => 'Dari Dashboard, klik baris antrean prioritas mana saja untuk membuka laci inspeksi cepat tanpa berpindah halaman.',
        ];
        $guideSections[] = $sectionAsisten;
    } else {
        $guideSections = [$sectionAsisten];
    }
@endphp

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

    {{-- Live Practice Progress Strip --}}
    <div class="rounded-2xl border border-ulin-border bg-ulin-cream/70 {{ $isCompactGuide ? 'p-3' : 'p-4' }} space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-bold text-ulin-espresso flex items-center gap-1.5">
                <i class="fa-solid fa-graduation-cap text-ulin-amber"></i>
                <span data-panduan-progress-text>Progres Praktek: 0 / {{ collect($guideSections)->sum(fn (array $s): int => count($s['steps'])) }} Langkah selesai</span>
            </span>
            <button type="button" data-panduan-reset-progress
                    class="text-[11px] font-semibold text-ulin-muted hover:text-ulin-amber cursor-pointer">
                <i class="fa-solid fa-rotate-left mr-1"></i>Reset Progres
            </button>
        </div>
        <div class="h-2 rounded-full bg-ulin-sand overflow-hidden">
            <div data-panduan-progress-fill class="h-full rounded-full bg-emerald-600 transition-all duration-300" style="width: 0%"></div>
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
