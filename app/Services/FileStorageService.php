<?php

namespace App\Services;

use App\Models\IncidentReport;
use App\Models\Ticket;
use App\Models\TicketEvidence;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileStorageService
{
    public static function disk(): string
    {
        return (string) config('ulin.storage_disk', 'local');
    }

    /**
     * Store an uploaded file inside private storage with a server-generated UUID filename.
     *
     * @return array{path: string, original_name: string, file_type: string}
     */
    public static function storePrivate(UploadedFile $file, string $folder): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $mime = strtolower((string) $file->getMimeType());
        $fileType = ($ext === 'pdf' || str_contains($mime, 'pdf')) ? 'pdf' : 'image';
        $prefix = trim((string) config('ulin.storage_prefix', 'ulin'), '/');
        $directory = "{$prefix}/".trim($folder, '/');
        $filename = Str::uuid()->toString().'.'.$ext;
        $diskName = self::disk();
        $disk = Storage::disk($diskName);

        try {
            $disk->makeDirectory($directory);
        } catch (\Throwable) {
            // Directory may already exist
        }

        $storedPath = $file->storeAs($directory, $filename, $diskName);
        if (! is_string($storedPath) || trim($storedPath) === '' || $storedPath === '0') {
            $targetRel = "{$directory}/{$filename}";
            $rawBytes = @file_get_contents((string) $file->getRealPath());
            if ($rawBytes !== false && $disk->put($targetRel, $rawBytes)) {
                $storedPath = $targetRel;
            } else {
                throw new \RuntimeException('Gagal menyimpan berkas lampiran ke penyimpanan privat server.');
            }
        }

        return [
            'path' => $storedPath,
            'original_name' => basename($file->getClientOriginalName()),
            'file_type' => $fileType,
        ];
    }

    /**
     * Resolve a stored relative path into an absolute readable local file path if available,
     * supporting both private storage and legacy public/uploads or public/samples files.
     *
     * @return array{disk: string|null, path: string, is_public_legacy: bool}|null
     */
    public static function resolveStoredFile(?string $storedPath): ?array
    {
        if (! $storedPath) {
            return null;
        }

        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $storedPath), '/');
        if ($clean === '') {
            return null;
        }

        $disk = self::disk();
        if (Storage::disk($disk)->exists($clean)) {
            return [
                'disk' => $disk,
                'path' => $clean,
                'is_public_legacy' => false,
            ];
        }

        if (str_starts_with($clean, 'samples/') || str_starts_with($clean, 'uploads/')) {
            $publicCandidate = public_path($clean);
            if (is_file($publicCandidate)) {
                return [
                    'disk' => null,
                    'path' => $publicCandidate,
                    'is_public_legacy' => true,
                ];
            }
        }

        return null;
    }

    /**
     * Generate an authorized internal preview/download URL for a ticket attachment or evidence.
     */
    public static function attachmentUrl(Ticket $ticket): ?string
    {
        if (! $ticket->supporting_attachment || $ticket->supporting_attachment === '0') {
            return null;
        }

        return route('panel.files.ticket-attachment', ['code' => $ticket->ticket_code]);
    }

    public static function evidenceUrl(TicketEvidence $evidence, Ticket $ticket): string
    {
        return route('panel.files.ticket-evidence', [
            'code' => $ticket->ticket_code,
            'evidenceId' => $evidence->id,
        ]);
    }

    public static function reportAttachmentUrl(IncidentReport $report): ?string
    {
        if (! $report->supporting_attachment || $report->supporting_attachment === '0') {
            return null;
        }

        return route('panel.files.report-attachment', ['reportCode' => $report->report_code]);
    }
}
