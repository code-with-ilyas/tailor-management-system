<?php

namespace App\Http\Controllers;

use App\Services\GlobalSearchService;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    /** Full results page: GET /search?q= */
    public function index(Request $request, GlobalSearchService $search)
    {
        $q = trim((string) $request->query('q', ''));
        $results = $search->search($request->user(), $q, 20);

        // Exactly one hit overall: go straight to that Customer Page.
        if ($q !== '' && $results['total'] === 1) {
            $only = $results['customers']->first()
                ?? $results['orders']->first()
                ?? $results['measurements']->first();

            return redirect($only['url']);
        }

        return view('search.index', compact('q', 'results'));
    }

    /** Live dropdown suggestions: GET /search/suggest?q= (JSON). */
    public function suggest(Request $request, GlobalSearchService $search)
    {
        $q = trim((string) $request->query('q', ''));
        $results = $search->search($request->user(), $q, 6);

        return response()->json([
            'q' => $q,
            'total' => $results['total'],
            'groups' => [
                ['key' => 'customers', 'label' => 'Customers', 'items' => $results['customers']->values()],
                ['key' => 'orders', 'label' => 'Orders', 'items' => $results['orders']->values()],
                ['key' => 'measurements', 'label' => 'Measurements', 'items' => $results['measurements']->values()],
            ],
        ]);
    }
}
