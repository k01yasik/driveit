<?php

namespace Tests\Feature;

use App\Album;
use App\Services\ProfileService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlbumServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_album_names_are_unique_for_each_owner_and_route_safe(): void
    {
        (new \SeoTableSeeder())->run();
        $owner = $this->user();
        $other = $this->user();
        $create = route('user.albums.create', $owner->username);
        $store = route('user.albums.store', $owner->username);
        $index = route('user.albums.index', $owner->username);

        $this->actingAs($owner)->post($store, ['name' => 'ремонт'])->assertRedirect($index);
        $this->from($create)->post($store, ['name' => 'ремонт'])
            ->assertRedirect($create)->assertSessionHasErrors('name');
        $this->get($create)->assertOk()->assertSee(__('An album with this name already exists.'));
        foreach (['create', 'posts', 'POSTS', str_repeat('a', 192), 'with spaces'] as $name) {
            $this->postJson($store, ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');
        }
        $this->actingAs($other)->postJson($store, ['name' => 'another'])->assertForbidden();
        $this->post(route('user.albums.store', $other->username), ['name' => 'ремонт'])->assertRedirect();
        $this->assertDatabaseCount('albums', 2);
    }

    public function test_renaming_an_album_keeps_its_photos_and_updates_only_the_addressed_record(): void
    {
        (new \SeoTableSeeder())->run();
        $disk = Storage::fake('public');
        $owner = $this->user();
        $other = $this->user();
        $album = $owner->albums()->create(['name' => 'photos', 'path' => 'original-path']);
        $duplicate = $owner->albums()->create(['name' => 'photos', 'path' => 'legacy-path']);
        $other->albums()->create(['name' => 'photos', 'path' => 'other-path']);
        $owner->albums()->create(['name' => 'occupied', 'path' => 'occupied-path']);
        $path = "albums/{$album->path}/photo.jpg";
        $disk->put($path, 'photo');
        $image = $album->images()->create(['name' => 'photo.jpg', 'path' => $path, 'url' => $disk->url($path)]);
        $update = route('user.albums.update', [$owner->username, 'photos']);

        $this->actingAs($other)->putJson($update, ['name' => 'renamed'])->assertForbidden();
        $this->actingAs($owner)->putJson($update, ['name' => 'occupied'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson(route('user.albums.update', [$owner->username, 'missing']), ['name' => 'renamed'])->assertNotFound();
        $this->put($update, ['name' => 'photos'])->assertRedirect();
        $this->put($update, ['name' => 'renamed'])->assertRedirect(route('user.albums.index', $owner->username));
        $this->assertSame('photos', $duplicate->refresh()->name);
        $this->assertSame('original-path', $album->refresh()->path);
        $disk->assertExists($path);
        $this->get(route('user.albums.show', [$owner->username, 'renamed']))->assertOk()->assertSee($image->url);
    }

    public function test_editor_reuses_the_protected_post_album(): void
    {
        (new \SeoTableSeeder())->run();
        Storage::fake('public');
        $owner = $this->user();

        $this->actingAs($owner);
        foreach (['post', 'comment'] as $type) {
            $this->post(route('user.image.upload'), [
                'upload_image_form_input' => UploadedFile::fake()->image("{$type}.png"),
                'type' => $type,
            ])->assertOk();
        }

        $album = $owner->albums()->sole();
        $this->assertSame(Album::POSTS_NAME, $album->name);
        $this->assertSame(2, $album->images()->count());
        $params = [$owner->username, $album->name];
        $this->get(route('user.albums.index', $owner->username))->assertOk()
            ->assertDontSee(route('user.albums.show', $params))
            ->assertDontSee(route('user.albums.edit', $params));
        $this->get(route('user.albums.show', $params))->assertNotFound();
        $this->get(route('user.albums.edit', $params))->assertNotFound();
        $this->putJson(route('user.albums.update', $params), ['name' => 'other'])->assertNotFound();
        $this->deleteJson(route('user.albums.destroy', $params))->assertNotFound();
        $this->postJson(route('user.albums.image.upload'), [
            'album_name' => Album::POSTS_NAME,
            'images_upload' => [UploadedFile::fake()->image('manual.png')],
        ])->assertNotFound();
        $this->assertSame(Album::POSTS_NAME, $album->refresh()->name);
        $this->assertSame(2, $album->images()->count());
    }

    private function user(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        app(ProfileService::class)->initialize($user);
        $user->profile()->update(['public' => true]);

        return $user;
    }
}
