# Catatan Kompatibilitas Shared Hosting & Konfigurasi Produksi

Seluruh penyempurnaan ULin dirancang tetap kompatibel dengan arsitektur deployment shared hosting yang ada tanpa mengubah `.github/workflows/*`, `Dockerfile`, `docker-compose.yml`, `Makefile`, Nginx, maupun `.htaccess`.

## 1. Mengapa Tetap Kompatibel Shared Hosting

- **Tidak Membutuhkan Daemon Tambahan**: Tidak mewajibkan WebSocket server (Pusher/Reverb), Supervisor, ataupun Laravel Horizon agar seluruh alur operasional inti berjalan.
- **Polling Teroptimasi**: Notifikasi menggunakan polling ringan ke `/panel/api/notifications` dengan interval 15 detik yang otomatis berhenti saat tab browser tidak aktif (`document.visibilityState === 'hidden'`).
- **Scheduler Berbasis Cron Standar**: Pemrosesan peringatan SLA, eskalasi otomatis, pengingat sebelum auto-close, dan auto-close dijalankan melalui command `php artisan ulin:process-sla` yang terdaftar setiap 5 menit pada `routes/console.php`.
- **Database & Driver Fleksibel**: Mendukung MySQL di production serta driver session/cache `database` atau `redis` sesuai `.env` server.

## 2. Pengaturan Cron Job yang Diperlukan di Shared Hosting

Pada cPanel / panel shared hosting, tambahkan **1 cron job standar** setiap 1 menit (atau minimal setiap 5 menit sesuai kebutuhan akurasi SLA):

```cron
* * * * * cd /path/to/ulin && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

*Sesuaikan path binary PHP dan direktori instalasi dengan path aktual pada server hosting Anda.* Command `ulin:process-sla` bersifat **idempoten** menggunakan penanda `sla_warning_sent`, `is_sla_breached`, `is_escalated`, `reminder_before_autoclose_sent_at`, dan `dedup_key` notifikasi sehingga tidak mengirim notifikasi ganda saat dijalankan berulang.

## 3. Environment Variables Keamanan Production (Wajib Diperiksa)

Pastikan variabel berikut terpasang pada `.env` server production:

```env
APP_ENV=production
APP_DEBUG=false
ULIN_DEMO_MODE=false
ULIN_AUTO_SEED=false
ULIN_TIMEZONE=Asia/Jakarta
ULIN_AUTO_CLOSE_ENABLED=true
ULIN_AUTO_CLOSE_HOURS=48
```

## 4. Keberlangsungan & Perlindungan File Upload Privat

- Berkas operasional baru disimpan di `storage/app/private/ulin/` (tidak dapat diakses langsung melalui URL publik `/storage/...` atau `/uploads/...`), melainkan dilayani melalui controller terotorisasi (`PrivateFileController`).
- Pastikan direktori `storage/app/private/ulin` dan `storage/logs` writable oleh user PHP-FPM/web server, serta **persisten saat deployment `rsync`** (kecualikan `storage/app/private/ulin` dari penghapusan `--delete` bila deployment memakai `rsync`).
- Untuk memigrasikan file lama dari `public/uploads/` ke private storage secara aman (mendukung `--dry-run`, dapat dilanjutkan, dan mempertahankan file sumber hingga hash/salinan terverifikasi):

```sh
php artisan ulin:migrate-private-files --dry-run
php artisan ulin:migrate-private-files
```

- Setelah seluruh proses migrasi terverifikasi, hapus atau arsipkan berkas lama di `public/uploads/` dan segera **rotasi seluruh kredensial demo/bawaan** sebelum environment production dibuka.
