<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Живые счётчики карточек: просмотры, лайки и проверенные комментарии.
 * Используется опросом со страниц, где есть карточки записей.
 */
class PostStatsController extends Controller
{
    private const MAX_IDS = 50;

    public function __invoke(Request $request): JsonResponse
    {
        $ids = $this->parseIds($request->query('ids'));

        $stats = Post::query()
            ->published()
            ->whereIn('posts.id', $ids)
            ->withCardStats()
            ->get(['posts.id', 'posts.views'])
            ->mapWithKeys(fn (Post $post): array => [
                (string) $post->id => [
                    'views' => (int) $post->views,
                    'likes' => (int) $post->rating_count,
                    'comments' => (int) $post->comments_count,
                ],
            ])
            ->all();

        return response()->json(['stats' => (object) $stats]);
    }

    /**
     * @return list<int>
     */
    private function parseIds(mixed $raw): array
    {
        $raw = is_string($raw) ? $raw : '';
        $parts = array_values(array_filter(array_map('trim', explode(',', $raw)), fn (string $part): bool => $part !== ''));

        abort_if($parts === [] || count($parts) > self::MAX_IDS, 422);

        foreach ($parts as $part) {
            abort_if(!ctype_digit($part) || (int) $part < 1, 422);
        }

        return array_values(array_unique(array_map('intval', $parts)));
    }
}
