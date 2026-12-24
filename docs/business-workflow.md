# Alur Bisnis & Siklus Hidup Data ULin

## 1. Pemisahan Tiga Konsep Utama

1. **`IncidentReport` (`incident_reports`)** — Laporan kejadian yang dikirim pemohon dan belum diverifikasi. Laporan baru **tidak langsung** mengaktifkan `Incident` maupun mengirim broadcast massal.
2. **`Incident` (`incidents`)** — Kejadian resmi terverifikasi yang dikelola Operator Posko (`ACTIVE`, `MONITORING`, `CLOSED`), dengan penanggung jawab (`pic_user_id`), wilayah terdampak (`affected_area`), alasan penutupan (`closing_reason`), dan ringkasan evaluasi (`evaluation_summary`).
3. **`Ticket` (`tickets`)** — Permohonan layanan individual untuk menangani dampak insiden, terhubung ke `incident_id` dan/atau `incident_report_id`, dengan riwayat status (`ticket_logs`), persetujuan (`ticket_approvals`), dan bukti (`ticket_evidences`).

## 2. Alur Normal End-to-End

1. **Pengajuan Multi-Step Pemohon** (`/panel/pengajuan`)
   - *Langkah 1*: Pilih **A. Insiden yang Sudah Aktif** atau **B. Laporkan Kejadian Baru**.
   - *Langkah 2*: Isi kebutuhan layanan (judul, kategori, form dinamis kategori, lokasi manual/peta, jumlah/satuan, alasan).
   - *Langkah 3*: Unggah lampiran pendukung (opsional), tinjau ringkasan, konfirmasi lokasi & pernyataan kebenaran, lalu kirim (atau simpan sebagai draf `ticket_drafts`).
2. **Verifikasi Awal & Triase Operator Posko** (`/panel/verifikasi-triase`)
   - Jika laporan baru: Operator memeriksa kebenaran laporan dan memilih keputusan:
     - `VALIDASI_BARU`: Membuat `Incident` `ACTIVE` baru, menautkan `IncidentReport` (`VERIFIED`) dan tiket terkait.
     - `KAITKAN_AKTIF`: Menghubungkan laporan (`LINKED`) ke `Incident` aktif yang sudah ada tanpa membuat insiden ganda.
     - `BUTUH_INFORMASI`: Menandai laporan `NEEDS_INFORMATION` dan tiket memerlukan kelengkapan info tanpa membuat tiket baru.
     - `TIDAK_VALID`: Menandai laporan `INVALID` dan menutup/menolak permohonan terkait dengan alasan tercatat.
   - Operator dapat menetapkan urgensi final (`CRITICAL`, `HIGH`, `MEDIUM`, `LOW`) dan unit tujuan melalui fitur triase.
3. **Persetujuan Berjenjang & Penugasan** (`/panel/persetujuan`)
   - Evaluasi matriks persetujuan (`approval_matrices`) menentukan apakah permohonan membutuhkan persetujuan L1 (Kepala Unit) saja atau L1 + L2 (Pimpinan).
   - Pembuat permohonan **dicegah** menyetujui permohonannya sendiri.
   - Aksi Kepala Unit / Pimpinan: **Setujui**, **Minta Revisi** (mengembalikan ke pemohon dengan catatan; riwayat keputusan lama tetap disimpan), atau **Tolak** (status `REJECTED`, wajib alasan).
   - Kepala Unit juga dapat menugaskan petugas lapangan di unitnya ketika tiket berstatus `QUEUED`.
4. **Penugasan & Pelaksanaan Petugas Lapangan** (`/panel/tindak-lanjut`)
   - Papan Kanban 5 kolom:
     1. *Menunggu Penugasan* (`QUEUED`, belum ada petugas)
     2. *Siap Dikerjakan* (`QUEUED`, sudah ditugaskan ke petugas)
     3. *Sedang Dikerjakan* (`IN_PROGRESS`)
     4. *Menunggu Konfirmasi* (`VERIFICATION`)
     5. *Perlu Perbaikan* (`IN_PROGRESS` dengan `sub_status=RETURNED_FOR_FIX`)
   - Klaim/mulai tugas menggunakan database transaction + row lock (`lockForUpdate()`) untuk mencegah dua petugas mengklaim tiket yang sama secara bersamaan.
   - Petugas wajib memulai pekerjaan (`IN_PROGRESS`), dapat melaporkan progres/kendala (`is_blocked`), mengajukan pengalihan unit (menunggu keputusan Posko), dan mengunggah bukti penyelesaian berversi + catatan realisasi.
5. **Verifikasi Akhir oleh Pemohon** (`/panel/pelacakan/{code}`)
   - Pemohon memilih **Konfirmasi Selesai** (`CLOSED`, `confirmation_type=CONFIRMED_BY_REQUESTER`) atau **Belum Sesuai / Sanggah** (kembali ke `IN_PROGRESS` dengan `sub_status=RETURNED_FOR_FIX`, riwayat bukti sebelumnya tetap tersimpan, petugas menerima notifikasi).
   - Scheduler `ulin:process-sla` mengirimkan pengingat sebelum auto-close dan menutup otomatis (`confirmation_type=AUTO_CLOSED`) apabila kebijakan `auto_close_enabled` aktif melewati `auto_close_hours` (default 48 jam).

## 3. Enam Status Inti & Sub-Status Tiket

| Status Inti | Kode Enum (`App\Enums\TicketStatus`) | Keterangan Operasional |
|---|---|---|
| Diajukan | `OPEN` | Baru dikirim, menunggu verifikasi laporan / triase |
| Dalam Persetujuan | `IN_APPROVAL` | Menunggu L1 Kepala Unit, L2 Pimpinan, atau revisi pemohon |
| Menunggu Penugasan / Siap | `QUEUED` | Disetujui, menunggu klaim/penugasan atau siap dikerjakan |
| Sedang Dikerjakan | `IN_PROGRESS` | Dalam pelaksanaan petugas atau dikembalikan setelah sanggahan |
| Menunggu Konfirmasi | `VERIFICATION` | Bukti penyelesaian diunggah, menunggu verifikasi akhir pemohon |
| Selesai / Ditutup | `CLOSED` | Dikonfirmasi pemohon, ditutup otomatis oleh scheduler, atau dibatalkan/ditutup sah |
| Ditolak | `REJECTED` | Terminal alternatif bila permohonan atau laporan ditolak |

Sub-status detail (`App\Enums\TicketSubStatus`) membedakan: `PENDING_INCIDENT_VERIFICATION`, `PENDING_INFO`, `PENDING_TRIAGE`, `AWAITING_L1`, `AWAITING_L2`, `NEEDS_REVISION`, `AWAITING_ASSIGNMENT`, `EXECUTING`, `AWAITING_CONFIRMATION`, `RETURNED_FOR_FIX`, dan `EMERGENCY_ESCALATED`.
