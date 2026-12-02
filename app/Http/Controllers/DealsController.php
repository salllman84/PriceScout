<?php

namespace App\Http\Controllers;

use App\Services\ProductSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Displays verified price drops across all 12 stores, falling back cleanly
 * to the largest multi-store price spreads when no drops exist between scrapes yet.
 */
class DealsController extends Controller
{
    private const PER_PAGE = 15;

    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

    public function index(Request $request): View
    {
        $departments = config('categories.departments', []);
        $requestedDept = trim((string) $request->query('department', ''));
        $activeDepartment = array_key_exists($requestedDept, $departments)
            ? $requestedDept
            : null;

        $result = $this->searchService->fetchDeals($activeDepartment, self::PER_PAGE);
        $sponsoredProducts = $this->searchService->fetchActiveSponsored($activeDepartment, null, 3);

        return view('deals', [
            'products' => $result['products'],
            'sponsoredProducts' => $sponsoredProducts,
            'isFallbackSavings' => $result['is_fallback_savings'],
            'totalPriceDrops' => $result['total_price_drops'],
            'departments' => $departments,
            'activeDepartment' => $activeDepartment,
        ]);
    }
}
