<?php

namespace App\Http\Controllers;

use App\Http\Requests\NewAlbumRequest;
use App\Services\AlbumService;
use App\Services\ImageService;
use App\Services\SeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class UserAlbumsController extends Controller
{
    public function __construct(
        private readonly SeoService $seoService,
        private readonly AlbumService $albumService,
        private readonly ImageService $imageService
    ) {}

    public function index(Request $request, string $username): View
    {
        return view('user.albums.index', [
            'seo' => $this->seoService->getSeoData($request, $username),
            'albums' => $this->albumService->listForOwner($request->attributes->get('profileUser')->id),
        ]);
    }

    public function create(Request $request): View
    {
        return view('user.albums.create', [
            'seo' => $this->seoService->getSeoData($request)
        ]);
    }

    public function show(Request $request, string $username, string $albumname): View
    {
        $album = $this->albumService->getForOwner($request->attributes->get('profileUser')->id, $albumname);

        return view('user.albums.show', [
            'seo' => $this->seoService->getSeoData($request, $album->name),
            'images' => $this->imageService->getAlbumImages($album->id, $request->user()?->id),
            'album' => $album
        ]);
    }

    public function store(NewAlbumRequest $request, string $username): RedirectResponse
    {
        $this->albumService->createAlbum($request->user()->id, $request->validated('name'));

        return redirect()->route('user.albums.index', compact('username'));
    }

    public function edit(Request $request, string $username, string $albumname): View
    {
        $album = $this->albumService->getEditableAlbum($request->user()->id, $albumname);

        return view('user.albums.edit', [
            'seo' => $this->seoService->getSeoData($request),
            'album' => $album
        ]);
    }

    public function update(NewAlbumRequest $request, string $username, string $albumname): RedirectResponse
    {
        $this->albumService->renameAlbum($request->user()->id, $albumname, $request->validated('name'));

        return redirect()->route('user.albums.index', compact('username'));
    }

    public function destroy(Request $request, string $username, string $albumname): RedirectResponse|Response
    {
        $this->albumService->deleteAlbum($request->user()->id, $albumname);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('user.albums.index', compact('username'));
    }

    public function setCover(Request $request, string $username, string $albumname): JsonResponse
    {
        $data = $request->validate(['image_id' => 'required|integer']);
        $cover = $this->albumService->setCover($request->user()->id, $albumname, (int) $data['image_id']);

        return response()->json(['cover' => $cover]);
    }
}
