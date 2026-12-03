<?php

namespace App\Http\Controllers;

use App\Http\Requests\NewsRequest;
use App\News;
use App\Services\NewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function __construct(private readonly NewsService $newsService)
    {
    }

    public function index(): View
    {
        return view('news.index', [
            'news' => $this->newsService->getPaginatedNews()->withQueryString(),
            'seo' => ['title' => __('News'), 'description' => __('News')],
        ]);
    }

    public function adminIndex(): View
    {
        return view('news.admin-index', ['news' => $this->newsService->getAdminNews()->withQueryString()]);
    }

    public function edit(News $news): View
    {
        return view('news.create', compact('news'));
    }

    public function store(NewsRequest $request): JsonResponse|RedirectResponse
    {
        $news = $this->newsService->create($request->validated(), $request->user()->id);

        return $request->expectsJson()
            ? response()->json($news, 201)
            : redirect()->route('admin.news.index');
    }

    public function update(NewsRequest $request, int $id): JsonResponse|RedirectResponse
    {
        return $this->respond($request, $this->newsService->update($id, $request->validated()));
    }

    public function delete(Request $request, int $id): JsonResponse|RedirectResponse
    {
        return $this->respond($request, $this->newsService->delete($id));
    }

    public function publishToggle(Request $request, int $id): JsonResponse|RedirectResponse
    {
        return $this->respond($request, $this->newsService->togglePublish($id));
    }

    private function respond(Request $request, bool $success): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['success' => $success])
            : redirect()->route('admin.news.index');
    }
}
