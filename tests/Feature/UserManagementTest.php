<?php

namespace Tests\Feature;

use App\Album;
use App\Image;
use App\Services\UserService;
use App\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_ban_and_unban_are_idempotent_and_refresh_access_and_user_lists(): void
    {
        (new \SeoTableSeeder())->run();
        $admin = $this->user('admin');
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $driver = $this->user('driver');
        $service = app(UserService::class);

        $this->assertSame([], $service->getBannedUsers());
        $this->assertContains($driver->id, array_column($service->getAllUnbannedUsers(), 'id'));
        $this->actingAs($driver)->postJson(route('admin.user.ban'), ['id' => $admin->id])->assertForbidden();
        $this->actingAs($admin)->postJson(route('admin.user.ban'), ['id' => $admin->id])->assertUnprocessable();
        $this->postJson(route('admin.user.ban'), ['id' => 999999])->assertUnprocessable();
        $this->postJson(route('admin.user.ban'), ['id' => $driver->id])->assertOk()->assertJsonPath('status', 'ok');
        $this->postJson(route('admin.user.ban'), ['id' => (string) $driver->id])->assertOk();
        $this->assertDatabaseCount('rips', 1);
        $this->assertSame([$driver->id], array_column($service->getBannedUsers(), 'id'));
        $this->assertNotContains($driver->id, array_column($service->getAllUnbannedUsers(), 'id'));
        $this->assertSame([], $service->getAllPublicUsers($admin->id));
        $this->postJson(route('users.store'), ['friend_id' => $driver->id])->assertNotFound();
        $this->actingAs($driver)->getJson('/api/user')->assertForbidden();
        $this->get(route('user.settings', $driver->username))->assertForbidden();

        $unban = route('admin.user.unban', ['id' => $driver->id]);
        $this->actingAs($admin)->deleteJson($unban)->assertOk()->assertContent('ok');
        $this->deleteJson($unban)->assertOk();
        $this->assertSame([], $service->getBannedUsers());
        $this->assertContains($driver->id, array_column($service->getAllUnbannedUsers(), 'id'));
        $this->actingAs($driver)->get(route('user.settings', $driver->username))->assertOk();
    }

    public function test_api_user_returns_the_authenticated_user_and_rejects_guests(): void
    {
        $user = $this->user('driver');
        $this->getJson('/api/user')->assertUnauthorized();
        $this->actingAs($user, 'sanctum')->getJson('/api/user')->assertOk()
            ->assertJsonPath('id', $user->id)->assertJsonPath('username', $user->username)
            ->assertJsonMissingPath('password');
    }

    public function test_favorites_respect_album_visibility_and_only_remove_the_callers_record(): void
    {
        $owner = $this->user('owner');
        $driver = $this->user('driver');
        $photo = $this->image($owner);
        $add = route('user.favorite.add');
        $remove = route('user.favorite.remove');
        $payload = ['id' => $photo->id];

        $this->actingAs($owner)->postJson($add, $payload)->assertCreated()->assertJsonPath('count', 1);
        $this->actingAs($driver)->postJson($add, $payload)->assertCreated()->assertJsonPath('count', 2);
        $this->postJson($add, $payload)->assertConflict();
        $this->assertDatabaseCount('favorites', 2);

        DB::table('profiles')->where('user_id', $owner->id)->update(['public' => false]);
        $this->postJson($remove, $payload)->assertOk()->assertJsonPath('count', 1);
        $this->postJson($remove, $payload)->assertNotFound();
        $this->postJson($add, $payload)->assertNotFound();
        $this->assertDatabaseHas('favorites', ['user_id' => $owner->id, 'image_id' => $photo->id]);
    }

    public function test_migration_preserves_one_legacy_favorite_and_prevents_duplicates(): void
    {
        $owner = $this->user('owner');
        $photo = $this->image($owner);
        $migration = require database_path('migrations/2026_11_29_000001_enforce_unique_image_favorites.php');
        $migration->down();
        $favorite = ['image_id' => $photo->id, 'user_id' => $owner->id];
        $original = DB::table('favorites')->insertGetId($favorite);
        DB::table('favorites')->insert($favorite);
        $migration->up();

        $this->assertDatabaseCount('favorites', 1);
        $this->assertDatabaseHas('favorites', $favorite + ['id' => $original]);
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('favorites')->insert($favorite);
    }

    private function user(string $username): User
    {
        $user = User::factory()->create(['username' => $username, 'email_verified_at' => now()]);
        DB::table('profiles')->insert(['user_id' => $user->id, 'avatar' => '/avatar.png', 'public' => true]);

        return $user;
    }

    private function image(User $owner): Image
    {
        $album = Album::create(['name' => 'Photos', 'path' => 'photos', 'user_id' => $owner->id]);

        return $album->images()->create(['url' => '/photo.jpg', 'path' => 'photos/photo.jpg', 'name' => 'Photo']);
    }
}
