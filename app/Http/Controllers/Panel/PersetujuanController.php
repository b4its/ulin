<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use App\Support\UlinWorkflowStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersetujuanController extends Controller
{
    public function index(Request $request): View
    {
        $user = UlinAuthService::activeUser();
        $defaultStage = match ($user['role_key']) {
            'verifikator' => 'verifikasi',
            'kepala_unit' => 'tingkat1',
            default => 'keputusan',
        };

        $kode = $request->query('kode', 'UL-0151');
        $tahap = $request->query('tahap', $defaultStage);
        $aksi = $request->query('aksi');

        return view('panel.persetujuan', [
            'item' => UlinWorkflowStore::findRequest($kode),
            'requests' => UlinWorkflowStore::allRequests(),
            'tahap' => $tahap,
            'aksi' => $aksi,
        ]);
    }

    public function decide(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
            'decision' => ['required', 'in:verifikasi,tingkat1,setujui,revisi,tolak'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = UlinWorkflowStore::applyDecision(
            $validated['code'],
            $validated['decision'],
            $validated['note'] ?? null,
            UlinAuthService::activeUser()
        );

        return redirect()->route('panel.pelacakan.detail', $updated['code'])
            ->with('status', "Status {$updated['code']} diperbarui: {$updated['status']} ({$updated['current_handler']}).");
    }
}
