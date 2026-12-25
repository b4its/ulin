# ULin — Unit Layanan Insiden dan Notifikasi

> **AXIS 2026 | Frontend Development Competition | GALAKSI 2026**  
> **Kategori:** B (Organizational Management & Governance) · **Tim:** Oryphem · **Perguruan Tinggi:** Politeknik Negeri Samarinda  
> **Website Produksi:** https://ulin.b4its.cloud · **Repository:** https://github.com/b4its/ulin

---

## 1. Ringkasan Proyek

**ULin (Unit Layanan Insiden dan Notifikasi)** adalah pusat kendali koordinasi layanan darurat dan manajemen insiden untuk wilayah **Kota Samarinda, Kalimantan Timur**. ULin membantu masyarakat terdampak bencana atau insiden darurat (seperti banjir, kabut asap, pohon tumbang, gangguan listrik/jaringan, kebutuhan bantuan logistik, hingga dukungan layanan darurat) serta unit penanganan teknis bekerja secara cepat, terstruktur, dan akuntabel.

ULin memisahkan secara tegas **Laporan Kejadian Baru** yang menunggu verifikasi (`IncidentReport`), **Insiden Resmi Aktif** (`Incident`), dan **Permohonan Layanan** (`Ticket`) across **6 peran utama**:
1. **Pemohon** (Masyarakat umum atau pelapor terdaftar)
2. **Operator Posko** (`dispatcher` — verifikasi insiden baru, audit kelengkapan, penetapan urgensi & routing unit)
3. **Kepala Unit — Tahap 1** (`approver_l1` — evaluasi teknis unit & penugasan petugas)
4. **Pimpinan — Tahap 2** (`approver_l2` — persetujuan strategis lintas unit untuk urgensi Tinggi/Kritis)
5. **Petugas Lapangan** (`executor` — eksekusi papan Kanban 5 kolom & unggah bukti berversi)
6. **Admin Sistem** (`super_admin` — tata kelola pengguna, hak akses peran, kategori/unit, siaran notifikasi, kebijakan AI Sari, dan pengaturan global)

Seluruh tata kelola ULin mendukung transparansi, keterlacakan SLA/batas waktu layanan, dan akuntabilitas publik sejalan dengan **SDG 4, SDG 11, SDG 13, dan SDG 16**.

---

## 2. Kategori Studi Kasus

- **A. Business & Enterprise Digitalization**
- **B. Organizational Management & Governance** *(Kategori Terpilih)*
- **C. Collaborative Digital Enterprise Platform**

**Alasan Kategori B:** ULin mendigitalisasi dan menata kelola alur layanan insiden dari hulu ke hilir: pelaporan publik maupun terautentikasi, deteksi duplikasi & audit insiden oleh Operator Posko, matriks persetujuan berjenjang (Tahap 1 & Tahap 2), evaluasi batas waktu layanan otomatis (`ulin:process-sla`), hingga jejak audit (*audit trail*) dan notifikasi tersegmentasi per peran.

---

## 3. Fitur Utama

