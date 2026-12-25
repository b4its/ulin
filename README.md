# ULin — Unit Layanan Insiden dan Notifikasi

> **AXIS 2026 (Application eXcellence in Information Systems) | Frontend Development Competition | GALAKSI 2026**  
> *"Where Innovation Meets Web Technology"*  
> **Kategori:** B — Organizational Management & Governance · **Tim:** Oryphem · **Perguruan Tinggi:** Politeknik Negeri Samarinda  
> **Website Produksi:** https://ulin.b4its.cloud · **Repository:** https://github.com/b4its/ulin

---

## 1. Ringkasan Proyek

**ULin (Unit Layanan Insiden dan Notifikasi)** adalah pusat kendali koordinasi layanan darurat dan manajemen insiden berbasis web untuk wilayah **Kota Samarinda, Kalimantan Timur**. Saat terjadi bencana atau kondisi genting seperti banjir, kabut asap, pohon tumbang, gangguan listrik/jaringan, maupun kebutuhan logistik, satu kejadian kerap melibatkan banyak instansi lintas kewenangan (BPBD, PUPR, Dinas Kesehatan, hingga kelurahan) [[1]](#12-sumber-rujukan-berita--kajian-permasalahan) [[2]](#12-sumber-rujukan-berita--kajian-permasalahan). Pemerintah Kota telah mengoperasikan layanan darurat **Samarinda Siaga 112**, namun pemberitaan resmi Pemkot Samarinda (13 Mei 2026) menyoroti perlunya pendataan terhadap OPD yang lambat merespons aduan [[3]](#12-sumber-rujukan-berita--kajian-permasalahan), sejalan dengan kajian akademik mengenai hambatan ego sektoral dan sinkronisasi koordinasi antar-OPD [[4]](#12-sumber-rujukan-berita--kajian-permasalahan).

ULin menjawab persoalan tersebut melalui pemisahan tegas tiga entitas data: **Laporan Kejadian Baru** (`IncidentReport`) yang wajib diaudit sebelum menjadi **Insiden Resmi Aktif** (`Incident`), serta **Permohonan Layanan** (`Ticket`) dengan alur persetujuan berjenjang, papan eksekusi Kanban 5 kolom, pelacakan 7 tahap, geospasial Kota Samarinda, serta bantuan **Asisten AI Sari** yang transparan. Tata kelola ini mendukung transparansi, keterlacakan SLA/batas waktu layanan, dan akuntabilitas publik sejalan dengan **SDG 4, SDG 11, SDG 13, dan SDG 16**.

---

## 2. Rumusan Masalah & Pendekatan Solusi

| No. | Permasalahan Nyata di Lapangan | Mekanisme Solusi pada Sistem ULin |
| --- | --- | --- |
| 1 | Kejadian yang sama dilaporkan berulang tanpa pemeriksaan sehingga memicu insiden dan tugas ganda. | **Operator Posko** mengaudit Laporan Kejadian (`RPT-*`) dengan opsi **Validasi Baru** atau **Kaitkan ke Insiden Aktif** agar laporan serupa terpusat pada satu insiden. |
| 2 | Permohonan warga sulit diarahkan ke unit teknis yang tepat dan tingkat urgensinya sering tidak seragam. | **Triase Posko** menetapkan unit tujuan serta urgensi final (*Kritis, Tinggi, Sedang, Rendah*) dibantu pemeriksaan awal kelengkapan dokumen dan deteksi visual oleh **AI Sari** beserta pratinjau transparansi 4-cek. |
| 3 | Status persetujuan, penanggung jawab, serta batas waktu layanan (SLA) lintas pimpinan sulit dipantau. | **Matriks persetujuan dinamis** (Tahap 1 Kepala Unit & Tahap 2 Pimpinan), **Audit Trail kronologis**, alasan keputusan per peran, dan pemantauan SLA otomatis (`ulin:process-sla`). |
| 4 | Penanganan dapat ditutup sepihak tanpa verifikasi bukti yang diperiksa oleh penerima layanan. | **Petugas Lapangan** wajib mengunggah bukti penyelesaian berversi ke penyimpanan privat; permohonan baru ditutup setelah dikonfirmasi atau disanggah oleh **Pemohon**. |

---

## 3. Kategori Studi Kasus & Target Pengguna (6 Peran Terisolasi)

### Kategori Terpilih
- **Kategori A:** Business & Enterprise Digitalization
- **Kategori B:** Organizational Management & Governance *(Kategori Terpilih)*
- **Kategori C:** Collaborative Digital Enterprise Platform

**Alasan Kategori B:** ULin mendigitalisasi tata kelola administrasi dan operasional layanan insiden dari hulu ke hilir: pelaporan publik tanpa login, audit laporan & pencegahan duplikasi insiden, matriks persetujuan berjenjang (*multi-level approval*), eksekusi tugas unit, pemantauan batas waktu layanan otomatis, hingga pelacakan transparan dan jejak audit kronologis.

### 6 Peran Terisolasi (*Separation of Duties*)

| Peran Pengguna | Kebutuhan Operasional Utama | Batasan Otorisasi & Modul Kunci |
| --- | --- | --- |
| **Masyarakat / Pemohon** (`pemohon`) | Melapor tanpa login (`/darurat`), mengajukan bantuan multi-langkah, memantau 7 tahap (`ULIN-*` & `RPT-*`), dan mengonfirmasi atau menyanggah hasil. | Hanya mengakses tiket & laporan miliknya sendiri; dilarang melihat data pemohon lain. |
| **Operator Posko** (`verifikator`) | Verifikasi laporan kejadian baru, mencegah duplikasi insiden, mengevaluasi saran AI Sari, dan merouting unit teknis. | Akses lintas unit untuk Verifikasi & Triase, Peta Respons, Persetujuan, Laporan, dan Audit Trail. |
| **Kepala Unit — Tahap 1** (`kepala_unit`) | Meninjau kesiapan teknis unitnya, menyetujui/minta revisi/menolak Tahap 1 dengan alasan wajib, serta menugaskan petugas lapangan. | Dibatasi pada tiket unit kerjanya; dicegah menyetujui permohonan yang dibuatnya sendiri (*anti self-approval*). |
| **Pimpinan — Tahap 2** (`pimpinan`) | Persetujuan strategis Tahap 2 untuk urgensi Tinggi/Kritis lintas unit, keputusan eskalasi darurat, dan laporan eksekutif. | Visibilitas lintas unit pada Persetujuan, Tindak Lanjut, Peta Respons, dan Laporan. |
| **Petugas Lapangan** (`executor` / `petugas`) | Mengklaim tugas pada Kanban 5 kolom, mencatat progres/kendala, mengajukan pengalihan unit, audit insiden, dan mengunggah bukti berversi. | Pengambilan tugas eksklusif terbatas pada unitnya; wajib mulai kerja sebelum unggah bukti (`VERIFICATION`). |
| **Admin Sistem** (`super_admin`) | Mengelola pengguna, unit organisasi, kategori layanan, matriks persetujuan, hak akses dinamis, siaran notifikasi, kebijakan AI Sari, dan pengaturan global. | Fokus tata kelola sistem & akses; tidak mencampuri keputusan persetujuan operasional unit. |

---

## 4. Fitur Utama & Rancangan Antarmuka

### Fitur Utama Aplikasi

| No. | Fitur & Rute | Cakupan Peran | Keterangan |
| --- | --- | --- | --- |
| 1 | **Beranda Publik (`/`), Cara Kerja & Pelaporan Publik (`/darurat`)** | Publik & Tamu | Modal interaktif **Cara Kerja ULin di Samarinda** berbasis animasi *step-by-step*, tombol **Laporkan** (slide-right drawer + pratinjau lampiran & peta), pembuatan akun Pemohon otomatis bagi pelapor baru dengan kartu kredensial interaktif yang dapat disalin atau diunduh sebagai **PNG**. |
| 2 | **Navigasi Berbasis Peran & Dashboard KPI (`/panel/dashboard`)** | Seluruh peran | Sidebar ekspreso adaptif dengan badge siaga aktif, skeleton anti-FOUC sebelum CSS siap, serta dashboard metrik aktual, beban unit, filter insiden, badge audit AI Sari, dan ekspor CSV terproteksi. |
| 3 | **Pengajuan Multi-Langkah & Simpan Draf (`/panel/pengajuan`)** | Pemohon & peran berwenang | Formulir pengajuan untuk insiden aktif maupun laporan kejadian baru dengan *searchable select*, *coordinate picker* Kota Samarinda, pratinjau lampiran, serta pemeriksaan kelengkapan dokumen dan pratinjau hasil cek AI Sari sebelum dikirim. |
| 4 | **Verifikasi & Triase (`/panel/verifikasi-triase`)** | Operator Posko, Pimpinan, Admin | Audit laporan kejadian baru (termasuk pratinjau file bukti), pencegahan duplikasi ke insiden aktif, penerimaan/penolakan saran urgensi awal AI Sari, serta routing ke unit teknis. |
| 5 | **Persetujuan Berjenjang (`/panel/persetujuan`)** | Kepala Unit (Tahap 1), Pimpinan (Tahap 2), Admin | Matriks persetujuan dinamis berdasarkan kategori, tingkat urgensi, dan unit; mendukung aksi Setujui, Minta Revisi (mempertahankan riwayat), Tolak dengan alasan wajib, dan penugasan petugas unit. |
| 6 | **Papan Kanban Tindak Lanjut (`/panel/tindak-lanjut`)** | Petugas Lapangan & pengawas | Kanban 5 kolom dengan klaim atomik, pelaporan progres/kendala, pengajuan pengalihan unit, audit insiden baru, serta unggah bukti penyelesaian berversi ke *private storage*. |
| 7 | **Pelacakan 7 Tahap & Detail `ULIN-*` / `RPT-*` (`/panel/pelacakan`)** | Pemohon & pihak terkait | Memantau seluruh status permohonan layanan (`ULIN-*`) maupun laporan kejadian (`RPT-*`) — termasuk yang ditolak/tidak valid beserta alasan lengkap dari peran penanggung jawab, linimasa 7 tahap, komentar diskusi, pratinjau berkas privat (`PrivateFileController`), serta konfirmasi selesai atau sanggahan hasil. |
| 8 | **Peta Respons Interaktif Kota Samarinda (`/panel/peta-respons`)** | Peran operasional & Admin | Terintegrasi **Google Maps API** (Maps JS, Places, Geocoding) dengan **fallback otomatis ke Leaflet & OpenStreetMap** apabila API Google tidak merespons; pembatasan viewport ke Kota Samarinda, filter urgensi/status, pencarian alamat, dan layar penuh. |
| 9 | **Asisten Chat Sari & Transparansi Audit AI Sari (`/panel/asisten-sari`)** | Seluruh peran (Tab *Pertimbangan* khusus pemeriksa & Admin) | Terhubung **Holver AI (`agnes-3.0-flash`)** dengan sesi chat privat terisolasi per akun, streaming SSE + riwayat multi-turn aman, Markdown + HTML terstruktur tersanitasi, *grounding* data audit pengguna, serta drawer **Pratinjau Transparansi Audit AI Sari** (4-cek, temuan visual vs bukti diharapkan, anti-spekulasi forensik, & *re-audit* langsung). |
| 10 | **Peralatan ULin, Aksesibilitas & Panduan Interaktif (`/panel/panduan`)** | Seluruh pengguna | Avatar Live2D **Sari**, **Text-to-Speech (Edge TTS)** ber-chunk dengan *pre-fetching* & kontrol putar/henti per pesan, personalisasi aksesibilitas per akun (skala font, kontras, suara, fokus keyboard), serta tur interaktif **Driver.js** sesuai peran masing-masing. |
| 11 | **Laporan, Audit Trail, Notifikasi & Administrasi CRUD** | Sesuai matriks izin | Notifikasi tersegmentasi per peran, Audit Trail kronologis lengkap dengan alasan keputusan peran, ekspor laporan, manajemen pengguna & hak akses dinamis (`/panel/manajemen-akses`), serta pengaturan global (`/panel/pengaturan`). |

### Alasan Pemilihan Desain UI/UX
- **Palet Institutional Warm Command Center (`#F7F3EE` Cream, `#2E1E16` Espresso, `#9E5A28` Amber):** Dirancang agar petugas posko dapat memantau layar dalam durasi panjang tanpa kelelahan mata, sekaligus menjaga kontras tinggi pada lencana urgensi (*Kritis, Tinggi, Sedang, Rendah*). Dukungan **Mode Gelap (`#18110D`)** tersedia konsisten di seluruh panel.
- **Tipografi Editorial & Fungsional (`DM Serif Display` + `Plus Jakarta Sans`):** `DM Serif Display` memberi karakter tegas pada judul beranda publik, sedangkan `Plus Jakarta Sans` menjamin keterbacaan angka KPI, tabel antrean, kode tiket, dan formulir operasional di desktop maupun seluler.
- **Minim Friksi & Inklusif:** Beranda publik langsung memfokuskan warga pada aksi **Laporkan** tanpa login, *slide-right drawer* menjaga konteks antrean tanpa berpindah halaman berulang, dan menu **Peralatan ULin** menyediakan aksesibilitas penuh bagi pengguna.

---

## 5. Petunjuk Mencoba Alur Utama & Akses Demo (Untuk Dewan Juri)

> **Website Produksi (Live Demo):** https://ulin.b4its.cloud  
> **Halaman Login Panel:** https://ulin.b4its.cloud/panel/login

### A. Akses Akun Demo (6 Peran ULin)
Pada halaman `/panel/login`, daftar kartu **Akun Peran ULin** terkunci secara *default* demi keamanan. Untuk membuka daftar akun cepat (1-klik isi otomatis), masukkan **Kode Akses:**
- **Kode Akses Pembuka Akun Peran:** `AxisOryphemKeren12`

Atau masuk secara manual menggunakan kredensial masing-masing peran berikut:

| Peran | Nama | Email | Password |
| --- | --- | --- | --- |
| **Pemohon** | Dina Pratiwi | `dina@ulin.b4its.cloud` | `UlinPemohon2026!` |
| **Operator Posko** | Rina Mahendra | `rina@ulin.b4its.cloud` | `UlinVerifikator2026!` |
| **Kepala Unit (Tahap 1)** | Bapak Satria | `satria@ulin.b4its.cloud` | `UlinKepala2026!` |
| **Pimpinan (Tahap 2)** | Ibu Ratna | `ratna@ulin.b4its.cloud` | `UlinPimpinan2026!` |
| **Petugas Lapangan** | Arif Wibowo | `arif@ulin.b4its.cloud` | `UlinPetugas2026!` |
| **Admin Sistem** | Admin Sistem | `admin@ulin.b4its.cloud` | `UlinAdmin2026!` |

### B. Langkah Mencoba Alur Utama (End-to-End)
1. **Pelaporan Publik Tanpa Login (`/`):**  
   Buka https://ulin.b4its.cloud, klik **Cara Kerja** untuk animasi alur kerja, atau klik **Laporkan** (oranye) untuk mencoba pelaporan darurat tanpa akun. Isi nama, pilih koordinat peta Kota Samarinda, unggah foto/PDF bukti, lihat pratinjau + hasil cek AI Sari, lalu kirim. Sistem otomatis membuat akun Pemohon dan menampilkan kartu kredensial yang dapat disalin atau diunduh sebagai **PNG**.
2. **Pengajuan & Pratinjau Transparansi Audit AI Sari (Peran: Pemohon):**  
   Masuk ke `/panel/pengajuan` untuk mengajukan bantuan pada insiden aktif atau melaporkan kejadian baru. Klik **Pratinjau Audit AI Sari** untuk melihat 4 rincian pengecekan, temuan visual bukti, saran urgensi, serta status kesesuaian dokumen.
3. **Verifikasi Insiden & Triase (Peran: Operator Posko):**  
   Login sebagai **Operator Posko**, buka `/panel/verifikasi-triase` untuk mengaudit laporan kejadian baru (`RPT-*`), meninjau pertimbangan AI Sari (setujui/tolak saran AI), memvalidasi insiden menjadi aktif, dan merouting permohonan (`ULIN-*`) ke unit teknis.
4. **Persetujuan Berjenjang (Peran: Kepala Unit & Pimpinan):**  
   Login sebagai **Kepala Unit**, buka `/panel/persetujuan` untuk menyetujui, meminta revisi, atau menolak permohonan beserta alasan wajib. Untuk urgensi Tinggi/Kritis, lanjutkan login sebagai **Pimpinan** untuk persetujuan Tahap 2.
5. **Eksekusi Kanban & Peta Respons (Peran: Petugas Lapangan):**  
   Login sebagai **Petugas Lapangan**, buka `/panel/tindak-lanjut` untuk mengklaim tugas pada Kanban 5 kolom, memperbarui progres, dan mengunggah bukti penyelesaian ke penyimpanan privat. Pantau juga sebaran insiden di `/panel/peta-respons`.
6. **Pelacakan, Audit Trail, Asisten Sari & Panduan Interaktif:**  
   - Login kembali sebagai **Pemohon**, buka `/panel/pelacakan` dan `/panel/audit-trail` untuk melihat linimasa 7 tahap, status `RPT-*` maupun `ULIN-*` (termasuk alasan jika ditolak/direvisi), dan konfirmasi penyelesaian.  
   - Klik **Peralatan ULin** di pojok kanan bawah atau buka `/panel/asisten-sari` & `/panel/panduan` untuk mencoba chat AI Sari, fitur suara (Edge TTS), personalisasi aksesibilitas, dan tur praktik interaktif Driver.js sesuai peran.

---

## 6. Teknologi & Arsitektur Implementasi

| Lapisan Sistem | Teknologi & Library Terimplementasi | Peran Teknis pada Aplikasi ULin |
| --- | --- | --- |
| **Antarmuka (Frontend)** | Laravel Blade, Tailwind CSS 4 (`^4.0.0`), Vanilla JS ES Modules, Vite 8 (`^8.0.0`), Font Awesome 7 (`^7.3.1`), Driver.js (`^1.14.0`) | UI responsif lintas perangkat, anti-FOUC skeleton loader, drawer interaktif, Kanban aksi, dan tur panduan sesuai peran. |
| **Backend & Keamanan** | PHP `8.4` (`^8.3`), Laravel Framework `13` (`^13.17`), MySQL `8.4` / SQLite, Redis, Laravel Policies & Rate Limiter | Otorisasi 6 peran berbasis kebijakan akses, penguncian klaim tugas petugas, penyimpanan berkas privat, proteksi ekspor CSV, dan scheduler SLA (`ulin:process-sla`). |
| **Peta & Geospasial** | Google Maps JS API (Maps, Places, Geocoding) + Leaflet `1.9.4` & OpenStreetMap | Pemetaan sebaran insiden & picker koordinat dengan pembatasan viewport Kota Samarinda serta *fallback* otomatis ke Leaflet. |
| **Kecerdasan Buatan & Suara** | Holver AI (`agnes-3.0-flash`), `AiDocumentReviewService`, `EdgeTtsService`, Avatar Live2D Sari | Asisten Chat Sari multi-turn terisolasi per akun, audit dokumen & visual transparan (cache SHA-256 & kompresi 512px), serta pembacaan suara otomatis berbahasa Indonesia. |
| **Deployment & DevOps** | Shared Hosting (https://ulin.b4its.cloud) & Docker Compose (`Nginx`, `PHP 8.4`, `MySQL`, `Redis`, `phpMyAdmin`) | Berjalan optimal pada server produksi shared hosting dan mendukung pengembangan lokal terotomatisasi via `Makefile`. |

---

## 7. Menjalankan Karya Secara Lokal

### Prasyarat
- **Docker & Docker Compose** + **GNU Make** *(disarankan; sudah mencakup Nginx, PHP 8.4-FPM, MySQL 8.4, Redis, phpMyAdmin, dan Node/NPM sesuai [Makefile](Makefile))*
- Atau secara manual tanpa Docker: **PHP `^8.3`** (disarankan `8.4`), **Composer**, **Node.js & npm**, serta **MySQL/Redis**

### A. Menggunakan `Makefile` & Docker (Disarankan)

1. **Kloning repository dan siapkan `.env`:**
   ```sh
   git clone https://github.com/b4its/ulin.git
   cd ulin
   make env
   ```
   *(Opsional)* Isi `GOOGLE_MAPS_API_KEY` dan `HOLVERAI_API_KEY` di `.env` (jangan pernah meng-commit `.env`). Jika kosong, peta memakai Leaflet + OpenStreetMap dan Asisten ULin memakai respons deterministik database.
2. **Nyalakan seluruh stack Docker dan pasang dependensi awal:**
   ```sh
   make up
   make composer cmd="install"
   make npm cmd="install"
   make key
   make migrate
   make seed
   make build-assets
   ```
   *(Jika butuh reset database penuh beserta data awal: `make migrate-fresh`.)*
3. **Jalankan mode pengembangan (Vite HMR) atau cek informasi port:**
   ```sh
   make dev       # Jalankan Vite dev server (HMR)
   make info      # Lihat seluruh URL lokal, port, kredensial DB, dan versi runtime
   ```
4. **Akses layanan lokal** *(port default sesuai `.env.example` / `Makefile`, dapat diubah lewat `.env`)*:
   - **Web App:** `http://localhost:46636` (`APP_PORT`)
   - **phpMyAdmin:** `http://localhost:46487` (`PMA_PORT`)
   - **Vite Dev Server:** `http://localhost:33888` (`VITE_PORT`)
   - **MySQL Host:** `127.0.0.1:23135` (`DB_PORT`)
   - **Redis Cache:** `127.0.0.1:39475` (`REDIS_PORT`)

#### Referensi Lengkap Perintah `Makefile`

Jalankan `make` atau `make help` untuk melihat daftar perintah interaktif di terminal.

<details>
<summary><strong>1. Lifecycle & Manajemen Container</strong></summary>

| Perintah | Fungsi |
| --- | --- |
| `make help` | Tampilkan daftar lengkap seluruh perintah `Makefile` |
| `make env` | Salin `.env.example` menjadi `.env` bila belum ada |
| `make up` | Bangun & jalankan seluruh stack Docker (`Nginx`, `PHP 8.4`, `MySQL 8.4`, `Redis`, `phpMyAdmin`) di background |
| `make down` | Hentikan seluruh container (volume data MySQL & Redis tetap aman) |
| `make down-v` | Hentikan container **dan hapus seluruh volume database** *(destruktif)* |
| `make restart` | Restart seluruh service container |
| `make build` / `make rebuild` | Build ulang image container (`rebuild` tanpa cache) |
| `make status` / `make ps` | Tampilkan status container, healthcheck, dan port mapping |
| `make info` | Tampilkan ringkasan URL, port, kredensial database, dan versi software di container |

</details>

<details>
<summary><strong>2. Akses Shell & Database CLI</strong></summary>

| Perintah | Fungsi |
| --- | --- |
| `make shell-php` / `make shell` | Buka bash di container PHP sebagai developer (menyalakan stack otomatis bila mati) |
| `make shell-php-root` / `make root` | Buka bash di container PHP sebagai `root` |
| `make shell-db` | Buka bash di container MySQL |
| `make mysql` / `make db-cli` | Masuk langsung ke interactive MySQL CLI |
| `make shell-nginx` | Buka shell (`sh`) di container Nginx |
| `make shell-redis` / `make redis-cli` | Buka `redis-cli` di container Redis |

</details>

<details>
<summary><strong>3. Laravel, Composer, Database & NPM CLI</strong></summary>

| Perintah | Fungsi |
| --- | --- |
| `make artisan cmd="..."` / `make art cmd="..."` | Jalankan perintah `php artisan` di container *(contoh: `make art cmd="ulin:process-sla"`)* |
| `make composer cmd="..."` | Jalankan perintah Composer *(contoh: `make composer cmd="install"`)* |
| `make npm cmd="..."` | Jalankan perintah NPM *(contoh: `make npm cmd="install"`)* |
| `make dev` | Jalankan Vite development server (HMR) |
| `make build-assets` | Build aset frontend produksi (`npm run build`) |
| `make tinker` | Buka Laravel Interactive Tinker Shell |
| `make test` | Jalankan seluruh test suite (`php artisan test`) |
| `make migrate` | Jalankan migrasi database (`php artisan migrate`) |
| `make migrate-fresh` | Reset database dan jalankan ulang migrasi + seeder (`migrate:fresh --seed`) |
| `make migrate-rollback` | Rollback batch migrasi terakhir |
| `make seed` | Jalankan database seeder (`php artisan db:seed`) |
| `make key` | Generate application key (`php artisan key:generate`) |
| `make storage-link` | Buat symbolic link `public/storage` (`php artisan storage:link`) |
| `make clear` | Bersihkan seluruh cache Laravel (`php artisan optimize:clear`) |
| `make optimize` | Cache config, route, dan view untuk performa maksimal |
| `make perm` | Perbaiki permission direktori `storage` dan `bootstrap/cache` |

</details>

<details>
<summary><strong>4. Logs & Monitoring</strong></summary>

| Perintah | Fungsi |
| --- | --- |
| `make logs` | Pantau log realtime seluruh container |
| `make logs-php` / `make logs-app` | Pantau log container PHP-FPM |
| `make logs-nginx` | Pantau log container Nginx |
| `make logs-db` | Pantau log container MySQL |
| `make logs-redis` | Pantau log container Redis |
| `make logs-pma` | Pantau log container phpMyAdmin |

</details>

### B. Tanpa Docker (PHP Lokal)

```sh
git clone https://github.com/b4its/ulin.git
cd ulin
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=UlinDemoSeeder
npm run build
php artisan serve
```

Untuk menjalankan evaluasi SLA secara manual di lokal:
```sh
php artisan ulin:process-sla
# Atau via Makefile (Docker):
make art cmd="ulin:process-sla"
```

---

## 8. Pengujian & Kualitas Kode

Jalankan pemeriksaan gaya kode dan seluruh suite pengujian otomatis:

```sh
# Via Makefile (Docker):
make test
make build-assets
make art cmd="optimize:clear"

# Format & lint kode PHP (Laravel Pint) & build/test langsung:
./vendor/bin/pint --test
npm run build
APP_ENV=testing php artisan test
```

Ringkasan cakupan pengujian terbaru pada repository:
- **Laravel Pint:** `111 files` — **PASS**
- **Pest Automated Suite:** **105 passed (1.654 assertions)** mencakup:
  - **Keamanan P0:** proteksi rute privat, `401` JSON API, isolasi unit kerja L1/eksekutor, pencegahan *self-approval*, otorisasi *private file streaming*, dan *login rate limiting*.
  - **Alur bisnis penuh end-to-end:** pelaporan tamu `/darurat` & pembuatan akun Pemohon otomatis, audit insiden baru, verifikasi & triase Posko, pencegahan salah deteksi lintas-bencana & spekulasi forensik AI Sari, pratinjau transparansi & *re-audit* langsung, persetujuan L1/L2, Kanban Petugas, pelacakan `ULIN-*` & `RPT-*` beserta alasan status/penolakan dari tiap peran, serta SLA scheduler `ulin:process-sla`.
  - **Asisten Chat Sari:** isolasi sesi per user, *grounding* data audit pengguna, riwayat multi-turn panjang (>1.000 karakter) pada SSE streaming & JSON, sanitasi Markdown/HTML terstruktur, kontrol *out-of-scope/jailbreak*, serta caching chunk Edge TTS.
  - **Uji responsivitas & aksesibilitas antarmuka:** *zero-FOUC* skeleton, validasi form tanpa simpan data parsial, serta dukungan navigasi & TTS.

*(Laporan pengujian browser historis lintas 9 viewport juga terdokumentasi di [docs/testing-report.md](docs/testing-report.md), dan dokumentasi teknis lanjutan tersedia di [docs/business-workflow.md](docs/business-workflow.md), [docs/role-permissions.md](docs/role-permissions.md), [docs/database-design.md](docs/database-design.md), serta [docs/shared-hosting-notes.md](docs/shared-hosting-notes.md).)*

---

## 9. Tautan Karya, Desain Figma & Berkas Pengumpulan

| Komponen Rujukan | Tautan Resmi & Keterangan Akses Publik |
| --- | --- |
| **Website Produksi (Live Demo)** | https://ulin.b4its.cloud *(Aplikasi web aktif untuk pengujian langsung dewan juri)* |
| **Repositori Source Code GitHub** | https://github.com/b4its/ulin *(Kode sumber Laravel 13, Blade, Tailwind CSS 4, Vite & dokumentasi README)* |
| **Repositori Prototype Sistem & Frontend** | https://github.com/Rifsan/Ulin_prototype *(Oleh Ihsan Gunawan)* |
| **Desain UI/UX Figma ULin** | https://www.figma.com/design/QfpculOsAck5sqElzLD4sv/ULIN |
| **Desain Logo Resmi Figma ULin** | https://www.figma.com/design/ghxgOoO8Twe9lWSgWOvN8e/Untitled |
| **Folder Drive Pengumpulan Dokumen** | https://drive.google.com/drive/folders/1vKVrharyv4rtSlsDbwnMSIP4By8Ge2Og |
| **Folder Drive Lengkap & Video Demo** | https://drive.google.com/drive/folders/17lPnsq68B0ja7eScUAXqSAqkXOTgB6rF |
| **Link YouTube Video Demo** | https://www.youtube.com/watch?v=JdKA0uic0AA |
| **Dokumen Ringkasan PDF (Final)** | [Oryphem_ULin_Unit-Layanan-Insiden-Notifikasi_AXIS2026.pdf](submissions/dokumen/final/Oryphem_ULin_Unit-Layanan-Insiden-Notifikasi_AXIS2026.pdf) *(5 halaman)* |

---

## 10. Panduan Resmi AXIS 2026, Checklist Kesiapan & Lembar Informasi

<details>
<summary><strong>Panduan Lengkap Kompetisi AXIS 2026 (Profil, Ketentuan Teknis, Jadwal & Sistem Penilaian)</strong></summary>

### Profil, Sasaran & Ketentuan Teknis
- **Nama Kompetisi:** AXIS 2026 (*Application eXcellence in Information Systems*) — **Frontend Development Competition** (*GALAKSI 2026*).
- **Tagline:** *"Where Innovation Meets Web Technology"*.
- **Ketentuan Tim:** 2–4 mahasiswa aktif jenjang S1 dari perguruan tinggi yang sama (PTN/PTS se-Indonesia), 1 karya per tim, orisinal, dan mematuhi lisensi *open-source*.
- **Standar Minimum Website:**
  1. *Live Deployment* pada hosting publik yang dapat diakses dewan juri selama masa penjurian.
  2. *Fungsional Penuh* dari hulu ke hilir (bukan prototipe statis/mockup).
  3. Data contoh tersedia melalui JSON lokal, penyimpanan browser, atau API.
  4. Desain responsif desktop maupun *smartphone*, mendukung navigasi papan ketik (*visible focus*), serta formulir dengan pesan validasi & umpan balik jelas.

### Mekanisme Pengumpulan & Jadwal Pelaksanaan
- **Template Submission:** `github.com/axis-competition/submission-template`
- **Formulir Pendaftaran:** https://forms.gle/5QWPv4pqVaXKXz3i7
- **Formulir Pengumpulan:** https://forms.gle/z6LmuzqaYRqVUZaNA
- **Narahubung WhatsApp:** `+62 851-8107-9659`

| Tahapan Kegiatan | Jadwal Pelaksanaan |
| --- | --- |
| Publikasi Lomba Resmi | Jumat, 20 November 2026 |
| Pendaftaran Tim *(Diperpanjang)* | 20 November – 25 Desember 2026 |
| Pengembangan & Pengumpulan Karya *(Diperpanjang)* | 20 November – 25 Desember 2026, 23.59 WIB |
| Masa Penilaian | 26–27 Desember 2026 |
| Pengumuman Pemenang | Senin, 28 Desember 2026 |

### Sistem Penilaian (Total 100%)
| Aspek Evaluasi | Bobot | Kriteria Penilaian Utama |
| --- | --- | --- |
| **Fungsionalitas & Implementasi** | 35% | Keberhasilan alur utama, respons interaksi, validasi, dan kerapian kode. |
| **Analisis & Perancangan Sistem** | 30% | Kesesuaian kebutuhan pengguna, alur navigasi, dan rancangan layar. |
| **UI/UX dan Responsivitas** | 20% | Kemudahan penggunaan (*usability*), konsistensi desain antarmuka, kejelasan navigasi, dan adaptasi layout desktop & mobile. |
| **Inovasi, Manfaat & Kelayakan** | 15% | Orisinalitas gagasan pembeda, dampak nyata efisiensi kerja, potensi adopsi operasional, dan skalabilitas sistem. |

</details>

### Lampiran B: Checklist Kesiapan Pengumpulan

- [x] Tim terdiri atas 2 sampai 4 mahasiswa aktif jenjang S1 dari perguruan tinggi yang sama (4 mahasiswa Politeknik Negeri Samarinda).
- [x] Setiap anggota tim tidak terdaftar di tim lain pada kompetisi AXIS 2026.
- [x] Tim memilih satu kategori studi kasus yang sesuai (**Kategori B — Organizational Management & Governance**).
- [x] Website frontend dapat dijalankan di browser.
- [x] Fitur utama sistem berfungsi penuh dari awal hingga selesai (bukan prototipe statis).
- [x] Pengguna dapat menyelesaikan alur utama dengan data contoh.
- [x] Navigasi dapat digunakan dengan papan ketik dan fokus terlihat.
- [x] Tampilan website responsif dan nyaman digunakan pada desktop maupun *smartphone*.
- [x] Website telah dideploy online dan URL publik (`https://ulin.b4its.cloud`) dapat diakses tanpa hambatan.
- [x] Repositori GitHub bersifat publik dan mengikuti standar struktur pengumpulan.
- [x] Petunjuk untuk mencoba alur utama tersedia dalam `README.md`.
- [x] Dokumen ringkasan dalam format PDF berjumlah tepat 3 sampai 5 halaman (5 halaman: `Oryphem_ULin_Unit-Layanan-Insiden-Notifikasi_AXIS2026.pdf`).
- [x] Video demonstrasi berdurasi maksimal 3 menit dan link video dapat diputar secara publik/unlisted (`https://www.youtube.com/watch?v=JdKA0uic0AA`).
- [x] Seluruh tautan telah dicek dan dapat dibuka melalui mode Incognito / Private browser.

### Lampiran C: Lembar Informasi Tim dan Karya

```text
1.  Nama Tim                     : Oryphem
2.  Asal Perguruan Tinggi        : Politeknik Negeri Samarinda
3.  Nama Ketua Tim               : Baits Rika Saputra (NIM: 236651071)
4.  Nama Anggota 2               : Ihsan Gunawan (NIM: 236652029)
5.  Nama Anggota 3               : Syarifah Alsya Zahra (NIM: 246651040)
6.  Nama Anggota 4               : Fadilla Eka Putri (NIM: 246651041)
7.  Program Studi                : Teknik Informatika Multimedia
8.  Judul Karya                  : ULin: Unit Layanan Insiden dan Notifikasi
9.  Kategori Studi Kasus         : Kategori B — Organizational Management & Governance
10. Tautan Aplikasi (Live URL)   : https://ulin.b4its.cloud
11. Tautan Repositori GitHub     : https://github.com/b4its/ulin
12. Tautan Video Demonstrasi     : https://www.youtube.com/watch?v=JdKA0uic0AA
13. Langkah mencoba fitur utama  : Buka https://ulin.b4its.cloud -> uji tombol Laporkan tanpa login,
                                   atau login di /panel/login (kode akses akun cepat: AxisOryphemKeren12)
                                   untuk menguji alur 6 peran dari Pengajuan, Verifikasi & Triase +
                                   Transparansi Audit AI Sari, Persetujuan L1/L2, Kanban Tindak Lanjut,
                                   Peta Respons Samarinda, hingga Pelacakan 7 Tahap & Audit Trail.
14. Ringkasan Masalah & Solusi   : Koordinasi antar-OPD saat bencana di Kota Samarinda kerap terkendala
                                   laporan ganda, routing unit lambat, dan penutupan sepihak tanpa bukti.
                                   ULin memisahkan Laporan Kejadian Baru, Insiden Aktif, dan Permohonan
                                   Layanan dengan alur persetujuan 6 peran, Kanban, peta respons,
                                   pelacakan 7 tahap beserta alasan keputusan peran, dan AI Sari transparan.
15. Fitur Utama Aplikasi         :
    - Pelaporan Darurat Publik Tanpa Login & Pembuatan Akun Pemohon Otomatis (+ Kartu PNG)
    - Alur Kerja Terstruktur 6 Peran, Verifikasi Duplikasi Insiden & Persetujuan Berjenjang
    - Asisten Chat Sari & Pratinjau Transparansi Audit AI Sari (4-Cek + Re-Audit Langsung)
    - Peta Respons Interaktif Kota Samarinda (Google Maps API + Fallback Leaflet/OSM)
    - Pelacakan 7 Tahap (`ULIN-*` & `RPT-*`), Alasan Keputusan Role & Audit Trail Kronologis
    - Peralatan ULin: Avatar Live2D Sari, Edge TTS, Aksesibilitas Personal & Tur Driver.js
```

---

## 11. Tim Pengembang & Kontributor

**Tim Oryphem** — Program Studi **Teknik Informatika Multimedia**, **Politeknik Negeri Samarinda**:

| Peran Tim | Nama | NIM | Kontribusi Utama | Tautan |
| --- | --- | --- | --- | --- |
| **Ketua** | Baits Rika Saputra | `236651071` | Ketua Tim & Pengembang Aplikasi Utama | [GitHub (`b4its/ulin`)](https://github.com/b4its/ulin) |
| **Anggota 2** | Ihsan Gunawan | `236652029` | Perancang Prototype Sistem & Frontend | [Prototype (`Rifsan/Ulin_prototype`)](https://github.com/Rifsan/Ulin_prototype) |
| **Anggota 3** | Syarifah Alsya Zahra | `246651040` | UI/UX Design, Logo, Tester, Dokumen, Video & Editing | — |
| **Anggota 4** | Fadilla Eka Putri | `246651041` | UI/UX Design, Logo, Tester, Dokumen, Video & Editing | — |

---

## 12. Sumber Rujukan Berita & Kajian Permasalahan

1. **ANTARA News Kalimantan Timur (21 Juni 2026):** *BPBD Kota Samarinda perkuat mitigasi hadapi banjir dan longsor (koordinasi lintas instansi)*. https://kaltim.antaranews.com/berita/262831/bpbd-kota-samarinda-perkuat-mitigasi-hadapi-banjir-dan-longsor
2. **ANTARA News Kalimantan Timur (8 Desember 2025):** *Banjir dominasi catatan bencana Kaltim pada 2025 (kejadian hidrometeorologi)*. https://kaltim.antaranews.com/berita/252310/banjir-dominasi-catatan-bencana-kaltim-pada-2025
3. **Portal Resmi Kota Samarinda (13 Mei 2026):** *Sekda Samarinda Sambangi Relawan dan Operator di Balik Layar 112, Minta Data OPD yang Lambat Respons*. https://samarindakota.go.id/berita/pemkot/4c28cedb-b016-4fd7-a15e-823d448736df
4. **RRI Samarinda (9 Jan 2026) & Jurnal Ilmiah Layanan 112:** *Gunakan Layanan 112 Saat Hadapi Situasi Darurat* (`rri.co.id`) serta kajian koordinasi antar-OPD pada Jurnal Konstituen IPDN (`ejournal.ipdn.ac.id`) & eJournal FISIP UNMUL (`ejournal.ap.fisip-unmul.ac.id`).

---

## 13. Lisensi dan Atribusi

- **Lisensi Proyek:** [MIT License](https://opensource.org/licenses/MIT) sesuai `composer.json`.
- **Atribusi Library & Sumber Pihak Ketiga:**
  - [Laravel Framework](https://laravel.com/) (`laravel/framework`), [Laravel Pint](https://laravel.com/docs/pint), & [Pest PHP](https://pestphp.com/) (MIT)
  - [Tailwind CSS](https://tailwindcss.com/) (`^4.0.0`) & [Vite](https://vite.dev/) (`^8.0.0`) (MIT)
  - [Leaflet](https://leafletjs.com/) (`^1.9.4`, BSD-2-Clause), [OpenStreetMap](https://www.openstreetmap.org/copyright) (ODbL), dan Google Maps JavaScript API
  - [Driver.js](https://driverjs.com/) (`^1.14.0`, MIT) untuk tur panduan interaktif
  - [Font Awesome Free](https://fontawesome.com/) (`^7.3.1`, CC BY 4.0 / SIL OFL 1.1 / MIT)
  - Tipografi **Plus Jakarta Sans** & **DM Serif Display** (SIL Open Font License 1.1)
  - Aset avatar Live2D **Sari** yang tersedia di direktori aset lokal aplikasi.

---

**AXIS 2026**  
*Where Innovation Meets Web Technology.*
