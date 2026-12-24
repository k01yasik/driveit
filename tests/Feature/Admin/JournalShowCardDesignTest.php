<?php

namespace Tests\Feature\Admin;

use App\Car;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Карточка просмотра бортжурнала: классы .admin-card__head/__title/__sub
 * не имели стилей вовсе — шапка и содержимое лежали вплотную к рамке карточки,
 * соседняя карточка в сетке съезжала на 16 px, вторая колонка формы — на 18 px,
 * дата записи печаталась ISO-строкой, а пагинация показывала «1–1 из 1».
 */
class JournalShowCardDesignTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-22 12:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = $this->makeUser('m.orlov', 'Михаил', 'Орлов');
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->owner = $this->makeUser('a.vetrova', 'Алина', 'Ветрова');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $username, string $first, string $last): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'email' => $username . '@example.com',
            'email_verified_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $user->id,
            'avatar' => '/avatar.png',
            'public' => true,
            'first_name' => $first,
            'last_name' => $last,
        ]);

        return $user;
    }

    private function makeCar(): Car
    {
        return Car::create([
            'user_id' => $this->owner->id,
            'make' => 'BMW',
            'model' => 'E46',
            'year' => 2003,
            'journal_status' => Car::JOURNAL_ACTIVE,
        ]);
    }

    public function test_journal_show_card_is_wrapped_in_styled_parts(): void
    {
        $car = $this->makeCar();
        Post::factory()->for($this->owner)->create([
            'name' => 'Замена масла',
            'title' => 'Замена масла',
            'car_id' => $car->id,
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-21 09:30:00'),
        ]);

        $car = $car->fresh();

        $html = $this->actingAs($this->admin)
            ->get(route('admin.journals.show', ['car' => $car->id]))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<section[^>]*class="admin-card"[^>]*>\s*<div class="admin-card__head"/',
            $html,
            'У карточки бортжурнала должна быть шапка .admin-card__head'
        );
        $this->assertStringContainsString('admin-card__body', $html, 'Содержимое карточки должно лежать в .admin-card__body (отступы)');
        $this->assertStringContainsString('admin-card__foot', $html, 'Кнопки смены статуса должны быть в .admin-card__foot');
    }

    public function test_journal_entries_show_human_date_and_no_pointless_pagination(): void
    {
        $car = $this->makeCar();
        Post::factory()->for($this->owner)->create([
            'name' => 'Замена масла',
            'title' => 'Замена масла',
            'car_id' => $car->id,
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-21 09:30:00'),
        ]);

        $html = $this->actingAs($this->admin)
            ->get(route('admin.journals.show', ['car' => $car->id]))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('2026-12-21 09:30:00', $html, 'Дата записи печатается сырой ISO-строкой');
        $this->assertStringContainsString('21.12.2026', $html);
        $this->assertStringNotContainsString('1–1 из 1', $html, 'Пагинация из одной страницы — лишняя');
    }

    public function test_actions_are_rows_with_equal_buttons(): void
    {
        $car = $this->makeCar();

        $html = $this->actingAs($this->admin)
            ->get(route('admin.journals.show', ['car' => $car->id]))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<div class="admin-card__foot[^"]*">/', $html);
        $this->assertStringContainsString('admin-card__actions', $html);
    }
}
