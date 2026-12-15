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
            'name' => 'journal',
            'displayname' => 'Бортжурналы',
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
            ->assertSeeText('DriveIt — сообщество автомобилистов')
            ->assertDontSee('rd-tabs', false)
            ->assertSee('hero-mountains.webp', false)
            ->assertSee('hero-edge-desktop.svg', false)
            ->assertSee('hero-edge-mobile.svg', false)
            ->assertSee('hero-edge-mobile-wide.svg', false)
            ->assertSee(route('page.about'), false)
            ->assertSee('rd-burger', false)                                   // меню для узкого экрана
            ->assertSee('Последние записи', false)
            ->assertDontSee('rd-section-head__decor', false)                  // оранжевые полоски у заголовка убраны
            ->assertSee('BMW E46: что проверить перед покупкой', false)
            ->assertSee('Читают сейчас', false)
            ->assertDontSee('Мои публикации', false)                         // карточка только для авторизованных
            ->assertDontSee('Разделы сайта', false)                          // карточка «Разделы» убрана из макета
            ->assertSee('/images/rd/shapes/road-cars.webp', false)           // дорога — картинка из макета
            ->assertDontSee('stroke-dasharray', false)                       // инлайнового пунктира больше нет
            ->assertSee('/images/rd/svg/icon-about.svg', false)              // иконки подвала — из макета
            ->assertSee('/images/rd/svg/icon-feedback.svg', false)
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
            ->assertSee('просмотров', false)
            // числа карточки профиля — тестовые, из макета
            ->assertSee('Участник с 2004 года')
            ->assertSee('2.4K')
            ->assertSee('128');
    }

    public function test_authenticated_users_see_the_publications_card_instead_of_sections(): void
    {
        $this->actingAs($this->author)
            ->get(route('page.home'))
            ->assertOk()
            ->assertSee('Мои публикации')
            ->assertSee('Опубликовано')
            ->assertSee('Черновики')
            ->assertSee('Запланировано')
            ->assertSee('Управлять постами')
            ->assertSee(route('user.posts.index', ['username' => $this->author->username]), false)
            ->assertSee('publications-firs.svg', false)                       // декор панели
            ->assertDontSee('Разделы сайта', false)
            ->assertDontSee('rd-links', false);
    }

    public function test_home_page_shows_the_login_panel_for_guests(): void
    {
        $this->get(route('page.home'))
            ->assertOk()
            ->assertSee('Вы не вошли', false)
            ->assertSee(route('login'), false);
    }

    public function test_email_reminder_and_create_link_follow_the_account_state(): void
    {
        $this->author->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->author)->get(route('page.home'))
            ->assertOk()
            ->assertSee('Подтвердите почту')
            ->assertSee(route('verification.notice'), false)
            ->assertSee(route('user.posts.create', ['username' => $this->author->username]), false);

        $this->author->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($this->author)->get(route('page.home'))
            ->assertOk()
            ->assertDontSee('Подтвердите почту');
    }

    public function test_both_card_variants_render_without_an_empty_cover(): void
    {
        foreach (['journal' => 'Бортжурналы', 'articles' => 'Статьи'] as $slug => $label) {
            $category = Category::factory()->create(['name' => $slug, 'displayname' => $label, 'parent_id' => null, 'has_child' => false]);
            $post = Post::factory()->create(['user_id' => $this->author->id, 'image_path' => '']);
            $post->categories()->attach($category);
        }

        $this->get(route('page.home'))
            ->assertOk()
            ->assertSee('rd-card--journal rd-card--no-media', false)
            ->assertSee('rd-card--article rd-card--no-media', false)
            ->assertDontSee('class="rd-card__media"', false)
            ->assertSee('Читать статью');
    }

    public function test_profile_card_uses_the_display_name_for_initials(): void
    {
        DB::table('profiles')->where('user_id', $this->author->id)->update([
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
            'avatar' => '/svg/user.svg',
        ]);

        $this->actingAs($this->author)->get(route('page.home'))
            ->assertOk()
            ->assertSee('Михаил Орлов')
            ->assertSee('МО')
            ->assertSee('aria-label="Меню пользователя"', false);
    }
}
