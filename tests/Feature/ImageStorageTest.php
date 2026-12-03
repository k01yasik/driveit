<?php

namespace Tests\Feature;

use App\Contracts\ImageStorageInterface;
use App\Image;
use App\Profile;
use App\Services\ImageUploadService;
use App\Services\ProfileService;
use App\Services\Storage\LocalImageStorage;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ImageStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_cover_uploaded_in_a_rolled_back_transaction_cannot_overwrite_an_existing_cover(): void
    {
        $disk = Storage::fake('public');
        $service = app(ImageUploadService::class);
        $file = UploadedFile::fake()->image('cover.png');
        $existing = $service->uploadCover($file);

        DB::beginTransaction();
        try {
            $new = $service->uploadCover($file);
            $this->assertNotSame($existing['path'], $new['path']);
            $disk->assertExists([$existing['path'], $new['path']]);
        } finally {
            DB::rollBack();
        }

        $disk->assertExists($existing['path']);
        $disk->assertMissing($new['path']);
    }

    public function test_a_cover_file_is_removed_when_its_public_url_cannot_be_built(): void
    {
        $disk = Storage::fake('public');
        $failure = new RuntimeException('Unable to build image URL.');
        $storage = $this->partialMock(LocalImageStorage::class, function ($mock) use ($failure): void {
            $mock->shouldReceive('getUrl')->once()->andThrow($failure);
        });
        $this->app->instance(ImageStorageInterface::class, $storage);

        try {
            app(ImageUploadService::class)->uploadCover(UploadedFile::fake()->image('cover.png'));
            $this->fail('Expected URL generation to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
        }

        $this->assertSame([], $disk->allFiles('posts'));
    }

    public function test_first_avatar_creates_a_private_profile_for_a_legacy_user(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->assertNull($user->profile);

        $url = $this->actingAs($user)->postJson(route('user.avatar.upload'), [
            'avatar_upload' => UploadedFile::fake()->image('avatar.png'),
        ])->assertOk()->json('url');

        $profile = $user->profile()->sole();
        $this->assertFalse($profile->public);
        $this->assertSame($url, $profile->avatar);
        $this->assertSame([$url], array_map($disk->url(...), $disk->allFiles("avatars/{$user->id}")));
    }

    public function test_avatar_replacement_keeps_the_legacy_file_until_the_profile_is_saved(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);
        $oldPath = "avatars/{$user->id}.jpg";
        $oldUrl = $disk->url($oldPath).'?v=legacy';
        $disk->put($oldPath, 'old avatar');
        $disk->put('avatars/user.svg', '<svg/>');
        app(ProfileService::class)->initialize($user, $oldUrl);

        $rejectUpdate = true;
        Profile::updating(function () use (&$rejectUpdate) {
            return $rejectUpdate ? false : null;
        });

        $route = route('user.avatar.upload');
        $this->actingAs($user)->postJson($route, [
            'avatar_upload' => UploadedFile::fake()->image('avatar.png', 900, 600),
        ])->assertServerError();

        $this->assertSame($oldUrl, $user->profile()->firstOrFail()->avatar);
        $this->assertSame('old avatar', $disk->get($oldPath));
        $this->assertSame([], $disk->allFiles("avatars/{$user->id}"));

        $rejectUpdate = false;
        $response = $this->postJson($route, [
            'avatar_upload' => UploadedFile::fake()->image('avatar.png', 900, 600),
        ])->assertOk();

        $paths = $disk->allFiles("avatars/{$user->id}");
        $this->assertCount(1, $paths);
        $this->assertSame($disk->url($paths[0]), $response->json('url'));
        $this->assertSame($response->json('url'), $user->profile()->firstOrFail()->avatar);
        $disk->assertMissing($oldPath);
        $disk->assertExists('avatars/user.svg');
        $dimensions = getimagesizefromstring($disk->get($paths[0]));
        $this->assertSame([512, 512, IMAGETYPE_JPEG], array_slice($dimensions, 0, 3));
    }

    public function test_avatar_upload_rejects_an_incomplete_crop_before_writing_files(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);
        app(ProfileService::class)->initialize($user);

        $this->actingAs($user)->postJson(route('user.avatar.upload'), [
            'avatar_upload' => UploadedFile::fake()->image('avatar.png'),
            'x' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors(['y', 'width', 'height']);

        $this->assertSame([], $disk->allFiles());
    }

    public function test_album_upload_rolls_back_the_whole_batch_when_one_image_cannot_be_saved(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);
        $album = $user->albums()->create(['name' => 'photos', 'path' => 'member-photos']);
        $disk->put("albums/{$album->path}/existing.jpg", 'existing photo');
        Image::creating(fn (Image $image) => $image->name === 'rejected.png' ? false : null);

        $this->actingAs($user)->postJson(route('user.albums.image.upload'), [
            'album_name' => $album->name,
            'images_upload' => [
                UploadedFile::fake()->image('first.png'),
                UploadedFile::fake()->image('rejected.png'),
            ],
        ])->assertServerError();

        $this->assertDatabaseCount('images', 0);
        $this->assertSame(["albums/{$album->path}/existing.jpg"], $disk->allFiles());
    }

    public function test_invalid_attachment_type_does_not_create_an_album_or_file(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->postJson(route('user.image.upload'), [
            'upload_image_form_input' => UploadedFile::fake()->image('attachment.png'),
            'type' => 'unknown',
        ])->assertUnprocessable()->assertJsonValidationErrors('type');

        $this->assertDatabaseCount('albums', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_a_failed_editor_upload_leaves_no_automatic_album_or_file(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);
        Image::creating(fn () => false);

        $this->actingAs($user)->postJson(route('user.image.upload'), [
            'upload_image_form_input' => UploadedFile::fake()->image('attachment.png'),
            'type' => 'post',
        ])->assertServerError();

        $this->assertDatabaseMissing('albums', ['user_id' => $user->id, 'name' => 'posts']);
        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_rolling_back_an_enclosing_transaction_discards_an_uploaded_attachment(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);

        DB::beginTransaction();
        try {
            $this->actingAs($user)->postJson(route('user.image.upload'), [
                'upload_image_form_input' => UploadedFile::fake()->image('attachment.png'),
                'type' => 'comment',
            ])->assertOk();
            $disk->assertExists(Image::sole()->path);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('albums', 0);
        $this->assertDatabaseCount('images', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_deletion_preserves_shared_files_until_the_last_image_is_removed(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['email_verified_at' => now()]);
        $album = $user->albums()->create(['name' => 'photos', 'path' => 'member-photos']);
        $path = "albums/{$album->path}/shared.jpg";
        $thumbnail = "albums/{$album->path}/shared-thumbnail.jpg";
        $disk->put($path, 'photo');
        $disk->put($thumbnail, 'thumbnail');
        $data = ['path' => $path, 'url' => $disk->url($path), 'path_thumbnail' => $thumbnail];
        $first = $album->images()->create($data + ['name' => 'first.jpg']);
        $second = $album->images()->create($data + ['name' => 'second.jpg']);
        $favorite = $first->favorites()->create(['user_id' => $user->id]);
        $deleteUrl = fn (Image $image) => route('user.image.delete', ['album' => $album->id, 'id' => $image->id]);

        $rejectDeletion = true;
        Image::deleting(function () use (&$rejectDeletion) {
            return $rejectDeletion ? false : null;
        });

        $this->actingAs($user)->deleteJson($deleteUrl($first))->assertServerError();
        $this->assertModelExists($first);
        $this->assertModelExists($favorite);
        $disk->assertExists([$path, $thumbnail]);

        $rejectDeletion = false;
        $this->deleteJson($deleteUrl($first))->assertOk();
        $this->assertModelMissing($favorite);
        $disk->assertExists([$path, $thumbnail]);

        $this->deleteJson($deleteUrl($second))->assertOk();
        $disk->assertMissing([$path, $thumbnail]);
    }
}
