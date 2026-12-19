<?php

namespace Tests\Feature;

use App\Category;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RelatedPostsTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_links_take_priority_and_categories_fill_the_remaining_slots(): void
    {
        $this->freezeSecond();
        $author = User::factory()->create();
        $repair = $this->category('repair');
        $maintenance = $this->category('maintenance');
        $source = Post::factory()->for($author)->create();
        $source->categories()->attach([$repair->id, $maintenance->id]);
        $saved = Post::factory()->for($author)->create();
        $bestMatch = Post::factory()->for($author)->create(['date_published' => now()->subDay()]);
        $bestMatch->categories()->attach([$repair->id, $maintenance->id]);
        $olderById = Post::factory()->for($author)->create(['date_published' => now()]);
        $match = Post::factory()->for($author)->create(['date_published' => now()]);
        $olderById->categories()->attach($repair);
        $match->categories()->attach($repair);
        $unrelated = Post::factory()->for($author)->create();
        $this->link($source, $source);
        $this->link($source, $saved);
        $this->link($source, $saved);
        $match->rating()->forceCreate(['user_id' => $author->id, 'rating' => 1]);

        $response = $this->actingAs($author)->get(route('posts.show', $source->slug))->assertOk();
        $cards = $response->viewData('suggestPosts');
        $this->assertSame([$saved->id, $bestMatch->id, $match->id], array_column($cards, 'id'));
        $this->assertSame(1, $cards[2]['rating_count']);
        $this->assertTrue($cards[2]['viewer_voted']);
        $response->assertSee('rd-post-related', false)
            ->assertSee(route('posts.show', ['slug' => $saved->slug]), false)
            ->assertSee(route('posts.show', ['slug' => $bestMatch->slug]), false)
            ->assertDontSee(route('posts.show', ['slug' => $unrelated->slug]));
    }

    public function test_recommendations_follow_visibility_and_category_changes_without_rebuilding_links(): void
    {
        $this->freezeSecond();
        $author = User::factory()->create();
        $category = $this->category('service');
        $source = Post::factory()->for($author)->create();
        $source->categories()->attach($category);
        $draft = Post::factory()->for($author)->create(['is_published' => false]);
        $archived = Post::factory()->for($author)->create(['archived_at' => now()]);
        $scheduled = Post::factory()->for($author)->create(['date_published' => now()->addHour()]);
        $draft->categories()->attach($category);
        $archived->categories()->attach($category);
        $scheduled->categories()->attach($category);
        $this->link($source, $draft);
        $this->link($source, $archived);

        $url = route('posts.show', $source->slug);
        $this->get($url)->assertOk()->assertViewHas('suggestPosts', []);
        $this->travel(1)->hour();
        $this->get($url)->assertOk()
            ->assertViewHas('suggestPosts', fn ($cards) => array_column($cards, 'id') === [$scheduled->id]);
        $scheduled->categories()->detach($category);
        $this->get($url)->assertOk()->assertViewHas('suggestPosts', []);
    }

    private function category(string $name): Category
    {
        return Category::forceCreate(['name' => $name, 'displayname' => $name, 'has_child' => false]);
    }

    private function link(Post $source, Post $target): void
    {
        DB::table('suggests')->insert(['post_id' => $source->id, 'suggest' => $target->id]);
    }
}
