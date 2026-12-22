<?php

declare(strict_types=1);

namespace App\Support;

use App\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Статус публикации выводится из существующих полей (archived_at, is_published,
 * date_published), пока отдельной сущности модерации нет. Один источник правды
 * для вкладок, фильтров и бейджей в разделах админки.
 */
final class PostStatus
{
    /** @var list<string> */
    public const STATUSES = ['published', 'draft', 'scheduled', 'archive'];

    public static function normalize(?string $value): string
    {
        $value = (string) $value;

        return in_array($value, self::STATUSES, true) ? $value : '';
    }

    public static function key(Post $post, ?Carbon $now = null): string
    {
        $now ??= now();
        $publishedRaw = $post->getRawOriginal('date_published');
        $publishedAt = $publishedRaw !== null ? Carbon::parse($publishedRaw) : null;

        return match (true) {
            $post->getRawOriginal('archived_at') !== null => 'archive',
            $publishedAt !== null && $publishedAt->gt($now) => 'scheduled',
            (bool) $post->is_published => 'published',
            default => 'draft',
        };
    }

    /**
     * @return array{0:string,1:string} [подпись, тон бейджа]
     */
    public static function meta(string $key): array
    {
        return match ($key) {
            'archive' => ['В архиве', 'archive'],
            'scheduled' => ['Запланировано', 'scheduled'],
            'published' => ['Опубликовано', 'success'],
            default => ['Черновик', 'neutral'],
        };
    }

    public static function apply(Builder $query, string $status): void
    {
        $now = now();

        match ($status) {
            'archive' => $query->whereNotNull('archived_at'),
            'scheduled' => $query->whereNull('archived_at')
                ->whereNotNull('date_published')
                ->where('date_published', '>', $now),
            'published' => $query->whereNull('archived_at')
                ->where('is_published', true)
                ->where('moderation_status', Post::MODERATION_APPROVED)
                ->where(function (Builder $car): void {
                    $car->whereNull('car_id')
                        ->orWhereDoesntHave('car', function (Builder $journal): void {
                            $journal->whereIn('journal_status', ['hidden', 'archived']);
                        });
                })
                ->where(function (Builder $dates) use ($now): void {
                    $dates->whereNull('date_published')->orWhere('date_published', '<=', $now);
                }),
            'draft' => $query->whereNull('archived_at')
                ->where('is_published', false)
                ->where(function (Builder $dates) use ($now): void {
                    $dates->whereNull('date_published')->orWhere('date_published', '<=', $now);
                }),
            default => null,
        };
    }

    /**
     * @return array{all:int,published:int,draft:int,scheduled:int,archive:int,rejected:int,revision:int}
     */
    public static function counts(?Builder $base = null): array
    {
        $count = static function (string $status) use ($base): int {
            $query = $base !== null ? clone $base : Post::query();
            if ($status !== '') {
                self::apply($query, $status);
            }

            return $query->count();
        };
        $moderationCount = static function (string $moderation) use ($base): int {
            $query = $base !== null ? clone $base : Post::query();

            return $query->where('moderation_status', $moderation)->count();
        };

        return [
            'all' => $count(''),
            'published' => $count('published'),
            'draft' => $count('draft'),
            'scheduled' => $count('scheduled'),
            'archive' => $count('archive'),
            'rejected' => $moderationCount(Post::MODERATION_REJECTED),
            'revision' => $moderationCount(Post::MODERATION_REVISION),
        ];
    }
}
