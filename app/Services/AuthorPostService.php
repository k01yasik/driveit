<?php

namespace App\Services;

use App\Post;
use App\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthorPostService
{
    public function __construct(
        private readonly CategoryService $categories,
        private readonly PostModerationService $moderation,
        private readonly SettingsService $settings,
    ) {
    }

    public function save(User $author, ?Post $post, array $data): Post
    {
        $body = $this->sanitize($data['body']);
        $caption = clean($data['caption']);
        $description = trim(html_entity_decode(strip_tags($caption), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $errors = [];
        if (trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === ''
            && !str_contains($body, '<img ')) {
            $errors['body'] = 'Добавьте текст или изображение.';
        } elseif (strlen($body) > 65535) {
            $errors['body'] = 'Текст поста слишком длинный.';
        }
        if ($description === '') {
            $errors['caption'] = 'Добавьте текст анонса.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($author, $post, $data, $body, $caption, $description): Post {
            $ownedPosts = $author->posts();
            $record = $post === null
                ? $ownedPosts->make()
                : $ownedPosts->lockForUpdate()->findOrFail($post->id);

            if (!$record->exists) {
                $record->slug = Str::ulid()->toBase32();
                $record->views = 0;
                $record->is_published = false;
            }

            if (!$record->exists || $record->title === $record->name) {
                $record->title = $data['name'];
            }
            if (!$record->exists || $record->caption !== $caption) {
                $record->description = $description;
            }
            $record->name = $data['name'];
            $record->caption = $caption;
            if (!$record->exists || $this->sanitize($record->body) !== $body) {
                $record->body = $body;
            }
            $record->image_path = (string) ($data['image_path'] ?? '');

            // Правка опубликованной и одобренной записи отправляет её на повторную проверку,
            // если это включено в настройках модерации.
            $needsRemoderation = (bool) $this->settings->get('moderation.recheck_posts', true)
                && $record->exists
                && $record->moderation_status === Post::MODERATION_APPROVED
                && $record->isPublished()
                && $record->isDirty(['name', 'title', 'description', 'caption', 'body', 'image_path']);

            if ($data['publication'] !== 'keep') {
                abort_if($record->archived_at !== null, 409, 'Пост находится в архиве.');

                if ($data['publication'] === 'schedule') {
                    $timezone = match ((string) $this->settings->get('publications.timezone', 'msk')) {
                        'ekb' => 'Asia/Yekaterinburg',
                        'nsk' => 'Asia/Novosibirsk',
                        default => 'Europe/Moscow',
                    };
                    $publishAt = Carbon::createFromFormat('Y-m-d\TH:i', $data['publish_at'], $timezone)
                        ->setTimezone(config('app.timezone'));
                    if ($publishAt->lte(now())) {
                        throw ValidationException::withMessages(['publish_at' => 'Укажите время в будущем.']);
                    }
                    $record->is_published = true;
                    $record->date_published = $publishAt;
                } else {
                    $record->changePublication(true);
                }
            }

            $category = $this->categories->getPostCategory($data['category']);
            $record->save();
            $record->categories()->sync($this->categories->getPostAllCategoriesId($category));

            if ($needsRemoderation) {
                $this->moderation->resubmitAfterEdit($record);
            }

            // Правило предварительной проверки новых записей из настроек модерации.
            if ($record->wasRecentlyCreated) {
                $rule = (string) $this->settings->get('moderation.post_rule', 'none');
                $needsReview = $rule === 'all'
                    || ($rule === 'first' && $author->posts()->count() === 1);
                if ($needsReview && $record->is_published) {
                    $this->moderation->submit($record);
                }
            }

            return $record;
        });
    }

    public function unpublish(User $author, Post $post): void
    {
        DB::transaction(function () use ($author, $post): void {
            $record = $author->posts()->lockForUpdate()->findOrFail($post->id);
            $record->changePublication(false);
            if ($record->isDirty()) {
                $record->save();
            }
        });
    }

    public function sanitize(string $body): string
    {
        return clean($body, 'author_post');
    }
}