| No. | Fitur | Cakupan Peran | Keterangan |
| --- | --- | --- | --- |
| 1 | **Beranda Publik (`/`), Cara Kerja & Pelaporan Publik (`/darurat`)** | Publik & Tamu | Modal interaktif **Cara Kerja ULin di Samarinda** berbasis animasi *step-by-step*, tombol **Laporkan** (slide-right drawer + pratinjau lampiran & peta), pembuatan akun Pemohon otomatis bagi pelapor baru dengan kartu kredensial interaktif yang dapat disalin atau diunduh sebagai **PNG** |
| 2 | **Navigasi Berbasis Peran & Dashboard KPI** | Seluruh peran | Sidebar ekspreso adaptif dengan badge siaga aktif, skeleton anti-FOUC sebelum CSS siap, serta dashboard metrik aktual, beban unit, filter insiden, dan ekspor CSV |
| 3 | **Pengajuan Multi-Langkah & Simpan Draf (`/panel/pengajuan`)** | Pemohon & peran berwenang | Formulir pengajuan untuk insiden aktif maupun laporan kejadian baru dengan *searchable select*, *coordinate picker* Kota Samarinda, pratinjau lampiran, serta pemeriksaan kelengkapan dokumen otomatis oleh AI Sari |
| 4 | **Verifikasi & Triase (`/panel/verifikasi-triase`)** | Operator Posko, Pimpinan, Admin | Audit laporan kejadian baru (termasuk pratinjau file bukti), pencegahan duplikasi ke insiden aktif, penerimaan/penolakan saran urgensi awal AI Sari, serta routing ke unit teknis |
| 5 | **Persetujuan Berjenjang (`/panel/persetujuan`)** | Kepala Unit (Tahap 1), Pimpinan (Tahap 2), Admin | Matriks persetujuan dinamis berdasarkan kategori, tingkat urgensi, dan unit; mendukung aksi Setujui, Minta Revisi (mempertahankan riwayat), Tolak dengan alasan wajib, dan penugasan petugas unit |
| 6 | **Papan Kanban Tindak Lanjut (`/panel/tindak-lanjut`)** | Petugas Lapangan & pengawas | Kanban 5 kolom dengan klaim atomik, pelaporan progres/kendala, pengajuan pengalihan unit, audit insiden baru, serta unggah bukti penyelesaian berversi ke *private storage* |
| 7 | **Pelacakan 7 Tahap & Konfirmasi Akhir (`/panel/pelacakan`)** | Pemohon & pihak terkait | Linimasa status 7 tahap, komentar diskusi, pratinjau berkas privat terotorisasi (`PrivateFileController`), serta konfirmasi selesai atau sanggahan hasil oleh Pemohon |
| 8 | **Peta Respons Interaktif Kota Samarinda (`/panel/peta-respons`)** | Peran operasional & Admin | Terintegrasi **Google Maps API** (Maps JS, Places, Geocoding) dengan **fallback otomatis ke Leaflet & OpenStreetMap** apabila API Google tidak merespons; pembatasan viewport ke Kota Samarinda, filter urgensi/status, pencarian alamat, dan layar penuh |
| 9 | **Asisten Chat Sari & Pertimbangan AI Sari (`/panel/asisten-sari`)** | Seluruh peran (Tab *Pertimbangan* khusus pemeriksa & Admin) | Asisten AI terhubung **Holver AI (`agnes-3.0-flash`)** dengan batas konteks ketat seputar ULin, sesi chat privat terisolasi per akun (`assistant_chat_messages`), streaming SSE + riwayat multi-turn aman, dukungan Markdown + HTML terstruktur tersanitasi, tombol aksi & pratinjau dokumen/peta. Tab **Pertimbangan & Kebijakan AI Sari** dipisahkan khusus untuk Operator Posko, Kepala Unit, Pimpinan, dan Admin Sistem |
| 10 | **Peralatan ULin, Aksesibilitas & Panduan Interaktif (`/panel/panduan`)** | Seluruh pengguna | Avatar Live2D **Sari**, **Text-to-Speech (Edge TTS)** ber-chunk dengan pre-fetching & kontrol putar/henti per pesan, personalisasi aksesibilitas per akun (skala font, kontras, suara, keyboard), serta tur interaktif **Driver.js** sesuai peran masing-masing |
| 11 | **Laporan, Audit Trail, Notifikasi & Administrasi CRUD** | Sesuai matriks izin | Notifikasi tersegmentasi per peran dengan slide-right form & modal konfirmasi hapus, pencarian & pagination tabel, manajemen pengguna & hak akses dinamis (`/panel/manajemen-akses`), serta pengaturan tampilan global & AI Sari (`/panel/pengaturan`) |

---

## 4. Teknologi yang Digunakan

