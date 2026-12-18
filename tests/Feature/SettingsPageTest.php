<?php

namespace Tests\Feature;

use App\Album;
use App\Car;
use App\Services\ProfileService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Страница настроек в rd-дизайне: секции профиля, гаража и видимости,
 * инлайн-ошибки, флеши, карточки машин и выбор фотоальбома без системного posts.
 */
class SettingsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
    }

    private function member(string $username, array $profile = []): User
    {
        $user = User::factory()->create(['username' => $username, 'email_verified_at' => now()]);
        app(ProfileService::class)->initialize($user);
        $user->profile()->update(array_merge([
            'public' => true,
            'avatar' => '/avatar.png',
        ], $profile));

        return $user;
    }

    private function makeCar(User $user, array $attributes): Car
    {
        $car = new Car($attributes);
        $car->user_id = $user->id;
        $car->save();

        return $car;
    }

    public function test_settings_page_renders_rd_layout_with_sections_and_anchor_nav(): void
    {
        $owner = $this->member('owner', ['first_name' => 'Михаил', 'last_name' => 'Орлов', 'city' => 'Казань']);
        $this->makeCar($owner, ['make' => 'Toyota', 'model' => 'Celica', 'year' => 1999]);

        $this->actingAs($owner)->get(route('user.settings', ['username' => 'owner']))
            ->assertOk()
            ->assertSee('rd-settings-page', false)
            ->assertSee('Настройки')
            ->assertSee('href="#profile"', false)
            ->assertSee('href="#garage"', false)
            ->assertSee('href="#visibility"', false)
            ->assertSee('id="profile"', false)
            ->assertSee('id="garage"', false)
            ->assertSee('id="visibility"', false)
            ->assertSee('Сохранить профиль')
            ->assertSee('Добавить автомобиль')
            ->assertSee('Напоминания о ТО')
            ->assertSee(route('user.maintenance.index', ['username' => 'owner']), false)
            ->assertSee(route('user.profile.update', ['username' => 'owner']), false)
            ->assertSee(route('user.garage.store', ['username' => 'owner']), false)
            ->assertSee(route('user.settings.update', ['username' => 'owner']), false)
            ->assertDontSee('layouts.profile', false);
    }

    public function test_profile_form_shows_old_input_and_inline_errors_after_validation_failure(): void
    {
        $owner = $this->member('owner', ['first_name' => 'Михаил', 'vk_url' => 'https://vk.com/old']);
        $settings = route('user.settings', ['username' => 'owner']);
        $update = route('user.profile.update', ['username' => 'owner']);

        $this->actingAs($owner)->from($settings)->patch($update, [
            'first_name' => 'Новое имя',
            'last_name' => 'Новая фамилия',
            'city' => 'Казань',
            'about' => 'О себе',
            'vk_url' => 'javascript:alert(1)',
        ])->assertRedirect($settings)->assertSessionHasErrors('vk_url');

        $this->get($settings)
            ->assertOk()
            ->assertSee('value="Новое имя"', false)
            ->assertSee('id="vk_url-error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('role="alert"', false);

        $this->assertSame('https://vk.com/old', $owner->profile()->first()->vk_url);
        $this->assertSame('Михаил', $owner->profile()->first()->first_name);
    }

    public function test_profile_form_shows_saved_flash_after_update(): void
    {
        $owner = $this->member('owner');
        $settings = route('user.settings', ['username' => 'owner']);

        $this->actingAs($owner)->patch(route('user.profile.update', ['username' => 'owner']), [
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
            'city' => 'Казань',
            'about' => 'О себе',
            'interests' => 'маршруты',
            'favorite_car' => 'BMW E46',
            'vk_url' => 'https://vk.com/m.orlov',
            'telegram_url' => 'https://t.me/morlov',
            'youtube_url' => 'https://youtube.com/@morlov',
        ])->assertRedirect($settings)->assertSessionHas('profileSaved', true);

        $this->followingRedirects()
            ->from($settings)
            ->patch(route('user.profile.update', ['username' => 'owner']), [
                'first_name' => 'Михаил',
                'last_name' => 'Орлов',
                'city' => 'Санкт-Петербург',
                'about' => 'О себе',
            ])
            ->assertOk()
            ->assertSee('Профиль сохранён')
            ->assertSee('data-settings-saved', false);

        $this->assertSame('Санкт-Петербург', $owner->profile()->first()->city);
    }

    public function test_visibility_switch_reflects_state_and_saves_with_flash(): void
    {
        $owner = $this->member('owner', ['public' => true]);
        $settings = route('user.settings', ['username' => 'owner']);

        $first = $this->actingAs($owner)->get($settings);
        $first->assertOk()
            ->assertSee('data-visibility-form', false)
            ->assertSee('data-visibility-input', false)
            ->assertSee('data-visibility-submit', false)
            ->assertSee('name="public" value="0"', false);
        $firstHtml = $first->getContent();
        $this->assertMatchesRegularExpression('/data-visibility-status[^>]*>\s*Публичный\s*</u', $firstHtml);
        $this->assertMatchesRegularExpression('/<input[^>]*data-visibility-input[^>]*>/', $firstHtml);
        preg_match('/<input[^>]*data-visibility-input[^>]*>/', $firstHtml, $firstInput);
        $this->assertStringContainsString('checked', $firstInput[0]);

        $this->patch(route('user.settings.update', ['username' => 'owner']), ['public' => false])
            ->assertRedirect($settings)
            ->assertSessionHas('visibilitySaved', true);

        // actingAs держит модель в памяти — перезагружаем её, как это делает реальный запрос.
        $closed = $this->actingAs($owner->fresh())->get($settings);
        $closed->assertOk()->assertSee('Настройки видимости сохранены');
        $closedHtml = $closed->getContent();
        $this->assertMatchesRegularExpression('/data-visibility-status[^>]*>\s*Закрытый\s*</u', $closedHtml);
        $this->assertMatchesRegularExpression('/<input[^>]*data-visibility-input[^>]*>/', $closedHtml);
        preg_match('/<input[^>]*data-visibility-input[^>]*>/', $closedHtml, $closedInput);
        $this->assertStringNotContainsString('checked', $closedInput[0]);

        $this->assertFalse((bool) $owner->profile()->first()->public);
    }

    public function test_garage_cards_show_specs_primary_badge_and_edit_form_without_posts_album(): void
    {
        $owner = $this->member('owner');
        $trip = Album::create(['name' => 'road-trip', 'path' => 'trip-path', 'user_id' => $owner->id]);
        Album::create(['name' => Album::POSTS_NAME, 'path' => 'posts-path', 'user_id' => $owner->id]);
        $primary = $this->makeCar($owner, [
            'make' => 'BMW', 'model' => 'E46', 'year' => 2001, 'body' => 'Седан',
            'engine_volume' => 2.5, 'power_hp' => 192, 'is_primary' => true, 'album_id' => $trip->id,
        ]);
        $second = $this->makeCar($owner, ['make' => 'Lada', 'model' => 'Vesta']);

        $response = $this->actingAs($owner)->get(route('user.settings', ['username' => 'owner']));
        $response->assertOk()
            ->assertSee('BMW E46')
            ->assertSee('(2001)')
            ->assertSee('Седан')
            ->assertSee('192')
            ->assertSee('Основной')
            ->assertSee('Lada Vesta')
            ->assertSee('Редактировать автомобиль')
            ->assertSee('data-car-card', false)
            ->assertSee('data-car-primary', false)
            ->assertSee('data-confirm-submit', false)
            ->assertSee(route('user.garage.update', ['username' => 'owner', 'car' => $primary->id]), false)
            ->assertSee(route('user.garage.update', ['username' => 'owner', 'car' => $second->id]), false)
            ->assertSee(route('user.garage.destroy', ['username' => 'owner', 'car' => $primary->id]), false)
            ->assertSee(route('user.albums.show', ['username' => 'owner', 'albumname' => 'road-trip']), false)
            ->assertSee('value="car-'.$primary->id.'"', false)
            ->assertSee('value="new-car"', false)
            ->assertSee('Без альбома');

        $html = $response->getContent();
        $this->assertStringNotContainsString('>'.Album::POSTS_NAME.'<', $html);
        $this->assertStringContainsString('>road-trip<', $html);
        $this->assertSame(1, substr_count($html, 'data-car-primary'));
    }

    public function test_garage_empty_state_opens_add_form_and_validation_errors_open_the_right_form(): void
    {
        $owner = $this->member('owner');
        $settings = route('user.settings', ['username' => 'owner']);

        $empty = $this->actingAs($owner)->get($settings);
        $empty->assertOk()
            ->assertSee('В гараже пока нет автомобилей')
            ->assertSee('data-garage-empty', false);
        $this->assertMatchesRegularExpression('/<details[^>]*data-car-add[^>]*\bopen\b/', $empty->getContent());

        $car = $this->makeCar($owner, ['make' => 'Lada', 'model' => 'Vesta']);

        $invalidCar = $this->followingRedirects()->from($settings)->patch(
            route('user.garage.update', ['username' => 'owner', 'car' => $car->id]),
            ['make' => 'Lada', 'model' => 'Vesta', 'power_hp' => 'много', 'car_form' => 'car-'.$car->id]
        );
        $invalidCar->assertOk()
            ->assertSee('id="car-'.$car->id.'-power_hp-error"', false)
            ->assertSee('role="alert"', false);
        $html = $invalidCar->getContent();
        $this->assertMatchesRegularExpression('/<details[^>]*class="rd-car-card__details"[^>]*\bopen\b/', $html);
        $this->assertDoesNotMatchRegularExpression('/<details[^>]*data-car-add[^>]*\bopen\b/', $html);

        $invalidNew = $this->followingRedirects()->from($settings)->post(
            route('user.garage.store', ['username' => 'owner']),
            ['make' => '', 'model' => 'Camry', 'car_form' => 'new-car']
        );
        $invalidNew->assertOk()
            ->assertSee('id="new-car-make-error"', false);
        $html = $invalidNew->getContent();
        $this->assertMatchesRegularExpression('/<details[^>]*data-car-add[^>]*\bopen\b/', $html);
        $this->assertDoesNotMatchRegularExpression('/<details[^>]*class="rd-car-card__details"[^>]*\bopen\b/', $html);
    }
}
