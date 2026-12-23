<?php

namespace Tests\Feature\Admin;

use App\Album;
use App\Image;
use App\Post;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MediaAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
        Storage::fake('public');

        $this->admin = User::factory()->create([
            'username' => 'm.orlov',
            'email' => 'orlov@example.com',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    }

    public function test_only_admin_can_access_media_section(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->get(route('admin.media'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('admin.media'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.media'))->assertOk();
    }

    public function test_media_index_lists_files_with_filters_and_search(): void
    {
        Storage::disk('public')->put('posts/cover.jpg', str_repeat('a', 2048));
        Storage::disk('public')->put('albums/photo.png', str_repeat('b', 1024));
        Storage::disk('public')->put('docs/report.pdf', '%PDF-1.4');

        $response = $this->actingAs($this->admin)->get(route('admin.media'));
        $response->assertOk()
            ->assertSee('cover.jpg')
            ->assertSee('photo.png')
            ->assertSee('report.pdf')
            ->assertViewHas('files', function ($files): bool {
                $items = collect($files->items ?? $files);
                $cover = $items->firstWhere('path', 'posts/cover.jpg');

                return $items->count() === 3
                    && $cover !== null
                    && $cover['size'] === 2048
                    && $cover['type'] === 'image';
            });

        $this->actingAs($this->admin)->get(route('admin.media', ['q' => 'cover']))
            ->assertOk()
            ->assertSee('cover.jpg')
            ->assertDontSee('report.pdf');

        $this->actingAs($this->admin)->get(route('admin.media', ['type' => 'document']))
            ->assertOk()
            ->assertSee('report.pdf')
            ->assertDontSee('cover.jpg');
    }

    public function test_admin_can_upload_media_file_with_validation(): void
    {
        $this->actingAs($this->admin)->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('photo.png'),
        ])->assertRedirect(route('admin.media'));

        $this->assertCount(1, Storage::disk('public')->allFiles('media'));

        $this->actingAs($this->admin)->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($this->admin)->post(route('admin.media.store'), [])
            ->assertSessionHasErrors('file');
    }

    public function test_admin_can_rename_file_and_post_cover(): void
    {
        Storage::disk('public')->put('media/old.jpg', 'photo');
        $post = Post::factory()->create([
            'image_path' => Storage::disk('public')->url('media/old.jpg'),
        ]);
        $this->actingAs($this->admin)->patch(route('admin.media.rename'), [
            'path' => 'media/old.jpg', 'name' => 'Поездка.jpg',
        ])->assertRedirect(route('admin.media'))->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing('media/old.jpg');
        $this->assertSame('photo', Storage::disk('public')->get('media/Поездка.jpg'));
        $this->assertSame(Storage::disk('public')->url('media/Поездка.jpg'), $post->fresh()->image_path);
    }

    public function test_rename_rejects_invalid_names_and_existing_files(): void
    {
        Storage::disk('public')->put('media/old.jpg', 'original');
        Storage::disk('public')->put('media/taken.jpg', 'existing');
        foreach (['../outside.jpg', 'folder/new.jpg', 'folder\\new.jpg', 'new.php', '.hidden.jpg', 'taken.jpg'] as $name) {
            $this->actingAs($this->admin)->patch(route('admin.media.rename'), [
                'path' => 'media/old.jpg', 'name' => $name,
            ])->assertSessionHasErrors('name');
        }
        $this->assertSame('original', Storage::disk('public')->get('media/old.jpg'));
        $this->assertSame('existing', Storage::disk('public')->get('media/taken.jpg'));
    }

    public function test_rename_requires_admin_and_valid_source(): void
    {
        Storage::disk('public')->put('media/old.jpg', 'photo');
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->patch(route('admin.media.rename'), ['path' => 'media/old.jpg', 'name' => 'new.jpg'])
            ->assertForbidden();
        foreach (['../old.jpg', '/media/old.jpg', 'missing.jpg'] as $path) {
            $this->actingAs($this->admin)->patch(route('admin.media.rename'), [
                'path' => $path, 'name' => 'new.jpg',
            ])->assertSessionHasErrors('path');
        }
        Storage::disk('public')->assertExists('media/old.jpg');
    }

    public function test_rename_updates_album_image_and_thumbnail_references(): void
    {
        Storage::disk('public')->put('albums/photo.jpg', 'photo');
        $album = Album::create(['name' => 'trip', 'path' => 'trip', 'user_id' => $this->admin->id]);
        $image = Image::create([
            'path' => 'albums/photo.jpg', 'url' => Storage::disk('public')->url('albums/photo.jpg'),
            'path_thumbnail' => 'albums/photo.jpg', 'url_thumbnail' => Storage::disk('public')->url('albums/photo.jpg'),
            'name' => 'photo.jpg', 'album_id' => $album->id,
        ]);
        $this->actingAs($this->admin)->patch(route('admin.media.rename'), [
            'path' => 'albums/photo.jpg', 'name' => 'trip.jpg',
        ])->assertSessionHasNoErrors();
        $image->refresh();
        $this->assertSame('albums/trip.jpg', $image->path);
        $this->assertSame('trip.jpg', $image->name);
        $this->assertSame(Storage::disk('public')->url('albums/trip.jpg'), $image->url);
        $this->assertSame($image->url, $image->url_thumbnail);
        $this->assertSame($image->path, $image->path_thumbnail);
    }

    public function test_file_embedded_in_post_body_cannot_be_renamed(): void
    {
        Storage::disk('public')->put('media/photo.jpg', 'photo');
        Post::factory()->create(['body' => '<img src="' . Storage::disk('public')->url('media/photo.jpg') . '">']);
        $this->actingAs($this->admin)->patch(route('admin.media.rename'), [
            'path' => 'media/photo.jpg', 'name' => 'trip.jpg',
        ])->assertSessionHasErrors('name');
        Storage::disk('public')->assertExists('media/photo.jpg');
    }

    public function test_admin_can_delete_unreferenced_media_file(): void
    {
        Storage::disk('public')->put('posts/unused.jpg', 'data');

        $this->actingAs($this->admin)->delete(route('admin.media.destroy'), [
            'path' => 'posts/unused.jpg',
        ])->assertRedirect(route('admin.media'));

        Storage::disk('public')->assertMissing('posts/unused.jpg');
    }

    public function test_deleting_media_removes_image_database_record(): void
    {
        Storage::disk('public')->put('albums/u1/photo.jpg', 'data');
        $owner = User::factory()->create();
        $album = Album::create([
            'name' => 'trip',
            'path' => 'u1',
            'user_id' => $owner->id,
        ]);
        $image = Image::create([
            'url' => Storage::disk('public')->url('albums/u1/photo.jpg'),
            'path' => 'albums/u1/photo.jpg',
            'name' => 'photo.jpg',
            'album_id' => $album->id,
        ]);

        $this->actingAs($this->admin)->delete(route('admin.media.destroy'), [
            'path' => 'albums/u1/photo.jpg',
        ])->assertRedirect(route('admin.media'));

        Storage::disk('public')->assertMissing('albums/u1/photo.jpg');
        $this->assertDatabaseMissing('images', ['id' => $image->id]);
    }

    public function test_media_file_referenced_by_post_cover_is_not_deleted(): void
    {
        Storage::disk('public')->put('posts/cover.jpg', 'data');
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'image_path' => Storage::disk('public')->url('posts/cover.jpg'),
            'is_published' => 1,
        ]);

        $this->actingAs($this->admin)->delete(route('admin.media.destroy'), [
            'path' => 'posts/cover.jpg',
        ])->assertRedirect(route('admin.media'));

        Storage::disk('public')->assertExists('posts/cover.jpg');
        $this->assertSame(Storage::disk('public')->url('posts/cover.jpg'), $post->fresh()->image_path);
    }
}
