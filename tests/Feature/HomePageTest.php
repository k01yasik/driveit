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

    public function test_home_page_card_shows_live_engagement_counters(): void
    {
        $post = Post::factory()->create([
            'slug' => 'live-counters',
            'user_id' => $this->author->id,
            'views' => 840,
            'likes_count' => 999,
            'comments_total' => 999,
        ]);
        foreach ([1, 1, -1] as $rating) {
            DB::table('ratings')->insert([
                'user_id' => User::factory()->create()->id,
                'post_id' => $post->id,
                'rating' => $rating,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        foreach ([true, true, false] as $verified) {
            DB::table('comments')->insert([
                'user_id' => User::factory()->create()->id,
                'post_id' => $post->id,
                'message' => 'Комментарий',
                'is_verified' => $verified,
                'level' => 0,
                'parent_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->get(route('page.home'))
            ->assertOk()
            ->assertViewHas('posts', function ($posts) use ($post) {
                $card = collect($posts->items())->firstWhere('id', $post->id);

                return $card !== null
                    && $card['views'] === 840
                    && $card['rd_likes'] === 2
                    && $card['rd_comments'] === 2;
            })
            ->assertSee('data-post-id="' . $post->id . '"', false)
            ->assertSee('data-stat="views"', false)
            ->assertSee('data-stat="likes"', false)
            ->assertSee('data-stat="comments"', false);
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
        $this->author->forceFill(['created_at' => '2021-03-04 10:00:00'])->save();

        $published = Post::factory()->for($this->author)->create(['is_published' => true, 'views' => 840]);
        Post::factory()->for($this->author)->create(['is_published' => true, 'views' => 160]);
        Post::factory()->for($this->author)->create(['is_published' => false, 'views' => 500]);

        foreach ([1, 2] as $number) {
            DB::table('comments')->insert([
                'user_id' => $this->author->id,
                'post_id' => $published->id,
                'message' => 'Комментарий ' . $number,
                'is_verified' => true,
                'level' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($this->author)
            ->get(route('page.home'))
            ->assertOk()
            ->assertSee($this->author->username, false)
            ->assertSee('постов', false)
            ->assertSee('комментариев', false)
            ->assertSee('просмотров', false)
            ->assertSee('Участник с 2021 года')
            ->assertDontSee('Участник с 2004 года')
            ->assertSee('>2</b><span class="rd-stats__label">постов</span>', false)
            ->assertSee('>2</b><span class="rd-stats__label">комментариев</span>', false)
            ->assertSee('>1K</b><span class="rd-stats__label">просмотров</span>', false)
            ->assertViewHas('profileCard', function (array $card): bool {
                return $card['memberSince'] === 2021
                    && $card['posts'] === 2
                    && $card['comments'] === 2
                    && $card['views'] === 1000;
            });
    }

    public function test_authenticated_users_see_the_publications_card_instead_of_sections(): void
    {
        $author = $this->author;
        Post::factory()->count(2)->for($author)->create(['is_published' => true]);
        Post::factory()->for($author)->create(['is_published' => false]);
        Post::factory()->for($author)->create(['is_published' => true, 'date_published' => now()->addDay()]);
        Post::factory()->for($author)->create(['is_published' => true, 'archived_at' => now()]);

        $this->actingAs($author)
            ->get(route('page.home'))
            ->assertOk()
            ->assertSee('Мои публикации')
            ->assertSee('Опубликовано')
            ->assertSee('Черновики')
            ->assertSee('Запланировано')
            ->assertSee('Управлять постами')
            ->assertSee(route('user.posts.index', ['username' => $author->username]), false)
            ->assertSee('publications-firs.svg', false)                       // декор панели
            ->assertSee('>2</span>', false)                                   // опубликовано
            ->assertSee('>1</span>', false)                                   // черновик и запланированный
            ->assertViewHas('publicationCounts', fn (array $counts): bool => $counts === [
                'published' => 2,
                'drafts' => 1,
                'scheduled' => 1,
            ])
            ->assertDontSee('Разделы сайта', false)
            ->assertDontSee('rd-links', false);
    }

    public function test_publications_card_uses_icons_from_the_figma_mockup(): void
    {
        $response = $this->actingAs($this->author)->get(route('page.home'))->assertOk();

        // Компонент «Мои публикации» (120:403): file, square-pen, calendar-days и file 16 px у кнопки.
        $response
            ->assertSee('rd-icon--file', false)
            ->assertSee('d="M19 9V8L14 3H6V21H19V9ZM14 3V9H19M9 13H16M9 17H16"', false)
            ->assertSee('M18.3751 2.625C18.7729 2.22717 19.3125 2.00368 19.8751 2.00368', false)
            ->assertSee('L12.3621 14.639C12.1246 14.8762 11.8313 15.0499 11.5091 15.144', false)
            ->assertSee('M8 13H8.01', false)
            ->assertSee('M16 17H16.01', false)
            ->assertSee('rd-icon--file-sm', false)
            ->assertSee('viewBox="0 0 16 16"', false)
            ->assertSee('M12.6667 6V5.33333L9.33333 2H4V14H12.6667V6ZM9.33333 2V6H12.6667M6 8.66667H10.6667M6 11.3333H10.6667', false)
            ->assertSee('stroke-width="1.575"', false)
            ->assertSee('stroke-width="2"', false);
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
