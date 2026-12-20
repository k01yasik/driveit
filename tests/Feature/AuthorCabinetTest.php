<?php

namespace Tests\Feature;

use App\Car;
use App\Category;
use App\Draft;
use App\MaintenanceReminder;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Кабинет автора в rd-дизайне: мои посты, редактор поста, черновики,
 * напоминания о ТО. Проверяет новую разметку, сохранение полей/маршрутов
 * и отсутствие легаси-классов старого layouts.profile.
 */
class AuthorCabinetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
    }

    private function member(string $username): User
    {
        $user = User::factory()->create(['username' => $username, 'email_verified_at' => now()]);
        $user->profile()->create(['avatar' => '/avatar.png', 'public' => true]);

        return $user;
    }

    private function makeCar(User $user, array $attributes): Car
    {
        $car = new Car($attributes);
        $car->user_id = $user->id;
        $car->save();

        return $car;
    }

    private function assertRdLayout(string $html): void
    {
        $this->assertStringContainsString('class="rd-container"', $html);
        $this->assertStringContainsString('rd-footer', $html);
        $this->assertStringContainsString('rd-section-head', $html);
        $this->assertStringContainsString('rd-friends-crumbs', $html);
        foreach (['layouts/profile', 'components.profile', 'col s12 l9', 'col s12 l3', 'profile-block-content', 'profile-title', 'user-profile', 'author-post-panel', 'author-post-field', 'author-post-button', 'author-post-status', 'author-post-main', 'author-posts-heading'] as $legacy) {
            $this->assertStringNotContainsString($legacy, $html, "Легаси-класс «{$legacy}» остался в разметке");
        }
    }

    public function test_my_posts_page_renders_rd_list_with_statuses_actions_and_pagination(): void
    {
        $owner = $this->member('owner');
        foreach (range(1, 7) as $i) {
            Post::factory()->for($owner)->create(['name' => 'Запись '.$i, 'slug' => 'record-'.$i]);
        }
        $published = Post::factory()->for($owner)->create([
            'name' => 'Опубликованный пост',
            'slug' => 'published-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
            'archived_at' => null,
        ]);
        $scheduled = Post::factory()->for($owner)->create([
            'name' => 'Запланированный пост',
            'slug' => 'scheduled-post',
            'is_published' => true,
            'date_published' => now()->addDay(),
            'archived_at' => null,
        ]);
        $archived = Post::factory()->for($owner)->create([
            'name' => 'Архивный пост',
            'slug' => 'archived-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
            'archived_at' => now(),
        ]);
        $draft = Post::factory()->for($owner)->create([
            'name' => 'Неопубликованный пост',
            'slug' => 'draft-post',
            'is_published' => false,
            'date_published' => null,
            'archived_at' => null,
        ]);
        $response = $this->actingAs($owner)->get(route('user.posts.index', $owner->username));
        $response->assertOk();
        $html = $response->getContent();
        $this->assertRdLayout($html);

        $response->assertSee('Мои посты')
            ->assertSee('Новый пост')
            ->assertSee(route('user.posts.create', $owner->username), false)
            ->assertSee($published->name)
            ->assertSee($scheduled->name)
            ->assertSee($archived->name)
            ->assertSee($draft->name)
            ->assertSee('Опубликован')
            ->assertSee('Запланирован на')
            ->assertSee('В архиве')
            ->assertSee('Не опубликован')
            ->assertSee('Открыть')
            ->assertSee('Редактировать')
            ->assertSee(route('posts.show', $published->slug), false)
            ->assertSee(route('user.posts.edit', [$owner->username, $published]), false)
            ->assertSee(route('user.posts.edit', [$owner->username, $scheduled]), false)
            ->assertDontSee(route('posts.show', $scheduled->slug), false)
            ->assertSee('rd-pagination', false)
            ->assertSee('page=2', false);
    }

    public function test_my_posts_page_shows_empty_state(): void
    {
        $owner = $this->member('owner');

        $response = $this->actingAs($owner)->get(route('user.posts.index', $owner->username));
        $response->assertOk()
            ->assertSee('У вас пока нет постов.')
            ->assertSee('data-author-posts-empty', false);
        $this->assertRdLayout($response->getContent());
    }

    public function test_create_post_page_renders_rd_form_with_js_hooks_and_category_select(): void
    {
        $owner = $this->member('owner');
        $category = Category::factory()->create(['name' => 'repair', 'displayname' => 'Ремонт', 'has_child' => false]);

        $response = $this->actingAs($owner)->get(route('user.posts.create', $owner->username));
        $response->assertOk()
            ->assertSee('Новый пост')
            ->assertSee('data-author-post-form', false)
            ->assertSee('action="'.route('user.posts.store', $owner->username).'"', false)
            ->assertSee('id="name"', false)
            ->assertSee('id="image_path"', false)
            ->assertSee('id="caption"', false)
            ->assertSee('id="category"', false)
            ->assertSee('name="category"', false)
            ->assertSee('Ремонт')
            ->assertSee('id="author-post-body"', false)
            ->assertSee('id="author-post-rich-body"', false)
            ->assertSee('data-author-post-toolbar', false)
            ->assertSee('name="body"', false)
            ->assertSee('for="author-post-body"', false)
            ->assertSee('id="publication"', false)
            ->assertSee('id="publish_at"', false)
            ->assertSee('data-author-post-date', false)
            ->assertSee('data-format="bold"', false)
            ->assertSee('data-format="italic"', false)
            ->assertSee('data-format="insertUnorderedList"', false)
            ->assertSee('Сохранить')
            ->assertDontSee(route('user.posts.unpublish', [$owner->username, 0]), false);
        $this->assertRdLayout($response->getContent());
    }

    public function test_edit_post_page_renders_status_update_and_unpublish_forms(): void
    {
        $owner = $this->member('owner');
        $category = Category::factory()->create(['name' => 'brakes', 'displayname' => 'Тормоза', 'has_child' => false]);
        $post = Post::factory()->for($owner)->create([
            'name' => 'Редактируемый пост',
            'slug' => 'editable-post',
            'is_published' => true,
            'date_published' => now()->subDay(),
            'archived_at' => null,
        ]);
        $post->categories()->attach($category);

        $response = $this->actingAs($owner)->get(route('user.posts.edit', [$owner->username, $post]));
        $response->assertOk()
            ->assertSee('Редактирование поста')
            ->assertSee('data-author-post-form', false)
            ->assertSee('action="'.route('user.posts.update', [$owner->username, $post]).'"', false)
            ->assertSee('value="PUT"', false)
            ->assertSee('id="author-post-body"', false)
            ->assertSee('id="author-post-rich-body"', false)
            ->assertSee('data-author-post-toolbar', false)
            ->assertSee('id="publication"', false)
            ->assertSee('id="publish_at"', false)
            ->assertSee('id="category"', false)
            ->assertSee('Тормоза')
            ->assertSee('Опубликован')
            ->assertSee(route('user.posts.unpublish', [$owner->username, $post]), false)
            ->assertSee('Снять с публикации')
            ->assertSee('Открыть пост')
            ->assertSee(route('posts.show', $post->slug), false);
        $this->assertRdLayout($response->getContent());
    }

    public function test_drafts_page_renders_list_form_and_validation_errors(): void
    {
        $owner = $this->member('owner');
        $draft = new Draft(['slug' => 'winter-draft', 'title' => 'Черновик о зиме', 'body' => 'Текст заготовки']);
        $draft->user_id = $owner->id;
        $draft->save();

        $response = $this->actingAs($owner)->get(route('draft.index', $owner->username));
        $response->assertOk()
            ->assertSee('Черновики')
            ->assertSee('Черновик о зиме')
            ->assertSee(route('draft.show', [$owner->username, $draft->id]), false)
            ->assertSee('action="'.route('draft.store', $owner->username).'"', false)
            ->assertSee('id="draft-slug"', false)
            ->assertSee('name="slug"', false)
            ->assertSee('id="draft-title"', false)
            ->assertSee('name="title"', false)
            ->assertSee('id="draft-body"', false)
            ->assertSee('name="body"', false)
            ->assertSee('Сохранить черновик');
        $this->assertRdLayout($response->getContent());

        $list = route('draft.index', $owner->username);
        $failed = $this->followingRedirects()->from($list)->post(route('draft.store', $owner->username), [
            'slug' => '',
            'title' => 'Несохранённый черновик',
        ]);
        $failed->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('id="draft-slug-error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="Несохранённый черновик"', false);
    }

    public function test_draft_page_renders_title_body_and_back_link(): void
    {
        $owner = $this->member('owner');
        $draft = new Draft(['slug' => 'winter-draft', 'title' => 'Черновик о зиме', 'description' => 'Описание черновика', 'body' => "Первая строка\nВторая строка"]);
        $draft->user_id = $owner->id;
        $draft->save();

        $response = $this->actingAs($owner)->get(route('draft.show', [$owner->username, $draft->id]));
        $response->assertOk()
            ->assertSee('Черновик о зиме')
            ->assertSee('Описание черновика')
            ->assertSee('Первая строка')
            ->assertSee('Вторая строка')
            ->assertSee(route('draft.index', $owner->username), false);
        $this->assertRdLayout($response->getContent());
    }

    public function test_maintenance_page_renders_cars_odometer_details_and_reminder_forms(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 26)->setTime(14, 0));
        $owner = $this->member('owner');
        $car = $this->makeCar($owner, ['make' => 'Toyota', 'model' => 'Celica', 'year' => 1999]);
        $car->odometer_km = 120000;
        $car->save();
        $due = $car->maintenanceReminders()->create([
            'title' => 'Замена масла', 'due_on' => '2026-11-26',
        ]);
        $planned = $car->maintenanceReminders()->create([
            'title' => 'Ремень ГРМ', 'due_on' => '2026-12-26', 'due_odometer_km' => 150000,
        ]);
        $completed = $car->maintenanceReminders()->create([
            'title' => 'Фильтр салона', 'due_on' => '2026-10-01',
        ]);
        $completed->completed_at = now();
        $completed->save();

        $page = route('user.maintenance.index', $owner->username);
        $response = $this->actingAs($owner)->get($page);
        $response->assertOk()
            ->assertSee('Напоминания об обслуживании')
            ->assertSee('Toyota Celica')
            ->assertSee('(1999)')
            ->assertSee('action="'.route('user.maintenance.odometer', [$owner->username, $car->id]).'"', false)
            ->assertSee('id="odometer-'.$car->id.'"', false)
            ->assertSee('name="odometer_km"', false)
            ->assertSee('value="120000"', false)
            ->assertSee('value="odometer-'.$car->id.'"', false)
            ->assertSee('Обновить пробег')
            ->assertSee('data-maint-add', false)
            ->assertSee('action="'.route('user.maintenance.store', [$owner->username, $car->id]).'"', false)
            ->assertSee('value="new-reminder-'.$car->id.'"', false)
            ->assertSee('Замена масла')
            ->assertSee('Пора выполнить')
            ->assertSee('Ремень ГРМ')
            ->assertSee('Запланировано')
            ->assertSee('Фильтр салона')
            ->assertSee('Выполнено 26.11.2026')
            ->assertSee('data-maint-edit', false)
            ->assertSee('action="'.route('user.maintenance.complete', [$owner->username, $due->id]).'"', false)
            ->assertSee('action="'.route('user.maintenance.update', [$owner->username, $planned->id]).'"', false)
            ->assertSee('action="'.route('user.maintenance.destroy', [$owner->username, $completed->id]).'"', false)
            ->assertSee('value="DELETE"', false)
            ->assertSee('value="PATCH"', false)
            ->assertSee('Отметить выполненным')
            ->assertSee('Изменить напоминание')
            ->assertSee('Удалить напоминание');
        $html = $response->getContent();
        $this->assertStringNotContainsString(route('user.maintenance.complete', [$owner->username, $completed->id]), $html);
        $this->assertStringNotContainsString('value="edit-reminder-'.$completed->id.'"', $html);
        foreach (['col s12', 'profile-block-content', 'profile-title', 'btn-flat', 'margin-bottom-2'] as $legacy) {
            $this->assertStringNotContainsString($legacy, $html, "Легаси-класс «{$legacy}» остался в разметке");
        }
        $this->assertRdLayout($html);

        // Ошибка формы добавления открывает нужный <details>.
        $failedNew = $this->followingRedirects()->from($page)->post(
            route('user.maintenance.store', [$owner->username, $car->id]),
            ['maintenance_form' => 'new-reminder-'.$car->id, 'title' => '']
        );
        $failedNew->assertOk()
            ->assertSee('maintenance_form', false);
        $this->assertMatchesRegularExpression('/<details[^>]*data-maint-add[^>]*\bopen\b/', $failedNew->getContent());

        // Ошибка формы редактирования открывает <details> конкретного напоминания.
        $failedEdit = $this->followingRedirects()->from($page)->patch(
            route('user.maintenance.update', [$owner->username, $planned->id]),
            ['maintenance_form' => 'edit-reminder-'.$planned->id, 'title' => '']
        );
        $failedEdit->assertOk();
        $this->assertMatchesRegularExpression('/<details[^>]*data-maint-edit[^>]*\bopen\b/', $failedEdit->getContent());
    }

    public function test_maintenance_page_shows_empty_state_without_cars(): void
    {
        $owner = $this->member('owner');

        $response = $this->actingAs($owner)->get(route('user.maintenance.index', $owner->username));
        $response->assertOk()
            ->assertSee('Сначала добавьте автомобиль в гараже')
            ->assertSee('data-maint-empty', false)
            ->assertSee(route('user.settings', $owner->username), false);
        $this->assertRdLayout($response->getContent());
    }
}
