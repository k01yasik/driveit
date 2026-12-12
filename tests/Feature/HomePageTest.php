<?php

namespace Tests\Feature;

use App\Category;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Главная страница в новом дизайне (.rd): вёрстка, пагинация, состояния сайдбара.
 */
class HomePageTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
        $this->author = User::factory()->create();
        DB::table('profiles')->insert(['user_id' => $this->author->id, 'avatar' => '/avatar.png', 'public' => true]);
    }

    public function test_home_page_renders_the_new_design(): void
    {
        $category = Category::factory()->create([
            'name' => 'auto',
            'displayname' => 'Авто',
            'parent_id' => null,
            'has_child' => false,
        ]);
        $post = Post::factory()->create([
            'name' => 'BMW E46: что проверить перед покупкой',
            'slug' => 'bmw-e46',
            'user_id' => $this->author->id,
            'views' => 840,
        ]);
        $post->categories()->attach($category);

        $this->get(route('page.home'))
            ->assertOk()
            ->assertViewHas('posts')
            ->assertViewHas('sections')
            ->assertSee('Drive<span>It</span>', false)                        // логотип
            ->assertSee('DriveIt — сообщество автомобилистов', false)         // заголовок первого экрана
            ->assertSee('rd-figure', false)                                   // фигурная граница под первым экраном
            ->assertSee('rd-burger', false)                                   // меню для узкого экрана
            ->assertSee('Последние записи', false)
            ->assertSee('BMW E46: что проверить перед покупкой', false)
            ->assertSee('Читают сейчас', false)
            ->assertSee('Разделы', false)
            ->assertSee(route('category.show', ['category' => 'auto']), false)
            ->assertSee('Читать далее', false);
    }

    public function test_home_page_pagination_uses_the_dedicated_route(): void
    {
        config(['pagination.postsPerPage' => 1]);

        for ($number = 1; $number <= 12; $number++) {
            Post::factory()->create(['slug' => 'post-' . $number, 'user_id' => $this->author->id]);
        }

        $this->get(route('page.home'))
            ->assertOk()
            ->assertSee(route('page.paginate', ['id' => 2]), false);

        $this->get(route('page.paginate', ['id' => 2]))
            ->assertOk()
            ->assertSee('Последние записи', false);
    }

    public function test_home_page_shows_the_profile_card_for_authenticated_users(): void
    {
        $this->actingAs($this->author)
            ->get(route('page.home'))
            ->assertOk()
            ->assertSee($this->author->username, false)
            ->assertSee('постов', false)
            ->assertSee('комментариев', false)
            ->assertSee('просмотров', false);
    }

    public function test_home_page_shows_the_login_panel_for_guests(): void
    {
        $this->get(route('page.home'))
            ->assertOk()
            ->assertSee('Вы не вошли', false)
            ->assertSee(route('login'), false);
    }
}
