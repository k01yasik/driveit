<?php

namespace Tests\Feature;

use App\Album;
use App\Car;
use App\Category;
use App\Draft;
use App\Friend;
use App\MaintenanceReminder;
use App\Post;
use App\Services\Interfaces\FriendServiceInterface;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Страница профиля в новом дизайне (.rd): шапка со статистикой, лента записей,
 * владельческие карточки, блоки сайдбара и кнопка дружбы для чужого профиля.
 */
class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
    }

    private function member(string $username, array $profile = [], bool $verified = true): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'email_verified_at' => $verified ? now() : null,
        ]);
        $user->profile()->create(array_merge([
            'avatar' => '/avatar.png',
            'public' => true,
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

    private function makePost(User $user, string $slug, array $attributes = []): Post
    {
        return Post::factory()->create(array_merge([
            'slug' => $slug,
            'name' => 'Запись '.$slug,
            'user_id' => $user->id,
            'is_published' => true,
            'date_published' => now()->subDay(),
            'views' => 10,
        ], $attributes));
    }

    public function test_own_profile_shows_redesigned_dashboard_with_real_data(): void
    {
        $owner = $this->member('orlov', [
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
            'city' => 'Санкт-Петербург',
            'about' => 'Люблю автопутешествия и красивые маршруты.',
            'interests' => 'автопутешествия, маршруты',
            'favorite_car' => 'BMW E46',
            'vk_url' => 'https://vk.com/m.orlov',
            'telegram_url' => 'https://t.me/driveit_orlov',
            'youtube_url' => 'https://youtube.com/@orlov_drive',
        ]);
        $this->makePost($owner, 'first', ['views' => 100, 'date_published' => now()->subDays(2)]);
        $this->makePost($owner, 'second', ['views' => 200, 'date_published' => now()->subDay()]);
        $draft = new Draft(['slug' => 'draft-1', 'name' => 'Черновик о зиме']);
        $draft->user_id = $owner->id;
        $draft->save();
        $this->makePost($owner, 'scheduled', [
            'is_published' => true,
            'date_published' => now()->addDays(3)->setTime(10, 0),
            'views' => 0,
        ]);
        $car = $this->makeCar($owner, [
            'make' => 'BMW',
            'model' => 'E46',
            'year' => 2003,
            'body' => 'Седан',
            'engine_volume' => 2.5,
            'power_hp' => 192,
            'is_primary' => true,
        ]);
        $album = Album::create([
            'name' => 'Карелия',
            'path' => 'karelia',
            'cover' => '/storage/covers/karelia.jpg',
            'user_id' => $owner->id,
        ]);
        $car->maintenanceReminders()->create([
            'title' => 'Замена масла',
            'due_odometer_km' => 180000,
        ]);
        $friend = $this->member('friend');
        $friends = app(FriendServiceInterface::class);
        $this->assertTrue($friends->sendFriendRequest($friend->id, $owner->id));
        $this->assertTrue($friends->acceptFriendRequest($friend->id, $owner->id));

        $this->actingAs($owner)->get(route('user.profile', $owner->username))
            ->assertOk()
            ->assertSeeText('Михаил Орлов')
            ->assertSeeText('Санкт-Петербург')
            ->assertSeeText('Редактировать профиль')
            ->assertSeeText('Мои публикации')
            ->assertSeeText('Новый пост')
            ->assertSeeText('Продолжить черновик')
            ->assertSeeText('Мои посты')
            ->assertSeeText('Заполненность профиля')
            ->assertSeeText('Подтверждена электронная почта')
            ->assertSeeText('О пользователе')
            ->assertSeeText('Любимый автомобиль')
            ->assertSeeText('BMW E46')
            ->assertSeeText('Автомобили')
            ->assertSeeText('Седан, 2.5 л, 192 л.с.')
            ->assertSeeText('Основной')
            ->assertSeeText('Ближайшее ТО')
            ->assertSeeText('Замена масла')
            ->assertSeeText('К 180 000 км')
            ->assertSeeText('Фотоальбомы')
            ->assertSeeText('Карелия')
            ->assertSeeText('Контакты')
            ->assertSeeText('vk.com/m.orlov')
            ->assertSeeText('t.me/driveit_orlov')
            ->assertSeeText('youtube.com/@orlov_drive')
            ->assertSeeText('Разделы профиля')
            ->assertSeeText('Запланировано на')
            ->assertSee(route('user.posts.create', ['username' => 'orlov']), false)
            ->assertSee(route('draft.show', ['username' => 'orlov', 'draft' => $draft->id]), false)
            ->assertSee(route('user.posts.index', ['username' => 'orlov']), false)
            ->assertSee(route('user.friends', ['username' => 'orlov']), false)
            ->assertSee(route('user.requests', ['username' => 'orlov']), false)
            ->assertSee(route('user.messages', ['username' => 'orlov']), false)
            ->assertSee(route('user.albums.show', ['username' => 'orlov', 'albumname' => $album->name]), false)
            ->assertSee(route('user.albums.index', ['username' => 'orlov']), false)
            ->assertSee(route('user.maintenance.index', ['username' => 'orlov']), false)
            ->assertSee(route('user.settings', ['username' => 'orlov']), false)
            ->assertDontSee('data-friend-action="add"', false)
            ->assertViewHas('profile', function (array $profile): bool {
                return $profile['stats']['posts']['value'] === 2
                    && $profile['stats']['friends']['value'] === 1
                    && $profile['stats']['views']['value'] === 300
                    && $profile['stats']['views']['display'] === '300'
                    && $profile['relationship'] === 'self'
                    && $profile['owner']['draft']['id'] !== null
                    && $profile['owner']['scheduled_at'] !== null
                    && str_contains($profile['owner']['scheduled_at'], '10:00');
            })
            ->assertDontSee('Добавить в друзья');
    }

    public function test_own_profile_formats_large_view_counts_and_hides_empty_blocks(): void
    {
        $owner = $this->member('modest');
        $this->makePost($owner, 'one', ['views' => 12400]);
        $this->makePost($owner, 'two', ['views' => 12400]);

        $this->actingAs($owner)->get(route('user.profile', $owner->username))
            ->assertOk()
            ->assertSeeText('24,8 тыс.')
            ->assertDontSeeText('Продолжить черновик')
            ->assertDontSeeText('Запланировано на')
            ->assertDontSeeText('Автомобили')
            ->assertDontSeeText('Фотоальбомы')
            ->assertDontSeeText('Контакты')
            ->assertDontSeeText('Ближайшее ТО')
            ->assertDontSeeText('Маршруты автора')
            // 24 800 просмотров дают только достижение «Активный»
            ->assertSeeText('Активный')
            ->assertDontSeeText('Путешественник')
            ->assertDontSeeText('Автомастер');
    }

    public function test_profile_completeness_counts_verified_email_about_car_and_contacts(): void
    {
        $owner = $this->member('filler', ['about' => null]);

        $this->actingAs($owner)->get(route('user.profile', $owner->username))
            ->assertOk()
            ->assertSeeText('25%')
            ->assertViewHas('profile', fn (array $profile) => array_column($profile['completeness']['items'], 'done') === [true, false, false, false]);

        $owner->profile->update([
            'about' => 'Пишу о машине',
            'vk_url' => 'https://vk.com/filler',
        ]);
        $this->makeCar($owner, ['make' => 'Lada', 'model' => 'Vesta']);

        $this->actingAs($owner)->get(route('user.profile', $owner->username))
            ->assertOk()
            ->assertSeeText('100%')
            ->assertSeeText('Отлично!');

        // неподтверждённый пользователь не проходит middleware verified, поэтому проверяем расчёт напрямую
        $newcomer = $this->member('newcomer', [], false);
        $completeness = app(\App\Services\ProfilePageService::class)->build($newcomer, $newcomer->id)['completeness'];
        $this->assertSame(0, $completeness['percent']);
        $this->assertSame([false, false, false, false], array_column($completeness['items'], 'done'));
    }

    public function test_achievements_are_awarded_by_rules_and_hidden_without_any(): void
    {
        $routes = Category::factory()->create(['name' => 'routes', 'displayname' => 'Маршруты', 'parent_id' => null, 'has_child' => false]);
        $repairs = Category::factory()->create(['name' => 'auto-repairs', 'displayname' => 'Ремонт автомобиля', 'parent_id' => null, 'has_child' => false]);
        $traveler = $this->member('traveler');
        for ($i = 0; $i < 5; $i++) {
            $this->makePost($traveler, 'route-'.$i, ['views' => 0])->categories()->attach($routes);
        }
        $this->actingAs($traveler)->get(route('user.profile', $traveler->username))
            ->assertOk()
            ->assertSeeText('Достижения')
            ->assertSeeText('Путешественник')
            ->assertDontSeeText('Автомастер')
            ->assertDontSeeText('Активный');

        $master = $this->member('master');
        for ($i = 0; $i < 20; $i++) {
            $this->makePost($master, 'repair-'.$i, ['views' => 50])->categories()->attach($repairs);
        }
        $this->actingAs($master)->get(route('user.profile', $master->username))
            ->assertOk()
            ->assertSeeText('Автомастер')
            ->assertSeeText('Автор')
            ->assertSeeText('Активный')
            ->assertDontSeeText('Путешественник');

        $beginner = $this->member('beginner');
        $this->actingAs($beginner)->get(route('user.profile', $beginner->username))
            ->assertOk()
            ->assertDontSeeText('Достижения');
    }

    public function test_profile_shows_author_routes_from_published_route_posts(): void
    {
        $routes = Category::factory()->create(['name' => 'routes', 'displayname' => 'Маршруты', 'parent_id' => null, 'has_child' => false]);
        $owner = $this->member('rider');
        $this->makePost($owner, 'karelia', [
            'name' => 'Выходные на Карельском перешейке',
            'image_path' => '/storage/posts/karelia.jpg',
            'date_published' => now()->subDays(2),
        ])->categories()->attach($routes);

        $this->actingAs($owner)->get(route('user.profile', $owner->username))
            ->assertOk()
            ->assertSeeText('Маршруты автора')
            ->assertSeeText('Выходные на Карельском перешейке')
            ->assertSee(route('category.show', ['category' => 'routes']), false);
    }

    public function test_other_profile_shows_friend_action_states_and_hides_owner_blocks(): void
    {
        $owner = $this->member('orlov', ['first_name' => 'Михаил', 'last_name' => 'Орлов']);
        $viewer = $this->member('anna');
        $this->makePost($owner, 'bmw');

        $profileUrl = route('user.profile', $owner->username);
        $this->actingAs($viewer)->get($profileUrl)
            ->assertOk()
            ->assertSeeText('Добавить в друзья')
            ->assertSee('data-friend-action="add"', false)
            ->assertSee('data-friend="'.$owner->id.'"', false)
            ->assertSee('data-friend-url="'.route('users.store').'"', false)
            ->assertDontSeeText('Редактировать профиль')
            ->assertDontSeeText('Новый пост')
            ->assertDontSeeText('Заполненность профиля')
            ->assertDontSeeText('Разделы профиля')
            ->assertViewHas('profile', fn (array $profile) => $profile['relationship'] === 'none' && !$profile['isOwner']);

        $this->actingAs($viewer)->postJson(route('users.store'), ['friend_id' => $owner->id])->assertOk();
        $this->actingAs($viewer)->get($profileUrl)
            ->assertOk()
            ->assertSeeText('Заявка отправлена')
            ->assertDontSee('data-friend-action="add"', false)
            ->assertViewHas('profile', fn (array $profile) => $profile['relationship'] === 'outgoing');

        $this->actingAs($owner)->get(route('user.profile', $viewer->username))
            ->assertOk()
            ->assertSeeText('Принять заявку')
            ->assertSee(route('user.requests.confirmation'), false)
            ->assertViewHas('profile', fn (array $profile) => $profile['relationship'] === 'incoming');

        $this->actingAs($owner)
            ->post(route('user.requests.confirmation'), [
                'id' => $viewer->id,
                'redirect_to' => 'profile',
                'profile_username' => $owner->username,
            ])
            ->assertRedirect($profileUrl);

        $this->actingAs($viewer)->get($profileUrl)
            ->assertOk()
            ->assertSeeText('В друзьях')
            ->assertSeeText('Написать сообщение')
            ->assertSee(route('user.friend.messages', ['username' => $viewer->username, 'friend' => $owner->username]), false)
            ->assertDontSeeText('Добавить в друзья')
            ->assertViewHas('profile', fn (array $profile) => $profile['relationship'] === 'friends' && $profile['stats']['friends']['value'] === 1);
    }

    public function test_private_profile_is_visible_to_owner_and_confirmed_friends_only(): void
    {
        $owner = $this->member('private', ['first_name' => 'Скрытный']);
        $stranger = $this->member('stranger');
        $friend = $this->member('friend');

        $this->actingAs($stranger)->get(route('user.profile', $owner->username))->assertOk();
        $this->actingAs($owner)->get(route('user.profile', $owner->username))->assertOk()->assertSeeText('Скрытный');

        $owner->profile->update(['public' => false]);

        $this->actingAs($stranger)->get(route('user.profile', $owner->username))->assertForbidden();
        $this->actingAs($stranger)->postJson(route('users.store'), ['friend_id' => $owner->id])->assertNotFound();
        $this->actingAs($owner)->get(route('user.profile', $owner->username))->assertOk();

        Friend::create(['user_id' => $owner->id, 'friend_id' => $friend->id, 'owner' => false, 'confirmed' => true]);
        Friend::create(['user_id' => $friend->id, 'friend_id' => $owner->id, 'owner' => true, 'confirmed' => true]);
        $this->actingAs($friend)->get(route('user.profile', $owner->username))
            ->assertOk()
            ->assertSeeText('Скрытный')
            ->assertSeeText('В друзьях');
    }

    public function test_profile_feed_sorts_posts_and_hides_unpublished_foreign_posts(): void
    {
        $owner = $this->member('author');
        $other = $this->member('other');
        $a = $this->makePost($owner, 'a', ['views' => 10, 'date_published' => now()->subDays(1)]);
        $b = $this->makePost($owner, 'b', ['views' => 500, 'date_published' => now()->subDays(5)]);
        $c = $this->makePost($owner, 'c', ['views' => 100, 'date_published' => now()->subDays(3)]);
        $draft = $this->makePost($owner, 'draft', ['is_published' => false]);
        $scheduled = $this->makePost($owner, 'scheduled', ['is_published' => true, 'date_published' => now()->addDays(2)]);
        $archived = $this->makePost($owner, 'archived', ['archived_at' => now()]);
        $foreign = $this->makePost($other, 'foreign');
        $voters = [$this->member('voter-1'), $this->member('voter-2')];
        foreach ($voters as $voter) {
            DB::table('ratings')->insert(['user_id' => $voter->id, 'post_id' => $b->id, 'rating' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('ratings')->insert(['user_id' => $voters[0]->id, 'post_id' => $c->id, 'rating' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $slugs = fn ($response) => $response->viewData('posts')->getCollection()->pluck('slug')->all();
        $url = route('user.profile', $owner->username);

        $newest = $this->actingAs($owner)->get($url)->assertOk();
        $this->assertSame(['a', 'c', 'b'], $slugs($newest));
        $this->assertNotContains($draft->slug, $slugs($newest));
        $this->assertNotContains($scheduled->slug, $slugs($newest));
        $this->assertNotContains($archived->slug, $slugs($newest));
        $this->assertNotContains($foreign->slug, $slugs($newest));

        $this->assertSame(['b', 'c', 'a'], $slugs($this->get($url.'?sort=views')));
        $this->assertSame(['b', 'c', 'a'], $slugs($this->get($url.'?sort=likes')));
        $this->assertSame(['a', 'c', 'b'], $slugs($this->get($url.'?sort=unknown')));
        $this->get($url.'?sort=views')->assertSeeText('По просмотрам');
    }

    public function test_owner_can_update_new_profile_fields_and_invalid_links_are_rejected(): void
    {
        $owner = $this->member('orlov');
        $url = route('user.profile.update', ['username' => 'orlov']);

        $this->actingAs($owner)->patch($url, [
            'first_name' => 'Михаил',
            'last_name' => 'Орлов',
            'city' => 'Санкт-Петербург',
            'about' => 'О себе',
            'interests' => 'автопутешествия, маршруты',
            'favorite_car' => 'BMW E46',
            'vk_url' => 'https://vk.com/m.orlov',
            'telegram_url' => 'https://t.me/driveit_orlov',
            'youtube_url' => 'https://youtube.com/@orlov_drive',
        ])->assertRedirect(route('user.settings', 'orlov'));

        $owner->refresh();
        $this->assertSame('автопутешествия, маршруты', $owner->profile->interests);
        $this->assertSame('BMW E46', $owner->profile->favorite_car);
        $this->assertSame('https://vk.com/m.orlov', $owner->profile->vk_url);
        $this->assertSame('https://t.me/driveit_orlov', $owner->profile->telegram_url);
        $this->assertSame('https://youtube.com/@orlov_drive', $owner->profile->youtube_url);

        $this->actingAs($owner)->patch($url, [
            'interests' => 'x',
            'vk_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('vk_url');
        $this->assertSame('https://vk.com/m.orlov', $owner->profile()->first()->vk_url);

        $stranger = $this->member('stranger');
        $this->actingAs($stranger)->patch($url, ['city' => 'Москва'])->assertForbidden();
    }

    public function test_car_details_and_primary_flag_can_be_saved(): void
    {
        $owner = $this->member('owner');
        $first = $this->makeCar($owner, ['make' => 'BMW', 'model' => 'E46', 'is_primary' => true]);
        $second = $this->makeCar($owner, ['make' => 'Lada', 'model' => 'Vesta']);

        $this->actingAs($owner)->patch(route('user.garage.update', ['username' => 'owner', 'car' => $first->id]), [
            'make' => 'BMW',
            'model' => 'E46',
            'body' => 'Седан',
            'engine_volume' => '2.5',
            'power_hp' => '192',
            'is_primary' => '1',
        ])->assertRedirect(route('user.settings', 'owner'));
        $first->refresh();
        $this->assertSame('Седан', $first->body);
        $this->assertEquals(2.5, $first->engine_volume);
        $this->assertSame(192, $first->power_hp);
        $this->assertTrue($first->is_primary);

        $this->actingAs($owner)->patch(route('user.garage.update', ['username' => 'owner', 'car' => $second->id]), [
            'make' => 'Lada',
            'model' => 'Vesta',
            'is_primary' => '1',
        ])->assertRedirect(route('user.settings', 'owner'));
        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);

        $this->actingAs($owner)->patch(route('user.garage.update', ['username' => 'owner', 'car' => $first->id]), [
            'make' => 'BMW',
            'model' => 'E46',
            'power_hp' => 'много',
        ])->assertSessionHasErrors('power_hp');

        $this->actingAs($owner)->post(route('user.garage.store', 'owner'), [
            'make' => 'Toyota',
            'model' => 'Camry',
            'body' => 'Седан',
            'engine_volume' => '3.5',
            'power_hp' => '249',
            'is_primary' => '1',
        ])->assertRedirect(route('user.settings', 'owner'));
        $this->assertDatabaseHas('cars', ['make' => 'Toyota', 'model' => 'Camry', 'power_hp' => 249, 'is_primary' => true]);
        $this->assertFalse($second->fresh()->is_primary);
    }

    public function test_owner_can_upload_a_cover_image(): void
    {
        Storage::fake('public');
        $owner = $this->member('orlov');
        $stranger = $this->member('stranger');

        $this->actingAs($stranger)->post(route('user.cover.upload', 'orlov'), [
            'cover_upload' => UploadedFile::fake()->image('cover.jpg', 1200, 300),
        ])->assertForbidden();
        $this->assertNull($owner->profile->fresh()->cover);

        $response = $this->actingAs($owner)->post(route('user.cover.upload', 'orlov'), [
            'cover_upload' => UploadedFile::fake()->image('cover.jpg', 1200, 300),
        ]);
        $response->assertRedirect(route('user.profile', 'orlov'));

        $cover = $owner->profile->fresh()->cover;
        $this->assertNotEmpty($cover);
        $this->assertStringContainsString('/storage/covers/'.$owner->id, $cover);
        $this->assertCount(1, Storage::disk('public')->allFiles('covers/'.$owner->id));

        $this->actingAs($owner)->post(route('user.cover.upload', 'orlov'), [
            'cover_upload' => UploadedFile::fake()->create('bad.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('cover_upload');
    }
}
