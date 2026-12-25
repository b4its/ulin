<?php

namespace App\Http\Controllers\Panel;

use App\Enums\IncidentReportStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\ApprovalMatrix;
use App\Models\IncidentReport;
use App\Models\ServiceCategory;
use App\Models\Ticket;
use App\Models\Unit;
use App\Services\AiDocumentReviewService;
use App\Services\AuditService;
use App\Support\UlinAuthService;
use App\Support\UlinDesignSettings;
use App\Support\UlinPrdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(Request $request): View
    {
        UlinPrdService::ensureSeeded();
        $tab = (string) $request->query('tab', 'tampilan');
        if (! in_array($tab, ['tampilan', 'unit', 'kategori', 'operasional', 'pertimbangan'], true)) {
            $tab = 'tampilan';
        }

        $pendingConsiderationTickets = Ticket::query()
            ->with(['requester', 'serviceCategory', 'incident'])
            ->where('needs_consideration', true)
            ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InApproval->value])
            ->orderByDesc('id')
            ->get();

        $pendingConsiderationReports = IncidentReport::query()
            ->with(['reporter'])
            ->where('needs_consideration', true)
            ->whereIn('status', [IncidentReportStatus::PendingVerification->value, IncidentReportStatus::NeedsInformation->value])
            ->orderByDesc('id')
            ->get();

        $considerationItems = collect()
            ->merge($pendingConsiderationTickets->map(fn (Ticket $t): array => [
                'kind' => 'Permohonan Layanan',
                'code' => $t->ticket_code,
                'title' => $t->title,
                'actor' => $t->requester?->name ?? 'Pemohon',
                'location' => $t->location,
                'note' => $t->ai_review_note ?: 'Ditandai Perlu Dipertimbangkan sesuai kebijakan default sistem.',
                'url' => route('panel.pelacakan.detail', $t->ticket_code),
            ]))
            ->merge($pendingConsiderationReports->map(fn (IncidentReport $r): array => [
                'kind' => 'Laporan Kejadian Baru',
                'code' => $r->report_code,
                'title' => $r->title,
                'actor' => $r->reporter?->name ?? 'Pelapor',
                'location' => $r->affected_location,
                'note' => $r->ai_review_note ?: 'Ditandai Perlu Dipertimbangkan sesuai kebijakan default sistem.',
                'url' => route('panel.verifikasi-triase', ['report' => $r->report_code]),
            ]))
            ->values();

        return view('panel.pengaturan', [
            'tab' => $tab,
            'design' => UlinDesignSettings::current(),
            'units' => Unit::query()->orderBy('id')->get(),
            'categories' => ServiceCategory::query()->with('defaultUnit')->orderBy('id')->get(),
            'considerationItems' => $considerationItems,
            'considerationStats' => [
                'tickets' => $pendingConsiderationTickets->count(),
                'reports' => $pendingConsiderationReports->count(),
                'total' => $considerationItems->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'font_family' => ['required', Rule::in(array_keys(UlinDesignSettings::fontCatalog()))],
            'font_scale' => ['required', 'in:90,100,110,120'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'border_radius' => ['required', 'in:8,16,24'],
            'default_theme' => ['required', 'in:system,light,dark'],
            'layout_density' => ['required', 'in:compact,comfortable,spacious'],
            'tts_voice_profile' => ['nullable', Rule::in(array_keys(UlinDesignSettings::ttsProfiles()))],
            'tts_voice_speaker' => ['nullable', 'string', 'max:120'],
            'tts_rate' => ['nullable', 'in:0.75,0.9,1.0,1.15,1.3'],
        ]);

        UlinDesignSettings::save($validated);
        $actor = UlinAuthService::activeUser();

        AuditService::record(
            'SETTINGS-DESIGN',
            'Pengaturan Tampilan Diperbarui',
            'Pengaturan desain & suara aksesibilitas disimpan.',
            'konfigurasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role']
        );

        return redirect()->route('panel.pengaturan', ['tab' => 'tampilan'])
            ->with('status', 'Pengaturan desain halaman disimpan secara global untuk semua pengguna.');
    }

    public function updateOperational(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'timezone' => ['required', 'timezone'],
            'auto_close_enabled' => ['nullable', 'boolean'],
            'auto_close_hours' => ['required', 'integer', 'min:12', 'max:336'],
        ], [
            'timezone.required' => 'Zona waktu sistem wajib dipilih.',
            'auto_close_hours.required' => 'Batas waktu auto-close (jam) wajib diisi.',
            'auto_close_hours.min' => 'Batas waktu auto-close minimal 12 jam.',
        ]);

        UlinDesignSettings::save([
            'timezone' => $validated['timezone'],
            'auto_close_enabled' => $request->boolean('auto_close_enabled') ? '1' : '0',
            'auto_close_hours' => (string) $validated['auto_close_hours'],
        ]);

        $actor = UlinAuthService::activeUser();
        AuditService::record(
            'SETTINGS-OPS',
            'Kebijakan Operasional Diperbarui',
            "Timezone: {$validated['timezone']}, Auto-close: ".($request->boolean('auto_close_enabled') ? "{$validated['auto_close_hours']} jam" : 'Nonaktif'),
            'konfigurasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role']
        );

        return redirect()->route('panel.pengaturan', ['tab' => 'operasional'])
            ->with('status', 'Kebijakan operasional & zona waktu berhasil disimpan.');
    }

    public function updateConsiderationPolicy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ai_review_default_status' => ['required', 'in:PERLU_DIPERTIMBANGKAN,LOLOS_JIKA_TANPA_MASALAH'],
        ]);

        UlinDesignSettings::save([
            'ai_review_default_status' => $validated['ai_review_default_status'],
        ]);

        $actor = UlinAuthService::activeUser();
        AuditService::record(
            'SETTINGS-AI-SARI',
            'Kebijakan Default AI Sari Diperbarui',
            "Kebijakan default pemeriksaan dokumen diatur ke {$validated['ai_review_default_status']}.",
            'konfigurasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role']
        );

        return redirect()->route('panel.pengaturan', ['tab' => 'pertimbangan'])
            ->with('status', 'Kebijakan default pemeriksaan AI Sari berhasil disimpan.');
    }

    public function rejectAllConsideration(Request $request): RedirectResponse
    {
        UlinPrdService::ensureSeeded();
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan massal wajib diisi.',
        ]);

        $actor = UlinAuthService::activeUser();
        $result = AiDocumentReviewService::rejectAllNeedingConsideration($actor, $validated['rejection_reason'] ?? null);
        $total = $result['tickets'] + $result['reports'];

        $msg = $total > 0
            ? "Berhasil menolak {$total} pengajuan/laporan yang bertanda Perlu Dipertimbangkan ({$result['tickets']} permohonan, {$result['reports']} laporan kejadian)."
            : 'Tidak ada pengajuan atau laporan aktif yang bertanda Perlu Dipertimbangkan.';

        return redirect()->route('panel.pengaturan', ['tab' => 'pertimbangan'])
            ->with('status', $msg);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'default_unit_id' => ['required', 'exists:units,id'],
            'description' => ['nullable', 'string', 'max:400'],
        ], [
            'name.required' => 'Nama kategori layanan wajib diisi.',
            'default_unit_id.required' => 'Unit penanggung jawab kategori wajib dipilih.',
        ]);

        $cat = ServiceCategory::query()->create([
            'name' => trim($validated['name']),
            'default_unit_id' => (int) $validated['default_unit_id'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        foreach (['CRITICAL' => [2, 6], 'HIGH' => [4, 24], 'MEDIUM' => [12, 48], 'LOW' => [24, 72]] as $urg => [$resp, $res]) {
            ApprovalMatrix::query()->firstOrCreate(
                ['service_category_id' => $cat->id, 'urgency_level' => $urg],
                ['require_l1' => true, 'require_l2' => in_array($urg, ['CRITICAL', 'HIGH'], true), 'sla_response_hours' => $resp, 'sla_resolution_hours' => $res]
            );
        }

        return redirect()->route('panel.pengaturan', ['tab' => 'kategori'])
            ->with('status', "Kategori layanan \"{$cat->name}\" berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, int $id): RedirectResponse
    {
        $cat = ServiceCategory::query()->findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'default_unit_id' => ['required', 'exists:units,id'],
            'description' => ['nullable', 'string', 'max:400'],
        ], [
            'name.required' => 'Nama kategori layanan wajib diisi.',
            'default_unit_id.required' => 'Unit penanggung jawab kategori wajib dipilih.',
        ]);

        $cat->update([
            'name' => trim($validated['name']),
            'default_unit_id' => (int) $validated['default_unit_id'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('panel.pengaturan', ['tab' => 'kategori'])
            ->with('status', "Kategori layanan \"{$cat->name}\" berhasil diperbarui.");
    }

    public function destroyCategory(int $id): RedirectResponse
    {
        $cat = ServiceCategory::query()->findOrFail($id);
        if (Ticket::query()->where('service_category_id', $cat->id)->exists()) {
            return redirect()->route('panel.pengaturan', ['tab' => 'kategori'])
                ->with('status', "Kategori \"{$cat->name}\" masih digunakan pada tiket layanan sehingga tidak dapat dihapus.");
        }

        $name = $cat->name;
        ApprovalMatrix::query()->where('service_category_id', $cat->id)->delete();
        $cat->delete();

        return redirect()->route('panel.pengaturan', ['tab' => 'kategori'])
            ->with('status', "Kategori layanan \"{$name}\" berhasil dihapus.");
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16', Rule::unique('units', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:400'],
        ], [
            'code.required' => 'Kode unit wajib diisi.',
            'code.unique' => 'Kode unit tersebut sudah terdaftar.',
            'name.required' => 'Nama unit organisasi wajib diisi.',
        ]);

        $unit = Unit::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('panel.pengaturan', ['tab' => 'unit'])
            ->with('status', "Unit organisasi \"{$unit->name}\" berhasil ditambahkan.");
    }

    public function updateUnit(Request $request, int $id): RedirectResponse
    {
        $unit = Unit::query()->findOrFail($id);
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16', Rule::unique('units', 'code')->ignore($unit->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:400'],
        ], [
            'code.required' => 'Kode unit wajib diisi.',
            'code.unique' => 'Kode unit tersebut sudah terdaftar.',
            'name.required' => 'Nama unit organisasi wajib diisi.',
        ]);

        $unit->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('panel.pengaturan', ['tab' => 'unit'])
            ->with('status', "Unit organisasi \"{$unit->name}\" berhasil diperbarui.");
    }

    public function destroyUnit(int $id): RedirectResponse
    {
        $unit = Unit::query()->findOrFail($id);
        if (ServiceCategory::query()->where('default_unit_id', $unit->id)->exists() || Ticket::query()->where('assigned_unit_id', $unit->id)->exists()) {
            return redirect()->route('panel.pengaturan', ['tab' => 'unit'])
                ->with('status', "Unit \"{$unit->name}\" masih digunakan oleh kategori layanan atau tiket sehingga tidak dapat dihapus.");
        }

        $name = $unit->name;
        $unit->delete();

        return redirect()->route('panel.pengaturan', ['tab' => 'unit'])
            ->with('status', "Unit organisasi \"{$name}\" berhasil dihapus.");
    }

    public function reset(): RedirectResponse
    {
        abort_if(app()->isProduction() || ! config('ulin.demo_mode', false), 403, 'Operasi reset pengaturan dinonaktifkan di lingkungan production.');

        UlinDesignSettings::reset();

        return redirect()->route('panel.pengaturan')
            ->with('status', 'Pengaturan desain halaman dikembalikan ke standar awal.');
    }
}
