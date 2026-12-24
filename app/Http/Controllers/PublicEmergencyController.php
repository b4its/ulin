<?php

namespace App\Http\Controllers;

use App\Enums\IncidentReportStatus;
use App\Models\Incident;
use App\Models\IncidentReport;
use App\Models\ServiceCategory;
use App\Models\UlinNotification;
use App\Models\User;
use App\Services\FileStorageService;
use App\Services\TicketWorkflowService;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        $createdAutoAccount = null;

        if (! $activeUser) {
            $guestData = $request->validate([
                'guest_name' => ['required', 'string', 'min:2', 'max:120'],
            ], [
                'guest_name.required' => 'Nama lengkap Anda wajib diisi agar akun Pemohon dapat dibuat otomatis.',
            ]);

            $fullName = trim($guestData['guest_name']);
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

            $userModel = User::query()->create([
                'name' => $fullName,
                'email' => $email,
                'password' => Str::random(16),
                'role_key' => 'pemohon',
                'unit' => 'Masyarakat / Pemohon Umum',
                'initials' => $initials,
                'is_active' => true,
            ]);

            Auth::login($userModel);
            $request->session()->regenerate();
            session([
                'ulin_authenticated' => true,
                'ulin_user_id' => $userModel->id,
            ]);
            $activeUser = UlinAuthService::activeUser();
            $createdAutoAccount = $userModel;
        }

        $mode = $request->input('incident_mode', 'existing');

        if ($mode === 'new') {
            $repData = $request->validate([
                'new_incident_title' => ['required', 'string', 'max:180'],
                'new_incident_type' => ['nullable', 'string', 'max:80'],
                'new_incident_location' => ['nullable', 'string', 'max:255'],
                'new_incident_lat' => ['nullable', 'numeric', 'between:-0.68,-0.31'],
                'new_incident_lng' => ['nullable', 'numeric', 'between:117.01,117.31'],
                'estimated_affected_count' => ['nullable', 'integer', 'min:1', 'max:100000'],
                'new_incident_description' => ['required', 'string', 'max:2000'],
                'report_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            ]);

            $attachmentPath = null;
            $attachmentName = null;
            if ($request->hasFile('report_attachment')) {
                $stored = FileStorageService::storePrivate($request->file('report_attachment'), 'reports');
                $attachmentPath = $stored['path'];
                $attachmentName = $stored['original_name'];
            }

            $reportCode = sprintf('REP-%s-%04d', date('Y'), IncidentReport::query()->count() + 1);
            $report = IncidentReport::query()->create([
                'report_code' => $reportCode,
                'reporter_id' => (int) $activeUser['id'],
                'title' => $repData['new_incident_title'],
                'incident_type' => $repData['new_incident_type'] ?? 'Lainnya',
                'occurred_at' => now(),
                'affected_location' => $repData['new_incident_location'] ?: 'Kota Samarinda',
                'lat' => $repData['new_incident_lat'] ?? null,
                'lng' => $repData['new_incident_lng'] ?? null,
                'estimated_affected_count' => $repData['estimated_affected_count'] ?? null,
                'description' => $repData['new_incident_description'],
                'supporting_attachment' => $attachmentPath,
                'supporting_original_name' => $attachmentName,
                'status' => IncidentReportStatus::PendingVerification->value,
            ]);

            UlinNotification::query()->create([
                'user_id' => (int) $activeUser['id'],
                'type' => 'INCIDENT_REPORT_SUBMITTED',
                'scope' => 'ROLE',
                'priority' => 'HIGH',
                'role_key' => 'verifikator',
                'title' => "Laporan Kejadian Baru: {$report->report_code}",
                'message' => "{$activeUser['name']} melaporkan kejadian \"{$report->title}\" dari halaman darurat publik untuk diaudit Posko.",
                'action_url' => '/panel/verifikasi-triase',
                'dedup_key' => "report-submit-{$report->id}",
            ]);

            $accountNotice = $createdAutoAccount
                ? " Akun Pemohon otomatis aktif dengan email {$createdAutoAccount->email}."
                : '';

            return redirect()->route('panel.pengajuan')
                ->with('status', "Laporan kejadian baru {$report->report_code} berhasil dikirim untuk diaudit Posko.{$accountNotice}");
        }

        $validated = $request->validate([
            'incident_id' => ['required', 'integer', 'exists:incidents,id'],
            'service_category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:2000'],
            'requester_urgency' => ['required', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
            'location' => ['required', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-0.68,-0.31'],
            'lng' => ['nullable', 'numeric', 'between:117.01,117.31'],
            'supporting_attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        if ($request->hasFile('supporting_attachment')) {
            $stored = FileStorageService::storePrivate($request->file('supporting_attachment'), 'attachments');
            $validated['supporting_attachment'] = $stored['path'];
            $validated['supporting_original_name'] = $stored['original_name'];
        }
        $validated['incident_mode'] = 'existing';

        $ticket = TicketWorkflowService::createTicket($validated, $activeUser);

        $accountNotice = $createdAutoAccount
            ? " Akun Pemohon otomatis aktif dengan email {$createdAutoAccount->email}."
            : '';

        return redirect()->route('panel.pelacakan.detail', $ticket->ticket_code)
            ->with('status', "Pengajuan darurat {$ticket->ticket_code} berhasil dikirim.{$accountNotice}");
    }
}
