<?php

namespace App\Http\Controllers;

use App\Services\ProductSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Provides fast JSON product suggestions for the live hero and header search autocomplete.
 */
class SearchSuggestController extends Controller
{
    public function __construct(
        private readonly ProductSearchService $searchService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $suggestions = $this->searchService->fetchSuggestions($query, 6);

        return response()->json($suggestions->values()->all());
    }
}
