# ULin — Unit Layanan Insiden dan Notifikasi

> AXIS 2026 | Frontend Development Competition | GALAKSI 2026

**Kategori:** B (Organizational Management & Governance)

**Tim:** Oryphem

**Perguruan Tinggi:** Politeknik Negeri Samarinda

**Status proyek:** Siap dinilai

## 1. Ringkasan Proyek

**ULin (Unit Layanan Insiden dan Notifikasi)** adalah pusat kendali administrasi dan koordinasi layanan untuk membantu **masyarakat terdampak bencana atau insiden darurat** beserta unit layanan terkait—seperti banjir, kabut asap, gempa bumi, gangguan fasilitas, hingga kebutuhan bantuan logistik dan dukungan administratif/akademik. Pada situasi darurat, masyarakat dan pengelola posko sering menghadapi pelaporan kejadian ganda yang tidak terverifikasi, permohonan bantuan yang lambat terarah ke unit penanggung jawab, persetujuan berjenjang yang tidak terlacak, serta tidak adanya verifikasi apakah bantuan benar-benar telah diterima oleh pemohon. ULin hadir sebagai platform koordinasi layanan darurat (bukan pengganti pertolongan medis/evakuasi fisik) agar setiap permohonan masyarakat ditangani cepat, terukur, dan akuntabel.

ULin memisahkan secara tegas laporan kejadian yang masih menunggu verifikasi (`IncidentReport`), insiden/bencana resmi terverifikasi (`Incident`), dan permohonan layanan individual (`Ticket`) untuk **enam peran utama**: Pemohon (Masyarakat), Operator Posko, Kepala Unit (Tahap 1), Pimpinan (Tahap 2), Petugas Lapangan, dan Admin Sistem. Dengan alur terstruktur mulai dari pengajuan multi-langkah, ruang kerja **Verifikasi & Triase**, matriks persetujuan dan SLA dinamis, papan Kanban tindak lanjut, bukti penyelesaian berversi, hingga verifikasi hasil oleh pemohon, ULin mendukung tata kelola layanan darurat bagi masyarakat yang transparan dan selaras dengan **SDG 4, SDG 11, SDG 13, dan SDG 16**.

## 2. Kategori Studi Kasus

- **A. Business & Enterprise Digitalization:** digitalisasi proses bisnis, produk, transaksi, dan persediaan.
- **B. Organizational Management & Governance:** pengajuan layanan, persetujuan, dan pemantauan administrasi organisasi.
- **C. Collaborative Digital Enterprise Platform:** manajemen proyek, kolaborasi, pembagian tugas, dan ringkasan aktivitas.

**Kategori terpilih:** **B. Organizational Management & Governance** — ULin secara langsung menangani siklus pengajuan layanan darurat oleh pemohon, verifikasi dan triase kejadian oleh Operator Posko, persetujuan berjenjang (Kepala Unit L1 dan Pimpinan L2) berdasarkan matriks kewenangan yang dapat dikonfigurasi, penugasan petugas lapangan lintas unit, pemantauan batas waktu layanan (SLA) otomatis, hingga jejak audit (*audit trail*) menyeluruh di lingkungan organisasi/institusi.

## 3. Fitur Utama

| No. | Fitur | Peran pengguna | Keterangan |
| --- | --- | --- | --- |
| 1 | Navigasi berbasis peran & Dashboard | Seluruh peran | Sidebar ekspreso (*Warm Institutional Command Center*) yang dikelompokkan per kebutuhan peran serta dashboard KPI dari database aktual |
| 2 | Pengajuan multi-step & simpan draf | Pemohon, Kepala Unit, Petugas | Formulir 3 langkah (pilih insiden aktif/lapor kejadian baru, form dinamis per kategori & peta lokasi, ringkasan & lampiran) dengan draf tersimpan di database |
| 3 | Ruang kerja Verifikasi & Triase | Operator Posko | Verifikasi awal laporan kejadian (buat insiden baru, tautkan ke insiden aktif guna cegah duplikasi, minta kelengkapan info, atau nyatakan tidak valid), tetapkan urgensi final, dan routing unit |
| 4 | Persetujuan berjenjang & penugasan | Kepala Unit, Pimpinan, Operator Posko | Matriks persetujuan L1/L2 dinamis per kategori, urgensi, dan unit; aksi Setujui, Minta Revisi (mempertahankan riwayat lama), atau Tolak wajib alasan; serta penugasan petugas unit |
| 5 | Papan Kanban Tindak Lanjut & bukti | Petugas Lapangan | Kanban 5 kolom (*Menunggu Penugasan, Siap Dikerjakan, Sedang Dikerjakan, Menunggu Konfirmasi, Perlu Perbaikan*) dengan klaim atomik, laporan kendala, ajuan pengalihan unit, dan unggah bukti berversi |
| 6 | Pelacakan 7 tahap & konfirmasi akhir | Pemohon & pihak berwenang | Pelacakan progres real-time, komunikasi tiket, pratinjau lampiran/bukti privat terotorisasi, serta konfirmasi selesai atau sanggahan hasil oleh pemohon |
| 7 | Peta Respons interaktif | Seluruh peran sesuai cakupan | Peta Leaflet/OpenStreetMap yang membedakan titik insiden dan permohonan dengan filter insiden, urgensi, status, unit, dan mode layar penuh |
| 8 | Laporan, Audit Trail, Notifikasi & SLA | Seluruh peran sesuai izin | Laporan terfilter & ekspor CSV aman, log audit lengkap, riwayat notifikasi + polling hemat daya, dan penjadwal SLA otomatis (`ulin:process-sla`) |
| 9 | Peralatan ULin: Asisten, Avatar Sari & Aksesibilitas | Seluruh pengguna | Asisten ULin terhubung ke API backend untuk status tiket aktual (terotorisasi), Avatar Sari (Live2D), TTS dengan tombol berhenti, pembesaran teks, kontras, dan navigasi keyboard |

