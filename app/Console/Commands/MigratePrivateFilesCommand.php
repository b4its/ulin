<?php

namespace App\Console\Commands;

use App\Models\IncidentReport;
use App\Models\Ticket;
use App\Models\TicketEvidence;
use App\Services\FileStorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MigratePrivateFilesCommand extends Command
{
    protected $signature = 'ulin:migrate-private-files {--cleanup : Hapus file sumber di public/uploads setelah hash terverifikasi}';

    protected $description = 'Memigrasikan lampiran dan bukti lama dari public/uploads ke storage privat secara aman, dapat dilanjutkan, dan terverifikasi.';

    public function handle(): int
    {
        $disk = FileStorageService::disk();
        $prefix = trim((string) config('ulin.storage_prefix', 'ulin'), '/');
        $migrated = 0;
        $skipped = 0;
        $failed = 0;

        $migrateRecord = function (?string $currentPath, string $subFolder, callable $savePath) use ($disk, $prefix, &$migrated, &$skipped, &$failed): void {
            if (! $currentPath || ! str_starts_with(ltrim($currentPath, '/'), 'uploads/')) {
                $skipped++;

                return;
            }

            $cleanPath = ltrim($currentPath, '/');
            $source = public_path($cleanPath);
            if (! is_file($source)) {
                $this->warn("Sumber tidak ditemukan: {$source}");
                $failed++;

                return;
            }

            $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION) ?: 'bin');
            $destRel = "{$prefix}/{$subFolder}/".Str::uuid()->toString().".{$ext}";

            $sourceContents = file_get_contents($source);
            if ($sourceContents === false) {
                $this->error("Gagal membaca sumber: {$source}");
                $failed++;

                return;
            }

            $sourceHash = hash('sha256', $sourceContents);
            Storage::disk($disk)->put($destRel, $sourceContents);
            $destContents = Storage::disk($disk)->get($destRel);
            $destHash = hash('sha256', (string) $destContents);

            if (! hash_equals($sourceHash, $destHash)) {
                Storage::disk($disk)->delete($destRel);
                $this->error("Verifikasi hash gagal untuk: {$source}");
                $failed++;

                return;
            }

            $savePath($destRel, basename($source));

            if ($this->option('cleanup')) {
                @unlink($source);
            }

            $migrated++;
        };

        Ticket::query()->whereNotNull('supporting_attachment')->chunkById(50, function ($tickets) use ($migrateRecord): void {
            foreach ($tickets as $ticket) {
                $migrateRecord($ticket->supporting_attachment, 'attachments', function (string $newPath, string $orig) use ($ticket): void {
                    $ticket->update([
                        'supporting_attachment' => $newPath,
                        'supporting_original_name' => $ticket->supporting_original_name ?: $orig,
                    ]);
                });
            }
        });

        TicketEvidence::query()->whereNotNull('file_path')->chunkById(50, function ($evidences) use ($migrateRecord): void {
            foreach ($evidences as $ev) {
                $migrateRecord($ev->file_path, 'evidences', function (string $newPath, string $orig) use ($ev): void {
                    $ev->update([
                        'file_path' => $newPath,
                        'original_name' => $ev->original_name ?: $orig,
                    ]);
                });
            }
        });

        IncidentReport::query()->whereNotNull('supporting_attachment')->chunkById(50, function ($reports) use ($migrateRecord): void {
            foreach ($reports as $report) {
                $migrateRecord($report->supporting_attachment, 'reports', function (string $newPath, string $orig) use ($report): void {
                    $report->update([
                        'supporting_attachment' => $newPath,
                        'supporting_original_name' => $report->supporting_original_name ?: $orig,
                    ]);
                });
            }
        });

        $this->info("Migrasi file privat selesai: {$migrated} berhasil, {$skipped} dilewati, {$failed} gagal.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
