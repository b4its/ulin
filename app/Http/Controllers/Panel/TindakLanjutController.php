<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinDummyData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TindakLanjutController extends Controller
{
    public function index(Request $request): View
    {
        $kode = $request->query('kode', 'UL-0151');
        $tahap = $request->query('tahap', 'pelaksanaan');

        return view('panel.tindak-lanjut', [
            'item' => UlinDummyData::findRequest($kode),
            'tahap' => $tahap,
        ]);
    }
}
