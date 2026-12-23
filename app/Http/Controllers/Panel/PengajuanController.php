<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinDummyData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function index(Request $request): View
    {
        return view('panel.pengajuan', [
            'mode' => $request->query('mode', 'form'),
            'demo' => UlinDummyData::findRequest('UL-0151'),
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

        return redirect()->route('panel.pelacakan', ['q' => 'UL-0151'])
            ->with('status', "Permohonan \"{$validated['title']}\" berhasil dikirim dan dicatat dengan nomor UL-0151.");
    }
}
