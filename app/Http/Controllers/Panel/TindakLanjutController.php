<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use App\Support\UlinWorkflowStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TindakLanjutController extends Controller
{
    public function index(Request $request): View
    {
        $kode = $request->query('kode', 'UL-0151');
        $tahap = $request->query('tahap', 'pelaksanaan');

        return view('panel.tindak-lanjut', [
            'item' => UlinWorkflowStore::findRequest($kode),
            'requests' => UlinWorkflowStore::allRequests(),
            'tahap' => $tahap,
        ]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
            'proof_file' => ['nullable', 'string', 'max:255'],
        ]);

        $fileName = $validated['proof_file'] ?: "bukti-pemenuhan-{$validated['code']}.pdf";
        $updated = UlinWorkflowStore::completeFollowUp(
            $validated['code'],
            $fileName,
            UlinAuthService::activeUser()
        );

        return redirect()->route('panel.tindak-lanjut', ['kode' => $updated['code'], 'tahap' => 'selesai'])
            ->with('status', "Bukti {$fileName} tersimpan. Permohonan {$updated['code']} ditandai selesai.");
    }
}
