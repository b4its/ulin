<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinWorkflowStore;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $requests = UlinWorkflowStore::allRequests();

        return view('panel.dashboard', [
            'kpis' => UlinWorkflowStore::dashboardKpis(),
            'requests' => $requests,
            'featured' => $requests[0],
        ]);
    }

    public function map(Request $request): View
    {
        $priority = $request->query('prioritas', 'semua');
        $allRequests = UlinWorkflowStore::allRequests();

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
