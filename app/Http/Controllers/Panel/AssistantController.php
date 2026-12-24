<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\Ticket;
use App\Services\SlaService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssistantController extends Controller
{
    public function query(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        $user = UlinAuthService::activeUser();
        $canonical = UlinAuthService::canonicalRole($user['role_key']);
        $msg = trim($validated['message']);
        $lower = strtolower($msg);

        // 1. Check for actual ticket code (ULIN-YYYY-NNNN or legacy UL-0151 / RG-0151)
        if (preg_match('/\b(ULIN-\d{4}-\d{4}|UL-\d{4}|RG-\d{4})\b/i', $msg, $matches)) {
            $rawCode = strtoupper($matches[1]);
            $aliasMap = [
                'UL-0151' => 'ULIN-2026-0001',
                'RG-0151' => 'ULIN-2026-0001',
                'UL-0150' => 'ULIN-2026-0002',
                'UL-0149' => 'ULIN-2026-0003',
            ];
            $code = $aliasMap[$rawCode] ?? $rawCode;

            $ticket = Ticket::query()
                ->with(['incident', 'assignedUnit', 'assignedExecutor'])
                ->where('ticket_code', $code)
                ->first();

            if (! $ticket || ! Gate::allows('view', $ticket)) {
                return response()->json([
                    'reply' => "Tiket {$code} tidak ditemukan atau Anda tidak memiliki hak akses untuk melihat detailnya.",
                    'links' => [
                        ['label' => 'Buka Pelacakan Permohonan', 'url' => route('panel.pelacakan')],
                    ],
                ]);
            }

            $sla = SlaService::evaluate($ticket, false);
            $statusLabel = UlinPrdService::humanStatus($ticket->status, (int) $ticket->approval_step, (bool) $ticket->needs_revision, $ticket->sub_status);
            $pic = $ticket->assignedExecutor?->name ?: ($ticket->assignedUnit?->name ?? 'Pusat Kendali');

            return response()->json([
                'reply' => "Tiket {$ticket->ticket_code} ({$ticket->title}): status saat ini \"{$statusLabel}\", penanggung jawab {$pic}, SLA: {$sla['label']}.",
                'links' => [
                    ['label' => "Lihat Detail {$ticket->ticket_code}", 'url' => route('panel.pelacakan.detail', $ticket->ticket_code)],
                ],
            ]);
        }

        // 2. Check for Incident Report code (RPT-YYYY-NNNN)
        if (preg_match('/\b(RPT-\d{4}-\d{4})\b/i', $msg, $matches)) {
            $reportCode = strtoupper($matches[1]);
            $report = IncidentReport::query()->where('report_code', $reportCode)->first();

            if (! $report || ! Gate::allows('view', $report)) {
                return response()->json([
                    'reply' => "Laporan kejadian {$reportCode} tidak ditemukan atau Anda tidak memiliki hak akses untuk melihatnya.",
                ]);
            }

            return response()->json([
                'reply' => "Laporan {$report->report_code} ({$report->title}) saat ini berstatus {$report->status}.",
            ]);
        }

        // 3. Active incidents inquiry (verified active incidents only, no PII)
        if (str_contains($lower, 'insiden') || str_contains($lower, 'siaga') || str_contains($lower, 'aktif')) {
            $activeIncidents = Incident::query()
                ->where('status', 'ACTIVE')
                ->orderByDesc('id')
                ->limit(3)
                ->get();

            if ($activeIncidents->isEmpty()) {
                return response()->json([
                    'reply' => 'Saat ini belum ada insiden darurat berstatus AKTIF.',
                    'links' => [
                        ['label' => 'Ajukan Permohonan', 'url' => route('panel.pengajuan')],
                    ],
                ]);
            }

            $summary = $activeIncidents->map(fn (Incident $i): string => "{$i->title} (Siaga {$i->severity_level})")->implode('; ');

            return response()->json([
                'reply' => "Insiden aktif saat ini: {$summary}. Anda dapat memilih insiden aktif tersebut saat mengajukan layanan.",
                'links' => [
                    ['label' => 'Ajukan Layanan Darurat', 'url' => route('panel.pengajuan')],
                ],
            ]);
        }

        // 4. User's pending tasks / approvals / revisions
        if (str_contains($lower, 'tugas') || str_contains($lower, 'antrean') || str_contains($lower, 'menunggu') || str_contains($lower, 'revisi') || str_contains($lower, 'keputusan')) {
            $links = [];
            if ($canonical === 'requester') {
                $myActive = Ticket::query()->where('requester_id', (int) $user['id'])->whereNotIn('status', ['CLOSED', 'REJECTED', 'CANCELLED'])->count();
                $needRevision = Ticket::query()->where('requester_id', (int) $user['id'])->where('needs_revision', true)->count();
                $needConfirm = Ticket::query()->where('requester_id', (int) $user['id'])->where('status', 'VERIFICATION')->count();

                return response()->json([
                    'reply' => "Anda memiliki {$myActive} permohonan aktif, {$needRevision} memerlukan revisi, dan {$needConfirm} menunggu konfirmasi selesai dari Anda.",
                    'links' => [
                        ['label' => 'Lihat Permohonan Saya', 'url' => route('panel.pelacakan')],
                    ],
                ]);
            }

            if ($canonical === 'dispatcher') {
                $pendingReports = IncidentReport::query()->whereIn('status', ['PENDING_VERIFICATION', 'NEEDS_INFORMATION'])->count();
                $openTickets = Ticket::query()->where('status', 'OPEN')->count();

                return response()->json([
                    'reply' => "Saat ini terdapat {$pendingReports} laporan kejadian menunggu verifikasi awal dan {$openTickets} permohonan menunggu triase Posko.",
                    'links' => [
                        ['label' => 'Buka Verifikasi & Triase', 'url' => route('panel.verifikasi-triase')],
                    ],
                ]);
            }

            if ($canonical === 'approver_l1') {
                $count = Ticket::query()->where('status', 'IN_APPROVAL')->where('approval_step', 1)->where('needs_revision', false)->where('assigned_unit_id', (int) ($user['unit_id'] ?: 0))->count();

                return response()->json([
                    'reply' => "Terdapat {$count} permohonan pada unit Anda yang menunggu persetujuan Kepala Unit.",
                    'links' => [
                        ['label' => 'Buka Antrean Persetujuan', 'url' => route('panel.persetujuan')],
                    ],
                ]);
            }

            if ($canonical === 'approver_l2') {
                $count = Ticket::query()->where('status', 'IN_APPROVAL')->where('approval_step', 2)->where('needs_revision', false)->count();

                return response()->json([
                    'reply' => "Terdapat {$count} permohonan yang menunggu keputusan Pimpinan (Tahap 2).",
                    'links' => [
                        ['label' => 'Buka Antrean Persetujuan', 'url' => route('panel.persetujuan')],
                    ],
                ]);
            }

            if ($canonical === 'executor') {
                $queued = Ticket::query()->where('status', 'QUEUED')->where('assigned_unit_id', (int) ($user['unit_id'] ?: 0))->count();
                $inProg = Ticket::query()->where('status', 'IN_PROGRESS')->where('assigned_executor_id', (int) $user['id'])->count();

                return response()->json([
                    'reply' => "Terdapat {$queued} tugas siap diambil di unit Anda dan {$inProg} tugas yang sedang Anda kerjakan.",
                    'links' => [
                        ['label' => 'Buka Tindak Lanjut', 'url' => route('panel.tindak-lanjut')],
                    ],
                ]);
            }
        }

        // 5. Contextual guidance by topic
        if (str_contains($lower, 'pengajuan') || str_contains($lower, 'ajukan')) {
            return response()->json([
                'reply' => 'Untuk mengajukan layanan: buka menu Pengajuan, pilih Insiden Aktif atau laporkan kejadian baru pada Langkah 1, lengkapi kebutuhan layanan & lokasi pada Langkah 2, lalu unggah lampiran dan konfirmasi pada Langkah 3.',
                'links' => UlinAuthService::canAccess($user['role_key'], 'pengajuan')
                    ? [['label' => 'Buka Halaman Pengajuan', 'url' => route('panel.pengajuan')]]
                    : [],
            ]);
        }

        if (str_contains($lower, 'revisi') || str_contains($lower, 'perbaiki')) {
            return response()->json([
                'reply' => 'Jika Operator Posko atau penyetuju meminta kelengkapan/revisi, buka halaman detail tiket Anda atau menu Pengajuan untuk memperbaiki isian tanpa membuat tiket duplikat.',
                'links' => [['label' => 'Buka Pelacakan Permohonan', 'url' => route('panel.pelacakan')]],
            ]);
        }

        if (str_contains($lower, 'status') || str_contains($lower, 'alur')) {
            return response()->json([
                'reply' => 'Alur ULin: Diajukan (Menunggu Verifikasi/Triase) → Dalam Persetujuan (Kepala Unit / Pimpinan) → Siap Dikerjakan Unit → Sedang Dikerjakan → Menunggu Konfirmasi Pemohon → Selesai.',
            ]);
        }

        if (str_contains($lower, 'peta') || str_contains($lower, 'lokasi')) {
            return response()->json([
                'reply' => 'Peta Respons menampilkan sebaran titik kejadian dan permohonan yang berhak Anda lihat menggunakan Leaflet OpenStreetMap.',
                'links' => UlinAuthService::canAccess($user['role_key'], 'peta')
                    ? [['label' => 'Buka Peta Respons', 'url' => route('panel.peta')]]
                    : [],
            ]);
        }

        // Role-tailored navigation overview
        $roleNav = collect(UlinAuthService::menuForRole($user['role_key']))
            ->pluck('label')
            ->implode(', ');

        return response()->json([
            'reply' => "Halo {$user['name']} ({$user['role']}). Ketik kode tiket (mis. ULIN-2026-0001) untuk memeriksa status aktualnya, atau tanyakan tentang pengajuan, revisi, insiden aktif, dan tugas Anda. Menu tersedia: {$roleNav}.",
        ]);
    }
}
