<?php

namespace App\Observers;

use App\Repositories\CachedPostRepository;
use App\Repositories\CachedPostDashboardRepository;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Cache;

class PostObserver implements ShouldHandleEventsAfterCommit
{
    public function saved(): void
    {
        Cache::forget('posts_count_cart');
        CachedPostDashboardRepository::clearCache();
        CachedPostRepository::invalidateListings();
    }

    public function deleted(): void
    {
        $this->saved();
    }
}