- **Frontend:** Laravel Blade, Tailwind CSS 4 (`@tailwindcss/vite` `^4.0.0`), Vanilla JavaScript ES Modules, Vite (`^8.0.0`), Google Maps JavaScript API + Leaflet (`^1.9.4`) / OpenStreetMap fallback, Driver.js (`^1.14.0`), Font Awesome Free (`^7.3.1`), font **Plus Jakarta Sans** & **DM Serif Display**.
- **Backend & Database:** PHP (`^8.3`, dijalankan pada PHP `8.4`), Laravel Framework `^13.17` (`v13.49.0`), MySQL / SQLite (testing), Redis (sesi & cache), Laravel Policies, Rate Limiter, dan Scheduler (`ulin:process-sla`).
- **Kecerdasan Buatan & Suara:** Holver AI (`agnes-3.0-flash`) untuk Asisten Chat Sari & penilaian kesesuaian dokumen (`AiDocumentReviewService`), serta Edge TTS (`EdgeTtsService`) dengan caching per potongan kalimat.
- **Kualitas & Pengujian:** Pest PHP (`^5.5`) + `pest-plugin-laravel`, Laravel Pint (`^1.27`).
- **Deployment:** Docker Compose (`app`, `db`, `redis`, `phpmyadmin`) untuk pengembangan lokal serta shared hosting (`https://ulin.b4its.cloud`, PHP `8.4`) untuk produksi.

---

## 5. Alur Pengguna End-to-End

1. **Masuk / Pelaporan Publik:**
   - Masyarakat tanpa akun dapat langsung menekan **Laporkan** di beranda `/` (`/darurat`) untuk mengajukan bantuan atau melaporkan insiden baru di Samarinda; sistem otomatis membuatkan akun **Pemohon** beserta kartu kredensial yang bisa disalin atau diunduh sebagai PNG.
   - Pengguna terdaftar masuk melalui `/panel/login`.
2. **Pengajuan Layanan (`/panel/pengajuan`):**
   - Pemohon memilih insiden aktif atau melaporkan kejadian baru, menentukan koordinat pada peta Kota Samarinda, melampirkan bukti, lalu mengirim. AI Sari meninjau kelengkapan berkas/uraian untuk memberi catatan pertimbangan dan saran urgensi awal.
3. **Verifikasi & Triase (`/panel/verifikasi-triase`):**
   - Operator Posko mengaudit laporan kejadian baru (validasi jadi insiden resmi atau kaitkan ke insiden aktif guna mencegah duplikasi) dan menyetujui/menyesuaikan saran urgensi AI Sari sebelum merouting tiket ke unit teknis.
4. **Persetujuan Berjenjang (`/panel/persetujuan`):**
   - **Kepala Unit (Tahap 1)** meninjau kesiapan unit dan menugaskan petugas. Untuk urgensi Tinggi/Kritis sesuai matriks, tiket diteruskan ke **Pimpinan (Tahap 2)**.
5. **Tindak Lanjut Lapangan (`/panel/tindak-lanjut`):**
   - Petugas Lapangan mengklaim tugas di papan Kanban, memperbarui progres, dan mengunggah bukti penyelesaian ke private storage (`VERIFICATION`).
6. **Konfirmasi & Penutupan (`/panel/pelacakan/{code}`):**
   - Pemohon memverifikasi bukti penanganan lalu memilih **Konfirmasi Selesai** (`CLOSED`) atau mengajukan sanggahan/perbaikan.

Dokumentasi teknis tambahan tersedia di:
- [docs/business-workflow.md](docs/business-workflow.md)
- [docs/role-permissions.md](docs/role-permissions.md)
- [docs/database-design.md](docs/database-design.md)
- [docs/shared-hosting-notes.md](docs/shared-hosting-notes.md)
- [docs/testing-report.md](docs/testing-report.md)

---

## 6. Menjalankan Karya Secara Lokal

### Prasyarat
- **PHP:** `^8.3` (disarankan PHP `8.4`) + Composer
- **Node.js & npm:** untuk build aset Vite & Tailwind CSS 4
- **Database:** MySQL & Redis (atau Docker & Docker Compose)

### A. Menggunakan Docker Compose (Disarankan)

