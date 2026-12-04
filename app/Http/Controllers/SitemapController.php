<?php

namespace App\Http\Controllers;

use App\Models\BuyingGuide;
use App\Models\DirectProduct;
use App\Models\Product;
use App\Services\ProductSearchService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

/**
 * Generates dynamic XML sitemaps (sitemap index, static/department pages,
 * and 1,000-URL chunked product sitemaps) for search engine indexing.
 */
class SitemapController extends Controller
{
    private const PRODUCT_CHUNK_SIZE = 1000;

    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

    /**
     * Serve /sitemap.xml pointing to static pages and chunked product sitemaps.
     */
    public function index(): Response
    {
        $productCount = Product::query()
            ->whereNotNull('slug')
            ->whereHas('listings', fn (Builder $q) => $this->searchService->scopeActiveListings($q))
            ->count();

        $totalProductSitemaps = max(1, (int) ceil($productCount / self::PRODUCT_CHUNK_SIZE));
        $lastMod = now()->toAtomString();

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            '  <sitemap>',
            '    <loc>'.$this->xmlEscape(route('sitemaps.pages')).'</loc>',
            '    <lastmod>'.$lastMod.'</lastmod>',
            '  </sitemap>',
        ];

        for ($page = 1; $page <= $totalProductSitemaps; $page++) {
            $lines[] = '  <sitemap>';
            $lines[] = '    <loc>'.$this->xmlEscape(route('sitemaps.products', ['page' => $page])).'</loc>';
            $lines[] = '    <lastmod>'.$lastMod.'</lastmod>';
            $lines[] = '  </sitemap>';
        }

        $lines[] = '</sitemapindex>';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Serve /sitemaps/pages.xml listing home, all 5 departments, and all 23 categories.
     */
    public function pages(): Response
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('deals'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('wholesale.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('guides.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('trust.about'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('trust.privacy'), 'priority' => '0.4', 'changefreq' => 'monthly'],
            ['loc' => route('trust.warranty'), 'priority' => '0.5', 'changefreq' => 'monthly'],
        ];

        DirectProduct::query()
            ->active()
            ->orderBy('id')
            ->get(['slug'])
            ->each(function (DirectProduct $directProduct) use (&$urls): void {
                $urls[] = [
                    'loc' => route('wholesale.show', $directProduct->slug),
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                ];
            });

        BuyingGuide::query()
            ->published()
            ->orderByDesc('published_at')
            ->get(['slug'])
            ->each(function (BuyingGuide $guide) use (&$urls): void {
                $urls[] = [
                    'loc' => route('guides.show', $guide->slug),
                    'priority' => '0.7',
                    'changefreq' => 'weekly',
                ];
            });

        foreach (config('categories.departments', []) as $deptSlug => $meta) {
            $urls[] = [
                'loc' => route('department.show', ['department' => $deptSlug]),
                'priority' => '0.9',
                'changefreq' => 'daily',
            ];
        }

        foreach (config('categories.items', []) as $catSlug => $meta) {
            $deptSlug = $meta['department'] ?? null;
            if (! $deptSlug || $catSlug === $deptSlug) {
                continue;
            }

            $urls[] = [
                'loc' => route('department.show', ['department' => $deptSlug, 'category' => $catSlug]),
                'priority' => '0.8',
                'changefreq' => 'daily',
            ];
        }

        foreach (config('categories.budget_pages', []) as $budgetPage) {
            $deptSlug = $budgetPage['department'] ?? null;
            $catSlug = $budgetPage['category'] ?? null;
            $budget = (int) ($budgetPage['budget'] ?? 0);

            if (! $deptSlug || $budget <= 0) {
                continue;
            }

            $loc = ($catSlug && $catSlug !== $deptSlug)
                ? route('budget.category', ['department' => $deptSlug, 'category' => $catSlug, 'budget' => $budget])
                : route('budget.department', ['department' => $deptSlug, 'budget' => $budget]);

            $urls[] = [
                'loc' => $loc,
                'priority' => '0.8',
                'changefreq' => 'daily',
            ];
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $item) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.$this->xmlEscape($item['loc']).'</loc>';
            $lines[] = '    <changefreq>'.$item['changefreq'].'</changefreq>';
            $lines[] = '    <priority>'.$item['priority'].'</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Serve /sitemaps/products-{page}.xml with up to 1,000 canonical product URLs.
     */
    public function products(int $page): Response
    {
        abort_if($page < 1, 404);

        $products = Product::query()
            ->whereNotNull('slug')
            ->whereHas('listings', fn (Builder $q) => $this->searchService->scopeActiveListings($q))
            ->orderBy('id')
            ->forPage($page, self::PRODUCT_CHUNK_SIZE)
            ->get(['slug', 'updated_at']);

        abort_if($page > 1 && $products->isEmpty(), 404);

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($products as $product) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.$this->xmlEscape(route('product.show', $product->slug)).'</loc>';
            if ($product->updated_at !== null) {
                $lines[] = '    <lastmod>'.$product->updated_at->toAtomString().'</lastmod>';
            }
            $lines[] = '    <changefreq>daily</changefreq>';
            $lines[] = '    <priority>0.7</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
