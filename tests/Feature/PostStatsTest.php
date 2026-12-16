<?php

namespace Tests\Feature;

use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_endpoint_returns_live_counters_for_published_posts(): void
    {
        $post = Post::factory()->create([
            'views' => 840,
            'likes_count' => 999,
            'comments_total' => 999,
        ]);
        $this->rate($post->id, 1);
        $this->rate($post->id, 1);
        $this->rate($post->id, -1);
        $this->comment($post->id, true);
        $this->comment($post->id, true);
        $this->comment($post->id, false);

        $this->getJson(route('posts.stats', ['ids' => (string) $post->id]))
            ->assertOk()
            ->assertExactJson([
                'stats' => [
                    (string) $post->id => [
                        'views' => 840,
                        'likes' => 2,
                        'comments' => 2,
                    ],
                ],
            ]);
    }

    public function test_stats_endpoint_skips_unpublished_posts_and_unknown_ids(): void
    {
        $published = Post::factory()->create(['is_published' => true]);
        $draft = Post::factory()->create(['is_published' => false]);

        $this->getJson(route('posts.stats', ['ids' => "{$published->id},{$draft->id},999999"]))
            ->assertOk()
            ->assertJsonCount(1, 'stats')
            ->assertJsonPath("stats.{$published->id}.views", $published->views)
            ->assertJsonMissingPath("stats.{$draft->id}");
    }

    public function test_stats_endpoint_rejects_missing_or_invalid_ids(): void
    {
        $this->getJson(route('posts.stats'))->assertUnprocessable();
        $this->getJson(route('posts.stats', ['ids' => 'abc']))->assertUnprocessable();
        $this->getJson(route('posts.stats', ['ids' => '0']))->assertUnprocessable();

        $tooMany = implode(',', range(1, 51));
        $this->getJson(route('posts.stats', ['ids' => $tooMany]))->assertUnprocessable();
    }

    public function test_classic_post_card_exposes_live_stat_hooks(): void
    {
        $post = [
            'id' => 7,
            'slug' => 'demo',
            'name' => 'Demo post',
            'caption' => 'Короткий текст',
            'image_path' => '/image.png',
            'date_published' => 'вчера',
            'views' => 12,
            'rating_count' => 3,
            'comments_count' => 4,
            'viewer_voted' => false,
            'is_published' => 1,
            'archived_at' => null,
            'categories' => [['name' => 'auto', 'displayname' => 'Авто']],
            'user' => ['username' => 'bob', 'profile' => ['avatar' => null]],
        ];

        $html = Blade::render('<x-post :post="$post" />', compact('post'));

        $this->assertStringContainsString('data-post-id="7"', $html);
        $this->assertStringContainsString('data-post-stats="' . route('posts.stats') . '"', $html);
        $this->assertMatchesRegularExpression('~data-stat="views">12<~', $html);
        $this->assertMatchesRegularExpression('~data-stat="likes"[^>]*>3<~', $html);
        $this->assertMatchesRegularExpression('~data-stat="comments">4<~', $html);
    }

    private function rate(int $postId, int $rating): void
    {
        DB::table('ratings')->insert([
            'user_id' => User::factory()->create()->id,
            'post_id' => $postId,
            'rating' => $rating,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function comment(int $postId, bool $verified): void
    {
        DB::table('comments')->insert([
            'user_id' => User::factory()->create()->id,
            'post_id' => $postId,
            'message' => 'Комментарий',
            'is_verified' => $verified,
            'level' => 0,
            'parent_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
