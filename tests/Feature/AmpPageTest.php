<?php

namespace Tests\Feature;

use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * AMP-версия записи. Страница падала с 500: контроллер вызывал удалённый
 * CommentService::sortComments(), а шаблону отдавался массив вместо объекта.
 */
class AmpPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_amp_page_of_a_published_post_renders(): void
    {
        (new \SeoTableSeeder())->run();

        $author = User::factory()->create();
        DB::table('profiles')->insert(['user_id' => $author->id, 'avatar' => '/avatar.png', 'public' => true]);

        $post = Post::factory()->create([
            'name' => 'Mazda MX-5: прогулка по Амстердаму',
            'slug' => 'mazda-mx-5-progulka-po-amsterdamu',
            'user_id' => $author->id,
        ]);

        $this->get(route('amp.show', ['slug' => $post->slug]))
            ->assertOk()
            ->assertSee('Mazda MX-5: прогулка по Амстердаму', false)
            ->assertSee($author->username, false);
    }

    public function test_amp_page_returns_404_for_an_unknown_slug(): void
    {
        $this->get(route('amp.show', ['slug' => 'no-such-post']))->assertNotFound();
    }
}
