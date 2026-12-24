# Matriks Role, Hak Akses & Kebijakan Otorisasi ULin

ULin menerapkan pemisahan kewenangan berdasarkan **Role**, **Unit Kerja**, dan **Kepemilikan Data**, ditegakkan di backend melalui:
- Middleware autentikasi & pemeriksaan akun aktif: `App\Http\Middleware\EnsureUlinAuthenticated`
- Middleware izin modul (terintegrasi dengan Manajemen Akses): `App\Http\Middleware\EnsureUlinRoleAccess`
- Laravel Policies: `App\Policies\TicketPolicy`, `App\Policies\IncidentPolicy`, `App\Policies\IncidentReportPolicy`

## 1. Enam Role Utama

| Role Key | Label Antarmuka | Tanggung Jawab Operasional |
|---|---|---|
| `pemohon` | Pemohon | Membuat permohonan & laporan kejadian, memperbaiki revisi, melihat tiket miliknya, melihat progres/bukti yang diizinkan, konfirmasi selesai atau sanggah hasil |
| `verifikator` | Operator Posko | Verifikasi awal laporan kejadian, manajemen & penautan insiden, triase urgensi final & unit tujuan, persetujuan pengalihan unit, pemantauan SLA & eskalasi |
| `kepala_unit` | Kepala Unit (Tahap 1) | Menilai antrean & kapasitas unitnya, menyetujui/meminta revisi/menolak pada Tahap 1, menugaskan petugas unitnya, memantau SLA unit |
| `pimpinan` | Pimpinan (Tahap 2) | Persetujuan strategis Tahap 2, pemantauan lintas unit, keputusan eskalasi darurat, akses Executive Incident Command Center & laporan |
| `petugas` | Petugas Lapangan | Melihat & mengklaim tugas unitnya pada Kanban Tindak Lanjut, memulai pekerjaan, mencatat progres/kendala, mengajukan pengalihan unit, mengunggah bukti perbaikan/penyelesaian |
| `super_admin` | Admin Sistem | Manajemen user (tambah, ubah role, nonaktifkan/pulihkan), unit organisasi, kategori layanan, matriks persetujuan, konfigurasi SLA, pengaturan tampilan, dan broadcast |

> **Prinsip Separation of Duties**: Admin Sistem mengelola konfigurasi, user, dan otorisasi; tidak otomatis berhak menyetujui seluruh keputusan bisnis operasional atau memproses seluruh antrean seperti Operator Posko/Pimpinan kecuali diberi hak modul eksplisit. Tidak ada pengguna yang diperbolehkan menyetujui permohonannya sendiri.

## 2. Default Akses Modul Backend (`UlinAuthService::defaultPermissionsMatrix`)

Modul yang dapat diakses melalui Manajemen Akses (dan ditegakkan oleh middleware `EnsureUlinRoleAccess`):

| Role | Modul Default yang Diizinkan |
|---|---|
| `pemohon` | `dashboard`, `pengajuan`, `pelacakan`, `peta`, `audit` *(notifikasi pribadi selalu terbuka)* |
| `verifikator` | `dashboard`, `verifikasi_triase`, `insiden`, `persetujuan`, `peta`, `pelacakan`, `laporan`, `audit` |
| `kepala_unit` | `dashboard`, `pengajuan`, `persetujuan`, `peta`, `pelacakan`, `laporan`, `audit` |
| `pimpinan` | `dashboard`, `persetujuan`, `insiden`, `peta`, `tindak_lanjut`, `pelacakan`, `laporan`, `audit` |
| `petugas` | `dashboard`, `pengajuan`, `peta`, `tindak_lanjut`, `pelacakan`, `audit` |
| `super_admin` | Seluruh modul operasional & administrasi (`dashboard`, `pengajuan`, `verifikasi_triase`, `insiden`, `persetujuan`, `peta`, `tindak_lanjut`, `pelacakan`, `laporan`, `audit`, `notifikasi`, `manajemen_akses`, `users`, `pengaturan`) |

## 3. Aturan Scoping Data (`TicketPolicy` & Query Scope)

- **Pemohon**: Hanya dapat melihat, mengedit revisi, mengonfirmasi, mengomentari, dan mengunduh lampiran/bukti untuk tiket miliknya sendiri (`requester_id === user.id`), serta laporan kejadian yang ia laporkan (`reporter_id === user.id`). Dilarang melihat data pribadi atau tiket milik pemohon lain melalui dashboard, daftar pelacakan, detail tiket, peta, ekspor CSV, API JSON, audit trail, maupun Asisten ULin.
- **Kepala Unit & Petugas Lapangan**: Dibatasi pada tiket yang menjadi tanggung jawab **unit kerjanya** (`assigned_unit_id === user.unit_id` atau unit cocok) atau tiket yang ia ajukan sendiri sebagai pemohon pribadi. Antrean unit yang kosong **tidak** memberikan akses ke data unit lain.
- **Operator Posko & Pimpinan**: Memiliki visibilitas lintas unit sesuai kebutuhan koordinasi, verifikasi, triase, persetujuan L2, dan pemantauan eksekutif.
- **Notifikasi Pribadi**: Notifikasi ber-scope `PERSONAL` hanya dapat dibaca, ditandai terbaca, atau di-poll oleh pemiliknya (`user_id === activeUser.id`).
- **Dokumen Privat**: Seluruh lampiran tiket, laporan kejadian, dan bukti penyelesaian hanya dilayani melalui route terautentikasi (`/panel/files/...`) setelah memeriksa policy objek terkait.
