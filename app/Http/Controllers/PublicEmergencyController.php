<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\AiDocumentReviewService;
use App\Services\FileStorageService;
use App\Services\IncidentVerificationService;
use App\Services\TicketWorkflowService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicEmergencyController extends Controller
{
    public function index(): View
    {
        UlinPrdService::ensureSeeded();

        $activeIncidents = Incident::query()
            ->with(['creator', 'reports.reporter'])
            ->where('status', 'ACTIVE')
            ->orderByDesc('id')
            ->get();

        $categories = ServiceCategory::query()
            ->with('defaultUnit')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        return view('public.darurat', [
            'activeIncidents' => $activeIncidents,
            'categories' => $categories,
            'activeUser' => UlinAuthService::activeUser(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        UlinPrdService::ensureSeeded();

        $activeUser = UlinAuthService::activeUser();
        $mode = $request->input('incident_mode', 'existing');

        // 1. Validate EVERY required field BEFORE creating any account, ticket, or incident report
        $rules = [];
        if (! $activeUser) {
            $rules['guest_name'] = ['required', 'string', 'min:2', 'max:120'];
        }

        if ($mode === 'new') {
            $rules = array_merge($rules, [
                'new_incident_title' => ['required', 'string', 'max:180'],
                'new_incident_type' => ['required', 'string', 'max:80'],
                'new_incident_type_custom' => ['nullable', 'string', 'max:80'],
                'new_incident_occurred_at' => ['nullable', 'date'],
                'new_incident_location' => ['required', 'string', 'max:255'],
                'new_incident_lat' => ['nullable', 'numeric', 'between:-90,90'],
                'new_incident_lng' => ['nullable', 'numeric', 'between:-180,180'],
                'impact_scope' => ['nullable', 'string', 'max:120'],
                'estimated_affected_count' => ['nullable', 'integer', 'min:1', 'max:100000'],
                'new_incident_description' => ['required', 'string', 'max:2000'],
                'report_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            ]);
        } else {
            $rules = array_merge($rules, [
                'incident_id' => ['required', 'integer', 'exists:incidents,id'],
                'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
                'title' => ['required', 'string', 'max:180'],
                'description' => ['required', 'string', 'max:2000'],
                'reason' => ['nullable', 'string', 'max:1000'],
                'quantity' => ['nullable', 'string', 'max:64'],
                'unit_measure' => ['nullable', 'string', 'max:64'],
                'needed_at' => ['nullable', 'date'],
                'dynamic_fields' => ['nullable', 'array'],
                'requester_urgency' => ['nullable', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
                'location' => ['required', 'string', 'max:255'],
                'lat' => ['nullable', 'numeric', 'between:-90,90'],
                'lng' => ['nullable', 'numeric', 'between:-180,180'],
                'supporting_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
                'needs_triage' => ['nullable', 'boolean'],
            ]);
        }

        $validated = $request->validate($rules, [
            'guest_name.required' => 'Nama lengkap Anda wajib diisi agar akun Pemohon dapat dibuat otomatis.',
            'new_incident_title.required' => 'Judul kejadian baru wajib diisi.',
            'new_incident_type.required' => 'Jenis kejadian wajib dipilih.',
            'new_incident_location.required' => 'Daerah terdampak pada peta wajib dipilih.',
            'new_incident_description.required' => 'Kronologi kejadian wajib diisi.',
            'incident_id.required' => 'Silakan pilih insiden yang sedang terjadi.',
            'service_category_id.required' => 'Silakan pilih kategori layanan.',
            'title.required' => 'Judul kebutuhan layanan wajib diisi.',
            'description.required' => 'Rincian kebutuhan & lokasi wajib diisi.',
            'requester_urgency.required' => 'Tingkat urgensi wajib dipilih.',
            'location.required' => 'Titik lokasi pada peta wajib dipilih.',
            'supporting_attachment.mimes' => 'Format file yang diperbolehkan hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
            'report_attachment.mimes' => 'Format bukti kejadian hanya Gambar (JPG, PNG, WEBP) atau Dokumen PDF.',
        ]);

        // 2. Persist user (if guest) + report/ticket atomically only after full validation passes
        $createdAutoAccount = null;
        $plainPassword = null;
        if (! $activeUser) {
            $fullName = trim((string) $validated['guest_name']);
            $slug = Str::slug($fullName, '.');
            $slug = $slug !== '' ? Str::limit($slug, 24, '') : 'warga';
            $email = "{$slug}.".strtolower(Str::random(5)).'@ulin.b4its.cloud';
            while (User::withTrashed()->where('email', $email)->exists()) {
                $email = "{$slug}.".strtolower(Str::random(6)).'@ulin.b4its.cloud';
            }

            $words = preg_split('/\s+/', $fullName) ?: ['W'];
            $initials = strtoupper(
                substr($words[0], 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : (strlen($words[0]) > 1 ? substr($words[0], 1, 1) : ''))
            );

            $plainPassword = 'Ulin-'.strtoupper(Str::random(4)).'-'.random_int(1000, 9999);

            $createdAutoAccount = DB::transaction(fn (): User => User::query()->create([
                'name' => $fullName,
                'email' => $email,
                'password' => $plainPassword,
                'role_key' => 'pemohon',
                'unit' => 'Masyarakat / Pemohon Umum',
                'initials' => $initials,
                'is_active' => true,
            ]));

            Auth::login($createdAutoAccount);
            $request->session()->regenerate();
            session([
                'ulin_authenticated' => true,
                'ulin_user_id' => $createdAutoAccount->id,
            ]);
            $activeUser = UlinAuthService::activeUser();
        }

        if ($mode === 'new') {
            $attachmentPath = null;
            $attachmentName = null;
            if ($request->hasFile('report_attachment')) {
                $stored = FileStorageService::storePrivate($request->file('report_attachment'), 'reports');
                $attachmentPath = $stored['path'];
                $attachmentName = $stored['original_name'];
            }

            $report = IncidentVerificationService::createReport([
                'title' => $validated['new_incident_title'],
                'incident_type' => UlinPrdService::resolveIncidentType($validated['new_incident_type'], $validated['new_incident_type_custom'] ?? null),
                'occurred_at' => $validated['new_incident_occurred_at'] ?? now(),
                'affected_location' => $validated['new_incident_location'],
                'lat' => $validated['new_incident_lat'] ?? null,
                'lng' => $validated['new_incident_lng'] ?? null,
                'impact_scope' => $validated['impact_scope'] ?? null,
                'estimated_affected_count' => $validated['estimated_affected_count'] ?? null,
                'description' => $validated['new_incident_description'],
                'supporting_attachment' => $attachmentPath,
                'supporting_original_name' => $attachmentName,
            ], $activeUser);

            $accountNotice = $createdAutoAccount
                ? " Akun Pemohon otomatis aktif dengan email {$createdAutoAccount->email}."
                : '';

            $aiNotice = $report->needs_consideration
                ? " AI Sari menandai laporan ini \"Perlu Dipertimbangkan\": {$report->ai_review_note}"
                : ' Dokumen/gambar dinyatakan sesuai oleh AI Sari dan siap diproses.';

            $redirect = redirect()->route('panel.pengajuan')
                ->with('status', "Laporan kejadian baru {$report->report_code} berhasil dikirim.{$aiNotice}{$accountNotice}");

            if ($createdAutoAccount && $plainPassword !== null) {
                $redirect->with('guest_account_card', $this->buildGuestAccountCard(
                    $createdAutoAccount,
                    $plainPassword,
                    'Laporan Kejadian Baru',
                    $report->report_code,
                    $report->title,
                    route('panel.pengajuan')
                ));
            }

            return $redirect;
        }

        if ($request->hasFile('supporting_attachment')) {
            $stored = FileStorageService::storePrivate($request->file('supporting_attachment'), 'attachments');
            $validated['supporting_attachment'] = $stored['path'];
            $validated['supporting_original_name'] = $stored['original_name'];
        }
        $validated['incident_mode'] = 'existing';
        if (! empty($validated['requester_urgency'])) {
            $validated['urgency_level'] = $validated['requester_urgency'];
        }
        $validated['needs_triage'] = true;

        $ticket = TicketWorkflowService::createTicket($validated, $activeUser);

        $accountNotice = $createdAutoAccount
            ? " Akun Pemohon otomatis aktif dengan email {$createdAutoAccount->email}."
            : '';

        $sariUrgLabel = UlinPrdService::humanUrgency((string) ($ticket->ai_suggested_urgency ?: $ticket->urgency_level));
        $aiNotice = $ticket->needs_consideration
            ? " Ditandai \"Perlu Dipertimbangkan\" oleh AI Sari (saran urgensi sementara: {$sariUrgLabel})."
            : " Dinilai sesuai oleh AI Sari (saran urgensi sementara: {$sariUrgLabel}) dan diteruskan ke Operator Posko.";

        $redirect = redirect()->route('panel.pelacakan.detail', $ticket->ticket_code)
            ->with('status', "Pengajuan darurat {$ticket->ticket_code} berhasil dikirim.{$aiNotice}{$accountNotice}");

        if ($createdAutoAccount && $plainPassword !== null) {
            $redirect->with('guest_account_card', $this->buildGuestAccountCard(
                $createdAutoAccount,
                $plainPassword,
                'Permohonan Layanan Darurat',
                $ticket->ticket_code,
                $ticket->title,
                route('panel.pelacakan.detail', $ticket->ticket_code)
            ));
        }

        return $redirect;
    }

    /**
     * Build flash payload for the one-time interactive credential modal & PNG card download.
     *
     * @return array<string, string>
     */
    private function buildGuestAccountCard(
        User $user,
        string $plainPassword,
        string $kind,
        string $code,
        string $title,
        string $trackingUrl
    ): array {
        return [
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'password' => $plainPassword,
            'role' => 'Pemohon',
            'unit' => (string) ($user->unit ?: 'Masyarakat / Pemohon Umum'),
            'initials' => (string) ($user->initials ?: 'PM'),
            'code' => $code,
            'submission_kind' => $kind,
            'submission_title' => $title,
            'login_url' => route('panel.login'),
            'tracking_url' => $trackingUrl,
            'profil_url' => route('panel.profil'),
            'created_at' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i').' WIB',
        ];
    }

    /**
     * Interactive AI Agent Sari assessment on upload, draft save, or pre-submit check.
     */
    public function assessDraft(Request $request): JsonResponse
    {
        $request->validate([
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'incident_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'new_incident_title' => ['nullable', 'string', 'max:255'],
            'new_incident_type' => ['nullable', 'string', 'max:120'],
            'category_or_type' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $catName = trim((string) $request->input('category_or_type', ''));
        if ($catName === '' && $request->filled('service_category_id')) {
            $catName = (string) (ServiceCategory::query()->whereKey((int) $request->input('service_category_id'))->value('name') ?? '');
        }

        $incTitle = '';
        $incType = trim((string) $request->input('new_incident_type', ''));
        if ($request->filled('incident_id')) {
            $inc = Incident::query()->find((int) $request->input('incident_id'));
            if ($inc) {
                $incTitle = (string) $inc->title;
                $incType = (string) ($inc->type ?: $incType);
            }
        } elseif ($request->filled('new_incident_title')) {
            $incTitle = trim((string) $request->input('new_incident_title'));
        }

        $context = [
            'incident_title' => $incTitle,
            'incident_type' => $incType,
            'title' => trim((string) ($request->input('title') ?: $request->input('new_incident_title') ?: '')),
            'category_or_type' => $catName ?: ($incType !== '' ? $incType : 'Layanan Darurat'),
            'location' => trim((string) ($request->input('location') ?: $request->input('new_incident_location') ?: 'Kota Samarinda')),
            'lat' => $request->input('lat', $request->input('new_incident_lat')),
            'lng' => $request->input('lng', $request->input('new_incident_lng')),
            'reason' => trim((string) $request->input('reason', '')),
            'description' => trim((string) ($request->input('description') ?: $request->input('new_incident_description') ?: '')),
        ];

        $assessment = AiDocumentReviewService::assessTemporaryUpload($context, $request->file('attachment'));

        return response()->json([
            'ok' => true,
            'has_attachment' => $request->hasFile('attachment'),
            'content_valid' => (bool) $assessment['content_valid'],
            'needs_consideration' => (bool) $assessment['needs_consideration'],
            'ai_review_status' => (string) $assessment['ai_review_status'],
            'suggested_urgency' => (string) $assessment['suggested_urgency'],
            'suggested_urgency_label' => (string) $assessment['suggested_urgency_label'],
            'review_note' => (string) $assessment['ai_review_note'],
            'audit_preview' => $assessment['ai_review_meta'] ?? null,
        ]);
    }
}
