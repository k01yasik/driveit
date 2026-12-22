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

        $links = [$siteUrl('page.home')];

        if ((bool) $this->settings->get('seo.sitemap_categories', true)) {
            $categories = [
                'auto', 'auto-reviews', 'auto-repairs', 'car-care', 'car-device', 'auto-tips-for-begining',
                'moto', 'moto-reviews', 'moto-repairs', 'moto-care', 'law', 'helpful',
            ];

            foreach ($categories as $category) {
                $links[] = $siteUrl('category.show', ['category' => $category]);
            }
        }

        if ((bool) $this->settings->get('seo.sitemap_static', true)) {
            foreach (['posts.rated', 'posts.views', 'posts.comments', 'page.about', 'page.rules', 'login', 'register', 'posts.index'] as $name) {
                $links[] = $siteUrl($name);
            }
        }

        if ((bool) $this->settings->get('seo.sitemap_posts', true)) {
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
