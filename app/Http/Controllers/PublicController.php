<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\ServiceCategory;
use App\Support\UlinAuthService;
use App\Support\UlinDummyData;
use App\Support\UlinPrdService;
use Illuminate\View\View;

class PublicController extends Controller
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

        return view('public.home', [
            'featuredRequest' => UlinDummyData::findRequest('UL-0151'),
            'users' => UlinDummyData::users(),
            'activeIncidents' => $activeIncidents,
            'categories' => $categories,
            'activeUser' => UlinAuthService::activeUser(),
        ]);
    }
}
