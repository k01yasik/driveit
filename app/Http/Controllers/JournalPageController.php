<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Car;
use App\Post;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalPageController extends Controller
{
    public function __construct(private readonly SeoService $seoService)
    {
    }

    public function show(Request $request, int $car): View
    {
        $model = Car::query()
            ->with(['user.profile', 'album.images'])
            ->where('journal_status', Car::JOURNAL_ACTIVE)
            ->findOrFail($car);

        $posts = Post::query()
            ->with(['user.profile', 'categories', 'car', 'routeData'])
            ->withCardStats()
            ->published()
            ->where('car_id', $model->id)
            ->orderByDesc('date_published')
            ->orderByDesc('id')
            ->get();

        try {
            $seo = $this->seoService->getSeoData($request);
        } catch (\Throwable) {
            $seo = ['title' => '', 'description' => ''];
        }
        $seo['title'] = trim($model->make . ' ' . $model->model) . ' — бортжурнал';

        return view('journals.show', [
            'seo' => $seo,
            'car' => $model,
            'posts' => $posts,
            'owner' => $model->user,
            'album' => $model->album,
        ]);
    }
}
