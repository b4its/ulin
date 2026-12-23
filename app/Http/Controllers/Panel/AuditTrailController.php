<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinWorkflowStore;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $filter = $request->query('filter', '');
        $logs = UlinWorkflowStore::allAudits();

        if ($query !== '') {
            $normalized = strtoupper($query);
            if ($normalized === 'RG-0151') {
                $normalized = 'UL-0151';
            }

            $logs = array_values(array_filter($logs, function (array $row) use ($normalized, $query): bool {
                return str_contains(strtoupper($row['reference']), $normalized)
                    || str_contains(strtolower($row['activity']), strtolower($query))
                    || str_contains(strtolower($row['actor']), strtolower($query))
                    || str_contains(strtolower($row['note']), strtolower($query));
            }));
        }

        if ($filter === 'keputusan_bukti') {
            $logs = array_values(array_filter($logs, function (array $row): bool {
                return in_array($row['category'], ['keputusan', 'bukti'], true);
            }));
        }

        return view('panel.audit-trail', [
            'logs' => $logs,
            'query' => $query,
            'filter' => $filter,
        ]);
    }
}
