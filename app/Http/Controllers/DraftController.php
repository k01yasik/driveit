<?php

namespace App\Http\Controllers;

use App\DTO\DraftDTO;
use App\Http\Requests\DraftRequest;
use App\Services\DraftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DraftController extends Controller
{
    public function __construct(private readonly DraftService $draftService)
    {
    }

    public function index(Request $request): View
    {
        return view('draft.index', [
            'drafts' => $this->draftService->getUserDrafts($request->user()->id),
            'seo' => ['title' => __('Drafts'), 'description' => __('Drafts')],
        ]);
    }

    public function store(DraftRequest $request, string $username): RedirectResponse
    {
        $data = $request->validated();
        $this->draftService->save(new DraftDTO(
            $data['slug'],
            $data['title'] ?? null,
            $data['description'] ?? null,
            $data['name'] ?? null,
            $data['caption'] ?? null,
            $data['body'] ?? null,
            $data['image'] ?? null
        ), $request->user()->id);

        return redirect()->route('draft.index', $username);
    }

    public function show(Request $request, string $username, int $draft): View
    {
        $draft = $this->draftService->getDraft($request->user()->id, $draft);
        $title = $draft['title'] ?: $draft['slug'];

        return view('draft.show', [
            'draft' => $draft,
            'seo' => ['title' => $title, 'description' => $draft['description'] ?? $title],
        ]);
    }
}
