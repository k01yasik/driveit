<?php

declare(strict_types=1);

namespace App\Observers;

use App\Post;
use App\Redirect;

/**
 * При смене slug публикации создаёт 301-редирект со старого адреса.
 */
class PostSlugObserver
{
    public function updated(Post $post): void
    {
        if (! $post->wasChanged('slug')) {
            return;
        }

        $oldSlug = (string) $post->getOriginal('slug');
        $newSlug = (string) $post->slug;

        if ($oldSlug === '' || $newSlug === '' || $oldSlug === $newSlug) {
            return;
        }

        Redirect::query()->updateOrCreate(
            ['from_path' => '/posts/' . $oldSlug],
            ['to_path' => '/posts/' . $newSlug, 'status_code' => 301, 'is_active' => true],
        );
    }
}
