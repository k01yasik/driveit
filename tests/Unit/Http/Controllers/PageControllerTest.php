<?php

namespace Tests\Unit\Http\Controllers;

use App\Services\CategoryService;
use App\Services\CommentService;
use App\Services\PostService;
use App\Services\PostViewCounter;
use App\Services\SeoService;
use App\Http\Controllers\PageController;
use App\Services\PaginatorService;
use App\Services\PostCardPresenter;
use App\Services\SuggestsService;
use Illuminate\Http\Request;
use Tests\TestCase;

class PageControllerTest extends TestCase
{
    public function testShowPost()
    {
        $postService = $this->createMock(PostService::class);
        $commentService = $this->createMock(CommentService::class);
        $seoService = $this->createStub(SeoService::class);

        $postSlug = 'test-post';
        $expectedPost = ['id' => 1, 'title' => 'Test Post', 'description' => 'Test', 'image_path' => '/test.jpg'];
        $expectedComments = [['id' => 1, 'message' => 'Test comment']];

        $postService->expects($this->once())
            ->method('getPostBySlugWithUserData')
            ->with($postSlug)
            ->willReturn($expectedPost);

        $commentService->expects($this->once())
            ->method('getNestedComments')
            ->with($expectedPost['id'])
            ->willReturn($expectedComments);

        $suggestsService = $this->createMock(SuggestsService::class);
        $suggestsService->expects($this->once())->method('forPost')->with(1)->willReturn([]);

        $viewCounter = $this->createMock(PostViewCounter::class);
        $viewCounter->expects($this->once())
            ->method('record')
            ->with($this->isInstanceOf(Request::class), $expectedPost);

        $presenter = $this->createStub(PostCardPresenter::class);
        $presenter->method('categoryMap')->willReturn([]);
        $presenter->method('present')->willReturnCallback(fn (array $post) => $post);

        $controller = new PageController(
            $seoService,
            $commentService,
            $postService,
            $this->createStub(PaginatorService::class),
            $suggestsService,
            $this->createStub(CategoryService::class),
            $viewCounter,
            $presenter,
        );

        $response = $controller->show(Request::create('/posts/' . $postSlug), $postSlug);

        $this->assertEquals('posts.show', $response->name());
        $this->assertArrayHasKey('post', $response->getData());
        $this->assertArrayHasKey('sortedComments', $response->getData());
    }
}
