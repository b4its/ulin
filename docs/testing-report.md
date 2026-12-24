# Laporan Pengujian & Quality Assurance (QA) ULin

## 1. Automated Testing (`php artisan test` — Pest)

Seluruh pengujian dijalankan pada database uji terisolasi SQLite `:memory:` (konfigurasi di `phpunit.xml` dan `tests/TestCase.php` agar tidak menyentuh database lokal/production MySQL maupun Redis).

- **Total Test Passed**: **74 passed (757 assertions)**, 0 failed (`3.80s`)
- **Cakupan Pengujian**:
  - `Tests\Feature\UlinPagesTest` (41 tests): Halaman publik, autentikasi real, UI multi-step pengajuan, persetujuan, Kanban tindak lanjut, pelacakan 7 tahap, audit trail, pengaturan sistem, Peralatan ULin, CRUD admin, alur SLA warning & eskalasi darurat, dynamic approval matrix, revisi, dan upload private file.
  - `Tests\Feature\UlinSecurityAndWorkflowTest` (31 tests):
    - Autentikasi wajib pada seluruh halaman privat (`/panel/...`) serta respons `401` JSON pada API internal (`/panel/api/...`).
    - Blokir login & invalidasi sesi aktif ketika akun dinonaktifkan (`is_active=false` / `SoftDeletes`).
    - Rate limiting login setelah 5 kali gagal.
    - Isolasi mode demo pada `APP_ENV=production` dan alur lupa kata sandi.
    - Pemisahan unit kerja (`TicketPolicy`: Kepala Unit & Petugas dibatasi unitnya; antrean kosong tidak membuka akses unit lain).
    - Pencegahan self-approval (pembuat tiket tidak bisa menyetujui tiketnya sendiri).
    - Proteksi file privat (`/panel/files/...`) & proteksi formula injection ekspor CSV (`=`, `+`, `-`, `@`).
    - Skenario lengkap 3 & 4 (duplikat laporan dikaitkan ke satu insiden & permintaan kelengkapan informasi tanpa tiket ganda).
    - Skenario lengkap 5 & 6 (revisi Kepala Unit -> persetujuan Pimpinan -> klaim tugas -> bukti -> sanggahan pemohon -> unggah perbaikan berversi -> konfirmasi selesai).
    - Skenario 7 (`php artisan ulin:process-sla` idempoten memproses warning SLA, eskalasi, pengingat auto-close, dan auto-close tanpa notifikasi ganda).
    - Asisten ULin backend API (`/panel/api/assistant`) menghormati `TicketPolicy` dan mengembalikan status aktual tanpa data fiktif.
    - Penutupan aman `Incident` wajib keputusan atas tiket yang masih aktif.
    - Laporan terfilter + riwayat notifikasi pribadi + mark-as-read.

## 2. Browser QA Multi-Viewport (Chromium Headless + MySQL Dev)

Pengujian browser nyata dijalankan terhadap server lokal (`http://localhost:46636`) pada **9 viewport** (`360x800`, `390x844`, `430x932`, `768x1024`, `820x1180`, `1024x768`, `1280x800`, `1440x900`, `1920x1080`):

- **Total Checks**: **47 / 47 passed** (`failed: []`)
- **Runtime / Page Errors**: **0**
- **Console Errors**: **0**
- **Temuan Nyata yang Diperbaiki selama Browser QA**:
  - Teridentifikasi kolom `tickets.lat` dan `tickets.lng` di MySQL masih mempertahankan `NOT NULL DEFAULT -6.8915` sehingga pengiriman lokasi manual tanpa koordinat memicu error SQL 1048; diperbaiki dengan migration tambahan `2026_12_25_000005_ensure_ticket_coordinates_nullable.php`.
  - Diperbaiki wrap kolom tabel pada Dashboard Pimpinan (`dashboard.blade.php`) dan Persetujuan (`persetujuan.blade.php`) agar pill status tidak terpotong di resolusi tablet landscape (`1024x768`) maupun desktop (`1440x900`).
  - Pengajuan 3 langkah di viewport mobile (`390x844`) berhasil hingga redirect ke detail tiket (`ULIN-2026-0004`) tanpa error maupun horizontal scroll.

## 3. Code Style, Production Asset Build & Scheduler

- **Laravel Pint**: `./vendor/bin/pint --dirty --format agent` -> `{"tool":"pint","result":"passed"}`
- **Vite Production Build**: `npm run build` -> berhasil membangun CSS (`232.22 kB`) & JS (`171.06 kB`) beserta font lokal (`Plus Jakarta Sans`, `DM Serif Display`, Font Awesome) ke `public/build/`.
- **Laravel Scheduler**: `php artisan schedule:list` menampilkan `*/5 * * * *  php artisan ulin:process-sla`.
- **Migrasi Database**: `php artisan migrate` berjalan bersih termasuk `2026_12_25_000001` s.d. `2026_12_25_000005`.