1. Kloning repository dan salin konfigurasi environment:
   ```sh
   git clone https://github.com/b4its/ulin.git
   cd ulin
   cp .env.example .env
   ```
2. Lengkapi kunci environment pada `.env` (jangan pernah meng-commit `.env`):
   - `APP_KEY` (`php artisan key:generate`)
   - `GOOGLE_MAPS_API_KEY` *(opsional; bila kosong atau tidak merespons, peta otomatis memakai Leaflet + OpenStreetMap)*
   - `HOLVERAI_API_KEY` & `HOLVERAI_MODEL=agnes-3.0-flash` *(opsional; bila kosong, Asisten ULin memakai respons deterministik berbasis database)*
3. Jalankan container, migrasi, dan build aset:
   ```sh
   docker compose up -d
   docker exec -u root ulin-app composer install
   docker exec -u root ulin-app php artisan key:generate
   docker exec -u root ulin-app php artisan migrate --seed
   npm install && npm run build
   ```
4. Akses aplikasi lokal sesuai `APP_PORT` pada `.env` (default `.env.example`: `http://localhost:46636`).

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
```

---

## 7. Pengujian & Kualitas Kode

Jalankan pemeriksaan gaya kode dan seluruh suite pengujian otomatis:

```sh
# Format & lint kode PHP (Laravel Pint)
./vendor/bin/pint --test

# Build aset frontend produksi
npm run build

# Seluruh feature & unit test (Pest)
APP_ENV=testing php artisan test
```

Ringkasan cakupan pengujian terbaru pada repository:
- **Laravel Pint:** `110 files` — **PASS**
- **Pest Automated Suite:** **103 passed (1.576 assertions)** mencakup:
  - Keamanan P0: proteksi rute privat, `401` JSON API, isolasi unit kerja L1/eksekutor, pencegahan *self-approval*, otorisasi *private file streaming*, dan *login rate limiting*.
  - Alur bisnis penuh end-to-end: pelaporan tamu `/darurat` & pembuatan akun Pemohon otomatis, audit insiden baru, verifikasi & triase Posko, saran AI Sari & tab **Pertimbangan & Kebijakan AI Sari** tersegmentasi peran, persetujuan L1/L2, Kanban Petugas, konfirmasi/sanggahan Pemohon, serta SLA scheduler `ulin:process-sla`.
  - Asisten Chat Sari: isolasi sesi per user, riwayat percakapan multi-turn panjang (>1.000 karakter) pada SSE streaming & JSON, sanitasi Markdown/HTML terstruktur, kontrol out-of-scope/jailbreak, serta caching chunk Edge TTS.
  - Uji responsivitas & aksesibilitas antarmuka: zero-FOUC skeleton, validasi form tanpa simpan data parsial, serta dukungan navigasi & TTS.

*(Laporan pengujian browser historis lintas 9 viewport juga terdokumentasi di [docs/testing-report.md](docs/testing-report.md).)*

---

## 8. Tautan Karya

- **Website Produksi:** https://ulin.b4its.cloud
- **Repository Source Code:** https://github.com/b4its/ulin
- **Video Demo (maksimal 3 menit):** *[Isi tautan video demo saat pengumpulan final]*
- **Dokumen Ringkasan PDF:** *[Isi tautan/berkas ringkasan saat pengumpulan final]*

---

## 9. Akun Demonstrasi untuk Juri

ULin menerapkan autentikasi berbasis peran penuh untuk 6 peran (**Pemohon**, **Operator Posko**, **Kepala Unit**, **Pimpinan**, **Petugas Lapangan**, dan **Admin Sistem**) yang dapat dikontrol lewat `ULIN_DEMO_MODE`.

> **Catatan Keamanan:** Kredensial demonstrasi dan API key produksi tidak disimpan di repository maupun `README.md` ini, dan diserahkan melalui kanal resmi panitia/juri.

---

## 10. Tim Pengembang

- **Tim Oryphem** — Politeknik Negeri Samarinda

---

## 11. Lisensi dan Atribusi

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
