@php
    $isPanelView = (bool) ($inPanel ?? false);
    $isCompactGuide = (bool) ($compact ?? false);
    $activeUser = \App\Support\UlinAuthService::activeUser();
    $isAuth = $activeUser !== null;
    $activeRoleKey = (string) ($activeUser['role_key'] ?? '');
    $canonicalRole = $isAuth ? \App\Support\UlinAuthService::canonicalRole($activeRoleKey) : 'guest';
    $canOpenModule = static fn (string $module): bool => $isAuth && \App\Support\UlinAuthService::canAccess($activeRoleKey, $module);

    $allGuideSections = [
        [
            'id' => 'tamu',
            'badge' => 'Pelaporan Publik',
            'title' => 'Pelaporan Darurat Cepat (Tanpa Login)',
            'role' => 'Masyarakat / Pengguna Baru',
            'icon' => 'fa-solid fa-bullhorn',
            'summary' => 'Siapa pun di Kota Samarinda dapat langsung melaporkan kejadian atau mengajukan bantuan melalui tombol oranye Laporkan tanpa harus mendaftar akun terlebih dahulu.',
            'target_label' => $isPanelView ? 'Buka Beranda & Laporkan' : 'Buka Formulir Laporkan',
            'target_url' => $isPanelView ? route('home') : null,
            'open_laporkan' => ! $isPanelView,
            'steps' => [
                [
                    'title' => 'Klik Tombol Oranye "Laporkan"',
                    'detail' => 'Pada halaman Beranda di pojok kanan atas atau hero utama, klik tombol Laporkan untuk membuka panel pengisian di sisi kanan layar.',
                    'trigger' => 'focus_laporkan_btn',
                    'url' => route('home'),
                    'selector' => '[data-open-laporkan-modal]',
                    'hint' => 'Tombol oranye Laporkan membuka slide formulir cepat. Klik tombol yang disorot ini untuk mencobanya langsung.',
                ],
                [
                    'title' => 'Isi Nama Lengkap Pelapor',
                    'detail' => 'Ketik nama lengkap Anda pada kolom identitas. Sistem ULin akan membuatkan email, kata sandi, dan akun Pemohon secara otomatis setelah laporan dikirim.',
                    'trigger' => 'open_laporkan',
                    'url' => route('home'),
                    'selector' => '#darurat-guest-name',
                    'hint' => 'Contoh nama pelapor otomatis diisikan ("Budi Santoso (Contoh Praktek)"). Anda dapat langsung menggantinya atau lanjut ke langkah berikutnya.',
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
                    'hint' => 'Mode A dipilih otomatis sebagai contoh beserta isian kebutuhan bantuan di Langkah 2. Anda juga dapat memilih Mode B untuk kejadian baru.',
                    'sample' => [
                        'checks' => [
                            ['sel' => 'input[name="incident_mode"][value="existing"]', 'checked' => true],
                        ],
                        'fields' => [
                            ['sel' => '#darurat-guest-name', 'val' => 'Budi Santoso (Contoh Praktek)', 'onlyIfEmpty' => true],
                            ['sel' => '#darurat-title', 'val' => 'Butuh Pompa Air & Evakuasi Genangan Jl. P. Antasari', 'onlyIfEmpty' => true],
                            ['sel' => '#darurat-desc', 'val' => 'Genangan air hujan setinggi 60 cm menutup akses warga RT 12 Samarinda Ulu, memerlukan pompa penyedot dan logistik darurat.', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Tandai Titik Peta Samarinda & Unggah Bukti',
                    'detail' => 'Cari nama jalan/kelurahan atau klik langsung di peta Kota Samarinda (nama lokasi otomatis terisi), lalu unggah foto JPG/PNG/WEBP atau dokumen PDF sebagai bukti pendukung.',
                    'trigger' => 'open_laporkan',
                    'url' => route('home'),
                    'selector' => '#darurat-location, #darurat-new-location',
                    'hint' => 'Contoh lokasi Kota Samarinda ("Jl. P. Antasari, Kec. Samarinda Ulu") dan contoh foto bukti praktek sudah diisikan agar bisa langsung Anda uji.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#darurat-guest-name', 'val' => 'Budi Santoso (Contoh Praktek)', 'onlyIfEmpty' => true],
                            ['sel' => '#darurat-title', 'val' => 'Butuh Pompa Air & Evakuasi Genangan Jl. P. Antasari', 'onlyIfEmpty' => true],
                            ['sel' => '#darurat-desc', 'val' => 'Genangan air hujan setinggi 60 cm menutup akses warga RT 12 Samarinda Ulu, memerlukan pompa penyedot dan logistik darurat.', 'onlyIfEmpty' => true],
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
                    'title' => 'Pratinjau Data & Lampiran Sebelum Mengirim',
                    'detail' => 'Klik Kirim Laporan, lalu periksa ringkasan pada jendela Pratinjau Data Laporan Anda. Klik Lihat Dokumen di baris Lampiran Bukti untuk memastikan file terbaca di bawahnya, lalu tekan Konfirmasi & Kirim.',
                    'trigger' => 'open_laporkan',
                    'url' => route('home'),
                    'selector' => '#laporkan-public-form [data-laporkan-step-panel="3"] button[type="submit"], #laporkan-public-form #darurat-new-wrap button[type="submit"]',
                    'hint' => 'Seluruh kolom contoh sudah terisi. Klik tombol yang disorot ini untuk membuka modal Pratinjau Data & Lihat Dokumen tanpa harus mengirimnya bila hanya berlatih.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#darurat-guest-name', 'val' => 'Budi Santoso (Contoh Praktek)', 'onlyIfEmpty' => true],
                            ['sel' => '#darurat-title', 'val' => 'Butuh Pompa Air & Evakuasi Genangan Jl. P. Antasari', 'onlyIfEmpty' => true],
                            ['sel' => '#darurat-desc', 'val' => 'Genangan air hujan setinggi 60 cm menutup akses warga RT 12 Samarinda Ulu, memerlukan pompa penyedot dan logistik darurat.', 'onlyIfEmpty' => true],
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
            'tips' => 'Gunakan foto kondisi lapangan asli agar pemeriksaan otomatis Asisten AI Sari langsung menyatakan dokumen sesuai dan tidak tertahan pada status Perlu Dipertimbangkan.',
        ],
        [
            'id' => 'pemohon',
            'module' => 'pengajuan',
            'badge' => 'Tugas Pemohon',
            'title' => 'Pengajuan Layanan, Cek AI Sari & Pelacakan',
            'role' => 'Pemohon / Pelapor Terdaftar',
            'icon' => 'fa-solid fa-file-circle-plus',
            'summary' => 'Ajukan permohonan bantuan resmi, pantau hasil pemeriksaan otomatis dokumen oleh AI Sari, perbaiki revisi bila diminta, dan konfirmasi penyelesaian di akhir.',
            'target_label' => 'Buka Modul Pengajuan',
            'target_url' => $isAuth ? ($canOpenModule('pengajuan') ? route('panel.pengajuan') : null) : route('panel.login'),
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Pilih Konteks Insiden',
                    'detail' => 'Di menu Pengajuan, pilih salah satu insiden aktif resmi dari daftar, atau pilih Laporkan Kejadian Baru jika peristiwa di lokasi Anda belum terdaftar.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
                    'selector' => '#pengajuan-incident-id',
                    'hint' => 'Insiden aktif Samarinda otomatis dipilih sebagai contoh. Ubah dropdown di atas atau klik radio B untuk melaporkan kejadian baru.',
                    'sample' => [
                        'checks' => [
                            ['sel' => 'input[name="incident_mode"][value="existing"]', 'checked' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Tentukan Kategori, Urgensi & Lokasi',
                    'detail' => 'Pilih kategori layanan (mis. Sarana & Prasarana, Kesehatan & Logistik, atau Dispensasi), tentukan tingkat urgensi (Kritis, Tinggi, Sedang, Rendah), isi rincian kebutuhan, lalu tandai titik lokasi di peta.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
                    'selector' => '#pengajuan-title, #service-category-select',
                    'hint' => 'Contoh judul, jumlah, rincian, serta lokasi Jl. Wahid Hasyim I Sempaja Selatan sudah diisikan agar mudah dipelajari.',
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
                ],
                [
                    'title' => 'Unggah Dokumen & Cek Pratinjau',
                    'detail' => 'Unggah berkas bukti pendukung (JPG/PNG/WEBP/PDF maks. 5MB), simpan draf sewaktu-waktu bila belum selesai, lalu tekan Kirim Permohonan Sekarang untuk meninjau ringkasan serta pratinjau file dan peta.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('pengajuan') ? route('panel.pengajuan') : null,
                    'selector' => '#pengajuan-file-preview, #pengajuan-file-input, #pengajuan-submit-btn',
                    'hint' => 'Contoh lampiran foto praktek ("contoh-bukti-pengajuan-samarinda.png") dan Ringkasan Pengajuan sudah terisi. Klik Pratinjau untuk melihat hasil dokumen.',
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
                ],
                [
                    'title' => 'Pemeriksaan Otomatis Dokumen oleh AI Sari',
                    'detail' => 'Saat dikirim, AI Agent Sari memeriksa kesesuaian dokumen/gambar Anda. Jika sesuai, permohonan berlabel Lolos Cek AI Sari dan langsung lanjut ke tahap persetujuan; jika belum sesuai atau kosong, ditandai Perlu Dipertimbangkan.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('pelacakan') ? route('panel.pelacakan') : null,
                    'selector' => 'a[href*="/pelacakan/"], [data-ulin-list]',
                    'hint' => 'Buka kartu tiket yang disorot untuk melihat detail progres 7 tahap serta hasil lencana AI Sari.',
                ],
                [
                    'title' => 'Lacak 7 Tahap & Konfirmasi Selesai',
                    'detail' => 'Pantau progres 7 tahap pada menu Pelacakan Permohonan. Jika status Menunggu Konfirmasi Hasil, periksa foto realisasi petugas lalu klik Konfirmasi Selesai atau ajukan Perbaikan jika hasil belum sesuai.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('pelacakan') ? route('panel.pelacakan') : null,
                    'selector' => '[data-ulin-search]',
                    'hint' => 'Contoh kata kunci pencarian "ULIN-2026" diisikan otomatis pada kolom cari untuk memfilter permohonan aktif.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '[data-ulin-search]', 'val' => 'ULIN-2026', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Jika Anda mengunggah gambar kosong atau foto acak saat pengajuan bantuan banjir, apa yang dilakukan AI Sari?',
                'options' => [
                    ['label' => 'Menandai pengajuan sebagai Perlu Dipertimbangkan dan menahannya di triase Posko agar ditinjau.', 'correct' => true],
                    ['label' => 'Langsung menyetujui tiket ke tahap Pimpinan secara otomatis.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! AI Sari menjaga kualitas berkas dengan menandai dokumen tidak sesuai sebagai Perlu Dipertimbangkan.',
                'feedback_err' => 'Belum tepat. Dokumen yang tidak sesuai akan ditandai Perlu Dipertimbangkan oleh AI Sari.',
            ],
            'tips' => 'Pada bagian Riwayat Laporan Insiden Anda, Anda dapat memantau apakah laporan kejadian baru masih menunggu audit Posko, sudah disahkan menjadi insiden aktif, atau membutuhkan informasi tambahan.',
        ],
        [
            'id' => 'posko',
            'module' => 'verifikasi_triase',
            'badge' => 'Tugas Operator Posko',
            'title' => 'Audit Laporan Kejadian Baru & Triase Tiket',
            'role' => 'Operator Posko / Verifikator',
            'icon' => 'fa-solid fa-clipboard-question',
            'summary' => 'Operator Posko menyaring laporan kejadian masuk, mencegah insiden ganda, meninjau hasil cek AI Sari (Perlu Dipertimbangkan), serta meneruskan tiket ke unit teknis yang tepat.',
            'target_label' => 'Buka Verifikasi & Triase',
            'target_url' => $canOpenModule('verifikasi_triase') ? route('panel.verifikasi-triase', ['tab' => 'semua']) : null,
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Tinjau Antrean Laporan Baru & Status AI Sari',
                    'detail' => 'Buka menu Verifikasi & Triase. Periksa laporan warga, perhatikan lencana Perlu Dipertimbangkan / Lolos Cek AI Sari, serta klik Pratinjau Bukti untuk memeriksa dokumen/foto pelapor.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('verifikasi_triase') ? route('panel.verifikasi-triase', ['tab' => 'semua']) : null,
                    'selector' => '[data-ulin-list="verif-reports"]',
                    'hint' => 'Pilih laporan dari daftar ini untuk melihat bukti foto, peta kejadian, serta hasil cek AI Sari.',
                ],
                [
                    'title' => 'Cegah Duplikasi & Tentukan Keputusan Verifikasi',
                    'detail' => 'Periksa kotak Kemungkinan Insiden Terkait, lalu pilih keputusan: Validasi & Buat Insiden Baru, Hubungkan ke Insiden Aktif, Minta Kelengkapan Informasi, atau Nyatakan Tidak Valid.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('verifikasi_triase') ? route('panel.verifikasi-triase', ['tab' => 'semua']) : null,
                    'selector' => '#verif-decision-select, [data-ulin-list="verif-reports"]',
                    'hint' => 'Contoh catatan verifikasi Posko telah diisikan. Ubah dropdown Keputusan untuk melihat perbedaan Validasi Insiden Baru vs Hubungkan Insiden Aktif.',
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
                    'url' => $canOpenModule('verifikasi_triase') ? route('panel.verifikasi-triase', ['tab' => 'semua']) : null,
                    'selector' => 'input[name="broadcast_incident"], [data-ulin-list="verif-reports"]',
                    'hint' => 'Opsi siaran insiden aktif sudah dicentang sebagai contoh sebelum menekan tombol simpan keputusan verifikasi.',
                    'sample' => [
                        'checks' => [
                            ['sel' => 'input[name="broadcast_incident"]', 'checked' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Lakukan Triase & Routing Tiket ke Unit',
                    'detail' => 'Pindah ke tab Triase Tiket untuk meninjau permohonan yang tertahan (termasuk tiket bertanda Perlu Dipertimbangkan), sesuaikan tingkat urgensi dan unit pelaksana, lalu klik Teruskan ke Persetujuan.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('verifikasi_triase') ? route('panel.verifikasi-triase', ['tab' => 'triase']) : null,
                    'selector' => '[data-ulin-list="verif-open-tickets"]',
                    'hint' => 'Tentukan urgensi final dan unit kerja tujuan, lalu klik Teruskan ke Persetujuan.',
                ],
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Dua warga berbeda melaporkan genangan banjir di lokasi & waktu yang sama. Keputusan Posko terbaik untuk laporan kedua adalah?',
                'options' => [
                    ['label' => 'Pilih "Hubungkan ke Insiden Aktif" agar tidak terjadi duplikasi insiden resmi.', 'correct' => true],
                    ['label' => 'Buat dua insiden aktif baru yang identik untuk lokasi yang sama.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Menghubungkan ke insiden aktif menjaga koordinasi terpusat dan bebas duplikat.',
                'feedback_err' => 'Kurang tepat. Gunakan Hubungkan ke Insiden Aktif agar laporan terkait masuk ke insiden yang sama.',
            ],
            'tips' => 'Keputusan Request Info akan mengembalikan laporan ke pemohon agar melengkapi bukti tanpa menghapus riwayat tiket atau membuat duplikat.',
        ],
        [
            'id' => 'pimpinan',
            'module' => 'persetujuan',
            'badge' => 'Tugas Kepala Unit & Pimpinan',
            'title' => 'Persetujuan Berjenjang & Pemantauan Peta Respons',
            'role' => 'Kepala Unit (Tahap 1) & Pimpinan (Tahap 2)',
            'icon' => 'fa-solid fa-check-double',
            'summary' => 'Tinjau kelayakan teknis dan persetujuan berjenjang melalui laci inspeksi kanan serta pantau sebaran insiden bergetar sesuai tingkat bahaya pada Peta Respons Kota Samarinda.',
            'target_label' => 'Buka Persetujuan & Peta',
            'target_url' => $canOpenModule('persetujuan') ? route('panel.persetujuan') : null,
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Filter Antrean Prioritas',
                    'detail' => 'Buka menu Persetujuan dan gunakan chip filter (Butuh Aksi Saya, Kritis, Mendekati Batas Waktu, Eskalasi Darurat) atau kolom pencarian kode tiket.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('persetujuan') ? route('panel.persetujuan') : null,
                    'selector' => '#priority-instant-search, [data-filter-chip="needs_me"]',
                    'hint' => 'Contoh pencarian "ULIN-2026" diisi di kotak pencarian ini; Anda juga dapat menekan chip Butuh Aksi Saya di sebelah kiri.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#priority-instant-search', 'val' => 'ULIN-2026', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Buka Laci Inspeksi & Periksa Audit Insiden',
                    'detail' => 'Klik baris tiket untuk membuka panel inspeksi sebelah kanan. Tinjau tab Ringkasan & Aksi, peringatan AI Sari (jika ada), lampiran dokumen, serta linimasa riwayat.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('persetujuan') ? route('panel.persetujuan') : null,
                    'selector' => '[data-ticket-row], table',
                    'hint' => 'Klik baris tabel atau tombol Buka untuk membuka laci inspeksi di kanan tanpa meninggalkan daftar antrean.',
                ],
                [
                    'title' => 'Tetapkan Keputusan L1 atau L2',
                    'detail' => 'Pilih Setujui untuk meneruskan ke tahap pimpinan/penugasan unit, Minta Revisi jika pemohon harus melengkapi data, atau Tolak (wajib menyertakan catatan alasan).',
                    'trigger' => 'open_persetujuan_drawer',
                    'url' => $canOpenModule('persetujuan') ? route('panel.persetujuan') : null,
                    'selector' => '#drawer-actions-box, #ulin-inspection-drawer, [data-ticket-row]',
                    'hint' => 'Laci inspeksi terbuka dan contoh catatan keputusan telah diisikan. Pilih Setujui, Revisi, atau Tolak sesuai hasil evaluasi.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#drawer-action-note', 'val' => 'Disetujui sesuai prioritas keselamatan warga Kota Samarinda (Contoh Praktek).', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Pantau Sebaran Darurat di Peta Respons',
                    'detail' => 'Buka menu Peta Respons untuk memantau titik lokasi permohonan aktif se-Kota Samarinda. Titik dengan tingkat bahaya lebih tinggi menampilkan getaran dan penanda status lebih cepat.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('peta') ? route('panel.peta') : null,
                    'selector' => '#ulin-response-map, main',
                    'hint' => 'Amati sebaran marker darurat di wilayah Kota Samarinda; titik kritis bergetar lebih cepat sebagai prioritas.',
                ],
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Sebelum menolak atau meminta revisi pada Laci Inspeksi Persetujuan, hal apa yang wajib diisi oleh Pimpinan/Kepala Unit?',
                'options' => [
                    ['label' => 'Catatan atau alasan keputusan agar pemohon memahami hal yang perlu diperbaiki.', 'correct' => true],
                    ['label' => 'Dapat langsung menolak tanpa mengisi alasan apa pun.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Sistem mewajibkan catatan alasan pada aksi Tolak, Revisi, dan Sanggah demi transparansi.',
                'feedback_err' => 'Kurang tepat. Penolakan dan permintaan revisi wajib disertai catatan alasan.',
            ],
            'tips' => 'Untuk urgensi Rendah pada kategori tertentu seperti Dispensasi, persetujuan dapat langsung melompati Tahap 2 menuju penugasan unit setelah disetujui Kepala Unit.',
        ],
        [
            'id' => 'petugas',
            'module' => 'tindak_lanjut',
            'badge' => 'Tugas Petugas Lapangan',
            'title' => 'Eksekusi Lapangan, Bukti Realisasi & Audit Kejadian',
            'role' => 'Petugas Lapangan Unit Teknis',
            'icon' => 'fa-solid fa-helmet-safety',
            'summary' => 'Kelola papan tugas Kanban unit kerja, laporkan kendala di lapangan, unggah foto/PDF hasil pekerjaan nyata, dan bantu audit laporan kejadian baru dari pemohon.',
            'target_label' => 'Buka Tindak Lanjut',
            'target_url' => $canOpenModule('tindak_lanjut') ? route('panel.tindak-lanjut', ['tab' => 'tugas']) : null,
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Ambil & Mulai Tugas pada Papan Kanban',
                    'detail' => 'Di menu Tindak Lanjut, buka kolom Siap Dikerjakan (atau Menunggu Penugasan) lalu klik Ambil & Mulai pada tiket unit Anda agar berpindah ke Sedang Dikerjakan.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('tindak_lanjut') ? route('panel.tindak-lanjut', ['tab' => 'tugas']) : null,
                    'selector' => 'button[onclick*="claimKanbanTicket"], #progress-ticket-code',
                    'hint' => 'Klik tombol Ambil & Mulai pada kartu tiket unit Anda di papan Kanban.',
                ],
                [
                    'title' => 'Catat Progres, Kendala, atau Minta Pengalihan Unit',
                    'detail' => 'Gunakan panel Pembaruan Progres & Kendala untuk mencatat kondisi lapangan secara berkala, atau ajukan Pengalihan Unit ke Posko apabila penanganan membutuhkan bidang kerja lain.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('tindak_lanjut') ? route('panel.tindak-lanjut', ['tab' => 'tugas']) : null,
                    'selector' => '#progress-ticket-code',
                    'hint' => 'Contoh catatan progres tim lapangan sudah diisikan secara otomatis pada panel ini.',
                    'sample' => [
                        'fields' => [
                            ['sel' => 'form[action*="tindak-lanjut/progress"] textarea[name="note"]', 'val' => 'Tim lapangan tiba di lokasi Samarinda, pemasangan pompa dan pengamanan perimeter berjalan lancar (Contoh Praktek).', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Unggah Bukti Penyelesaian (Syarat Wajib)',
                    'detail' => 'Klik Unggah Hasil pada kartu tiket, lampirkan maksimal 5 file foto/PDF bukti realisasi, isi waktu pelaksanaan serta catatan lapangan, lalu klik Kirim Bukti & Ajukan Konfirmasi Pemohon.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('tindak_lanjut') ? route('panel.tindak-lanjut', ['tab' => 'tugas']) : null,
                    'selector' => '#proof-gate-section',
                    'hint' => 'Contoh file foto realisasi dan catatan lapangan sudah disiapkan pada panel bukti agar tombol kirim aktif (bisa di-Pratinjau Dokumen).',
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
                    'title' => 'Bantu Audit Tab Insiden Baru Pemohon',
                    'detail' => 'Buka tab Audit Insiden Baru Pemohon untuk meninjau laporan warga lengkap dengan lampiran bukti serta peta lokasi sebelum dilakukan verifikasi.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('tindak_lanjut') ? route('panel.tindak-lanjut', ['tab' => 'audit_insiden']) : null,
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
            'tips' => 'Sistem menerapkan Proof Guardrail ketat: tiket tidak dapat diajukan ke tahap Menunggu Konfirmasi Pemohon tanpa minimal 1 file bukti penyelesaian dan catatan lapangan.',
        ],
        [
            'id' => 'admin',
            'module' => 'pengaturan',
            'badge' => 'Tugas Admin Sistem',
            'title' => 'Pengaturan AI Sari, Unit, User & Audit Trail',
            'role' => 'Admin Sistem',
            'icon' => 'fa-solid fa-sliders',
            'summary' => 'Kelola kebijakan penolakan massal Perlu Dipertimbangkan dari AI Sari, unit organisasi & kategori layanan, manajemen user & hak akses, serta pantau Audit Trail sistem.',
            'target_label' => 'Buka Pengaturan Sistem',
            'target_url' => $canOpenModule('pengaturan') ? route('panel.pengaturan', ['tab' => 'pertimbangan']) : null,
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Kelola Kebijakan "Perlu Dipertimbangkan" di Pengaturan',
                    'detail' => 'Admin membuka Pengaturan Sistem -> tab AI Sari & Pertimbangan. Secara default sistem menandai item belum terverifikasi sebagai Perlu Dipertimbangkan. Klik Tolak Semua yang Perlu Pertimbangan untuk menolak seluruh antrean bertanda tersebut secara serentak.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('pengaturan') ? route('panel.pengaturan', ['tab' => 'pertimbangan']) : null,
                    'selector' => '#ai_review_default_status, #pengaturan-reject-all-consideration-btn',
                    'hint' => 'Anda telah diarahkan ke tab AI Sari & Pertimbangan. Tinjau antrean bertanda Perlu Dipertimbangkan dan kebijakan default sistem.',
                ],
                [
                    'title' => 'Kelola Unit Organisasi & Kategori Layanan',
                    'detail' => 'Gunakan tab Unit Organisasi dan Kategori Layanan (dilengkapi pencarian, modal slide kanan, & paginasi > 4 baris) untuk mengatur bidang kerja pelaksana ULin.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('pengaturan') ? route('panel.pengaturan', ['tab' => 'unit']) : null,
                    'selector' => '#pengaturan-section-tabs',
                    'hint' => 'Anda berada di tab Unit Organisasi. Gunakan tombol Tambah Unit atau pencarian di sebelah kanan untuk mencobanya.',
                ],
                [
                    'title' => 'Kelola Akun User & Matriks Hak Akses',
                    'detail' => 'Buka menu Manajemen User untuk menambah/mengedit akun unit kerja, atau Manajemen Akses untuk mengatur modul tiap peran.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('users') ? route('panel.users') : null,
                    'selector' => '#open-create-user-drawer, #user-search-input',
                    'hint' => 'Anda telah diarahkan ke Manajemen User. Contoh filter pencarian terisi di kolom cari atau klik Tambah User Baru.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#user-search-input', 'val' => 'Dina', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Pantau Riwayat Lengkap pada Audit Trail',
                    'detail' => 'Gunakan menu Audit Trail untuk mengaudit seluruh log perubahan status, unggah bukti, serta keputusan triase dan persetujuan.',
                    'trigger' => 'navigate',
                    'url' => $canOpenModule('audit') ? route('panel.audit-trail') : null,
                    'selector' => 'form input[type="text"], table, main',
                    'hint' => 'Seluruh jejak audit sistem tampil berurutan di halaman Audit Trail.',
                ],
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Jika ingin menolak sekaligus semua pengajuan/laporan yang bertanda "Perlu Dipertimbangkan" oleh AI Sari, menu mana yang digunakan Admin?',
                'options' => [
                    ['label' => 'Pengaturan Sistem -> tab AI Sari & Pertimbangan -> tombol "Tolak Semua yang Perlu Pertimbangan".', 'correct' => true],
                    ['label' => 'Hapus akun Pemohon secara manual di Manajemen User.', 'correct' => false],
                ],
                'feedback_ok' => 'Tepat! Admin cukup memakai aksi massal pada tab AI Sari & Pertimbangan di Pengaturan Sistem.',
                'feedback_err' => 'Kurang tepat. Buka Pengaturan Sistem -> tab AI Sari & Pertimbangan.',
            ],
            'tips' => 'Pada tab Tampilan & Suara di Pengaturan Sistem, Admin dapat menguji pengisi suara dan kecepatan bicara TTS menggunakan tombol Dengarkan sebelum menyimpannya.',
        ],
        [
            'id' => 'asisten',
            'badge' => 'Asisten Sari & Aksesibilitas',
            'title' => 'Asisten Chat Sari & Pengaturan Suara TTS',
            'role' => 'Semua Pengguna Aktif',
            'icon' => 'fa-solid fa-wand-magic-sparkles',
            'summary' => 'Gunakan Asisten Chat Sari pada Peralatan ULin untuk menavigasi menu, mencari tugas aktif, serta atur suara Text-to-Speech (TTS) & aksesibilitas khusus akun Anda.',
            'target_label' => null,
            'target_url' => null,
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Gunakan Asisten Chat Sari (Peralatan ULin)',
                    'detail' => 'Klik Peralatan ULin di pojok kanan bawah -> Asisten Chat ULin. Klik Pertanyaan Cepat di sisi kiri untuk menanyakan informasi sistem atau perintah navigasi; klik daftar tugas untuk berpindah halaman dengan asisten tetap terbuka.',
                    'trigger' => 'open_asisten',
                    'url' => null,
                    'selector' => '#asisten-ulin-input, #asisten-quick-toggle',
                    'hint' => 'Panel Asisten Sari sudah dibuka beserta contoh pertanyaan ("Info insiden aktif di Samarinda hari ini") pada kolom ketik. Tekan Enter atau Kirim untuk mencobanya.',
                    'sample' => [
                        'fields' => [
                            ['sel' => '#asisten-ulin-input', 'val' => 'Info insiden aktif di Samarinda hari ini', 'onlyIfEmpty' => true],
                        ],
                    ],
                ],
                [
                    'title' => 'Aktifkan Suara TTS & Mode Aksesibilitas per Akun',
                    'detail' => 'Di menu Peralatan ULin -> Aksesibilitas, nyalakan Text-to-Speech, Pembaca Layar (Bacakan Halaman), Select to Speak, atau atur ukuran teks/kontras. Pengaturan ini tersimpan khusus per akun pengguna.',
                    'trigger' => 'open_a11y',
                    'url' => null,
                    'selector' => '#ulin-a11y-speak',
                    'hint' => 'Panel Aksesibilitas sudah dibuka! Coba klik tombol Bacakan Halaman yang disorot untuk mencoba suara TTS secara langsung.',
                ],
            ],
            'sim' => [
                'question' => 'Simulasi Praktik: Apakah perubahan ukuran teks, kontras, dan suara TTS di panel Aksesibilitas memengaruhi tampilan akun pengguna lain?',
                'options' => [
                    ['label' => 'Tidak; pengaturan aksesibilitas dipersonalisasi khusus per akun pengguna.', 'correct' => true],
                    ['label' => 'Ya, langsung mengubah tampilan semua akun di server.', 'correct' => false],
                ],
                'feedback_ok' => 'Benar! Setiap perubahan aksesibilitas tersimpan khusus per akun masing-masing.',
                'feedback_err' => 'Kurang tepat. Aksesibilitas dipersonalisasi per akun sehingga tidak mengganggu akun lain.',
            ],
            'tips' => 'Anda selalu dapat membuka ulang Asisten Sari, Panduan, maupun Aksesibilitas dari tombol mengambang Peralatan ULin di pojok kanan bawah di setiap halaman.',
        ],
    ];

    $allowedSectionIdsByRole = match ($canonicalRole) {
        'guest' => ['tamu', 'asisten'],
        'requester' => ['pemohon', 'asisten'],
        'dispatcher' => ['posko', 'asisten'],
        'approver_l1', 'approver_l2' => ['pimpinan', 'asisten'],
        'executor' => ['petugas', 'asisten'],
        'super_admin' => ['admin', 'asisten'],
        default => ['asisten'],
    };

    $guideSections = array_values(array_filter(
        $allGuideSections,
        static function (array $section) use ($allowedSectionIdsByRole, $canOpenModule): bool {
            if (! in_array($section['id'], $allowedSectionIdsByRole, true)) {
                return false;
            }
            if (! empty($section['module']) && ! $canOpenModule((string) $section['module'])) {
                return false;
            }

            return true;
        }
    ));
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
                <span data-panduan-progress-text>Progres Praktek: 0 / 26 Langkah selesai</span>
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
