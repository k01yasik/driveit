<?php

namespace App\Repositories;

use App\Post;
use Illuminate\Support\Facades\Cache;
use App\Repositories\Interfaces\PostDashboardRepositoryInterface;

final class CachedPostDashboardRepository implements PostDashboardRepositoryInterface
{
    private const CACHE_KEY = 'posts_dashboard_stats:v2';
    private const CACHE_TTL = 86400; // 24 hours in seconds

    public function __construct(
        private PostDashboardRepositoryInterface $postDashboardRepository
    ) {
    }

    public function getPostDashboard(): array
    {
        $data = Cache::get(self::CACHE_KEY);
        if ($data !== null) {
            return $data;
        }

        $next = Post::nextScheduledPublication();
        $expiresAt = now()->addSeconds(self::CACHE_TTL);
        $data = $this->postDashboardRepository->getPostDashboard();
        Cache::put(self::CACHE_KEY, $data, $next !== null && $next->lt($expiresAt) ? $next : $expiresAt);

        return $data;
    }
    
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
