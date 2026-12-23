<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinAuthService;
use App\Support\UlinWorkflowStore;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function index(Request $request): View
    {
        return view('panel.pengajuan', [
            'mode' => $request->query('mode', 'form'),
            'demo' => UlinWorkflowStore::findRequest('UL-0151'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'unit' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:150'],
            'priority' => ['required', 'string', 'max:100'],
            'deadline' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $validated['deadline'])) {
            $validated['deadline'] = Carbon::parse($validated['deadline'])
                ->locale('id')
                ->translatedFormat('d F Y · H.i').' WIB';
        }

        $created = UlinWorkflowStore::createRequest($validated, UlinAuthService::activeUser());

        return redirect()->route('panel.pelacakan', ['q' => $created['code']])
            ->with('status', "Permohonan \"{$created['title']}\" dikirim ({$created['code']}) dan diteruskan ke Rina Mahendra · Verifikator.");
    }
}
