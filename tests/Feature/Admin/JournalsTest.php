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

class JournalsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-21 10:00:00');
        (new \SeoTableSeeder())->run();

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
        ]);
        DB::table('profiles')->insert([
            'user_id' => $this->admin->id,
            'avatar' => '/images/admin/avatar-orlov.jpg',
            'public' => true,
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_journals_index_renders_real_cars_with_owner_mileage_entries_and_tabs(): void
    {
        $car = Car::forceCreate([
            'user_id' => $this->admin->id,
            'make' => 'BMW',
            'model' => '330i E46',
            'year' => 2003,
            'engine_volume' => 3.0,
            'odometer_km' => 218400,
        ]);

        Post::factory()->for($this->admin)->create([
            'name' => 'Замена масла',
            'title' => 'Замена масла',
            'car_id' => $car->id,
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-20 14:00:00'),
        ]);
        Post::factory()->for($this->admin)->create([
            'name' => 'Старая запись',
            'title' => 'Старая запись',
            'car_id' => $car->id,
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-10 12:00:00'),
        ]);

        Car::forceCreate([
            'user_id' => $this->admin->id,
            'make' => 'Skoda',
            'model' => 'Octavia',
            'year' => 2021,
            'engine_volume' => 1.4,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.journals'));

        $response->assertOk()
            ->assertSee('Бортжурналы')
            ->assertSee('Поиск по авто или владельцу')
            ->assertSee('Автомобиль')
            ->assertSee('Владелец')
            ->assertSee('Пробег')
            ->assertSee('Записей')
            ->assertSee('Последняя запись')
            ->assertSee('Статус')
            ->assertSee('BMW 330i E46')
            ->assertSee('2003 · 3.0 л')
            ->assertSee('Михаил Орлов')
            ->assertSee('218 400 км')
            ->assertSee('Замена масла')
            ->assertSee('20 дек 2026')
            ->assertSee('Активен')
            ->assertSee('Skoda Octavia')
            ->assertSee('2021 · 1.4 л')
            ->assertSee('Без записей')
            ->assertSee('images/admin/journal-placeholder.svg', false)
            ->assertDontSee('Audi A4 Avant')
            ->assertDontSee('1–8 из 86')
            ->assertSee('1–2 из 2');

        $response->assertViewHas('journals', function ($journals): bool {
            $byName = collect($journals->items())->keyBy('name');

            return count($journals->items()) === 2
                && $byName['BMW 330i E46']['entries'] === 2
                && $byName['BMW 330i E46']['last_title'] === 'Замена масла'
                && $byName['BMW 330i E46']['last_date'] === '20 дек 2026'
                && $byName['Skoda Octavia']['entries'] === 0
                && $byName['Skoda Octavia']['mileage'] === '—'
                && $byName['Skoda Octavia']['status'] === 'Без записей';
        });

        $response->assertViewHas('tabs', function (array $tabs): bool {
            $byLabel = collect($tabs)->keyBy('label');

            return $byLabel['Все']['count'] === 2
                && $byLabel['Все']['active'] === true
                && $byLabel['Активные']['count'] === 2
                && $byLabel['На проверке']['count'] === 0
                && $byLabel['Скрытые']['count'] === 0
                && $byLabel['В архиве']['count'] === 0
                && $byLabel['Скрытые']['href'] === route('admin.journals', ['status' => 'hidden'])
                && empty($byLabel['Скрытые']['disabled']);
        });
    }

    public function test_journals_search_filters_and_sorting(): void
    {
        $car = Car::forceCreate([
            'user_id' => $this->admin->id,
            'make' => 'BMW',
            'model' => '330i E46',
            'year' => 2003,
            'engine_volume' => 3.0,
            'odometer_km' => 218400,
        ]);
        Post::factory()->for($this->admin)->create([
            'name' => 'Замена масла',
            'title' => 'Замена масла',
            'car_id' => $car->id,
            'is_published' => true,
            'date_published' => Carbon::parse('2026-12-20 14:00:00'),
        ]);

        Car::forceCreate([
            'user_id' => $this->admin->id,
            'make' => 'Skoda',
            'model' => 'Octavia',
            'year' => 2021,
            'engine_volume' => 1.4,
            'odometer_km' => 68000,
        ]);

        $this->actingAs($this->admin)->get(route('admin.journals', ['q' => 'BMW']))
            ->assertOk()
            ->assertSee('BMW 330i E46')
            ->assertDontSee('Skoda Octavia');

        $this->get(route('admin.journals', ['q' => 'Орлов']))
            ->assertOk()
            ->assertSee('BMW 330i E46')
            ->assertSee('Skoda Octavia');

        $this->get(route('admin.journals', ['make' => 'Skoda']))
            ->assertOk()
            ->assertSee('Skoda Octavia')
            ->assertDontSee('BMW 330i E46');

        $this->get(route('admin.journals', ['model' => 'Octavia']))
            ->assertOk()
            ->assertSee('Skoda Octavia')
            ->assertDontSee('BMW 330i E46');

        $this->get(route('admin.journals', ['year' => 2003]))
            ->assertOk()
            ->assertSee('BMW 330i E46')
            ->assertDontSee('Skoda Octavia');

        $this->get(route('admin.journals', ['sort' => 'entries_desc']))
            ->assertOk()
            ->assertSeeInOrder(['BMW 330i E46', 'Skoda Octavia']);

        $this->get(route('admin.journals', ['sort' => 'entries_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Skoda Octavia', 'BMW 330i E46']);

        $this->get(route('admin.journals', ['sort' => 'mileage_desc']))
            ->assertOk()
            ->assertSeeInOrder(['BMW 330i E46', 'Skoda Octavia']);

        $this->get(route('admin.journals', ['sort' => 'last_desc']))
            ->assertOk()
            ->assertSeeInOrder(['BMW 330i E46', 'Skoda Octavia']);

        $response = $this->get(route('admin.journals', ['q' => 'BMW', 'sort' => 'entries_desc']));
        $response->assertOk()
            ->assertViewHas('pageUrlPattern', fn (string $pattern): bool => str_contains($pattern, 'q=BMW')
                && str_contains($pattern, 'sort=entries_desc')
                && str_contains($pattern, 'page={page}'));
    }

    public function test_journals_index_paginates_and_shows_empty_state(): void
    {
        $this->actingAs($this->admin)->get(route('admin.journals'))
            ->assertOk()
            ->assertSee('Бортжурналов пока нет');

        for ($i = 1; $i <= 9; $i++) {
            Car::forceCreate([
                'user_id' => $this->admin->id,
                'make' => 'Car' . $i,
                'model' => 'Model',
                'year' => 2020,
            ]);
        }

        $this->actingAs($this->admin)->get(route('admin.journals'))
            ->assertOk()
            ->assertSee('1–8 из 9')
            ->assertSee(route('admin.journals') . '?page=2', false)
            ->assertSee('aria-label="Выбрать бортжурнал Car9 Model"', false)
            ->assertDontSee('aria-label="Выбрать бортжурнал Car1 Model"', false);

        $this->actingAs($this->admin)->get(route('admin.journals', ['page' => 2]))
            ->assertOk()
            ->assertSee('9–9 из 9')
            ->assertSee('aria-label="Выбрать бортжурнал Car1 Model"', false);
    }
}
