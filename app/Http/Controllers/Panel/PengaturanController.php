<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ApprovalMatrix;
use App\Models\ServiceCategory;
use App\Models\Unit;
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

        return view('panel.pengaturan', [
            'tab' => $tab,
            'design' => UlinDesignSettings::current(),
            'units' => Unit::query()->orderBy('id')->get(),
            'categories' => ServiceCategory::query()->with('defaultUnit')->orderBy('id')->get(),
            'matrices' => ApprovalMatrix::query()->with(['serviceCategory', 'unit'])->orderBy('service_category_id')->orderBy('id')->get(),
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

    public function updateMatrix(Request $request, int $id): RedirectResponse
    {
        $matrix = ApprovalMatrix::query()->findOrFail($id);
        $validated = $request->validate([
            'require_l1' => ['nullable', 'boolean'],
            'require_l2' => ['nullable', 'boolean'],
            'fast_track_critical' => ['nullable', 'boolean'],
            'sla_response_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'sla_resolution_hours' => ['required', 'integer', 'min:1', 'max:2160'],
            'escalation_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'resource_threshold' => ['nullable', 'string', 'max:120'],
            'authority_limit' => ['nullable', 'string', 'max:120'],
        ]);

        $before = $matrix->only(['require_l1', 'require_l2', 'sla_response_hours', 'sla_resolution_hours']);
        $matrix->update([
            'require_l1' => $request->boolean('require_l1'),
            'require_l2' => $request->boolean('require_l2'),
            'fast_track_critical' => $request->boolean('fast_track_critical'),
            'sla_response_hours' => (int) $validated['sla_response_hours'],
            'sla_resolution_hours' => (int) $validated['sla_resolution_hours'],
            'escalation_hours' => $validated['escalation_hours'] ?? null,
            'resource_threshold' => $validated['resource_threshold'] ?? null,
            'authority_limit' => $validated['authority_limit'] ?? null,
        ]);

        $actor = UlinAuthService::activeUser();
        AuditService::record(
            "MATRIX-{$matrix->id}",
            'Matriks Persetujuan & SLA Diperbarui',
            "Kebijakan {$matrix->serviceCategory?->name} ({$matrix->urgency_level}) diperbarui.",
            'konfigurasi',
            (int) $actor['id'],
            $actor['name'],
            $actor['role'],
            'approval_matrix',
            $matrix->id,
            $before,
            $matrix->only(['require_l1', 'require_l2', 'sla_response_hours', 'sla_resolution_hours'])
        );

        return redirect()->route('panel.pengaturan', ['tab' => 'matriks'])
            ->with('status', 'Kebijakan Matriks Persetujuan & SLA berhasil diperbarui.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'default_unit_id' => ['required', 'exists:units,id'],
            'description' => ['nullable', 'string', 'max:400'],
        ]);

        $cat = ServiceCategory::query()->create([
            'name' => $validated['name'],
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

    public function storeUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16', Rule::unique('units', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:400'],
        ]);

        $unit = Unit::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('panel.pengaturan', ['tab' => 'kategori'])
            ->with('status', "Unit organisasi \"{$unit->name}\" berhasil ditambahkan.");
    }

    public function reset(): RedirectResponse
    {
        abort_if(app()->isProduction() || ! config('ulin.demo_mode', false), 403, 'Operasi reset pengaturan dinonaktifkan di lingkungan production.');

        UlinDesignSettings::reset();

        return redirect()->route('panel.pengaturan')
            ->with('status', 'Pengaturan desain halaman dikembalikan ke standar awal.');
    }
}
