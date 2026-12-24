# Desain Database & Migrasi Tambahan ULin

Struktur database ULin mempertahankan seluruh tabel dan data lama serta menambahkan perubahan melalui migration tambahan (`database/migrations/2026_12_25_*`) tanpa menghapus data operasional.

## 1. Daftar Migration Tambahan

1. **`2026_12_25_000001_harden_users_and_incidents_tables.php`**
   - `users`: tambah `is_active` (boolean, default `true`), `deactivated_at` (timestamp nullable), `deleted_at` (`SoftDeletes`) agar penonaktifan akun tidak menghapus histori tiket/bukti/audit.
   - `units`: tambah `is_active` (boolean, default `true`).
   - `incidents`: tambah `code` (unique nullable `varchar(32)`), `affected_area` (`varchar(255)` nullable), `pic_user_id` (FK -> `users.id`, `nullOnDelete`), `closing_reason` (text nullable), `evaluation_summary` (text nullable).
   - `service_categories`: tambah `form_schema` (JSON nullable) untuk mendukung field dinamis per kategori layanan.

2. **`2026_12_25_000002_create_incident_reports_and_drafts_tables.php`**
   - `incident_reports`: entitas khusus laporan kejadian belum terverifikasi (`report_code`, `reporter_id`, `incident_id` nullable, `title`, `incident_type`, `occurred_at`, `description`, `affected_location`, `impact_scope`, `estimated_affected_count`, `supporting_attachment`, `supporting_original_name`, `lat`, `lng`, `status` default `PENDING_VERIFICATION`, kolom audit verifikasi `verified_by`, `verified_at`, `verification_method`, `verification_result`, `verification_notes`, `verification_evidence_path`, `info_request_note`, `invalid_reason`).
   - `ticket_drafts`: penyimpanan draf pengajuan multi-step per pengguna (`user_id`, `step`, `payload` JSON).

3. **`2026_12_25_000003_enhance_tickets_workflow_and_sla_tables.php`**
   - `tickets`: `incident_id` nullable, `incident_report_id` (FK nullable), `sub_status` (indexed `varchar(48)`), `proposed_urgency`, `reason`, `quantity`, `unit_measure`, `needed_at`, `dynamic_fields` (JSON), `supporting_original_name`, `location_confirmed`, `is_blocked`, `blocked_reason`, `execution_progress`, `reassignment_requested_to_unit_id`, `reassignment_reason`, `reassignment_status`, `reopened_count`, `confirmation_type`, `reminder_before_autoclose_sent_at`, `started_at`.
   - `approval_matrices`: `unit_id` (FK nullable), `resource_threshold`, `authority_limit`, `escalation_hours`, `fast_track_critical`.
   - `ticket_approvals`: `round`, `unit_id`, `escalation_reason`.
   - `ticket_evidences`: `original_name`, `version`, `realization_at`.
   - `ticket_logs`: `actor_role`, `before_values` (JSON), `after_values` (JSON), `reason`.

4. **`2026_12_25_000004_enhance_notifications_and_audit_logs.php`**
   - `notifications`: `scope` (`PERSONAL`, `UNIT`, `ROLE`, `BROADCAST`), `priority`, `role_key`, `unit_id`, `action_url`, `dedup_key` (untuk pencegahan duplikasi notifikasi scheduler/kejadian).
   - `audit_logs`: `actor_id` (FK nullable -> `users.id`), `actor_role`, `object_type`, `object_id`, `before_values` (JSON), `after_values` (JSON), `reason`, `occurred_at`.

5. **`2026_12_25_000005_ensure_ticket_coordinates_nullable.php`**
   - Memastikan kolom `tickets.lat` dan `tickets.lng` bernilai `DOUBLE NULL DEFAULT NULL` pada MySQL sehingga pengajuan lokasi manual tanpa pin koordinat GPS/peta tidak mengisi koordinat default fiktif.

## 2. Relasi Bisnis Inti

```text
users (1) ───< (N) incident_reports (N) >─── (0..1) incidents
  │                                               │
  └──< (N) tickets (N) >──────────────────────────┘
             ├──< ticket_approvals
             ├──< ticket_evidences
             ├──< ticket_logs
             └──> incident_reports (0..1)
```

## 3. Penyimpanan Berkas Privat

Berkas unggahan operasional disimpan menggunakan disk `local` (`storage/app/private/ulin/{attachments|evidences|reports|verifications}`) dengan nama file UUID/hash yang dibuat server (`FileStorageService::storePrivate()`). Lokasi `public/uploads` lama tetap didukung sementara untuk kompatibilitas pembacaan historis atau dipindahkan secara aman dan idempoten melalui `php artisan ulin:migrate-private-files`.