## 4. Teknologi yang Digunakan

- **Teknologi frontend:** Laravel Blade Templates, Tailwind CSS 4 (`@tailwindcss/vite` `^4.0.0`), Vanilla JavaScript, Vite (`^8.0.0`), Leaflet (`^1.9.4`) / OpenStreetMap, Font Awesome Free (`^7.3.1`), tipografi **Plus Jakarta Sans** & **DM Serif Display**.
- **Teknologi backend & database:** PHP (`^8.3`, dijalankan pada PHP `8.4.29`), Laravel Framework (`^13.17`), MySQL (basis data operasional), Redis (sesi/cache sesuai konfigurasi environment), Laravel Policies & Scheduler, Pest PHP (`^5.5`), dan Laravel Pint (`^1.27`).
- **Sumber data:** Database relasional MySQL aktual via Eloquent ORM serta seeder simulasi khusus (`UlinDemoSeeder`) untuk lingkungan pengembangan/demo yang terisolasi dari production (`ULIN_DEMO_MODE`, `ULIN_AUTO_SEED`).
- **Hosting / Deployment:** Shared hosting (deployment SSH/`rsync`) dengan lingkungan container Docker untuk pengembangan lokal.

## 5. Alur Pengguna

1. **Masuk Sistem:** Pengguna masuk melalui `/panel/login` menggunakan autentikasi Laravel berbasis sesi dengan proteksi *rate limiting* dan pemeriksaan status aktif pengguna.
2. **Pengajuan Layanan (`/panel/pengajuan`):** Pemohon memilih keterkaitan dengan insiden aktif atau melaporkan kejadian baru (status `PENDING_VERIFICATION`), mengisi kebutuhan layanan dan lokasi (manual atau pin peta), mengunggah lampiran pendukung, meninjau ringkasan, lalu mengirim (atau menyimpan draf).
3. **Verifikasi Awal & Triase (`/panel/verifikasi-triase`):** Operator Posko memeriksa laporan baru, mendeteksi potensi duplikasi, lalu memvalidasi menjadi `Incident` aktif atau mengaitkannya ke insiden yang sudah berjalan serta menetapkan urgensi final dan unit tujuan.
4. **Persetujuan Berjenjang (`/panel/persetujuan`):** Kepala Unit (Tahap 1) menilai kelayakan/kapasitas unit dan menugaskan petugas; Pimpinan (Tahap 2) memberikan persetujuan lanjutan apabila diwajibkan matriks.
5. **Pelaksanaan & Unggah Bukti (`/panel/tindak-lanjut`):** Petugas Lapangan mengklaim/memulai tugas pada papan Kanban, memperbarui progres atau kendala, lalu mengunggah bukti penyelesaian ke private storage (`VERIFICATION`).
6. **Verifikasi Akhir & Penutupan (`/panel/pelacakan/{code}`):** Pemohon memeriksa bukti penyelesaian dan memilih **Konfirmasi Selesai** (`CLOSED`) atau **Belum Sesuai / Sanggah** agar petugas melakukan perbaikan berversi.

Dokumentasi teknis lebih rinci tersedia pada [docs/business-workflow.md](docs/business-workflow.md), [docs/role-permissions.md](docs/role-permissions.md), [docs/database-design.md](docs/database-design.md), dan [docs/shared-hosting-notes.md](docs/shared-hosting-notes.md).

## 6. Menjalankan Karya

### Prasyarat Runtime
- **PHP:** `^8.3` (teruji pada `PHP 8.4.29`) dan Composer
- **Node.js & npm:** Node `v26.x` (untuk kompilasi aset Vite & Tailwind CSS 4)
- **Database:** MySQL (atau Docker Compose yang telah tersedia di repository)

### Langkah Instalasi & Menjalankan Secara Lokal

1. **Kloning repository dan masuk ke direktori proyek:**
   ```sh
   git clone https://github.com/b4its/ulin.git
   cd ulin
   ```
2. **Pasang dependensi PHP & JavaScript serta siapkan konfigurasi:**
   ```sh
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```
3. **Jalankan migrasi database, seeder simulasi demo, dan build aset:**
   ```sh
   php artisan migrate
   php artisan db:seed --class=UlinDemoSeeder
   npm run build
   ```
