<?php

namespace Tests\Feature;

use App\Category;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Страницы списков записей в rd-дизайне: «Посты», «Бортжурналы», «Маршруты»
 * и разделы категорий — заголовок, карточки, пагинация, пустые состояния.
 */
class ListingPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
        $this->author = User::factory()->create();
        DB::table('profiles')->insert([
            'user_id' => $this->author->id,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
            'avatar' => '/avatar.png',
            'public' => true,
        ]);
    }

    private function makeCategory(string $name, string $displayname, ?int $parentId = null): Category
    {
        return Category::factory()->create([
            'name' => $name,
            'displayname' => $displayname,
            'parent_id' => $parentId,
            'has_child' => false,
        ]);
    }

    /** Типы записей (journal/routes/articles) заводятся миграцией — берём их, а не создаём дубли. */
    private function seededCategory(string $name): Category
    {
        return Category::where('name', $name)->firstOrFail();
    }

    private function makePost(string $name, array $attributes = []): Post
    {
        return Post::factory()->create(array_merge([
            'name' => $name,
            'slug' => Str::slug($name) ?: 'post-' . uniqid(),
            'user_id' => $this->author->id,
            'caption' => 'Анонс записи ' . $name,
        ], $attributes));
    }

    private function makeCar(string $make, string $model): int
    {
        return DB::table('cars')->insertGetId([
            'user_id' => $this->author->id,
            'make' => $make,
            'model' => $model,
            'year' => 2020,
            'is_primary' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_posts_page_renders_rd_listing_with_mixed_cards(): void
    {
        $journal = $this->seededCategory('journal');
        $articles = $this->seededCategory('articles');

        $journalPost = $this->makePost('BMW E46: что проверить перед покупкой', [
            'views' => 840,
            'car_id' => $this->makeCar('BMW', 'E46'),
        ]);
        $journalPost->categories()->attach($journal);

        $articlePost = $this->makePost('Как подготовить автомобиль к зиме');
        $articlePost->categories()->attach($articles);

        $this->get(route('posts.index'))
            ->assertOk()
            ->assertSee('rd-listing-page', false)
            ->assertSee('rd-card--journal', false)
            ->assertSee('rd-card--article', false)
            ->assertSeeText('Посты')
            ->assertSeeText('Бортжурнал · BMW')
            ->assertSeeText('Статья')
            ->assertSeeText('BMW E46: что проверить перед покупкой')
            ->assertSeeText('Как подготовить автомобиль к зиме')
            ->assertSeeText('Записей: 2')
            // живые счётчики карточек работают и в списке
            ->assertSee('data-post-id="' . $journalPost->id . '"', false)
            ->assertSee('data-stat="views">840<', false)
            // новый слой вместо легаси-разметки
            ->assertDontSee('breadcrumbs flex-v-center', false)
            ->assertDontSee('author-post-button', false)
            // активный пункт меню «Посты»
            ->assertSee('class="rd-nav__item is-active" href="' . route('posts.index') . '"', false);
    }

    public function test_posts_page_shows_new_post_button_only_to_verified_users(): void
    {
        $this->get(route('posts.index'))
            ->assertOk()
            ->assertDontSeeText('Новый пост');

        $unverified = User::factory()->create(['email_verified_at' => null]);
        $this->actingAs($unverified)->get(route('posts.index'))
            ->assertOk()
            ->assertDontSeeText('Новый пост');

        $this->author->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($this->author->fresh())->get(route('posts.index'))
            ->assertOk()
            ->assertSeeText('Новый пост')
            ->assertSee(route('user.posts.create', $this->author->username), false);
    }

    public function test_journal_and_routes_pages_render_rd_listing_with_their_cards(): void
    {
        $journal = $this->seededCategory('journal');
        $routes = $this->seededCategory('routes');

        $journalPost = $this->makePost('Зимняя подготовка', ['car_id' => $this->makeCar('BMW', 'E46')]);
        $journalPost->categories()->attach($journal);

        $routePost = $this->makePost('Маршрут выходного дня', ['car_id' => $this->makeCar('Mazda', 'MX-5')]);
        $routePost->categories()->attach($routes);

        $this->get(route('category.show', ['category' => 'journal']))
            ->assertOk()
            ->assertSee('rd-listing-page', false)
            ->assertSee('rd-card--journal', false)
            ->assertSeeText('Бортжурналы')
            ->assertSeeText('Бортжурнал · BMW')
            ->assertSeeText('Зимняя подготовка')
            ->assertDontSeeText('Маршрут выходного дня')
            ->assertDontSee('breadcrumbs flex flex-v-center', false)
            ->assertSee('class="rd-nav__item is-active" href="' . route('category.show', ['category' => 'journal']) . '"', false);

        $this->get(route('category.show', ['category' => 'routes']))
            ->assertOk()
            ->assertSee('rd-card--route', false)
            ->assertSeeText('Маршруты')
            ->assertSeeText('Маршрут · Mazda')
            ->assertSeeText('Маршрут выходного дня')
            ->assertDontSeeText('Зимняя подготовка')
            ->assertSee('class="rd-nav__item is-active" href="' . route('category.show', ['category' => 'routes']) . '"', false);
    }

    public function test_category_page_keeps_parent_breadcrumbs_and_title(): void
    {
        $parent = $this->makeCategory('auto', 'Авто');
        $child = $this->makeCategory('auto-repairs', 'Ремонт автомобиля', $parent->id);

        $post = $this->makePost('Замена масла своими руками');
        $post->categories()->attach($child->id);

        $this->get(route('category.show', ['category' => 'auto-repairs']))
            ->assertOk()
            ->assertSee('rd-listing-page', false)
            ->assertSeeText('Ремонт автомобиля')
            ->assertSee('href="' . route('category.show', ['category' => 'auto']) . '"', false)
            ->assertSeeText('Замена масла своими руками')
            ->assertSeeText('Публикации раздела «Ремонт автомобиля»');
    }

    public function test_listing_pages_show_empty_states(): void
    {
        $this->seededCategory('journal');

        $this->get(route('posts.index'))
            ->assertOk()
            ->assertSee('rd-listing-empty', false)
            ->assertSeeText('Пока нет опубликованных записей.');

        $this->get(route('category.show', ['category' => 'journal']))
            ->assertOk()
            ->assertSee('rd-listing-empty', false)
            ->assertSeeText('В этом разделе пока нет записей.')
            ->assertSee('href="' . route('posts.index') . '"', false);
    }

    public function test_posts_pagination_uses_rd_markup_and_preserves_query(): void
    {
        config(['pagination.postsPerPage' => 1]);
        foreach (['first', 'second', 'third'] as $slug) {
            $this->makePost('Запись ' . $slug, ['slug' => $slug]);
        }

        $this->get(route('posts.paginate', 2) . '?source=feed')
            ->assertOk()
            ->assertSee('rd-pagination', false)
            ->assertDontSee('pagination-wrapper', false)
            ->assertSee('<span class="rd-pagination__item is-current" aria-current="page">2</span>', false)
            ->assertSee('href="' . route('posts.index', ['source' => 'feed']) . '"', false)
            ->assertSee('href="' . route('posts.paginate', ['id' => 3, 'source' => 'feed']) . '"', false)
            ->assertDontSee(route('posts.paginate', ['id' => 1, 'source' => 'feed']), false)
            ->assertSee('rel="next"', false);
    }

    public function test_category_pagination_uses_rd_markup_with_route_parameters_and_query(): void
    {
        config(['pagination.postsPerPage' => 1]);
        $journal = $this->seededCategory('journal');
        foreach (['first', 'second'] as $slug) {
            $post = $this->makePost('Запись ' . $slug, ['slug' => $slug]);
            $post->categories()->attach($journal);
        }

        $this->get(route('category.show', ['category' => 'journal']))
            ->assertOk()
            ->assertSee('rd-pagination', false)
            ->assertSee('href="' . route('category.paginate', ['category' => 'journal', 'id' => 2]) . '"', false);

        $this->get(route('category.paginate', ['category' => 'journal', 'id' => 2]) . '?source=category')
            ->assertOk()
            ->assertSee('<span class="rd-pagination__item is-current" aria-current="page">2</span>', false)
            ->assertSee('href="' . route('category.show', ['category' => 'journal', 'source' => 'category']) . '"', false);
    }
}
