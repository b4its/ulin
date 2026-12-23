<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinDummyData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersetujuanController extends Controller
{
    public function index(Request $request): View
    {
        $kode = $request->query('kode', 'UL-0151');
        $tahap = $request->query('tahap', 'keputusan');
        $aksi = $request->query('aksi');

        return view('panel.persetujuan', [
            'item' => UlinDummyData::findRequest($kode),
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

        $messages = [
            'verifikasi' => "Permohonan {$validated['code']} telah diverifikasi dan diteruskan ke Kepala Unit.",
            'tingkat1' => "Persetujuan tingkat 1 untuk {$validated['code']} tercatat. Menunggu keputusan pimpinan.",
            'setujui' => "Permohonan {$validated['code']} disetujui pimpinan dan diteruskan ke petugas lapangan.",
            'revisi' => "Permintaan revisi untuk {$validated['code']} telah dikirim ke unit pemohon.",
            'tolak' => "Penolakan permohonan {$validated['code']} telah dicatat dalam riwayat audit.",
        ];

        return redirect()->route('panel.pelacakan.detail', $validated['code'])
            ->with('status', $messages[$validated['decision']]);
    }
}