4. **Jalankan aplikasi dan scheduler (pengembangan lokal):**
   ```sh
   php artisan serve
   # Opsional untuk uji scheduler SLA lokal:
   php artisan ulin:process-sla
   ```
   *(Apabila menggunakan Docker lokal pada repository ini, jalankan kontainer lalu akses panel melalui port aplikasi yang terkonfigurasi.)*
5. **Menjalankan pengujian otomatis:**
   ```sh
   php artisan test
   ```

## 7. Pengujian Fungsional

Ringkasan verifikasi fungsional, keamanan P0, serta pengujian browser pada 9 ukuran viewport (`360px` s.d. `1920px`)—detail lengkap tercatat di [docs/testing-report.md](docs/testing-report.md):

| Skenario | Hasil yang diharapkan | Hasil aktual | Status |
| --- | --- | --- | --- |
| Buka menu utama & beranda | Beranda publik tampil; seluruh menu & API privat wajib autentikasi dan mengikuti izin role | Seluruh halaman privat mengarah ke `/panel/login` saat belum masuk; API mengembalikan `401` JSON; 6 menu role tampil sesuai izin | Lulus |
| Coba fitur utama end-to-end | Pengajuan multi-step, Verifikasi & Triase, Persetujuan L1/L2, Kanban Tindak Lanjut, bukti privat, konfirmasi/sanggah, Asisten ULin & SLA berjalan konsisten | **74/74 automated Pest tests (757 assertions)** lulus; alur pengajuan mobile hingga detail tiket `ULIN-2026-0004` berhasil pada browser nyata | Lulus |
| Navigasi papan ketik & aksesibilitas | Skip link, focus indicator, modal focus trap, TTS dengan tombol berhenti, dan kontrol ukuran teks bekerja | Kontrol aksesibilitas Peralatan ULin teruji pada test suite (11 skenario konfigurasi & A11y) dan berfungsi di antarmuka tanpa error konsol | Lulus |
| Tampilan mobile & tablet | Antarmuka responsif tanpa horizontal scroll pada ponsel dan tablet landscape | **47/47 checks** pada Chromium Headless across 9 viewport (`360x800` s.d. `1920x1080`) mencatat 0 horizontal overflow, 0 page error, dan 0 console error | Lulus |

## 8. Tautan Karya

- **Website yang sudah di-deploy:** [Isi URL deploy produksi/demo jika tersedia]
- **Repository source code:** https://github.com/b4its/ulin
- **Video demo (maksimal 3 menit):** [Isi tautan video demo maksimal 3 menit]
- **Dokumen ringkasan PDF (3 sampai 5 halaman):** [Isi tautan atau nama berkas PDF ringkasan]

Pastikan seluruh tautan dapat diakses oleh dewan juri selama penjurian.

## 9. Akun Demonstrasi untuk Juri

ULin menerapkan autentikasi berbasis peran penuh untuk enam profil pengguna (**Pemohon**, **Operator Posko**, **Kepala Unit (Tahap 1)**, **Pimpinan (Tahap 2)**, **Petugas Lapangan**, dan **Admin Sistem**) yang diisolasi ke mode demo melalui konfigurasi `ULIN_DEMO_MODE` (`ULIN_DEMO_MODE=false` pada production).

**Sesuai kebijakan keamanan dan ketentuan lomba, kredensial akun demonstrasi dikirimkan melalui kanal pengumpulan resmi atau jalur privat panitia, bukan dicantumkan di README publik ini.**

## 10. Tim Pengembang

- **[Nama Anggota 1]** — [Peran di Tim]
- **[Nama Anggota 2]** — [Peran di Tim]
- **[Nama Anggota 3]** — [Peran di Tim]

*(Cantumkan nama anggota yang menyetujui publikasi tanpa menyertakan NIM, nomor telepon, atau data identitas pribadi.)*

## 11. Lisensi dan Atribusi

- **Lisensi Proyek:** Perangkat lunak ini menggunakan dasar framework berlisensi [MIT License](https://opensource.org/licenses/MIT) sesuai `composer.json`.
- **Atribusi Library & Sumber Pihak Ketiga:**
  - [Laravel Framework](https://laravel.com/) (`laravel/framework`, MIT) & [Pest PHP](https://pestphp.com/) (`pestphp/pest`, MIT)
  - [Tailwind CSS](https://tailwindcss.com/) (`^4.0.0`, MIT) & [Vite](https://vite.dev/) (`^8.0.0`, MIT)
  - [Leaflet](https://leafletjs.com/) (`^1.9.4`, BSD-2-Clause) & data peta dari kontributor [OpenStreetMap](https://www.openstreetmap.org/copyright) (ODbL)
  - [Font Awesome Free](https://fontawesome.com/) (`^7.3.1`, ikon CC BY 4.0 / font SIL OFL 1.1 / kode MIT)
  - Tipografi **Plus Jakarta Sans** dan **DM Serif Display** (SIL Open Font License 1.1)
  - Aset avatar Live2D **Sari** yang tersedia pada direktori aset lokal aplikasi.

---

**AXIS 2026**  
*Where Innovation Meets Web Technology.*
