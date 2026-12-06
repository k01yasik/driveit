<?php

namespace App\Http\Controllers;

use App\Services\PostService;

class TurboController extends Controller
{
    protected PostService $postService;

    public function __construct(PostService $postService)
    {
        $this->postService = $postService;
    }

    public function index()
    {
        $data = [];
        $baseUrl = rtrim(config('app.url'), '/');

        $posts = $this->postService->getPostsForSitemap();

        foreach ($posts as $post) {
            $data[] = [
                'link' => $baseUrl.route('posts.show', ['slug' => $post['slug']], false),
                'name' => $post['name'],
                'image' => $post['image_path'],
                'caption' => str_replace(']]>', ']]]]><![CDATA[>', $post['caption'] ?? ''),
            ];
        }

        return response()->view('turbo.index', ['data' => $data, 'baseUrl' => $baseUrl], 200)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
