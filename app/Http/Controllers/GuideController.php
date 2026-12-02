<?php

namespace App\Http\Controllers;

use App\Domain\Content\GuideContentRenderer;
use App\Models\BuyingGuide;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Renders public SEO Buying Guides (/guides and /guides/{slug}) with batched
 * live auto-updating price cards hydrated from [product:slug] shortcodes.
 */
class GuideController extends Controller
{
    public function index(Request $request): View
    {
        $departments = config('categories.departments', []);
        $requestedDept = trim((string) $request->query('department', ''));
        $activeDepartment = array_key_exists($requestedDept, $departments) ? $requestedDept : null;

        $query = BuyingGuide::query()
            ->published()
            ->with('author:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($activeDepartment !== null) {
            $query->where('department_slug', $activeDepartment);
        }

        return view('guides.index', [
            'guides' => $query->paginate(12)->withQueryString(),
            'departments' => $departments,
            'activeDepartment' => $activeDepartment,
        ]);
    }

    public function show(string $slug, GuideContentRenderer $renderer): View
    {
        $guide = BuyingGuide::query()
            ->published()
            ->with('author:id,name')
            ->where('slug', $slug)
            ->firstOrFail();

        $renderedHtml = $renderer->render($guide->body_markdown);

        $articleJsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $guide->meta_title ?: $guide->title,
            'description' => $guide->meta_description ?: $guide->excerpt,
            'datePublished' => ($guide->published_at ?? $guide->created_at)?->toIso8601String(),
            'dateModified' => $guide->updated_at?->toIso8601String(),
            'author' => [
                '@type' => 'Organization',
                'name' => $guide->author?->name ?? 'PriceScout Editorial Team',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'PriceScout',
            ],
            'mainEntityOfPage' => route('guides.show', $guide->slug),
        ];

        return view('guides.show', [
            'guide' => $guide,
            'renderedHtml' => $renderedHtml,
            'articleJsonLd' => $articleJsonLd,
        ]);
    }
}
