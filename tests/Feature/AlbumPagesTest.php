<?php

namespace Tests\Feature;

use App\Album;
use App\Favorite;
use App\Image;
use App\Services\ProfileService;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Система альбомов в rd-дизайне: список, создание/переименование, альбом с фото
 * (загрузка, удаление, обложка, лайк-переключатель), скрытый системный альбом posts.
 */
class AlbumPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new \SeoTableSeeder())->run();
    }

    private function member(string $username, string $first = ''): User
    {
        $user = User::factory()->create(['username' => $username, 'email_verified_at' => now()]);
        app(ProfileService::class)->initialize($user);
        $user->profile()->update(['public' => true, 'first_name' => $first !== '' ? $first : null]);

        return $user;
    }

    private function album(User $owner, string $name, string $path = 'album-path', ?string $cover = null): Album
    {
        return Album::create(['name' => $name, 'path' => $path, 'cover' => $cover, 'user_id' => $owner->id]);
    }

    private function photo(Album $album, string $url, ?string $thumbUrl = null, string $name = 'photo.jpg', null|string $path = null, null|string $thumbPath = null): Image
    {
        return Image::create([
            'album_id' => $album->id,
            'name' => $name,
            'path' => $path ?? 'albums/'.$album->path.'/'.$name,
            'url' => $url,
            'path_thumbnail' => $thumbPath ?? ($thumbUrl !== null ? 'albums/'.$album->path.'/thumb_'.$name : null),
            'url_thumbnail' => $thumbUrl,
        ]);
    }

    public function test_index_renders_rd_album_cards_with_counts_cover_fallback_and_owner_actions(): void
    {
        $alice = $this->member('alice', 'Алиса');
        $bob = $this->member('bob', 'Борис');
        $trip = $this->album($alice, 'road-trip', 'trip-path');
        $this->photo($trip, '/photos/1.jpg', '/thumbs/1.jpg', 'first.jpg');
        $this->photo($trip, '/photos/2.jpg', '/thumbs/2.jpg', 'second.jpg');
        $garage = $this->album($alice, 'garage', 'garage-path', '/covers/garage.jpg');
        $this->album($alice, 'empty', 'empty-path');
        $posts = $this->album($alice, Album::POSTS_NAME, 'posts-path');
        $this->photo($posts, '/posts/editor.jpg');

        $ownerView = $this->actingAs($alice)->get(route('user.albums.index', ['username' => 'alice']));
        $ownerView->assertOk()
            ->assertSee('rd-albums-page', false)
            ->assertSee('Альбомы')
            ->assertSee('Road-trip')
            ->assertSee('2 фото')
            ->assertSee('/thumbs/2.jpg', false)
            ->assertSee('Garage')
            ->assertSee('0 фото')
            ->assertSee('/covers/garage.jpg', false)
            ->assertSee('Empty')
            ->assertSee('profile-road.webp', false)
            ->assertSee('Создать альбом')
            ->assertSee('Переименовать')
            ->assertSee('Удалить')
            ->assertSee(route('user.albums.create', ['username' => 'alice']), false)
            ->assertSee(route('user.albums.edit', ['username' => 'alice', 'albumname' => 'road-trip']), false)
            ->assertSee(route('user.albums.destroy', ['username' => 'alice', 'albumname' => 'road-trip']), false)
            ->assertSee(route('user.albums.show', ['username' => 'alice', 'albumname' => 'road-trip']), false)
            ->assertDontSee(route('user.albums.show', ['username' => 'alice', 'albumname' => Album::POSTS_NAME]), false)
            ->assertDontSee('/posts/editor.jpg');

        $this->actingAs($bob)->get(route('user.albums.index', ['username' => 'alice']))
            ->assertOk()
            ->assertSee('Road-trip')
            ->assertSee('2 фото')
            ->assertDontSee('Создать альбом')
            ->assertDontSee('Переименовать')
            ->assertDontSee('Удалить')
            ->assertDontSee(route('user.albums.create', ['username' => 'alice']), false);
    }

    public function test_index_shows_empty_state_for_owner_and_viewer(): void
    {
        $alice = $this->member('alice', 'Алиса');
        $bob = $this->member('bob', 'Борис');

        $this->actingAs($alice)->get(route('user.albums.index', ['username' => 'alice']))
            ->assertOk()
            ->assertSee('У вас пока нет альбомов')
            ->assertSee('Создать альбом');

        $this->actingAs($bob)->get(route('user.albums.index', ['username' => 'alice']))
            ->assertOk()
            ->assertSee('Альбомов пока нет')
            ->assertDontSee('Создать альбом');
    }

    public function test_show_renders_rd_photo_grid_with_like_state_and_owner_controls(): void
    {
        $alice = $this->member('alice', 'Алиса');
        $bob = $this->member('bob', 'Борис');
        $album = $this->album($alice, 'photos', 'photos-path', '/thumbs/1.jpg');
        $first = $this->photo($album, '/photos/1.jpg', '/thumbs/1.jpg', 'Казань.jpg');
        $second = $this->photo($album, '/photos/2.jpg', null, 'Пермь.jpg');
        Favorite::create(['user_id' => $bob->id, 'image_id' => $first->id]);

        $viewerView = $this->actingAs($bob)->get(route('user.albums.show', ['username' => 'alice', 'albumname' => 'photos']));
        $viewerView->assertOk()
            ->assertSee('rd-albums-page', false)
            ->assertSee('Photos')
            ->assertSee('2 фото')
            ->assertSee('data-photo', false)
            ->assertSee('/thumbs/1.jpg', false)
            ->assertSee('/photos/2.jpg', false)
            ->assertSee('Казань.jpg')
            ->assertSee('Обложка')
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('is-liked', false)
            ->assertSee('data-liked="true"', false)
            ->assertSee('data-liked="false"', false)
            ->assertDontSee('Добавить фото')
            ->assertDontSee('data-album-upload', false)
            ->assertDontSee('data-photo-delete', false)
            ->assertDontSee('data-photo-cover=', false)
            ->assertViewHas('images', function (array $images) use ($first): bool {
                $byId = collect($images)->keyBy('id');

                return $byId[$first->id]['is_favorited'] === true
                    && $byId[$first->id]['favorites_count'] === 1
                    && collect($images)->where('is_favorited', true)->count() === 1;
            });

        $this->actingAs($alice)->get(route('user.albums.show', ['username' => 'alice', 'albumname' => 'photos']))
            ->assertOk()
            ->assertSee('data-album-upload', false)
            ->assertSee('data-album-upload-input', false)
            ->assertSee('Добавить фото')
            ->assertSee('Переименовать')
            ->assertSee('Удалить альбом')
            ->assertSee('data-photo-delete', false)
            ->assertSee('data-photo-cover', false)
            ->assertSee(route('user.albums.cover', ['username' => 'alice', 'albumname' => 'photos']), false)
            ->assertDontSee('aria-pressed="true"', false)
            ->assertSee('data-liked="false"', false)
            ->assertDontSee('data-liked="true"', false)
            ->assertViewHas('images', function (array $images) use ($first): bool {
                $byId = collect($images)->keyBy('id');

                return $byId[$first->id]['favorites_count'] === 1
                    && $byId[$first->id]['is_favorited'] === false
                    && collect($images)->where('is_favorited', true)->isEmpty();
            });
    }

    public function test_show_hides_posts_album_and_renders_empty_album_state(): void
    {
        $alice = $this->member('alice', 'Алиса');
        $bob = $this->member('bob', 'Борис');
        $this->album($alice, Album::POSTS_NAME, 'posts-path');
        $this->album($alice, 'empty', 'empty-path');

        $this->actingAs($alice)->get(route('user.albums.show', ['username' => 'alice', 'albumname' => Album::POSTS_NAME]))
            ->assertNotFound();
        $this->get(route('user.albums.show', ['username' => 'alice', 'albumname' => 'missing']))
            ->assertNotFound();

        $this->actingAs($alice)->get(route('user.albums.show', ['username' => 'alice', 'albumname' => 'empty']))
            ->assertOk()
            ->assertSee('В альбоме пока нет фото')
            ->assertSee('Загрузите первые снимки')
            ->assertSee('data-album-empty', false);

        $this->actingAs($bob)->get(route('user.albums.show', ['username' => 'alice', 'albumname' => 'empty']))
            ->assertOk()
            ->assertSee('В альбоме пока нет фото')
            ->assertSee('Автор ещё не добавил')
            ->assertDontSee('data-album-upload', false);
    }

    public function test_create_and_edit_forms_render_in_rd_layout_with_validation_errors(): void
    {
        $alice = $this->member('alice', 'Алиса');
        $this->album($alice, 'photos', 'photos-path');

        $create = $this->actingAs($alice)->get(route('user.albums.create', ['username' => 'alice']));
        $create->assertOk()
            ->assertSee('rd-album-form-card', false)
            ->assertSee('Новый альбом')
            ->assertSee('Создать альбом')
            ->assertSee('Буквы, цифры, дефис и подчёркивание')
            ->assertSee(route('user.albums.store', ['username' => 'alice']), false);

        $this->from(route('user.albums.create', ['username' => 'alice']))
            ->post(route('user.albums.store', ['username' => 'alice']), ['name' => 'posts'])
            ->assertRedirect(route('user.albums.create', ['username' => 'alice']));
        $this->get(route('user.albums.create', ['username' => 'alice']))
            ->assertOk()
            ->assertSee(__('This album name is reserved.'));

        $this->get(route('user.albums.edit', ['username' => 'alice', 'albumname' => 'photos']))
            ->assertOk()
            ->assertSee('Переименовать альбом')
            ->assertSee('value="photos"', false)
            ->assertSee('Сохранить')
            ->assertSee('Отмена')
            ->assertSee(route('user.albums.index', ['username' => 'alice']), false);
    }

    public function test_owner_can_delete_album_with_photos_favorites_and_files(): void
    {
        Storage::fake('public');
        $alice = $this->member('alice', 'Алиса');
        $bob = $this->member('bob', 'Борис');
        $album = $this->album($alice, 'trip', 'trip-path');
        $photo = $this->photo($album, '/photos/a.jpg', '/thumbs/a.jpg', 'a.jpg', 'albums/trip-path/a.jpg', 'albums/trip-path/a_thumb.jpg');
        Favorite::create(['user_id' => $bob->id, 'image_id' => $photo->id]);
        Storage::disk('public')->put('albums/trip-path/a.jpg', 'photo');
        Storage::disk('public')->put('albums/trip-path/a_thumb.jpg', 'thumb');
        $destroy = route('user.albums.destroy', ['username' => 'alice', 'albumname' => 'trip']);

        $this->actingAs($bob)->delete($destroy)->assertForbidden();

        $this->actingAs($alice)->delete($destroy)->assertRedirect(route('user.albums.index', ['username' => 'alice']));
        $this->assertModelMissing($album);
        $this->assertModelMissing($photo);
        $this->assertDatabaseCount('favorites', 0);
        Storage::disk('public')->assertMissing(['albums/trip-path/a.jpg', 'albums/trip-path/a_thumb.jpg']);

        $second = $this->album($alice, 'second', 'second-path');
        $this->deleteJson(route('user.albums.destroy', ['username' => 'alice', 'albumname' => 'second']))
            ->assertNoContent();
        $this->assertModelMissing($second);

        $posts = $this->album($alice, Album::POSTS_NAME, 'posts-path');
        $this->deleteJson(route('user.albums.destroy', ['username' => 'alice', 'albumname' => Album::POSTS_NAME]))
            ->assertNotFound();
        $this->assertModelExists($posts);
    }

    public function test_owner_can_choose_album_cover_only_from_its_photos(): void
    {
        $alice = $this->member('alice', 'Алиса');
        $bob = $this->member('bob', 'Борис');
        $album = $this->album($alice, 'photos', 'photos-path');
        $first = $this->photo($album, '/photos/1.jpg', '/thumbs/1.jpg');
        $second = $this->photo($album, '/photos/2.jpg');
        $otherAlbum = $this->album($alice, 'other', 'other-path');
        $foreign = $this->photo($otherAlbum, '/photos/foreign.jpg');
        $this->album($alice, Album::POSTS_NAME, 'posts-path');
        $coverUrl = route('user.albums.cover', ['username' => 'alice', 'albumname' => 'photos']);

        $this->actingAs($bob)->patchJson($coverUrl, ['image_id' => $first->id])->assertForbidden();

        $this->actingAs($alice)->patchJson($coverUrl, ['image_id' => $first->id])
            ->assertOk()->assertJsonPath('cover', '/thumbs/1.jpg');
        $this->assertSame('/thumbs/1.jpg', $album->refresh()->cover);

        $this->patchJson($coverUrl, ['image_id' => $second->id])
            ->assertOk()->assertJsonPath('cover', '/photos/2.jpg');
        $this->assertSame('/photos/2.jpg', $album->refresh()->cover);

        $this->patchJson($coverUrl, ['image_id' => $foreign->id])
            ->assertUnprocessable()->assertJsonValidationErrors('image_id');
        $this->assertSame('/photos/2.jpg', $album->refresh()->cover);

        $postsCover = route('user.albums.cover', ['username' => 'alice', 'albumname' => Album::POSTS_NAME]);
        $this->patchJson($postsCover, ['image_id' => $first->id])->assertNotFound();
    }

    public function test_album_upload_returns_created_images_for_incremental_insert(): void
    {
        Storage::fake('public');
        $alice = $this->member('alice', 'Алиса');
        $album = $this->album($alice, 'photos', 'photos-path');

        $payload = [
            'album_name' => 'photos',
            'images_upload' => [UploadedFile::fake()->image('new.png'), UploadedFile::fake()->image('second.jpg')],
        ];

        $response = $this->actingAs($alice)->post(route('user.albums.image.upload'), $payload);
        $response->assertCreated()->assertJsonPath('status', 'success');
        $images = $response->json('images');
        $this->assertCount(2, $images);
        $this->assertSame('new.png', $images[0]['name']);
        $this->assertSame(0, $images[0]['favorites_count']);
        $this->assertFalse($images[0]['is_favorited']);
        $this->assertNotEmpty($images[0]['url']);
        $this->assertSame(2, $album->images()->count());
        $stored = Image::where('album_id', $album->id)->orderBy('id')->first();
        Storage::disk('public')->assertExists($stored->path);

        // редактор по-прежнему создаёт системный альбом, но руками в него не загрузить
        $this->post(route('user.image.upload'), [
            'upload_image_form_input' => UploadedFile::fake()->image('post.png'),
            'type' => 'post',
        ])->assertOk();
        $this->postJson(route('user.albums.image.upload'), [
            'album_name' => Album::POSTS_NAME,
            'images_upload' => [UploadedFile::fake()->image('manual.png')],
        ])->assertNotFound();
    }

    public function test_like_toggle_is_reflected_in_the_album_page(): void
    {
        $alice = $this->member('alice', 'Алиса');
        $bob = $this->member('bob', 'Борис');
        $album = $this->album($alice, 'photos', 'photos-path');
        $photo = $this->photo($album, '/photos/1.jpg', '/thumbs/1.jpg');
        $show = route('user.albums.show', ['username' => 'alice', 'albumname' => 'photos']);

        $this->actingAs($bob)->postJson(route('user.favorite.add'), ['id' => $photo->id])
            ->assertCreated()->assertJsonPath('count', 1);
        $this->get($show)
            ->assertOk()
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('is-liked', false);

        $this->actingAs($alice)->get($show)
            ->assertOk()
            ->assertDontSee('aria-pressed="true"', false)
            ->assertSee('data-photo-likes>1<', false);

        $this->actingAs($bob)->postJson(route('user.favorite.remove'), ['id' => $photo->id])
            ->assertOk()->assertJsonPath('count', 0);
        $this->actingAs($bob)->get($show)
            ->assertOk()
            ->assertDontSee('aria-pressed="true"', false)
            ->assertSee('data-photo-likes>0<', false);
    }
}
