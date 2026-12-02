<?php

namespace App\Http\Controllers;

use App\Domain\Compare\ProductComparisonService;
use App\Domain\Trust\StoreReliabilityScorer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Renders side-by-side product comparisons for both shopper compare trays (/compare?products=...)
 * and indexable head-to-head SEO matchup pages (/compare/{slugA}-vs-{slugB}).
 */
class CompareController extends Controller
{
    public function __construct(
        private readonly ProductComparisonService $comparisonService,
        private readonly StoreReliabilityScorer $reliabilityScorer,
    ) {}

    public function index(Request $request): View
    {
        $raw = (string) $request->query('products', '');
        $slugs = array_values(array_filter(array_map('trim', explode(',', $raw))));
        $items = $this->comparisonService->hydrateProducts($slugs);

        $this->comparisonService->logComparison($items, $request->userAgent());

        return view('compare', [
            'items' => $items,
            'isVersusSeo' => false,
            'seoTitle' => 'Compare Tech Products Side-by-Side | PriceScout',
            'metaDescription' => 'Compare live PKR prices, Deal Scores, store availability, and specs side-by-side across 12 online stores.',
            'canonicalUrl' => route('compare.index'),
            'storeScores' => $this->reliabilityScorer->getAllScores(),
        ]);
    }

    public function versus(Request $request, string $slugA, string $slugB): View
    {
        abort_if($slugA === '' || $slugB === '' || $slugA === $slugB, 404);

        $items = $this->comparisonService->hydrateProducts([$slugA, $slugB]);
        abort_if($items->count() < 2, 404);

        $this->comparisonService->logComparison($items, $request->userAgent());

        $titleA = $items[0]['title'];
        $titleB = $items[1]['title'];

        return view('compare', [
            'items' => $items,
            'isVersusSeo' => true,
            'seoTitle' => "{$titleA} vs {$titleB} Price & Specs in Pakistan | PriceScout",
            'metaDescription' => "Side-by-side PKR price comparison for {$titleA} vs {$titleB} across 12 Pakistani and international tech stores.",
            'canonicalUrl' => route('compare.versus', ['slugA' => $slugA, 'slugB' => $slugB]),
            'storeScores' => $this->reliabilityScorer->getAllScores(),
        ]);
    }
}
