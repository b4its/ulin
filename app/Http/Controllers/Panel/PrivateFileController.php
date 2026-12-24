<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\IncidentReport;
use App\Models\Ticket;
use App\Models\TicketEvidence;
use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PrivateFileController extends Controller
{
    public function ticketAttachment(Request $request, string $code): Response
    {
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();
        Gate::authorize('view', $ticket);

        return $this->streamResolved(
            $ticket->supporting_attachment,
            $ticket->supporting_original_name ?: basename((string) $ticket->supporting_attachment),
            $request->boolean('download')
        );
    }

    public function ticketEvidence(Request $request, string $code, int $evidenceId): Response
    {
        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($code)))->firstOrFail();
        Gate::authorize('view', $ticket);

        $evidence = TicketEvidence::query()
            ->where('ticket_id', $ticket->id)
            ->findOrFail($evidenceId);

        return $this->streamResolved(
            $evidence->file_path,
            $evidence->original_name ?: basename($evidence->file_path),
            $request->boolean('download')
        );
    }

    public function reportAttachment(Request $request, string $reportCode): Response
    {
        $report = IncidentReport::query()->where('report_code', strtoupper(trim($reportCode)))->firstOrFail();
        Gate::authorize('view', $report);

        return $this->streamResolved(
            $report->supporting_attachment,
            $report->supporting_original_name ?: basename((string) $report->supporting_attachment),
            $request->boolean('download')
        );
    }

    private function streamResolved(?string $storedPath, string $downloadName, bool $forceDownload): Response
    {
        $resolved = FileStorageService::resolveStoredFile($storedPath);
        if (! $resolved) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        $safeName = preg_replace('/[^A-Za-z0-9.\-_ ]/', '_', $downloadName) ?: 'dokumen';
        $disposition = $forceDownload ? 'attachment' : 'inline';

        if ($resolved['is_public_legacy']) {
            $mime = mime_content_type($resolved['path']) ?: 'application/octet-stream';

            return response()->file($resolved['path'], [
                'Content-Type' => $mime,
                'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=300',
            ]);
        }

        $disk = Storage::disk((string) $resolved['disk']);
        $mime = $disk->mimeType($resolved['path']) ?: 'application/octet-stream';

        return response($disk->get($resolved['path']), 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
