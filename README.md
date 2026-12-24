# ULin — Unit Layanan Insiden dan Notifikasi

**ULin (Unit Layanan Insiden dan Notifikasi)** adalah pusat kendali administrasi dan koordinasi layanan organisasi ketika menghadapi kondisi darurat (seperti kabut asap kampus, banjir, gangguan fasilitas, atau kebutuhan dukungan akademik dan logistik). ULin berfokus pada tata kelola koordinasi administratif dan operasional secara terstruktur, transparan, dan dapat diaudit—bukan sebagai pengganti layanan pertolongan darurat fisik.

## Tujuan Produk & Keselarasan SDGs

- **SDG 4 — Quality Education**: Memfasilitasi permohonan dispensasi akademik terstruktur agar keberlangsungan pembelajaran tetap terjaga pada masa gangguan/darurat.
- **SDG 11 — Sustainable Cities and Communities**: Mengoordinasikan ruang aman, fasilitas darurat, dan pemetaan dampak berbasis lokasi untuk ketahanan lingkungan kampus/organisasi.
- **SDG 13 — Climate Action**: Mendukung pencatatan kejadian iklim/lingkungan, distribusi perlindungan kesehatan (misalnya masker), serta respons berbasis SLA.
- **SDG 16 — Peace, Justice and Strong Institutions**: Menyediakan otorisasi berjenjang, audit trail penuh (*actor, role, timestamp, before/after, reason*), serta verifikasi penyelesaian oleh pemohon.

*Catatan: Kontribusi pada indikator diukur melalui metrik database aktual (jumlah permohonan, waktu respons, kepatuhan SLA, sanggahan, dan penyelesaian terkonfirmasi) tanpa klaim dampak di luar data operasional.*

## Arsitektur & Tech Stack

- **Backend**: Laravel 13, PHP (`^8.4`), Laravel Policies & Middleware, Laravel Scheduler (`ulin:process-sla`)
- **Frontend**: Blade Templates, Tailwind CSS 4, Vanilla JavaScript, Vite
- **Peta & Ikon**: Leaflet + OpenStreetMap + Font Awesome
- **Database & Cache**: MySQL (operasional), Redis (sesi/cache sesuai konfigurasi), SQLite `:memory:` (automated testing terisolasi)
- **Testing & Code Style**: Pest PHP, Laravel Pint

## Fitur Utama

1. **Pemisahan Entitas Data**: `incident_reports` (laporan kejadian menunggu verifikasi), `incidents` (insiden resmi terverifikasi), dan `tickets` (permohonan layanan & pelacakan).
2. **Alur Multi-Step Pengajuan Pemohon**: Pilih insiden aktif atau laporkan kejadian baru, form dinamis sesuai kategori layanan, peta interaktif/manual, simpan draf ke server (`ticket_drafts`), dan validasi per langkah.
3. **Ruang Kerja Verifikasi & Triase Operator Posko**: Verifikasi awal laporan kejadian (validasi + buat insiden, hubungkan ke insiden aktif untuk cegah duplikasi, minta kelengkapan informasi, tolak tidak valid), deteksi potensi duplikat, triase urgensi final & unit tujuan, serta persetujuan pengalihan unit.
4. **Matriks Persetujuan & SLA Dinamis**: Konfigurasi persetujuan L1/L2, batas kewenangan, kondisi eskalasi, target respons, dan target penyelesaian per kategori & urgensi melalui **Pengaturan Sistem**.
5. **Ruang Kerja Tindak Lanjut Kanban 5 Kolom**: *Menunggu Penugasan, Siap Dikerjakan, Sedang Dikerjakan, Menunggu Konfirmasi, Perlu Perbaikan* dengan klaim atomik (*lockForUpdate*) dan dukungan bukti penyelesaian berversi.
6. **Keamanan Defensif P0**: Autentikasi wajib pada seluruh panel & API internal, blokir akun nonaktif/terhapus (`SoftDeletes`), isolasi mode demo (`ULIN_DEMO_MODE`), penyimpanan file di private disk (`storage/app/private/ulin`) melalui endpoint streaming terotorisasi, sanitasi XSS popup/drawer, dan proteksi CSV formula injection.
7. **Asisten ULin & Aksesibilitas**: Asisten berbasis aturan yang terhubung dengan query database & otorisasi tiket aktual, Avatar Sari (Live2D), TTS dengan fallback browser & tombol berhenti, serta kontrol aksesibilitas WCAG 2.2 AA.

## Dokumentasi Lanjutan

- [Alur Bisnis & Status Tiket](docs/business-workflow.md)
- [Matriks Role, Kewenangan & Kebijakan](docs/role-permissions.md)
- [Desain Database & Migrasi](docs/database-design.md)
- [Laporan Pengujian & QA](docs/testing-report.md)
- [Catatan Kompatibilitas Shared Hosting & Cron](docs/shared-hosting-notes.md)

## Menjalankan Lokal (Development)

```sh
php artisan migrate
php artisan db:seed --class=UlinDemoSeeder
npm run build
php artisan test
```

> Mode demo hanya aktif apabila `ULIN_DEMO_MODE=true` dan `APP_ENV!=production`. Pastikan `ULIN_DEMO_MODE=false` dan `ULIN_AUTO_SEED=false` di environment production serta rotasi kredensial akun operasional sebelum go-live.
