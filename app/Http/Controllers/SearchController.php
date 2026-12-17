<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRequest;
use App\Services\PaginatorService;
use App\Services\PostService;
use App\Services\SeoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private SeoService $seoService,
        private PostService $postService,
        private PaginatorService $paginatorService
    ) {}

    public function index(SearchRequest $request): View
    {
        $query = $request->validated('search');
        $page = (int) ($request->validated('page') ?? 1);

        $searches = $this->postService->search($query, (int) config('pagination.postsPerPage'), $page);
        $this->paginatorService->ensurePageExists($searches);

        $seo = $this->seoService->getSeoData($request, '— «' . $query . '»');
        $seo['robots'] = 'noindex,follow';

        return view('search.index', compact('seo', 'query', 'searches'));
    }

    /**
     * JSON-подсказки для панели поиска в шапке. Короткий или некорректный
     * запрос — пустой список без 422, чтобы не засорять лог ошибок.
     */
    public function suggest(Request $request): JsonResponse
    {
        $query = $request->query('search');
        $query = is_string($query) ? trim($query) : '';
        $length = mb_strlen($query);

        if ($length < SearchRequest::MIN_LENGTH || $length > SearchRequest::MAX_LENGTH) {
            return response()->json(['items' => [], 'total' => 0]);
        }

        return response()->json($this->postService->searchSuggest($query, $this->suggestLimit()));
    }

    /**
     * Сколько записей показывать в карточке подсказок: config('search.suggest_limit').
     */
    private function suggestLimit(): int
    {
        return max(1, (int) config('search.suggest_limit', 3));
    }
}
