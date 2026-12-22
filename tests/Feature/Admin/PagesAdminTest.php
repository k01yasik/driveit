<?php

namespace Tests\Feature\Admin;

use App\Page;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PagesAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_only_admin_can_access_pages_section(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->get(route('admin.pages'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('admin.pages'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.pages'))->assertOk();
    }

    public function test_migration_seeds_about_and_rules_pages(): void
    {
        $this->assertDatabaseHas('pages', ['slug' => 'about', 'title' => 'О сайте']);
        $this->assertDatabaseHas('pages', ['slug' => 'rules', 'title' => 'Правила ресурса']);

        $this->actingAs($this->admin)->get(route('admin.pages'))
            ->assertOk()
            ->assertSee('О сайте')
            ->assertSee('Правила ресурса');
    }

    public function test_admin_can_create_page(): void
    {
        $this->actingAs($this->admin)->post(route('admin.pages.store'), [
            'title' => 'Контакты',
            'slug' => 'contacts',
            'body' => '<p>Пишите нам</p>',
            'meta_title' => 'Контакты DriveIt',
            'meta_description' => 'Как с нами связаться',
            'is_published' => '1',
        ])->assertRedirect(route('admin.pages'));

        $page = Page::where('slug', 'contacts')->firstOrFail();
        $this->assertSame('Контакты', $page->title);
        $this->assertSame('<p>Пишите нам</p>', $page->body);
        $this->assertSame('Контакты DriveIt', $page->meta_title);
        $this->assertSame('Как с нами связаться', $page->meta_description);
        $this->assertTrue($page->is_published);
    }

    public function test_page_validation(): void
    {
        $this->actingAs($this->admin)->post(route('admin.pages.store'), [
            'title' => '',
            'slug' => 'about',
        ])->assertSessionHasErrors(['title']);

        $this->actingAs($this->admin)->post(route('admin.pages.store'), [
            'title' => 'Дубль',
            'slug' => 'about',
        ])->assertSessionHasErrors('slug');

        $this->actingAs($this->admin)->post(route('admin.pages.store'), [
            'title' => 'Плохой слаг',
            'slug' => 'bad slug!',
        ])->assertSessionHasErrors('slug');
    }

    public function test_admin_can_update_and_delete_page(): void
    {
        $page = Page::create([
            'title' => 'Черновик',
            'slug' => 'draft-page',
            'body' => '<p>Старый текст</p>',
            'is_published' => false,
        ]);

        $this->actingAs($this->admin)->put(route('admin.pages.update', $page), [
            'title' => 'Опубликовано',
            'slug' => 'draft-page',
            'body' => '<p>Новый текст</p>',
            'is_published' => '1',
        ])->assertRedirect(route('admin.pages'));

        $page->refresh();
        $this->assertSame('Опубликовано', $page->title);
        $this->assertSame('<p>Новый текст</p>', $page->body);
        $this->assertTrue($page->is_published);

        $this->actingAs($this->admin)->delete(route('admin.pages.destroy', $page))
            ->assertRedirect(route('admin.pages'));
        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
    }

    public function test_public_page_route_shows_only_published_pages(): void
    {
        $published = Page::create([
            'title' => 'Публичная страница',
            'slug' => 'public-page',
            'body' => '<p>Текст страницы</p>',
            'meta_title' => 'SEO заголовок',
            'meta_description' => 'SEO описание',
            'is_published' => true,
        ]);
        $hidden = Page::create([
            'title' => 'Скрытая страница',
            'slug' => 'hidden-page',
            'body' => '<p>Секрет</p>',
            'is_published' => false,
        ]);

        $this->get(route('pages.show', ['slug' => $published->slug]))
            ->assertOk()
            ->assertSee('Публичная страница')
            ->assertSee('<p>Текст страницы</p>', false)
            ->assertSee('SEO заголовок');

        $this->get(route('pages.show', ['slug' => $hidden->slug]))->assertNotFound();
        $this->get(route('pages.show', ['slug' => 'missing-page']))->assertNotFound();
    }

    public function test_existing_about_and_rules_urls_still_work(): void
    {
        $this->get(route('page.about'))->assertOk()->assertSeeText('О сайте');
        $this->get(route('page.rules'))->assertOk()->assertSeeText('Правила ресурса');
    }
}
