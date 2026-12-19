<?php

namespace Tests\Feature;

use App\Category;
use App\Post;
use App\Services\CategoryService;
use App\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private Category $parent;
    private Category $child;
    private CategoryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parent = Category::factory()->create([
            'name' => 'auto', 'displayname' => 'Автомобили', 'has_child' => true,
        ]);
        $this->child = Category::factory()->create([
            'name' => 'repair', 'displayname' => 'Ремонт', 'has_child' => false, 'parent_id' => $this->parent->id,
        ]);
        $this->service = app(CategoryService::class);
    }

    public function test_category_assignments_and_breadcrumbs_follow_the_parent_relationship(): void
    {
        $parent = $this->service->getPostCategory($this->parent->id);
        $child = $this->service->getCategoryByName('repair');
        $post = Post::factory()->create();
        $post->categories()->attach([$parent->id, $child->id]);

        $this->assertSame([$parent->id], $this->service->getPostAllCategoriesId($parent));
        $this->assertSame([$child->id, $parent->id], $this->service->getPostAllCategoriesId($child));
        $this->assertEqualsCanonicalizing([$parent->id, $child->id], $this->service->getPostCategoriesIdByPost($post->categories));
        $this->assertSame([
            ['name' => 'auto', 'displayname' => 'Автомобили'],
            ['name' => 'repair', 'displayname' => 'Ремонт'],
        ], $this->service->getCategoryNameWithParentName($child));
        // разделы верхнего уровня — те, у которых есть дочерние: созданный в тесте «auto»
        // плюс типы записей из миграции (Бортжурналы/Маршруты/Статьи)
        $parents = $this->service->getAllParentCategories()->pluck('id')->all();
        $this->assertContains($parent->id, $parents);
        $this->assertContains(
            Category::where('name', 'articles')->value('id'),
            $parents,
        );
    }

    public function test_legacy_category_with_missing_parent_can_still_be_opened_and_assigned(): void
    {
        $this->child->update(['parent_id' => 50000]);
        $category = $this->service->getCategoryByName('repair');

        $this->assertSame([$this->child->id], $this->service->getPostAllCategoriesId($category));
        $this->get(route('category.show', 'repair'))->assertOk()
            ->assertViewHas('categories', [['name' => 'repair', 'displayname' => 'Ремонт']]);
        $this->get(route('category.show', 'unknown'))->assertNotFound();
        $this->getJson(route('category.paginate', ['unknown', 2]))->assertNotFound();
    }

    public function test_category_pagination_uses_consistent_counts_and_filters_in_html_and_json(): void
    {
        config(['pagination.postsPerPage' => 1]);
        $author = $this->userWithProfile();
        foreach (['first', 'second', 'archive', 'draft'] as $slug) {
            $post = Post::factory()->for($author)->create([
                'slug' => $slug,
                'date_published' => now(),
                'is_published' => $slug !== 'draft',
                'archived_at' => $slug === 'archive' ? now() : null,
            ]);
            $post->categories()->attach($this->child->id);
        }

        $pageTwo = route('category.paginate', ['repair', 2]);
        $this->get(route('category.show', 'repair'))->assertOk()->assertSee($pageTwo)
            ->assertViewHas('posts', fn ($posts) => $posts->lastPage() === 2)->assertSee(route('category.show', 'auto'));
        $this->get($pageTwo)->assertOk()->assertViewHas('posts', fn ($posts) => $posts->items()[0]['slug'] === 'first');
        $this->get($pageTwo.'?source=category')->assertOk()
            ->assertSee('rd-pagination', false)
            ->assertSee('href="'.route('category.show', ['category' => 'repair', 'source' => 'category']).'"', false);
        $this->getJson(route('category.paginate', ['repair', 3]))->assertNotFound();
        $this->getJson(route('category.paginate', ['repair', 1]))->assertOk()->assertJsonPath('posts.0.slug', 'second');
        $first = Post::where('slug', 'first')->firstOrFail();
        $first->comments()->forceCreate([
            'user_id' => $author->id, 'message' => 'Pending moderation',
            'is_verified' => false, 'level' => 0,
        ]);
        $first->rating()->forceCreate(['user_id' => $author->id, 'rating' => 1]);

        $this->getJson($pageTwo)->assertOk()
            ->assertJsonPath('posts.0.slug', 'first')
            ->assertJsonPath('posts.0.pivot.category_id', $this->child->id)
            ->assertJsonPath('posts.0.rating_count', 1)
            ->assertJsonPath('posts.0.comments_count', 0)
            ->assertJsonMissingPath('posts.0.user.email')
            ->assertJsonMissingPath('posts.0.comments')
            ->assertJsonMissingPath('posts.0.rating')
            ->assertJsonPath('pagination.last', 2)
            ->assertJsonPath('pagination.current', 2);
    }

    public function test_post_forms_offer_child_categories_and_keep_the_child_selected_when_editing(): void
    {
        (new \SeoTableSeeder())->run();
        $author = $this->userWithProfile();
        $author->assignRole(Role::findOrCreate('admin', 'web'));
        $post = Post::factory()->for($author)->create();
        $post->categories()->attach([$this->parent->id, $this->child->id]);

        $this->actingAs($author)->get(route('admin.posts.create'))->assertOk()
            ->assertViewHas('categories', function ($categories) {
                $ids = $categories->pluck('id')->all();

                return in_array($this->parent->id, $ids, true) && in_array($this->child->id, $ids, true);
            });
        $this->get(route('admin.posts.edit', $post->id))->assertOk()
            ->assertViewHas('selectedCategoryId', $this->child->id)
            ->assertSee('value="'.$this->child->id.'" selected', false);

        $data = [
            'title' => 'Updated', 'description' => 'Description', 'name' => 'Name',
            'caption' => 'Caption', 'body' => 'Body', 'image' => 'https://example.test/image.jpg',
        ];
        $this->post(route('admin.posts.store'), $data + ['category' => $this->child->id, 'slug' => 'new-repair'])
            ->assertRedirect(route('admin.posts'));
        $this->assertEqualsCanonicalizing(
            [$this->parent->id, $this->child->id],
            Post::where('slug', 'new-repair')->sole()->categories()->pluck('categories.id')->all()
        );

        $route = route('admin.posts.update', $post->id);
        $this->putJson($route, $data + ['category' => 50000])->assertUnprocessable()
            ->assertJsonValidationErrors('category');
        $this->put($route, $data + ['category' => $this->child->id])->assertRedirect();
        $this->assertEqualsCanonicalizing(
            [$this->parent->id, $this->child->id],
            $post->categories()->pluck('categories.id')->all()
        );
    }

    public function test_migration_removes_duplicate_category_links_and_preserves_pagination(): void
    {
        config(['pagination.postsPerPage' => 1]);
        $post = Post::factory()->for($this->userWithProfile())->create();
        $migration = require database_path('migrations/2026_11_26_000003_enforce_unique_category_posts.php');
        $migration->down();

        $link = ['category_id' => $this->child->id, 'post_id' => $post->id];
        $originalId = DB::table('category_post')->insertGetId($link);
        DB::table('category_post')->insert($link);
        $post->categories()->attach($this->parent->id);

        $migration->up();

        $this->assertDatabaseCount('category_post', 2);
        $this->assertDatabaseHas('category_post', $link + ['id' => $originalId]);
        $this->getJson(route('category.paginate', ['repair', 1]))->assertOk()
            ->assertJsonCount(1, 'posts')
            ->assertJsonPath('posts.0.id', $post->id)
            ->assertJsonPath('pagination.last', 1);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('category_post')->insert($link);
    }

    public function test_post_repository_accepts_duplicate_ids_as_one_category_assignment(): void
    {
        $author = $this->userWithProfile();
        $post = \App\Entities\Post::create(null, 'unique-categories', 'Title', '', 'Name', '', '', '');
        $repository = app(\App\Repositories\Interfaces\PostRepositoryInterface::class);
        $repository->store($post, $author->id, [$this->child->id, $this->child->id, $this->parent->id]);

        $this->assertEqualsCanonicalizing(
            [$this->parent->id, $this->child->id],
            Post::where('slug', 'unique-categories')->sole()->categories()->pluck('categories.id')->all()
        );
    }

    private function userWithProfile(): User
    {
        $user = User::factory()->create(['username' => 'category-author', 'email_verified_at' => now()]);
        DB::table('profiles')->insert(['user_id' => $user->id, 'avatar' => '/avatar.png', 'public' => true]);

        return $user;
    }
}
