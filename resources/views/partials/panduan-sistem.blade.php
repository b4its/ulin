@php
    $isPanelView = (bool) ($inPanel ?? false);
    $isCompactGuide = (bool) ($compact ?? false);
    $activeUser = \App\Support\UlinAuthService::activeUser();
    $isAuth = $activeUser !== null;
    $activeRoleKey = (string) ($activeUser['role_key'] ?? '');
    $canOpenModule = static fn (string $module): bool => $isAuth && \App\Support\UlinAuthService::canAccess($activeRoleKey, $module);
    $guideSections = [
        [
            'id' => 'tamu',
            'badge' => 'Bagian 1 · Publik / Tamu',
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
                ],
                [
                    'title' => 'Isi Nama Lengkap Pelapor',
                    'detail' => 'Ketik nama lengkap Anda pada kolom identitas. Sistem ULin akan membuatkan email, kata sandi, dan akun Pemohon secara otomatis setelah laporan dikirim.',
                ],
                [
                    'title' => 'Pilih Jenis Pelaporan (Mode A atau Mode B)',
                    'detail' => 'Pilih A. Insiden yang Sedang Terjadi untuk mengajukan bantuan pada bencana aktif resmi, atau B. Laporkan Kejadian Baru untuk melaporkan peristiwa baru agar diaudit Posko.',
                ],
                [
                    'title' => 'Tandai Titik Peta Samarinda & Unggah Bukti',
                    'detail' => 'Cari nama jalan/kelurahan atau klik langsung di peta Kota Samarinda (nama lokasi otomatis terisi), lalu unggah foto JPG/PNG/WEBP atau dokumen PDF sebagai bukti pendukung.',
                ],
                [
                    'title' => 'Pratinjau Data & Lampiran Sebelum Mengirim',
                    'detail' => 'Klik Kirim Laporan, lalu periksa ringkasan pada jendela Pratinjau Data Laporan Anda. Klik Lihat Dokumen di baris Lampiran Bukti untuk memastikan file terbaca di bawahnya, lalu tekan Konfirmasi & Kirim.',
                ],
            ],
            'tips' => 'Gunakan foto kondisi lapangan asli agar pemeriksaan otomatis Asisten AI Sari langsung menyatakan dokumen sesuai dan tidak tertahan pada status Perlu Dipertimbangkan.',
        ],
        [
            'id' => 'pemohon',
            'badge' => 'Bagian 2 · Pemohon',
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
                ],
                [
                    'title' => 'Tentukan Kategori, Urgensi & Lokasi',
                    'detail' => 'Pilih kategori layanan (mis. Sarana & Prasarana, Kesehatan & Logistik, atau Dispensasi), tentukan tingkat urgensi (Kritis, Tinggi, Sedang, Rendah), isi rincian kebutuhan, lalu tandai titik lokasi di peta.',
                ],
                [
                    'title' => 'Unggah Dokumen & Cek Pratinjau',
                    'detail' => 'Unggah berkas bukti pendukung (JPG/PNG/WEBP/PDF maks. 5MB), simpan draf sewaktu-waktu bila belum selesai, lalu tekan Kirim Permohonan Sekarang untuk meninjau ringkasan serta pratinjau file dan peta.',
                ],
                [
                    'title' => 'Pemeriksaan Otomatis Dokumen oleh AI Sari',
                    'detail' => 'Saat dikirim, AI Agent Sari memeriksa kesesuaian dokumen/gambar Anda. Jika sesuai, permohonan berlabel Lolos Cek AI Sari dan langsung lanjut ke tahap persetujuan; jika belum sesuai atau kosong, ditandai Perlu Dipertimbangkan.',
                ],
                [
                    'title' => 'Lacak 7 Tahap & Konfirmasi Selesai',
                    'detail' => 'Pantau progres 7 tahap pada menu Pelacakan Permohonan. Jika status Menunggu Konfirmasi Hasil, periksa foto realisasi petugas lalu klik Konfirmasi Selesai atau ajukan Perbaikan jika hasil belum sesuai.',
                ],
            ],
            'tips' => 'Pada bagian Riwayat Laporan Insiden Anda, Anda dapat memantau apakah laporan kejadian baru masih menunggu audit Posko, sudah disahkan menjadi insiden aktif, atau membutuhkan informasi tambahan.',
        ],
        [
            'id' => 'posko',
            'badge' => 'Bagian 3 · Operator Posko',
            'title' => 'Audit Laporan Kejadian Baru & Triase Tiket',
            'role' => 'Operator Posko / Verifikator',
            'icon' => 'fa-solid fa-clipboard-question',
            'summary' => 'Operator Posko menyaring laporan kejadian masuk, mencegah insiden ganda, meninjau hasil cek AI Sari (Perlu Dipertimbangkan), serta meneruskan tiket ke unit teknis yang tepat.',
            'target_label' => 'Buka Verifikasi & Triase',
            'target_url' => $isAuth ? ($canOpenModule('verifikasi_triase') ? route('panel.verifikasi-triase') : null) : route('panel.login'),
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Tinjau Antrean Laporan Baru & Status AI Sari',
                    'detail' => 'Buka menu Verifikasi & Triase. Periksa laporan warga, perhatikan lencana Perlu Dipertimbangkan / Lolos Cek AI Sari, serta klik Pratinjau Bukti untuk memeriksa dokumen/foto pelapor.',
                ],
                [
                    'title' => 'Cegah Duplikasi & Tentukan Keputusan Verifikasi',
                    'detail' => 'Periksa kotak Kemungkinan Insiden Terkait, lalu pilih keputusan: Validasi & Buat Insiden Baru, Hubungkan ke Insiden Aktif, Minta Kelengkapan Informasi, atau Nyatakan Tidak Valid.',
                ],
                [
                    'title' => 'Aktifkan Siaran Insiden Resmi',
                    'detail' => 'Centang opsi siaran notifikasi saat memvalidasi kejadian baru agar seluruh pemohon di Samarinda dapat mengajukan bantuan di bawah insiden resmi tersebut.',
                ],
                [
                    'title' => 'Lakukan Triase & Routing Tiket ke Unit',
                    'detail' => 'Pindah ke tab Triase Tiket untuk meninjau permohonan yang tertahan (termasuk tiket bertanda Perlu Dipertimbangkan), sesuaikan tingkat urgensi dan unit pelaksana, lalu klik Teruskan ke Persetujuan.',
                ],
            ],
            'tips' => 'Keputusan Request Info akan mengembalikan laporan ke pemohon agar melengkapi bukti tanpa menghapus riwayat tiket atau membuat duplikat.',
        ],
        [
            'id' => 'pimpinan',
            'badge' => 'Bagian 4 · Kepala Unit & Pimpinan',
            'title' => 'Persetujuan Berjenjang & Pemantauan Peta Respons',
            'role' => 'Kepala Unit (Tahap 1) & Pimpinan (Tahap 2)',
            'icon' => 'fa-solid fa-check-double',
            'summary' => 'Tinjau kelayakan teknis dan persetujuan berjenjang melalui laci inspeksi kanan serta pantau sebaran insiden bergetar sesuai tingkat bahaya pada Peta Respons Kota Samarinda.',
            'target_label' => 'Buka Persetujuan & Peta',
            'target_url' => $isAuth ? ($canOpenModule('persetujuan') ? route('panel.persetujuan') : null) : route('panel.login'),
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Filter Antrean Prioritas',
                    'detail' => 'Buka menu Persetujuan dan gunakan chip filter (Butuh Aksi Saya, Kritis, Mendekati Batas Waktu, Eskalasi Darurat) atau kolom pencarian kode tiket.',
                ],
                [
                    'title' => 'Buka Laci Inspeksi & Periksa Audit Insiden',
                    'detail' => 'Klik baris tiket untuk membuka panel inspeksi sebelah kanan. Tinjau tab Ringkasan & Aksi, peringatan AI Sari (jika ada), lampiran dokumen, serta linimasa riwayat.',
                ],
                [
                    'title' => 'Tetapkan Keputusan L1 atau L2',
                    'detail' => 'Pilih Setujui untuk meneruskan ke tahap pimpinan/penugasan unit, Minta Revisi jika pemohon harus melengkapi data, atau Tolak (wajib menyertakan catatan alasan).',
                ],
                [
                    'title' => 'Pantau Sebaran Darurat di Peta Respons',
                    'detail' => 'Buka menu Peta Respons untuk memantau titik lokasi permohonan aktif se-Kota Samarinda. Titik dengan tingkat bahaya lebih tinggi menampilkan getaran dan penanda status lebih cepat.',
                ],
            ],
            'tips' => 'Untuk urgensi Rendah pada kategori tertentu seperti Dispensasi, persetujuan dapat langsung melompati Tahap 2 menuju penugasan unit setelah disetujui Kepala Unit.',
        ],
        [
            'id' => 'petugas',
            'badge' => 'Bagian 5 · Petugas Lapangan',
            'title' => 'Eksekusi Lapangan, Bukti Realisasi & Audit Kejadian',
            'role' => 'Petugas Lapangan Unit Teknis',
            'icon' => 'fa-solid fa-helmet-safety',
            'summary' => 'Kelola papan tugas Kanban unit kerja, laporkan kendala di lapangan, unggah foto/PDF hasil pekerjaan nyata, dan bantu audit laporan kejadian baru dari pemohon.',
            'target_label' => 'Buka Tindak Lanjut',
            'target_url' => $isAuth ? ($canOpenModule('tindak_lanjut') ? route('panel.tindak-lanjut') : null) : route('panel.login'),
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Ambil & Mulai Tugas pada Papan Kanban',
                    'detail' => 'Di menu Tindak Lanjut, buka kolom Siap Dikerjakan (atau Menunggu Penugasan) lalu klik Ambil & Mulai pada tiket unit Anda agar berpindah ke Sedang Dikerjakan.',
                ],
                [
                    'title' => 'Catat Progres, Kendala, atau Minta Pengalihan Unit',
                    'detail' => 'Gunakan panel Pembaruan Progres & Kendala untuk mencatat kondisi lapangan secara berkala, atau ajukan Pengalihan Unit ke Posko apabila penanganan membutuhkan bidang kerja lain.',
                ],
                [
                    'title' => 'Unggah Bukti Penyelesaian (Syarat Wajib)',
                    'detail' => 'Klik Unggah Hasil pada kartu tiket, lampirkan maksimal 5 file foto/PDF bukti realisasi, isi waktu pelaksanaan serta catatan lapangan, lalu klik Kirim Bukti & Ajukan Konfirmasi Pemohon.',
                ],
                [
                    'title' => 'Bantu Audit Tab Insiden Baru Pemohon',
                    'detail' => 'Buka tab Audit Insiden Baru Pemohon untuk meninjau laporan warga lengkap dengan lampiran bukti serta peta lokasi sebelum dilakukan verifikasi.',
                ],
            ],
            'tips' => 'Sistem menerapkan Proof Guardrail ketat: tiket tidak dapat diajukan ke tahap Menunggu Konfirmasi Pemohon tanpa minimal 1 file bukti penyelesaian dan catatan lapangan.',
        ],
        [
            'id' => 'admin_asisten',
            'badge' => 'Bagian 6 · Admin, AI Sari & Aksesibilitas',
            'title' => 'Pengaturan AI Sari, Asisten Chat & Suara TTS',
            'role' => 'Admin Sistem & Semua Pengguna',
            'icon' => 'fa-solid fa-sliders',
            'summary' => 'Kelola kebijakan penolakan massal Perlu Dipertimbangkan, unit & kategori layanan, Audit Trail, manfaatkan Asisten Chat Sari untuk tugas harian, dan aktifkan suara TTS.',
            'target_label' => 'Buka Pengaturan Sistem',
            'target_url' => $isAuth ? ($canOpenModule('pengaturan') ? route('panel.pengaturan') : null) : route('panel.login'),
            'open_laporkan' => false,
            'steps' => [
                [
                    'title' => 'Kelola Kebijakan "Perlu Dipertimbangkan" di Pengaturan',
                    'detail' => 'Admin membuka Pengaturan Sistem -> tab AI Sari & Pertimbangan. Secara default sistem menandai item belum terverifikasi sebagai Perlu Dipertimbangkan. Klik Tolak Semua yang Perlu Pertimbangan untuk menolak seluruh antrean bertanda tersebut secara serentak.',
                ],
                [
                    'title' => 'Kelola Unit, Kategori, User, Akses & Audit Trail',
                    'detail' => 'Gunakan tab Unit Organisasi dan Kategori Layanan (dilengkapi pencarian, modal slide kanan, & paginasi > 4 baris), Manajemen User/Akses, serta menu Audit Trail untuk meninjau riwayat lengkap.',
                ],
                [
                    'title' => 'Gunakan Asisten Chat Sari (Peralatan ULin)',
                    'detail' => 'Klik Peralatan ULin di pojok kanan bawah -> Asisten Chat ULin. Klik Pertanyaan Cepat di sisi kiri untuk menanyakan Tugas yang menunggu saya, Info insiden aktif, atau memerintahkan Buka peta respons; klik daftar tugas untuk berpindah halaman dengan asisten tetap terbuka.',
                ],
                [
                    'title' => 'Aktifkan Suara TTS & Mode Aksesibilitas per Akun',
                    'detail' => 'Di menu Peralatan ULin -> Aksesibilitas, nyalakan Text-to-Speech, Pembaca Layar (Bacakan Halaman), Select to Speak, atau atur ukuran teks/kontras. Pengaturan ini tersimpan khusus per akun pengguna.',
                ],
            ],
            'tips' => 'Pada tab Tampilan & Suara di Pengaturan Sistem, Admin dapat menguji pengisi suara dan kecepatan bicara TTS menggunakan tombol Dengarkan sebelum menyimpannya.',
        ],
    ];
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
                    Pilih peran atau bagian di bawah ini untuk melihat urutan langkah kerja yang jelas, mulai dari pelaporan darurat warga hingga audit dan pengaturan sistem.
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
            <p class="text-[11px] text-ulin-muted leading-snug">Pilih bagian untuk melihat langkah penggunaan sistem step by step.</p>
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
            <article data-panduan-panel="{{ $sec['id'] }}"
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

                    @if (! empty($sec['open_laporkan']))
                        <button type="button" data-open-laporkan-modal
                                class="shrink-0 inline-flex items-center justify-center gap-2 rounded-full border border-orange-500 bg-orange-500/10 hover:bg-orange-500 {{ $isCompactGuide ? 'px-3.5 py-1.5 text-[11px]' : 'px-5 py-2.5 text-xs' }} font-semibold text-orange-600 dark:text-orange-400 hover:text-[#FAF6F0] transition-colors cursor-pointer">
                            <i class="fa-solid fa-bullhorn"></i>
                            <span>{{ $sec['target_label'] }}</span>
                        </button>
                    @elseif (! empty($sec['target_url']))
                        <a href="{{ $sec['target_url'] }}"
                           class="shrink-0 inline-flex items-center justify-center gap-2 rounded-full bg-[#2E1E16] dark:bg-ulin-amber {{ $isCompactGuide ? 'px-3.5 py-1.5 text-[11px]' : 'px-5 py-2.5 text-xs' }} font-semibold text-[#FAF6F0] hover:opacity-90 transition-opacity">
                            <span>{{ $sec['target_label'] }}</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    @endif
                </div>

                {{-- Step by Step Ordered List --}}
                <ol class="grid grid-cols-1 {{ $isCompactGuide ? 'gap-2.5' : 'md:grid-cols-2 gap-4' }}">
                    @foreach ($sec['steps'] as $sIdx => $step)
                        <li class="rounded-2xl border border-ulin-border {{ $isCompactGuide ? 'bg-ulin-card p-3 gap-2.5' : 'bg-ulin-cream/70 p-4 sm:p-5 gap-3.5' }} flex items-start {{ ! $isCompactGuide && $loop->last && count($sec['steps']) % 2 === 1 ? 'md:col-span-2' : '' }}">
                            <span class="{{ $isCompactGuide ? 'w-6 h-6 text-[11px]' : 'w-8 h-8 text-xs' }} rounded-full bg-ulin-amber text-[#FAF6F0] font-bold flex items-center justify-center shrink-0 tabular-nums">
                                {{ $sIdx + 1 }}
                            </span>
                            <div class="space-y-0.5 min-w-0">
                                <h4 class="{{ $isCompactGuide ? 'text-xs' : 'text-sm' }} font-bold text-ulin-espresso">Langkah {{ $sIdx + 1 }}: {{ $step['title'] }}</h4>
                                <p class="{{ $isCompactGuide ? 'text-[11px]' : 'text-xs' }} text-ulin-muted leading-relaxed">{{ $step['detail'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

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
    document.querySelectorAll('[data-panduan-root]').forEach((root) => {
        const tabs = Array.from(root.querySelectorAll('[data-panduan-tab]'));
        const panels = Array.from(root.querySelectorAll('[data-panduan-panel]'));
        const showAllBtn = root.querySelector('[data-panduan-show-all]');
        const speakBtn = root.querySelector('[data-panduan-speak-active]');
        let showingAll = false;

        const activateTab = (id) => {
            showingAll = false;
            if (showAllBtn) showAllBtn.querySelector('span').textContent = 'Tampilkan Semua Bagian';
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
                const steps = Array.from(p.querySelectorAll('ol li')).map((li) => li.textContent?.replace(/\s+/g, ' ').trim()).join('. ');
                return `${heading}. ${summary}. ${steps}`;
            }).join(' ');
            if (textToRead && typeof window.ulinSpeakText === 'function') {
                window.ulinSpeakText(textToRead, null, { force: true, priority: true });
            }
        });
    });
});
</script>
@endpush
@endonce
