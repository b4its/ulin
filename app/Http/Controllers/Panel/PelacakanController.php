<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\UlinWorkflowStore;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PelacakanController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $all = UlinWorkflowStore::allRequests();

        if ($query !== '') {
            $normalized = strtoupper($query);
            if ($normalized === 'RG-0151') {
                $normalized = 'UL-0151';
            }

            $results = array_values(array_filter($all, function (array $item) use ($normalized, $query): bool {
                return str_contains(strtoupper($item['code']), $normalized)
                    || str_contains(strtolower($item['title']), strtolower($query))
                    || str_contains(strtolower($item['location']), strtolower($query));
            }));
        } else {
            $results = $all;
        }

        $selected = $results[0] ?? $all[0];

        return view('panel.pelacakan', [
            'query' => $query,
            'results' => $results,
            'selected' => $selected,
        ]);
    }

    public function show(string $code): View
    {
        return view('panel.pelacakan-detail', [
            'item' => UlinWorkflowStore::findRequest($code),
        ]);
    }
}
