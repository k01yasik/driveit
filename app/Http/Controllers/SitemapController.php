<?php

namespace App\Http\Controllers;

use App\Services\PostService;
use App\Services\SettingsService;

class SitemapController extends Controller
{
    protected PostService $postService;

    public function __construct(
        PostService $postService,
        private readonly SettingsService $settings,
    ) {
        $this->postService = $postService;
    }

    public function index()
    {
        $baseUrl = rtrim(config('app.url'), '/');
        $siteUrl = fn (string $name, array $parameters = []): string =>
            $baseUrl.route($name, $parameters, false);

        $noIndexRoutes = [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('seo')) {
                $noIndexRoutes = \App\Seo::query()->where(function ($q): void {
                    $q->where('is_indexable', false)->orWhere('is_followable', false);
                })->pluck('route_name')->all();
            }
        } catch (\Throwable) {
            $noIndexRoutes = [];
        }
        $allowed = fn (string $routeName): bool => ! in_array($routeName, $noIndexRoutes, true);

        $links = [];
        if ($allowed('page.home')) {
            $links[] = $siteUrl('page.home');
        }

        if ((bool) $this->settings->get('seo.sitemap_categories', true) && $allowed('category.show')) {
            $categories = [];
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('categories')) {
                    $categories = \App\Category::query()
                        ->orderBy('name')
                        ->pluck('name')
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();
                } else {
                    $categories = ['auto', 'auto-reviews', 'auto-repairs', 'car-care', 'car-device', 'auto-tips-for-begining',
                        'moto', 'moto-reviews', 'moto-repairs', 'moto-care', 'law', 'helpful'];
                }
            } catch (\Throwable) {
                $categories = [];
            }

            foreach ($categories as $category) {
                try {
                    $links[] = $siteUrl('category.show', ['category' => $category]);
                } catch (\Throwable) {
                    // Категория без публичного маршрута не попадает в карту сайта.
                }
            }
        }

        if ((bool) $this->settings->get('seo.sitemap_static', true)) {
            foreach (['posts.rated', 'posts.views', 'posts.comments', 'page.about', 'page.rules', 'login', 'register', 'posts.index', 'calculators.index', 'calculators.customs', 'calculators.utilization', 'calculators.transport-tax', 'calculators.osago', 'calculators.credit', 'calculators.leasing', 'calculators.tires', 'calculators.disks', 'calculators.fuel', 'calculators.ownership', 'calculators.gbo', 'calculators.service'] as $name) {
                if ($allowed($name)) {
                    $links[] = $siteUrl($name);
                }
            }
        }

        if ((bool) $this->settings->get('seo.sitemap_posts', true) && $allowed('posts.show')) {
            $posts = $this->postService->getPostsForSitemap();
            $lastPage = (int) ceil(count($posts) / config('pagination.postsPerPage'));

            for ($page = 2; $page <= $lastPage; $page++) {
                $links[] = $siteUrl('posts.paginate', ['id' => $page]);
            }

            foreach ($posts as $post) {
                $links[] = $siteUrl('posts.show', ['slug' => $post['slug']]);
            }
        }

        return response()->view('sitemap.index', ['links' => $links], 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
