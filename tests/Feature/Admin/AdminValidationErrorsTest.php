<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Ошибки валидации форм админки: layouts/admin показывает только session('admin_status'),
 * поэтому невалидная отправка (например, пустая категория) перезагружала страницу без
 * единого сообщения. Тест требует сводку ошибок в лейауте.
 */
class AdminValidationErrorsTest extends TestCase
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
        DB::table('profiles')->insert([
            'user_id' => $this->admin->id,
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_validation_errors_are_shown_by_the_admin_layout(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.categories'))
            ->post(route('admin.categories.store'), ['name' => '', 'displayname' => ''])
            ->assertSessionHasErrors(['name', 'displayname']);

        $response = $this->actingAs($this->admin)->get(route('admin.categories'));

        $response->assertOk();
        $response->assertSee('admin-flash--error', false);
        $response->assertSee('обязательно для заполнения', false);
    }

    public function test_admin_layout_has_no_error_block_without_errors(): void
    {
        $this->actingAs($this->admin)->get(route('admin.categories'))
            ->assertOk()
            ->assertDontSee('admin-flash--error', false);
    }

    public function test_seo_validation_error_is_shown_once(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.seo.robots'))
            ->post(route('admin.seo.robots.update'), ['content' => "User-agent: *\n<script>alert(1)</script>"])
            ->assertSessionHasErrors('content');

        $html = $this->actingAs($this->admin)->get(route('admin.seo.robots'))->assertOk()->getContent();

        $this->assertSame(
            1,
            substr_count($html, 'admin-flash--error'),
            'Сводка ошибок должна выводиться один раз (лейаутом), без дубля во вьюхе'
        );
    }
}
