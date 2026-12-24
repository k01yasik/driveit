<?php

namespace Tests\Feature\Admin;

use App\Post;
use App\Seo;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Экраны админки, которые остались на легаси-вёрстке (row / col s12 / right-panel /
 * breadcrumbs / post-create-wrapper): без легаси-слоя стилей они рассыпались —
 * гигантские SVG на всю ширину, английские заголовки, сырые ISO-даты, 404 у
 * HTML-редактора. Тест фиксирует, что каждый экран рендерится на admin-слое.
 */
class AdminLegacyScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $this->admin->id,
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));

        $this->post = Post::factory()->for($this->admin)->create([
            'name' => 'BMW E46: что проверить перед покупкой',
            'title' => 'BMW E46: что проверить перед покупкой',
            'description' => 'Кузов, подвеска и охлаждение',
            'caption' => 'Кузов, подвеска и охлаждение.',
            'body' => '<p>Текст статьи про BMW E46</p>',
            'image_path' => '/images/admin/post-1.jpg',
            'is_published' => true,
            'date_published' => now(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function legacyMarkers(): array
    {
        return [
            'right-panel' => 'right-panel',
            'col s12' => 'col s12 m12 l9',
            'post-create-wrapper' => 'post-create-wrapper',
            'breadcrumbs' => 'breadcrumbs-home-link',
        ];
    }

    private function assertNoLegacyMarkup(string $html, string $screen): void
    {
        foreach ($this->legacyMarkers() as $label => $marker) {
            $this->assertStringNotContainsString($marker, $html, "{$screen}: остался легаси-маркер {$label}");
        }
    }

    public function test_html_editor_page_opens_in_admin_layout(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.posts.html', ['id' => $this->post->id]));

        $response->assertOk();
        $html = $response->getContent();

        $response->assertSee('admin-page-title', false);
        $response->assertSee('Редактировать HTML');
        $response->assertSee('name="body"', false);
        $response->assertSee('Текст статьи про BMW E46', false);
        $this->assertNoLegacyMarkup($html, 'HTML-редактор');
    }

    public function test_post_create_page_uses_admin_design_and_keeps_editor_contract(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.posts.create'));

        $response->assertOk();
        $html = $response->getContent();

        $response->assertSee('admin-page-title', false);
        // контракт JS редактора и загрузки обложки
        $response->assertSee('create-post-form', false);
        $response->assertSee('post_upload_image_button', false);
        $response->assertSee('post_upload_image_input', false);
        $response->assertSee('text-editor-toolbar', false);
        $response->assertSee('text-editor-body', false);
        $response->assertSee('select-item-sub', false);
        $response->assertSee('submit-post-form', false);
        $this->assertNoLegacyMarkup($html, 'Создание поста');
    }

    public function test_post_edit_page_uses_admin_design_and_keeps_editor_contract(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.posts.edit', ['id' => $this->post->id]));

        $response->assertOk();
        $html = $response->getContent();

        $response->assertSee('admin-page-title', false);
        $response->assertSee('create-post-form', false);
        $response->assertSee('text-editor-toolbar', false);
        $response->assertSee('text-editor-body', false);
        $response->assertSee('select-item-sub', false);
        $response->assertSee('submit-edit-post-form', false);
        $response->assertSee('Редактировать HTML');
        $response->assertSee(route('admin.posts.html', ['id' => $this->post->id]), false);
        $response->assertSee('BMW E46: что проверить перед покупкой');
        $this->assertNoLegacyMarkup($html, 'Редактирование поста');
    }

    public function test_post_preview_page_uses_admin_design(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.posts.show', ['id' => $this->post->id]));

        $response->assertOk();
        $html = $response->getContent();

        $response->assertSee('admin-page-title', false);
        $response->assertSee('BMW E46: что проверить перед покупкой');
        $response->assertSee('Текст статьи про BMW E46', false);
        $this->assertNoLegacyMarkup($html, 'Просмотр поста');
    }

    public function test_user_profile_page_is_russian_and_in_admin_design(): void
    {
        $this->admin->forceFill(['email_verified_at' => '2026-12-01 10:00:00'])->save();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.user.show', ['username' => $this->admin->username]));

        $response->assertOk();
        $html = $response->getContent();

        $response->assertSee('admin-page-title', false);
        $response->assertSee('Профиль пользователя');
        $response->assertSee('orlov@example.com');
        $response->assertSee('01.12.2026');
        $response->assertDontSee('User profile');
        $response->assertDontSee('2026-12-01T10:00:00');
        $this->assertNoLegacyMarkup($html, 'Профиль пользователя');
    }

    public function test_user_block_page_confirms_blocking(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.user.delete', ['username' => $this->admin->username]));

        $response->assertOk();
        $html = $response->getContent();

        $response->assertSee('admin-page-title', false);
        $response->assertSee('Блокировка пользователя');
        $response->assertSee('m.orlov');
        $response->assertDontSee('Удалить пользователя');
        // JS блокировки ищет .confirm-delete-button с data-id
        $response->assertSee('confirm-delete-button', false);
        $response->assertSee('data-id="' . $this->admin->id . '"', false);
        $this->assertNoLegacyMarkup($html, 'Блокировка пользователя');
    }

    public function test_seo_record_screens_use_admin_design(): void
    {
        $seo = Seo::where('route_name', 'admin.index')->firstOrFail();

        $show = $this->actingAs($this->admin)->get(route('seo.show', ['id' => $seo->id]));
        $show->assertOk();
        $show->assertSee('admin-page-title', false);
        $show->assertSee($seo->route_name);
        $this->assertNoLegacyMarkup($show->getContent(), 'SEO-запись');

        $edit = $this->actingAs($this->admin)->get(route('seo.edit', ['id' => $seo->id]));
        $edit->assertOk();
        $edit->assertSee('admin-page-title', false);
        $edit->assertSee('name="title"', false);
        $edit->assertSee('name="description"', false);
        $edit->assertSee('name="is_indexable"', false);
        $this->assertNoLegacyMarkup($edit->getContent(), 'Редактирование SEO-записи');

        $create = $this->actingAs($this->admin)->get(route('seo.create'));
        $create->assertOk();
        $create->assertSee('admin-page-title', false);
        $create->assertSee('name="route"', false);
        $create->assertSee('name="title"', false);
        $this->assertNoLegacyMarkup($create->getContent(), 'Создание SEO-записи');
    }
}
