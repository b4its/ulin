<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ApprovalMatrix;
use App\Models\ServiceCategory;
use App\Models\Unit;
use App\Support\UlinAuthService;
use App\Support\UlinPrdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(): View
    {
        UlinPrdService::ensureSeeded();

        return view('panel.master-data', [
            'units' => Unit::query()->orderBy('id')->get(),
            'categories' => ServiceCategory::query()->with('defaultUnit')->orderBy('id')->get(),
            'matrices' => ApprovalMatrix::query()->with('serviceCategory')->orderBy('service_category_id')->get(),
            'isPimpinan' => UlinAuthService::isAdmin(),
        ]);
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat mengelola master unit kerja.');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:16', 'unique:units,code'],
            'description' => ['nullable', 'string', 'max:400'],
        ]);

        Unit::query()->create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('panel.master-data')->with('status', 'Unit kerja baru berhasil ditambahkan.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat mengelola kategori layanan.');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'default_unit_id' => ['required', 'exists:units,id'],
            'description' => ['nullable', 'string', 'max:400'],
        ]);

        $cat = ServiceCategory::query()->create([
            'name' => $validated['name'],
            'default_unit_id' => (int) $validated['default_unit_id'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        foreach (['CRITICAL' => [2, 6], 'HIGH' => [4, 24], 'MEDIUM' => [12, 48], 'LOW' => [24, 72]] as $urgency => [$resp, $res]) {
            ApprovalMatrix::query()->create([
                'service_category_id' => $cat->id,
                'urgency_level' => $urgency,
                'require_l1' => true,
                'require_l2' => in_array($urgency, ['CRITICAL', 'HIGH'], true),
                'sla_response_hours' => $resp,
                'sla_resolution_hours' => $res,
            ]);
        }

        return redirect()->route('panel.master-data')->with('status', 'Kategori layanan & matriks SLA default berhasil ditambahkan.');
    }

    public function updateMatrix(Request $request, int $id): RedirectResponse
    {
        $matrix = ApprovalMatrix::query()->findOrFail($id);
        $validated = $request->validate([
            'require_l1' => ['nullable', 'boolean'],
            'require_l2' => ['nullable', 'boolean'],
            'sla_response_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'sla_resolution_hours' => ['required', 'integer', 'min:1', 'max:336'],
        ]);

        $matrix->update([
            'require_l1' => (bool) ($validated['require_l1'] ?? false),
            'require_l2' => (bool) ($validated['require_l2'] ?? false),
            'sla_response_hours' => (int) $validated['sla_response_hours'],
            'sla_resolution_hours' => (int) $validated['sla_resolution_hours'],
        ]);

        return redirect()->route('panel.master-data')->with('status', 'Aturan matriks approval & SLA berhasil diperbarui.');
    }

    public function updateUnit(Request $request, int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat mengubah unit kerja.');
        $unit = Unit::query()->findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:16', 'unique:units,code,'.$unit->id],
            'description' => ['nullable', 'string', 'max:400'],
        ]);

        $unit->update([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('panel.master-data')->with('status', "Unit kerja \"{$unit->name}\" berhasil diperbarui.");
    }

    public function destroyUnit(int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat menghapus unit kerja.');
        $unit = Unit::query()->findOrFail($id);
        if (ServiceCategory::query()->where('default_unit_id', $unit->id)->exists()) {
            return redirect()->route('panel.master-data')->with('status', 'Unit kerja yang masih digunakan kategori layanan tidak dapat dihapus.');
        }
        $name = $unit->name;
        $unit->delete();

        return redirect()->route('panel.master-data')->with('status', "Unit kerja \"{$name}\" berhasil dihapus.");
    }

    public function updateCategory(Request $request, int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat mengubah kategori layanan.');
        $cat = ServiceCategory::query()->findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'default_unit_id' => ['required', 'exists:units,id'],
            'description' => ['nullable', 'string', 'max:400'],
        ]);

        $cat->update([
            'name' => $validated['name'],
            'default_unit_id' => (int) $validated['default_unit_id'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('panel.master-data')->with('status', "Kategori \"{$cat->name}\" berhasil diperbarui.");
    }

    public function destroyCategory(int $id): RedirectResponse
    {
        abort_unless(UlinAuthService::isAdmin(), 403, 'Hanya Admin Sistem yang dapat menghapus kategori layanan.');
        $cat = ServiceCategory::query()->withCount('tickets')->findOrFail($id);
        if ($cat->tickets_count > 0) {
            return redirect()->route('panel.master-data')->with('status', 'Kategori yang sudah memiliki tiket layanan tidak dapat dihapus.');
        }
        $name = $cat->name;
        ApprovalMatrix::query()->where('service_category_id', $cat->id)->delete();
        $cat->delete();

        return redirect()->route('panel.master-data')->with('status', "Kategori \"{$name}\" berhasil dihapus.");
    }
}
