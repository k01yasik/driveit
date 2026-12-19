<?php

namespace Tests\Feature;

use App\Category;
use App\Comment;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Страница записи в rd-дизайне: шапка статьи, метрики и голосование, шеринг,
 * похожие записи, комментарии (гость/автор, модерация, ответы) и редактирование
 * комментария.
 */
class PostPageTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $reader;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
        $this->author = User::factory()->create(['username' => 'mikhail_orlov', 'email_verified_at' => now()]);
        DB::table('profiles')->insert([
            'user_id' => $this->author->id,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
            'avatar' => '/avatar.png',
            'public' => true,
        ]);
        $this->reader = User::factory()->create(['username' => 'alina']);
        DB::table('profiles')->insert([
            'user_id' => $this->reader->id,
            'first_name' => 'Алина',
            'last_name' => 'Ветрова',
            'avatar' => '/avatar-alina.png',
            'public' => true,
        ]);

        $journal = Category::where('name', 'journal')->firstOrFail();
        $articles = Category::where('name', 'articles')->firstOrFail();
        $repair = Category::factory()->create([
            'name' => 'auto-repairs',
            'displayname' => 'Ремонт автомобиля',
            'parent_id' => $articles->id,
            'has_child' => false,
        ]);
        $carId = DB::table('cars')->insertGetId([
            'user_id' => $this->author->id,
            'make' => 'BMW',
            'model' => 'E46',
            'year' => 2001,
            'is_primary' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post = Post::factory()->create([
            'name' => 'BMW E46: что проверить перед покупкой',
            'slug' => 'bmw-e46',
            'title' => 'BMW E46: что проверить перед покупкой',
            'description' => 'Кузов, подвеска и охлаждение.',
            'caption' => 'Кузов, подвеска и охлаждение.',
            'body' => '<p>Текст статьи про <strong>BMW</strong>.</p><h2>Подзаголовок</h2>',
            'image_path' => '/images/rd/photo/post-bmw-e46.webp',
            'user_id' => $this->author->id,
            'car_id' => $carId,
            'views' => 918,
            'reading_time' => 7,
            'date_published' => '2026-11-28 12:00:00',
        ]);
        $this->post->categories()->attach([$journal->id, $repair->id]);
    }

    private function createComment(string $text, array $attributes = [], ?User $user = null): Comment
    {
        return Comment::forceCreate(array_merge([
            'post_id' => $this->post->id,
            'user_id' => ($user ?? $this->reader)->id,
            'message' => $text,
            'is_verified' => true,
            'level' => 0,
            'parent_id' => null,
        ], $attributes));
    }

    public function test_post_page_renders_rd_article_with_header_meta_and_body(): void
    {
        $response = $this->get(route('posts.show', $this->post->slug))
            ->assertOk()
            ->assertSee('rd-post-page', false)
            ->assertSee('rd-post-title', false)
            ->assertSee('rd-post-cover', false)
            ->assertSee('rd-post-body', false)
            // заголовок записи — единственный H1 на странице, чужого hero больше нет
            ->assertSeeText('BMW E46: что проверить перед покупкой')
            ->assertDontSee('Уроки по веб-программированию')
            ->assertDontSee('hero__content', false)
            ->assertDontSee('class="caption-block"', false)
            ->assertDontSee('article-readers', false)
            ->assertDontSee('Реклама')
            // тип, подкатегория и машина
            ->assertSeeText('Бортжурнал')
            ->assertSeeText('Ремонт автомобиля')
            ->assertSeeText('BMW E46')
            ->assertSee('href="' . route('category.show', ['category' => 'journal']) . '"', false)
            ->assertSee('href="' . route('category.show', ['category' => 'auto-repairs']) . '"', false)
            // автор, дата, время чтения
            ->assertSeeText('Михаил Орлов')
            ->assertSeeText('@mikhail_orlov')
            ->assertSeeText('28 ноября 2026')
            ->assertSeeText('7 мин чтения')
            ->assertSee('/avatar.png', false)
            // тело статьи и обложка
            ->assertSee('<strong>BMW</strong>', false)
            ->assertSee('<h2>Подзаголовок</h2>', false)
            ->assertSee('/images/rd/photo/post-bmw-e46.webp', false)
            // метрики и хуки живых счётчиков
            ->assertSee('data-post-id="' . $this->post->id . '"', false)
            ->assertSee('data-post-stats="' . route('posts.stats') . '"', false)
            ->assertSee('data-stat="views">918<', false)
            ->assertSee('data-stat="likes">0<', false)
            ->assertSee('data-stat="comments">0<', false)
            // schema.org и amp-ссылка сохранены
            ->assertSee('rel="amphtml"', false)
            ->assertSee(route('amp.show', ['slug' => $this->post->slug]), false)
            ->assertSee('"@type":"Article"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            // меню подсвечивает «Посты»
            ->assertSee('class="rd-nav__item is-active" href="' . route('posts.index') . '"', false);

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_post_page_shares_via_vk_telegram_and_copy_link(): void
    {
        $url = route('posts.show', ['slug' => $this->post->slug]);

        $this->get($url)->assertOk()
            ->assertSee('rd-share', false)
            ->assertSee('https://vk.com/share.php?url=' . rawurlencode($url), false)
            ->assertSee('https://t.me/share/url?url=' . rawurlencode($url), false)
            ->assertSee('data-share-copy', false)
            ->assertSee('data-share-url="' . $url . '"', false)
            ->assertSee('data-share-status', false)
            ->assertDontSee('social-likes', false)
            ->assertDontSee('Vkontakte', false);
    }

    public function test_guest_sees_read_only_metrics_and_links_to_login(): void
    {
        $url = route('posts.show', ['slug' => $this->post->slug]);

        $this->get($url)->assertOk()
            ->assertSee('rd-post-vote', false)
            ->assertSee('href="' . route('login') . '"', false)
            ->assertDontSee('aria-pressed=', false)
            ->assertDontSee('add-comment-wrapper', false)
            ->assertSee('Только зарегистрированные пользователи могут оставлять комментарии.')
            ->assertSee('href="' . route('register') . '"', false)
            ->assertSeeText('Комментариев пока нет.');
    }

    public function test_authorized_reader_can_vote_and_vote_state_is_rendered(): void
    {
        $url = route('posts.show', ['slug' => $this->post->slug]);

        $this->actingAs($this->reader)->get($url)->assertOk()
            ->assertSee('<button type="button" class="rd-post-vote', false)
            ->assertSee('data-rating-url="' . route('rating.post') . '"', false)
            ->assertSee('aria-pressed="false"', false);

        $this->post->rating()->forceCreate(['user_id' => $this->reader->id, 'rating' => 1]);

        $this->actingAs($this->reader)->get($url)->assertOk()
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('data-stat="likes">1<', false);
    }

    public function test_authorized_reader_sees_comment_form_with_toolbar(): void
    {
        $this->actingAs($this->reader)->get(route('posts.show', $this->post->slug))
            ->assertOk()
            ->assertSee('class="add-comment-wrapper rd-comment-form" id="add-comment"', false)
            ->assertSee('data-post="' . $this->post->id . '"', false)
            ->assertSee('data-level="0"', false)
            ->assertSee('data-parent="0"', false)
            ->assertSee('contenteditable="true"', false)
            ->assertSee('class="rd-btn rd-btn--primary add-comment-button"', false)
            ->assertSee('data-comment-command="bold"', false)
            ->assertSee('data-comment-command="italic"', false)
            ->assertSee('data-comment-command="link"', false)
            ->assertSee('data-comment-command="quote"', false)
            ->assertSee('data-comment-command="image"', false)
            ->assertSee('id="rd-comment-image"', false)
            ->assertDontSee('Только зарегистрированные пользователи могут оставлять комментарии.');
    }

    public function test_comments_render_with_levels_reply_edit_and_moderation(): void
    {
        $root = $this->createComment('Публичный корневой комментарий', [], $this->author);
        $reply = $this->createComment('Публичный ответ', [
            'parent_id' => $root->id,
            'level' => 1,
        ], $this->reader);
        $pending = $this->createComment('Текст на модерации', [
            'is_verified' => false,
            'user_id' => $this->author->id,
        ]);

        $url = route('posts.show', $this->post->slug);

        // гость: текст, уровни, но без кнопок ответа/редактирования
        $this->get($url)->assertOk()
            ->assertSee('rd-post-comments', false)
            ->assertSee('id="comment-' . $root->id . '"', false)
            ->assertSee('id="comment-' . $reply->id . '"', false)
            ->assertSee('level-1', false)
            ->assertSeeText('Публичный корневой комментарий')
            ->assertSeeText('Публичный ответ')
            ->assertSeeText('Комментарий отправлен на модерацию.')
            ->assertDontSee('Текст на модерации')
            ->assertDontSee(route('user.comment.edit', [$this->author->username, $pending]), false);

        // владелец комментария видит «Редактировать», читатель — «Ответить» на опубликованном
        $this->actingAs($this->author)->get($url)->assertOk()
            ->assertSee(route('user.comment.edit', [$this->author->username, $root]), false)
            ->assertSee('class="rd-comment__action reply-button" data-level="0" data-parent="' . $root->id . '"', false);

        $this->actingAs($this->reader)->get($url)->assertOk()
            ->assertSee('class="rd-comment__action reply-button" data-level="0" data-parent="' . $root->id . '"', false)
            ->assertDontSee(route('user.comment.edit', [$this->author->username, $root]), false);

        // флеш после отправки комментария
        $this->actingAs($this->reader)->withSession(['comment_status' => 'Комментарий отправлен на модерацию.'])
            ->get($url)->assertOk()
            ->assertSee('<p class="rd-post-flash" role="status">Комментарий отправлен на модерацию.</p>', false);
    }

    public function test_related_posts_render_as_rd_cards_and_empty_block_is_hidden(): void
    {
        $url = route('posts.show', $this->post->slug);

        $this->get($url)->assertOk()
            ->assertDontSee('rd-post-related', false);

        $sameJournal = Category::where('name', 'journal')->firstOrFail();
        $related = Post::factory()->create([
            'name' => 'Зимняя подготовка',
            'slug' => 'winter-prep',
            'user_id' => $this->author->id,
            'date_published' => now()->subDay(),
        ]);
        $related->categories()->attach($sameJournal);

        $this->get($url)->assertOk()
            ->assertSee('rd-post-related', false)
            ->assertSeeText('Похожие записи')
            ->assertSeeText('Зимняя подготовка')
            ->assertSee('rd-card--journal', false)
            ->assertSee('href="' . route('posts.show', ['slug' => 'winter-prep']) . '"', false)
            ->assertSee(route('posts.stats'), false);
    }

    public function test_comment_edit_page_uses_rd_layout(): void
    {
        $comment = $this->createComment('Текст для правки', ['user_id' => $this->author->id]);
        $url = route('user.comment.edit', [$this->author->username, $comment]);

        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs($this->author)->get($url)->assertOk()
            ->assertSee('rd-post-page', false)
            ->assertSee('rd-comment-edit', false)
            ->assertSee('Редактирование комментария')
            ->assertSee('action="' . route('user.comment.update', [$this->author->username, $comment]) . '"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('name="message"', false)
            ->assertSeeText('Текст для правки')
            ->assertSeeText('Сохранить')
            ->assertSee('href="' . route('posts.show', ['slug' => $this->post->slug]) . '#comment-' . $comment->id . '"', false);
    }
}
