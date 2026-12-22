<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Засчитывает просмотр статьи: не чаще одного раза в сутки на посетителя.
 *
 * Посетитель опознаётся по постоянной cookie dt_visitor (uuid), а пока её нет
 * (и у клиентов без cookie) — по хешу IP + User-Agent. Не считаются служебные
 * запросы: краулеры и превью ссылок, HEAD и prefetch/prerender, а также
 * собственные заходы автора статьи и администратора.
 */
class PostViewCounter
{
    public const COOKIE = 'dt_visitor';

    private const CACHE_TTL_HOURS = 24;

    private const COOKIE_LIFETIME_MINUTES = 60 * 24 * 365;

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|archiver|preview|monitor|uptime|pingdom|curl|wget|python|java\/|go-http-client|okhttp|axios|headless|phantom|lighthouse|pagespeed|facebookexternalhit|embedly|telegrambot|whatsapp|slackbot|discordbot|skypeuripreview|applebot|ahrefs|semrush|mj12|dotbot|petal|yandex|google|bing|duckduckbot|baiduspider/i';

    public function __construct(private PostService $postService) {}

    /**
     * @param  array<string, mixed>  $post  строка статьи из репозитория (нужны id и user_id)
     * @return bool  был ли просмотр засчитан
     */
    public function record(Request $request, array $post): bool
    {
        $postId = (int) ($post['id'] ?? 0);

        if ($postId <= 0 || !$this->shouldCount($request, $post)) {
            return false;
        }

        $keys = $this->dedupeKeys($request, $postId);
        $ttl = now()->addHours(self::CACHE_TTL_HOURS);

        $fresh = Cache::add($keys[0], 1, $ttl);
        $fresh = Cache::add($keys[1], 1, $ttl) && $fresh;

        if (!$fresh) {
            return false;
        }

        $this->postService->incrementViews($postId);
        $this->recordDaily($postId);

        return true;
    }

    private function recordDaily(int $postId): void
    {
        try {
            $date = now()->toDateString();
            $exists = \Illuminate\Support\Facades\DB::table('post_views_daily')
                ->where('post_id', $postId)->where('view_date', $date)->exists();
            if ($exists) {
                \Illuminate\Support\Facades\DB::table('post_views_daily')
                    ->where('post_id', $postId)->where('view_date', $date)->increment('views');
            } else {
                \Illuminate\Support\Facades\DB::table('post_views_daily')->insert([
                    'post_id' => $postId,
                    'view_date' => $date,
                    'views' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Таблица появится миграцией; счётчик не должен ломать страницу.
        }
    }

    /**
     * @param  array<string, mixed>  $post
     */
    private function shouldCount(Request $request, array $post): bool
    {
        if (!$request->isMethod('GET')) {
            return false;
        }

        if ($this->isPrefetch($request)) {
            return false;
        }

        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match(self::BOT_PATTERN, $agent) === 1) {
            return false;
        }

        $viewer = $request->user();
        if ($viewer !== null) {
            if ((int) $viewer->getKey() === (int) ($post['user_id'] ?? 0)) {
                return false;
            }

            if (method_exists($viewer, 'hasRole') && $viewer->hasRole('admin')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Предзагрузка ссылок браузером и превью в мессенджерах ходят за HTML
     * заранее — такие запросы просмотром не считаем.
     */
    private function isPrefetch(Request $request): bool
    {
        foreach (['Sec-Purpose', 'Purpose', 'X-Purpose', 'X-Moz'] as $header) {
            $value = strtolower((string) $request->headers->get($header, ''));

            if ($value !== '' && preg_match('/prefetch|prerender|preview/', $value) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Два ключа дедупликации: по cookie посетителя и по отпечатку IP + UA.
     * Просмотр засчитывается, только если оба ключа новые; это не даёт
     * посчитаться дважды в момент, когда посетитель впервые получает cookie.
     *
     * @return array{0: string, 1: string}
     */
    private function dedupeKeys(Request $request, int $postId): array
    {
        $visitor = $request->cookie(self::COOKIE);

        if (!is_string($visitor) || !Str::isUuid($visitor)) {
            $visitor = (string) Str::uuid();
            Cookie::queue(self::COOKIE, $visitor, self::COOKIE_LIFETIME_MINUTES);
        }

        $fingerprint = hash('sha256', $request->ip() . '|' . (string) $request->userAgent());

        return [
            "post:viewed:{$postId}:v:{$visitor}",
            "post:viewed:{$postId}:f:{$fingerprint}",
        ];
    }
}
