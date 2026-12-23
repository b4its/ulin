<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinDummyData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $requests = UlinDummyData::requests();

        return view('panel.dashboard', [
            'kpis' => UlinDummyData::dashboardKpis(),
            'requests' => $requests,
            'featured' => $requests[0],
        ]);
    }

    public function map(Request $request): View
    {
        $priority = $request->query('prioritas', 'semua');
        $allRequests = UlinDummyData::requests();

        $filtered = $priority === 'semua'
            ? $allRequests
            : array_values(array_filter(
                $allRequests,
                fn (array $item): bool => strtolower($item['priority']) === strtolower($priority)
            ));

        return view('panel.peta-respons', [
            'requests' => $filtered,
            'allRequests' => $allRequests,
            'selectedPriority' => $priority,
        ]);
    }
}
