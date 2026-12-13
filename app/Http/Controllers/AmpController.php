<?php

namespace App\Http\Controllers;

use App\Repositories\Interfaces\PostRepositoryInterface;

class AmpController extends Controller
{
    protected PostRepositoryInterface $postRepository;

    public function __construct(PostRepositoryInterface $postRepository)
    {
        $this->postRepository = $postRepository;
    }

    public function show($slug)
    {
        $post = $this->postRepository->getPostBySlugWithUserData($slug);

        $seo = [
            'title' => $post['title'],
            'description' => $post['description'],
        ];

        return view('amp.show', compact('seo', 'post'));
    }
}
