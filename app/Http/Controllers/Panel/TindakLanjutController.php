<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TindakLanjutController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $query = Ticket::query()
            ->with(['incident', 'serviceCategory', 'assignedUnit', 'requester', 'assignedExecutor', 'evidences.uploader'])
            ->whereIn('status', ['QUEUED', 'IN_PROGRESS', 'VERIFICATION']);

        if (UlinAuthService::canonicalRole($user['role_key']) === 'executor' && ! empty($user['unit_id'])) {
            $unitTickets = (clone $query)->where('assigned_unit_id', (int) $user['unit_id'])->get();
            if ($unitTickets->isNotEmpty()) {
                $query->where('assigned_unit_id', (int) $user['unit_id']);
            }
        }

        $queue = UlinPrdService::sortPriorityQueue($query->get());
        $selectedCode = strtoupper(trim((string) $request->query('kode', '')));
        $selected = $selectedCode !== ''
            ? ($queue->firstWhere('ticket_code', $selectedCode) ?? $queue->first())
            : $queue->first();

        return view('panel.tindak-lanjut', [
            'queue' => $queue,
            'queuedTickets' => $queue->where('status', 'QUEUED')->values(),
            'inProgressTickets' => $queue->where('status', 'IN_PROGRESS')->values(),
            'verificationTickets' => $queue->where('status', 'VERIFICATION')->values(),
            'selected' => $selected,
            'user' => $user,
        ]);
    }

    public function start(Request $request): RedirectResponse|JsonResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();
        $updated = UlinPrdService::startExecution($ticket, $validated['note'] ?? null, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Tiket {$updated->ticket_code} diklaim & dikerjakan.",
                'ticket_code' => $updated->ticket_code,
                'status' => $updated->status,
            ]);
        }

        return redirect()->route('panel.tindak-lanjut', ['kode' => $updated->ticket_code])
            ->with('status', "Tiket {$updated->ticket_code} sedang Anda kerjakan (IN_PROGRESS).");
    }

    public function complete(Request $request): RedirectResponse|JsonResponse
    {
        UlinPrdService::ensureSeeded();
        $user = UlinAuthService::activeUser();

        $validated = $request->validate([
            'ticket_code' => ['required', 'string'],
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'notes' => ['required', 'string', 'max:1000'],
        ], [
            'proof_file.required' => 'Bukti penyelesaian (Gambar JPG/PNG/WEBP atau Dokumen PDF) wajib diunggah sebelum mengirim ke tahap konfirmasi.',
            'proof_file.mimes' => 'Format file yang diperbolehkan hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
            'notes.required' => 'Catatan realisasi pelaksanaan wajib diisi.',
        ]);

        $ticket = Ticket::query()->where('ticket_code', strtoupper(trim($validated['ticket_code'])))->firstOrFail();
        $file = $request->file('proof_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $fileType = $ext === 'pdf' ? 'pdf' : 'image';
        $filename = 'evidence-'.$ticket->ticket_code.'-'.time().'.'.$ext;

        $dest = public_path('uploads/evidences');
        if (! is_dir($dest)) {
            mkdir($dest, 0755, true);
        }
        $file->move($dest, $filename);

        $updated = UlinPrdService::resolveWithEvidence(
            $ticket,
            'uploads/evidences/'.$filename,
            $fileType,
            $validated['notes'],
            $user
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Bukti tersimpan. Tiket {$updated->ticket_code} berstatus VERIFICATION.",
                'ticket_code' => $updated->ticket_code,
                'status' => $updated->status,
            ]);
        }

        return redirect()->route('panel.tindak-lanjut', ['kode' => $updated->ticket_code])
            ->with('status', "Bukti penyelesaian tersimpan. Tiket {$updated->ticket_code} berstatus VERIFICATION.");
    }
}
